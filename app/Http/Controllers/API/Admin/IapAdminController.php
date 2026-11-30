<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Iap\IapConsumableBalance;
use App\Models\Iap\IapEntitlement;
use App\Models\Iap\IapProduct;
use App\Models\Iap\IapStoreNotification;
use App\Models\Iap\IapStoreProduct;
use App\Models\Iap\IapSubscription;
use App\Models\Iap\IapTransaction;
use App\Models\Iap\IapVerificationLog;
use App\Models\User;
use App\Services\Iap\ConsumableBalanceService;
use App\Services\Iap\EntitlementService;
use App\Services\Iap\Exceptions\IapException;
use App\Services\Iap\WebhookProcessingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class IapAdminController extends Controller
{
    public function __construct(
        private readonly ConsumableBalanceService $balanceService,
        private readonly WebhookProcessingService $webhookService,
    ) {
    }

    public function products(): JsonResponse
    {
        $products = IapProduct::with('storeProducts')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json(['success' => true, 'data' => $products]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:120', 'unique:iap_products,code'],
            'name' => ['required', 'string', 'max:190'],
            'name_ar' => ['nullable', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'product_type' => ['required', 'in:consumable,non_consumable,subscription,non_renewing_subscription'],
            'entitlement_code' => ['nullable', 'string', 'max:120'],
            'balance_code' => ['nullable', 'string', 'max:120'],
            'consumable_quantity' => ['nullable', 'integer', 'min:1'],
            'duration_days' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer'],
            'metadata' => ['nullable', 'array'],
        ]);

        $product = IapProduct::create($validated);

        return response()->json(['success' => true, 'data' => $product], 201);
    }

    public function updateProduct(Request $request, int $id): JsonResponse
    {
        $product = IapProduct::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:190'],
            'name_ar' => ['nullable', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'entitlement_code' => ['nullable', 'string', 'max:120'],
            'balance_code' => ['nullable', 'string', 'max:120'],
            'consumable_quantity' => ['nullable', 'integer', 'min:1'],
            'duration_days' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer'],
            'metadata' => ['nullable', 'array'],
        ]);

        $product->update($validated);

        return response()->json(['success' => true, 'data' => $product->fresh('storeProducts')]);
    }

    public function toggleProduct(int $id): JsonResponse
    {
        $product = IapProduct::findOrFail($id);
        $product->update(['is_active' => !$product->is_active]);

        return response()->json(['success' => true, 'data' => $product]);
    }

    public function upsertStoreMapping(Request $request, int $productId): JsonResponse
    {
        $product = IapProduct::findOrFail($productId);

        $validated = $request->validate([
            'store' => ['required', 'in:google_play,app_store'],
            'app_id' => ['required', 'string', 'max:190'],
            'product_id' => ['required', 'string', 'max:190'],
            'subscription_group_id' => ['nullable', 'string', 'max:190'],
            'base_plan_id' => ['nullable', 'string', 'max:190'],
            'offer_id' => ['nullable', 'string', 'max:190'],
            'is_active' => ['boolean'],
            'metadata' => ['nullable', 'array'],
        ]);

        $mapping = IapStoreProduct::updateOrCreate(
            [
                'store' => $validated['store'],
                'app_id' => $validated['app_id'],
                'product_id' => $validated['product_id'],
                'base_plan_id' => $validated['base_plan_id'] ?? null,
                'offer_id' => $validated['offer_id'] ?? null,
            ],
            [
                'iap_product_id' => $product->id,
                'subscription_group_id' => $validated['subscription_group_id'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
                'metadata' => $validated['metadata'] ?? null,
            ]
        );

        return response()->json(['success' => true, 'data' => $mapping], 201);
    }

    public function transactions(Request $request): JsonResponse
    {
        $query = IapTransaction::with(['user:id,first_name,last_name,email', 'product:id,code,name,product_type'])
            ->orderByDesc('id');

        if ($request->filled('store')) {
            $query->where('store', $request->query('store'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        return response()->json(['success' => true, 'data' => $query->paginate(25)]);
    }

    public function subscriptions(Request $request): JsonResponse
    {
        $query = IapSubscription::with(['user:id,first_name,last_name,email', 'product:id,code,name'])
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        return response()->json(['success' => true, 'data' => $query->paginate(25)]);
    }

    public function entitlements(Request $request): JsonResponse
    {
        $query = IapEntitlement::with(['user:id,first_name,last_name,email', 'product:id,code,name'])
            ->orderByDesc('id');

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return response()->json(['success' => true, 'data' => $query->paginate(25)]);
    }

    public function adjustEntitlement(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'entitlement_code' => ['required', 'string', 'max:120'],
            'action' => ['required', 'in:grant,revoke'],
            'expires_at' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $targetUser = User::findOrFail($validated['user_id']);
        $admin = $request->user();

        if ($validated['action'] === 'grant') {
            $entitlement = EntitlementService::grant(
                user: $targetUser,
                entitlementCode: $validated['entitlement_code'],
                source: IapEntitlement::SOURCE_ADMIN,
                expiresAt: isset($validated['expires_at']) ? \Carbon\Carbon::parse($validated['expires_at']) : null,
                metadata: [
                    'admin_id' => $admin->id,
                    'reason' => $validated['reason'],
                ]
            );

            Log::info('IAP entitlement granted by admin', [
                'admin_id' => $admin->id,
                'target_user_id' => $targetUser->id,
                'entitlement_code' => $validated['entitlement_code'],
                'reason' => $validated['reason'],
            ]);

            return response()->json(['success' => true, 'data' => $entitlement]);
        }

        $count = EntitlementService::revoke(
            user: $targetUser,
            entitlementCode: $validated['entitlement_code'],
            reason: $validated['reason']
        );

        Log::info('IAP entitlement revoked by admin', [
            'admin_id' => $admin->id,
            'target_user_id' => $targetUser->id,
            'entitlement_code' => $validated['entitlement_code'],
            'revoked_count' => $count,
            'reason' => $validated['reason'],
        ]);

        return response()->json(['success' => true, 'data' => ['revoked_count' => $count]]);
    }

    public function balances(Request $request): JsonResponse
    {
        $query = IapConsumableBalance::with('user:id,first_name,last_name,email')
            ->orderByDesc('updated_at');

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        return response()->json(['success' => true, 'data' => $query->paginate(25)]);
    }

    public function adjustBalance(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'balance_code' => ['required', 'string', 'max:120'],
            'delta' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:190'],
        ]);

        try {
            $targetUser = User::findOrFail($validated['user_id']);
            $ledger = $this->balanceService->adjust(
                user: $targetUser,
                balanceCode: $validated['balance_code'],
                delta: (int) $validated['delta'],
                admin: $request->user(),
                reason: $validated['reason'],
                idempotencyKey: $validated['idempotency_key'] ?? null
            );

            return response()->json(['success' => true, 'data' => $ledger]);
        } catch (IapException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->httpStatus);
        }
    }

    public function notifications(Request $request): JsonResponse
    {
        $query = IapStoreNotification::orderByDesc('id');
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('store')) {
            $query->where('store', $request->query('store'));
        }

        return response()->json(['success' => true, 'data' => $query->paginate(25)]);
    }

    public function retryNotification(int $id): JsonResponse
    {
        $notification = IapStoreNotification::findOrFail($id);
        $updated = $this->webhookService->processNotification($notification);

        return response()->json(['success' => true, 'data' => $updated]);
    }

    public function verificationLogs(Request $request): JsonResponse
    {
        $query = IapVerificationLog::with('user:id,first_name,last_name,email')
            ->orderByDesc('id');

        if ($request->filled('store')) {
            $query->where('store', $request->query('store'));
        }
        if ($request->filled('verification_status')) {
            $query->where('verification_status', $request->query('verification_status'));
        }

        return response()->json(['success' => true, 'data' => $query->paginate(25)]);
    }
}
