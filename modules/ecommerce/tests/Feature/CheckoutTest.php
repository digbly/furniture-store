<?php

namespace Modules\Ecommerce\Tests\Feature;

use Modules\Ecommerce\Actions\ChangeOrderStatus;
use Modules\Ecommerce\Actions\PlaceOrder;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Services\CartService;
use Modules\Ecommerce\Support\CommerceException;
use Modules\Ecommerce\Support\Money;

class CheckoutTest extends TestCase
{
    public function test_money_is_converted_without_float_rounding(): void
    {
        $this->assertSame(1999, Money::toCents('19.99'));
        $this->assertSame(1950, Money::toCents('19.5'));
        $this->assertSame('0.05', Money::toDecimal(5));
    }

    public function test_cart_checkout_applies_coupon_reserves_stock_and_clears_the_cart(): void
    {
        $this->enable('cod');
        $variant = $this->variant(price: 1000, stock: 5);
        $coupon = Coupon::query()->create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10]);
        $user = $this->customer();
        $cart = app(CartService::class);

        $cart->add($user, $variant->id, 2);
        $cart->applyCoupon($user, 'save10');
        $order = $cart->checkout($user, $this->method('cod'), $this->contact());

        $this->assertSame([2000, 200, 1800], [$order->subtotal, $order->discount, $order->total]);
        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(0, $cart->cart($user)->items()->count());
    }

    public function test_a_failed_order_reserves_nothing(): void
    {
        $this->enable('cod');
        $available = $this->variant(stock: 5);
        $scarce = $this->variant(stock: 1);

        try {
            app(PlaceOrder::class)->handle($this->customer()->id, [$available->id => 2, $scarce->id => 2], $this->method('cod'), $this->contact());
            $this->fail('Expected the order to be rejected.');
        } catch (CommerceException) {
        }

        $this->assertSame(5, $available->fresh()->stock);
        $this->assertSame(1, $scarce->fresh()->stock);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_cart_rejects_more_than_the_stock(): void
    {
        $this->expectException(CommerceException::class);

        app(CartService::class)->add($this->customer(), $this->variant(stock: 1)->id, 2);
    }

    public function test_an_inactive_or_unconfigured_payment_method_is_rejected(): void
    {
        $inactive = PaymentMethod::query()->findOrFail($this->method('cod'));
        $inactive->update(['is_active' => false]);
        $unconfigured = PaymentMethod::query()->create(['driver' => 'stripe']);
        $variant = $this->variant();

        foreach ([$inactive->id, $unconfigured->id, 'cod'] as $method) {
            try {
                app(PlaceOrder::class)->handle($this->customer()->id, [$variant->id => 1], $method, $this->contact());
                $this->fail("Payment method [{$method}] should be refused.");
            } catch (CommerceException) {
            }
        }

        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_coupon_per_user_limit_is_enforced(): void
    {
        $this->enable('cod');
        Coupon::query()->create(['code' => 'ONCE', 'type' => 'fixed', 'value' => 100, 'per_user_limit' => 1]);
        $variant = $this->variant();
        $user = $this->customer();
        $place = fn () => app(PlaceOrder::class)->handle($user->id, [$variant->id => 1], $this->method('cod'), $this->contact(), 'ONCE');

        $place();

        $this->expectException(CommerceException::class);
        $place();
    }

    public function test_cancelling_restores_stock_and_coupon_only_once(): void
    {
        $this->enable('cod');
        $coupon = Coupon::query()->create(['code' => 'OFF', 'type' => 'fixed', 'value' => 5000]);
        $variant = $this->variant(price: 1000, stock: 5);
        $order = app(PlaceOrder::class)->handle($this->customer()->id, [$variant->id => 2], $this->method('cod'), $this->contact(), 'OFF');

        // A discount larger than the subtotal makes the order free, not negative.
        $this->assertSame(0, $order->total);

        app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);

        try {
            app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);
            $this->fail('A cancelled order cannot be cancelled again.');
        } catch (CommerceException) {
        }

        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }
}
