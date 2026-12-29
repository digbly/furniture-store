<?php

namespace Modules\Ecommerce\Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Modules\Ecommerce\Actions\PlaceOrder;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Mail\OrderNotification;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\CouponUsage;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\OrderTaxLine;
use Modules\Ecommerce\Models\ShippingRate;
use Modules\Ecommerce\Models\ShippingZone;
use Modules\Ecommerce\Models\TaxRate;
use Modules\Ecommerce\Models\VariantPrice;
use Modules\Ecommerce\Payments\PaymentManager;
use Modules\Ecommerce\Services\CartService;
use Modules\Ecommerce\Services\CouponService;
use Modules\Ecommerce\Services\DashboardReportService;
use Modules\Ecommerce\Services\OrderExportService;
use Modules\Ecommerce\Services\OrderInvoiceService;
use Modules\Ecommerce\Services\OrderNotifier;
use Modules\Ecommerce\Services\ShippingService;
use Modules\Ecommerce\Services\TaxService;
use Modules\Ecommerce\Support\CommerceException;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

class MultiCurrencyCheckoutTest extends TestCase
{
    public function test_cart_currency_persists_validates_and_recalculates_for_user_and_guest_carts(): void
    {
        $this->currency('VND', '25000');
        $this->currency('JPY', '150');
        $this->currency('EUR', '0.92', false);
        $this->currency('THB', null);

        $variant = $this->variant(price: 1000, stock: 10);
        $user = $this->customer();
        $cart = app(CartService::class);

        $cart->add($user, $variant->id, 2);
        $this->assertSame('USD', $cart->currency($user));

        $cart->setCurrency($user, 'vnd');
        $this->assertSame('VND', $cart->currency($user));
        $this->assertSame('VND', $cart->cart($user)->currencyCode());

        $expectedVnd = Currency::convertFromBase(1000, 'VND') * 2;
        $this->assertSame($expectedVnd, $cart->totals($user)['subtotal']);
        $this->assertSame(500000, $expectedVnd);

        VariantPrice::query()->create([
            'variant_id' => $variant->id,
            'currency' => 'vnd',
            'price' => 12345,
        ]);

        $this->assertSame(24690, $cart->totals($user)['subtotal']);

        $cart->setCurrency($user, 'jpy');
        $this->assertSame(3000, $cart->totals($user)['subtotal']);

        $cart->setCurrency($user, 'VND');
        $this->assertSame(24690, $cart->totals($user)['subtotal']);

        foreach (['XYZ', 'EUR', 'THB'] as $unavailable) {
            try {
                $cart->setCurrency($user, $unavailable);
                $this->fail("Currency [{$unavailable}] should be rejected.");
            } catch (CommerceException $exception) {
                $this->assertSame(__('ecommerce.errors.currency_unavailable'), $exception->getMessage());
            }

            $this->assertSame('VND', $cart->currency($user));
        }

        $token = 'guest-multi-currency';
        $cart->addGuest($token, $variant->id, 1);
        $cart->setCurrencyGuest($token, ' jpy ');

        $this->assertSame('JPY', $cart->currencyGuest($token));
        $this->assertSame(Currency::convertFromBase(1000, 'JPY'), $cart->totalsGuest($token)['subtotal']);

        try {
            $cart->setCurrencyGuest($token, 'XYZ');
            $this->fail('An unsupported guest currency should be rejected.');
        } catch (CommerceException) {
        }

        $this->assertSame('JPY', $cart->currencyGuest($token));

        $prepared = $cart->prepareGuestCheckout($token);
        $this->assertSame('JPY', $prepared['cart']->currencyCode());
        $this->assertSame(1500, $prepared['totals']['subtotal']);
    }

    public function test_coupons_convert_fixed_values_thresholds_and_max_discount_to_presentment_currency(): void
    {
        $this->currency('VND', '25000');
        $this->currency('JPY', '150');

        $variant = $this->variant(price: 1000, stock: 10);
        $user = $this->customer();
        $cart = app(CartService::class);
        $coupons = app(CouponService::class);

        $cart->add($user, $variant->id, 2);
        Coupon::query()->create([
            'code' => 'FIXED',
            'type' => 'fixed',
            'value' => 500,
            'min_subtotal' => 1500,
        ]);

        $cart->setCurrency($user, 'VND');
        $cart->applyCoupon($user, 'FIXED');

        $subtotalVnd = Currency::convertFromBase(2000, 'VND');
        $discountVnd = Currency::convertFromBase(500, 'VND');
        $totals = $cart->totals($user);

        $this->assertSame(500000, $subtotalVnd);
        $this->assertSame(125000, $discountVnd);
        $this->assertSame($subtotalVnd, $totals['subtotal']);
        $this->assertSame($discountVnd, $totals['discount']);
        $this->assertSame(375000, $totals['total']);
        $this->assertNull($totals['coupon_error']);

        Coupon::query()->create([
            'code' => 'HIGH',
            'type' => 'fixed',
            'value' => 100,
            'min_subtotal' => 3000,
        ]);

        try {
            $coupons->resolve('HIGH', $subtotalVnd, null, currency: 'VND');
            $this->fail('The converted minimum subtotal should be enforced.');
        } catch (CommerceException $exception) {
            $this->assertSame(
                __('ecommerce.errors.coupon_min_subtotal', ['amount' => Money::format(750000, 'VND')]),
                $exception->getMessage()
            );
        }

        Coupon::query()->create([
            'code' => 'PCT',
            'type' => 'percent',
            'value' => 10,
            'max_discount' => 150,
        ]);

        [, $presentmentDiscount] = $coupons->resolve('PCT', $subtotalVnd, null, currency: 'VND');
        [, $baseDiscount] = $coupons->resolve('PCT', 2000, null);

        $this->assertSame(37500, $presentmentDiscount);
        $this->assertSame(150, $baseDiscount);

        // Explicit JPY price makes the converted subtotal fall below the FIXED coupon minimum.
        $variant->prices()->create(['currency' => 'JPY', 'price' => 1000]);
        $cart->setCurrency($user, 'JPY');

        $totals = $cart->totals($user);
        $this->assertSame(2000, $totals['subtotal']);
        $this->assertSame(0, $totals['discount']);
        $this->assertNotNull($totals['coupon_error']);

        // Switching back to USD restores the coupon without re-applying it.
        $cart->setCurrency($user, 'USD');
        $totals = $cart->totals($user);
        $this->assertSame(2000, $totals['subtotal']);
        $this->assertSame(500, $totals['discount']);
        $this->assertSame(1500, $totals['total']);
        $this->assertNull($totals['coupon_error']);
    }

    public function test_shipping_rate_thresholds_and_quotes_convert_between_base_and_presentment_currency(): void
    {
        $this->currency('VND', '25000');
        $this->currency('JPY', '150');

        $zone = ShippingZone::query()->create([
            'name' => 'US',
            'countries' => ['US'],
            'is_active' => true,
            'position' => 0,
        ]);

        $standard = ShippingRate::query()->create([
            'zone_id' => $zone->id,
            'name' => 'Standard',
            'type' => ShippingRate::TYPE_FLAT,
            'price' => 700,
            'min_subtotal' => 1000,
            'max_subtotal' => 2000,
            'position' => 0,
            'is_active' => true,
        ]);

        $free = ShippingRate::query()->create([
            'zone_id' => $zone->id,
            'name' => 'Free over 50',
            'type' => ShippingRate::TYPE_FREE,
            'price' => 999,
            'min_subtotal' => 5000,
            'position' => 1,
            'is_active' => true,
        ]);

        $perItem = ShippingRate::query()->create([
            'zone_id' => $zone->id,
            'name' => 'Per item',
            'type' => ShippingRate::TYPE_PER_ITEM,
            'price' => 250,
            'position' => 2,
            'is_active' => true,
        ]);

        $service = app(ShippingService::class);

        $vnd1500 = Currency::convertFromBase(1500, 'VND');
        $quote = $service->quote('US', null, $vnd1500, 1, 'VND');

        $this->assertSame($standard->id, $quote['rate_id']);
        $this->assertSame(Currency::convertFromBase(700, 'VND'), $quote['amount']);

        // Boundary amounts are compared in base currency inclusive on both ends.
        $vnd2000 = Currency::convertFromBase(2000, 'VND');
        $this->assertSame($standard->id, $service->quote('US', null, $vnd2000, 1, 'VND')['rate_id']);

        $vnd2001 = Currency::convertFromBase(2001, 'VND');
        $this->assertSame($perItem->id, $service->quote('US', null, $vnd2001, 1, 'VND')['rate_id']);
        $this->assertSame(Currency::convertFromBase(250, 'VND'), $service->amountFor($perItem, 1, 'VND'));
        $this->assertSame(Currency::convertFromBase(750, 'VND'), $service->amountFor($perItem, 3, 'VND'));

        $freeQuote = $service->quote('US', null, Currency::convertFromBase(5000, 'VND'), 2, 'VND');
        $this->assertSame($free->id, $freeQuote['rate_id']);
        $this->assertSame(0, $freeQuote['amount']);

        $jpyQuote = $service->quote('US', null, Currency::convertFromBase(1500, 'JPY'), 1, 'JPY');
        $this->assertSame($standard->id, $jpyQuote['rate_id']);
        $this->assertSame(Currency::convertFromBase(700, 'JPY'), $jpyQuote['amount']);

        // Omitting the currency keeps the historical base behavior.
        $this->assertSame($standard->id, $service->quote('US', null, 1500)['rate_id']);
        $this->assertSame(700, $service->amountFor($standard, 1));
    }

    public function test_shipping_thresholds_convert_to_presentment_currency_before_comparing(): void
    {
        $this->currency('VND', '25000');

        $zone = ShippingZone::query()->create([
            'name' => 'US',
            'countries' => ['US'],
            'is_active' => true,
            'position' => 0,
        ]);

        $rate = ShippingRate::query()->create([
            'zone_id' => $zone->id,
            'name' => 'Free over $2000',
            'type' => ShippingRate::TYPE_FLAT,
            'price' => 500,
            'min_subtotal' => 200000,
            'position' => 0,
            'is_active' => true,
        ]);

        $service = app(ShippingService::class);

        // $2,000.00 at 25,000 VND per USD is exactly 50,000,000 VND.
        $this->assertSame(50000000, Currency::convertFromBase(200000, 'VND'));

        // 49,999,999 VND rounds up to 200,000 base minor units, which the old
        // base-currency SQL comparison would wrongly include.
        $this->assertCount(0, $service->ratesFor('US', null, 49999999, 1, 'VND'));
        $this->assertNull($service->quote('US', null, 49999999, 1, 'VND'));
        $this->assertSame($rate->id, $service->quote('US', null, 50000000, 1, 'VND')['rate_id']);
    }

    public function test_checkout_snapshots_presentment_amounts_in_order_and_base_currencies(): void
    {
        $this->currency('VND', '25000');
        $this->enable('cod');

        $variant = $this->variant(price: 1999, stock: 5);
        $zone = ShippingZone::query()->create([
            'name' => 'US',
            'countries' => ['US'],
            'is_active' => true,
            'position' => 0,
        ]);
        ShippingRate::query()->create([
            'zone_id' => $zone->id,
            'name' => 'Standard',
            'type' => ShippingRate::TYPE_FLAT,
            'price' => 500,
            'position' => 0,
            'is_active' => true,
        ]);
        TaxRate::query()->create([
            'name' => 'VAT',
            'country' => 'US',
            'rate_basis_points' => 1000,
            'is_inclusive' => false,
            'priority' => 0,
            'is_active' => true,
        ]);
        $coupon = Coupon::query()->create([
            'code' => 'VN3',
            'type' => 'fixed',
            'value' => 300,
            'min_subtotal' => 1000,
        ]);

        $user = $this->customer();
        $cart = app(CartService::class);
        $cart->add($user, $variant->id, 1);
        $cart->setCurrency($user, 'VND');
        $cart->applyCoupon($user, 'VN3');

        $order = $cart->checkout($user, $this->method('cod'), $this->contact() + ['shipping_country' => 'US']);

        $subtotal = Currency::convertFromBase(1999, 'VND');
        $discount = Currency::convertFromBase(300, 'VND');
        $shipping = Currency::convertFromBase(500, 'VND');
        $tax = app(TaxService::class)->calculate($subtotal - $discount, 'US', null);
        $total = $subtotal - $discount + $shipping + $tax['total'];

        $this->assertSame('VND', $order->currency);
        $this->assertSame('USD', $order->base_currency);
        $this->assertEquals(25000, (float) $order->exchange_rate);
        $this->assertSame($subtotal, $order->subtotal);
        $this->assertSame($discount, $order->discount);
        $this->assertSame($shipping, $order->shipping_total);
        $this->assertSame($tax['total'], $order->tax_total);
        $this->assertSame($total, $order->total);

        $this->assertSame(499750, $subtotal);
        $this->assertSame(75000, $discount);
        $this->assertSame(125000, $shipping);
        $this->assertSame(42475, $tax['total']);
        $this->assertSame(592225, $total);

        $this->assertSame(1999, $order->base_subtotal);
        $this->assertSame(300, $order->base_discount);
        $this->assertSame(500, $order->base_shipping_total);
        $this->assertSame(Currency::convertToBaseWithRate($tax['total'], 'VND', '25000'), $order->base_tax_total);
        $this->assertSame(170, $order->base_tax_total);
        $this->assertSame(Currency::convertToBaseWithRate($total, 'VND', '25000'), $order->base_total);
        $this->assertSame(2369, $order->base_total);

        $item = $order->items()->sole();
        $this->assertSame($subtotal, $item->unit_price);
        $this->assertSame($subtotal, $item->total);

        $usage = CouponUsage::query()->sole();
        $this->assertSame($discount, $usage->discount);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_order_snapshot_keeps_locked_rate_and_rejects_missing_rate(): void
    {
        $this->currency('VND', '25000');
        $this->enable('cod');

        $variant = $this->variant(price: 1000, stock: 5);

        $order = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 1],
            $this->method('cod'),
            $this->contact(),
            currency: 'VND'
        );

        $this->assertSame('VND', $order->currency);
        $this->assertSame('USD', $order->base_currency);
        $this->assertEquals(25000, (float) $order->exchange_rate);
        $this->assertSame(250000, $order->total);
        $this->assertSame(1000, $order->base_total);

        // Later currency table changes do not rewrite an existing snapshot.
        DB::table('ecommerce_currencies')->where('code', 'VND')->update(['rate' => '30000']);
        $fresh = $order->fresh();
        $this->assertEquals(25000, (float) $fresh->exchange_rate);
        $this->assertSame(1000, $fresh->base_subtotal);
        $this->assertSame(1000, $fresh->base_total);

        // A missing rate must throw instead of falling back to 1.
        DB::table('ecommerce_currencies')->where('code', 'VND')->update(['rate' => null]);
        $ordersBefore = Order::query()->count();
        $stockBefore = $variant->fresh()->stock;

        try {
            app(PlaceOrder::class)->handle(
                $this->customer()->id,
                [$variant->id => 1],
                $this->method('cod'),
                $this->contact(),
                currency: 'VND'
            );
            $this->fail('A missing exchange rate must not silently fall back to 1.');
        } catch (CommerceException $exception) {
            $this->assertSame(__('ecommerce.errors.currency_unavailable'), $exception->getMessage());
        }

        $this->assertSame($ordersBefore, Order::query()->count());
        $this->assertSame($stockBefore, $variant->fresh()->stock);
    }

    public function test_guest_checkout_with_free_shipping_coupon_and_zero_decimal_jpy(): void
    {
        $this->currency('JPY', '150');
        $this->enable('cod');

        $variant = $this->variant(price: 1000, stock: 5);
        $zone = ShippingZone::query()->create([
            'name' => 'US',
            'countries' => ['US'],
            'is_active' => true,
            'position' => 0,
        ]);
        ShippingRate::query()->create([
            'zone_id' => $zone->id,
            'name' => 'Standard',
            'type' => ShippingRate::TYPE_FLAT,
            'price' => 500,
            'position' => 0,
            'is_active' => true,
        ]);
        Coupon::query()->create([
            'code' => 'SHIPFREE',
            'type' => 'fixed',
            'value' => 999,
            'free_shipping' => true,
        ]);

        $token = 'guest-jpy-checkout';
        $cart = app(CartService::class);
        $cart->addGuest($token, $variant->id, 2);
        $cart->setCurrencyGuest($token, 'jpy');
        $cart->applyCouponGuest($token, 'SHIPFREE');

        $totals = $cart->totalsGuest($token);
        $this->assertSame(3000, $totals['subtotal']);
        $this->assertSame(0, $totals['discount']);
        $this->assertSame(3000, $totals['total']);

        $order = $cart->checkoutGuest($token, $this->method('cod'), $this->contact() + ['shipping_country' => 'US']);

        $this->assertSame('JPY', $order->currency);
        $this->assertSame('USD', $order->base_currency);
        $this->assertEquals(150, (float) $order->exchange_rate);
        $this->assertSame(3000, $order->subtotal);
        $this->assertSame(0, $order->discount);
        $this->assertSame(0, $order->shipping_total);
        $this->assertSame(0, $order->tax_total);
        $this->assertSame(3000, $order->total);
        $this->assertSame(2000, $order->base_subtotal);
        $this->assertSame(0, $order->base_shipping_total);
        $this->assertSame(2000, $order->base_total);

        $item = $order->items()->sole();
        $this->assertSame(1500, $item->unit_price);
        $this->assertSame(3000, $item->total);
    }

    public function test_payment_manager_filters_methods_and_gateways_by_presentment_currency(): void
    {
        $this->currency('VND', '25000');
        $this->currency('JPY', '150');
        $this->currency('KRW', '1300');

        $cod = $this->method('cod');
        $bank = $this->method('bank_transfer');
        $stripe = $this->method('stripe');
        $paypal = $this->method('paypal');

        $payments = app(PaymentManager::class);

        $this->assertEqualsCanonicalizing(
            [$cod, $bank, $stripe, $paypal],
            $payments->available()->pluck('id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$cod, $bank, $stripe, $paypal],
            $payments->available('USD')->pluck('id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$cod, $bank, $stripe],
            $payments->available('VND')->pluck('id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$cod, $bank, $stripe, $paypal],
            $payments->available('JPY')->pluck('id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$cod, $bank, $stripe],
            $payments->available('KRW')->pluck('id')->all()
        );

        $this->assertSame($cod, $payments->findAvailable($cod, 'VND')->id);

        try {
            $payments->findAvailable($paypal, 'VND');
            $this->fail('PayPal should not be available for VND.');
        } catch (CommerceException $exception) {
            $this->assertSame(__('ecommerce.errors.payment_method_unavailable'), $exception->getMessage());
        }

        $this->assertTrue($payments->get('paypal')->supportsCurrency('usd'));
        $this->assertTrue($payments->get('paypal')->supportsCurrency('JPY'));
        $this->assertFalse($payments->get('paypal')->supportsCurrency('vnd'));
        $this->assertFalse($payments->get('paypal')->supportsCurrency('INR'));
        $this->assertFalse($payments->get('paypal')->supportsCurrency('KRW'));
        $this->assertFalse($payments->get('paypal')->supportsCurrency('IDR'));

        $this->assertTrue($payments->get('stripe')->supportsCurrency('vnd'));
        $this->assertTrue($payments->get('cod')->supportsCurrency('jpy'));
        $this->assertTrue($payments->get('bank_transfer')->supportsCurrency('JPY'));
        $this->assertFalse($payments->get('cod')->supportsCurrency('XYZ'));

        $variant = $this->variant(price: 1000, stock: 5);

        try {
            app(PlaceOrder::class)->handle(
                $this->customer()->id,
                [$variant->id => 1],
                $paypal,
                $this->contact(),
                currency: 'VND'
            );
            $this->fail('Checkout with PayPal in VND should be rejected.');
        } catch (CommerceException) {
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $variant->fresh()->stock);

        $baseOrder = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 1],
            $cod,
            $this->contact()
        );

        $this->assertSame('USD', $baseOrder->currency);
        $this->assertSame('USD', $baseOrder->base_currency);
        $this->assertEquals(1, (float) $baseOrder->exchange_rate);
        $this->assertSame($baseOrder->subtotal, $baseOrder->base_subtotal);
        $this->assertSame($baseOrder->discount, $baseOrder->base_discount);
        $this->assertSame($baseOrder->shipping_total, $baseOrder->base_shipping_total);
        $this->assertSame($baseOrder->tax_total, $baseOrder->base_tax_total);
        $this->assertSame($baseOrder->total, $baseOrder->base_total);

        $unsupportedOrder = $this->makeOrder([
            'payment_method_id' => $paypal,
            'payment_method' => 'paypal',
            'currency' => 'VND',
            'total' => 250000,
            'subtotal' => 250000,
        ]);

        try {
            $payments->pay($unsupportedOrder, 'https://shop.test/ok', 'https://shop.test/no');
            $this->fail('Paying a VND order with PayPal should be rejected.');
        } catch (CommerceException $exception) {
            $this->assertSame(__('ecommerce.errors.payment_method_unavailable'), $exception->getMessage());
        }
    }

    public function test_stripe_and_paypal_initiate_use_presentment_currency_minor_units_and_decimals(): void
    {
        $this->currency('VND', '25000');
        $this->currency('JPY', '150');

        $stripe = $this->method('stripe');
        $paypal = $this->method('paypal');
        $variant = $this->variant(price: 1000, stock: 10);
        $payments = app(PaymentManager::class);

        $vndOrder = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 1],
            $stripe,
            $this->contact(),
            currency: 'VND'
        );

        $this->assertSame('VND', $vndOrder->currency);
        $this->assertSame(250000, $vndOrder->total);

        Http::fake([
            'api.stripe.com/*' => Http::response(['id' => 'cs_vnd', 'url' => 'https://stripe.test/vnd']),
        ]);

        $payments->pay($vndOrder, 'https://shop.test/ok', 'https://shop.test/no');

        Http::assertSent(function ($request): bool {
            $data = $request->data();

            return ($data['line_items'][0]['price_data']['currency'] ?? null) === 'vnd'
                && (int) ($data['line_items'][0]['price_data']['unit_amount'] ?? 0) === 250000;
        });

        $vndPayment = $vndOrder->payments()->sole();
        $this->assertSame('VND', $vndPayment->currency);
        $this->assertSame(250000, $vndPayment->amount);

        $jpyOrder = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 1],
            $paypal,
            $this->contact(),
            currency: 'JPY'
        );

        $this->assertSame('JPY', $jpyOrder->currency);
        $this->assertSame(1500, $jpyOrder->total);

        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/v2/checkout/orders' => Http::response([
                'id' => 'PP-JPY',
                'links' => [['rel' => 'approve', 'href' => 'https://paypal.test/approve']],
            ]),
        ]);

        $payments->pay($jpyOrder, 'https://shop.test/ok', 'https://shop.test/no');

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), '/v2/checkout/orders')) {
                return false;
            }

            $amount = $request->data()['purchase_units'][0]['amount'] ?? null;

            return $amount === ['currency_code' => 'JPY', 'value' => '1500'];
        });

        $jpyPayment = $jpyOrder->payments()->sole();
        $this->assertSame('JPY', $jpyPayment->currency);
        $this->assertSame(1500, $jpyPayment->amount);
    }

    public function test_webhooks_settle_zero_decimal_orders_and_ignore_malformed_paypal_amounts(): void
    {
        $this->currency('VND', '25000');
        $this->currency('JPY', '150');

        $stripe = $this->method('stripe');
        $paypal = $this->method('paypal');
        $variant = $this->variant(price: 1000, stock: 10);

        $vndOrder = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 1],
            $stripe,
            $this->contact(),
            currency: 'VND'
        );
        $vndOrder->payments()->create([
            'gateway' => 'stripe',
            'reference' => 'cs_vnd',
            'amount' => $vndOrder->total,
            'currency' => 'VND',
        ]);

        $stripePayload = json_encode([
            'id' => 'evt_vnd_paid',
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id' => 'cs_vnd',
                'payment_status' => 'paid',
                'amount_total' => $vndOrder->total,
                'currency' => 'vnd',
            ]],
        ]);

        $this->postStripe($stripePayload, $stripe)->assertOk();
        $this->assertSame(PaymentStatus::Paid, $vndOrder->fresh()->payment_status);

        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
        ]);

        $jpyOrder = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 1],
            $paypal,
            $this->contact(),
            currency: 'JPY'
        );
        $jpyOrder->payments()->create([
            'gateway' => 'paypal',
            'reference' => 'PP-JPY',
            'amount' => $jpyOrder->total,
            'currency' => 'JPY',
        ]);

        $this->postJson('/ecommerce/webhooks/paypal/'.$paypal, [
            'id' => 'evt_jpy_paid',
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'amount' => ['value' => '1500', 'currency_code' => 'JPY'],
                'supplementary_data' => ['related_ids' => ['order_id' => 'PP-JPY']],
            ],
        ])->assertOk();

        $this->assertSame(PaymentStatus::Paid, $jpyOrder->fresh()->payment_status);

        $badOrder = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 1],
            $paypal,
            $this->contact(),
            currency: 'JPY'
        );
        $badOrder->payments()->create([
            'gateway' => 'paypal',
            'reference' => 'PP-JPY-BAD',
            'amount' => $badOrder->total,
            'currency' => 'JPY',
        ]);

        $this->postJson('/ecommerce/webhooks/paypal/'.$paypal, [
            'id' => 'evt_jpy_bad',
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'amount' => ['value' => '15.00', 'currency_code' => 'JPY'],
                'supplementary_data' => ['related_ids' => ['order_id' => 'PP-JPY-BAD']],
            ],
        ])->assertOk();

        $this->assertSame(PaymentStatus::Unpaid, $badOrder->fresh()->payment_status);
    }

    public function test_reports_use_base_snapshots_and_convert_top_products_by_order_rate(): void
    {
        Carbon::setTestNow('2026-12-28 12:00:00');

        $from = Carbon::parse('2026-12-01 00:00:00');
        $to = Carbon::parse('2026-12-28 23:59:59');

        $vndOrder = $this->makeOrder([
            'number' => 'ORD-VND-REP',
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse('2026-12-10 09:00:00'),
            'created_at' => Carbon::parse('2026-12-10 08:00:00'),
            'currency' => 'VND',
            'base_currency' => 'USD',
            'exchange_rate' => 25000,
            'subtotal' => 250000,
            'discount' => 0,
            'shipping_total' => 0,
            'tax_total' => 0,
            'total' => 250000,
            'base_subtotal' => 1000,
            'base_discount' => 0,
            'base_shipping_total' => 0,
            'base_tax_total' => 0,
            'base_total' => 1000,
        ]);
        $vndOrder->items()->create([
            'product_name' => 'Boot',
            'sku' => 'BOOT-1',
            'unit_price' => 250000,
            'quantity' => 1,
            'total' => 250000,
        ]);

        $jpyOrder = $this->makeOrder([
            'number' => 'ORD-JPY-REP',
            'status' => OrderStatus::Confirmed,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse('2026-12-10 15:00:00'),
            'created_at' => Carbon::parse('2026-12-10 10:00:00'),
            'currency' => 'JPY',
            'base_currency' => 'USD',
            'exchange_rate' => 150,
            'subtotal' => 1500,
            'discount' => 0,
            'shipping_total' => 0,
            'tax_total' => 0,
            'total' => 1500,
            'base_subtotal' => 1000,
            'base_discount' => 0,
            'base_shipping_total' => 0,
            'base_tax_total' => 0,
            'base_total' => 1000,
        ]);
        $jpyOrder->items()->createMany([
            ['product_name' => 'Boot', 'sku' => 'BOOT-1', 'unit_price' => 1000, 'quantity' => 1, 'total' => 1000],
            ['product_name' => 'Hat', 'sku' => 'HAT-1', 'unit_price' => 500, 'quantity' => 1, 'total' => 500],
        ]);

        // Legacy row without base snapshots falls back to its presentment total.
        $legacy = $this->makeOrder([
            'number' => 'ORD-USD-LEGACY',
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse('2026-12-10 18:00:00'),
            'created_at' => Carbon::parse('2026-12-10 17:00:00'),
            'currency' => 'USD',
            'base_currency' => null,
            'exchange_rate' => null,
            'base_total' => null,
            'subtotal' => 400,
            'total' => 400,
        ]);
        $legacy->items()->create([
            'product_name' => 'Socks',
            'sku' => 'SOCK-1',
            'unit_price' => 400,
            'quantity' => 1,
            'total' => 400,
        ]);

        $summary = app(DashboardReportService::class)->summary($from, $to);

        $this->assertSame(2400, $summary['revenue_paid']);
        $this->assertSame(3, $summary['paid_orders_count']);
        $this->assertSame(800, $summary['average_order_value']);
        $this->assertCount(1, $summary['daily_revenue']);
        $this->assertSame('2026-12-10', $summary['daily_revenue'][0]['date']);
        $this->assertSame(2400, $summary['daily_revenue'][0]['total']);

        $products = collect($summary['top_products'])->keyBy('sku');
        $this->assertSame('Boot', $products['BOOT-1']['product_name']);
        $this->assertSame(2, $products['BOOT-1']['quantity']);
        $this->assertSame(1667, $products['BOOT-1']['total']);
        $this->assertSame(1, $products['HAT-1']['quantity']);
        $this->assertSame(333, $products['HAT-1']['total']);
        $this->assertSame('Socks', $products['SOCK-1']['product_name']);
        $this->assertSame(1, $products['SOCK-1']['quantity']);
        $this->assertSame(400, $products['SOCK-1']['total']);

        $admin = $this->customer(admin: true);
        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.reports.index'))
            ->assertOk()
            ->assertSee('$24.00')
            ->assertSee('Amounts are shown in the base currency (USD).');

        Carbon::setTestNow();
    }

    public function test_reports_keep_legacy_base_currency_totals_and_snapshot_rates(): void
    {
        Carbon::setTestNow('2026-12-28 12:00:00');
        $this->currency('VND', '25000');

        $from = Carbon::parse('2026-12-01 00:00:00');
        $to = Carbon::parse('2026-12-28 23:59:59');

        try {
            $vndOrder = $this->makeOrder([
                'number' => 'ORD-VND-SNAP',
                'created_at' => Carbon::parse('2026-12-10 09:00:00'),
                'currency' => 'VND',
                'base_currency' => 'USD',
                'exchange_rate' => 25000,
                'subtotal' => 250000,
                'total' => 250000,
                'base_subtotal' => 1000,
                'base_total' => 1000,
            ]);
            $vndOrder->items()->create([
                'product_name' => 'Boot',
                'sku' => 'BOOT-SNAP',
                'unit_price' => 250000,
                'quantity' => 1,
                'total' => 250000,
            ]);

            $legacyVnd = $this->makeOrder([
                'number' => 'ORD-VND-LEGACY-BASE',
                'created_at' => Carbon::parse('2026-12-10 10:00:00'),
                'currency' => 'VND',
                'base_currency' => 'VND',
                'exchange_rate' => null,
                'subtotal' => 250000,
                'total' => 250000,
                'base_subtotal' => 250000,
                'base_total' => 250000,
            ]);
            $legacyVnd->items()->create([
                'product_name' => 'Legacy Boot',
                'sku' => 'LEGACY-VND',
                'unit_price' => 250000,
                'quantity' => 1,
                'total' => 250000,
            ]);

            $usdOrder = $this->makeOrder([
                'number' => 'ORD-USD-MIX',
                'created_at' => Carbon::parse('2026-12-10 11:00:00'),
                'currency' => 'USD',
                'base_currency' => 'USD',
                'exchange_rate' => 1,
                'subtotal' => 500,
                'total' => 500,
                'base_subtotal' => 500,
                'base_total' => 500,
            ]);
            $usdOrder->items()->create([
                'product_name' => 'Cap',
                'sku' => 'CAP-USD',
                'unit_price' => 500,
                'quantity' => 1,
                'total' => 500,
            ]);

            $noRate = $this->makeOrder([
                'number' => 'ORD-JPY-NO-RATE',
                'created_at' => Carbon::parse('2026-12-10 12:00:00'),
                'currency' => 'JPY',
                'base_currency' => 'USD',
                'exchange_rate' => null,
                'subtotal' => 1500,
                'total' => 1500,
                'base_subtotal' => null,
                'base_discount' => null,
                'base_shipping_total' => null,
                'base_tax_total' => null,
                'base_total' => null,
            ]);
            $noRate->items()->create([
                'product_name' => 'No Rate Hat',
                'sku' => 'NO-RATE',
                'unit_price' => 1500,
                'quantity' => 1,
                'total' => 1500,
            ]);

            // The live rate changes after the order snapshot was stored.
            DB::table('ecommerce_currencies')->where('code', 'VND')->update(['rate' => '30000']);

            $summary = app(DashboardReportService::class)->summary($from, $to);
            $products = collect($summary['top_products'])->keyBy('sku');

            // Snapshot order uses its saved 25,000 rate: 250,000 VND => 1000 USD cents.
            $this->assertSame(1000, $products['BOOT-SNAP']['total']);
            // Legacy row already in its base currency keeps raw VND (not x100).
            $this->assertSame(250000, $products['LEGACY-VND']['total']);
            $this->assertSame(500, $products['CAP-USD']['total']);
            // An unresolvable rate contributes nothing instead of guessing 1:1.
            $this->assertSame(0, $products['NO-RATE']['total']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_invoices_exports_notifier_and_admin_views_preserve_order_currency_amounts(): void
    {
        $vndOrder = $this->makeOrder([
            'number' => 'ORD-VND-INV',
            'currency' => 'VND',
            'base_currency' => 'USD',
            'exchange_rate' => 25000,
            'subtotal' => 499750,
            'discount' => 75000,
            'shipping_total' => 125000,
            'tax_total' => 42475,
            'total' => 592225,
            'base_subtotal' => 1999,
            'base_discount' => 300,
            'base_shipping_total' => 500,
            'base_tax_total' => 170,
            'base_total' => 2369,
            'customer_name' => 'Linh',
            'customer_email' => 'linh@example.com',
        ]);
        $vndOrder->items()->create([
            'product_name' => 'Trail Boot',
            'sku' => 'TB-V',
            'unit_price' => 499750,
            'quantity' => 1,
            'total' => 499750,
        ]);

        $jpyOrder = $this->makeOrder([
            'number' => 'ORD-JPY-INV',
            'currency' => 'JPY',
            'base_currency' => 'USD',
            'exchange_rate' => 150,
            'subtotal' => 1500,
            'discount' => 0,
            'shipping_total' => 0,
            'tax_total' => 0,
            'total' => 1500,
            'base_subtotal' => 1000,
            'base_discount' => 0,
            'base_shipping_total' => 0,
            'base_tax_total' => 0,
            'base_total' => 1000,
        ]);
        $jpyOrder->items()->create([
            'product_name' => 'Hat',
            'sku' => 'HAT-J',
            'unit_price' => 1500,
            'quantity' => 1,
            'total' => 1500,
        ]);

        $invoice = app(OrderInvoiceService::class);
        $data = $invoice->data($vndOrder);
        $this->assertSame('VND', $data['currency']);
        $this->assertSame(592225, $data['total']);

        $html = $invoice->renderHtml($vndOrder);
        $this->assertStringContainsString('VND 592225', $html);
        $this->assertStringContainsString('VND 499750', $html);
        $this->assertStringContainsString('VND 42475', $html);

        $jpyHtml = $invoice->renderHtml($jpyOrder);
        $this->assertStringContainsString('JPY 1500', $jpyHtml);
        $this->assertStringNotContainsString('JPY 15.00', $jpyHtml);

        $jpyCsv = $invoice->toCsv($jpyOrder);
        $this->assertStringContainsString('ORD-JPY-INV', $jpyCsv);
        $this->assertStringContainsString('JPY', $jpyCsv);
        $this->assertStringContainsString('1500', $jpyCsv);
        $this->assertStringNotContainsString('15.00', $jpyCsv);

        $exportCsv = app(OrderExportService::class)->toCsv([$vndOrder, $jpyOrder]);
        $lines = preg_split('/\R/', trim($exportCsv));
        $this->assertCount(3, $lines);
        $this->assertSame(OrderExportService::COLUMNS, str_getcsv($lines[0]));

        $vndRow = str_getcsv($lines[1]);
        $this->assertSame('592225', $vndRow[10]);
        $this->assertSame('VND', $vndRow[11]);

        $jpyRow = str_getcsv($lines[2]);
        $this->assertSame('1500', $jpyRow[10]);
        $this->assertSame('JPY', $jpyRow[11]);

        Mail::fake();
        $notifier = app(OrderNotifier::class);
        $notifier->orderPlaced($vndOrder);
        $notifier->orderPlaced($jpyOrder);

        Mail::assertSent(OrderNotification::class, fn (OrderNotification $mail): bool => str_contains($mail->bodyText, 'VND 592225'));
        Mail::assertSent(OrderNotification::class, fn (OrderNotification $mail): bool => str_contains($mail->bodyText, 'JPY 1500'));

        $admin = $this->customer(admin: true);

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.orders.index'))
            ->assertOk()
            ->assertSee('₫592,225')
            ->assertSee('¥1,500');

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.orders.show', $vndOrder))
            ->assertOk()
            ->assertSee('₫592,225')
            ->assertSee('VND')
            ->assertSee('Base total')
            ->assertSee('$23.69');

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.orders.invoice', $vndOrder))
            ->assertOk()
            ->assertSee('VND 592225');

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.coupons.create'))
            ->assertOk()
            ->assertSee('Currency: USD');

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.shipping-zones.create'))
            ->assertOk()
            ->assertSee('Currency: USD');
    }

    private function currency(string $code, ?string $rate, bool $active = true): void
    {
        DB::table('ecommerce_currencies')->insert([
            'code' => $code,
            'rate' => $rate,
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeOrder(array $attributes = []): Order
    {
        $createdAt = $attributes['created_at'] ?? null;
        unset($attributes['created_at']);

        $order = Order::query()->create($attributes + [
            'number' => 'ORD-'.uniqid(),
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => 'cod',
            'currency' => 'USD',
            'base_currency' => 'USD',
            'exchange_rate' => 1,
            'subtotal' => 1000,
            'discount' => 0,
            'shipping_total' => 0,
            'tax_total' => 0,
            'total' => 1000,
            'base_subtotal' => 1000,
            'base_discount' => 0,
            'base_shipping_total' => 0,
            'base_tax_total' => 0,
            'base_total' => 1000,
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
        ]);

        if ($createdAt !== null) {
            $order->forceFill(['created_at' => $createdAt])->save();
        }

        return $order->refresh();
    }

    private function postStripe(string $payload, string $methodId, string $secret = 'whsec'): TestResponse
    {
        $time = time();
        $signature = hash_hmac('sha256', "{$time}.{$payload}", $secret);

        return $this->call('POST', '/ecommerce/webhooks/stripe/'.$methodId, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$time},v1={$signature}",
        ], content: $payload);
    }
}
