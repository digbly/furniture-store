<?php

namespace Modules\Ecommerce\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\OrderStatusHistory;

class OrderHistoryService
{
    public function record(
        Order $order,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $note = null,
        mixed $actor = null
    ): OrderStatusHistory {
        $fromPayment = $this->statusValue($order->getRawOriginal('payment_status') ?? $order->getAttribute('payment_status'));
        $toPayment = $this->statusValue($order->getAttribute('payment_status'));

        [$actorType, $actorId] = $this->resolveActor($actor);

        return OrderStatusHistory::query()->create([
            'order_id' => $order->getKey(),
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'from_payment_status' => $fromPayment,
            'to_payment_status' => $toPayment,
            'note' => $note,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
        ]);
    }

    /**
     * @return Collection<int, OrderStatusHistory>
     */
    public function history(Order $order): Collection
    {
        return OrderStatusHistory::query()
            ->where('order_id', $order->getKey())
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    protected function resolveActor(mixed $actor): array
    {
        if ($actor === null) {
            return [null, null];
        }

        if ($actor instanceof Model) {
            return [$actor::class, (string) $actor->getKey()];
        }

        if (is_object($actor)) {
            return [$actor::class, null];
        }

        return ['user', (string) $actor];
    }

    protected function statusValue(mixed $value): ?string
    {
        if ($value instanceof OrderStatus || $value instanceof PaymentStatus) {
            return $value->value;
        }

        return $value !== null && $value !== '' ? (string) $value : null;
    }
}
