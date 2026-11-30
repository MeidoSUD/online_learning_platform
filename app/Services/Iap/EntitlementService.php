<?php

namespace App\Services\Iap;

use App\Models\Iap\IapEntitlement;
use App\Models\Iap\IapProduct;
use App\Models\Iap\IapSubscription;
use App\Models\Iap\IapTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EntitlementService
{
    public static function hasAccess(User $user, string $entitlementCode): bool
    {
        return $user->userHasEntitlement($entitlementCode);
    }

    public static function grant(
        User $user,
        string $entitlementCode,
        ?IapProduct $product = null,
        ?IapTransaction $transaction = null,
        string $source = IapEntitlement::SOURCE_PURCHASE,
        ?Carbon $startsAt = null,
        ?Carbon $expiresAt = null,
        array $metadata = []
    ): IapEntitlement {
        return DB::transaction(function () use ($user, $entitlementCode, $product, $transaction, $source, $startsAt, $expiresAt, $metadata) {
            if ($transaction !== null) {
                $existing = IapEntitlement::where('user_id', $user->id)
                    ->where('entitlement_code', $entitlementCode)
                    ->where('iap_transaction_id', $transaction->id)
                    ->first();

                if ($existing !== null) {
                    $existing->update([
                        'status' => IapEntitlement::STATUS_ACTIVE,
                        'starts_at' => $startsAt ?? $existing->starts_at ?? now(),
                        'expires_at' => $expiresAt,
                        'revoked_at' => null,
                        'metadata' => array_merge($existing->metadata ?? [], $metadata),
                    ]);
                    return $existing->fresh();
                }
            }

            return IapEntitlement::create([
                'user_id' => $user->id,
                'entitlement_code' => $entitlementCode,
                'iap_product_id' => $product?->id,
                'iap_transaction_id' => $transaction?->id,
                'source' => $source,
                'status' => IapEntitlement::STATUS_ACTIVE,
                'starts_at' => $startsAt ?? now(),
                'expires_at' => $expiresAt,
                'metadata' => $metadata,
            ]);
        });
    }

    public static function revoke(
        User $user,
        ?string $entitlementCode = null,
        ?IapTransaction $transaction = null,
        ?string $reason = null
    ): int {
        $query = IapEntitlement::where('user_id', $user->id)
            ->where('status', '!=', IapEntitlement::STATUS_REVOKED);

        if ($entitlementCode !== null) {
            $query->where('entitlement_code', $entitlementCode);
        }

        if ($transaction !== null) {
            $query->where('iap_transaction_id', $transaction->id);
        }

        return $query->update([
            'status' => IapEntitlement::STATUS_REVOKED,
            'revoked_at' => now(),
            'metadata' => $reason !== null ? ['revocation_reason' => $reason] : null,
        ]);
    }

    public static function expire(
        User $user,
        ?string $entitlementCode = null,
        ?IapTransaction $transaction = null
    ): int {
        $query = IapEntitlement::where('user_id', $user->id)
            ->where('status', IapEntitlement::STATUS_ACTIVE);

        if ($entitlementCode !== null) {
            $query->where('entitlement_code', $entitlementCode);
        }

        if ($transaction !== null) {
            $query->where('iap_transaction_id', $transaction->id);
        }

        return $query->update([
            'status' => IapEntitlement::STATUS_EXPIRED,
        ]);
    }

    public static function syncFromSubscription(
        IapSubscription $subscription,
        ?IapTransaction $transaction = null
    ): ?IapEntitlement {
        $product = $subscription->product;
        if ($product === null || empty($product->entitlement_code)) {
            return null;
        }

        $user = $subscription->user;
        $entitlementCode = $product->entitlement_code;

        return DB::transaction(function () use ($subscription, $transaction, $product, $user, $entitlementCode) {
            $entitlement = IapEntitlement::where('user_id', $user->id)
                ->where('entitlement_code', $entitlementCode)
                ->where('source', IapEntitlement::SOURCE_SUBSCRIPTION)
                ->where('iap_product_id', $product->id)
                ->orderByDesc('id')
                ->first();

            if (in_array($subscription->status, [IapSubscription::STATUS_REVOKED, IapSubscription::STATUS_REFUNDED], true)) {
                if ($entitlement !== null) {
                    $entitlement->update([
                        'status' => IapEntitlement::STATUS_REVOKED,
                        'revoked_at' => $subscription->revoked_at ?? now(),
                    ]);
                }
                return $entitlement;
            }

            if (!$subscription->isCurrentlyActive()) {
                if ($entitlement !== null && $entitlement->status === IapEntitlement::STATUS_ACTIVE) {
                    $entitlement->update([
                        'status' => IapEntitlement::STATUS_EXPIRED,
                        'expires_at' => $subscription->expires_at ?? now(),
                    ]);
                }
                return $entitlement;
            }

            $effectiveExpiry = $subscription->status === IapSubscription::STATUS_IN_GRACE_PERIOD
                ? ($subscription->grace_period_expires_at ?? $subscription->expires_at)
                : $subscription->expires_at;

            if ($entitlement === null) {
                return IapEntitlement::create([
                    'user_id' => $user->id,
                    'entitlement_code' => $entitlementCode,
                    'iap_product_id' => $product->id,
                    'iap_transaction_id' => $transaction?->id,
                    'source' => IapEntitlement::SOURCE_SUBSCRIPTION,
                    'status' => IapEntitlement::STATUS_ACTIVE,
                    'starts_at' => $subscription->started_at ?? now(),
                    'expires_at' => $effectiveExpiry,
                    'metadata' => ['subscription_id' => $subscription->id],
                ]);
            }

            $entitlement->update([
                'iap_transaction_id' => $transaction?->id ?? $entitlement->iap_transaction_id,
                'status' => IapEntitlement::STATUS_ACTIVE,
                'starts_at' => $entitlement->starts_at ?? $subscription->started_at ?? now(),
                'expires_at' => $effectiveExpiry,
                'revoked_at' => null,
                'metadata' => array_merge($entitlement->metadata ?? [], ['subscription_id' => $subscription->id]),
            ]);

            return $entitlement->fresh();
        });
    }

    public static function recalculate(User $user): void
    {
        DB::transaction(function () use ($user) {
            IapEntitlement::where('user_id', $user->id)
                ->where('status', IapEntitlement::STATUS_ACTIVE)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->update(['status' => IapEntitlement::STATUS_EXPIRED]);

            $subscriptions = $user->iapSubscriptions()->with('product')->get();
            foreach ($subscriptions as $subscription) {
                self::syncFromSubscription($subscription);
            }
        });
    }
}
