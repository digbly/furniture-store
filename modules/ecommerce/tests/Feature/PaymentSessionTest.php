<?php

namespace Modules\Ecommerce\Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Modules\Ecommerce\Actions\PlaceOrder;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Order;

class PaymentSessionTest extends TestCase
{
    public function test_cancelling_an_order_expires_its_stripe_session(): void
    {
        Http::fake(['api.stripe.com/*' => Http::response(['status' => 'expired'])]);
        $order = $this->order();

        $this->cancel($order)->assertSessionHas('success')->assertSessionMissing('warning');

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/checkout/sessions/cs_1/expire'));
        $this->assertSame('expired', $order->payments()->sole()->status);
    }

    public function test_a_session_that_stripe_already_expired_counts_as_closed(): void
    {
        Http::fake([
            '*/expire' => Http::response(['error' => []], 400),
            'api.stripe.com/*' => Http::response(['status' => 'expired']),
        ]);

        $this->cancel($this->order())->assertSessionMissing('warning');
    }

    public function test_a_completed_session_is_reported_to_the_admin(): void
    {
        Http::fake([
            '*/expire' => Http::response(['error' => []], 400),
            'api.stripe.com/*' => Http::response(['status' => 'complete']),
        ]);
        $order = $this->order();

        $this->cancel($order)->assertSessionHas('warning');

        $this->assertSame('pending', $order->payments()->sole()->status);
    }

    public function test_an_unreachable_stripe_does_not_block_the_cancellation(): void
    {
        Http::fake(fn () => throw new ConnectionException('offline'));
        $order = $this->order();

        $this->cancel($order)->assertSessionHas('success')->assertSessionHas('warning');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_expired_orders_close_their_sessions_too(): void
    {
        Http::fake(['api.stripe.com/*' => Http::response([])]);
        $order = $this->order();

        $this->travel(26)->hours();
        // The session is older than the window, so it no longer protects the order.
        $this->artisan('ecommerce:cancel-expired-orders')->assertSuccessful();

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/expire'));
        $this->assertSame('expired', $order->payments()->sole()->status);
    }

    public function test_marking_an_order_paid_expires_its_stripe_session(): void
    {
        Http::fake(['api.stripe.com/*' => Http::response([])]);
        $order = $this->order();

        $this->markPaid($order)->assertSessionHas('success')->assertSessionMissing('warning');

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/checkout/sessions/cs_1/expire'));
        $this->assertSame('expired', $order->payments()->sole()->status);
    }

    public function test_marking_paid_warns_when_the_session_cannot_be_closed(): void
    {
        Http::fake(fn () => throw new ConnectionException('offline'));
        $order = $this->order();

        $this->markPaid($order)->assertSessionHas('success')->assertSessionHas('warning');

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    private function markPaid(Order $order): TestResponse
    {
        return $this->actingAs($this->customer(admin: true), 'web')
            ->put(route('admin.ecommerce.orders.payment', $order), ['payment_status' => 'paid']);
    }

    private function order(): Order
    {
        $this->enable('stripe');
        $order = app(PlaceOrder::class)->handle($this->customer()->id, [$this->variant()->id => 1], $this->method('stripe'), $this->contact());
        $order->payments()->create(['gateway' => 'stripe', 'reference' => 'cs_1', 'amount' => $order->total]);

        return $order;
    }

    private function cancel(Order $order): TestResponse
    {
        return $this->actingAs($this->customer(admin: true), 'web')
            ->put(route('admin.ecommerce.orders.status', $order), ['status' => 'cancelled']);
    }
}
