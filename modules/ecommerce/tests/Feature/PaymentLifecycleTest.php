<?php

namespace Modules\Ecommerce\Tests\Feature;

use Digbly\Core\Facades\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Modules\Ecommerce\Actions\PlaceOrder;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\Payment;
use Modules\Ecommerce\Models\PaymentEvent;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Payments\PaymentManager;
use Modules\Ecommerce\Support\Money;

class PaymentLifecycleTest extends TestCase
{
    public function test_stripe_webhook_events_are_logged_once_and_duplicates_are_ignored(): void
    {
        $order = $this->order('stripe');
        $order->payments()->create(['gateway' => 'stripe', 'reference' => 'cs_1', 'amount' => $order->total]);
        $event = $this->stripeEvent('checkout.session.completed', $order->total, 'evt_1');

        $this->postStripe($event)->assertOk();

        $logged = PaymentEvent::query()->sole();
        $this->assertSame('stripe', $logged->gateway);
        $this->assertSame('evt_1', $logged->external_id);
        $this->assertSame('checkout.session.completed', $logged->event_type);
        $this->assertSame('processed', $logged->status);
        $this->assertSame(1, $logged->attempts);
        $this->assertNotNull($logged->processed_at);
        $this->assertSame('checkout.session.completed', $logged->payload['type']);

        $paidAt = $order->fresh()->paid_at;
        $this->travel(1)->minutes();

        $this->postStripe($event)->assertOk();
        // Same event id with a different type must not run the handler again.
        $this->postStripe($this->stripeEvent('checkout.session.expired', $order->total, 'evt_1'))->assertOk();

        $this->assertSame(1, PaymentEvent::query()->count());
        $this->assertSame('checkout.session.completed', PaymentEvent::query()->sole()->event_type);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertEquals($paidAt, $order->fresh()->paid_at);
    }

    public function test_paypal_webhook_without_an_id_hashes_the_payload_for_idempotency(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
        ]);
        $order = $this->order('paypal');
        $order->payments()->create(['gateway' => 'paypal', 'reference' => 'PP1', 'amount' => $order->total]);
        $payload = [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'amount' => ['value' => '10.00', 'currency_code' => 'USD'],
                'supplementary_data' => ['related_ids' => ['order_id' => 'PP1']],
            ],
        ];
        $url = '/ecommerce/webhooks/paypal/'.$this->method('paypal');

        $this->postJson($url, $payload)->assertOk();
        $this->postJson($url, $payload)->assertOk();

        $logged = PaymentEvent::query()->sole();
        $this->assertSame('paypal', $logged->gateway);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $logged->external_id);
        $this->assertSame('PAYMENT.CAPTURE.COMPLETED', $logged->event_type);
        $this->assertSame('processed', $logged->status);
    }

    public function test_a_failed_webhook_is_recorded_and_duplicates_are_not_reprocessed(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
            '*/capture' => Http::response(['error' => 'boom'], 500),
        ]);
        $order = $this->order('paypal');
        $order->payments()->create(['gateway' => 'paypal', 'reference' => 'PP1', 'amount' => $order->total]);
        $payload = [
            'id' => 'evt_fail',
            'event_type' => 'CHECKOUT.ORDER.APPROVED',
            'resource' => ['id' => 'PP1'],
        ];
        $url = '/ecommerce/webhooks/paypal/'.$this->method('paypal');

        $this->postJson($url, $payload)->assertStatus(500);

        $logged = PaymentEvent::query()->sole();
        $this->assertSame('failed', $logged->status);
        $this->assertSame(2, $logged->attempts);
        $this->assertNotNull($logged->error);
        $this->assertNull($logged->processed_at);

        $this->postJson($url, $payload)->assertOk();
        $this->assertSame(1, PaymentEvent::query()->count());
        $this->assertSame(2, $logged->fresh()->attempts);
    }

    public function test_payments_track_currency_and_lifecycle_timestamps(): void
    {
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'cs_9', 'url' => 'https://stripe.test/9'])]);
        $order = $this->order('stripe');

        app(PaymentManager::class)->pay($order, 'https://shop.test/ok', 'https://shop.test/no');

        $payment = $order->payments()->sole();
        $this->assertSame('USD', $payment->currency);
        $this->assertNotNull($payment->expires_at);
        $this->assertTrue($payment->expires_at->isFuture());

        $payment->update(['metadata' => ['foo' => 'bar'], 'failed_at' => now()]);
        $payment->refresh();
        $this->assertSame(['foo' => 'bar'], $payment->metadata);
        $this->assertNotNull($payment->failed_at);

        $this->postStripe($this->stripeEvent('checkout.session.completed', $order->total, 'evt_paid', 'cs_9'))->assertOk();

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_paypal_closes_pending_payments_locally_without_touching_paid_ones(): void
    {
        $order = $this->order('paypal');
        $payment = $order->payments()->create([
            'gateway' => 'paypal', 'reference' => 'PP1', 'amount' => $order->total, 'status' => 'pending',
        ]);
        $paypal = app(PaymentManager::class)->get('paypal');

        $this->assertTrue($paypal->close($payment, $order->method));
        $this->assertSame('expired', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->expires_at);
        // Already expired counts as safely closed.
        $this->assertTrue($paypal->close($payment->fresh(), $order->method));

        $paid = $order->payments()->create([
            'gateway' => 'paypal', 'reference' => 'PP2', 'amount' => $order->total, 'status' => 'paid',
        ]);

        $this->assertFalse($paypal->close($paid, $order->method));
        $this->assertSame('paid', $paid->fresh()->status);
    }

    public function test_cancelling_an_order_closes_a_pending_paypal_payment(): void
    {
        $order = $this->order('paypal');
        $payment = $order->payments()->create([
            'gateway' => 'paypal', 'reference' => 'PP1', 'amount' => $order->total, 'status' => 'pending',
        ]);

        $this->actingAs($this->customer(admin: true), 'web')
            ->put(route('admin.ecommerce.orders.status', $order), ['status' => 'cancelled'])
            ->assertSessionHas('success')
            ->assertSessionMissing('warning');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame('expired', $payment->fresh()->status);
    }

    public function test_expired_orders_close_pending_paypal_payments(): void
    {
        $order = $this->order('paypal');
        $payment = $order->payments()->create([
            'gateway' => 'paypal', 'reference' => 'PP1', 'amount' => $order->total, 'status' => 'pending',
        ]);

        $this->travel(26)->hours();
        $this->artisan('ecommerce:cancel-expired-orders')->assertSuccessful();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame('expired', $payment->fresh()->status);
    }

    public function test_offline_orders_only_expire_when_the_opt_in_setting_is_set(): void
    {
        $offline = $this->order('cod');

        $this->travel(30)->hours();
        $this->artisan('ecommerce:cancel-expired-orders')->assertSuccessful();
        $this->assertSame(OrderStatus::Pending, $offline->fresh()->status);

        $fresh = $this->order('bank_transfer');
        Setting::set('ecommerce_offline_expiry_hours', '12');
        $this->artisan('ecommerce:cancel-expired-orders')->assertSuccessful();

        $this->assertSame(OrderStatus::Cancelled, $offline->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $fresh->fresh()->status);
        $this->assertSame(5, Variant::query()->whereKey($offline->items()->sole()->variant_id)->value('stock'));
    }

    public function test_money_formats_optional_currencies_with_configured_symbols(): void
    {
        $this->assertSame('$1,000.00', Money::format(100000));
        $this->assertSame('€1,000.00', Money::format(100000, 'EUR'));
        $this->assertSame('₫100,000', Money::format(100000, 'VND'));

        config()->set('ecommerce.currency_symbols', ['XYZ' => '¤']);
        $this->assertSame('¤12.05', Money::format(1205, 'xyz'));
        $this->assertSame('ABC 12.05', Money::format(1205, 'ABC'));
    }

    private function order(string $method): Order
    {
        $driver = $method === 'bank_transfer' ? 'bank_transfer' : $method;
        $this->enable($driver);

        return app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$this->variant()->id => 1],
            $this->method($method),
            $this->contact()
        );
    }

    private function stripeEvent(string $type, int $amount, ?string $id = null, string $sessionId = 'cs_1'): string
    {
        $payload = [
            'type' => $type,
            'data' => ['object' => [
                'id' => $sessionId, 'payment_status' => 'paid', 'amount_total' => $amount, 'currency' => 'usd',
            ]],
        ];

        if ($id !== null) {
            $payload['id'] = $id;
        }

        return json_encode($payload);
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
