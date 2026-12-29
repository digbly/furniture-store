<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $table = 'ecommerce_order_items';

    protected $fillable = [
        'order_id', 'variant_id', 'product_name', 'variant_label', 'sku', 'unit_price', 'quantity', 'total',
    ];

    protected $casts = [
        'unit_price' => 'integer',
        'quantity' => 'integer',
        'total' => 'integer',
    ];
}
