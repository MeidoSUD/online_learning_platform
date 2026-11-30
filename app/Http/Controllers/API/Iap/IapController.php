<?php

namespace App\Http\Controllers\API\Iap;

use App\Http\Controllers\Controller;
use App\Models\Iap\IapEntitlement;
use App\Models\Iap\IapProduct;
use App\Models\Iap\IapStoreProduct;
use App\Models\Iap\IapSubscription;
use App\Services\Iap\ConsumableBalanceService;
use App\Services\Iap\EntitlementService;
use App\Services\Iap\Exceptions\IapException;
use App\Services\Iap\PurchaseProcessingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IapController extends Controller
{
    public function __construct(
        private readonly PurchaseProcessingService $purchaseService,
        private readonly ConsumableBalanceService $balanceService,
    ) {
    }

    public function products(Request $request): JsonResponse
    {
        $store = $request->query('store');
        $query = IapProduct::with(['activeStoreProducts' => function ($q) use ($store) {
            if (!empty($store)) {
                $q->where('store', $store);
            }
        }])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');

        $products = $query->get()->map(fn (IapProduct $product) => $this->formatProduct($product));

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    public function showProduct(string $code): JsonResponse
    {
        $product = IapProduct::with('activeStoreProducts')
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if ($product === null) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatProduct($product),
        ]);
    }

    public function createOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_code' => ['required', 'string', 'max:120'],
            'store' => ['required', 'string', 'in:' . IapStoreProduct::STORE_GOOGLE_PLAY . ',' . IapStoreProduct::STORE_APP_STORE],
            'metadata' => ['nullable', 'array'],
        ]);

        try {
            $result = $this->purchaseService->createOrder(
                user: $request->user(),
                productCode: $validated['product_code'],
                store: $validated['store'],
                metadata: $validated['metadata'] ?? []
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'order_uuid' => $result['order']->uuid,
                    'status' => $result['order']->status,
                    'store' => $result['order']->store,
                    'product_code' => $result['product']->code,
                    'product_type' => $result['product']->product_type,
                    'store_product_id' => $result['store_product']->product_id,
                    'base_plan_id' => $result['store_product']->base_plan_id,
                    'offer_id' => $result['store_product']->offer_id,
                    'app_id' => $result['store_product']->app_id,
                ],
            ], 201);
        } catch (IapException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->httpStatus);
        }
    }

    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_uuid' => ['nullable', 'uuid'],
            'store' => ['required', 'string', 'in:' . IapStoreProduct::STORE_GOOGLE_PLAY . ',' . IapStoreProduct::STORE_APP_STORE],
            'product_id' => ['required', 'string', 'max:190'],
            'transaction_id' => ['nullable', 'string', 'max:255'],
            'original_transaction_id' => ['nullable', 'string', 'max:255'],
            'purchase_token' => ['nullable', 'string', 'max:2000'],
            'signed_transaction' => ['nullable', 'string'],
            'app_id' => ['nullable', 'string', 'max:190'],
            'base_plan_id' => ['nullable', 'string', 'max:190'],
        ]);

        if ($validated['store'] === IapStoreProduct::STORE_GOOGLE_PLAY && empty($validated['purchase_token'])) {
            return response()->json([
                'success' => false,
                'message' => 'purchase_token is required for google_play verification.',
            ], 422);
        }

        if ($validated['store'] === IapStoreProduct::STORE_APP_STORE && empty($validated['transaction_id']) && empty($validated['signed_transaction'])) {
            return response()->json([
                'success' => false,
                'message' => 'transaction_id or signed_transaction is required for app_store verification.',
            ], 422);
        }

        try {
            $result = $this->purchaseService->verifyPurchase($request->user(), $validated);

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (IapException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->httpStatus);
        }
    }

    public function restore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'store' => ['required', 'string', 'in:' . IapStoreProduct::STORE_GOOGLE_PLAY . ',' . IapStoreProduct::STORE_APP_STORE],
            'purchases' => ['required', 'array', 'max:50'],
            'purchases.*.product_id' => ['required', 'string', 'max:190'],
            'purchases.*.transaction_id' => ['nullable', 'string', 'max:255'],
            'purchases.*.original_transaction_id' => ['nullable', 'string', 'max:255'],
            'purchases.*.purchase_token' => ['nullable', 'string', 'max:2000'],
            'purchases.*.signed_transaction' => ['nullable', 'string'],
            'purchases.*.app_id' => ['nullable', 'string', 'max:190'],
        ]);

        $result = $this->purchaseService->restorePurchases(
            user: $request->user(),
            store: $validated['store'],
            purchases: $validated['purchases']
        );

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        EntitlementService::recalculate($user);

        $activeEntitlements = $user->iapEntitlements()
            ->with('product')
            ->where('status', IapEntitlement::STATUS_ACTIVE)
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->get();

        $currentSubscription = $user->iapSubscriptions()
            ->with('product')
            ->whereIn('status', [
                IapSubscription::STATUS_ACTIVE,
                IapSubscription::STATUS_TRIALING,
                IapSubscription::STATUS_IN_GRACE_PERIOD,
                IapSubscription::STATUS_CANCELED,
                IapSubscription::STATUS_BILLING_RETRY,
            ])
            ->orderByDesc('expires_at')
            ->first();

        $balances = $this->balanceService->getBalances($user);

        return response()->json([
            'success' => true,
            'data' => [
                'entitlements' => $activeEntitlements,
                'balances' => $balances,
                'current_subscription' => $currentSubscription,
                'has_active_subscription' => $user->userHasActiveSubscription(),
            ],
        ]);
    }

    public function entitlements(Request $request): JsonResponse
    {
        $user = $request->user();
        EntitlementService::recalculate($user);

        $entitlements = $user->iapEntitlements()
            ->with('product')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $entitlements,
        ]);
    }

    public function subscriptions(Request $request): JsonResponse
    {
        $subscriptions = $request->user()->iapSubscriptions()
            ->with('product')
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $subscriptions,
        ]);
    }

    public function currentSubscription(Request $request): JsonResponse
    {
        $subscription = $request->user()->iapSubscriptions()
            ->with('product')
            ->orderByDesc('expires_at')
            ->first();

        return response()->json([
            'success' => true,
            'data' => $subscription,
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $transactions = $request->user()->iapTransactions()
            ->with('product')
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $transactions,
        ]);
    }

    public function balances(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->balanceService->getBalances($request->user()),
        ]);
    }

    public function consumeBalance(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'balance_code' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'operation_type' => ['required', 'string', 'in:booking,ai_message,session_unlock,feature_usage'],
            'reference_id' => ['required', 'string', 'max:120'],
            'idempotency_key' => ['required', 'string', 'max:190'],
        ]);

        try {
            $ledger = $this->balanceService->debit(
                user: $request->user(),
                balanceCode: $validated['balance_code'],
                quantity: (int) $validated['quantity'],
                idempotencyKey: $validated['idempotency_key'],
                description: "Consumed for {$validated['operation_type']} ({$validated['reference_id']})",
                metadata: [
                    'operation_type' => $validated['operation_type'],
                    'reference_id' => $validated['reference_id'],
                ]
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'ledger' => $ledger,
                    'balance' => $ledger->balance_after,
                ],
            ]);
        } catch (IapException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->httpStatus);
        }
    }

    private function formatProduct(IapProduct $product): array
    {
        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'name_ar' => $product->name_ar,
            'description' => $product->description,
            'description_ar' => $product->description_ar,
            'product_type' => $product->product_type,
            'entitlement_code' => $product->entitlement_code,
            'balance_code' => $product->balance_code,
            'consumable_quantity' => $product->consumable_quantity,
            'duration_days' => $product->duration_days,
            'is_active' => $product->is_active,
            'sort_order' => $product->sort_order,
            'store_products' => $product->activeStoreProducts->map(fn (IapStoreProduct $sp) => [
                'store' => $sp->store,
                'app_id' => $sp->app_id,
                'product_id' => $sp->product_id,
                'subscription_group_id' => $sp->subscription_group_id,
                'base_plan_id' => $sp->base_plan_id,
                'offer_id' => $sp->offer_id,
            ])->values(),
        ];
    }
}
