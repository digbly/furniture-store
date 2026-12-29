<?php

namespace Modules\Ecommerce\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Refunded = 'refunded';

    public function label(): string
    {
        return __('ecommerce.payment_status.'.$this->value);
    }
}
