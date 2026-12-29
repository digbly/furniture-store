<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_FAILED = 'failed';

    protected $table = 'ecommerce_payments';

    protected $fillable = [
        'order_id', 'gateway', 'reference', 'status', 'amount', 'currency',
        'redirect_url', 'paid_at', 'failed_at', 'expires_at', 'metadata',
    ];

    protected $casts = [
        'amount' => 'integer',
        'paid_at' => 'datetime',
        'failed_at' => 'datetime',
        'expires_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function markPaid(array $metadata = []): void
    {
        $this->update([
            'status' => self::STATUS_PAID,
            'paid_at' => $this->paid_at ?? now(),
            'metadata' => $metadata ? array_merge($this->metadata ?? [], $metadata) : $this->metadata,
        ]);
    }

    public function markFailed(?string $error = null): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'failed_at' => now(),
            'metadata' => $error === null
                ? $this->metadata
                : array_merge($this->metadata ?? [], ['error' => $error]),
        ]);
    }

    public function markExpired(): void
    {
        $this->update([
            'status' => self::STATUS_EXPIRED,
            'expires_at' => $this->expires_at ?? now(),
        ]);
    }
}
