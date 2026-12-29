<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasUuids;

    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    protected $table = 'ecommerce_coupons';

    protected $fillable = [
        'code', 'type', 'value', 'min_subtotal', 'max_discount', 'usage_limit',
        'per_user_limit', 'starts_at', 'expires_at', 'is_active',
        'free_shipping', 'auto_apply', 'stackable',
    ];

    protected $casts = [
        'value' => 'integer',
        'min_subtotal' => 'integer',
        'max_discount' => 'integer',
        'usage_limit' => 'integer',
        'per_user_limit' => 'integer',
        'used_count' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'free_shipping' => 'boolean',
        'auto_apply' => 'boolean',
        'stackable' => 'boolean',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'ecommerce_coupon_product', 'coupon_id', 'product_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'ecommerce_coupon_category', 'coupon_id', 'category_id');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class, 'coupon_id');
    }

    public function isFreeShipping(): bool
    {
        return (bool) $this->free_shipping;
    }

    public function isScoped(): bool
    {
        return $this->products()->exists() || $this->categories()->exists();
    }
}
