<?php

namespace Modules\Ecommerce\Services;

use Carbon\Carbon;
use Illuminate\Support\Carbon as SupportCarbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Support\CommerceException;
use Modules\Ecommerce\Support\Currency;

class DashboardReportService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(?Carbon $from = null, ?Carbon $to = null): array
    {
        $from ??= SupportCarbon::now()->startOfMonth();
        $to ??= SupportCarbon::now()->endOfDay();

        $paidQuery = fn () => DB::table('ecommerce_orders')
            ->where('payment_status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$from, $to]);

        $revenuePaid = (int) ($paidQuery()->selectRaw('SUM(COALESCE(base_total, total)) as aggregate')->value('aggregate') ?? 0);
        $paidCount = (int) $paidQuery()->count();

        $ordersInRange = fn () => DB::table('ecommerce_orders')
            ->whereBetween('created_at', [$from, $to]);

        $ordersCount = [];
        foreach (OrderStatus::cases() as $case) {
            $ordersCount[$case->value] = 0;
        }
        foreach ($ordersInRange()->select('status', DB::raw('COUNT(*) as aggregate'))->groupBy('status')->get() as $row) {
            $ordersCount[(string) $row->status] = (int) $row->aggregate;
        }

        $paymentCounts = [];
        foreach (PaymentStatus::cases() as $case) {
            $paymentCounts[$case->value] = 0;
        }
        foreach ($ordersInRange()->select('payment_status', DB::raw('COUNT(*) as aggregate'))->groupBy('payment_status')->get() as $row) {
            $paymentCounts[(string) $row->payment_status] = (int) $row->aggregate;
        }

        $topProducts = $this->topProducts($from, $to);

        $dateExpression = DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m-%d', paid_at)"
            : 'DATE(paid_at)';

        $dailyRevenue = $paidQuery()
            ->select(DB::raw($dateExpression.' as day'), DB::raw('SUM(COALESCE(base_total, total)) as total'))
            ->groupBy(DB::raw($dateExpression))
            ->orderBy('day')
            ->get()
            ->map(fn ($row) => [
                'date' => (string) $row->day,
                'total' => (int) $row->total,
            ])
            ->all();

        return [
            'from' => $from->toDateTimeString(),
            'to' => $to->toDateTimeString(),
            'revenue_paid' => $revenuePaid,
            'paid_orders_count' => $paidCount,
            'average_order_value' => $paidCount > 0 ? (int) round($revenuePaid / $paidCount) : 0,
            'orders_count' => $ordersCount,
            'payment_counts' => $paymentCounts,
            'top_products' => $topProducts,
            'daily_revenue' => $dailyRevenue,
        ];
    }

    /**
     * @return list<array{product_name: string, sku: ?string, quantity: int, total: int}>
     */
    protected function topProducts(Carbon $from, Carbon $to): array
    {
        $baseCurrency = Currency::base();

        $rows = DB::table('ecommerce_order_items as oi')
            ->join('ecommerce_orders as o', 'o.id', '=', 'oi.order_id')
            ->whereBetween('o.created_at', [$from, $to])
            ->select(
                'oi.product_name',
                'oi.sku',
                'oi.quantity',
                'oi.total',
                'o.currency',
                'o.exchange_rate',
                'o.base_currency'
            )
            ->cursor();

        $grouped = [];

        foreach ($rows as $row) {
            $productName = (string) $row->product_name;
            $sku = $row->sku === null ? null : (string) $row->sku;
            $key = $productName."\0".($sku ?? '');

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'product_name' => $productName,
                    'sku' => $sku,
                    'quantity' => 0,
                    'total' => 0,
                ];
            }

            $currency = strtoupper(trim((string) ($row->currency ?? '')));
            $currency = $currency !== '' ? $currency : $baseCurrency;

            $orderBaseCurrency = strtoupper(trim((string) ($row->base_currency ?? '')));
            $orderBaseCurrency = $orderBaseCurrency !== '' ? $orderBaseCurrency : $baseCurrency;

            $itemTotal = (int) $row->total;

            if ($currency === $orderBaseCurrency) {
                // The snapshot already recorded this item in its base currency
                // (including legacy rows such as currency=base_currency=VND with
                // a null exchange rate); converting again would mis-scale it.
                $baseTotal = $itemTotal;
            } else {
                $rate = trim((string) ($row->exchange_rate ?? ''));

                if ($rate === '') {
                    $rate = Currency::rate($currency);
                }

                if ($rate === null) {
                    // Without a usable rate we cannot know the currency's scale,
                    // so skip the contribution instead of guessing 1:1.
                    Log::warning('Report item skipped because its exchange rate is unavailable.', [
                        'product_name' => $productName,
                        'sku' => $sku,
                        'currency' => $currency,
                    ]);
                    $baseTotal = 0;
                } else {
                    try {
                        $baseTotal = Currency::convertToBaseWithRate($itemTotal, $currency, $rate);
                    } catch (CommerceException) {
                        Log::warning('Report item skipped because its exchange rate is invalid.', [
                            'product_name' => $productName,
                            'sku' => $sku,
                            'currency' => $currency,
                        ]);
                        $baseTotal = 0;
                    }
                }
            }

            $grouped[$key]['quantity'] += (int) $row->quantity;
            $grouped[$key]['total'] += $baseTotal;
        }

        $products = array_values($grouped);

        usort($products, fn (array $a, array $b): int => $b['quantity'] <=> $a['quantity']);

        return array_slice($products, 0, 10);
    }
}
