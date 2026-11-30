<?php

namespace App\Models\Iap;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IapStoreProduct extends Model
{
    use HasFactory;

    public const STORE_GOOGLE_PLAY = 'google_play';
    public const STORE_APP_STORE = 'app_store';

    protected $table = 'iap_store_products';

    protected $fillable = [
        'iap_product_id',
        'store',
        'app_id',
        'product_id',
        'subscription_group_id',
        'base_plan_id',
        'offer_id',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'metadata' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(IapProduct::class, 'iap_product_id');
    }
}
