<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPriceHistory extends Model
{
    protected $table = 'ecommerce_product_price_history';

    protected $fillable = ['variant_id', 'currency', 'old_price', 'new_price', 'changed_by'];

    protected $casts = [
        'old_price' => 'integer',
        'new_price' => 'integer',
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class, 'variant_id');
    }
}
