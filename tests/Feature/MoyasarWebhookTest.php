<?php

namespace Tests\Feature;

use Tests\TestCase;

class MoyasarWebhookTest extends TestCase
{
    public function test_webhook_rejects_invalid_secret_token(): void
    {
        $this->withoutMiddleware();
        config(['moyasar.webhook_secret' => 'expected-secret']);

        $response = $this->postJson('/api/webhooks/moyasar', [
            'type' => 'payment_paid',
            'secret_token' => 'wrong-secret',
            'data' => [
                'id' => 'pay_123',
                'status' => 'paid',
            ],
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'status' => false,
                'message' => 'Invalid secret token',
            ]);
    }

    public function test_webhook_rejects_empty_payload_when_secret_matches(): void
    {
        $this->withoutMiddleware();
        config(['moyasar.webhook_secret' => 'expected-secret']);

        $response = $this->postJson('/api/webhooks/moyasar', [
            'type' => 'payment_paid',
            'secret_token' => 'expected-secret',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'status' => false,
                'message' => 'Invalid webhook payload',
            ]);
    }

    public function test_webhook_handles_verification_event(): void
    {
        $this->withoutMiddleware();
        config(['moyasar.webhook_secret' => 'expected-secret']);

        $response = $this->postJson('/api/webhooks/moyasar', [
            'type' => 'webhook_verification',
            'secret_token' => 'expected-secret',
            'data' => [
                'verification_code' => '123456',
            ],
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'received' => true,
                'verification' => true,
            ]);
    }
}
