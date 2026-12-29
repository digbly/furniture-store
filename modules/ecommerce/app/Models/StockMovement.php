<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_SALE = 'sale';

    public const TYPE_CANCEL = 'cancel';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_RETURN = 'return';

    public const TYPE_RESERVATION = 'reservation';

    public const TYPE_RELEASE = 'release';

    protected $table = 'ecommerce_stock_movements';

    protected $fillable = ['variant_id', 'type', 'quantity', 'reference_type', 'reference_id', 'note'];

    protected $casts = ['quantity' => 'integer'];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class, 'variant_id');
    }
}
