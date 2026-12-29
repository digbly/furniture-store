<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderTaxLine extends Model
{
    protected $table = 'ecommerce_order_tax_lines';

    protected $fillable = [
        'order_id', 'name', 'rate_basis_points', 'taxable_amount', 'amount',
    ];

    protected $casts = [
        'rate_basis_points' => 'integer',
        'taxable_amount' => 'integer',
        'amount' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
