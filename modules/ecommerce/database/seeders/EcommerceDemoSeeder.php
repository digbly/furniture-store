<?php

namespace Modules\Ecommerce\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\CategoryTranslation;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ProductTranslation;
use Modules\Ecommerce\Models\Variant;

/**
 * Idempotent demo catalogue for the standalone workbench and local development.
 */
class EcommerceDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedCategories();
            $this->seedProducts();
            $this->seedCoupons();
            $this->seedPaymentMethods();
        });
    }

    protected function seedCategories(): void
    {
        $clothing = $this->category('clothing', [
            'en' => ['name' => 'Clothing', 'description' => 'Apparel and accessories.'],
            'vi' => ['name' => 'Quần áo', 'description' => 'Quần áo và phụ kiện.'],
        ]);

        $this->category('accessories', [
            'en' => ['name' => 'Accessories', 'description' => 'Bags, caps and more.'],
            'vi' => ['name' => 'Phụ kiện', 'description' => 'Túi, mũ và nhiều hơn nữa.'],
        ], $clothing->id, 1);
    }

    /**
     * @param  array<string, array{name: string, description?: string}>  $translations
     */
    protected function category(string $slug, array $translations, ?string $parentId = null, int $position = 0): Category
    {
        $existing = CategoryTranslation::query()
            ->where('locale', 'en')
            ->where('slug', $slug)
            ->first();

        $category = $existing ? Category::query()->find($existing->category_id) : null;

        if (! $category) {
            $category = Category::query()->create([
                'parent_id' => $parentId,
                'position' => $position,
            ]);
        }

        foreach ($translations as $locale => $data) {
            CategoryTranslation::query()->updateOrCreate(
                ['category_id' => $category->id, 'locale' => $locale],
                [
                    'name' => $data['name'],
                    'slug' => $locale === 'en' ? $slug : $slug.'-'.$locale,
                    'description' => $data['description'] ?? null,
                ],
            );
        }

        return $category;
    }

    protected function seedProducts(): void
    {
        $clothingId = CategoryTranslation::query()->where('locale', 'en')->where('slug', 'clothing')->value('category_id');
        $accessoriesId = CategoryTranslation::query()->where('locale', 'en')->where('slug', 'accessories')->value('category_id');
        $clothing = $clothingId ? Category::query()->find($clothingId) : null;
        $accessories = $accessoriesId ? Category::query()->find($accessoriesId) : null;

        $tshirt = $this->product('classic-tshirt', [
            'en' => [
                'name' => 'Classic T-Shirt',
                'description' => 'Soft cotton T-shirt.',
                'content' => 'A comfortable everyday T-shirt made from 100% cotton.',
            ],
            'vi' => [
                'name' => 'Áo thun cổ điển',
                'description' => 'Áo thun cotton mềm mại.',
                'content' => 'Áo thun thoải mái cho mọi ngày, làm từ 100% cotton.',
            ],
        ], [
            'brand' => 'Demo',
            'options' => $this->sizeColorOptions(),
        ]);

        $hoodie = $this->product('winter-hoodie', [
            'en' => [
                'name' => 'Winter Hoodie',
                'description' => 'Warm fleece hoodie.',
                'content' => 'A warm hoodie for cold days.',
            ],
            'vi' => [
                'name' => 'Áo hoodie mùa đông',
                'description' => 'Áo hoodie nỉ ấm áp.',
                'content' => 'Áo hoodie giữ ấm cho những ngày lạnh.',
            ],
        ], [
            'brand' => 'Demo',
            'options' => $this->sizeColorOptions(),
        ]);

        $this->variant($tshirt, 'TSHIRT-S-BLK', ['size' => 's', 'color' => 'black'], 2500, 20, 0);
        $this->variant($tshirt, 'TSHIRT-M-BLK', ['size' => 'm', 'color' => 'black'], 2500, 30, 1);
        $this->variant($tshirt, 'TSHIRT-M-WHT', ['size' => 'm', 'color' => 'white'], 2500, 15, 2);

        $this->variant($hoodie, 'HOODIE-M-GRY', ['size' => 'm', 'color' => 'grey'], 4500, 12, 0);
        $this->variant($hoodie, 'HOODIE-L-GRY', ['size' => 'l', 'color' => 'grey'], 4500, 8, 1);

        if ($clothing) {
            $clothing->products()->syncWithoutDetaching([$tshirt->id, $hoodie->id]);
        }

        if ($accessories) {
            $accessories->products()->syncWithoutDetaching([$tshirt->id]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function sizeColorOptions(): array
    {
        return [
            [
                'name' => 'size',
                'values' => ['s', 'm', 'l'],
                'translations' => [
                    'en' => ['name' => 'Size', 'values' => ['Small', 'Medium', 'Large']],
                    'vi' => ['name' => 'Kích cỡ', 'values' => ['Nhỏ', 'Vừa', 'Lớn']],
                ],
            ],
            [
                'name' => 'color',
                'values' => ['black', 'white', 'grey'],
                'translations' => [
                    'en' => ['name' => 'Color', 'values' => ['Black', 'White', 'Grey']],
                    'vi' => ['name' => 'Màu sắc', 'values' => ['Đen', 'Trắng', 'Xám']],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, array{name: string, description?: string, content?: string}>  $translations
     * @param  array<string, mixed>  $attributes
     */
    protected function product(string $slug, array $translations, array $attributes = []): Product
    {
        $existing = ProductTranslation::query()
            ->where('locale', 'en')
            ->where('slug', $slug)
            ->first();

        $product = $existing ? Product::query()->find($existing->product_id) : null;

        if (! $product) {
            $product = Product::query()->create(array_merge([
                'status' => Product::STATUS_PUBLISHED,
                'brand' => null,
                'options' => [],
                'images' => [],
            ], $attributes));
        }

        foreach ($translations as $locale => $data) {
            ProductTranslation::query()->updateOrCreate(
                ['product_id' => $product->id, 'locale' => $locale],
                [
                    'name' => $data['name'],
                    'slug' => $locale === 'en' ? $slug : $slug.'-'.$locale,
                    'description' => $data['description'] ?? null,
                    'content' => $data['content'] ?? null,
                ],
            );
        }

        return $product;
    }

    /**
     * @param  array<string, string>  $options
     */
    protected function variant(Product $product, string $sku, array $options, int $price, int $stock, int $position): Variant
    {
        return Variant::query()->updateOrCreate(
            ['sku' => $sku],
            [
                'product_id' => $product->id,
                'options' => $options,
                'price' => $price,
                'compare_at_price' => null,
                'stock' => $stock,
                'is_active' => true,
                'position' => $position,
            ],
        );
    }

    protected function seedCoupons(): void
    {
        Coupon::query()->updateOrCreate(
            ['code' => 'SAVE10'],
            [
                'type' => Coupon::TYPE_PERCENT,
                'value' => 10,
                'min_subtotal' => 2000,
                'max_discount' => 1000,
                'usage_limit' => null,
                'per_user_limit' => null,
                'starts_at' => null,
                'expires_at' => null,
                'is_active' => true,
            ],
        );

        Coupon::query()->updateOrCreate(
            ['code' => 'FLAT500'],
            [
                'type' => Coupon::TYPE_FIXED,
                'value' => 500,
                'min_subtotal' => 2500,
                'max_discount' => null,
                'usage_limit' => 100,
                'per_user_limit' => 1,
                'starts_at' => null,
                'expires_at' => null,
                'is_active' => true,
            ],
        );
    }

    protected function seedPaymentMethods(): void
    {
        $this->paymentMethod('cod', [
            'en' => ['name' => 'Cash on delivery', 'instructions' => null],
            'vi' => ['name' => 'Thanh toán khi nhận hàng', 'instructions' => null],
        ], 0);

        $this->paymentMethod('bank_transfer', [
            'en' => [
                'name' => 'Bank transfer',
                'instructions' => 'Transfer to account 000000 and include your order number.',
            ],
            'vi' => [
                'name' => 'Chuyển khoản ngân hàng',
                'instructions' => 'Chuyển khoản tới tài khoản 000000 và ghi mã đơn hàng.',
            ],
        ], 1);
    }

    /**
     * @param  array<string, array{name: string, instructions?: string|null}>  $translations
     */
    protected function paymentMethod(string $driver, array $translations, int $position): PaymentMethod
    {
        $method = PaymentMethod::query()->where('driver', $driver)->first();

        if (! $method) {
            $method = PaymentMethod::query()->create([
                'driver' => $driver,
                'config' => [],
                'is_active' => true,
                'position' => $position,
            ]);
        }

        foreach ($translations as $locale => $data) {
            $method->translations()->updateOrCreate(
                ['locale' => $locale],
                [
                    'name' => $data['name'],
                    'instructions' => $data['instructions'] ?? null,
                ],
            );
        }

        return $method;
    }
}
