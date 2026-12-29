<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TaxRate extends Model
{
    use HasUuids;

    protected $table = 'ecommerce_tax_rates';

    protected $fillable = [
        'name', 'country', 'region', 'rate_basis_points', 'is_inclusive', 'priority', 'is_active',
    ];

    protected $casts = [
        'rate_basis_points' => 'integer',
        'is_inclusive' => 'boolean',
        'priority' => 'integer',
        'is_active' => 'boolean',
    ];
}
