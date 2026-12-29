<?php

namespace App\Http\Controllers;

use App\Support\CartManager;
use App\Support\Price;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Payments\PaymentManager;
use Modules\Ecommerce\Services\ShippingService;
use Modules\Ecommerce\Support\CommerceException;
use Modules\Ecommerce\Support\Currency;

class CheckoutController extends FrontendController
{
    public function __construct(
        protected CartManager $cart,
        protected PaymentManager $payments,
        protected ShippingService $shipping
    ) {}

    public function show(): View|RedirectResponse
    {
        $summary = $this->cart->summary();

        if ($summary['count'] === 0) {
            return redirect(home_url('cart', app()->getLocale()))
                ->with('warning', __('frontend.cart_empty_checkout'));
        }

        $currency = $summary['currency'] ?? Currency::base();

        return $this->render('frontend.pages.checkout', [
            'heading' => __('frontend.checkout_title'),
            'cartSummary' => $summary,
            'paymentMethods' => $this->paymentMethods($currency),
            'shippingRates' => $this->shippingRates($summary, $currency),
            'defaultCountry' => 'VN',
            'currency' => $currency,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:180'],
            'customer_email' => ['required', 'email', 'max:180'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'customer_address' => ['required', 'string', 'max:255'],
            'shipping_country' => ['nullable', 'string', 'max:2'],
            'shipping_region' => ['nullable', 'string', 'max:120'],
            'shipping_city' => ['nullable', 'string', 'max:120'],
            'shipping_postcode' => ['nullable', 'string', 'max:20'],
            'shipping_rate_id' => ['nullable', 'string', 'max:64'],
            'payment_method_id' => ['required', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = [
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'],
            'customer_phone' => $data['customer_phone'],
            'customer_address' => $data['customer_address'],
            'shipping_country' => strtoupper((string) ($data['shipping_country'] ?? 'VN')) ?: 'VN',
            'shipping_region' => $data['shipping_region'] ?? null,
            'shipping_city' => $data['shipping_city'] ?? null,
            'shipping_postcode' => $data['shipping_postcode'] ?? null,
            'shipping_rate_id' => $data['shipping_rate_id'] ?? null,
            'note' => $data['note'] ?? null,
        ];

        try {
            $order = $this->cart->checkout($data['payment_method_id'], $customer);
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        session(['last_order_number' => $order->number]);

        try {
            $intent = $this->payments->pay(
                $order,
                home_url('orders/'.$order->number, app()->getLocale()),
                home_url('orders/'.$order->number, app()->getLocale())
            );

            if ($intent->instructions) {
                session(['order_payment_instructions' => $intent->instructions]);
            }

            if ($intent->redirectUrl) {
                return redirect()->away($intent->redirectUrl);
            }
        } catch (CommerceException $exception) {
            // Offline orders are still placed even when no online payment link
            // can be created; the confirmation page shows the order details.
        }

        return redirect(home_url('orders/'.$order->number, app()->getLocale()))
            ->with('success', __('frontend.order_placed'));
    }

    public function success(Request $request, string $number): View
    {
        $order = Order::query()
            ->where('number', $number)
            ->with(['items', 'payments', 'taxLines', 'statusHistory', 'method'])
            ->firstOrFail();

        $token = session(CartManager::SESSION_TOKEN);
        $authorized = (auth()->check() && $order->user_id !== null && $order->user_id === auth()->id())
            || ($token !== null && $order->guest_token === $token)
            || session('last_order_number') === $order->number;

        abort_unless($authorized, 404);

        $instructions = session('order_payment_instructions');

        if ($instructions === null && $order->method) {
            $instructions = $order->method->displayInstructions();
        }

        return $this->render('frontend.pages.order-success', [
            'heading' => __('frontend.order_success'),
            'order' => $this->presentOrder($order),
            'instructions' => $instructions,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentOrder(Order $order): array
    {
        $currency = $order->currency ?: Currency::base();

        return [
            'id' => $order->getKey(),
            'number' => $order->number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'payment_status' => $order->payment_status->value,
            'payment_status_label' => $order->payment_status->label(),
            'payment_method_name' => $order->payment_method_name ?: $order->paymentLabel(),
            'paid_at' => $order->paid_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
            'customer_name' => $order->customer_name,
            'customer_email' => $order->customer_email,
            'customer_phone' => $order->customer_phone,
            'customer_address' => $order->customer_address,
            'note' => $order->note,
            'shipping_method' => $order->shipping_method,
            'currency' => $currency,
            'subtotal' => (int) $order->subtotal,
            'subtotal_formatted' => Price::format((int) $order->subtotal, $currency),
            'discount' => (int) $order->discount,
            'discount_formatted' => Price::format((int) $order->discount, $currency),
            'shipping_total' => (int) $order->shipping_total,
            'shipping_total_formatted' => Price::format((int) $order->shipping_total, $currency),
            'tax_total' => (int) $order->tax_total,
            'tax_total_formatted' => Price::format((int) $order->tax_total, $currency),
            'total' => (int) $order->total,
            'total_formatted' => Price::format((int) $order->total, $currency),
            'coupon_code' => $order->coupon_code,
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->product_name,
                'variant_label' => $item->variant_label,
                'sku' => $item->sku,
                'quantity' => (int) $item->quantity,
                'unit_price' => (int) $item->unit_price,
                'unit_price_formatted' => Price::format((int) $item->unit_price, $currency),
                'total' => (int) $item->total,
                'total_formatted' => Price::format((int) $item->total, $currency),
            ])->values()->all(),
            'tax_lines' => $order->taxLines->map(fn ($line) => [
                'name' => $line->name,
                'amount_formatted' => Price::format((int) $line->amount, $currency),
                'rate' => number_format($line->rate_basis_points / 100, 2),
            ])->values()->all(),
            'is_pending' => $order->status === OrderStatus::Pending,
        ];
    }

    /**
     * @return array<int, array{id: string, name: string, driver: string, instructions: ?string}>
     */
    protected function paymentMethods(?string $currency = null): array
    {
        return $this->payments->available($currency)
            ->map(fn ($method) => [
                'id' => $method->getKey(),
                'name' => $method->displayName(),
                'driver' => $method->driver,
                'instructions' => $method->displayInstructions(),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<int, array{id: string, name: string, type: string, amount: int, amount_formatted: string}>
     */
    protected function shippingRates(array $summary, ?string $currency = null): array
    {
        $currency ??= $summary['currency'] ?? Currency::base();
        $quantity = max(1, (int) ($summary['count'] ?? 1));

        return $this->shipping->ratesFor('VN', null, (int) ($summary['subtotal'] ?? 0), $quantity, $currency)
            ->map(function ($rate) use ($quantity, $currency): array {
                $amount = $this->shipping->amountFor($rate, $quantity, $currency);

                return [
                    'id' => $rate->getKey(),
                    'name' => $rate->name,
                    'type' => $rate->type,
                    'amount' => $amount,
                    'amount_formatted' => Price::format($amount, $currency),
                ];
            })
            ->values()
            ->all();
    }
}
