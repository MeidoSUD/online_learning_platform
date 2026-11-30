<?php

namespace Tests\Feature;

use App\Models\Iap\IapConsumableBalance;
use App\Models\Iap\IapConsumableLedger;
use App\Models\Iap\IapEntitlement;
use App\Models\Iap\IapOrder;
use App\Models\Iap\IapProduct;
use App\Models\Iap\IapStoreNotification;
use App\Models\Iap\IapStoreProduct;
use App\Models\Iap\IapSubscription;
use App\Models\Iap\IapTransaction;
use App\Models\User;
use App\Services\Iap\ConsumableBalanceService;
use App\Services\Iap\EntitlementService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IapSystemTest extends TestCase
{
    private string $rsaPrivateKeyPem = '';
    private string $ecPrivateKeyPem = '';
    private string $ecCertDerB64 = '';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->default('Test');
            $table->string('last_name')->default('User');
            $table->string('email')->unique();
            $table->string('password')->default('secret');
            $table->unsignedInteger('role_id')->default(4);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        $this->withoutMiddleware(\App\Http\Middleware\ApiAnalyticsMiddleware::class);

        $migration = require base_path('database/migrations/2026_11_30_000001_create_iap_tables.php');
        $migration->up();

        $this->generateTestKeys();

        Cache::flush();
        Config::set('iap.google.package_name', 'com.ewan_mobile_app');
        Config::set('iap.google.rtdn_verification_token', 'test-rtdn-secret');
        Config::set('iap.google.service_account_json', json_encode([
            'client_email' => 'iap-test@ewan.iam.gserviceaccount.com',
            'private_key' => $this->rsaPrivateKeyPem,
        ]));
        Config::set('iap.apple.bundle_id', 'com.ewangeniuses.ewanapp');
        Config::set('iap.apple.enforce_x5c_verification', false);
    }

    private function generateTestKeys(): void
    {
        $rsa = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($rsa, $this->rsaPrivateKeyPem);

        $ec = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        openssl_pkey_export($ec, $this->ecPrivateKeyPem);

        $csr = openssl_csr_new(['CN' => 'Apple Test Leaf'], $ec, ['digest_alg' => 'sha256']);
        $x509 = openssl_csr_sign($csr, null, $ec, 365, ['digest_alg' => 'sha256']);
        openssl_x509_export($x509, $certPem);
        $certBody = str_replace(["-----BEGIN CERTIFICATE-----", "-----END CERTIFICATE-----", "\r", "\n"], '', $certPem);
        $this->ecCertDerB64 = $certBody;
    }

    private function createUser(string $email = 'user@example.com', int $roleId = 4): User
    {
        return User::create([
            'first_name' => 'User',
            'last_name' => 'Test',
            'email' => $email,
            'password' => bcrypt('password'),
            'role_id' => $roleId,
        ]);
    }

    private function seedCatalog(): array
    {
        $coins = IapProduct::create([
            'code' => 'coins_100',
            'name' => '100 Coins',
            'name_ar' => '100 عملة',
            'product_type' => IapProduct::TYPE_CONSUMABLE,
            'balance_code' => 'coins',
            'consumable_quantity' => 100,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        IapStoreProduct::create([
            'iap_product_id' => $coins->id,
            'store' => IapStoreProduct::STORE_GOOGLE_PLAY,
            'app_id' => 'com.ewan_mobile_app',
            'product_id' => 'ewan_coins_100',
            'is_active' => true,
        ]);

        IapStoreProduct::create([
            'iap_product_id' => $coins->id,
            'store' => IapStoreProduct::STORE_APP_STORE,
            'app_id' => 'com.ewangeniuses.ewanapp',
            'product_id' => 'ewan_coins_100_ios',
            'is_active' => true,
        ]);

        $lifetime = IapProduct::create([
            'code' => 'pro_lifetime',
            'name' => 'Pro Lifetime',
            'product_type' => IapProduct::TYPE_NON_CONSUMABLE,
            'entitlement_code' => 'pro_access',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        IapStoreProduct::create([
            'iap_product_id' => $lifetime->id,
            'store' => IapStoreProduct::STORE_APP_STORE,
            'app_id' => 'com.ewangeniuses.ewanapp',
            'product_id' => 'ewan_pro_lifetime',
            'is_active' => true,
        ]);

        $sub = IapProduct::create([
            'code' => 'premium_monthly',
            'name' => 'Premium Monthly',
            'product_type' => IapProduct::TYPE_SUBSCRIPTION,
            'entitlement_code' => 'premium',
            'duration_days' => 30,
            'is_active' => true,
            'sort_order' => 3,
        ]);

        IapStoreProduct::create([
            'iap_product_id' => $sub->id,
            'store' => IapStoreProduct::STORE_GOOGLE_PLAY,
            'app_id' => 'com.ewan_mobile_app',
            'product_id' => 'ewan_premium_sub',
            'base_plan_id' => 'monthly',
            'is_active' => true,
        ]);

        $inactive = IapProduct::create([
            'code' => 'retired_pack',
            'name' => 'Retired',
            'product_type' => IapProduct::TYPE_CONSUMABLE,
            'is_active' => false,
        ]);

        return compact('coins', 'lifetime', 'sub', 'inactive');
    }

    private function makeAppleJws(array $payload): string
    {
        $header = $this->b64Url(json_encode(['alg' => 'ES256', 'x5c' => [$this->ecCertDerB64]]));
        $body = $this->b64Url(json_encode($payload));
        $input = "{$header}.{$body}";
        openssl_sign($input, $derSig, openssl_pkey_get_private($this->ecPrivateKeyPem), OPENSSL_ALGO_SHA256);

        $pos = 2;
        $rLen = ord($derSig[$pos + 1]);
        $r = substr($derSig, $pos + 2, $rLen);
        $pos += 2 + $rLen;
        $sLen = ord($derSig[$pos + 1]);
        $s = substr($derSig, $pos + 2, $sLen);
        $jose = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT) . str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);

        return "{$input}." . $this->b64Url($jose);
    }

    private function b64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function test_catalog_and_order_creation_validations(): void
    {
        $this->seedCatalog();
        $user = $this->createUser();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/iap/products')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->postJson('/api/v1/iap/orders', [
            'product_code' => 'coins_100',
            'store' => 'google_play',
        ])->assertCreated()
            ->assertJsonPath('data.store_product_id', 'ewan_coins_100');

        $this->postJson('/api/v1/iap/orders', [
            'product_code' => 'retired_pack',
            'store' => 'google_play',
        ])->assertStatus(404);

        $this->postJson('/api/v1/iap/orders', [
            'product_code' => 'coins_100',
            'store' => 'amazon_store',
        ])->assertStatus(422);
    }

    public function test_google_play_consumable_verification_idempotency_and_cross_user_protection(): void
    {
        $this->seedCatalog();
        $userA = $this->createUser('a@example.com');
        $userB = $this->createUser('b@example.com');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-oauth-token'], 200),
            'https://androidpublisher.googleapis.com/*' => Http::response([
                'orderId' => 'GPA.1111-2222-3333',
                'purchaseState' => 0,
                'purchaseTimeMillis' => (string) (now()->timestamp * 1000),
            ], 200),
        ]);

        Sanctum::actingAs($userA);
        $orderRes = $this->postJson('/api/v1/iap/orders', [
            'product_code' => 'coins_100',
            'store' => 'google_play',
        ])->assertCreated();

        $orderUuid = $orderRes->json('data.order_uuid');

        $verifyRes = $this->postJson('/api/v1/iap/verify', [
            'order_uuid' => $orderUuid,
            'store' => 'google_play',
            'product_id' => 'ewan_coins_100',
            'purchase_token' => 'gp-token-123',
        ])->assertOk()
            ->assertJsonPath('data.idempotent_replay', false);

        $this->assertTrue($userA->userHasCredits('coins', 100));
        $this->assertSame(100, app(ConsumableBalanceService::class)->getBalance($userA, 'coins'));

        $this->postJson('/api/v1/iap/verify', [
            'order_uuid' => $orderUuid,
            'store' => 'google_play',
            'product_id' => 'ewan_coins_100',
            'purchase_token' => 'gp-token-123',
        ])->assertOk()
            ->assertJsonPath('data.idempotent_replay', true);

        $this->assertSame(100, app(ConsumableBalanceService::class)->getBalance($userA, 'coins'));
        $this->assertSame(1, IapConsumableLedger::where('user_id', $userA->id)->count());

        Sanctum::actingAs($userB);
        $this->postJson('/api/v1/iap/verify', [
            'store' => 'google_play',
            'product_id' => 'ewan_coins_100',
            'purchase_token' => 'gp-token-123',
        ])->assertStatus(409);

        $this->postJson('/api/v1/iap/verify', [
            'order_uuid' => $orderUuid,
            'store' => 'google_play',
            'product_id' => 'ewan_coins_100',
            'purchase_token' => 'another-token',
        ])->assertStatus(403);
    }

    public function test_consumable_atomic_debit_and_negative_balance_prevention(): void
    {
        $user = $this->createUser();
        $service = app(ConsumableBalanceService::class);
        $service->credit($user, 'coins', 50);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/iap/balances/consume', [
            'balance_code' => 'coins',
            'quantity' => 20,
            'operation_type' => 'booking',
            'reference_id' => 'booking-1',
            'idempotency_key' => 'debit-key-1',
        ])->assertOk()->assertJsonPath('data.balance', 30);

        $this->postJson('/api/v1/iap/balances/consume', [
            'balance_code' => 'coins',
            'quantity' => 20,
            'operation_type' => 'booking',
            'reference_id' => 'booking-1',
            'idempotency_key' => 'debit-key-1',
        ])->assertOk()->assertJsonPath('data.balance', 30);

        $this->postJson('/api/v1/iap/balances/consume', [
            'balance_code' => 'coins',
            'quantity' => 40,
            'operation_type' => 'booking',
            'reference_id' => 'booking-2',
            'idempotency_key' => 'debit-key-2',
        ])->assertStatus(422);

        $this->assertSame(30, $service->getBalance($user, 'coins'));
    }

    public function test_apple_non_consumable_jws_verification_and_restore(): void
    {
        $this->seedCatalog();
        $user = $this->createUser();
        Sanctum::actingAs($user);

        $jws = $this->makeAppleJws([
            'transactionId' => '2000000123',
            'originalTransactionId' => '2000000123',
            'bundleId' => 'com.ewangeniuses.ewanapp',
            'productId' => 'ewan_pro_lifetime',
            'purchaseDate' => now()->timestamp * 1000,
            'environment' => 'Sandbox',
            'type' => 'Non-Consumable',
        ]);

        $this->postJson('/api/v1/iap/verify', [
            'store' => 'app_store',
            'product_id' => 'ewan_pro_lifetime',
            'signed_transaction' => $jws,
        ])->assertOk();

        $this->assertTrue($user->userHasEntitlement('pro_access'));
        $this->assertTrue($user->userHasProductAccess('pro_lifetime'));

        $this->postJson('/api/v1/iap/restore', [
            'store' => 'app_store',
            'purchases' => [
                [
                    'product_id' => 'ewan_pro_lifetime',
                    'signed_transaction' => $jws,
                ],
            ],
        ])->assertOk()
            ->assertJsonCount(1, 'data.restored_products')
            ->assertJsonCount(1, 'data.active_entitlements');
    }

    public function test_subscription_lifecycle_and_apple_webhook_notifications(): void
    {
        $catalog = $this->seedCatalog();
        $subProduct = $catalog['sub'];
        $storeProduct = IapStoreProduct::where('iap_product_id', $subProduct->id)->first();
        $user = $this->createUser();

        $appleSubMapping = IapStoreProduct::create([
            'iap_product_id' => $subProduct->id,
            'store' => IapStoreProduct::STORE_APP_STORE,
            'app_id' => 'com.ewangeniuses.ewanapp',
            'product_id' => 'ewan_premium_ios',
            'is_active' => true,
        ]);

        $initialJws = $this->makeAppleJws([
            'transactionId' => '30000001',
            'originalTransactionId' => '30000001',
            'bundleId' => 'com.ewangeniuses.ewanapp',
            'productId' => 'ewan_premium_ios',
            'purchaseDate' => now()->timestamp * 1000,
            'expiresDate' => now()->addDays(30)->timestamp * 1000,
            'type' => 'Auto-Renewable Subscription',
        ]);

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/iap/verify', [
            'store' => 'app_store',
            'product_id' => 'ewan_premium_ios',
            'signed_transaction' => $initialJws,
        ])->assertOk();

        $this->assertTrue($user->userHasActiveSubscription('premium_monthly'));
        $this->assertTrue(EntitlementService::hasAccess($user, 'premium'));

        $txInfoJws = $this->makeAppleJws([
            'transactionId' => '30000002',
            'originalTransactionId' => '30000001',
            'bundleId' => 'com.ewangeniuses.ewanapp',
            'productId' => 'ewan_premium_ios',
            'expiresDate' => now()->addDays(60)->timestamp * 1000,
        ]);

        $refundPayload = $this->makeAppleJws([
            'notificationUUID' => 'notif-uuid-refund-1',
            'notificationType' => 'REFUND',
            'data' => [
                'bundleId' => 'com.ewangeniuses.ewanapp',
                'environment' => 'Sandbox',
                'signedTransactionInfo' => $txInfoJws,
            ],
        ]);

        $this->postJson('/api/v1/iap/webhooks/apple', [
            'signedPayload' => $refundPayload,
        ])->assertOk()->assertJsonPath('data.status', 'processed');

        $this->postJson('/api/v1/iap/webhooks/apple', [
            'signedPayload' => $refundPayload,
        ])->assertOk();

        $this->assertSame(1, IapStoreNotification::where('notification_id', 'notif-uuid-refund-1')->count());
        $this->assertFalse($user->fresh()->userHasActiveSubscription('premium_monthly'));
        $this->assertFalse(EntitlementService::hasAccess($user->fresh(), 'premium'));
    }

    public function test_google_rtdn_authentication_and_invalid_token_rejection(): void
    {
        $this->seedCatalog();

        $this->postJson('/api/v1/iap/webhooks/google?token=wrong-token', [
            'message' => ['messageId' => 'm1', 'data' => base64_encode(json_encode(['testNotification' => []]))],
        ])->assertStatus(401);

        $this->postJson('/api/v1/iap/webhooks/google?token=test-rtdn-secret', [
            'message' => ['messageId' => 'm1', 'data' => base64_encode(json_encode(['testNotification' => []]))],
        ])->assertOk()->assertJsonPath('data.status', 'processed');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-oauth-token'], 200),
            'https://androidpublisher.googleapis.com/*' => Http::response(['error' => 'Invalid token'], 400),
        ]);

        $user = $this->createUser();
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/iap/verify', [
            'store' => 'google_play',
            'product_id' => 'ewan_coins_100',
            'purchase_token' => 'invalid-token',
        ])->assertStatus(422);
    }
}
