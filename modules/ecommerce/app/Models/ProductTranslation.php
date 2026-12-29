<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;

class ProductTranslation extends Model
{
    protected $table = 'ecommerce_product_translations';

    protected $fillable = [
        'product_id', 'locale', 'name', 'slug', 'description', 'content', 'meta_title', 'meta_description',
    ];
}
