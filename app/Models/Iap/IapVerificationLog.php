<?php

namespace App\Models\Iap;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IapVerificationLog extends Model
{
    public $timestamps = false;

    protected $table = 'iap_verification_logs';

    protected $fillable = [
        'user_id',
        'iap_order_id',
        'store',
        'verification_status',
        'verification_method',
        'response_summary',
        'error',
        'created_at',
    ];

    protected $casts = [
        'response_summary' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(IapOrder::class, 'iap_order_id');
    }
}
