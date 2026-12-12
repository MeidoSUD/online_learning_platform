<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('iap_products')) {
            Schema::table('iap_products', function (Blueprint $table) {
                if (!Schema::hasColumn('iap_products', 'price')) {
                    $table->decimal('price', 10, 2)->nullable()->after('consumable_quantity');
                }
                if (!Schema::hasColumn('iap_products', 'currency')) {
                    $table->string('currency', 10)->default('SAR')->after('price');
                }
            });
        }

        if (Schema::hasTable('wallet_transactions')) {
            Schema::table('wallet_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('wallet_transactions', 'reference_type')) {
                    $table->string('reference_type', 50)->nullable()->after('description');
                }
                if (!Schema::hasColumn('wallet_transactions', 'reference_id')) {
                    $table->unsignedBigInteger('reference_id')->nullable()->after('reference_type');
                }
                if (!Schema::hasColumn('wallet_transactions', 'external_transaction_id')) {
                    $table->string('external_transaction_id', 191)->nullable()->after('reference_id');
                }
            });

            Schema::table('wallet_transactions', function (Blueprint $table) {
                $table->unique(
                    ['reference_type', 'external_transaction_id'],
                    'wallet_tx_ref_type_ext_tx_unique'
                );
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('wallet_transactions')) {
            Schema::table('wallet_transactions', function (Blueprint $table) {
                $table->dropUnique('wallet_tx_ref_type_ext_tx_unique');
                $columns = array_filter([
                    Schema::hasColumn('wallet_transactions', 'reference_type') ? 'reference_type' : null,
                    Schema::hasColumn('wallet_transactions', 'reference_id') ? 'reference_id' : null,
                    Schema::hasColumn('wallet_transactions', 'external_transaction_id') ? 'external_transaction_id' : null,
                ]);
                if (!empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('iap_products')) {
            Schema::table('iap_products', function (Blueprint $table) {
                $columns = array_filter([
                    Schema::hasColumn('iap_products', 'price') ? 'price' : null,
                    Schema::hasColumn('iap_products', 'currency') ? 'currency' : null,
                ]);
                if (!empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
