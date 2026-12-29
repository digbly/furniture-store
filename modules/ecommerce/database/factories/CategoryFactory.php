<?php

namespace Modules\Ecommerce\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Ecommerce\Models\Category;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'parent_id' => null,
            'position' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Category $category): void {
            $token = Str::lower(Str::random(8));
            $name = 'Demo category '.$token;

            $category->translations()->createMany([
                [
                    'locale' => 'en',
                    'name' => $name,
                    'slug' => 'demo-category-'.$token,
                    'description' => null,
                ],
                [
                    'locale' => 'vi',
                    'name' => 'Danh mục demo '.$token,
                    'slug' => 'danh-muc-demo-'.$token,
                    'description' => null,
                ],
            ]);
        });
    }
}
