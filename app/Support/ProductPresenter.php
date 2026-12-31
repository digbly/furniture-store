<?php

namespace App\Support;

use Digbly\Core\Models\MediaItem;
use Digbly\Core\Support\HtmlSanitizer;
use Illuminate\Support\Collection;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Support\Currency;

/**
 * Turns ecommerce models into the plain arrays the public Blade views consume.
 */
class ProductPresenter
{
    /** @var array<string, array{url: ?string, thumb: ?string, alt: ?string}|null> */
    protected static array $mediaCache = [];

    /**
     * @return array<string, mixed>
     */
    public static function card(Product $product): array
    {
        $translation = self::translation($product);
        $category = $product->relationLoaded('categories') ? $product->categories->first() : null;
        $categoryTranslation = $category ? ($category->translate(app()->getLocale()) ?: $category->translations->first()) : null;

        $variants = self::variants($product);
        $active = $variants->filter(fn (Variant $variant) => (bool) $variant->is_active);
        $priced = $active->isNotEmpty() ? $active : $variants;
        $currency = Currency::base();
        $inStock = $priced->contains(fn (Variant $variant) => $variant->allow_backorder || (int) $variant->stock > 0);
        $defaultVariant = $active->first(fn (Variant $variant) => $variant->allow_backorder || (int) $variant->stock > 0) ?? $active->first();
        // Keep the card price, compare-at price and badge derived from the same
        // variant so the displayed discount always matches the adjacent pair.
        $displayVariant = $defaultVariant
            ?? $priced->sortBy(fn (Variant $variant) => (int) $variant->priceFor($currency))->first();
        $price = $displayVariant?->priceFor($currency);
        $comparePrice = $displayVariant?->compareAtPriceFor($currency);

        if ($comparePrice !== null && ($price === null || (int) $comparePrice <= (int) $price)) {
            $comparePrice = null;
        }

        $discount = $comparePrice !== null && (int) $comparePrice > 0
            ? (int) round((((int) $comparePrice - (int) $price) / (int) $comparePrice) * 100)
            : 0;

        $slug = $translation?->slug;
        $image = self::image($product);
        $gallery = self::gallery($product);

        return [
            'id' => $product->getKey(),
            'name' => $translation?->name ?? '',
            'slug' => $slug,
            'url' => $slug ? home_url('products/'.$slug, app()->getLocale()) : '#',
            'description' => $translation?->description,
            'short_description' => $translation?->description,
            'meta_title' => $translation?->meta_title,
            'meta_description' => $translation?->meta_description,
            'brand' => $product->brand,
            'category_name' => $categoryTranslation?->name,
            'category_slug' => $categoryTranslation?->slug,
            'category_url' => $categoryTranslation?->slug
                ? home_url('collections/'.$categoryTranslation->slug, app()->getLocale())
                : null,
            'image' => $image,
            'gallery' => $gallery,
            'price' => $price !== null ? (int) $price : 0,
            'price_formatted' => Price::format($price !== null ? (int) $price : 0, $currency),
            'compare_price' => $comparePrice !== null ? (int) $comparePrice : null,
            'compare_price_formatted' => $comparePrice !== null ? Price::format($comparePrice, $currency) : null,
            'discount_percent' => $discount,
            'on_sale' => $discount > 0,
            'in_stock' => $inStock,
            'rating_avg' => (float) ($product->rating_avg ?? 0),
            'rating_count' => (int) ($product->rating_count ?? 0),
            'variants_count' => $active->count(),
            'default_variant_id' => $defaultVariant?->getKey(),
            'default_variant_in_stock' => $defaultVariant !== null && ($defaultVariant->allow_backorder || (int) $defaultVariant->stock > 0),
            'created_at' => $product->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Product $product): array
    {
        $card = self::card($product);
        $translation = self::translation($product);
        $currency = Currency::base();

        $variants = self::variants($product)
            ->filter(fn (Variant $variant) => (bool) $variant->is_active)
            ->map(function (Variant $variant) use ($currency): array {
                $price = $variant->priceFor($currency);
                $compare = $variant->compareAtPriceFor($currency);

                return [
                    'id' => $variant->getKey(),
                    'sku' => $variant->sku,
                    'label' => $variant->label() ?: null,
                    'options' => $variant->options ?? [],
                    'price' => $price,
                    'price_formatted' => Price::format($price, $currency),
                    'compare_price' => $compare,
                    'compare_price_formatted' => $compare !== null ? Price::format($compare, $currency) : null,
                    'stock' => (int) $variant->stock,
                    'allow_backorder' => (bool) $variant->allow_backorder,
                    'in_stock' => $variant->allow_backorder || (int) $variant->stock > 0,
                ];
            })
            ->values()
            ->all();

        $translation = self::translation($product);
        $content = $translation?->content === null
            ? null
            : app(HtmlSanitizer::class)->sanitize($translation->content);

        $related = $product->relationLoaded('relatedProducts')
            ? $product->relatedProducts
            : $product->relatedProducts()->with(['translations', 'variants', 'categories.translations'])->get();

        if ($related->isEmpty()) {
            $related = Product::query()
                ->published()
                ->whereKeyNot($product->getKey())
                ->with(['translations', 'variants', 'categories.translations'])
                ->latest()
                ->limit(8)
                ->get();
        }

        $upsells = $product->relationLoaded('upsells')
            ? $product->upsells
            : $product->upsells()->with(['translations', 'variants', 'categories.translations'])->get();

        return array_merge($card, [
            'content' => $content,
            'options' => $product->localizedOptions(),
            'variants' => $variants,
            'total_stock' => collect($variants)->sum('stock'),
            'gallery' => $card['gallery'],
            'related' => $related->map(fn (Product $item) => self::card($item))->values()->all(),
            'upsells' => $upsells->map(fn (Product $item) => self::card($item))->values()->all(),
        ]);
    }

    /**
     * @param  iterable<Product>  $products
     * @return array<int, array<string, mixed>>
     */
    public static function collection(iterable $products): array
    {
        $items = [];

        foreach ($products as $product) {
            $items[] = self::card($product);
        }

        return $items;
    }

    /**
     * The resolved translation for the active locale, falling back to any.
     */
    public static function translation(Product $product): mixed
    {
        if ($product->relationLoaded('translations')) {
            $locale = app()->getLocale();
            $found = $product->translations->firstWhere('locale', $locale);

            if ($found) {
                return $found;
            }

            $fallback = setting('language', config('translatable.fallback_locale', 'en'));
            $found = $product->translations->firstWhere('locale', $fallback);

            return $found ?: $product->translations->first();
        }

        return $product->translate(app()->getLocale(), false)
            ?: $product->translate(setting('language', config('translatable.fallback_locale', 'en')), false);
    }

    /**
     * @return Collection<int, Variant>
     */
    protected static function variants(Product $product): Collection
    {
        return $product->relationLoaded('variants')
            ? $product->variants
            : $product->variants()->get();
    }

    public static function mediaInfo(mixed $mediaId): ?array
    {
        if (! is_string($mediaId) || $mediaId === '') {
            return null;
        }

        if (array_key_exists($mediaId, self::$mediaCache)) {
            return self::$mediaCache[$mediaId];
        }

        if (str_starts_with($mediaId, '/') || str_starts_with($mediaId, 'http')) {
            return self::$mediaCache[$mediaId] = ['url' => $mediaId, 'thumb' => $mediaId, 'alt' => null];
        }

        $item = MediaItem::query()->find($mediaId);
        $media = $item?->getFirstMedia();

        if (! $media) {
            return self::$mediaCache[$mediaId] = null;
        }

        $thumb = str_starts_with((string) $media->mime_type, 'image/') && $media->hasGeneratedConversion('thumb')
            ? $media->getUrl('thumb')
            : $media->getUrl();

        return self::$mediaCache[$mediaId] = [
            'url' => $media->getUrl(),
            'thumb' => $thumb,
            'alt' => $item?->alt ?: $item?->title,
        ];
    }

    /**
     * Resolve the primary image, falling back to a generated placeholder.
     *
     * @return array{url: string, thumb: string, alt: string, placeholder: bool}
     */
    public static function image(Product $product): array
    {
        $translation = self::translation($product);
        $name = $translation?->name ?? '';
        $images = is_array($product->images ?? null) ? $product->images : [];

        foreach ($images as $image) {
            $info = self::mediaInfo($image);

            if ($info !== null) {
                return [
                    'url' => $info['url'],
                    'thumb' => $info['thumb'],
                    'alt' => $info['alt'] ?: $name,
                    'placeholder' => false,
                ];
            }
        }

        $slug = $translation?->slug;
        $fallback = ThemeMedia::asset('placeholder.svg');

        return ['url' => $fallback, 'thumb' => $fallback, 'alt' => $name, 'placeholder' => true];
    }

    /**
     * @return array<int, array{url: string, thumb: string, alt: string, placeholder: bool}>
     */
    public static function gallery(Product $product): array
    {
        $name = self::translation($product)?->name ?? '';
        $images = is_array($product->images ?? null) ? $product->images : [];
        $gallery = [];

        foreach ($images as $image) {
            $info = self::mediaInfo($image);

            if ($info !== null && ! collect($gallery)->contains('url', $info['url'])) {
                $gallery[] = [
                    'url' => $info['url'],
                    'thumb' => $info['thumb'],
                    'alt' => $info['alt'] ?: $name,
                    'placeholder' => false,
                ];
            }
        }

        if ($gallery === []) {
            $gallery[] = self::image($product);
        }

        return $gallery;
    }
}
