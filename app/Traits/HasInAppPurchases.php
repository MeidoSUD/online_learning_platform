<?php

namespace App\Traits;

use App\Models\Iap\IapConsumableBalance;
use App\Models\Iap\IapEntitlement;
use App\Models\Iap\IapOrder;
use App\Models\Iap\IapSubscription;
use App\Models\Iap\IapTransaction;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasInAppPurchases
{
    public function iapOrders(): HasMany
    {
        return $this->hasMany(IapOrder::class, 'user_id');
    }

    public function iapTransactions(): HasMany
    {
        return $this->hasMany(IapTransaction::class, 'user_id');
    }

    public function iapSubscriptions(): HasMany
    {
        return $this->hasMany(IapSubscription::class, 'user_id');
    }

    public function iapEntitlements(): HasMany
    {
        return $this->hasMany(IapEntitlement::class, 'user_id');
    }

    public function iapConsumableBalances(): HasMany
    {
        return $this->hasMany(IapConsumableBalance::class, 'user_id');
    }

    public function userHasEntitlement(string $entitlementCode): bool
    {
        return $this->iapEntitlements()
            ->where('entitlement_code', $entitlementCode)
            ->where('status', IapEntitlement::STATUS_ACTIVE)
            ->whereNull('revoked_at')
            ->where(function ($query) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }

    public function userHasActiveSubscription(?string $productCode = null): bool
    {
        $query = $this->iapSubscriptions()
            ->whereIn('status', [
                IapSubscription::STATUS_ACTIVE,
                IapSubscription::STATUS_TRIALING,
                IapSubscription::STATUS_IN_GRACE_PERIOD,
                IapSubscription::STATUS_CANCELED,
                IapSubscription::STATUS_BILLING_RETRY,
            ])
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->where('status', '!=', IapSubscription::STATUS_IN_GRACE_PERIOD)
                        ->where(function ($exp) {
                            $exp->whereNull('expires_at')->orWhere('expires_at', '>', now());
                        });
                })->orWhere(function ($sub) {
                    $sub->where('status', IapSubscription::STATUS_IN_GRACE_PERIOD)
                        ->where(function ($grace) {
                            $grace->whereNull('grace_period_expires_at')->orWhere('grace_period_expires_at', '>', now());
                        });
                });
            });

        if ($productCode !== null) {
            $query->whereHas('product', fn ($q) => $q->where('code', $productCode));
        }

        return $query->exists();
    }

    public function userHasProductAccess(string $productCode): bool
    {
        $hasEntitlement = $this->iapEntitlements()
            ->where('status', IapEntitlement::STATUS_ACTIVE)
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereHas('product', fn ($q) => $q->where('code', $productCode))
            ->exists();

        return $hasEntitlement || $this->userHasActiveSubscription($productCode);
    }

    public function userHasCredits(string $balanceCode, int $required = 1): bool
    {
        if ($required <= 0) {
            return true;
        }

        return $this->iapConsumableBalances()
            ->where('balance_code', $balanceCode)
            ->where('balance', '>=', $required)
            ->exists();
    }
}
