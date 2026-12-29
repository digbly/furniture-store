<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingRate extends Model
{
    use HasUuids;

    public const TYPE_FLAT = 'flat';

    public const TYPE_FREE = 'free';

    public const TYPE_PER_ITEM = 'per_item';

    protected $table = 'ecommerce_shipping_rates';

    protected $fillable = [
        'zone_id', 'name', 'type', 'price', 'min_subtotal', 'max_subtotal', 'is_active', 'position',
    ];

    protected $casts = [
        'price' => 'integer',
        'min_subtotal' => 'integer',
        'max_subtotal' => 'integer',
        'is_active' => 'boolean',
        'position' => 'integer',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'zone_id');
    }
}
