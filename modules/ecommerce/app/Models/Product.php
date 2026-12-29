<?php

namespace Modules\Ecommerce\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\DB;

class Product extends Model implements TranslatableContract
{
    use HasUuids, Translatable;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const RELATION_RELATED = 'related';

    public const RELATION_UPSELL = 'upsell';

    protected $table = 'ecommerce_products';

    protected $translationForeignKey = 'product_id';

    protected $fillable = [
        'status', 'brand', 'options', 'images', 'publish_at', 'rating_avg', 'rating_count',
    ];

    public array $translatedAttributes = ['name', 'slug', 'description', 'content', 'meta_title', 'meta_description'];

    protected $casts = [
        'options' => 'array',
        'images' => 'array',
        'publish_at' => 'datetime',
        'rating_avg' => 'float',
        'rating_count' => 'integer',
    ];

    public function variants(): HasMany
    {
        return $this->hasMany(Variant::class, 'product_id')->orderBy('position');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'ecommerce_category_product', 'product_id', 'category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'ecommerce_product_tag', 'product_id', 'tag_id');
    }

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'ecommerce_product_relations', 'product_id', 'related_product_id')
            ->withPivot(['type', 'position'])
            ->wherePivot('type', self::RELATION_RELATED)
            ->orderByPivot('position');
    }

    public function upsells(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'ecommerce_product_relations', 'product_id', 'related_product_id')
            ->withPivot(['type', 'position'])
            ->wherePivot('type', self::RELATION_UPSELL)
            ->orderByPivot('position');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class, 'product_id');
    }

    public function priceHistory(): HasManyThrough
    {
        return $this->hasManyThrough(
            ProductPriceHistory::class,
            Variant::class,
            'product_id',
            'variant_id',
            'id',
            'id'
        );
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where(function (Builder $query): void {
                $query->whereNull('publish_at')->orWhere('publish_at', '<=', now());
            });
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && ($this->publish_at === null || ! $this->publish_at->isFuture());
    }

    /**
     * Replace the related products list.
     *
     * @param  iterable<int, string>  $productIds
     */
    public function syncRelated(iterable $productIds): void
    {
        $this->syncRelations(self::RELATION_RELATED, $productIds);
    }

    /**
     * Replace the upsell products list.
     *
     * @param  iterable<int, string>  $productIds
     */
    public function syncUpsells(iterable $productIds): void
    {
        $this->syncRelations(self::RELATION_UPSELL, $productIds);
    }

    public function addRelated(string $productId): void
    {
        $this->addRelation(self::RELATION_RELATED, $productId);
    }

    public function addUpsell(string $productId): void
    {
        $this->addRelation(self::RELATION_UPSELL, $productId);
    }

    /**
     * @param  iterable<int, string>  $productIds
     */
    protected function syncRelations(string $type, iterable $productIds): void
    {
        $ids = collect($productIds)
            ->filter(fn ($id): bool => is_string($id) && $id !== '' && $id !== $this->getKey())
            ->unique()
            ->values();

        DB::transaction(function () use ($type, $ids): void {
            DB::table('ecommerce_product_relations')
                ->where('product_id', $this->getKey())
                ->where('type', $type)
                ->delete();

            $now = now();

            foreach ($ids as $position => $id) {
                DB::table('ecommerce_product_relations')->insert([
                    'product_id' => $this->getKey(),
                    'related_product_id' => $id,
                    'type' => $type,
                    'position' => $position,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    protected function addRelation(string $type, string $productId): void
    {
        if ($productId === $this->getKey()) {
            return;
        }

        DB::table('ecommerce_product_relations')->updateOrInsert(
            [
                'product_id' => $this->getKey(),
                'related_product_id' => $productId,
                'type' => $type,
            ],
            ['updated_at' => now(), 'created_at' => now()]
        );
    }

    /**
     * Options with the labels of a language. `value` stays the identifier that
     * variants are matched on; a missing translation falls back to it.
     *
     * @return list<array{name: string, label: string, values: list<array{value: string, label: string}>}>
     */
    public function localizedOptions(?string $locale = null): array
    {
        $locale ??= app('translator')->getLocale();

        return array_map(function (array $option) use ($locale): array {
            $translation = $option['translations'][$locale] ?? [];

            return [
                'name' => $option['name'],
                'label' => ($translation['name'] ?? '') ?: $option['name'],
                'values' => array_map(fn (string $value, int $index): array => [
                    'value' => $value,
                    'label' => ($translation['values'][$index] ?? '') ?: $value,
                ], $option['values'], array_keys($option['values'])),
            ];
        }, $this->options ?? []);
    }

    public function displayName(): string
    {
        return (string) ($this->translations->firstWhere('locale', app('translator')->getLocale())
            ?? $this->translations->first())?->name;
    }
}
