<?php

namespace Modules\Ecommerce\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Modules\Ecommerce\Actions\ChangeOrderStatus;
use Modules\Ecommerce\Actions\MarkOrderPaid;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Payment;
use Modules\Ecommerce\Models\PaymentEvent;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Payments\Gateways\PayPal;
use Modules\Ecommerce\Payments\Gateways\Stripe;
use Modules\Ecommerce\Support\Money;
use Throwable;

/**
 * Gateway callbacks. They answer 200 for events that need no action so the
 * gateway stops retrying, and accept the same event any number of times.
 */
class WebhookController
{
    public function __construct(
        protected MarkOrderPaid $markPaid,
        protected ChangeOrderStatus $changeStatus
    ) {}

    public function stripe(Request $request, string $method, Stripe $stripe): Response
    {
        $method = $this->method($stripe->key(), $method);

        abort_unless($stripe->verifySignature($request, $method), 400);

        $type = $request->json('type');
        $externalId = $this->externalId($request, $type, $method->id);

        return $this->handleEvent($stripe->key(), $externalId, is_string($type) ? $type : null, $request,
            function () use ($request, $method, $stripe, $type): void {
                $session = (array) $request->json('data.object');
                $payment = $stripe->findPayment((string) ($session['id'] ?? ''), $method);

                if (! $payment) {
                    return;
                }

                match ($type) {
                    'checkout.session.completed', 'checkout.session.async_payment_succeeded' => ($session['payment_status'] ?? null) === 'paid'
                        ? $this->settle($payment, (int) ($session['amount_total'] ?? -1), (string) ($session['currency'] ?? ''))
                        : null,
                    'checkout.session.expired', 'checkout.session.async_payment_failed' => $this->abandon($payment),
                    default => null,
                };
            });
    }

    public function paypal(Request $request, string $method, PayPal $paypal): Response
    {
        $method = $this->method($paypal->key(), $method);

        abort_unless($paypal->isConfigured($method) && $paypal->verifySignature($request, $method), 400);

        $type = $request->json('event_type');
        $externalId = $this->externalId($request, $type, $method->id);

        return $this->handleEvent($paypal->key(), $externalId, is_string($type) ? $type : null, $request,
            function () use ($request, $method, $paypal, $type): void {
                $resource = (array) $request->json('resource');

                if ($type === 'CHECKOUT.ORDER.APPROVED') {
                    $payment = $paypal->findPayment($resource['id'] ?? null, $method);

                    // Never capture money for an order that can no longer be fulfilled.
                    if ($payment && $payment->order->status !== OrderStatus::Cancelled
                        && $payment->order->payment_status === PaymentStatus::Unpaid) {
                        $paypal->capture($payment->reference, $method);
                    }
                }

                if ($type === 'PAYMENT.CAPTURE.COMPLETED') {
                    $payment = $paypal->findPayment(data_get($resource, 'supplementary_data.related_ids.order_id'), $method);

                    if (! $payment) {
                        return;
                    }

                    $currency = strtoupper(trim((string) data_get($resource, 'amount.currency_code', '')));
                    $value = (string) data_get($resource, 'amount.value', '');

                    try {
                        $amount = Money::toCents($value, $currency);
                    } catch (InvalidArgumentException $exception) {
                        Log::warning('Payment capture amount could not be parsed.', [
                            'order' => $payment->order->number,
                            'value' => $value,
                            'currency' => $currency,
                        ]);

                        return;
                    }

                    $this->settle($payment, $amount, $currency);
                }
            });
    }

    /**
     * Record and process an event once. A repeated external id, even with a
     * different event type, is acknowledged without running the handler again.
     */
    protected function handleEvent(string $gateway, string $externalId, ?string $type, Request $request, callable $process): Response
    {
        if (PaymentEvent::query()->where('gateway', $gateway)->where('external_id', $externalId)->exists()) {
            return response()->noContent(200);
        }

        try {
            $event = PaymentEvent::query()->create([
                'gateway' => $gateway,
                'external_id' => $externalId,
                'event_type' => $type,
                'payload' => $request->json()->all() ?: null,
                'status' => PaymentEvent::STATUS_RECEIVED,
                'attempts' => 1,
            ]);
        } catch (QueryException $exception) {
            // Another worker claimed the same event between the check and insert.
            if (PaymentEvent::query()->where('gateway', $gateway)->where('external_id', $externalId)->exists()) {
                return response()->noContent(200);
            }

            throw $exception;
        }

        try {
            $process();

            $event->update([
                'status' => PaymentEvent::STATUS_PROCESSED,
                'error' => null,
                'processed_at' => now(),
            ]);

            return response()->noContent(200);
        } catch (Throwable $exception) {
            report($exception);

            $event->update([
                'status' => PaymentEvent::STATUS_FAILED,
                'attempts' => $event->attempts + 1,
                'error' => $exception->getMessage(),
                'processed_at' => null,
            ]);

            return response()->noContent(500);
        }
    }

    /**
     * Prefer the gateway's own event id. Older payloads without one get a hash
     * of the event type and a canonical form of the payload.
     */
    protected function externalId(Request $request, mixed $type, ?string $scope = null): string
    {
        $id = $request->json('id');

        if (is_string($id) && $id !== '') {
            return $id;
        }

        $payload = $this->canonicalize($request->json()->all());

        return hash('sha256', ($scope ?? '').'|'.(is_string($type) ? $type : '').'|'.json_encode($payload));
    }

    protected function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn ($item) => $this->canonicalize($item), $value);
    }

    /** An inactive method still receives callbacks for payments already started. */
    protected function method(string $driver, string $id): PaymentMethod
    {
        return PaymentMethod::query()->where('driver', $driver)->findOrFail($id);
    }

    protected function settle(Payment $payment, int $amount, string $currency): void
    {
        if ($amount !== $payment->order->total || strcasecmp($currency, $payment->order->currency) !== 0) {
            Log::warning('Payment amount mismatch.', [
                'order' => $payment->order->number,
                'amount' => $amount,
                'currency' => $currency,
            ]);

            return;
        }

        if ($payment->status !== Payment::STATUS_PAID) {
            $payment->markPaid();
        }

        $this->markPaid->handle($payment->order);
    }

    protected function abandon(Payment $payment): void
    {
        if ($payment->status === Payment::STATUS_PAID) {
            return;
        }

        $payment->markExpired();
        $order = $payment->order->fresh();

        if ($order->status === OrderStatus::Pending && $order->payment_status === PaymentStatus::Unpaid) {
            $this->changeStatus->handle($order, OrderStatus::Cancelled);
        }
    }
}
