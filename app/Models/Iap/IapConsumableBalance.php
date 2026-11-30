<?php

namespace App\Models\Iap;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IapConsumableBalance extends Model
{
    use HasFactory;

    protected $table = 'iap_consumable_balances';

    protected $fillable = [
        'user_id',
        'balance_code',
        'balance',
    ];

    protected $casts = [
        'balance' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
