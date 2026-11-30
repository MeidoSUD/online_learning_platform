<?php

namespace App\Models\Iap;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IapEntitlement extends Model
{
    use HasFactory;

    public const SOURCE_PURCHASE = 'purchase';
    public const SOURCE_SUBSCRIPTION = 'subscription';
    public const SOURCE_RESTORE = 'restore';
    public const SOURCE_ADMIN = 'admin';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    protected $table = 'iap_entitlements';

    protected $fillable = [
        'user_id',
        'entitlement_code',
        'iap_product_id',
        'iap_transaction_id',
        'source',
        'status',
        'starts_at',
        'expires_at',
        'revoked_at',
        'metadata',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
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

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(IapTransaction::class, 'iap_transaction_id');
    }

    public function isCurrentlyActive(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }
        if ($this->revoked_at !== null) {
            return false;
        }
        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }
        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }
        return true;
    }
}
