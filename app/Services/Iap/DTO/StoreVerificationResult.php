<?php

namespace App\Services\Iap\DTO;

use Carbon\Carbon;

class StoreVerificationResult
{
    public function __construct(
        public readonly bool $valid,
        public readonly string $store,
        public readonly string $appId,
        public readonly string $productId,
        public readonly string $transactionId,
        public readonly ?string $originalTransactionId = null,
        public readonly ?string $purchaseToken = null,
        public readonly string $status = 'verified',
        public readonly ?string $subscriptionStatus = null,
        public readonly ?Carbon $purchasedAt = null,
        public readonly ?Carbon $expiresAt = null,
        public readonly ?Carbon $canceledAt = null,
        public readonly ?Carbon $revokedAt = null,
        public readonly ?Carbon $refundedAt = null,
        public readonly ?Carbon $gracePeriodExpiresAt = null,
        public readonly ?bool $autoRenewEnabled = null,
        public readonly ?string $currency = null,
        public readonly ?float $amount = null,
        public readonly string $verificationSource = 'store_api',
        public readonly array $sanitizedPayload = [],
        public readonly ?string $error = null,
    ) {
    }

    public function toSummaryArray(): array
    {
        return [
            'valid' => $this->valid,
            'store' => $this->store,
            'app_id' => $this->appId,
            'product_id' => $this->productId,
            'transaction_id' => $this->transactionId,
            'original_transaction_id' => $this->originalTransactionId,
            'status' => $this->status,
            'subscription_status' => $this->subscriptionStatus,
            'purchased_at' => $this->purchasedAt?->toIso8601String(),
            'expires_at' => $this->expiresAt?->toIso8601String(),
            'revoked_at' => $this->revokedAt?->toIso8601String(),
            'refunded_at' => $this->refundedAt?->toIso8601String(),
            'auto_renew_enabled' => $this->autoRenewEnabled,
            'verification_source' => $this->verificationSource,
            'error' => $this->error,
        ];
    }
}
