<?php

namespace Database\Seeders;

use App\Models\Iap\IapProduct;
use App\Models\Iap\IapStoreProduct;
use Illuminate\Database\Seeder;

class IapCoinsSeeder extends Seeder
{
    public function run(): void
    {
        $googleAppId = (string) (config('iap.google.package_name') ?: 'com.ewan_mobile_app');
        $appleAppId = (string) (config('iap.apple.bundle_id') ?: 'com.ewangeniuses.ewanapp');

        $coinPacks = [
            [
                'code' => 'coins_100',
                'name' => '100 Coins',
                'name_ar' => '100 عملة',
                'description' => '100 in-app coins pack',
                'description_ar' => 'باقة 100 عملة داخل التطبيق',
                'quantity' => 100,
                'sort_order' => 1,
            ],
            [
                'code' => 'coins_200',
                'name' => '200 Coins',
                'name_ar' => '200 عملة',
                'description' => '200 in-app coins pack',
                'description_ar' => 'باقة 200 عملة داخل التطبيق',
                'quantity' => 200,
                'sort_order' => 2,
            ],
            [
                'code' => 'coins_300',
                'name' => '300 Coins',
                'name_ar' => '300 عملة',
                'description' => '300 in-app coins pack',
                'description_ar' => 'باقة 300 عملة داخل التطبيق',
                'quantity' => 300,
                'sort_order' => 3,
            ],
        ];

        foreach ($coinPacks as $pack) {
            $product = IapProduct::updateOrCreate(
                ['code' => $pack['code']],
                [
                    'name' => $pack['name'],
                    'name_ar' => $pack['name_ar'],
                    'description' => $pack['description'],
                    'description_ar' => $pack['description_ar'],
                    'product_type' => IapProduct::TYPE_CONSUMABLE,
                    'balance_code' => 'coins',
                    'consumable_quantity' => $pack['quantity'],
                    'is_active' => true,
                    'sort_order' => $pack['sort_order'],
                ]
            );

            foreach ([
                [IapStoreProduct::STORE_GOOGLE_PLAY, $googleAppId],
                [IapStoreProduct::STORE_APP_STORE, $appleAppId],
            ] as [$store, $appId]) {
                IapStoreProduct::updateOrCreate(
                    [
                        'store' => $store,
                        'app_id' => $appId,
                        'product_id' => $pack['code'],
                        'base_plan_id' => null,
                        'offer_id' => null,
                    ],
                    [
                        'iap_product_id' => $product->id,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
