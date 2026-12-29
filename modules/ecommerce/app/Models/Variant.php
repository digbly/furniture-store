<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Ecommerce\Support\Currency;

class Variant extends Model
{
    use HasUuids;

    protected $table = 'ecommerce_variants';

    protected $fillable = [
        'product_id', 'sku', 'options', 'price', 'compare_at_price', 'stock',
        'allow_backorder', 'low_stock_threshold', 'is_active', 'position',
    ];

    protected $casts = [
        'options' => 'array',
        'price' => 'integer',
        'compare_at_price' => 'integer',
        'stock' => 'integer',
        'allow_backorder' => 'boolean',
        'low_stock_threshold' => 'integer',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'variant_id');
    }

    public function stockReservations(): HasMany
    {
        return $this->hasMany(StockReservation::class, 'variant_id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(VariantPrice::class, 'variant_id');
    }

    public function priceFor(string $currency): int
    {
        $code = Currency::assertActive($currency);

        if ($code === Currency::base()) {
            return (int) $this->price;
        }

        $row = $this->priceRowFor($code);

        if ($row !== null) {
            return (int) $row->price;
        }

        return Currency::convertFromBase((int) $this->price, $code);
    }

    public function compareAtPriceFor(string $currency): ?int
    {
        $code = Currency::assertActive($currency);

        if ($code === Currency::base()) {
            return $this->compare_at_price === null ? null : (int) $this->compare_at_price;
        }

        $row = $this->priceRowFor($code);

        if ($row !== null) {
            return $row->compare_at_price === null ? null : (int) $row->compare_at_price;
        }

        if ($this->compare_at_price === null) {
            return null;
        }

        return Currency::convertFromBase((int) $this->compare_at_price, $code);
    }

    private function priceRowFor(string $code): ?VariantPrice
    {
        if ($this->relationLoaded('prices')) {
            return $this->prices
                ->first(fn (VariantPrice $price): bool => strtoupper(trim((string) $price->currency)) === $code);
        }

        return $this->prices()->where('currency', $code)->first();
    }

    public function label(?string $locale = null): string
    {
        $labels = [];

        foreach ($this->product?->localizedOptions($locale) ?? [] as $option) {
            $labels[$option['name']] = array_column($option['values'], 'label', 'value');
        }

        $parts = [];

        foreach ($this->options ?? [] as $name => $value) {
            $parts[] = $labels[$name][$value] ?? $value;
        }

        return implode(' / ', $parts);
    }

    public function isPurchasable(): bool
    {
        return $this->is_active && $this->product?->isPublished();
    }
}
