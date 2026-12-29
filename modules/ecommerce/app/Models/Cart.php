<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Ecommerce\Support\Currency;

class Cart extends Model
{
    use HasUuids;

    protected $table = 'ecommerce_carts';

    protected $fillable = ['user_id', 'guest_token', 'coupon_code', 'currency'];

    public function currencyCode(): string
    {
        $code = strtoupper(trim((string) ($this->currency ?? '')));

        return $code !== '' ? $code : Currency::base();
    }

    public function scopeGuest($query)
    {
        return $query->whereNotNull('guest_token');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class, 'cart_id');
    }
}
