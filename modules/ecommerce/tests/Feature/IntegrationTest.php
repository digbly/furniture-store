<?php

namespace Modules\Ecommerce\Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Modules\Ecommerce\Actions\PlaceOrder;
use Modules\Ecommerce\Actions\SaveProduct;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Mail\OrderNotification;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\OrderStatusHistory;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ProductPriceHistory;
use Modules\Ecommerce\Models\ShippingRate;
use Modules\Ecommerce\Models\ShippingZone;
use Modules\Ecommerce\Models\StockMovement;
use Modules\Ecommerce\Models\TaxRate;
use Modules\Ecommerce\Services\CartService;
use Modules\Ecommerce\Support\CommerceException;

class IntegrationTest extends TestCase
{
    public function test_checkout_applies_shipping_tax_inventory_ledger_and_tax_lines(): void
    {
        $this->enable('cod');
        $zone = ShippingZone::query()->create(['name' => 'US', 'countries' => ['US']]);
        $rate = ShippingRate::query()->create(['zone_id' => $zone->id, 'name' => 'Standard', 'type' => 'flat', 'price' => 500]);
        TaxRate::query()->create(['name' => 'Sales tax', 'country' => 'US', 'rate_basis_points' => 1000]);
        $variant = $this->variant(price: 1000, stock: 5);

        $order = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 2],
            $this->method('cod'),
            $this->contact() + ['shipping_country' => 'US', 'shipping_region' => 'CA', 'shipping_city' => 'LA']
        );

        $this->assertSame(2000, $order->subtotal);
        $this->assertSame(500, $order->shipping_total);
        $this->assertSame(200, $order->tax_total);
        $this->assertSame(2700, $order->total);
        $this->assertSame($rate->id, $order->shipping_rate_id);
        $this->assertSame('Standard', $order->shipping_method);
        $this->assertSame('US', $order->shipping_country);
        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertCount(1, $order->taxLines);
        $this->assertSame(200, $order->taxLines->first()->amount);
        $this->assertDatabaseHas('ecommerce_stock_movements', [
            'variant_id' => $variant->id, 'type' => StockMovement::TYPE_SALE, 'quantity' => -2, 'reference_id' => $order->id,
        ]);
    }

    public function test_free_shipping_coupon_removes_shipping_cost(): void
    {
        $this->enable('cod');
        $zone = ShippingZone::query()->create(['name' => 'All', 'countries' => []]);
        ShippingRate::query()->create(['zone_id' => $zone->id, 'name' => 'Standard', 'type' => 'flat', 'price' => 700]);
        Coupon::query()->create(['code' => 'FREESHIP', 'type' => 'percent', 'value' => 10, 'free_shipping' => true]);
        $variant = $this->variant(price: 1000, stock: 5);

        $order = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 1],
            $this->method('cod'),
            $this->contact() + ['shipping_country' => 'US'],
            'FREESHIP'
        );

        $this->assertSame(0, $order->shipping_total);
        $this->assertSame(0, $order->discount);
        $this->assertSame(1000, $order->total);
    }

    public function test_scoped_coupon_only_discounts_eligible_products_and_rejects_non_matching_cart(): void
    {
        $this->enable('cod');
        $variant = $this->variant(price: 1000, stock: 5);
        $other = $this->variant(price: 1000, stock: 5);
        $coupon = Coupon::query()->create(['code' => 'SCOPED', 'type' => 'percent', 'value' => 10]);
        $coupon->products()->attach($variant->product_id);

        $order = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 2],
            $this->method('cod'),
            $this->contact(),
            'SCOPED'
        );
        $this->assertSame(200, $order->discount);

        $this->expectException(CommerceException::class);
        app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$other->id => 1],
            $this->method('cod'),
            $this->contact(),
            'SCOPED'
        );
    }

    public function test_auto_apply_coupon_is_used_without_a_code(): void
    {
        $this->enable('cod');
        Coupon::query()->create(['code' => 'AUTO10', 'type' => 'percent', 'value' => 10, 'auto_apply' => true]);
        $variant = $this->variant(price: 1000, stock: 5);

        $order = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 2],
            $this->method('cod'),
            $this->contact()
        );

        $this->assertSame(200, $order->discount);
        $this->assertSame('AUTO10', $order->coupon_code);
        $this->assertDatabaseHas('ecommerce_coupon_usages', ['coupon_id' => $order->coupon_id, 'discount' => 200]);
    }

    public function test_guest_can_checkout_without_a_user_account(): void
    {
        $this->enable('cod');
        $variant = $this->variant(price: 1000, stock: 5);
        $cart = app(CartService::class);
        $token = 'guest-token-123';

        $cart->addGuest($token, $variant->id, 2);
        $order = $cart->checkoutGuest($token, $this->method('cod'), $this->contact());

        $this->assertNull($order->user_id);
        $this->assertSame($token, $order->guest_token);
        $this->assertSame(2000, $order->total);
        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertSame(0, $cart->guestCart($token)->items()->count());
    }

    public function test_cancel_records_history_and_restores_stock_through_ledger(): void
    {
        $this->enable('cod');
        $variant = $this->variant(price: 1000, stock: 5);
        $order = app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 2],
            $this->method('cod'),
            $this->contact()
        );

        app(\Modules\Ecommerce\Actions\ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled, 'admin-1', 'Too late');

        $this->assertSame(5, $variant->fresh()->stock);
        $history = OrderStatusHistory::query()->where('order_id', $order->id)->sole();
        $this->assertSame('pending', $history->from_status);
        $this->assertSame('cancelled', $history->to_status);
        $this->assertSame('admin-1', $history->actor_id);
        $this->assertDatabaseHas('ecommerce_stock_movements', [
            'variant_id' => $variant->id, 'type' => StockMovement::TYPE_CANCEL, 'quantity' => 2,
        ]);
    }

    public function test_place_order_sends_notification(): void
    {
        Mail::fake();
        $this->enable('cod');
        $variant = $this->variant(price: 1000, stock: 5);

        app(PlaceOrder::class)->handle(
            $this->customer()->id,
            [$variant->id => 1],
            $this->method('cod'),
            $this->contact()
        );

        Mail::assertSent(OrderNotification::class);
    }

    public function test_save_product_records_price_history_and_stock_movement(): void
    {
        $product = Product::query()->create(['status' => Product::STATUS_PUBLISHED]);
        $product->translations()->create(['locale' => 'en', 'name' => 'Boot', 'slug' => 'boot-'.$product->id]);
        $variant = $product->variants()->create(['price' => 1000, 'stock' => 5]);

        app(SaveProduct::class)->handle($product, [
            'status' => Product::STATUS_PUBLISHED,
            'translations' => [['locale' => 'en', 'name' => 'Boot', 'slug' => 'boot-'.$product->id]],
            'matrix' => null,
            'options' => [],
            'variants' => [[
                'id' => $variant->id, 'values' => [], 'sku' => 'SKU-1',
                'price' => '15.00', 'compare_at_price' => '', 'stock' => 8,
                'original_stock' => 5, 'is_active' => true,
            ]],
        ]);

        $this->assertSame(1500, $variant->fresh()->price);
        $this->assertSame(1, ProductPriceHistory::query()->where('variant_id', $variant->id)->count());
        $this->assertDatabaseHas('ecommerce_stock_movements', [
            'variant_id' => $variant->id, 'type' => StockMovement::TYPE_ADJUSTMENT, 'quantity' => 3,
        ]);
    }

    public function test_scheduled_products_are_not_purchasable_until_published(): void
    {
        $this->enable('cod');
        $variant = $this->variant(price: 1000, stock: 5);
        $variant->product->update(['status' => Product::STATUS_DRAFT, 'publish_at' => now()->addHour()]);
        $variant->load('product');

        $this->assertFalse($variant->isPurchasable());

        $this->artisan('ecommerce:publish-scheduled-products')->assertSuccessful();
        $this->assertSame(Product::STATUS_DRAFT, $variant->fresh()->product->status);

        $variant->product->update(['publish_at' => now()->subMinute()]);
        $this->artisan('ecommerce:publish-scheduled-products')->assertSuccessful();
        $this->assertSame(Product::STATUS_PUBLISHED, $variant->fresh()->product->status);
    }
}
