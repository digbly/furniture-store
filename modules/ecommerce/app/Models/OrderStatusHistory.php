<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    protected $table = 'ecommerce_order_status_history';

    protected $fillable = [
        'order_id',
        'from_status',
        'to_status',
        'from_payment_status',
        'to_payment_status',
        'note',
        'actor_type',
        'actor_id',
    ];

    protected $casts = [
        'order_id' => 'string',
        'actor_id' => 'string',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
