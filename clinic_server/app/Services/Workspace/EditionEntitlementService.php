<?php

namespace App\Services\Workspace;

use App\Exceptions\WorkspaceAccessException;
use App\Models\Organization\ClinicEdition;
use App\Models\Organization\ClinicFeature;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationSubscription;
use Illuminate\Support\Facades\DB;

class EditionEntitlementService
{
    /** @var array<int, OrganizationSubscription> */
    private array $subscriptions = [];

    /** @var array<int, ClinicEdition> */
    private array $effectiveEditions = [];

    /** @var array<int, array{edition: array, enabled_features: array}> */
    private array $snapshots = [];

    /** @var array<int, array{primary_clinic_id: int, has_multiple_clinics: bool, service_status: string, service_lock_reason: ?string}> */
    private array $accessPolicies = [];

    public function subscription(int $organizationId): OrganizationSubscription
    {
        return $this->subscriptions[$organizationId] ??= OrganizationSubscription::query()
            ->with('edition.features')
            ->where('organization_id', $organizationId)
            ->firstOrFail();
    }

    public function effectiveEdition(OrganizationSubscription $subscription): ClinicEdition
    {
        $subscriptionId = (int) $subscription->getKey();
        if (isset($this->effectiveEditions[$subscriptionId])) {
            return $this->effectiveEditions[$subscriptionId];
        }

        return $this->effectiveEditions[$subscriptionId] = $this->isActive($subscription)
            ? $subscription->edition
            : ClinicEdition::query()->with('features')->where('code', ClinicEdition::SOLO)->firstOrFail();
    }

    public function isActive(OrganizationSubscription $subscription): bool
    {
        return (int) $subscription->status === 1
            && (! $subscription->starts_at || $subscription->starts_at->lte(now()))
            && (! $subscription->expires_at || $subscription->expires_at->isFuture());
    }

    public function enabledFeatureIds(int $organizationId): array
    {
        return ClinicFeature::query()->where('status', 1)->whereIn('code', $this->enabledFeatureCodes($organizationId))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function enabledFeatureCodes(int $organizationId): array
    {
        $subscription = $this->subscription($organizationId);
        // Keep purchased permissions available for read-only historical access after expiry.
        $codes = $subscription->feature_codes ?? $subscription->edition->features->pluck('code')->all();
        $grants = DB::table('organization_feature_grants')->join('clinic_features', 'clinic_features.id', '=', 'feature_id')
            ->where('organization_id', $organizationId)->whereNull('revoked_at')
            ->where('starts_at', '<=', now())->where('expires_at', '>', now())->pluck('code')->all();

        return ClinicFeature::query()->where('status', 1)->where('workspace_type', '!=', 'platform')
            ->whereIn('code', array_unique(['CORE', 'WORKFORCE', 'SETTINGS', 'AUDIT', ...$codes, ...$grants]))->pluck('code')->all();
    }

    public function subscriptionState(OrganizationSubscription $subscription): string
    {
        if ((int) $subscription->status !== 1) {
            return 'paused';
        }
        if ($subscription->starts_at?->isFuture()) {
            return 'scheduled';
        }
        if ($subscription->expires_at && ! $subscription->expires_at->isFuture()) {
            return 'expired';
        }

        return $subscription->source === 'trial' ? 'trial' : 'active';
    }

    public function forget(int $organizationId): void
    {
        $subscriptionId = ($this->subscriptions[$organizationId] ?? null)?->id;
        unset($this->subscriptions[$organizationId], $this->snapshots[$organizationId], $this->accessPolicies[$organizationId]);
        if ($subscriptionId) {
            unset($this->effectiveEditions[$subscriptionId]);
        }
    }

    public function accessMode(int $organizationId, ?int $clinicId): array
    {
        $subscription = $this->subscription($organizationId);
        $effectiveEdition = $this->effectiveEdition($subscription);
        $policy = $this->accessPolicies[$organizationId] ??= $this->loadAccessPolicy($organizationId);

        if ($policy['service_status'] === 'read_only') {
            return [
                'access_mode' => 'read_only',
                'lock_reason' => $policy['service_lock_reason'] ?: 'organization_suspended',
            ];
        }

        if (! $this->isActive($subscription)) {
            $reason = match ($this->subscriptionState($subscription)) {
                'paused' => 'subscription_paused',
                'scheduled' => 'subscription_scheduled',
                default => 'subscription_expired',
            };

            return ['access_mode' => 'read_only', 'lock_reason' => $reason];
        }

        if (! $clinicId) {
            return ['access_mode' => 'read_write', 'lock_reason' => null];
        }

        $isRestricted = $policy['has_multiple_clinics']
            && $effectiveEdition->code === ClinicEdition::SOLO
            && $policy['primary_clinic_id'] !== $clinicId;

        return $isRestricted
            ? ['access_mode' => 'read_only', 'lock_reason' => $this->isActive($subscription) ? 'edition_downgraded' : 'subscription_expired']
            : ['access_mode' => 'read_write', 'lock_reason' => null];
    }

    public function assertClinicWritable(int $organizationId, int $clinicId): void
    {
        if ($this->accessMode($organizationId, $clinicId)['access_mode'] === 'read_only') {
            throw new WorkspaceAccessException('当前版本下该门店仅允许查看，请联系超级管理员续期或调整主门店', 40320, 403);
        }
    }

    public function snapshot(int $organizationId): array
    {
        if (isset($this->snapshots[$organizationId])) {
            return $this->snapshots[$organizationId];
        }

        $subscription = $this->subscription($organizationId);
        $effectiveEdition = $this->effectiveEdition($subscription);

        return $this->snapshots[$organizationId] = [
            'edition' => [
                'code' => $effectiveEdition->code,
                'name' => $effectiveEdition->name,
                'configured_code' => $subscription->edition->code,
                'configured_name' => $subscription->edition->name,
                'max_clinics' => (int) $subscription->max_clinics,
                'starts_at' => $subscription->starts_at?->toDateTimeString(),
                'expires_at' => $subscription->expires_at?->toDateTimeString(),
                'status' => $this->subscriptionState($subscription),
            ],
            'enabled_features' => $this->enabledFeatureCodes($organizationId),
        ];
    }

    /**
     * @return array{primary_clinic_id: int, has_multiple_clinics: bool, service_status: string, service_lock_reason: ?string}
     */
    private function loadAccessPolicy(int $organizationId): array
    {
        $organization = Organization::query()->findOrFail($organizationId);

        return [
            'primary_clinic_id' => (int) $organization->primary_clinic_id,
            'has_multiple_clinics' => $organization->clinics()->count() > 1,
            'service_status' => (string) ($organization->service_status ?: 'active'),
            'service_lock_reason' => $organization->service_lock_reason,
        ];
    }
}
