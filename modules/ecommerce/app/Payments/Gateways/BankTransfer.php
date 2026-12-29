<?php

namespace Modules\Ecommerce\Payments\Gateways;

use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Payments\PaymentGateway;
use Modules\Ecommerce\Payments\PaymentIntent;
use Modules\Ecommerce\Support\Currency;

class BankTransfer implements PaymentGateway
{
    public function key(): string
    {
        return 'bank_transfer';
    }

    public function label(): string
    {
        return __('ecommerce.gateways.bank_transfer');
    }

    public function fields(): array
    {
        return [];
    }

    /** The bank details are the method's translated instructions. */
    public function isConfigured(PaymentMethod $method): bool
    {
        return filled($method->displayInstructions());
    }

    public function isOnline(): bool
    {
        return false;
    }

    public function supportsCurrency(string $currency): bool
    {
        return Currency::isSupported($currency);
    }

    public function initiate(Order $order, PaymentMethod $method, string $returnUrl, string $cancelUrl): PaymentIntent
    {
        return new PaymentIntent(instructions: $method->displayInstructions()."\n"
            .__('ecommerce.gateways.bank_reference', ['number' => $order->number]));
    }
}
