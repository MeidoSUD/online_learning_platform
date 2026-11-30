<?php

namespace App\Models\Iap;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IapSubscription extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_TRIALING = 'trialing';
    public const STATUS_IN_GRACE_PERIOD = 'in_grace_period';
    public const STATUS_BILLING_RETRY = 'billing_retry';
    public const STATUS_CANCELED = 'canceled';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';
    public const STATUS_REFUNDED = 'refunded';

    protected $table = 'iap_subscriptions';

    protected $fillable = [
        'user_id',
        'iap_product_id',
        'iap_store_product_id',
        'store',
        'original_transaction_id',
        'transaction_id',
        'purchase_token',
        'purchase_token_hash',
        'status',
        'started_at',
        'expires_at',
        'canceled_at',
        'revoked_at',
        'billing_retry_at',
        'grace_period_expires_at',
        'auto_renew_enabled',
        'last_verified_at',
        'metadata',
    ];

    protected $hidden = [
        'purchase_token',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'canceled_at' => 'datetime',
        'revoked_at' => 'datetime',
        'billing_retry_at' => 'datetime',
        'grace_period_expires_at' => 'datetime',
        'auto_renew_enabled' => 'boolean',
        'last_verified_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(IapProduct::class, 'iap_product_id');
    }

    public function storeProduct(): BelongsTo
    {
        return $this->belongsTo(IapStoreProduct::class, 'iap_store_product_id');
    }

    public function isCurrentlyActive(): bool
    {
        if (in_array($this->status, [self::STATUS_REVOKED, self::STATUS_REFUNDED, self::STATUS_EXPIRED], true)) {
            return false;
        }

        if ($this->status === self::STATUS_IN_GRACE_PERIOD) {
            return $this->grace_period_expires_at === null || $this->grace_period_expires_at->isFuture();
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return in_array($this->status, [
            self::STATUS_ACTIVE,
            self::STATUS_TRIALING,
            self::STATUS_CANCELED,
            self::STATUS_BILLING_RETRY,
        ], true);
    }
}
