<?php

namespace App\Services\Iap;

use App\Models\Iap\IapProduct;
use App\Models\Iap\IapStoreNotification;
use App\Models\Iap\IapStoreProduct;
use App\Models\Iap\IapSubscription;
use App\Models\Iap\IapTransaction;
use App\Services\Iap\Exceptions\IapException;
use Illuminate\Support\Facades\DB;

class WebhookProcessingService
{
    public function __construct(
        private readonly GooglePlayVerificationService $googleService,
        private readonly ApplePurchaseVerificationService $appleService,
        private readonly ConsumableBalanceService $balanceService,
    ) {
    }

    public function handleGoogleRtdn(array $requestPayload, ?string $token = null): IapStoreNotification
    {
        $configuredToken = (string) config('iap.google.rtdn_verification_token');
        if (!empty($configuredToken) && !hash_equals($configuredToken, (string) $token)) {
            throw new IapException('Unauthorized Google RTDN webhook request.', 401, 'unauthorized_webhook');
        }

        $message = $requestPayload['message'] ?? [];
        $messageId = (string) ($message['messageId'] ?? $requestPayload['messageId'] ?? hash('sha256', json_encode($requestPayload)));
        $rawData = isset($message['data']) ? json_decode((string) base64_decode((string) $message['data']), true) : $requestPayload;

        if (!is_array($rawData)) {
            throw new IapException('Invalid Google RTDN message payload.', 422, 'invalid_rtdn_payload');
        }

        $subNotif = $rawData['subscriptionNotification'] ?? null;
        $oneTimeNotif = $rawData['oneTimeProductNotification'] ?? null;
        $voidedNotif = $rawData['voidedPurchaseNotification'] ?? null;

        $notifType = 'UNKNOWN';
        $purchaseToken = null;

        if (is_array($subNotif)) {
            $notifType = 'SUBSCRIPTION_' . ($subNotif['notificationType'] ?? 'UNKNOWN');
            $purchaseToken = $subNotif['purchaseToken'] ?? null;
        } elseif (is_array($oneTimeNotif)) {
            $notifType = 'ONE_TIME_' . ($oneTimeNotif['notificationType'] ?? 'UNKNOWN');
            $purchaseToken = $oneTimeNotif['purchaseToken'] ?? null;
        } elseif (is_array($voidedNotif)) {
            $notifType = 'VOIDED_PURCHASE';
            $purchaseToken = $voidedNotif['purchaseToken'] ?? null;
        } elseif (isset($rawData['testNotification'])) {
            $notifType = 'TEST_NOTIFICATION';
        }

        $existing = IapStoreNotification::where('store', IapStoreProduct::STORE_GOOGLE_PLAY)
            ->where('notification_id', $messageId)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $notification = IapStoreNotification::create([
            'store' => IapStoreProduct::STORE_GOOGLE_PLAY,
            'notification_id' => $messageId,
            'notification_type' => $notifType,
            'purchase_token' => $purchaseToken,
            'status' => IapStoreNotification::STATUS_PENDING,
            'payload' => $rawData,
        ]);

        return $this->processNotification($notification);
    }

    public function handleAppleNotification(array $requestPayload): IapStoreNotification
    {
        $signedPayload = (string) ($requestPayload['signedPayload'] ?? '');
        if (empty($signedPayload)) {
            throw new IapException('Missing signedPayload in Apple notification.', 422, 'missing_signed_payload');
        }

        $decoded = $this->appleService->verifyNotificationPayload($signedPayload);
        $notificationId = (string) ($decoded['notificationUUID'] ?? hash('sha256', $signedPayload));
        $notifType = (string) ($decoded['notificationType'] ?? 'UNKNOWN');
        $txInfo = $decoded['decodedTransaction'] ?? [];

        $existing = IapStoreNotification::where('store', IapStoreProduct::STORE_APP_STORE)
            ->where('notification_id', $notificationId)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $sanitizedPayload = [
            'notificationUUID' => $notificationId,
            'notificationType' => $notifType,
            'subtype' => $decoded['subtype'] ?? null,
            'data' => [
                'bundleId' => $decoded['data']['bundleId'] ?? null,
                'environment' => $decoded['data']['environment'] ?? null,
            ],
            'decodedTransaction' => $txInfo,
            'decodedRenewal' => $decoded['decodedRenewal'] ?? null,
        ];

        $notification = IapStoreNotification::create([
            'store' => IapStoreProduct::STORE_APP_STORE,
            'notification_id' => $notificationId,
            'notification_type' => $notifType,
            'transaction_id' => isset($txInfo['transactionId']) ? (string) $txInfo['transactionId'] : null,
            'original_transaction_id' => isset($txInfo['originalTransactionId']) ? (string) $txInfo['originalTransactionId'] : null,
            'status' => IapStoreNotification::STATUS_PENDING,
            'payload' => $sanitizedPayload,
        ]);

        return $this->processNotification($notification);
    }

    public function processNotification(IapStoreNotification $notification): IapStoreNotification
    {
        if ($notification->status === IapStoreNotification::STATUS_PROCESSED) {
            return $notification;
        }

        $notification->update(['status' => IapStoreNotification::STATUS_PROCESSING, 'error' => null]);

        try {
            if ($notification->store === IapStoreProduct::STORE_GOOGLE_PLAY) {
                $this->processGoogleNotification($notification);
            } elseif ($notification->store === IapStoreProduct::STORE_APP_STORE) {
                $this->processAppleNotification($notification);
            }

            $notification->update([
                'status' => IapStoreNotification::STATUS_PROCESSED,
                'processed_at' => now(),
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            $notification->update([
                'status' => IapStoreNotification::STATUS_FAILED,
                'error' => $e->getMessage(),
            ]);
        }

        return $notification->fresh();
    }

    private function processGoogleNotification(IapStoreNotification $notification): void
    {
        $payload = $notification->payload;
        if ($notification->notification_type === 'TEST_NOTIFICATION') {
            return;
        }

        $purchaseToken = $notification->purchase_token;
        if (empty($purchaseToken)) {
            return;
        }

        $tokenHash = hash('sha256', $purchaseToken);
        $subscription = IapSubscription::with(['user', 'product', 'storeProduct'])
            ->where('store', IapStoreProduct::STORE_GOOGLE_PLAY)
            ->where('purchase_token_hash', $tokenHash)
            ->first();

        $transaction = IapTransaction::with(['user', 'product', 'storeProduct'])
            ->where('store', IapStoreProduct::STORE_GOOGLE_PLAY)
            ->where('purchase_token_hash', $tokenHash)
            ->orderByDesc('id')
            ->first();

        if ($notification->notification_type === 'VOIDED_PURCHASE') {
            $this->handleRevocationOrRefund($transaction, $subscription, true);
            return;
        }

        $packageName = (string) ($payload['packageName'] ?? config('iap.google.package_name'));
        if ($subscription !== null && $subscription->product !== null) {
            $storeProductId = $subscription->storeProduct?->product_id ?? $transaction?->product_id ?? '';
            $result = $this->googleService->verify($storeProductId, $purchaseToken, IapProduct::TYPE_SUBSCRIPTION, $packageName);

            DB::transaction(function () use ($subscription, $result) {
                $subscription->update([
                    'transaction_id' => $result->transactionId ?: $subscription->transaction_id,
                    'status' => $result->subscriptionStatus ?? $subscription->status,
                    'expires_at' => $result->expiresAt ?? $subscription->expires_at,
                    'canceled_at' => $result->canceledAt ?? $subscription->canceled_at,
                    'revoked_at' => $result->revokedAt ?? $subscription->revoked_at,
                    'grace_period_expires_at' => $result->gracePeriodExpiresAt,
                    'auto_renew_enabled' => $result->autoRenewEnabled ?? $subscription->auto_renew_enabled,
                    'last_verified_at' => now(),
                ]);
                EntitlementService::syncFromSubscription($subscription);
            });
            return;
        }

        if ($transaction !== null && $transaction->product !== null) {
            $result = $this->googleService->verify($transaction->product_id, $purchaseToken, $transaction->product->product_type, $packageName);
            if (!$result->valid || $result->status === 'canceled') {
                $this->handleRevocationOrRefund($transaction, null, true);
            }
        }
    }

    private function processAppleNotification(IapStoreNotification $notification): void
    {
        $payload = $notification->payload;
        $notifType = $notification->notification_type;
        $origTxId = $notification->original_transaction_id;
        $txId = $notification->transaction_id;

        if ($notifType === 'TEST') {
            return;
        }

        $subscription = $origTxId ? IapSubscription::with(['user', 'product', 'storeProduct'])
            ->where('store', IapStoreProduct::STORE_APP_STORE)
            ->where('original_transaction_id', $origTxId)
            ->first() : null;

        $transaction = $txId ? IapTransaction::with(['user', 'product'])
            ->where('store', IapStoreProduct::STORE_APP_STORE)
            ->where('transaction_id', $txId)
            ->first() : null;

        if ($transaction === null && $origTxId !== null) {
            $transaction = IapTransaction::with(['user', 'product'])
                ->where('store', IapStoreProduct::STORE_APP_STORE)
                ->where('original_transaction_id', $origTxId)
                ->orderByDesc('id')
                ->first();
        }

        if (in_array($notifType, ['REFUND', 'REVOKE'], true)) {
            $this->handleRevocationOrRefund($transaction, $subscription, $notifType === 'REFUND');
            return;
        }

        if ($subscription === null) {
            return;
        }

        $txInfo = $payload['decodedTransaction'] ?? [];
        $renewalInfo = $payload['decodedRenewal'] ?? [];
        $expiresAt = isset($txInfo['expiresDate']) ? \Carbon\Carbon::createFromTimestampMs((int) $txInfo['expiresDate']) : $subscription->expires_at;
        $autoRenew = isset($renewalInfo['autoRenewStatus']) ? ((int) $renewalInfo['autoRenewStatus'] === 1) : $subscription->auto_renew_enabled;

        $newStatus = match ($notifType) {
            'DID_RENEW', 'SUBSCRIBED', 'OFFER_REDEEMED' => IapSubscription::STATUS_ACTIVE,
            'DID_FAIL_TO_RENEW' => ($payload['subtype'] ?? '') === 'GRACE_PERIOD'
                ? IapSubscription::STATUS_IN_GRACE_PERIOD
                : IapSubscription::STATUS_BILLING_RETRY,
            'GRACE_PERIOD_EXPIRED', 'EXPIRED' => IapSubscription::STATUS_EXPIRED,
            'DID_CHANGE_RENEWAL_STATUS' => $autoRenew ? IapSubscription::STATUS_ACTIVE : IapSubscription::STATUS_CANCELED,
            default => $subscription->status,
        };

        DB::transaction(function () use ($subscription, $newStatus, $expiresAt, $autoRenew, $txId) {
            $subscription->update([
                'transaction_id' => $txId ?: $subscription->transaction_id,
                'status' => $newStatus,
                'expires_at' => $expiresAt,
                'auto_renew_enabled' => $autoRenew,
                'canceled_at' => $newStatus === IapSubscription::STATUS_CANCELED ? ($subscription->canceled_at ?? now()) : $subscription->canceled_at,
                'last_verified_at' => now(),
            ]);
            EntitlementService::syncFromSubscription($subscription);
        });
    }

    private function handleRevocationOrRefund(?IapTransaction $transaction, ?IapSubscription $subscription, bool $isRefund): void
    {
        DB::transaction(function () use ($transaction, $subscription, $isRefund) {
            if ($transaction !== null) {
                $transaction->update([
                    'status' => $isRefund ? IapTransaction::STATUS_REFUNDED : IapTransaction::STATUS_REVOKED,
                    'refunded_at' => $isRefund ? ($transaction->refunded_at ?? now()) : $transaction->refunded_at,
                    'revoked_at' => $transaction->revoked_at ?? now(),
                ]);

                if ($transaction->product !== null && $transaction->product->isConsumable()) {
                    $qty = (int) ($transaction->product->consumable_quantity ?? 0);
                    $balanceCode = $transaction->product->balance_code ?: ($transaction->product->entitlement_code ?: $transaction->product->code);
                    if ($qty > 0) {
                        $this->balanceService->refund($transaction->user, $balanceCode, $qty, $transaction);
                    }
                }

                EntitlementService::revoke($transaction->user, null, $transaction, $isRefund ? 'refund' : 'revocation');
            }

            if ($subscription !== null) {
                $subscription->update([
                    'status' => $isRefund ? IapSubscription::STATUS_REFUNDED : IapSubscription::STATUS_REVOKED,
                    'revoked_at' => $subscription->revoked_at ?? now(),
                    'auto_renew_enabled' => false,
                    'last_verified_at' => now(),
                ]);
                EntitlementService::syncFromSubscription($subscription, $transaction);
            }
        });
    }
}
