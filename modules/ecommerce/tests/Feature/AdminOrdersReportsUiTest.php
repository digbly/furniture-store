<?php

namespace Modules\Ecommerce\Tests\Feature;

use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\OrderStatusHistory;
use Modules\Ecommerce\Models\OrderTaxLine;

class AdminOrdersReportsUiTest extends TestCase
{
    public function test_order_detail_shows_shipping_tax_and_history(): void
    {
        $admin = $this->customer(admin: true);
        $order = $this->makeOrder([
            'status' => OrderStatus::Confirmed,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => now(),
            'subtotal' => 3000,
            'total' => 4250,
            'shipping_method' => 'Express',
            'shipping_total' => 500,
            'tax_total' => 750,
            'shipping_country' => 'US',
            'shipping_region' => 'CA',
            'shipping_city' => 'Los Angeles',
            'shipping_postcode' => '90001',
        ]);

        OrderTaxLine::query()->create([
            'order_id' => $order->id,
            'name' => 'VAT',
            'rate_basis_points' => 2500,
            'taxable_amount' => 3000,
            'amount' => 750,
        ]);

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => OrderStatus::Pending->value,
            'to_status' => OrderStatus::Confirmed->value,
            'from_payment_status' => PaymentStatus::Unpaid->value,
            'to_payment_status' => PaymentStatus::Paid->value,
            'note' => 'Confirmed by phone',
            'actor_type' => 'user',
            'actor_id' => $admin->id,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.orders.show', $order))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('Confirmed')
            ->assertSee('Express')
            ->assertSee('VAT')
            ->assertSee('Los Angeles')
            ->assertSee('Confirmed by phone');
    }

    public function test_order_detail_handles_missing_history_and_tax(): void
    {
        $admin = $this->customer(admin: true);
        $order = $this->makeOrder(['total' => 1000, 'subtotal' => 1000]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.orders.show', $order))
            ->assertOk()
            ->assertSee($order->number);
    }

    public function test_invoice_renders_html_and_escapes_product_name(): void
    {
        $admin = $this->customer(admin: true);
        $order = $this->makeOrder(['number' => 'ORD-INV-1', 'total' => 2000, 'subtotal' => 2000]);
        $order->items()->create([
            'product_name' => 'Boot <script>alert(1)</script>',
            'variant_label' => 'Red',
            'sku' => 'SKU-1',
            'unit_price' => 2000,
            'quantity' => 1,
            'total' => 2000,
        ]);

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.orders.invoice', $order))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8');

        $html = $response->getContent();
        $this->assertStringContainsString('Invoice ORD-INV-1', $html);
        $this->assertStringContainsString('Boot &lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public function test_orders_export_csv_respects_filters(): void
    {
        $admin = $this->customer(admin: true);
        $included = $this->makeOrder(['number' => 'ORD-EXP-1', 'status' => OrderStatus::Pending, 'total' => 1000, 'subtotal' => 1000]);
        $excluded = $this->makeOrder(['number' => 'ORD-EXP-2', 'status' => OrderStatus::Cancelled, 'total' => 2000, 'subtotal' => 2000]);

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.orders.export', ['status' => 'pending']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString('attachment; filename="orders-', (string) $response->headers->get('Content-Disposition'));
        $csv = $response->getContent();
        $this->assertStringContainsString($included->number, $csv);
        $this->assertStringNotContainsString($excluded->number, $csv);
    }

    public function test_orders_index_shows_export_link_with_filters(): void
    {
        $admin = $this->customer(admin: true);

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.orders.index', ['status' => 'pending', 'search' => 'ORD']))
            ->assertOk()
            ->assertSee(e(route('admin.ecommerce.orders.export', ['status' => 'pending', 'search' => 'ORD'])), false);
    }

    public function test_reports_index_shows_revenue_and_counts(): void
    {
        $admin = $this->customer(admin: true);
        $order = $this->makeOrder([
            'number' => 'ORD-REP-1',
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => now(),
            'subtotal' => 4250,
            'total' => 4250,
        ]);
        $order->items()->create([
            'product_name' => 'Trail Boot',
            'sku' => 'TB-1',
            'unit_price' => 4250,
            'quantity' => 1,
            'total' => 4250,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.reports.index'))
            ->assertOk()
            ->assertSee('42.50')
            ->assertSee('Trail Boot')
            ->assertSee('TB-1');

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.reports.index', ['from' => 'not-a-date', 'to' => '']))
            ->assertOk()
            ->assertSee('Trail Boot');
    }

    public function test_unauthorized_customer_cannot_access_orders_reports_or_invoice(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->customer(), 'web')
            ->get(route('admin.ecommerce.orders.show', $order))
            ->assertForbidden();

        $this->actingAs($this->customer(), 'web')
            ->get(route('admin.ecommerce.orders.invoice', $order))
            ->assertForbidden();

        $this->actingAs($this->customer(), 'web')
            ->get(route('admin.ecommerce.orders.export'))
            ->assertForbidden();

        $this->actingAs($this->customer(), 'web')
            ->get(route('admin.ecommerce.reports.index'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeOrder(array $attributes = []): Order
    {
        return Order::query()->create($attributes + [
            'number' => 'ORD-'.uniqid(),
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => 'cod',
            'currency' => 'USD',
            'customer_name' => 'Jane Doe',
            'customer_email' => 'jane@example.com',
            'subtotal' => 1000,
            'discount' => 0,
            'total' => 1000,
        ]);
    }
}
