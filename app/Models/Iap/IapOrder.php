<?php

namespace App\Models\Iap;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class IapOrder extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELED = 'canceled';

    protected $table = 'iap_orders';

    protected $fillable = [
        'uuid',
        'user_id',
        'iap_product_id',
        'status',
        'store',
        'currency',
        'expected_amount',
        'metadata',
    ];

    protected $casts = [
        'expected_amount' => 'decimal:2',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (IapOrder $order) {
            if (empty($order->uuid)) {
                $order->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(IapProduct::class, 'iap_product_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(IapTransaction::class, 'iap_order_id');
    }
}
