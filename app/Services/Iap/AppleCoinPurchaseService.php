<?php

namespace App\Services\Iap;

use App\Models\Iap\IapOrder;
use App\Models\Iap\IapProduct;
use App\Models\Iap\IapStoreProduct;
use App\Models\Iap\IapTransaction;
use App\Models\Iap\IapVerificationLog;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Iap\Exceptions\IapException;
use Illuminate\Support\Facades\DB;

class AppleCoinPurchaseService
{
    public function __construct(
        private readonly ApplePurchaseVerificationService $appleService,
        private readonly ConsumableBalanceService $balanceService,
    ) {
    }

    /**
     * Verify an Apple IAP transaction server-side and credit the user's wallet & coin balance.
     */
    public function verifyAndCredit(User $user, array $payload): array
    {
        $expectedBundleId = (string) config('iap.apple.bundle_id');
        if (empty($expectedBundleId)) {
            throw new IapException('Apple bundle ID is not configured.', 500, 'apple_bundle_not_configured');
        }

        $order = null;
        if (!empty($payload['order_uuid'])) {
            $order = IapOrder::where('uuid', $payload['order_uuid'])->first();
            if ($order === null) {
                throw new IapException('Purchase order not found.', 404, 'order_not_found');
            }
            if ((int) $order->user_id !== (int) $user->id) {
                throw new IapException('Order does not belong to the authenticated user.', 403, 'order_ownership_mismatch');
            }
        }

        $verificationResult = $this->appleService->verify(
            transactionId: isset($payload['transaction_id']) ? (string) $payload['transaction_id'] : null,
            signedTransaction: isset($payload['signed_transaction']) ? (string) $payload['signed_transaction'] : null,
            expectedProductId: !empty($payload['product_id']) ? (string) $payload['product_id'] : null,
            expectedBundleId: $expectedBundleId
        );

        IapVerificationLog::create([
            'user_id' => $user->id,
            'iap_order_id' => $order?->id,
            'store' => IapStoreProduct::STORE_APP_STORE,
            'verification_status' => $verificationResult->valid ? 'success' : 'failed',
            'verification_method' => $verificationResult->verificationSource,
            'response_summary' => $verificationResult->toSummaryArray(),
            'error' => $verificationResult->error,
            'created_at' => now(),
        ]);

        if (!$verificationResult->valid) {
            if ($order !== null && $order->status === IapOrder::STATUS_PENDING) {
                $order->update(['status' => IapOrder::STATUS_FAILED]);
            }
            throw new IapException($verificationResult->error ?? 'Apple purchase verification failed.', 422, 'apple_verification_failed');
        }

        if (empty($verificationResult->transactionId)) {
            throw new IapException('Apple transaction ID missing from verified payload.', 422, 'missing_transaction_id');
        }

        $storeProduct = IapStoreProduct::with('product')
            ->where('store', IapStoreProduct::STORE_APP_STORE)
            ->where('app_id', $expectedBundleId)
            ->where('product_id', $verificationResult->productId)
            ->where('is_active', true)
            ->first();

        if ($storeProduct === null || $storeProduct->product === null || !$storeProduct->product->is_active) {
            throw new IapException('Coin package not found or inactive for Apple App Store.', 404, 'coin_package_not_found');
        }

        $product = $storeProduct->product;
        if (!$product->isConsumable() || (int) $product->consumable_quantity <= 0) {
            throw new IapException('Product is not a valid consumable coin package.', 422, 'invalid_coin_package');
        }

        $coinsToCredit = (int) $product->consumable_quantity;
        $balanceCode = $product->balance_code ?: 'coins';

        return DB::transaction(function () use ($user, $order, $product, $storeProduct, $verificationResult, $coinsToCredit, $balanceCode) {
            $existingTx = IapTransaction::where('store', IapStoreProduct::STORE_APP_STORE)
                ->where('transaction_id', $verificationResult->transactionId)
                ->lockForUpdate()
                ->first();

            if ($existingTx !== null) {
                if ((int) $existingTx->user_id !== (int) $user->id) {
                    throw new IapException('This Apple transaction belongs to another account.', 409, 'cross_user_transaction_claim');
                }

                $wallet = Wallet::getOrCreateForUser($user->id);

                return [
                    'already_processed' => true,
                    'coins_credited' => 0,
                    'wallet_balance' => (float) $wallet->balance,
                    'coins_balance' => $this->balanceService->getBalance($user, $balanceCode),
                    'transaction' => $existingTx,
                    'product' => $product,
                ];
            }

            $transaction = IapTransaction::create([
                'user_id' => $user->id,
                'iap_order_id' => $order?->id,
                'iap_product_id' => $product->id,
                'iap_store_product_id' => $storeProduct->id,
                'store' => IapStoreProduct::STORE_APP_STORE,
                'transaction_id' => $verificationResult->transactionId,
                'original_transaction_id' => $verificationResult->originalTransactionId,
                'app_id' => $verificationResult->appId,
                'product_id' => $verificationResult->productId,
                'transaction_type' => $product->product_type,
                'status' => $verificationResult->status,
                'purchased_at' => $verificationResult->purchasedAt ?? now(),
                'currency' => $verificationResult->currency,
                'amount' => $verificationResult->amount,
                'verification_source' => $verificationResult->verificationSource,
                'verification_payload' => $verificationResult->sanitizedPayload,
                'metadata' => ['order_uuid' => $order?->uuid],
            ]);

            $this->balanceService->credit(
                user: $user,
                balanceCode: $balanceCode,
                quantity: $coinsToCredit,
                transaction: $transaction,
                description: "Apple IAP purchase of {$product->code}"
            );

            $wallet = Wallet::getOrCreateForUser($user->id);
            $lockedWallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $balanceBefore = (float) $lockedWallet->balance;
            $lockedWallet->balance = $balanceBefore + $coinsToCredit;
            $lockedWallet->save();

            $walletTx = $lockedWallet->transactions()->create([
                'type' => 'credit',
                'amount' => $coinsToCredit,
                'balance_before' => $balanceBefore,
                'balance_after' => $lockedWallet->balance,
                'description' => "Apple IAP: {$product->name}",
                'reference_type' => 'apple_iap',
                'reference_id' => $transaction->id,
                'external_transaction_id' => $verificationResult->transactionId,
                'meta' => [
                    'store' => IapStoreProduct::STORE_APP_STORE,
                    'product_code' => $product->code,
                    'apple_product_id' => $verificationResult->productId,
                    'transaction_id' => $verificationResult->transactionId,
                    'original_transaction_id' => $verificationResult->originalTransactionId,
                    'environment' => $verificationResult->sanitizedPayload['environment'] ?? null,
                ],
            ]);

            if ($order !== null) {
                $order->update(['status' => IapOrder::STATUS_COMPLETED]);
            }

            return [
                'already_processed' => false,
                'coins_credited' => $coinsToCredit,
                'wallet_balance' => (float) $lockedWallet->balance,
                'coins_balance' => $this->balanceService->getBalance($user, $balanceCode),
                'transaction' => $transaction,
                'wallet_transaction' => $walletTx,
                'product' => $product,
            ];
        });
    }
}
