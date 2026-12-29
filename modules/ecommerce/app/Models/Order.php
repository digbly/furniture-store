<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;

class Order extends Model
{
    use HasUuids;

    protected $table = 'ecommerce_orders';

    protected $fillable = [
        'number', 'user_id', 'guest_token', 'status', 'payment_status', 'payment_method_id', 'payment_method', 'payment_method_name', 'currency',
        'base_currency', 'exchange_rate', 'base_subtotal', 'base_discount', 'base_shipping_total', 'base_tax_total', 'base_total',
        'subtotal', 'discount', 'total', 'coupon_id', 'coupon_code', 'customer_name',
        'customer_email', 'customer_phone', 'customer_address', 'note', 'paid_at', 'cancelled_at',
        'shipping_zone_id', 'shipping_rate_id', 'shipping_method', 'shipping_total',
        'tax_total', 'shipping_country', 'shipping_region', 'shipping_city', 'shipping_postcode',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'payment_status' => PaymentStatus::class,
        'subtotal' => 'integer',
        'discount' => 'integer',
        'total' => 'integer',
        'shipping_total' => 'integer',
        'tax_total' => 'integer',
        'exchange_rate' => 'decimal:8',
        'base_subtotal' => 'integer',
        'base_discount' => 'integer',
        'base_shipping_total' => 'integer',
        'base_tax_total' => 'integer',
        'base_total' => 'integer',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id');
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }

    public function shippingRate(): BelongsTo
    {
        return $this->belongsTo(ShippingRate::class, 'shipping_rate_id');
    }

    public function taxLines(): HasMany
    {
        return $this->hasMany(OrderTaxLine::class, 'order_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id')->orderBy('created_at')->orderBy('id');
    }

    /** Kept on the order, so it survives the method being renamed or deleted. */
    public function paymentLabel(): string
    {
        return $this->payment_method_name ?? $this->payment_method;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }
}
