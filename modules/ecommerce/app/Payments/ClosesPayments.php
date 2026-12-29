<?php

namespace Modules\Ecommerce\Payments;

use Modules\Ecommerce\Models\Payment;
use Modules\Ecommerce\Models\PaymentMethod;

/**
 * A gateway whose pending payments stay payable until they are closed.
 */
interface ClosesPayments
{
    /** Returns false when the payment may still be, or already was, paid. */
    public function close(Payment $payment, PaymentMethod $method): bool;
}
