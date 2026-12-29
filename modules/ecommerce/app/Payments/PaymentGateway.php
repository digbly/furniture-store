<?php

namespace Modules\Ecommerce\Payments;

use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\PaymentMethod;

/**
 * A kind of payment. Admins create any number of payment methods from it, each
 * with its own credentials.
 */
interface PaymentGateway
{
    public function key(): string;

    public function label(): string;

    /**
     * Credentials the admin form asks for. Secret values are never sent back to
     * the browser; `options` turns a field into a select.
     *
     * @return array<string, array{label: string, secret?: bool, options?: list<string>}>
     */
    public function fields(): array;

    /** Whether the method has everything it needs to take a payment. */
    public function isConfigured(PaymentMethod $method): bool;

    /** Online gateways leave unpaid orders that expire and release their stock. */
    public function isOnline(): bool;

    /** Whether the gateway can charge orders in the given presentment currency. */
    public function supportsCurrency(string $currency): bool;

    public function initiate(Order $order, PaymentMethod $method, string $returnUrl, string $cancelUrl): PaymentIntent;
}
