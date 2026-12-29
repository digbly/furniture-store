<?php

namespace Modules\Ecommerce\Tests\Feature;

use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\CouponUsage;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\StockMovement;
use Modules\Ecommerce\Models\StockReservation;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Services\CouponService;
use Modules\Ecommerce\Services\InventoryService;
use Modules\Ecommerce\Support\CommerceException;

class InventoryCouponTest extends TestCase
{
    public function test_adjust_records_movements_and_refuses_negative_stock(): void
    {
        $inventory = app(InventoryService::class);
        $variant = $this->variant(stock: 5);

        $variant = $inventory->adjust($variant, 3, StockMovement::TYPE_PURCHASE, 'restock');
        $this->assertSame(8, $variant->stock);

        try {
            $inventory->adjust($variant, -10, StockMovement::TYPE_ADJUSTMENT);
            $this->fail('Negative stock should be refused without backorders.');
        } catch (CommerceException) {
        }

        $this->assertSame(8, $variant->fresh()->stock);
        $history = $inventory->history($variant);
        $this->assertCount(1, $history);
        $this->assertSame([StockMovement::TYPE_PURCHASE, 3, 'restock'], [$history[0]->type, $history[0]->quantity, $history[0]->note]);
    }

    public function test_backorder_allows_negative_stock(): void
    {
        $inventory = app(InventoryService::class);
        $variant = $this->variant(stock: 1);
        $variant->update(['allow_backorder' => true]);

        $variant = $inventory->recordSale($variant, 3);

        $this->assertSame(-2, $variant->stock);
        $this->assertSame(StockMovement::TYPE_SALE, $inventory->history($variant)->last()->type);
    }

    public function test_sale_and_cancel_update_stock_and_reject_invalid_quantity(): void
    {
        $inventory = app(InventoryService::class);
        $variant = $this->variant(stock: 5);

        $inventory->recordSale($variant, 2);
        $this->assertSame(3, $variant->fresh()->stock);

        $inventory->recordCancel($variant, 2);
        $this->assertSame(5, $variant->fresh()->stock);

        $this->expectException(CommerceException::class);
        $inventory->recordSale($variant, 0);
    }

    public function test_reservations_reduce_available_stock_and_release_restores_it(): void
    {
        $inventory = app(InventoryService::class);
        $variant = $this->variant(stock: 5);

        $reservation = $inventory->reserve($variant, 2, Order::class, 'holder-1', 30);

        $this->assertSame(3, $inventory->availableStock($variant));
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertTrue($reservation->isActive());

        try {
            $inventory->reserve($variant, 4, Order::class, 'holder-2');
            $this->fail('Reservations cannot exceed availability.');
        } catch (CommerceException) {
        }

        $inventory->release($reservation);
        $this->assertNotNull($reservation->fresh()->released_at);
        $this->assertSame(5, $inventory->availableStock($variant));
        $this->assertSame(0, StockReservation::query()->active()->count());
    }

    public function test_expired_reservations_are_ignored_and_released_on_next_reserve(): void
    {
        $inventory = app(InventoryService::class);
        $variant = $this->variant(stock: 5);

        $first = $inventory->reserve($variant, 3, Order::class, 'holder-1', 30);
        $first->update(['expires_at' => now()->subMinute()]);

        $this->assertSame(5, $inventory->availableStock($variant));
        $this->assertSame(0, StockReservation::query()->active()->count());

        $inventory->reserve($variant, 4, Order::class, 'holder-2', 30);
        $this->assertNotNull($first->fresh()->released_at);
        $this->assertSame(1, $inventory->availableStock($variant));
    }

    public function test_backorder_variant_can_be_over_reserved(): void
    {
        $inventory = app(InventoryService::class);
        $variant = $this->variant(stock: 1);
        $variant->update(['allow_backorder' => true]);

        $inventory->reserve($variant, 3, Order::class, 'holder-1');

        $this->assertSame(-2, $inventory->availableStock($variant));
    }

    public function test_low_stock_respects_per_variant_threshold(): void
    {
        $inventory = app(InventoryService::class);
        $low = $this->variant(stock: 2);
        $low->update(['low_stock_threshold' => 3]);

        $fine = $this->variant(stock: 4);
        $fine->update(['low_stock_threshold' => 3]);

        $unset = $this->variant(stock: 1);

        $ids = $inventory->lowStock()->pluck('id')->all();
        $this->assertContains($low->id, $ids);
        $this->assertNotContains($fine->id, $ids);
        $this->assertNotContains($unset->id, $ids);

        // A per-variant threshold still wins over the passed fallback.
        $ids = $inventory->lowStock(5)->pluck('id')->all();
        $this->assertContains($low->id, $ids);
        $this->assertNotContains($fine->id, $ids);
        $this->assertContains($unset->id, $ids);
    }

    public function test_existing_coupon_resolution_limits_still_work(): void
    {
        $service = app(CouponService::class);
        $coupon = Coupon::query()->create([
            'code' => 'SAVE10', 'type' => 'percent', 'value' => 10,
            'min_subtotal' => 1000, 'max_discount' => 150,
        ]);

        [$resolved, $discount] = $service->resolve('save10', 2000, null);
        $this->assertSame($coupon->id, $resolved->id);
        $this->assertSame(150, $discount);

        try {
            $service->resolve('SAVE10', 500, null);
            $this->fail('Minimum subtotal should be enforced.');
        } catch (CommerceException) {
        }

        $coupon->update(['is_active' => false]);
        $this->expectException(CommerceException::class);
        $service->resolve('SAVE10', 2000, null);
    }

    public function test_scoped_coupon_only_discounts_eligible_product_lines(): void
    {
        $service = app(CouponService::class);
        $eligible = $this->variant(price: 1000, stock: 10);
        $other = $this->variant(price: 500, stock: 10);

        $coupon = Coupon::query()->create([
            'code' => 'BOOTS', 'type' => 'percent', 'value' => 10,
            'min_subtotal' => 1500,
        ]);
        $coupon->products()->attach($eligible->product_id);

        $lines = [
            ['variant_id' => $eligible->id, 'unit_price' => 1000, 'quantity' => 2],
            ['variant_id' => $other->id, 'unit_price' => 500, 'quantity' => 1],
        ];

        [, $discount] = $service->resolve('BOOTS', 2500, null, lines: $lines);
        $this->assertSame(200, $discount);

        // The eligible subtotal is 2000, below the 2500 minimum.
        $coupon->update(['min_subtotal' => 2500]);

        try {
            $service->resolve('BOOTS', 2500, null, lines: $lines);
            $this->fail('Minimum subtotal should be based on eligible lines.');
        } catch (CommerceException) {
        }

        // Legacy callers without lines keep the old behavior.
        [, $legacy] = $service->resolve('BOOTS', 2500, null);
        $this->assertSame(250, $legacy);
    }

    public function test_scoped_coupon_by_category_and_no_eligible_lines_is_invalid(): void
    {
        $service = app(CouponService::class);
        $variant = $this->variant(price: 1000, stock: 10);
        $category = Category::query()->create(['position' => 0]);
        $variant->product->categories()->attach($category->id);

        $coupon = Coupon::query()->create(['code' => 'CATS', 'type' => 'fixed', 'value' => 300]);
        $coupon->categories()->attach($category->id);

        $lines = [['variant_id' => $variant->id, 'unit_price' => 1000, 'quantity' => 1]];
        [, $discount] = $service->resolve('CATS', 1000, null, lines: $lines);
        $this->assertSame(300, $discount);

        $other = $this->variant(price: 1000, stock: 10);

        $this->expectException(CommerceException::class);
        $service->resolve('CATS', 1000, null, lines: [
            ['variant_id' => $other->id, 'unit_price' => 1000, 'quantity' => 1],
        ]);
    }

    public function test_free_shipping_coupon_gives_zero_discount(): void
    {
        $service = app(CouponService::class);
        $coupon = Coupon::query()->create([
            'code' => 'SHIP', 'type' => 'fixed', 'value' => 500, 'free_shipping' => true,
        ]);

        [$resolved, $discount] = $service->resolve('SHIP', 2000, null);

        $this->assertSame($coupon->id, $resolved->id);
        $this->assertSame(0, $discount);
        $this->assertTrue($service->isFreeShipping($resolved));
        $this->assertSame(0, $service->discount($coupon, 2000));
    }

    public function test_record_usage_persists_audit_row(): void
    {
        $service = app(CouponService::class);
        $coupon = Coupon::query()->create(['code' => 'AUDIT', 'type' => 'fixed', 'value' => 100]);
        $user = $this->customer();
        $order = Order::query()->create([
            'number' => 'ORD-AUDIT',
            'user_id' => $user->id,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
            'currency' => 'USD',
            'subtotal' => 1000,
            'discount' => 100,
            'total' => 900,
            'coupon_id' => $coupon->id,
            'coupon_code' => $coupon->code,
            'customer_name' => 'Jane',
            'customer_email' => 'jane@example.com',
        ]);

        $service->recordUsage($coupon, $user->id, $order->id, 100);

        $usage = CouponUsage::query()->sole();
        $this->assertSame([$coupon->id, $user->id, $order->id, 100], [
            $usage->coupon_id, $usage->user_id, $usage->order_id, $usage->discount,
        ]);
        $this->assertSame(1, $coupon->usages()->count());
    }

    public function test_auto_coupons_respect_limits_and_scoping(): void
    {
        $service = app(CouponService::class);
        $variant = $this->variant(price: 1000, stock: 10);
        $other = $this->variant(price: 1000, stock: 10);
        $lines = [['variant_id' => $variant->id, 'unit_price' => 1000, 'quantity' => 2]];

        $ok = Coupon::query()->create([
            'code' => 'AUTO1', 'type' => 'fixed', 'value' => 50,
            'auto_apply' => true, 'stackable' => false,
        ]);
        Coupon::query()->create([
            'code' => 'MANUAL', 'type' => 'fixed', 'value' => 50, 'auto_apply' => false,
        ]);
        $usedUp = Coupon::query()->create([
            'code' => 'USEDUP', 'type' => 'fixed', 'value' => 50,
            'auto_apply' => true, 'usage_limit' => 1,
        ]);
        $usedUp->increment('used_count');
        $scoped = Coupon::query()->create([
            'code' => 'WRONGP', 'type' => 'fixed', 'value' => 50, 'auto_apply' => true,
        ]);
        $scoped->products()->attach($other->product_id);

        $coupons = $service->autoCoupons(null, 2000, $lines);

        $this->assertCount(1, $coupons);
        $this->assertSame($ok->id, $coupons[0]->id);
        $this->assertFalse($coupons[0]->stackable);
    }
}
