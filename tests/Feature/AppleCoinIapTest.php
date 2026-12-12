<?php

namespace Tests\Feature;

use App\Models\Iap\IapStoreProduct;
use App\Models\User;
use App\Services\Iap\ApplePurchaseVerificationService;
use App\Services\Iap\DTO\StoreVerificationResult;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class AppleCoinIapTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('iap.apple.bundle_id', 'com.ewangeniuses.ewanapp');
    }

    public function test_get_coin_packages_returns_active_coin_packs(): void
    {
        $response = $this->withoutMiddleware()->getJson('/api/coin-packages');

        $response->assertOk()
            ->assertJsonPath('success', true);

        $codes = collect($response->json('data'))->pluck('code')->all();
        $this->assertContains('coins_100', $codes);
        $this->assertContains('coins_200', $codes);
        $this->assertContains('coins_300', $codes);
    }

    public function test_verify_apple_requires_authentication(): void
    {
        $response = $this->postJson('/api/payments/apple/verify', [
            'transaction_id' => 'apple_tx_unauth',
        ]);

        $response->assertStatus(401);
    }

    public function test_verify_apple_credits_wallet_and_prevents_duplicates_and_cross_user_claims(): void
    {
        $userA = User::create([
            'first_name' => 'Apple',
            'last_name' => 'UserA',
            'email' => 'apple_user_a_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role_id' => 4,
        ]);
        $userB = User::create([
            'first_name' => 'Apple',
            'last_name' => 'UserB',
            'email' => 'apple_user_b_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role_id' => 4,
        ]);

        $mockApple = Mockery::mock(ApplePurchaseVerificationService::class);
        $mockApple->shouldReceive('verify')
            ->times(3)
            ->andReturn(new StoreVerificationResult(
                valid: true,
                store: IapStoreProduct::STORE_APP_STORE,
                appId: 'com.ewangeniuses.ewanapp',
                productId: 'coins_200',
                transactionId: 'apple_tx_test_200_001',
                originalTransactionId: 'apple_tx_test_200_001',
                status: 'verified',
                purchasedAt: now(),
                currency: 'SAR',
                amount: 19.99,
                verificationSource: 'apple_server_api',
                sanitizedPayload: ['environment' => 'Sandbox'],
            ));

        $this->app->instance(ApplePurchaseVerificationService::class, $mockApple);

        // 1. First verification by User A credits 200 coins
        Sanctum::actingAs($userA);
        $first = $this->withoutMiddleware()->postJson('/api/payments/apple/verify', [
            'transaction_id' => 'apple_tx_test_200_001',
            'product_id' => 'coins_200',
        ]);

        $first->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.already_processed', false)
            ->assertJsonPath('data.coins_credited', 200)
            ->assertJsonPath('data.wallet_balance', 200)
            ->assertJsonPath('data.coins_balance', 200);

        // 2. Duplicate replay by User A does NOT double-credit
        $replay = $this->withoutMiddleware()->postJson('/api/payments/apple/verify', [
            'transaction_id' => 'apple_tx_test_200_001',
            'product_id' => 'coins_200',
        ]);

        $replay->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.already_processed', true)
            ->assertJsonPath('data.coins_credited', 0)
            ->assertJsonPath('data.wallet_balance', 200)
            ->assertJsonPath('data.coins_balance', 200);

        // 3. Cross-user claim by User B is rejected with 409
        Sanctum::actingAs($userB);
        $crossUser = $this->withoutMiddleware()->postJson('/api/payments/apple/verify', [
            'transaction_id' => 'apple_tx_test_200_001',
            'product_id' => 'coins_200',
        ]);

        $crossUser->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'cross_user_transaction_claim');

        // 4. User A wallet & transactions endpoints reflect the credit
        Sanctum::actingAs($userA);
        $this->withoutMiddleware()->getJson('/api/wallet')
            ->assertOk()
            ->assertJsonPath('data.balance', 200)
            ->assertJsonPath('data.coins_balance', 200);

        $this->withoutMiddleware()->getJson('/api/wallet/transactions')
            ->assertOk()
            ->assertJsonPath('data.data.0.type', 'credit')
            ->assertJsonPath('data.data.0.amount', '200.00');
    }
}
