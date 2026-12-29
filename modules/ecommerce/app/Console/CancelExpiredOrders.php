<?php

namespace Modules\Ecommerce\Console;

use Digbly\Core\Facades\Setting;
use Illuminate\Console\Command;
use Modules\Ecommerce\Actions\ChangeOrderStatus;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Payments\PaymentManager;
use Modules\Ecommerce\Support\CommerceException;

class CancelExpiredOrders extends Command
{
    /** Stripe sessions live for 24 hours, so a shorter window could cancel a payable order. */
    public const MIN_HOURS = 25;

    protected $signature = 'ecommerce:cancel-expired-orders';

    protected $description = 'Cancel unpaid online orders and release their stock';

    public function handle(PaymentManager $payments, ChangeOrderStatus $changeStatus): int
    {
        $hours = max(self::MIN_HOURS, (int) Setting::integer('ecommerce_unpaid_expiry_hours', self::MIN_HOURS));
        $online = array_keys(array_filter($payments->all(), fn ($gateway) => $gateway->isOnline()));
        $cancelled = $this->cancelStale($online, $hours, $changeStatus);

        // Offline orders never had a gateway session to protect; cancelling
        // abandoned ones is opt-in so COD/bank orders are not lost by accident.
        $offlineHours = Setting::integer('ecommerce_offline_expiry_hours');
        if ($offlineHours !== null && $offlineHours > 0) {
            $offline = array_keys(array_filter($payments->all(), fn ($gateway) => ! $gateway->isOnline()));
            $cancelled += $this->cancelStale($offline, $offlineHours, $changeStatus);
        }

        $this->info("Cancelled {$cancelled} order(s).");

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $drivers
     */
    protected function cancelStale(array $drivers, int $hours, ChangeOrderStatus $changeStatus): int
    {
        if ($drivers === []) {
            return 0;
        }

        $cutoff = now()->subHours($hours);
        $cancelled = 0;

        Order::query()
            ->where('status', OrderStatus::Pending->value)
            ->where('payment_status', PaymentStatus::Unpaid->value)
            ->whereIn('payment_method', $drivers)
            ->where('created_at', '<', $cutoff)
            ->whereDoesntHave('payments', fn ($query) => $query->where('status', 'pending')->where('created_at', '>=', $cutoff))
            ->eachById(function (Order $order) use ($changeStatus, &$cancelled): void {
                try {
                    $changeStatus->handle($order, OrderStatus::Cancelled);
                    $cancelled++;
                } catch (CommerceException) {
                    // Changed by someone else since it was selected.
                }
            });

        return $cancelled;
    }
}
