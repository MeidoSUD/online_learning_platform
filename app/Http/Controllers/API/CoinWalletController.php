<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Iap\VerifyApplePurchaseRequest;
use App\Models\Iap\IapProduct;
use App\Models\Iap\IapStoreProduct;
use App\Models\Wallet;
use App\Services\Iap\AppleCoinPurchaseService;
use App\Services\Iap\ConsumableBalanceService;
use App\Services\Iap\Exceptions\IapException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoinWalletController extends Controller
{
    public function __construct(
        private readonly AppleCoinPurchaseService $appleCoinService,
        private readonly ConsumableBalanceService $balanceService,
    ) {
    }

    /**
     * GET /api/coin-packages
     */
    public function coinPackages(): JsonResponse
    {
        $isAr = app()->getLocale() === 'ar';

        $packages = IapProduct::with(['activeStoreProducts' => function ($q) {
            $q->whereIn('store', [IapStoreProduct::STORE_APP_STORE, IapStoreProduct::STORE_GOOGLE_PLAY]);
        }])
            ->where('product_type', IapProduct::TYPE_CONSUMABLE)
            ->where('balance_code', 'coins')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (IapProduct $product) use ($isAr) {
                $appleMapping = $product->activeStoreProducts
                    ->firstWhere('store', IapStoreProduct::STORE_APP_STORE);
                $googleMapping = $product->activeStoreProducts
                    ->firstWhere('store', IapStoreProduct::STORE_GOOGLE_PLAY);

                return [
                    'id' => $product->id,
                    'code' => $product->code,
                    'name' => $isAr && $product->name_ar ? $product->name_ar : $product->name,
                    'name_en' => $product->name,
                    'name_ar' => $product->name_ar,
                    'description' => $isAr && $product->description_ar ? $product->description_ar : $product->description,
                    'coins' => (int) $product->consumable_quantity,
                    'price' => $product->price !== null ? (float) $product->price : null,
                    'currency' => $product->currency ?? 'SAR',
                    'apple_product_id' => $appleMapping?->product_id,
                    'google_product_id' => $googleMapping?->product_id,
                    'store_products' => $product->activeStoreProducts->map(fn (IapStoreProduct $sp) => [
                        'store' => $sp->store,
                        'app_id' => $sp->app_id,
                        'product_id' => $sp->product_id,
                    ])->values(),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => $isAr ? 'تم جلب باقات العملات بنجاح.' : 'Coin packages retrieved successfully.',
            'data' => $packages,
        ]);
    }

    /**
     * POST /api/payments/apple/verify
     */
    public function verifyApple(VerifyApplePurchaseRequest $request): JsonResponse
    {
        $isAr = app()->getLocale() === 'ar';

        try {
            $result = $this->appleCoinService->verifyAndCredit(
                $request->user(),
                $request->validated()
            );

            $message = $result['already_processed']
                ? ($isAr ? 'تم التحقق من هذه المعاملة مسبقًا.' : 'Transaction was already verified and credited.')
                : ($isAr ? 'تم التحقق من عملية الشراء وإضافة العملات بنجاح.' : 'Apple purchase verified and coins credited successfully.');

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'already_processed' => $result['already_processed'],
                    'coins_credited' => $result['coins_credited'],
                    'wallet_balance' => $result['wallet_balance'],
                    'coins_balance' => $result['coins_balance'],
                    'transaction_id' => $result['transaction']->transaction_id,
                    'product_code' => $result['product']->code,
                    'apple_product_id' => $result['transaction']->product_id,
                    'status' => $result['transaction']->status,
                ],
            ]);
        } catch (IapException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $this->translateIapError($e->errorCode, $e->getMessage(), $isAr),
            ], $e->httpStatus);
        }
    }

    /**
     * GET /api/wallet
     */
    public function wallet(Request $request): JsonResponse
    {
        $isAr = app()->getLocale() === 'ar';
        $user = $request->user();
        $wallet = Wallet::getOrCreateForUser($user->id);
        $coinsBalance = $this->balanceService->getBalance($user, 'coins');

        return response()->json([
            'success' => true,
            'message' => $isAr ? 'تم جلب بيانات المحفظة بنجاح.' : 'Wallet retrieved successfully.',
            'data' => [
                'wallet_id' => $wallet->id,
                'balance' => (float) $wallet->balance,
                'pending_balance' => (float) $wallet->pending_balance,
                'coins_balance' => $coinsBalance,
            ],
        ]);
    }

    /**
     * GET /api/wallet/transactions
     */
    public function transactions(Request $request): JsonResponse
    {
        $isAr = app()->getLocale() === 'ar';
        $wallet = Wallet::getOrCreateForUser($request->user()->id);
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        $transactions = $wallet->transactions()
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => $isAr ? 'تم جلب سجل معاملات المحفظة بنجاح.' : 'Wallet transactions retrieved successfully.',
            'data' => $transactions,
        ]);
    }

    private function translateIapError(string $errorCode, string $fallback, bool $isAr): string
    {
        if (!$isAr) {
            return $fallback;
        }

        return match ($errorCode) {
            'cross_user_transaction_claim' => 'هذه المعاملة مرتبطة بحساب آخر.',
            'coin_package_not_found' => 'باقة العملات غير موجودة أو غير مفعلة.',
            'invalid_coin_package' => 'هذا المنتج ليس باقة عملات صالحة.',
            'apple_verification_failed' => 'فشل التحقق من عملية الشراء لدى Apple.',
            'apple_jws_signature_invalid' => 'توقيع معاملة Apple غير صالح.',
            'invalid_apple_jws', 'malformed_apple_jws' => 'تنسيق معاملة Apple الموقعة غير صالح.',
            'apple_auth_failed', 'apple_api_failed' => 'تعذر الاتصال بخوادم Apple للتحقق من المعاملة.',
            'apple_credentials_missing' => 'بيانات الربط مع Apple App Store غير مكتملة.',
            default => $fallback,
        };
    }
}
