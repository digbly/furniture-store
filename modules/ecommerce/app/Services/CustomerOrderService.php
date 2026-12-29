<?php

namespace Modules\Ecommerce\Services;

use Illuminate\Database\Eloquent\Builder;
use Modules\Ecommerce\Actions\ChangeOrderStatus;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Support\CommerceException;

class CustomerOrderService
{
    public function __construct(
        protected ChangeOrderStatus $changeStatus
    ) {}

    /**
     * A customer may only cancel their own unpaid pending or confirmed order.
     */
    public function cancel(Order $order, string $userId): Order
    {
        if ((string) $order->user_id !== $userId) {
            throw CommerceException::make('status_transition');
        }

        if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Confirmed], true)) {
            throw CommerceException::make('status_transition');
        }

        if ($order->payment_status !== PaymentStatus::Unpaid) {
            throw CommerceException::make('status_transition');
        }

        return $this->changeStatus->handle(
            $order,
            OrderStatus::Cancelled,
            $userId,
            'Cancelled by customer'
        );
    }

    /**
     * @return Builder<Order>
     */
    public function forUser(string $userId): Builder
    {
        return Order::query()
            ->where('user_id', $userId)
            ->orderByDesc('created_at');
    }
}
