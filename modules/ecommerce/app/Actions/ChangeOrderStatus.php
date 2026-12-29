<?php

namespace Modules\Ecommerce\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Payments\PaymentManager;
use Modules\Ecommerce\Services\InventoryService;
use Modules\Ecommerce\Services\OrderHistoryService;
use Modules\Ecommerce\Services\OrderNotifier;
use Modules\Ecommerce\Support\CommerceException;

class ChangeOrderStatus
{
    public function __construct(
        protected PaymentManager $payments,
        protected InventoryService $inventory,
        protected OrderHistoryService $history,
        protected OrderNotifier $notifier
    ) {}

    /**
     * Cancelling returns stock and coupon usage. The row lock plus the
     * transition check guarantee that happens only once.
     */
    public function handle(Order $order, OrderStatus $status, mixed $actor = null, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $status, $actor, $note): Order {
            $order = Order::query()->with('items')->lockForUpdate()->findOrFail($order->getKey());

            if (! $order->status->canBecome($status)) {
                throw CommerceException::make('status_transition');
            }

            $from = $order->status;
            $order->status = $status;

            if ($status === OrderStatus::Cancelled) {
                $order->cancelled_at = now();

                foreach ($order->items as $item) {
                    if ($item->variant_id !== null) {
                        $variant = Variant::query()->find($item->variant_id);

                        if ($variant !== null) {
                            $this->inventory->recordCancel($variant, $item->quantity, $order);
                        }
                    }
                }

                // Outside the transaction, so no row stays locked during the request.
                DB::afterCommit(fn () => $this->payments->closePending($order));

                if ($order->coupon_id !== null) {
                    Coupon::query()->whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
                }
            }

            $order->save();

            $this->history->record($order, $from->value, $status->value, $note, $actor);

            DB::afterCommit(fn () => match ($status) {
                OrderStatus::Cancelled => $this->notifier->orderCancelled($order),
                OrderStatus::Completed => $this->notifier->statusChanged($order),
                default => null,
            });

            do_action('ecommerce.order.status_changed', $order);

            return $order;
        });
    }
}
