<?php

namespace Modules\Ecommerce\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\Payment;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Support\CommerceException;
use Modules\Ecommerce\Support\Currency;
use Throwable;

class PaymentManager
{
    /** @var array<string, PaymentGateway> */
    protected array $gateways = [];

    /** Other modules add payment types by registering a gateway here. */
    public function register(PaymentGateway $gateway): void
    {
        $this->gateways[$gateway->key()] = $gateway;
    }

    /**
     * @return array<string, PaymentGateway>
     */
    public function all(): array
    {
        return $this->gateways;
    }

    /**
     * Payment methods a new order can use.
     *
     * @return Collection<int, PaymentMethod>
     */
    public function available(?string $currency = null): Collection
    {
        $currencyCode = $this->currencyCode($currency);

        return PaymentMethod::query()->active()->with('translations')->orderBy('position')->orderBy('created_at')->get()
            ->filter(fn (PaymentMethod $method) => $this->isUsable($method, $currencyCode))
            ->values();
    }

    public function findAvailable(string $id, ?string $currency = null): PaymentMethod
    {
        $method = PaymentMethod::query()->active()->with('translations')->find($id);

        if (! $method || ! $this->isUsable($method, $currency)) {
            throw CommerceException::make('payment_method_unavailable');
        }

        return $method;
    }

    public function isUsable(PaymentMethod $method, ?string $currency = null): bool
    {
        $gateway = $this->gateways[$method->driver] ?? null;

        return $gateway !== null
            && $gateway->isConfigured($method)
            && $gateway->supportsCurrency($this->currencyCode($currency));
    }

    protected function currencyCode(?string $currency): string
    {
        if ($currency === null || trim($currency) === '') {
            return Currency::base();
        }

        return strtoupper(trim($currency));
    }

    public function get(string $key): PaymentGateway
    {
        return $this->gateways[$key] ?? throw CommerceException::make('payment_method_unavailable');
    }

    public function label(string $key): string
    {
        return isset($this->gateways[$key]) ? $this->gateways[$key]->label() : $key;
    }

    /**
     * Best effort: an unreachable gateway must not undo what already happened to
     * the order. Payments left pending are the ones that could not be closed.
     */
    public function closePending(Order $order): void
    {
        $method = $order->method;

        foreach ($order->payments()->where('status', Payment::STATUS_PENDING)->get() as $payment) {
            $gateway = $this->gateways[$payment->gateway] ?? null;

            if (! $gateway instanceof ClosesPayments) {
                continue;
            }

            if (! $method) {
                Log::warning('Payment session could not be closed without a payment method.', [
                    'order' => $order->number,
                    'reference' => $payment->reference,
                ]);

                continue;
            }

            try {
                if (! $gateway->close($payment, $method)) {
                    Log::warning('Payment session could not be closed.', ['order' => $order->number, 'reference' => $payment->reference]);
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    public function hasOpenPayment(Order $order): bool
    {
        $closable = array_keys(array_filter($this->gateways, fn (PaymentGateway $gateway) => $gateway instanceof ClosesPayments));

        if ($closable === []) {
            return false;
        }

        return $order->payments()
            ->where('status', Payment::STATUS_PENDING)
            ->whereIn('gateway', $closable)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }

    public function pay(Order $order, string $returnUrl, string $cancelUrl): PaymentIntent
    {
        if ($order->status === OrderStatus::Cancelled || $order->payment_status !== PaymentStatus::Unpaid) {
            throw CommerceException::make('order_not_payable');
        }

        try {
            $method = $order->method;

            // A method that was switched off still serves the orders already using it.
            if (! $method || ! $this->isUsable($method, $order->currency)) {
                throw CommerceException::make('payment_method_unavailable');
            }

            return $this->get($method->driver)->initiate($order, $method, $returnUrl, $cancelUrl);
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            throw CommerceException::make('gateway_error');
        }
    }
}
