<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Product;

/**
 * Presents product categories for menus, grids and filters.
 */
class CategoryPresenter
{
    public static function translation(Category $category): mixed
    {
        if ($category->relationLoaded('translations')) {
            $locale = app()->getLocale();
            $found = $category->translations->firstWhere('locale', $locale);

            if ($found) {
                return $found;
            }

            $fallback = setting('language', config('translatable.fallback_locale', 'en'));
            $found = $category->translations->firstWhere('locale', $fallback);

            return $found ?: $category->translations->first();
        }

        return $category->translate(app()->getLocale(), false)
            ?: $category->translate(setting('language', config('translatable.fallback_locale', 'en')), false);
    }

    /**
     * @return array<string, mixed>
     */
    public static function card(Category $category, ?Product $cover = null): array
    {
        $translation = self::translation($category);
        $slug = $translation?->slug;
        $name = $translation?->name ?? '';
        // Bundled room art is named after the English slug.
        $fileSlug = $category->translations->firstWhere('locale', 'en')?->slug ?? $slug;
        $categoryImage = $fileSlug && is_file(public_path("images/furniture-store/rooms/{$fileSlug}.jpg"))
            ? ThemeMedia::asset("rooms/{$fileSlug}.jpg")
            : ThemeMedia::asset('placeholder.jpg');

        $image = $cover ? ProductPresenter::image($cover)['url'] : $categoryImage;

        return [
            'id' => $category->getKey(),
            'name' => $name,
            'slug' => $slug,
            'description' => $translation?->description,
            'url' => $slug ? home_url('collections/'.$slug, app()->getLocale()) : '#',
            'image' => $categoryImage,
            'cover_image' => $image,
            'products_count' => (int) ($category->products_count ?? $category->products_count ?? 0),
            'children' => [],
        ];
    }

    /**
     * Flat list of categories for filter sidebars.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return Category::query()
            ->with('translations')
            ->withCount(['products' => fn ($query) => $query->published()])
            ->orderBy('position')
            ->orderBy('created_at')
            ->get()
            ->map(fn (Category $category) => self::card($category))
            ->values()
            ->all();
    }

    /**
     * Top-level categories with their children.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function tree(): array
    {
        $categories = Category::query()
            ->with(['translations', 'products' => fn ($query) => $query
                ->published()
                ->with(['translations', 'variants'])
                ->latest()
                ->limit(1),
            ])
            ->withCount(['products' => fn ($query) => $query->published()])
            ->orderBy('position')
            ->orderBy('created_at')
            ->get();

        $grouped = $categories->groupBy(fn (Category $category) => $category->parent_id ?? 'root');

        $build = function (Collection $items) use (&$build, $grouped): array {
            return $items->map(function (Category $category) use (&$build, $grouped): array {
                $cover = $category->products->first();
                $card = self::card($category, $cover);
                $children = $grouped->get($category->getKey());

                if ($children && $children->isNotEmpty()) {
                    $card['children'] = $build($children);
                }

                return $card;
            })->values()->all();
        };

        return $build($grouped->get('root', collect()));
    }
}
