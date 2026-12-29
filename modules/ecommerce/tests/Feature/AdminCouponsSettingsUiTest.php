<?php

namespace Modules\Ecommerce\Tests\Feature;

use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Product;

class AdminCouponsSettingsUiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->customer(admin: true), 'web');
    }

    public function test_coupon_form_and_settings_pages_render(): void
    {
        $product = $this->product('Boot');
        $category = $this->category('Shoes');
        $coupon = Coupon::query()->create(['code' => 'OLD', 'type' => 'percent', 'value' => 10]);

        $this->get(route('admin.ecommerce.coupons.create'))
            ->assertOk()
            ->assertSee($product->displayName())
            ->assertSee($category->displayName());

        $this->get(route('admin.ecommerce.coupons.edit', $coupon))->assertOk();
        $this->get(route('admin.ecommerce.settings.edit'))->assertOk();
    }

    public function test_coupon_flags_and_scoping_are_saved_and_synced(): void
    {
        $first = $this->product('Boot');
        $second = $this->product('Sandal');
        $category = $this->category('Shoes');

        $this->post(route('admin.ecommerce.coupons.store'), [
            'code' => 'COMBO',
            'type' => 'percent',
            'value' => '15',
            'is_active' => '1',
            'free_shipping' => '1',
            'auto_apply' => '1',
            'stackable' => '1',
            'products' => [$first->id, $second->id],
            'categories' => [$category->id],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.ecommerce.coupons.index'));

        $coupon = Coupon::query()->sole();

        $this->assertTrue($coupon->free_shipping);
        $this->assertTrue($coupon->auto_apply);
        $this->assertTrue($coupon->stackable);
        $this->assertDatabaseHas('ecommerce_coupon_product', ['coupon_id' => $coupon->id, 'product_id' => $first->id]);
        $this->assertDatabaseHas('ecommerce_coupon_product', ['coupon_id' => $coupon->id, 'product_id' => $second->id]);
        $this->assertDatabaseHas('ecommerce_coupon_category', ['coupon_id' => $coupon->id, 'category_id' => $category->id]);

        $this->put(route('admin.ecommerce.coupons.update', $coupon), [
            'code' => 'COMBO',
            'type' => 'percent',
            'value' => '15',
            'is_active' => '1',
            'free_shipping' => '0',
            'auto_apply' => '0',
            'stackable' => '0',
            'products' => [$second->id],
            'categories' => [],
        ])->assertSessionHasNoErrors();

        $coupon->refresh();

        $this->assertFalse($coupon->free_shipping);
        $this->assertFalse($coupon->auto_apply);
        $this->assertFalse($coupon->stackable);
        $this->assertDatabaseMissing('ecommerce_coupon_product', ['coupon_id' => $coupon->id, 'product_id' => $first->id]);
        $this->assertDatabaseHas('ecommerce_coupon_product', ['coupon_id' => $coupon->id, 'product_id' => $second->id]);
        $this->assertDatabaseMissing('ecommerce_coupon_category', ['coupon_id' => $coupon->id, 'category_id' => $category->id]);
    }

    public function test_coupon_rejects_invalid_scoping_ids(): void
    {
        $this->post(route('admin.ecommerce.coupons.store'), [
            'code' => 'BAD',
            'type' => 'percent',
            'value' => '10',
            'products' => ['not-a-uuid'],
            'categories' => ['00000000-0000-0000-0000-000000000000'],
        ])->assertSessionHasErrors(['products.0', 'categories.0']);

        $this->assertSame(0, Coupon::query()->count());
    }

    public function test_settings_offline_expiry_is_saved_and_validated(): void
    {
        $this->put(route('admin.ecommerce.settings.update'), [
            'ecommerce_unpaid_expiry_hours' => '48',
            'ecommerce_offline_expiry_hours' => '12',
        ])->assertSessionHasNoErrors();

        $this->assertSame(48, (int) setting('ecommerce_unpaid_expiry_hours'));
        $this->assertSame(12, (int) setting('ecommerce_offline_expiry_hours'));

        $this->put(route('admin.ecommerce.settings.update'), [
            'ecommerce_unpaid_expiry_hours' => '48',
            'ecommerce_offline_expiry_hours' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, (int) setting('ecommerce_offline_expiry_hours'));

        $this->put(route('admin.ecommerce.settings.update'), [
            'ecommerce_unpaid_expiry_hours' => '48',
            'ecommerce_offline_expiry_hours' => '-1',
        ])->assertSessionHasErrors('ecommerce_offline_expiry_hours');

        $this->put(route('admin.ecommerce.settings.update'), [
            'ecommerce_unpaid_expiry_hours' => '48',
            'ecommerce_offline_expiry_hours' => '721',
        ])->assertSessionHasErrors('ecommerce_offline_expiry_hours');
    }

    protected function product(string $name): Product
    {
        $product = Product::query()->create(['status' => Product::STATUS_PUBLISHED]);
        $product->translations()->create(['locale' => 'en', 'name' => $name, 'slug' => $name.'-'.$product->id]);

        return $product;
    }

    protected function category(string $name): Category
    {
        $category = Category::query()->create([]);
        $category->translations()->create(['locale' => 'en', 'name' => $name, 'slug' => $name.'-'.$category->id]);

        return $category;
    }
}
