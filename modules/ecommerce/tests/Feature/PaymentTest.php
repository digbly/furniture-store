<?php

namespace Modules\Ecommerce\Tests\Feature;

use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Modules\Ecommerce\Actions\ChangeOrderStatus;
use Modules\Ecommerce\Actions\PlaceOrder;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Payments\PaymentManager;

class PaymentTest extends TestCase
{
    public function test_stripe_checkout_reuses_the_open_session(): void
    {
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'cs_1', 'url' => 'https://stripe.test/pay'])]);
        $order = $this->order('stripe');
        $payments = app(PaymentManager::class);

        $first = $payments->pay($order, 'https://shop.test/ok', 'https://shop.test/no');
        $second = $payments->pay($order, 'https://shop.test/ok', 'https://shop.test/no');

        $this->assertSame('https://stripe.test/pay', $first->redirectUrl);
        $this->assertSame($first->redirectUrl, $second->redirectUrl);
        Http::assertSentCount(1);
    }

    public function test_stripe_webhook_marks_the_order_paid_once(): void
    {
        $order = $this->order('stripe');
        $order->payments()->create(['gateway' => 'stripe', 'reference' => 'cs_1', 'amount' => $order->total]);
        $event = $this->stripeEvent('checkout.session.completed', $order->total);

        $this->postStripe($event)->assertOk();
        $paidAt = $order->fresh()->paid_at;
        $this->travel(1)->minutes();
        $this->postStripe($event)->assertOk();

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertEquals($paidAt, $order->fresh()->paid_at);
    }

    public function test_stripe_webhook_rejects_bad_signatures_and_ignores_wrong_amounts(): void
    {
        $order = $this->order('stripe');
        $order->payments()->create(['gateway' => 'stripe', 'reference' => 'cs_1', 'amount' => $order->total]);

        $this->postStripe($this->stripeEvent('checkout.session.completed', $order->total), 'wrong')->assertStatus(400);
        $this->postStripe($this->stripeEvent('checkout.session.completed', 1))->assertOk();

        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
    }

    public function test_expired_stripe_session_cancels_the_order_and_releases_stock(): void
    {
        $order = $this->order('stripe');
        $order->payments()->create(['gateway' => 'stripe', 'reference' => 'cs_1', 'amount' => $order->total]);

        $this->postStripe($this->stripeEvent('checkout.session.expired', $order->total))->assertOk();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(5, Variant::query()->value('stock'));
    }

    public function test_paypal_approval_is_not_captured_for_a_cancelled_order(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
        ]);
        $order = $this->order('paypal');
        $order->payments()->create(['gateway' => 'paypal', 'reference' => 'PP1', 'amount' => $order->total]);
        app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);

        $this->postJson('/ecommerce/webhooks/paypal/'.$this->method('paypal'), ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => 'PP1']])
            ->assertOk();

        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/capture'));
    }

    public function test_paypal_capture_marks_the_order_paid(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
        ]);
        $order = $this->order('paypal');
        $order->payments()->create(['gateway' => 'paypal', 'reference' => 'PP1', 'amount' => $order->total]);

        $this->postJson('/ecommerce/webhooks/paypal/'.$this->method('paypal'), [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'amount' => ['value' => '10.00', 'currency_code' => 'USD'],
                'supplementary_data' => ['related_ids' => ['order_id' => 'PP1']],
            ],
        ])->assertOk();

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_only_stale_unpaid_online_orders_are_cancelled(): void
    {
        $online = $this->order('stripe');
        $offline = $this->order('cod');

        $this->artisan('ecommerce:cancel-expired-orders')->assertSuccessful();
        $this->assertSame(OrderStatus::Pending, $online->fresh()->status);

        $this->travel(26)->hours();
        $this->artisan('ecommerce:cancel-expired-orders')->assertSuccessful();

        $this->assertSame(OrderStatus::Cancelled, $online->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $offline->fresh()->status);
    }

    private function order(string $method): Order
    {
        $this->enable($method);

        return app(PlaceOrder::class)->handle($this->customer()->id, [$this->variant()->id => 1], $this->method($method), $this->contact());
    }

    private function stripeEvent(string $type, int $amount): string
    {
        return json_encode(['type' => $type, 'data' => ['object' => [
            'id' => 'cs_1', 'payment_status' => 'paid', 'amount_total' => $amount, 'currency' => 'usd',
        ]]]);
    }

    private function postStripe(string $payload, string $secret = 'whsec'): TestResponse
    {
        $time = time();
        $signature = hash_hmac('sha256', "{$time}.{$payload}", $secret);

        return $this->call('POST', '/ecommerce/webhooks/stripe/'.$this->method('stripe'), server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$time},v1={$signature}",
        ], content: $payload);
    }
}
