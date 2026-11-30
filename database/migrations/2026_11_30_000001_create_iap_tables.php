<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iap_products', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->string('product_type', 40)->index();
            $table->string('entitlement_code')->nullable()->index();
            $table->string('balance_code')->nullable()->index();
            $table->unsignedInteger('consumable_quantity')->nullable();
            $table->unsignedInteger('duration_days')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('iap_store_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iap_product_id')->constrained('iap_products')->cascadeOnDelete();
            $table->string('store', 30);
            $table->string('app_id');
            $table->string('product_id');
            $table->string('subscription_group_id')->nullable();
            $table->string('base_plan_id')->nullable();
            $table->string('offer_id')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['store', 'app_id', 'product_id'], 'iap_sp_store_app_prod_idx');
            $table->unique(['store', 'app_id', 'product_id', 'base_plan_id', 'offer_id'], 'iap_sp_unique_mapping');
        });

        Schema::create('iap_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('iap_product_id')->constrained('iap_products');
            $table->string('status', 30)->default('pending')->index();
            $table->string('store', 30);
            $table->string('currency', 10)->nullable();
            $table->decimal('expected_amount', 12, 2)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['store', 'status']);
        });

        Schema::create('iap_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('iap_order_id')->nullable()->constrained('iap_orders')->nullOnDelete();
            $table->foreignId('iap_product_id')->constrained('iap_products');
            $table->foreignId('iap_store_product_id')->nullable()->constrained('iap_store_products')->nullOnDelete();
            $table->string('store', 30);
            $table->string('transaction_id');
            $table->string('original_transaction_id')->nullable()->index();
            $table->text('purchase_token')->nullable();
            $table->string('purchase_token_hash', 64)->nullable();
            $table->string('app_id');
            $table->string('product_id');
            $table->string('transaction_type', 40);
            $table->string('status', 30)->default('pending')->index();
            $table->timestamp('purchased_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->string('currency', 10)->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('verification_source', 50)->nullable();
            $table->json('verification_payload')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['store', 'transaction_id'], 'iap_tx_store_txid_unique');
            $table->index(['store', 'purchase_token_hash'], 'iap_tx_store_token_hash_idx');
            $table->index(['user_id', 'status']);
        });

        Schema::create('iap_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('iap_product_id')->constrained('iap_products');
            $table->foreignId('iap_store_product_id')->nullable()->constrained('iap_store_products')->nullOnDelete();
            $table->string('store', 30);
            $table->string('original_transaction_id')->nullable();
            $table->string('transaction_id')->nullable();
            $table->text('purchase_token')->nullable();
            $table->string('purchase_token_hash', 64)->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('billing_retry_at')->nullable();
            $table->timestamp('grace_period_expires_at')->nullable();
            $table->boolean('auto_renew_enabled')->default(true);
            $table->timestamp('last_verified_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['store', 'original_transaction_id'], 'iap_sub_store_orig_tx_unique');
            $table->unique(['store', 'purchase_token_hash'], 'iap_sub_store_token_hash_unique');
            $table->index(['user_id', 'status']);
        });

        Schema::create('iap_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('entitlement_code')->index();
            $table->foreignId('iap_product_id')->nullable()->constrained('iap_products')->nullOnDelete();
            $table->foreignId('iap_transaction_id')->nullable()->constrained('iap_transactions')->nullOnDelete();
            $table->string('source', 30)->default('purchase');
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'entitlement_code', 'status'], 'iap_ent_user_code_status_idx');
        });

        Schema::create('iap_consumable_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('balance_code');
            $table->unsignedBigInteger('balance')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'balance_code'], 'iap_cb_user_code_unique');
        });

        Schema::create('iap_consumable_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('balance_code')->index();
            $table->foreignId('iap_transaction_id')->nullable()->constrained('iap_transactions')->nullOnDelete();
            $table->string('operation', 30);
            $table->bigInteger('quantity');
            $table->unsignedBigInteger('balance_before');
            $table->unsignedBigInteger('balance_after');
            $table->string('idempotency_key')->nullable()->unique();
            $table->string('description')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['iap_transaction_id', 'operation'], 'iap_cl_tx_op_unique');
            $table->index(['user_id', 'balance_code']);
        });

        Schema::create('iap_store_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('store', 30);
            $table->string('notification_id');
            $table->string('notification_type', 80);
            $table->string('transaction_id')->nullable()->index();
            $table->string('original_transaction_id')->nullable()->index();
            $table->text('purchase_token')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->unique(['store', 'notification_id'], 'iap_sn_store_notif_unique');
        });

        Schema::create('iap_verification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('iap_order_id')->nullable()->constrained('iap_orders')->nullOnDelete();
            $table->string('store', 30);
            $table->string('verification_status', 30);
            $table->string('verification_method', 50);
            $table->json('response_summary')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store', 'verification_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iap_verification_logs');
        Schema::dropIfExists('iap_store_notifications');
        Schema::dropIfExists('iap_consumable_ledger');
        Schema::dropIfExists('iap_consumable_balances');
        Schema::dropIfExists('iap_entitlements');
        Schema::dropIfExists('iap_subscriptions');
        Schema::dropIfExists('iap_transactions');
        Schema::dropIfExists('iap_orders');
        Schema::dropIfExists('iap_store_products');
        Schema::dropIfExists('iap_products');
    }
};
