<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VariantPrice extends Model
{
    protected $table = 'ecommerce_variant_prices';

    protected $fillable = ['variant_id', 'currency', 'price', 'compare_at_price'];

    protected $casts = [
        'price' => 'integer',
        'compare_at_price' => 'integer',
    ];

    protected function currency(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value === null ? null : strtoupper(trim($value)),
        );
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class, 'variant_id');
    }
}
