<?php

namespace App\Services\Iap;

use App\Models\Iap\IapProduct;
use App\Models\Iap\IapStoreProduct;
use App\Services\Iap\DTO\StoreVerificationResult;
use App\Services\Iap\Exceptions\IapException;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GooglePlayVerificationService
{
    public function verify(
        string $productId,
        string $purchaseToken,
        string $productType,
        ?string $packageName = null
    ): StoreVerificationResult {
        $packageName = $packageName ?: (string) config('iap.google.package_name');
        if (empty($packageName)) {
            throw new IapException('Google Play package name is not configured.', 500, 'google_config_missing');
        }

        if (empty($purchaseToken)) {
            throw new IapException('Google Play purchase token is required.', 422, 'missing_purchase_token');
        }

        $accessToken = $this->getAccessToken();

        if ($productType === IapProduct::TYPE_SUBSCRIPTION) {
            return $this->verifySubscription($packageName, $purchaseToken, $productId, $accessToken);
        }

        return $this->verifyProduct($packageName, $productId, $purchaseToken, $accessToken);
    }

    public function acknowledgeProduct(string $packageName, string $productId, string $purchaseToken): void
    {
        $accessToken = $this->getAccessToken();
        $baseUrl = rtrim((string) config('iap.google.api_base_url'), '/');
        $url = "{$baseUrl}/applications/{$packageName}/purchases/products/{$productId}/tokens/{$purchaseToken}:acknowledge";

        $response = Http::withToken($accessToken)
            ->timeout((int) config('iap.google.timeout', 15))
            ->retry((int) config('iap.google.retry_times', 2), 300, null, false)
            ->post($url, ['developerPayload' => 'acknowledged_by_server']);

        if ($response->failed() && $response->status() !== 409) {
            throw new IapException('Failed to acknowledge Google Play product purchase.', 502, 'google_acknowledge_failed');
        }
    }

    public function acknowledgeSubscription(string $packageName, string $subscriptionId, string $purchaseToken): void
    {
        $accessToken = $this->getAccessToken();
        $baseUrl = rtrim((string) config('iap.google.api_base_url'), '/');
        $url = "{$baseUrl}/applications/{$packageName}/purchases/subscriptions/{$subscriptionId}/tokens/{$purchaseToken}:acknowledge";

        $response = Http::withToken($accessToken)
            ->timeout((int) config('iap.google.timeout', 15))
            ->retry((int) config('iap.google.retry_times', 2), 300, null, false)
            ->post($url, ['developerPayload' => 'acknowledged_by_server']);

        if ($response->failed() && $response->status() !== 409) {
            throw new IapException('Failed to acknowledge Google Play subscription.', 502, 'google_acknowledge_failed');
        }
    }

    private function verifyProduct(
        string $packageName,
        string $productId,
        string $purchaseToken,
        string $accessToken
    ): StoreVerificationResult {
        $baseUrl = rtrim((string) config('iap.google.api_base_url'), '/');
        $url = "{$baseUrl}/applications/{$packageName}/purchases/products/{$productId}/tokens/{$purchaseToken}";

        $response = Http::withToken($accessToken)
            ->timeout((int) config('iap.google.timeout', 15))
            ->retry((int) config('iap.google.retry_times', 2), 300, null, false)
            ->get($url);

        if ($response->status() === 401 || $response->status() === 403) {
            Cache::forget('iap:google_play_access_token');
            throw new IapException('Google Play authentication failed.', 502, 'google_auth_failed');
        }

        if ($response->status() === 429) {
            throw new IapException('Google Play API rate limit exceeded.', 503, 'google_rate_limited');
        }

        if ($response->failed()) {
            return new StoreVerificationResult(
                valid: false,
                store: IapStoreProduct::STORE_GOOGLE_PLAY,
                appId: $packageName,
                productId: $productId,
                transactionId: '',
                purchaseToken: $purchaseToken,
                status: 'failed',
                verificationSource: 'google_play_api',
                sanitizedPayload: ['http_status' => $response->status()],
                error: 'Google Play API verification failed with status ' . $response->status()
            );
        }

        $data = $response->json() ?? [];
        $purchaseState = (int) ($data['purchaseState'] ?? -1);
        $orderId = (string) ($data['orderId'] ?? hash('sha256', $purchaseToken));
        $purchasedAt = isset($data['purchaseTimeMillis'])
            ? Carbon::createFromTimestampMs((int) $data['purchaseTimeMillis'])
            : now();

        if ($purchaseState === 1) {
            return new StoreVerificationResult(
                valid: false,
                store: IapStoreProduct::STORE_GOOGLE_PLAY,
                appId: $packageName,
                productId: $productId,
                transactionId: $orderId,
                originalTransactionId: $orderId,
                purchaseToken: $purchaseToken,
                status: 'canceled',
                purchasedAt: $purchasedAt,
                verificationSource: 'google_play_api',
                sanitizedPayload: $this->sanitizeProductPayload($data),
                error: 'Purchase was canceled.'
            );
        }

        if ($purchaseState === 2) {
            return new StoreVerificationResult(
                valid: false,
                store: IapStoreProduct::STORE_GOOGLE_PLAY,
                appId: $packageName,
                productId: $productId,
                transactionId: $orderId,
                originalTransactionId: $orderId,
                purchaseToken: $purchaseToken,
                status: 'pending',
                purchasedAt: $purchasedAt,
                verificationSource: 'google_play_api',
                sanitizedPayload: $this->sanitizeProductPayload($data),
                error: 'Purchase is pending.'
            );
        }

        if ($purchaseState !== 0) {
            return new StoreVerificationResult(
                valid: false,
                store: IapStoreProduct::STORE_GOOGLE_PLAY,
                appId: $packageName,
                productId: $productId,
                transactionId: $orderId,
                purchaseToken: $purchaseToken,
                status: 'failed',
                verificationSource: 'google_play_api',
                sanitizedPayload: $this->sanitizeProductPayload($data),
                error: 'Unexpected Google Play purchaseState: ' . $purchaseState
            );
        }

        return new StoreVerificationResult(
            valid: true,
            store: IapStoreProduct::STORE_GOOGLE_PLAY,
            appId: $packageName,
            productId: $productId,
            transactionId: $orderId,
            originalTransactionId: $orderId,
            purchaseToken: $purchaseToken,
            status: 'verified',
            purchasedAt: $purchasedAt,
            verificationSource: 'google_play_api',
            sanitizedPayload: $this->sanitizeProductPayload($data),
        );
    }

    private function verifySubscription(
        string $packageName,
        string $purchaseToken,
        string $expectedProductId,
        string $accessToken
    ): StoreVerificationResult {
        $baseUrl = rtrim((string) config('iap.google.api_base_url'), '/');
        $url = "{$baseUrl}/applications/{$packageName}/purchases/subscriptionsv2/tokens/{$purchaseToken}";

        $response = Http::withToken($accessToken)
            ->timeout((int) config('iap.google.timeout', 15))
            ->retry((int) config('iap.google.retry_times', 2), 300, null, false)
            ->get($url);

        if ($response->status() === 401 || $response->status() === 403) {
            Cache::forget('iap:google_play_access_token');
            throw new IapException('Google Play authentication failed.', 502, 'google_auth_failed');
        }

        if ($response->status() === 429) {
            throw new IapException('Google Play API rate limit exceeded.', 503, 'google_rate_limited');
        }

        if ($response->failed()) {
            return new StoreVerificationResult(
                valid: false,
                store: IapStoreProduct::STORE_GOOGLE_PLAY,
                appId: $packageName,
                productId: $expectedProductId,
                transactionId: '',
                purchaseToken: $purchaseToken,
                status: 'failed',
                verificationSource: 'google_play_subscriptions_v2',
                sanitizedPayload: ['http_status' => $response->status()],
                error: 'Google Play Subscription API failed with status ' . $response->status()
            );
        }

        $data = $response->json() ?? [];
        $lineItem = $data['lineItems'][0] ?? [];
        $productId = (string) ($lineItem['productId'] ?? $expectedProductId);
        $latestOrderId = (string) ($data['latestOrderId'] ?? hash('sha256', $purchaseToken));
        $linkedToken = $data['linkedPurchaseToken'] ?? null;
        $originalTxId = $linkedToken ? hash('sha256', (string) $linkedToken) : hash('sha256', $purchaseToken);

        $startTime = isset($data['startTime']) ? Carbon::parse($data['startTime']) : now();
        $expiryTime = isset($lineItem['expiryTime']) ? Carbon::parse($lineItem['expiryTime']) : null;
        $autoRenew = isset($lineItem['autoRenewingPlan']['autoRenewEnabled'])
            ? (bool) $lineItem['autoRenewingPlan']['autoRenewEnabled']
            : null;

        $googleState = (string) ($data['subscriptionState'] ?? 'SUBSCRIPTION_STATE_UNSPECIFIED');
        $mappedState = $this->mapSubscriptionState($googleState);

        $isRevoked = $mappedState === 'revoked';
        $isExpired = $mappedState === 'expired';
        $canceledAt = isset($data['canceledStateContext']) ? now() : null;

        return new StoreVerificationResult(
            valid: !$isRevoked && $mappedState !== 'pending',
            store: IapStoreProduct::STORE_GOOGLE_PLAY,
            appId: $packageName,
            productId: $productId,
            transactionId: $latestOrderId,
            originalTransactionId: $originalTxId,
            purchaseToken: $purchaseToken,
            status: $isRevoked ? 'revoked' : ($isExpired ? 'expired' : 'verified'),
            subscriptionStatus: $mappedState,
            purchasedAt: $startTime,
            expiresAt: $expiryTime,
            canceledAt: $canceledAt,
            revokedAt: $isRevoked ? now() : null,
            gracePeriodExpiresAt: $mappedState === 'in_grace_period' ? $expiryTime : null,
            autoRenewEnabled: $autoRenew,
            verificationSource: 'google_play_subscriptions_v2',
            sanitizedPayload: $this->sanitizeSubscriptionPayload($data),
        );
    }

    private function mapSubscriptionState(string $googleState): string
    {
        return match ($googleState) {
            'SUBSCRIPTION_STATE_ACTIVE' => 'active',
            'SUBSCRIPTION_STATE_IN_GRACE_PERIOD' => 'in_grace_period',
            'SUBSCRIPTION_STATE_ON_HOLD' => 'billing_retry',
            'SUBSCRIPTION_STATE_CANCELED' => 'canceled',
            'SUBSCRIPTION_STATE_EXPIRED' => 'expired',
            'SUBSCRIPTION_STATE_PAUSED' => 'canceled',
            'SUBSCRIPTION_STATE_PENDING', 'SUBSCRIPTION_STATE_PENDING_PURCHASE_CANCELED' => 'pending',
            default => 'expired',
        };
    }

    public function getAccessToken(): string
    {
        return Cache::remember('iap:google_play_access_token', now()->addMinutes(50), function () {
            $credentials = $this->loadServiceAccountCredentials();
            $now = time();

            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claimSet = $this->base64UrlEncode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/androidpublisher',
                'aud' => config('iap.google.oauth_token_url', 'https://oauth2.googleapis.com/token'),
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signatureInput = "{$header}.{$claimSet}";
            $signature = '';
            $privateKey = openssl_pkey_get_private($credentials['private_key']);
            if ($privateKey === false || !openssl_sign($signatureInput, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
                throw new IapException('Failed to sign Google Play OAuth JWT.', 500, 'google_jwt_sign_failed');
            }

            $jwt = "{$signatureInput}." . $this->base64UrlEncode($signature);

            $response = Http::asForm()
                ->timeout((int) config('iap.google.timeout', 15))
                ->post((string) config('iap.google.oauth_token_url', 'https://oauth2.googleapis.com/token'), [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if ($response->failed() || empty($response->json('access_token'))) {
                throw new IapException('Failed to obtain Google Play OAuth access token.', 502, 'google_oauth_failed');
            }

            return (string) $response->json('access_token');
        });
    }

    private function loadServiceAccountCredentials(): array
    {
        $json = config('iap.google.service_account_json');
        $path = config('iap.google.service_account_path');

        if (empty($json) && !empty($path) && is_file($path)) {
            $json = file_get_contents($path);
        }

        if (empty($json)) {
            throw new IapException('Google Play service account credentials are not configured.', 500, 'google_credentials_missing');
        }

        $decoded = is_array($json) ? $json : json_decode((string) $json, true);
        if (!is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
            throw new IapException('Google Play service account credentials are invalid.', 500, 'google_credentials_invalid');
        }

        return $decoded;
    }

    private function sanitizeProductPayload(array $data): array
    {
        return [
            'orderId' => $data['orderId'] ?? null,
            'purchaseState' => $data['purchaseState'] ?? null,
            'consumptionState' => $data['consumptionState'] ?? null,
            'acknowledgementState' => $data['acknowledgementState'] ?? null,
            'purchaseTimeMillis' => $data['purchaseTimeMillis'] ?? null,
            'purchaseType' => $data['purchaseType'] ?? null,
            'regionCode' => $data['regionCode'] ?? null,
        ];
    }

    private function sanitizeSubscriptionPayload(array $data): array
    {
        return [
            'kind' => $data['kind'] ?? null,
            'latestOrderId' => $data['latestOrderId'] ?? null,
            'subscriptionState' => $data['subscriptionState'] ?? null,
            'startTime' => $data['startTime'] ?? null,
            'acknowledgementState' => $data['acknowledgementState'] ?? null,
            'regionCode' => $data['regionCode'] ?? null,
            'lineItems' => $data['lineItems'] ?? [],
        ];
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
