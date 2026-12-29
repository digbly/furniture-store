<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Ecommerce\Models\Cart;
use Modules\Ecommerce\Models\CartItem;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Services\CartService;
use Modules\Ecommerce\Support\CommerceException;
use Modules\Ecommerce\Support\Currency;

/**
 * Unified cart access for signed-in customers and guests (token kept in the
 * session). All totals come from the ecommerce module's CartService.
 */
class CartManager
{
    public const SESSION_TOKEN = 'guest_cart_token';

    public function __construct(protected CartService $service) {}

    public function token(): string
    {
        $token = session(self::SESSION_TOKEN);

        if (! is_string($token) || $token === '') {
            $token = (string) Str::uuid();
            session([self::SESSION_TOKEN => $token]);
        }

        return $token;
    }

    public function isUser(): bool
    {
        return auth()->check();
    }

    public function add(string $variantId, int $quantity = 1): void
    {
        if ($this->isUser()) {
            $this->service->add(auth()->user(), $variantId, max(1, $quantity));
        } else {
            $this->service->addGuest($this->token(), $variantId, max(1, $quantity));
        }
    }

    public function update(string $variantId, int $quantity): void
    {
        if ($this->isUser()) {
            $this->service->update(auth()->user(), $variantId, max(0, $quantity));
        } else {
            $this->service->updateGuest($this->token(), $variantId, max(0, $quantity));
        }
    }

    public function remove(string $variantId): void
    {
        if ($this->isUser()) {
            $this->service->remove(auth()->user(), $variantId);
        } else {
            $this->service->removeGuest($this->token(), $variantId);
        }
    }

    public function applyCoupon(?string $code): void
    {
        $code = $code !== null ? trim($code) : null;

        if ($this->isUser()) {
            $this->service->applyCoupon(auth()->user(), $code ?: null);
        } else {
            $this->service->applyCouponGuest($this->token(), $code ?: null);
        }
    }

    public function removeCoupon(): void
    {
        $this->applyCoupon(null);
    }

    /**
     * Existing cart row without creating one.
     */
    public function cart(bool $create = false): ?Cart
    {
        if ($this->isUser()) {
            if ($create) {
                return $this->service->cart(auth()->user());
            }

            return Cart::query()->where('user_id', auth()->id())->first();
        }

        $token = session(self::SESSION_TOKEN);

        if (! is_string($token) || $token === '') {
            if (! $create) {
                return null;
            }
        }

        $token = $this->token();

        if ($create) {
            return $this->service->guestCart($token);
        }

        return Cart::query()->where('guest_token', $token)->first();
    }

    /**
     * Current totals for the active cart.
     *
     * @return array{subtotal: int, discount: int, total: int, coupon_error: ?string}
     */
    public function totals(): array
    {
        $cart = $this->cart();

        if ($cart === null) {
            return ['subtotal' => 0, 'discount' => 0, 'total' => 0, 'coupon_error' => null];
        }

        try {
            return $this->isUser()
                ? $this->service->totals(auth()->user())
                : $this->service->totalsGuest($cart->guest_token);
        } catch (CommerceException) {
            return ['subtotal' => 0, 'discount' => 0, 'total' => 0, 'coupon_error' => null];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $cart = $this->cart();
        $totals = $this->totals();
        $currency = $cart?->currencyCode() ?? Currency::base();
        $items = $cart ? $this->presentItems($cart, $currency) : [];

        return [
            'count' => array_sum(array_column($items, 'quantity')),
            'items' => $items,
            'currency' => $currency,
            'coupon_code' => $cart?->coupon_code,
            'coupon_error' => $totals['coupon_error'] ?? null,
            'subtotal' => $totals['subtotal'],
            'discount' => $totals['discount'],
            'total' => $totals['total'],
            'subtotal_formatted' => Price::format((int) $totals['subtotal'], $currency),
            'discount_formatted' => Price::format((int) $totals['discount'], $currency),
            'total_formatted' => Price::format((int) $totals['total'], $currency),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function presentItems(Cart $cart, ?string $currency = null): array
    {
        $currency ??= $cart->currencyCode();

        /** @var Collection<int, CartItem> $lines */
        $lines = $cart->items()
            ->with(['variant.prices', 'variant.product.translations', 'variant.product.variants', 'variant.product.categories.translations', 'variant.product'])
            ->get();

        $items = [];

        foreach ($lines as $line) {
            $variant = $line->variant;
            $product = $variant?->product;

            if (! $variant || ! $product || ! $variant->isPurchasable()) {
                continue;
            }

            $card = ProductPresenter::card($product);
            $quantity = (int) $line->quantity;
            $unit = $variant->priceFor($currency);
            $compare = $variant->compareAtPriceFor($currency);
            $lineTotal = $unit * $quantity;

            $items[] = [
                'variant_id' => $variant->getKey(),
                'product_id' => $product->getKey(),
                'name' => $card['name'],
                'variant_label' => $variant->label() ?: null,
                'url' => $card['url'],
                'image' => $card['image'],
                'unit_price' => $unit,
                'unit_price_formatted' => Price::format($unit, $currency),
                'compare_price' => $compare,
                'compare_price_formatted' => $compare !== null ? Price::format($compare, $currency) : null,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
                'line_total_formatted' => Price::format($lineTotal, $currency),
                'in_stock' => $variant->allow_backorder || (int) $variant->stock >= $quantity,
                'stock' => (int) $variant->stock,
            ];
        }

        return $items;
    }

    /**
     * Place an order from the active cart.
     *
     * @param  array<string, mixed>  $customer
     */
    public function checkout(string $paymentMethodId, array $customer): Order
    {
        // Ensure a cart exists so an empty submission throws cart_empty.
        $this->cart(true);
        $cart = $this->cart();

        if ($cart === null || $cart->items()->doesntExist()) {
            throw CommerceException::make('cart_empty');
        }

        if ($this->isUser()) {
            return $this->service->checkout(auth()->user(), $paymentMethodId, $customer);
        }

        $order = $this->service->checkoutGuest($cart->guest_token, $paymentMethodId, $customer);

        return $order;
    }
}
