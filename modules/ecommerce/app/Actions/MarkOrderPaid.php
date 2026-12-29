<?php

namespace Modules\Ecommerce\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Payments\PaymentManager;
use Modules\Ecommerce\Services\OrderNotifier;

class MarkOrderPaid
{
    public function __construct(
        protected PaymentManager $payments,
        protected OrderNotifier $notifier
    ) {}

    /**
     * Safe to call repeatedly: only an unpaid order changes. Money that arrives
     * for a cancelled order is recorded so an admin can refund it.
     */
    public function handle(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ($order->payment_status !== PaymentStatus::Unpaid) {
                return;
            }

            $order->update(['payment_status' => PaymentStatus::Paid, 'paid_at' => now()]);

            // A session still open would let the customer pay a second time.
            DB::afterCommit(fn () => $this->payments->closePending($order));

            if ($order->status === OrderStatus::Cancelled) {
                Log::warning('Payment received for a cancelled order; refund required.', ['order' => $order->number]);
            }

            DB::afterCommit(fn () => $this->notifier->orderPaid($order));

            do_action('ecommerce.order.paid', $order);
        });
    }
}
