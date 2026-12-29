<?php

namespace Modules\Ecommerce\Tests\Feature;

use Modules\Ecommerce\Actions\PlaceOrder;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Mail\OrderNotification;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Services\CustomerOrderService;
use Modules\Ecommerce\Services\DashboardReportService;
use Modules\Ecommerce\Services\OrderExportService;
use Modules\Ecommerce\Services\OrderHistoryService;
use Modules\Ecommerce\Services\OrderInvoiceService;
use Modules\Ecommerce\Services\OrderNotifier;
use Modules\Ecommerce\Support\CommerceException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class BackendOpsTest extends TestCase
{
    protected function makeOrder(array $attributes = []): Order
    {
        static $sequence = 0;
        $sequence++;

        $createdAt = $attributes['created_at'] ?? null;
        unset($attributes['created_at']);

        $order = Order::query()->create(array_merge([
            'number' => 'ORD-TEST-'.$sequence,
            'user_id' => $this->customer()->id,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => 'cod',
            'payment_method_name' => 'Cash on delivery',
            'currency' => 'USD',
            'subtotal' => 2000,
            'discount' => 0,
            'total' => 2000,
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
        ], $attributes));

        if ($createdAt !== null) {
            $order->forceFill(['created_at' => $createdAt])->save();
        }

        return $order->refresh();
    }

    public function test_history_records_status_and_payment_snapshots_with_actor(): void
    {
        $order = $this->makeOrder();
        $actor = $this->customer(true);
        $history = app(OrderHistoryService::class);

        $entry = $history->record($order, 'pending', 'confirmed', 'Approved', $actor);

        $this->assertSame($order->id, $entry->order_id);
        $this->assertSame('pending', $entry->from_status);
        $this->assertSame('confirmed', $entry->to_status);
        $this->assertSame('unpaid', $entry->to_payment_status);
        $this->assertSame('unpaid', $entry->from_payment_status);
        $this->assertSame('Approved', $entry->note);
        $this->assertSame($actor::class, $entry->actor_type);
        $this->assertSame((string) $actor->id, $entry->actor_id);

        $history->record($order, 'confirmed', 'completed', null, 'user-123');

        $all = $history->history($order);
        $this->assertCount(2, $all);
        $this->assertSame('pending', $all[0]->from_status);
        $this->assertSame('confirmed', $all[1]->from_status);
        $this->assertSame('user', $all[1]->actor_type);
        $this->assertSame('user-123', $all[1]->actor_id);
    }

    public function test_notifier_sends_mail_with_order_details_and_admin_recipient(): void
    {
        Mail::fake();
        config()->set('ecommerce.admin_email', 'admin@example.com');
        $order = $this->makeOrder(['total' => 1234]);

        $notifier = app(OrderNotifier::class);
        $notifier->orderPlaced($order);
        $notifier->orderPaid($order);
        $notifier->statusChanged($order);
        $notifier->orderCancelled($order);
        $notifier->paymentRefunded($order);

        Mail::assertSent(OrderNotification::class, 10);

        Mail::assertSent(OrderNotification::class, function (OrderNotification $mail) use ($order) {
            return $mail->hasTo('jane@example.com')
                && str_contains($mail->bodyText, $order->number)
                && str_contains($mail->bodyText, 'USD 12.34');
        });
        Mail::assertSent(OrderNotification::class, fn (OrderNotification $mail) => $mail->hasTo('admin@example.com'));
    }

    public function test_notifier_skips_invalid_email_without_throwing(): void
    {
        Mail::fake();
        $order = $this->makeOrder(['customer_email' => 'not-an-email']);

        app(OrderNotifier::class)->orderPlaced($order);

        Mail::assertNothingSent();
    }

    public function test_customer_can_cancel_own_unpaid_order_and_stock_is_restored(): void
    {
        $this->enable('cod');
        $variant = $this->variant(price: 1000, stock: 5);
        $user = $this->customer();
        $order = app(PlaceOrder::class)->handle($user->id, [$variant->id => 2], $this->method('cod'), $this->contact());

        $cancelled = app(CustomerOrderService::class)->cancel($order, $user->id);

        $this->assertSame(OrderStatus::Cancelled, $cancelled->status);
        $this->assertNotNull($cancelled->fresh()->cancelled_at);
        $this->assertSame(5, $variant->fresh()->stock);

        $history = app(OrderHistoryService::class)->history($cancelled);
        $this->assertCount(1, $history);
        $this->assertSame('pending', $history[0]->from_status);
        $this->assertSame('cancelled', $history[0]->to_status);
        $this->assertSame($user->id, $history[0]->actor_id);
    }

    public function test_customer_cannot_cancel_another_customers_order(): void
    {
        $order = $this->makeOrder();
        $other = $this->customer();

        try {
            app(CustomerOrderService::class)->cancel($order, $other->id);
            $this->fail('Expected ownership rejection.');
        } catch (CommerceException) {
        }

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_customer_cannot_cancel_paid_or_completed_or_cancelled_order(): void
    {
        $user = $this->customer();
        $service = app(CustomerOrderService::class);

        $paid = $this->makeOrder(['user_id' => $user->id, 'payment_status' => PaymentStatus::Paid]);
        $completed = $this->makeOrder(['user_id' => $user->id, 'status' => OrderStatus::Completed]);
        $cancelled = $this->makeOrder(['user_id' => $user->id, 'status' => OrderStatus::Cancelled]);

        foreach ([$paid, $completed, $cancelled] as $order) {
            try {
                $service->cancel($order, $user->id);
                $this->fail('Expected cancellation rejection.');
            } catch (CommerceException) {
            }
        }

        $this->assertSame(PaymentStatus::Paid, $paid->fresh()->payment_status);
        $this->assertSame(OrderStatus::Completed, $completed->fresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $cancelled->fresh()->status);
    }

    public function test_for_user_lists_only_that_users_orders(): void
    {
        $user = $this->customer();
        $mine = $this->makeOrder(['user_id' => $user->id]);
        $this->makeOrder();

        $orders = app(CustomerOrderService::class)->forUser($user->id)->get();

        $this->assertCount(1, $orders);
        $this->assertSame($mine->id, $orders->first()->id);
    }

    public function test_invoice_data_html_and_csv_escape_untrusted_values(): void
    {
        $order = $this->makeOrder([
            'customer_name' => '<script>alert("x")</script>',
            'customer_address' => '1 <b>Main</b> St',
            'subtotal' => 3000,
            'discount' => 500,
            'total' => 2500,
        ]);
        $order->items()->createMany([
            ['product_name' => 'Boot <img src=x onerror=alert(1)>', 'variant_label' => 'Red', 'sku' => 'SKU-1', 'unit_price' => 1500, 'quantity' => 2, 'total' => 3000],
        ]);

        $invoice = app(OrderInvoiceService::class);
        $data = $invoice->data($order);
        $this->assertSame(3000, $data['subtotal']);
        $this->assertSame(500, $data['discount']);
        $this->assertSame(2500, $data['total']);
        $this->assertTrue($data['tax_total'] === null || $data['tax_total'] === 0);
        $this->assertTrue($data['shipping_total'] === null || $data['shipping_total'] === 0);
        $this->assertSame('USD', $data['currency']);
        $this->assertCount(1, $data['items']);

        $html = $invoice->renderHtml($order);
        $this->assertStringContainsString('Invoice '.$order->number, $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('USD 25.00', $html);

        $csv = $invoice->toCsv($order);
        $this->assertStringContainsString($order->number, $csv);
        $this->assertStringContainsString('"<script>alert(""x"")</script>"', $csv);
    }

    public function test_order_export_csv_contains_rows_and_neutralises_formula_injection(): void
    {
        $a = $this->makeOrder([
            'customer_name' => '=CMD("calc")',
            'customer_email' => 'a@example.com',
            'status' => OrderStatus::Confirmed,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => now(),
            'subtotal' => 1500,
            'discount' => 100,
            'total' => 1400,
        ]);
        $b = $this->makeOrder(['customer_name' => 'Comma, "Quote"', 'total' => 0]);

        $csv = app(OrderExportService::class)->toCsv([$a, $b]);
        $lines = preg_split('/\R/', trim($csv));

        $this->assertCount(3, $lines);
        $this->assertStringContainsString('number,customer_name', $lines[0]);
        $this->assertStringContainsString("'=CMD(\"\"calc\"\")", $lines[1]);
        $this->assertStringContainsString('confirmed,paid', $lines[1]);
        $this->assertStringContainsString('"Comma, ""Quote"""', $lines[2]);
    }

    public function test_dashboard_summary_computes_revenue_counts_products_and_daily(): void
    {
        Carbon::setTestNow('2026-12-28 12:00:00');

        $from = Carbon::parse('2026-12-01 00:00:00');
        $to = Carbon::parse('2026-12-28 23:59:59');

        $paid = $this->makeOrder([
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse('2026-12-10 09:00:00'),
            'total' => 5000,
            'created_at' => Carbon::parse('2026-12-09 09:00:00'),
        ]);
        $paid->items()->createMany([
            ['product_name' => 'Boot', 'sku' => 'BOOT-1', 'unit_price' => 2000, 'quantity' => 2, 'total' => 4000],
            ['product_name' => 'Hat', 'sku' => 'HAT-1', 'unit_price' => 1000, 'quantity' => 1, 'total' => 1000],
        ]);
        $paid2 = $this->makeOrder([
            'status' => OrderStatus::Confirmed,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse('2026-12-10 15:00:00'),
            'total' => 3000,
            'created_at' => Carbon::parse('2026-12-10 10:00:00'),
        ]);
        $paid2->items()->create([
            'product_name' => 'Boot', 'sku' => 'BOOT-1', 'unit_price' => 3000, 'quantity' => 1, 'total' => 3000,
        ]);

        $pending = $this->makeOrder([
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'total' => 2000,
            'created_at' => Carbon::parse('2026-12-11 10:00:00'),
        ]);

        // Outside range, must be ignored.
        $outside = $this->makeOrder([
            'status' => OrderStatus::Confirmed,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => Carbon::parse('2026-11-15 10:00:00'),
            'total' => 9000,
            'created_at' => Carbon::parse('2026-11-15 10:00:00'),
        ]);

        $summary = app(DashboardReportService::class)->summary($from, $to);

        $this->assertSame(8000, $summary['revenue_paid']);
        $this->assertSame(2, $summary['paid_orders_count']);
        $this->assertSame(4000, $summary['average_order_value']);
        $this->assertSame(1, $summary['orders_count']['completed']);
        $this->assertSame(1, $summary['orders_count']['pending']);
        $this->assertSame(1, $summary['orders_count']['confirmed']);
        $this->assertSame(2, $summary['payment_counts']['paid']);
        $this->assertSame(1, $summary['payment_counts']['unpaid']);
        $this->assertSame(0, $summary['payment_counts']['refunded']);

        $this->assertSame('Boot', $summary['top_products'][0]['product_name']);
        $this->assertSame('BOOT-1', $summary['top_products'][0]['sku']);
        $this->assertSame(3, $summary['top_products'][0]['quantity']);
        $this->assertSame(7000, $summary['top_products'][0]['total']);
        $this->assertSame('HAT-1', $summary['top_products'][1]['sku']);

        $this->assertCount(1, $summary['daily_revenue']);
        $this->assertSame('2026-12-10', $summary['daily_revenue'][0]['date']);
        $this->assertSame(8000, $summary['daily_revenue'][0]['total']);

        Carbon::setTestNow();
    }
}
