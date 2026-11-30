<?php

namespace App\Models\Iap;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IapTransaction extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_REVOKED = 'revoked';
    public const STATUS_EXPIRED = 'expired';

    protected $table = 'iap_transactions';

    protected $fillable = [
        'user_id',
        'iap_order_id',
        'iap_product_id',
        'iap_store_product_id',
        'store',
        'transaction_id',
        'original_transaction_id',
        'purchase_token',
        'purchase_token_hash',
        'app_id',
        'product_id',
        'transaction_type',
        'status',
        'purchased_at',
        'expires_at',
        'revoked_at',
        'refunded_at',
        'currency',
        'amount',
        'verification_source',
        'verification_payload',
        'metadata',
    ];

    protected $hidden = [
        'purchase_token',
        'verification_payload',
    ];

    protected $casts = [
        'purchased_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'refunded_at' => 'datetime',
        'amount' => 'decimal:2',
        'verification_payload' => 'array',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(IapOrder::class, 'iap_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(IapProduct::class, 'iap_product_id');
    }

    public function storeProduct(): BelongsTo
    {
        return $this->belongsTo(IapStoreProduct::class, 'iap_store_product_id');
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(IapEntitlement::class, 'iap_transaction_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(IapConsumableLedger::class, 'iap_transaction_id');
    }
}
