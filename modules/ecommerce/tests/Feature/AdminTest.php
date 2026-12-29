<?php

namespace Modules\Ecommerce\Tests\Feature;

use Modules\Ecommerce\Actions\PlaceOrder;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Product;

class AdminTest extends TestCase
{
    public function test_every_admin_page_renders(): void
    {
        $this->enable('cod', 'stripe');
        $variant = $this->variant();
        $coupon = Coupon::query()->create(['code' => 'A', 'type' => 'fixed', 'value' => 100]);
        $category = Category::query()->create([]);
        $category->translations()->create(['locale' => 'en', 'name' => 'Shoes', 'slug' => 'shoes']);
        $admin = $this->customer(admin: true);
        $order = app(PlaceOrder::class)->handle($admin->id, [$variant->id => 1], $this->method('stripe'), $this->contact());

        $pages = [
            route('admin.ecommerce.products.index'),
            route('admin.ecommerce.products.create'),
            route('admin.ecommerce.products.edit', $variant->product_id),
            route('admin.ecommerce.categories.index'),
            route('admin.ecommerce.categories.create'),
            route('admin.ecommerce.categories.edit', $category),
            route('admin.ecommerce.coupons.index'),
            route('admin.ecommerce.coupons.create'),
            route('admin.ecommerce.coupons.edit', $coupon),
            route('admin.ecommerce.orders.index'),
            route('admin.ecommerce.orders.create'),
            route('admin.ecommerce.orders.show', $order),
            route('admin.ecommerce.settings.edit'),
            route('admin.ecommerce.payment-methods.index'),
            route('admin.ecommerce.payment-methods.create'),
            route('admin.ecommerce.payment-methods.edit', $this->method('stripe')),
        ];

        foreach ($pages as $page) {
            $this->actingAs($admin, 'web')->get($page)->assertOk()->assertDontSeeText('ecommerce.fields')->assertDontSeeText('ecommerce.actions')->assertDontSeeText('ecommerce.nav');
        }
    }

    public function test_users_without_permission_are_refused(): void
    {
        $this->actingAs($this->customer(), 'web')->get(route('admin.ecommerce.products.index'))->assertForbidden();
    }

    public function test_product_variants_are_saved_and_stock_edits_keep_concurrent_sales(): void
    {
        $this->actingAs($this->customer(admin: true), 'web')
            ->post(route('admin.ecommerce.products.store'), $this->payload([
                $this->row('39', 'A-39'),
                $this->row('40', 'A-40'),
            ]))
            ->assertSessionHasNoErrors();

        $product = Product::query()->with('variants')->sole();
        [$first, $second] = $product->variants->all();
        $this->assertSame(['Size' => '39'], $first->options);
        $this->assertSame(1999, $first->price);

        // Two units sell while the form is open; the admin then adds five.
        $first->decrement('stock', 2);

        $this->put(route('admin.ecommerce.products.update', $product), $this->payload([
            ['id' => $first->id, 'stock' => 15, 'original_stock' => 10] + $this->row('39', 'A-40'),
            ['id' => $second->id] + $this->row('40', 'A-39'),
        ]))->assertSessionHasNoErrors();

        $this->assertSame(13, $first->fresh()->stock);
        $this->assertSame('A-40', $first->fresh()->sku);
        $this->assertSame('A-39', $second->fresh()->sku);
    }

    public function test_invalid_variant_matrix_is_rejected(): void
    {
        $this->actingAs($this->customer(admin: true), 'web')
            ->post(route('admin.ecommerce.products.store'), $this->payload([
                $this->row('39', 'A'),
                $this->row('39', 'B'),
            ]))
            ->assertSessionHasErrors('variants');

        $this->assertSame(0, Product::query()->count());
    }

    /**
     * @param  array<int, array<string, mixed>>  $variants
     * @return array<string, mixed>
     */
    private function payload(array $variants): array
    {
        return [
            'status' => 'published',
            'translations' => [['locale' => 'en', 'name' => 'Trail Boot', 'slug' => '']],
            'matrix' => json_encode([
                'options' => [['name' => 'Size', 'values' => ['39', '40']]],
                'variants' => $variants,
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $size, string $sku): array
    {
        return ['values' => [$size], 'sku' => $sku, 'price' => '19.99', 'compare_at_price' => '', 'stock' => 10, 'is_active' => true];
    }
}
