<?php

namespace App\Services\Iap;

use App\Models\Iap\IapEntitlement;
use App\Models\Iap\IapOrder;
use App\Models\Iap\IapProduct;
use App\Models\Iap\IapStoreProduct;
use App\Models\Iap\IapSubscription;
use App\Models\Iap\IapTransaction;
use App\Models\Iap\IapVerificationLog;
use App\Models\User;
use App\Services\Iap\DTO\StoreVerificationResult;
use App\Services\Iap\Exceptions\IapException;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PurchaseProcessingService
{
    public function __construct(
        private readonly GooglePlayVerificationService $googleService,
        private readonly ApplePurchaseVerificationService $appleService,
        private readonly ConsumableBalanceService $balanceService,
    ) {
    }

    public function createOrder(User $user, string $productCode, string $store, array $metadata = []): array
    {
        $product = IapProduct::where('code', $productCode)
            ->where('is_active', true)
            ->first();

        if ($product === null) {
            throw new IapException('Product not found or inactive.', 404, 'product_not_available');
        }

        $storeProduct = IapStoreProduct::where('iap_product_id', $product->id)
            ->where('store', $store)
            ->where('is_active', true)
            ->first();

        if ($storeProduct === null) {
            throw new IapException('Product is not configured for the selected store.', 422, 'store_product_not_found');
        }

        $order = IapOrder::create([
            'user_id' => $user->id,
            'iap_product_id' => $product->id,
            'status' => IapOrder::STATUS_PENDING,
            'store' => $store,
            'currency' => config('iap.default_currency', 'USD'),
            'metadata' => $metadata,
        ]);

        return [
            'order' => $order,
            'product' => $product,
            'store_product' => $storeProduct,
        ];
    }

    public function verifyPurchase(User $user, array $payload): array
    {
        $store = (string) ($payload['store'] ?? '');
        $order = null;

        if (!empty($payload['order_uuid'])) {
            $order = IapOrder::where('uuid', $payload['order_uuid'])->first();
            if ($order === null) {
                throw new IapException('Purchase order not found.', 404, 'order_not_found');
            }
            if ((int) $order->user_id !== (int) $user->id) {
                throw new IapException('Order does not belong to the authenticated user.', 403, 'order_ownership_mismatch');
            }
            if ($order->store !== $store) {
                throw new IapException('Order store mismatch.', 422, 'order_store_mismatch');
            }
        }

        $storeProduct = $this->resolveStoreProduct($store, $payload, $order);
        $product = $storeProduct->product;

        if (!$product->is_active || !$storeProduct->is_active) {
            throw new IapException('Product is no longer active.', 422, 'product_inactive');
        }

        $appId = (string) ($payload['app_id'] ?? $storeProduct->app_id);
        if ($appId !== $storeProduct->app_id) {
            throw new IapException('Application identifier mismatch.', 422, 'app_id_mismatch');
        }

        $verificationResult = $this->verifyWithStore($store, $storeProduct, $product, $payload);

        IapVerificationLog::create([
            'user_id' => $user->id,
            'iap_order_id' => $order?->id,
            'store' => $store,
            'verification_status' => $verificationResult->valid ? 'success' : 'failed',
            'verification_method' => $verificationResult->verificationSource,
            'response_summary' => $verificationResult->toSummaryArray(),
            'error' => $verificationResult->error,
            'created_at' => now(),
        ]);

        if (!$verificationResult->valid) {
            if ($order !== null && $order->status === IapOrder::STATUS_PENDING) {
                $order->update(['status' => $verificationResult->status === 'canceled' ? IapOrder::STATUS_CANCELED : IapOrder::STATUS_FAILED]);
            }
            throw new IapException($verificationResult->error ?? 'Purchase verification failed.', 422, 'verification_failed');
        }

        return DB::transaction(function () use ($user, $order, $product, $storeProduct, $verificationResult) {
            $tokenHash = $verificationResult->purchaseToken
                ? hash('sha256', $verificationResult->purchaseToken)
                : null;

            $existingTx = IapTransaction::where('store', $verificationResult->store)
                ->where('transaction_id', $verificationResult->transactionId)
                ->lockForUpdate()
                ->first();

            if ($existingTx !== null) {
                if ((int) $existingTx->user_id !== (int) $user->id) {
                    throw new IapException('Transaction belongs to another account.', 409, 'cross_user_transaction_claim');
                }

                if ($order !== null && $order->status !== IapOrder::STATUS_COMPLETED) {
                    $order->update(['status' => IapOrder::STATUS_COMPLETED]);
                }

                return $this->buildVerificationResponse($user, $existingTx, $product, true);
            }

            if ($tokenHash !== null) {
                $tokenOwnerTx = IapTransaction::where('store', $verificationResult->store)
                    ->where('purchase_token_hash', $tokenHash)
                    ->lockForUpdate()
                    ->first();

                if ($tokenOwnerTx !== null && (int) $tokenOwnerTx->user_id !== (int) $user->id) {
                    throw new IapException('Purchase token is already bound to another account.', 409, 'cross_user_token_claim');
                }
            }

            if ($verificationResult->originalTransactionId !== null) {
                $origOwnerTx = IapTransaction::where('store', $verificationResult->store)
                    ->where('original_transaction_id', $verificationResult->originalTransactionId)
                    ->lockForUpdate()
                    ->first();

                if ($origOwnerTx !== null && (int) $origOwnerTx->user_id !== (int) $user->id) {
                    throw new IapException('Subscription chain is already bound to another account.', 409, 'cross_user_subscription_claim');
                }
            }

            $transaction = IapTransaction::create([
                'user_id' => $user->id,
                'iap_order_id' => $order?->id,
                'iap_product_id' => $product->id,
                'iap_store_product_id' => $storeProduct->id,
                'store' => $verificationResult->store,
                'transaction_id' => $verificationResult->transactionId,
                'original_transaction_id' => $verificationResult->originalTransactionId,
                'purchase_token' => $verificationResult->purchaseToken,
                'purchase_token_hash' => $tokenHash,
                'app_id' => $verificationResult->appId,
                'product_id' => $verificationResult->productId,
                'transaction_type' => $product->product_type,
                'status' => $verificationResult->status,
                'purchased_at' => $verificationResult->purchasedAt ?? now(),
                'expires_at' => $verificationResult->expiresAt,
                'revoked_at' => $verificationResult->revokedAt,
                'refunded_at' => $verificationResult->refundedAt,
                'currency' => $verificationResult->currency,
                'amount' => $verificationResult->amount,
                'verification_source' => $verificationResult->verificationSource,
                'verification_payload' => $verificationResult->sanitizedPayload,
                'metadata' => ['order_uuid' => $order?->uuid],
            ]);

            $this->fulfillProduct($user, $product, $storeProduct, $transaction, $verificationResult);

            if ($order !== null) {
                $order->update(['status' => IapOrder::STATUS_COMPLETED]);
            }

            return $this->buildVerificationResponse($user, $transaction, $product, false);
        });
    }

    public function restorePurchases(User $user, string $store, array $purchases): array
    {
        $restoredProducts = [];
        $failedItems = [];

        foreach ($purchases as $index => $item) {
            try {
                $payload = array_merge($item, ['store' => $store]);
                $result = $this->verifyPurchase($user, $payload);
                $restoredProducts[] = [
                    'product_code' => $result['transaction']->product->code ?? null,
                    'product_id' => $result['transaction']->product_id,
                    'transaction_id' => $result['transaction']->transaction_id,
                    'already_processed' => $result['idempotent_replay'],
                ];
            } catch (\Throwable $e) {
                $failedItems[] = [
                    'index' => $index,
                    'product_id' => $item['product_id'] ?? null,
                    'transaction_id' => $item['transaction_id'] ?? null,
                    'error' => $e->getMessage(),
                ];
            }
        }

        EntitlementService::recalculate($user);

        $activeEntitlements = $user->iapEntitlements()
            ->where('status', IapEntitlement::STATUS_ACTIVE)
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->get();

        $expiredSubscriptions = $user->iapSubscriptions()
            ->with('product')
            ->whereIn('status', [IapSubscription::STATUS_EXPIRED, IapSubscription::STATUS_REVOKED, IapSubscription::STATUS_REFUNDED])
            ->orderByDesc('expires_at')
            ->get();

        return [
            'restored_products' => $restoredProducts,
            'active_entitlements' => $activeEntitlements,
            'expired_subscriptions' => $expiredSubscriptions,
            'failed_items' => $failedItems,
        ];
    }

    private function resolveStoreProduct(string $store, array $payload, ?IapOrder $order): IapStoreProduct
    {
        $query = IapStoreProduct::with('product')->where('store', $store);

        if ($order !== null) {
            $query->where('iap_product_id', $order->iap_product_id);
        }

        if (!empty($payload['product_id'])) {
            $query->where('product_id', $payload['product_id']);
        }

        if (!empty($payload['base_plan_id'])) {
            $query->where('base_plan_id', $payload['base_plan_id']);
        }

        $storeProduct = $query->first();
        if ($storeProduct === null || $storeProduct->product === null) {
            throw new IapException('Store product mapping not found.', 404, 'store_product_not_found');
        }

        return $storeProduct;
    }

    private function verifyWithStore(
        string $store,
        IapStoreProduct $storeProduct,
        IapProduct $product,
        array $payload
    ): StoreVerificationResult {
        if ($store === IapStoreProduct::STORE_GOOGLE_PLAY) {
            return $this->googleService->verify(
                productId: $storeProduct->product_id,
                purchaseToken: (string) ($payload['purchase_token'] ?? ''),
                productType: $product->product_type,
                packageName: $storeProduct->app_id
            );
        }

        if ($store === IapStoreProduct::STORE_APP_STORE) {
            return $this->appleService->verify(
                transactionId: isset($payload['transaction_id']) ? (string) $payload['transaction_id'] : null,
                signedTransaction: isset($payload['signed_transaction']) ? (string) $payload['signed_transaction'] : null,
                expectedProductId: $storeProduct->product_id,
                expectedBundleId: $storeProduct->app_id
            );
        }

        throw new IapException('Unsupported store: ' . $store, 422, 'unsupported_store');
    }

    private function fulfillProduct(
        User $user,
        IapProduct $product,
        IapStoreProduct $storeProduct,
        IapTransaction $transaction,
        StoreVerificationResult $verificationResult
    ): void {
        if ($product->isConsumable()) {
            $quantity = (int) ($product->consumable_quantity ?? 0);
            $balanceCode = $product->balance_code ?: ($product->entitlement_code ?: $product->code);
            if ($quantity > 0) {
                $this->balanceService->credit(
                    user: $user,
                    balanceCode: $balanceCode,
                    quantity: $quantity,
                    transaction: $transaction,
                    description: "Purchase of {$product->code}"
                );
            }
            return;
        }

        if ($product->isNonConsumable()) {
            if (!empty($product->entitlement_code)) {
                EntitlementService::grant(
                    user: $user,
                    entitlementCode: $product->entitlement_code,
                    product: $product,
                    transaction: $transaction,
                    source: IapEntitlement::SOURCE_PURCHASE,
                    startsAt: $verificationResult->purchasedAt ?? now(),
                    expiresAt: null
                );
            }
            return;
        }

        if ($product->isNonRenewingSubscription()) {
            $days = (int) ($product->duration_days ?? 30);
            $startsAt = $verificationResult->purchasedAt ?? now();
            $expiresAt = $verificationResult->expiresAt ?? Carbon::parse($startsAt)->addDays($days);

            if (!empty($product->entitlement_code)) {
                EntitlementService::grant(
                    user: $user,
                    entitlementCode: $product->entitlement_code,
                    product: $product,
                    transaction: $transaction,
                    source: IapEntitlement::SOURCE_PURCHASE,
                    startsAt: $startsAt,
                    expiresAt: $expiresAt
                );
            }
            return;
        }

        if ($product->isSubscription()) {
            $tokenHash = $verificationResult->purchaseToken
                ? hash('sha256', $verificationResult->purchaseToken)
                : null;

            $subscription = IapSubscription::where('store', $verificationResult->store)
                ->where(function ($q) use ($verificationResult, $tokenHash) {
                    if ($verificationResult->originalTransactionId !== null) {
                        $q->where('original_transaction_id', $verificationResult->originalTransactionId);
                    }
                    if ($tokenHash !== null) {
                        $q->orWhere('purchase_token_hash', $tokenHash);
                    }
                })
                ->lockForUpdate()
                ->first();

            $subData = [
                'user_id' => $user->id,
                'iap_product_id' => $product->id,
                'iap_store_product_id' => $storeProduct->id,
                'store' => $verificationResult->store,
                'original_transaction_id' => $verificationResult->originalTransactionId,
                'transaction_id' => $verificationResult->transactionId,
                'purchase_token' => $verificationResult->purchaseToken,
                'purchase_token_hash' => $tokenHash,
                'status' => $verificationResult->subscriptionStatus ?? IapSubscription::STATUS_ACTIVE,
                'started_at' => $subscription?->started_at ?? $verificationResult->purchasedAt ?? now(),
                'expires_at' => $verificationResult->expiresAt,
                'canceled_at' => $verificationResult->canceledAt,
                'revoked_at' => $verificationResult->revokedAt,
                'grace_period_expires_at' => $verificationResult->gracePeriodExpiresAt,
                'auto_renew_enabled' => $verificationResult->autoRenewEnabled ?? true,
                'last_verified_at' => now(),
            ];

            if ($subscription === null) {
                $subscription = IapSubscription::create($subData);
            } else {
                $subscription->update($subData);
            }

            EntitlementService::syncFromSubscription($subscription, $transaction);
        }
    }

    private function buildVerificationResponse(
        User $user,
        IapTransaction $transaction,
        IapProduct $product,
        bool $idempotentReplay
    ): array {
        $transaction->loadMissing('product');

        $entitlements = $user->iapEntitlements()
            ->where('status', IapEntitlement::STATUS_ACTIVE)
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->get();

        $subscription = null;
        if ($product->isSubscription()) {
            $subscription = $user->iapSubscriptions()
                ->where('iap_product_id', $product->id)
                ->orderByDesc('id')
                ->first();
        }

        $balances = $this->balanceService->getBalances($user);

        return [
            'idempotent_replay' => $idempotentReplay,
            'transaction' => $transaction,
            'entitlements' => $entitlements,
            'subscription' => $subscription,
            'balances' => $balances,
        ];
    }
}
