<?php

namespace App\Models\Iap;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IapConsumableLedger extends Model
{
    public const OPERATION_CREDIT = 'credit';
    public const OPERATION_DEBIT = 'debit';
    public const OPERATION_REFUND = 'refund';
    public const OPERATION_REVERSAL = 'reversal';
    public const OPERATION_ADJUSTMENT = 'adjustment';

    public $timestamps = false;

    protected $table = 'iap_consumable_ledger';

    protected $fillable = [
        'user_id',
        'balance_code',
        'iap_transaction_id',
        'operation',
        'quantity',
        'balance_before',
        'balance_after',
        'idempotency_key',
        'description',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'balance_before' => 'integer',
        'balance_after' => 'integer',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(IapTransaction::class, 'iap_transaction_id');
    }
}
