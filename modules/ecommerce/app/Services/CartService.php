<?php

namespace Modules\Ecommerce\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Actions\PlaceOrder;
use Modules\Ecommerce\Models\Cart;
use Modules\Ecommerce\Models\CartItem;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Support\CommerceException;
use Modules\Ecommerce\Support\Currency;

/**
 * Cart of a signed-in customer or a guest (identified by an opaque token).
 * Stock is only reserved when the order is placed.
 */
class CartService
{
    public function __construct(
        protected CouponService $coupons,
        protected PlaceOrder $placeOrder
    ) {}

    public function cart(Authenticatable $user): Cart
    {
        return Cart::query()->firstOrCreate(['user_id' => $user->getAuthIdentifier()]);
    }

    public function currency(Authenticatable $user): string
    {
        return $this->cart($user)->currencyCode();
    }

    public function setCurrency(Authenticatable $user, string $currency): void
    {
        $code = Currency::assertActive($currency);

        $this->cart($user)->update(['currency' => $code]);
    }

    public function add(Authenticatable $user, string $variantId, int $quantity = 1): void
    {
        DB::transaction(function () use ($user, $variantId, $quantity): void {
            $this->addToCart($this->cart($user), $variantId, $quantity);
        });
    }

    public function update(Authenticatable $user, string $variantId, int $quantity): void
    {
        if ($quantity === 0) {
            $this->remove($user, $variantId);

            return;
        }

        $this->updateCart($this->cart($user), $variantId, $quantity);
    }

    public function remove(Authenticatable $user, string $variantId): void
    {
        $this->removeFromCart($this->cart($user), $variantId);
    }

    public function applyCoupon(Authenticatable $user, ?string $code): void
    {
        $this->applyCouponToCart($this->cart($user), $code, $user->getAuthIdentifier());
    }

    /**
     * Current prices of the purchasable lines. A coupon that stopped applying is
     * reported in `coupon_error` instead of failing the whole cart.
     *
     * @return array{subtotal: int, discount: int, total: int, coupon_error: ?string}
     */
    public function totals(Authenticatable $user): array
    {
        return $this->totalsForCart($this->cart($user), $user->getAuthIdentifier());
    }

    /**
     * @param  array<string, mixed>  $customer
     */
    public function checkout(Authenticatable $user, string $paymentMethodId, array $customer): Order
    {
        return DB::transaction(function () use ($user, $paymentMethodId, $customer): Order {
            $cart = $this->cart($user);
            $lines = $cart->items()->pluck('quantity', 'variant_id')->all();

            $order = $this->placeOrder->handle(
                $user->getAuthIdentifier(),
                $lines,
                $paymentMethodId,
                $customer,
                $cart->coupon_code,
                currency: $cart->currencyCode()
            );

            $this->clearCart($cart);

            return $order;
        });
    }

    /**
     * @param  array<string, mixed>  $customer
     */
    public function checkoutGuest(string $guestToken, string $paymentMethodId, array $customer): Order
    {
        return DB::transaction(function () use ($guestToken, $paymentMethodId, $customer): Order {
            $cart = $this->guestCart($guestToken);
            $lines = $cart->items()->pluck('quantity', 'variant_id')->all();

            $order = $this->placeOrder->handle(
                null,
                $lines,
                $paymentMethodId,
                $customer,
                $cart->coupon_code,
                $guestToken,
                $cart->currencyCode()
            );

            $this->clearCart($cart);

            return $order;
        });
    }

    public function guestCart(string $token): Cart
    {
        return Cart::query()->firstOrCreate(['guest_token' => $token]);
    }

    public function currencyGuest(string $token): string
    {
        return $this->guestCart($token)->currencyCode();
    }

    public function setCurrencyGuest(string $token, string $currency): void
    {
        $code = Currency::assertActive($currency);

        $this->guestCart($token)->update(['currency' => $code]);
    }

    public function addGuest(string $token, string $variantId, int $quantity = 1): void
    {
        DB::transaction(function () use ($token, $variantId, $quantity): void {
            $this->addToCart($this->guestCart($token), $variantId, $quantity);
        });
    }

    public function updateGuest(string $token, string $variantId, int $quantity): void
    {
        if ($quantity === 0) {
            $this->removeGuest($token, $variantId);

            return;
        }

        $this->updateCart($this->guestCart($token), $variantId, $quantity);
    }

    public function removeGuest(string $token, string $variantId): void
    {
        $this->removeFromCart($this->guestCart($token), $variantId);
    }

    public function applyCouponGuest(string $token, ?string $code): void
    {
        $this->applyCouponToCart($this->guestCart($token), $code, null);
    }

    /**
     * @return array{subtotal: int, discount: int, total: int, coupon_error: ?string}
     */
    public function totalsGuest(string $token): array
    {
        return $this->totalsForCart($this->guestCart($token), null);
    }

    public function clearGuest(string $token): void
    {
        $cart = $this->guestCart($token);
        $this->clearCart($cart);
    }

    /**
     * Snapshot of the guest cart for order placement.
     *
     * @return array{
     *     cart: Cart,
     *     lines: array<string, int>,
     *     coupon_code: ?string,
     *     totals: array{subtotal: int, discount: int, total: int, coupon_error: ?string}
     * }
     */
    public function prepareGuestCheckout(string $token): array
    {
        $cart = $this->guestCart($token);

        return [
            'cart' => $cart,
            'lines' => $cart->items()->pluck('quantity', 'variant_id')->all(),
            'coupon_code' => $cart->coupon_code,
            'totals' => $this->totalsForCart($cart, null),
        ];
    }

    public function clearGuestAfterCheckout(Cart $cart): void
    {
        $this->clearCart($cart);
    }

    /**
     * Delete guest carts that have not been touched for the given number of hours.
     */
    public function pruneGuestCarts(int $hours = 72): int
    {
        $cutoff = now()->subHours($hours);

        return DB::transaction(function () use ($cutoff): int {
            $ids = Cart::query()
                ->whereNotNull('guest_token')
                ->where('updated_at', '<', $cutoff)
                ->pluck('id');

            if ($ids->isEmpty()) {
                return 0;
            }

            CartItem::query()->whereIn('cart_id', $ids)->delete();

            return Cart::query()->whereIn('id', $ids)->delete();
        });
    }

    protected function addToCart(Cart $cart, string $variantId, int $quantity): void
    {
        $item = $cart->items()->firstOrNew(['variant_id' => $variantId]);
        $this->assertAvailable($variantId, $quantity, (int) $item->quantity + $quantity);

        $item->quantity = (int) $item->quantity + $quantity;
        $item->save();
    }

    protected function updateCart(Cart $cart, string $variantId, int $quantity): void
    {
        $this->assertAvailable($variantId, $quantity, $quantity);
        $cart->items()->where('variant_id', $variantId)->update(['quantity' => $quantity]);
    }

    protected function removeFromCart(Cart $cart, string $variantId): void
    {
        $cart->items()->where('variant_id', $variantId)->delete();
    }

    protected function applyCouponToCart(Cart $cart, ?string $code, ?string $userId): void
    {
        $currency = $cart->currencyCode();

        if ($code !== null) {
            [$coupon] = $this->coupons->resolve(
                $code,
                $this->subtotal($cart),
                $userId,
                lines: $this->lines($cart),
                currency: $currency
            );
            $code = $coupon->code;
        }

        $cart->update(['coupon_code' => $code]);
    }

    /**
     * @return array{subtotal: int, discount: int, total: int, coupon_error: ?string}
     */
    protected function totalsForCart(Cart $cart, ?string $userId): array
    {
        $currency = $cart->currencyCode();
        $subtotal = $this->subtotal($cart);
        $discount = 0;
        $error = null;

        if ($cart->coupon_code !== null) {
            try {
                [, $discount] = $this->coupons->resolve(
                    $cart->coupon_code,
                    $subtotal,
                    $userId,
                    lines: $this->lines($cart),
                    currency: $currency
                );
            } catch (CommerceException $exception) {
                $error = $exception->getMessage();
            }
        }

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount,
            'coupon_error' => $error,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function lines(Cart $cart): array
    {
        $currency = $cart->currencyCode();

        return $cart->items()->with(['variant.product.categories', 'variant.prices'])->get()
            ->filter(fn ($item) => $item->variant?->isPurchasable())
            ->map(fn ($item) => [
                'variant_id' => $item->variant_id,
                'product_id' => $item->variant->product_id,
                'category_ids' => $item->variant->product->categories->pluck('id')->all(),
                'unit_price' => $item->variant->priceFor($currency),
                'quantity' => $item->quantity,
            ])
            ->values()
            ->all();
    }

    protected function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->update(['coupon_code' => null]);
    }

    protected function subtotal(Cart $cart): int
    {
        $currency = $cart->currencyCode();

        return (int) $cart->items()->with(['variant.product', 'variant.prices'])->get()
            ->filter(fn ($item) => $item->variant?->isPurchasable())
            ->sum(fn ($item) => $item->variant->priceFor($currency) * $item->quantity);
    }

    protected function assertAvailable(string $variantId, int $added, int $wanted): void
    {
        if ($added < 1) {
            throw CommerceException::make('quantity_invalid');
        }

        $variant = Variant::query()->with('product.translations')->find($variantId);

        if (! $variant || ! $variant->isPurchasable()) {
            throw CommerceException::make('variant_unavailable');
        }

        if (! $variant->allow_backorder && $wanted > $variant->stock) {
            throw CommerceException::make('out_of_stock', ['name' => $variant->product->displayName()]);
        }
    }
}
