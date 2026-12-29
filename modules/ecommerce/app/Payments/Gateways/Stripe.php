<?php

namespace Modules\Ecommerce\Payments\Gateways;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\Payment;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Payments\ClosesPayments;
use Modules\Ecommerce\Payments\PaymentGateway;
use Modules\Ecommerce\Payments\PaymentIntent;
use Modules\Ecommerce\Support\CommerceException;
use Modules\Ecommerce\Support\Currency;

/**
 * Stripe Checkout (hosted page).
 */
class Stripe implements ClosesPayments, PaymentGateway
{
    protected const SIGNATURE_TOLERANCE = 300;

    public function key(): string
    {
        return 'stripe';
    }

    public function label(): string
    {
        return 'Stripe';
    }

    public function fields(): array
    {
        return [
            'secret' => ['label' => 'Secret key', 'secret' => true],
            'webhook_secret' => ['label' => 'Webhook signing secret', 'secret' => true],
        ];
    }

    public function isConfigured(PaymentMethod $method): bool
    {
        return filled($method->setting('secret')) && filled($method->setting('webhook_secret'));
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function supportsCurrency(string $currency): bool
    {
        return Currency::isSupported($currency);
    }

    public function initiate(Order $order, PaymentMethod $method, string $returnUrl, string $cancelUrl): PaymentIntent
    {
        // Reusing the open session stops a customer paying twice.
        // Checkout sessions expire after 24 hours.
        $open = $order->payments()
            ->where('gateway', $this->key())
            ->where('status', 'pending')
            ->where('created_at', '>', now()->subHours(24))
            ->latest('id')
            ->first();

        if ($open) {
            return new PaymentIntent($open->redirect_url);
        }

        $currency = strtoupper(trim((string) ($order->currency ?: Currency::base())));

        $response = $this->client($method)->asForm()->post('https://api.stripe.com/v1/checkout/sessions', [
            'mode' => 'payment',
            'client_reference_id' => $order->id,
            'customer_email' => $order->customer_email,
            'success_url' => $returnUrl,
            'cancel_url' => $cancelUrl,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($currency),
                    'unit_amount' => $order->total,
                    'product_data' => ['name' => $order->number],
                ],
            ]],
        ]);

        if ($response->failed()) {
            report(new \RuntimeException('Stripe session failed: '.$response->body()));

            throw CommerceException::make('gateway_error');
        }

        $order->payments()->create([
            'gateway' => $this->key(),
            'reference' => $response->json('id'),
            'amount' => $order->total,
            'currency' => $currency,
            'redirect_url' => $response->json('url'),
            'expires_at' => now()->addHours(24),
        ]);

        return new PaymentIntent($response->json('url'));
    }

    public function close(Payment $payment, PaymentMethod $method): bool
    {
        if (blank($method->setting('secret'))) {
            return false;
        }

        $url = 'https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($payment->reference);

        // Stripe refuses to expire a session that is no longer open, so ask
        // which way it ended: only an expired one is safely closed.
        $closed = $this->client($method)->post($url.'/expire')->successful()
            || $this->client($method)->get($url)->json('status') === 'expired';

        if ($closed && $payment->status !== 'paid') {
            $payment->markExpired();
        }

        return $closed;
    }

    public function verifySignature(Request $request, PaymentMethod $method): bool
    {
        $secret = (string) $method->setting('webhook_secret');
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', (string) $request->header('Stripe-Signature')) as $part) {
            [$name, $value] = array_pad(explode('=', $part, 2), 2, '');

            if ($name === 't') {
                $timestamp = $value;
            } elseif ($name === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($secret === '' || ! ctype_digit((string) $timestamp) || abs(time() - (int) $timestamp) > self::SIGNATURE_TOLERANCE) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    public function findPayment(string $sessionId, PaymentMethod $method): ?Payment
    {
        return Payment::query()->with('order')
            ->where('gateway', $this->key())
            ->where('reference', $sessionId)
            ->whereHas('order', fn ($query) => $query->where('payment_method_id', $method->id))
            ->first();
    }

    protected function client(PaymentMethod $method): PendingRequest
    {
        return Http::withToken((string) $method->setting('secret'))->timeout(20);
    }
}
