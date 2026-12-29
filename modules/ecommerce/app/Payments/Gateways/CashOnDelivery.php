<?php

namespace Modules\Ecommerce\Payments\Gateways;

use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Payments\PaymentGateway;
use Modules\Ecommerce\Payments\PaymentIntent;
use Modules\Ecommerce\Support\Currency;

class CashOnDelivery implements PaymentGateway
{
    public function key(): string
    {
        return 'cod';
    }

    public function label(): string
    {
        return __('ecommerce.gateways.cod');
    }

    public function fields(): array
    {
        return [];
    }

    public function isConfigured(PaymentMethod $method): bool
    {
        return true;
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
        return new PaymentIntent(instructions: $method->displayInstructions());
    }
}
