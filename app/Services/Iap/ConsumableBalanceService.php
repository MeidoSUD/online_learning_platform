<?php

namespace App\Services\Iap;

use App\Models\Iap\IapConsumableBalance;
use App\Models\Iap\IapConsumableLedger;
use App\Models\Iap\IapTransaction;
use App\Models\User;
use App\Services\Iap\Exceptions\IapException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ConsumableBalanceService
{
    public function getBalances(User $user): Collection
    {
        return IapConsumableBalance::where('user_id', $user->id)
            ->orderBy('balance_code')
            ->get();
    }

    public function getBalance(User $user, string $balanceCode): int
    {
        $row = IapConsumableBalance::where('user_id', $user->id)
            ->where('balance_code', $balanceCode)
            ->first();

        return $row ? (int) $row->balance : 0;
    }

    public function credit(
        User $user,
        string $balanceCode,
        int $quantity,
        ?IapTransaction $transaction = null,
        ?string $description = null,
        ?string $idempotencyKey = null,
        array $metadata = []
    ): IapConsumableLedger {
        if ($quantity <= 0) {
            throw new IapException('Credit quantity must be positive.', 422, 'invalid_credit_quantity');
        }

        return DB::transaction(function () use ($user, $balanceCode, $quantity, $transaction, $description, $idempotencyKey, $metadata) {
            if ($transaction !== null) {
                $existingByTx = IapConsumableLedger::where('iap_transaction_id', $transaction->id)
                    ->where('operation', IapConsumableLedger::OPERATION_CREDIT)
                    ->first();
                if ($existingByTx !== null) {
                    return $existingByTx;
                }
            }

            if ($idempotencyKey !== null) {
                $existingByKey = IapConsumableLedger::where('idempotency_key', $idempotencyKey)->first();
                if ($existingByKey !== null) {
                    return $existingByKey;
                }
            }

            $balanceRow = $this->lockOrCreateBalance($user, $balanceCode);
            $before = (int) $balanceRow->balance;
            $after = $before + $quantity;

            $balanceRow->update(['balance' => $after]);

            return IapConsumableLedger::create([
                'user_id' => $user->id,
                'balance_code' => $balanceCode,
                'iap_transaction_id' => $transaction?->id,
                'operation' => IapConsumableLedger::OPERATION_CREDIT,
                'quantity' => $quantity,
                'balance_before' => $before,
                'balance_after' => $after,
                'idempotency_key' => $idempotencyKey,
                'description' => $description ?? 'Consumable purchase credit',
                'metadata' => $metadata,
                'created_at' => now(),
            ]);
        });
    }

    public function debit(
        User $user,
        string $balanceCode,
        int $quantity,
        ?string $idempotencyKey = null,
        ?string $description = null,
        array $metadata = []
    ): IapConsumableLedger {
        if ($quantity <= 0) {
            throw new IapException('Debit quantity must be positive.', 422, 'invalid_debit_quantity');
        }

        return DB::transaction(function () use ($user, $balanceCode, $quantity, $idempotencyKey, $description, $metadata) {
            if ($idempotencyKey !== null) {
                $existingByKey = IapConsumableLedger::where('idempotency_key', $idempotencyKey)->first();
                if ($existingByKey !== null) {
                    return $existingByKey;
                }
            }

            $balanceRow = $this->lockOrCreateBalance($user, $balanceCode);
            $before = (int) $balanceRow->balance;

            if ($before < $quantity) {
                throw new IapException('Insufficient consumable balance.', 422, 'insufficient_balance');
            }

            $after = $before - $quantity;
            $balanceRow->update(['balance' => $after]);

            return IapConsumableLedger::create([
                'user_id' => $user->id,
                'balance_code' => $balanceCode,
                'operation' => IapConsumableLedger::OPERATION_DEBIT,
                'quantity' => -$quantity,
                'balance_before' => $before,
                'balance_after' => $after,
                'idempotency_key' => $idempotencyKey,
                'description' => $description ?? 'Consumable balance debit',
                'metadata' => $metadata,
                'created_at' => now(),
            ]);
        });
    }

    public function refund(
        User $user,
        string $balanceCode,
        int $quantity,
        IapTransaction $transaction,
        ?string $description = null,
        array $metadata = []
    ): IapConsumableLedger {
        if ($quantity <= 0) {
            throw new IapException('Refund quantity must be positive.', 422, 'invalid_refund_quantity');
        }

        return DB::transaction(function () use ($user, $balanceCode, $quantity, $transaction, $description, $metadata) {
            $existing = IapConsumableLedger::where('iap_transaction_id', $transaction->id)
                ->where('operation', IapConsumableLedger::OPERATION_REFUND)
                ->first();
            if ($existing !== null) {
                return $existing;
            }

            $balanceRow = $this->lockOrCreateBalance($user, $balanceCode);
            $before = (int) $balanceRow->balance;
            $deducted = min($before, $quantity);
            $after = $before - $deducted;

            $balanceRow->update(['balance' => $after]);

            return IapConsumableLedger::create([
                'user_id' => $user->id,
                'balance_code' => $balanceCode,
                'iap_transaction_id' => $transaction->id,
                'operation' => IapConsumableLedger::OPERATION_REFUND,
                'quantity' => -$deducted,
                'balance_before' => $before,
                'balance_after' => $after,
                'description' => $description ?? 'Consumable refund reversal',
                'metadata' => array_merge($metadata, ['requested_refund_quantity' => $quantity]),
                'created_at' => now(),
            ]);
        });
    }

    public function adjust(
        User $user,
        string $balanceCode,
        int $delta,
        User $admin,
        string $reason,
        ?string $idempotencyKey = null
    ): IapConsumableLedger {
        if ($delta === 0) {
            throw new IapException('Adjustment delta cannot be zero.', 422, 'invalid_adjustment');
        }

        return DB::transaction(function () use ($user, $balanceCode, $delta, $admin, $reason, $idempotencyKey) {
            if ($idempotencyKey !== null) {
                $existing = IapConsumableLedger::where('idempotency_key', $idempotencyKey)->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            $balanceRow = $this->lockOrCreateBalance($user, $balanceCode);
            $before = (int) $balanceRow->balance;
            $after = $before + $delta;

            if ($after < 0) {
                throw new IapException('Adjustment would result in a negative balance.', 422, 'negative_balance');
            }

            $balanceRow->update(['balance' => $after]);

            return IapConsumableLedger::create([
                'user_id' => $user->id,
                'balance_code' => $balanceCode,
                'operation' => IapConsumableLedger::OPERATION_ADJUSTMENT,
                'quantity' => $delta,
                'balance_before' => $before,
                'balance_after' => $after,
                'idempotency_key' => $idempotencyKey,
                'description' => $reason,
                'metadata' => [
                    'admin_id' => $admin->id,
                    'admin_email' => $admin->email,
                ],
                'created_at' => now(),
            ]);
        });
    }

    private function lockOrCreateBalance(User $user, string $balanceCode): IapConsumableBalance
    {
        $row = IapConsumableBalance::where('user_id', $user->id)
            ->where('balance_code', $balanceCode)
            ->lockForUpdate()
            ->first();

        if ($row !== null) {
            return $row;
        }

        IapConsumableBalance::firstOrCreate(
            ['user_id' => $user->id, 'balance_code' => $balanceCode],
            ['balance' => 0]
        );

        return IapConsumableBalance::where('user_id', $user->id)
            ->where('balance_code', $balanceCode)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
