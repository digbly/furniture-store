<?php

namespace Modules\Ecommerce\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Category extends Model implements TranslatableContract
{
    use HasUuids, Translatable;

    protected $table = 'ecommerce_categories';

    protected $translationForeignKey = 'category_id';

    protected $fillable = ['parent_id', 'position'];

    public array $translatedAttributes = ['name', 'slug', 'description'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'ecommerce_category_product', 'category_id', 'product_id');
    }

    public function displayName(): string
    {
        return (string) ($this->translations->firstWhere('locale', app('translator')->getLocale())
            ?? $this->translations->first())?->name;
    }
}
