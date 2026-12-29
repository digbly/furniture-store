<?php

namespace Modules\Ecommerce\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Ecommerce\Models\Product;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'status' => Product::STATUS_PUBLISHED,
            'brand' => 'Demo',
            'options' => [],
            'images' => [],
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => Product::STATUS_DRAFT]);
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => Product::STATUS_PUBLISHED]);
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Product $product): void {
            $token = Str::lower(Str::random(8));
            $name = 'Demo product '.$token;

            $product->translations()->createMany([
                [
                    'locale' => 'en',
                    'name' => $name,
                    'slug' => 'demo-product-'.$token,
                    'description' => 'Demo product description.',
                ],
                [
                    'locale' => 'vi',
                    'name' => 'Sản phẩm demo '.$token,
                    'slug' => 'san-pham-demo-'.$token,
                    'description' => 'Mô tả sản phẩm demo.',
                ],
            ]);
        });
    }
}
