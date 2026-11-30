<?php

namespace App\Services\Iap;

use App\Models\Iap\IapStoreProduct;
use App\Services\Iap\DTO\StoreVerificationResult;
use App\Services\Iap\Exceptions\IapException;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class ApplePurchaseVerificationService
{
    public function verify(
        ?string $transactionId,
        ?string $signedTransaction = null,
        ?string $expectedProductId = null,
        ?string $expectedBundleId = null
    ): StoreVerificationResult {
        $bundleId = $expectedBundleId ?: (string) config('iap.apple.bundle_id');

        if (!empty($signedTransaction)) {
            $claims = $this->decodeAndVerifyJws($signedTransaction);
            return $this->mapTransactionClaims($claims, $bundleId, $expectedProductId, 'apple_jws');
        }

        if (empty($transactionId)) {
            throw new IapException('Apple transaction_id or signed_transaction is required.', 422, 'missing_apple_transaction');
        }

        $apiData = $this->fetchTransactionInfo($transactionId);
        $signedInfo = $apiData['signedTransactionInfo'] ?? null;
        if (empty($signedInfo)) {
            throw new IapException('Apple App Store Server API returned empty transaction info.', 502, 'apple_empty_response');
        }

        $claims = $this->decodeAndVerifyJws($signedInfo);
        return $this->mapTransactionClaims($claims, $bundleId, $expectedProductId, 'apple_server_api');
    }

    public function fetchTransactionInfo(string $transactionId): array
    {
        return $this->requestAppleServerApi("/inApps/v1/transactions/{$transactionId}");
    }

    public function fetchSubscriptionStatuses(string $originalTransactionId): array
    {
        return $this->requestAppleServerApi("/inApps/v1/subscriptions/{$originalTransactionId}");
    }

    public function verifyNotificationPayload(string $signedPayload): array
    {
        $payload = $this->decodeAndVerifyJws($signedPayload);
        $bundleId = (string) ($payload['data']['bundleId'] ?? '');
        $expectedBundleId = (string) config('iap.apple.bundle_id');

        if (!empty($expectedBundleId) && !empty($bundleId) && $bundleId !== $expectedBundleId) {
            throw new IapException('Apple notification bundleId mismatch.', 422, 'apple_bundle_mismatch');
        }

        if (!empty($payload['data']['signedTransactionInfo'])) {
            $payload['decodedTransaction'] = $this->decodeAndVerifyJws((string) $payload['data']['signedTransactionInfo']);
        }

        if (!empty($payload['data']['signedRenewalInfo'])) {
            $payload['decodedRenewal'] = $this->decodeAndVerifyJws((string) $payload['data']['signedRenewalInfo']);
        }

        return $payload;
    }

    public function decodeAndVerifyJws(string $jws): array
    {
        $parts = explode('.', trim($jws));
        if (count($parts) !== 3) {
            throw new IapException('Invalid Apple JWS format.', 422, 'invalid_apple_jws');
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;
        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        $signature = $this->base64UrlDecode($signatureB64);

        if (!is_array($header) || !is_array($payload) || empty($header['alg'])) {
            throw new IapException('Malformed Apple JWS header or payload.', 422, 'malformed_apple_jws');
        }

        if (empty($header['x5c']) || !is_array($header['x5c'])) {
            throw new IapException('Apple JWS missing x5c certificate chain.', 422, 'missing_apple_x5c');
        }

        $leafCertPem = $this->derToPem((string) $header['x5c'][0]);
        $publicKey = openssl_pkey_get_public($leafCertPem);
        if ($publicKey === false) {
            throw new IapException('Invalid Apple JWS leaf certificate.', 422, 'invalid_apple_cert');
        }

        if (config('iap.apple.enforce_x5c_verification', true) && count($header['x5c']) > 1) {
            $this->verifyCertificateChain($header['x5c']);
        }

        $signedData = "{$headerB64}.{$payloadB64}";
        $derSignature = $header['alg'] === 'ES256'
            ? $this->joseToDerSignature($signature)
            : $signature;

        $alg = $header['alg'] === 'ES256' ? OPENSSL_ALGO_SHA256 : OPENSSL_ALGO_SHA256;
        $verified = openssl_verify($signedData, $derSignature, $publicKey, $alg);

        if ($verified !== 1) {
            throw new IapException('Apple JWS signature verification failed.', 422, 'apple_jws_signature_invalid');
        }

        return $payload;
    }

    private function mapTransactionClaims(
        array $claims,
        string $expectedBundleId,
        ?string $expectedProductId,
        string $source
    ): StoreVerificationResult {
        $bundleId = (string) ($claims['bundleId'] ?? '');
        if (!empty($expectedBundleId) && $bundleId !== $expectedBundleId) {
            return new StoreVerificationResult(
                valid: false,
                store: IapStoreProduct::STORE_APP_STORE,
                appId: $bundleId,
                productId: (string) ($claims['productId'] ?? ''),
                transactionId: (string) ($claims['transactionId'] ?? ''),
                originalTransactionId: isset($claims['originalTransactionId']) ? (string) $claims['originalTransactionId'] : null,
                status: 'failed',
                verificationSource: $source,
                error: 'Bundle ID mismatch.'
            );
        }

        $productId = (string) ($claims['productId'] ?? '');
        if ($expectedProductId !== null && $productId !== $expectedProductId) {
            return new StoreVerificationResult(
                valid: false,
                store: IapStoreProduct::STORE_APP_STORE,
                appId: $bundleId,
                productId: $productId,
                transactionId: (string) ($claims['transactionId'] ?? ''),
                originalTransactionId: isset($claims['originalTransactionId']) ? (string) $claims['originalTransactionId'] : null,
                status: 'failed',
                verificationSource: $source,
                error: 'Product ID mismatch.'
            );
        }

        $transactionId = (string) ($claims['transactionId'] ?? '');
        $originalTransactionId = isset($claims['originalTransactionId']) ? (string) $claims['originalTransactionId'] : $transactionId;
        $purchasedAt = isset($claims['purchaseDate']) ? Carbon::createFromTimestampMs((int) $claims['purchaseDate']) : now();
        $expiresAt = isset($claims['expiresDate']) ? Carbon::createFromTimestampMs((int) $claims['expiresDate']) : null;
        $revokedAt = isset($claims['revocationDate']) ? Carbon::createFromTimestampMs((int) $claims['revocationDate']) : null;
        $isRevoked = $revokedAt !== null;
        $isExpired = $expiresAt !== null && $expiresAt->isPast();

        $subscriptionStatus = null;
        if (($claims['type'] ?? '') === 'Auto-Renewable Subscription' || $expiresAt !== null) {
            $subscriptionStatus = $isRevoked ? 'revoked' : ($isExpired ? 'expired' : 'active');
        }

        return new StoreVerificationResult(
            valid: !$isRevoked,
            store: IapStoreProduct::STORE_APP_STORE,
            appId: $bundleId,
            productId: $productId,
            transactionId: $transactionId,
            originalTransactionId: $originalTransactionId,
            status: $isRevoked ? 'revoked' : ($isExpired ? 'expired' : 'verified'),
            subscriptionStatus: $subscriptionStatus,
            purchasedAt: $purchasedAt,
            expiresAt: $expiresAt,
            revokedAt: $revokedAt,
            refundedAt: $isRevoked ? $revokedAt : null,
            currency: isset($claims['currency']) ? (string) $claims['currency'] : null,
            amount: isset($claims['price']) ? ((float) $claims['price'] / 1000) : null,
            verificationSource: $source,
            sanitizedPayload: [
                'transactionId' => $transactionId,
                'originalTransactionId' => $originalTransactionId,
                'productId' => $productId,
                'bundleId' => $bundleId,
                'environment' => $claims['environment'] ?? null,
                'type' => $claims['type'] ?? null,
                'purchaseDate' => $claims['purchaseDate'] ?? null,
                'expiresDate' => $claims['expiresDate'] ?? null,
                'revocationDate' => $claims['revocationDate'] ?? null,
                'revocationReason' => $claims['revocationReason'] ?? null,
            ],
            error: $isRevoked ? 'Apple transaction was revoked or refunded.' : null,
        );
    }

    private function requestAppleServerApi(string $path): array
    {
        $jwt = $this->generateAppStoreServerJwt();
        $env = strtolower((string) config('iap.apple.environment', 'Production'));
        $primaryBase = $env === 'sandbox'
            ? rtrim((string) config('iap.apple.sandbox_api_url'), '/')
            : rtrim((string) config('iap.apple.production_api_url'), '/');

        $response = Http::withToken($jwt)
            ->timeout((int) config('iap.apple.timeout', 15))
            ->retry((int) config('iap.apple.retry_times', 2), 300, null, false)
            ->get("{$primaryBase}{$path}");

        if ($response->status() === 404 && $env !== 'sandbox') {
            $sandboxBase = rtrim((string) config('iap.apple.sandbox_api_url'), '/');
            $sandboxResponse = Http::withToken($jwt)
                ->timeout((int) config('iap.apple.timeout', 15))
                ->get("{$sandboxBase}{$path}");
            if ($sandboxResponse->successful()) {
                return $sandboxResponse->json() ?? [];
            }
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new IapException('Apple App Store Server API authentication failed.', 502, 'apple_auth_failed');
        }

        if ($response->failed()) {
            throw new IapException('Apple App Store Server API error: ' . $response->status(), 502, 'apple_api_failed');
        }

        return $response->json() ?? [];
    }

    public function generateAppStoreServerJwt(): string
    {
        $issuerId = (string) config('iap.apple.issuer_id');
        $keyId = (string) config('iap.apple.key_id');
        $bundleId = (string) config('iap.apple.bundle_id');
        $privateKeyPem = $this->loadApplePrivateKey();

        if (empty($issuerId) || empty($keyId) || empty($bundleId) || empty($privateKeyPem)) {
            throw new IapException('Apple App Store Server API credentials are not configured.', 500, 'apple_credentials_missing');
        }

        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'ES256', 'kid' => $keyId, 'typ' => 'JWT']));
        $payload = $this->base64UrlEncode(json_encode([
            'iss' => $issuerId,
            'iat' => $now,
            'exp' => $now + 1200,
            'aud' => 'appstoreconnect-v1',
            'bid' => $bundleId,
        ]));

        $input = "{$header}.{$payload}";
        $derSignature = '';
        $key = openssl_pkey_get_private($privateKeyPem);
        if ($key === false || !openssl_sign($input, $derSignature, $key, OPENSSL_ALGO_SHA256)) {
            throw new IapException('Failed to sign Apple App Store Server JWT.', 500, 'apple_jwt_sign_failed');
        }

        $joseSignature = $this->derToJoseSignature($derSignature);
        return "{$input}." . $this->base64UrlEncode($joseSignature);
    }

    private function loadApplePrivateKey(): string
    {
        $key = (string) config('iap.apple.private_key', '');
        $path = (string) config('iap.apple.private_key_path', '');

        if (empty($key) && !empty($path) && is_file($path)) {
            $key = (string) file_get_contents($path);
        }

        return str_replace('\n', "\n", $key);
    }

    private function verifyCertificateChain(array $x5c): void
    {
        $certs = array_map(fn ($cert) => $this->derToPem((string) $cert), $x5c);
        for ($i = 0; $i < count($certs) - 1; $i++) {
            $child = openssl_x509_read($certs[$i]);
            $issuer = openssl_x509_read($certs[$i + 1]);
            if ($child === false || $issuer === false) {
                throw new IapException('Invalid certificate in Apple x5c chain.', 422, 'invalid_apple_x5c_chain');
            }
            $issuerKey = openssl_pkey_get_public($issuer);
            if ($issuerKey === false || openssl_x509_verify($child, $issuerKey) !== 1) {
                throw new IapException('Apple x5c certificate chain verification failed.', 422, 'apple_x5c_chain_untrusted');
            }
        }
    }

    private function derToPem(string $derBase64): string
    {
        return "-----BEGIN CERTIFICATE-----\n"
            . chunk_split($derBase64, 64, "\n")
            . "-----END CERTIFICATE-----\n";
    }

    private function joseToDerSignature(string $jose): string
    {
        if (strlen($jose) !== 64) {
            return $jose;
        }
        $r = ltrim(substr($jose, 0, 32), "\x00");
        $s = ltrim(substr($jose, 32, 32), "\x00");
        if (ord($r[0] ?? "\x00") > 0x7f) {
            $r = "\x00" . $r;
        }
        if (ord($s[0] ?? "\x00") > 0x7f) {
            $s = "\x00" . $s;
        }
        $seq = "\x02" . chr(strlen($r)) . $r . "\x02" . chr(strlen($s)) . $s;
        return "\x30" . chr(strlen($seq)) . $seq;
    }

    private function derToJoseSignature(string $der): string
    {
        $pos = 2;
        $rLen = ord($der[$pos + 1]);
        $r = substr($der, $pos + 2, $rLen);
        $pos += 2 + $rLen;
        $sLen = ord($der[$pos + 1]);
        $s = substr($der, $pos + 2, $sLen);

        $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);

        return $r . $s;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
