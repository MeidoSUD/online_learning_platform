<?php

namespace App\Models\Iap;

use Illuminate\Database\Eloquent\Model;

class IapStoreNotification extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_PROCESSED = 'processed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_IGNORED = 'ignored';

    protected $table = 'iap_store_notifications';

    protected $fillable = [
        'store',
        'notification_id',
        'notification_type',
        'transaction_id',
        'original_transaction_id',
        'purchase_token',
        'status',
        'payload',
        'processed_at',
        'error',
    ];

    protected $hidden = [
        'purchase_token',
    ];

    protected $casts = [
        'payload' => 'array',
        'processed_at' => 'datetime',
    ];
}
