<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryTranslation extends Model
{
    protected $table = 'ecommerce_category_translations';

    protected $fillable = ['category_id', 'locale', 'name', 'slug', 'description'];
}
