<?php

namespace Modules\Ecommerce\Tests\Feature;

use Modules\Ecommerce\Database\Factories\CategoryFactory;
use Modules\Ecommerce\Database\Factories\CouponFactory;
use Modules\Ecommerce\Database\Factories\OrderFactory;
use Modules\Ecommerce\Database\Factories\PaymentMethodFactory;
use Modules\Ecommerce\Database\Factories\ProductFactory;
use Modules\Ecommerce\Database\Factories\VariantFactory;
use Modules\Ecommerce\Database\Seeders\EcommerceDemoSeeder;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Tests\TestCase;

class ToolingTest extends TestCase
{
    public function test_factories_create_valid_models(): void
    {
        $product = ProductFactory::new()->create();
        $this->assertInstanceOf(Product::class, $product);
        $this->assertSame(Product::STATUS_PUBLISHED, $product->status);
        $this->assertCount(2, $product->translations);

        $variant = VariantFactory::new()->create();
        $this->assertInstanceOf(Variant::class, $variant);
        $this->assertNotNull($variant->product);

        $category = CategoryFactory::new()->create();
        $this->assertInstanceOf(Category::class, $category);
        $this->assertCount(2, $category->translations);

        $coupon = CouponFactory::new()->fixed(500)->create();
        $this->assertInstanceOf(Coupon::class, $coupon);
        $this->assertSame(Coupon::TYPE_FIXED, $coupon->type);

        $order = OrderFactory::new()->paid()->create();
        $this->assertInstanceOf(Order::class, $order);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);

        $method = PaymentMethodFactory::new()->driver('bank_transfer')->create();
        $this->assertInstanceOf(PaymentMethod::class, $method);
        $this->assertCount(2, $method->translations);
    }

    public function test_demo_seeder_is_idempotent(): void
    {
        $this->seed(EcommerceDemoSeeder::class);

        $counts = [
            'categories' => Category::query()->count(),
            'products' => Product::query()->count(),
            'variants' => Variant::query()->count(),
            'coupons' => Coupon::query()->count(),
            'payment_methods' => PaymentMethod::query()->count(),
        ];

        $this->seed(EcommerceDemoSeeder::class);

        $this->assertSame($counts, [
            'categories' => Category::query()->count(),
            'products' => Product::query()->count(),
            'variants' => Variant::query()->count(),
            'coupons' => Coupon::query()->count(),
            'payment_methods' => PaymentMethod::query()->count(),
        ]);

        $this->assertGreaterThan(0, $counts['products']);
        $this->assertNotNull(Coupon::query()->where('code', 'SAVE10')->first());
        $this->assertNotNull(PaymentMethod::query()->where('driver', 'bank_transfer')->first()?->displayInstructions());
    }
}
