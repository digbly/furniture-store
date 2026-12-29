<?php

namespace Modules\Ecommerce\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Modules\Ecommerce\Actions\ChangeOrderStatus;
use Modules\Ecommerce\Actions\PlaceOrder;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Payments\PaymentManager;

class PaymentMethodTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->customer(admin: true), 'web');
    }

    public function test_secrets_are_encrypted_kept_when_blank_and_never_rendered(): void
    {
        $this->post(route('admin.ecommerce.payment-methods.store'), $this->form('stripe', [
            'secret' => 'sk_live_topsecret', 'webhook_secret' => 'whsec_hidden', 'client_id' => 'ignored',
        ]))->assertSessionHasNoErrors();
        $method = PaymentMethod::query()->sole();

        $this->assertSame(['secret' => 'sk_live_topsecret', 'webhook_secret' => 'whsec_hidden'], $method->config);
        $this->assertStringNotContainsString('topsecret', DB::table('ecommerce_payment_methods')->value('config'));
        $this->get(route('admin.ecommerce.payment-methods.edit', $method))
            ->assertOk()
            ->assertDontSee('topsecret')
            ->assertDontSee('whsec_hidden')
            ->assertSee(route('ecommerce.webhooks.stripe', $method), false);

        // The type cannot be changed, and a blank secret keeps the stored one.
        $this->put(route('admin.ecommerce.payment-methods.update', $method), $this->form('paypal', ['secret' => '', 'webhook_secret' => 'new']))
            ->assertSessionHasNoErrors();

        $this->assertSame('stripe', $method->fresh()->driver);
        $this->assertSame(['secret' => 'sk_live_topsecret', 'webhook_secret' => 'new'], $method->fresh()->config);
    }

    public function test_secrets_are_not_flashed_to_the_session_when_validation_fails(): void
    {
        $this->post(route('admin.ecommerce.payment-methods.store'), ['translations' => []] + $this->form('stripe', ['secret' => 'sk_live_topsecret']))
            ->assertSessionHasErrors('translations');

        $this->assertStringNotContainsString('topsecret', json_encode(session()->all()));
    }

    public function test_only_methods_with_their_details_are_offered(): void
    {
        $this->post(route('admin.ecommerce.payment-methods.store'), $this->form('bank_transfer', []))->assertSessionHasNoErrors();
        $this->post(route('admin.ecommerce.payment-methods.store'), $this->form('paypal', ['client_id' => 'a', 'mode' => 'sandbox']))->assertSessionHasNoErrors();
        $this->assertCount(0, app(PaymentManager::class)->available());

        $this->post(route('admin.ecommerce.payment-methods.store'), $this->form('bank_transfer', [], 'Account 42'));
        $this->post(route('admin.ecommerce.payment-methods.store'), $this->form('bank_transfer', [], 'Account 43'));

        $this->assertCount(2, app(PaymentManager::class)->available());
        $this->post(route('admin.ecommerce.payment-methods.store'), $this->form('paypal', ['mode' => 'nonsense']))
            ->assertSessionHasErrors('config.mode');
    }

    public function test_a_method_with_waiting_orders_cannot_be_deleted_and_history_keeps_its_name(): void
    {
        $order = $this->order($this->method('cod'));
        $method = $order->method;

        $this->delete(route('admin.ecommerce.payment-methods.destroy', $method))->assertSessionHas('error');

        app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);
        $this->delete(route('admin.ecommerce.payment-methods.destroy', $method))->assertSessionHas('success');

        $this->assertNull($order->fresh()->payment_method_id);
        $this->assertSame('Cod', $order->fresh()->paymentLabel());
        $this->get(route('admin.ecommerce.orders.show', $order))->assertOk()->assertSee('Cod');
    }

    public function test_a_webhook_cannot_settle_an_order_of_another_method(): void
    {
        $order = $this->order($this->method('stripe'));
        $order->payments()->create(['gateway' => 'stripe', 'reference' => 'cs_1', 'amount' => $order->total]);
        $other = PaymentMethod::query()->create(['driver' => 'stripe', 'config' => ['secret' => 'sk_other', 'webhook_secret' => 'other']]);

        $this->stripeWebhook($other->id, 'other', $order->total)->assertOk();
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);

        $this->stripeWebhook($order->payment_method_id, 'other', $order->total)->assertStatus(400);

        // Switching a method off does not strand payments already started.
        $order->method->update(['is_active' => false]);
        $this->stripeWebhook($order->payment_method_id, 'whsec', $order->total)->assertOk();
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_each_method_uses_its_own_credentials(): void
    {
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'cs_9', 'url' => 'https://stripe.test/pay'])]);
        $second = PaymentMethod::query()->create(['driver' => 'stripe', 'config' => ['secret' => 'sk_second', 'webhook_secret' => 'x']]);
        $second->translations()->create(['locale' => 'en', 'name' => 'Stripe US']);

        app(PaymentManager::class)->pay($this->order($second->id), 'https://shop.test/a', 'https://shop.test/b');

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer sk_second'));
    }

    private function order(string $method): Order
    {
        return app(PlaceOrder::class)->handle($this->customer()->id, [$this->variant()->id => 1], $method, $this->contact());
    }

    /**
     * @param  array<string, string>  $config
     * @return array<string, mixed>
     */
    private function form(string $driver, array $config, ?string $instructions = null): array
    {
        return [
            'driver' => $driver,
            'config' => $config,
            'is_active' => '1',
            'translations' => [['locale' => 'en', 'name' => 'Method', 'instructions' => $instructions]],
        ];
    }

    private function stripeWebhook(string $method, string $secret, int $amount): TestResponse
    {
        $payload = json_encode(['type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_1', 'payment_status' => 'paid', 'amount_total' => $amount, 'currency' => 'usd',
        ]]]);
        $time = time();

        return $this->call('POST', "/ecommerce/webhooks/stripe/{$method}", server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$time},v1=".hash_hmac('sha256', "{$time}.{$payload}", $secret),
        ], content: $payload);
    }
}
