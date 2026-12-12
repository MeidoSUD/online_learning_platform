<?php

namespace App\Models\Iap;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IapProduct extends Model
{
    use HasFactory;

    public const TYPE_CONSUMABLE = 'consumable';
    public const TYPE_NON_CONSUMABLE = 'non_consumable';
    public const TYPE_SUBSCRIPTION = 'subscription';
    public const TYPE_NON_RENEWING_SUBSCRIPTION = 'non_renewing_subscription';

    protected $table = 'iap_products';

    protected $fillable = [
        'code',
        'name',
        'name_ar',
        'description',
        'description_ar',
        'product_type',
        'entitlement_code',
        'balance_code',
        'consumable_quantity',
        'price',
        'currency',
        'duration_days',
        'is_active',
        'sort_order',
        'metadata',
    ];

    protected $casts = [
        'consumable_quantity' => 'integer',
        'price' => 'decimal:2',
        'duration_days' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'metadata' => 'array',
    ];

    public function storeProducts(): HasMany
    {
        return $this->hasMany(IapStoreProduct::class, 'iap_product_id');
    }

    public function activeStoreProducts(): HasMany
    {
        return $this->hasMany(IapStoreProduct::class, 'iap_product_id')->where('is_active', true);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(IapOrder::class, 'iap_product_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(IapTransaction::class, 'iap_product_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(IapSubscription::class, 'iap_product_id');
    }

    public function isConsumable(): bool
    {
        return $this->product_type === self::TYPE_CONSUMABLE;
    }

    public function isSubscription(): bool
    {
        return $this->product_type === self::TYPE_SUBSCRIPTION;
    }

    public function isNonRenewingSubscription(): bool
    {
        return $this->product_type === self::TYPE_NON_RENEWING_SUBSCRIPTION;
    }

    public function isNonConsumable(): bool
    {
        return $this->product_type === self::TYPE_NON_CONSUMABLE;
    }
}
