<?php

namespace Modules\Ecommerce\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentEvent extends Model
{
    public const STATUS_RECEIVED = 'received';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_FAILED = 'failed';

    protected $table = 'ecommerce_payment_events';

    protected $fillable = [
        'gateway', 'external_id', 'event_type', 'payload', 'status',
        'attempts', 'error', 'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'attempts' => 'integer',
        'processed_at' => 'datetime',
    ];
}
