<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockReservation extends Model
{
    protected $table = 'ecommerce_stock_reservations';

    protected $fillable = [
        'variant_id', 'holder_type', 'holder_id', 'quantity',
        'expires_at', 'converted_at', 'released_at',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'expires_at' => 'datetime',
        'converted_at' => 'datetime',
        'released_at' => 'datetime',
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class, 'variant_id');
    }

    /**
     * Unconverted, unreleased reservations that have not expired yet.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNull('converted_at')
            ->whereNull('released_at')
            ->where('expires_at', '>', now());
    }

    public function isActive(): bool
    {
        return $this->converted_at === null
            && $this->released_at === null
            && $this->expires_at->isFuture();
    }
}
