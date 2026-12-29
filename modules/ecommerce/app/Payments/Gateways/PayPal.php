<?php

namespace Modules\Ecommerce\Payments\Gateways;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\Payment;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Payments\ClosesPayments;
use Modules\Ecommerce\Payments\PaymentGateway;
use Modules\Ecommerce\Payments\PaymentIntent;
use Modules\Ecommerce\Support\CommerceException;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

/**
 * PayPal Orders v2. The approval webhook triggers the capture.
 */
class PayPal implements ClosesPayments, PaymentGateway
{
    public function key(): string
    {
        return 'paypal';
    }

    public function label(): string
    {
        return 'PayPal';
    }

    public function fields(): array
    {
        return [
            'client_id' => ['label' => 'Client ID'],
            'secret' => ['label' => 'Secret', 'secret' => true],
            'webhook_id' => ['label' => 'Webhook ID'],
            'mode' => ['label' => 'Mode', 'options' => ['sandbox', 'live']],
        ];
    }

    public function isConfigured(PaymentMethod $method): bool
    {
        return filled($method->setting('client_id'))
            && filled($method->setting('secret'))
            && filled($method->setting('webhook_id'));
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function supportsCurrency(string $currency): bool
    {
        return in_array(strtoupper(trim($currency)), [
            'USD', 'EUR', 'GBP', 'JPY', 'AUD', 'CAD', 'CNY', 'SGD', 'THB', 'MYR', 'PHP',
        ], true);
    }

    public function initiate(Order $order, PaymentMethod $method, string $returnUrl, string $cancelUrl): PaymentIntent
    {
        // An approval link is only dependable for a few hours.
        $open = $order->payments()
            ->where('gateway', $this->key())
            ->where('status', 'pending')
            ->where('created_at', '>', now()->subHours(3))
            ->latest('id')
            ->first();

        if ($open) {
            return new PaymentIntent($open->redirect_url);
        }

        $currency = strtoupper(trim((string) ($order->currency ?: Currency::base())));

        $response = $this->client($method)->post($this->url($method, '/v2/checkout/orders'), [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $order->id,
                'invoice_id' => $order->number,
                'amount' => [
                    'currency_code' => $currency,
                    'value' => Money::toDecimal($order->total, $currency),
                ],
            ]],
            'application_context' => [
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
                'user_action' => 'PAY_NOW',
            ],
        ]);

        $approve = collect($response->json('links'))->firstWhere('rel', 'approve')['href'] ?? null;

        if ($response->failed() || $approve === null) {
            report(new \RuntimeException('PayPal order failed: '.$response->body()));

            throw CommerceException::make('gateway_error');
        }

        $order->payments()->create([
            'gateway' => $this->key(),
            'reference' => $response->json('id'),
            'amount' => $order->total,
            'currency' => $currency,
            'redirect_url' => $approve,
            'expires_at' => now()->addHours(3),
        ]);

        return new PaymentIntent($approve);
    }

    /**
     * PayPal has no close endpoint for an approved order, but the capture
     * webhook refuses cancelled/paid orders, so marking it expired locally is
     * enough to stop it being treated as open.
     */
    public function close(Payment $payment, PaymentMethod $method): bool
    {
        return DB::transaction(function () use ($payment): bool {
            $locked = Payment::query()->lockForUpdate()->find($payment->getKey());

            if (! $locked) {
                return false;
            }

            // Never overwrite money that was actually received.
            if ($locked->status === Payment::STATUS_PAID) {
                return false;
            }

            if ($locked->status === Payment::STATUS_EXPIRED) {
                return true;
            }

            if ($locked->status !== Payment::STATUS_PENDING) {
                return false;
            }

            $locked->markExpired();

            return true;
        });
    }

    public function capture(string $reference, PaymentMethod $method): void
    {
        $response = $this->client($method)
            ->withHeaders(['PayPal-Request-Id' => 'capture-'.$reference])
            ->withBody('{}', 'application/json')
            ->post($this->url($method, "/v2/checkout/orders/{$reference}/capture"));

        // A redelivered approval finds the order already captured; the capture
        // webhook is what marks it paid.
        if ($response->failed() && $response->json('details.0.issue') !== 'ORDER_ALREADY_CAPTURED') {
            $response->throw();
        }
    }

    public function verifySignature(Request $request, PaymentMethod $method): bool
    {
        $response = $this->client($method)->post($this->url($method, '/v1/notifications/verify-webhook-signature'), [
            'auth_algo' => $request->header('PayPal-Auth-Algo'),
            'cert_url' => $request->header('PayPal-Cert-Url'),
            'transmission_id' => $request->header('PayPal-Transmission-Id'),
            'transmission_sig' => $request->header('PayPal-Transmission-Sig'),
            'transmission_time' => $request->header('PayPal-Transmission-Time'),
            'webhook_id' => $method->setting('webhook_id'),
            'webhook_event' => $request->json()->all(),
        ]);

        return $response->json('verification_status') === 'SUCCESS';
    }

    public function findPayment(?string $reference, PaymentMethod $method): ?Payment
    {
        return Payment::query()->with('order')
            ->where('gateway', $this->key())
            ->where('reference', (string) $reference)
            ->whereHas('order', fn ($query) => $query->where('payment_method_id', $method->id))
            ->first();
    }

    protected function client(PaymentMethod $method): PendingRequest
    {
        $token = Http::asForm()
            ->withBasicAuth((string) $method->setting('client_id'), (string) $method->setting('secret'))
            ->timeout(20)
            ->post($this->url($method, '/v1/oauth2/token'), ['grant_type' => 'client_credentials'])
            ->throw()
            ->json('access_token');

        return Http::withToken($token)->acceptJson()->timeout(20);
    }

    protected function url(PaymentMethod $method, string $path): string
    {
        $host = $method->setting('mode') === 'live' ? 'api-m.paypal.com' : 'api-m.sandbox.paypal.com';

        return "https://{$host}{$path}";
    }
}
