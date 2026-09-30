<?php

namespace App\Services\Platform;

use App\Models\Organization\ClinicEdition;
use App\Models\Organization\ClinicFeature;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationSubscription;
use App\Models\Platform\PlatformPlan;
use App\Models\Platform\PlatformPlanVersion;
use App\Services\Workspace\EditionEntitlementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionManagementService
{
    public const REQUIRED_FEATURES = ['CORE', 'WORKFORCE', 'SETTINGS', 'AUDIT'];

    public function __construct(private readonly EditionEntitlementService $entitlements) {}

    public function snapshot(?OrganizationSubscription $subscription): ?array
    {
        return $subscription?->only(['edition_id', 'plan_version_id', 'feature_codes', 'max_clinics', 'starts_at', 'expires_at', 'status', 'source']);
    }

    public function event(?int $organizationId, int $actorId, string $type, ?array $before, ?array $after, string $reason, ?int $sourceId = null): void
    {
        DB::table('platform_subscription_events')->insert([
            'organization_id' => $organizationId, 'actor_id' => $actorId,
            'event_type' => $type, 'source_type' => $organizationId ? 'platform' : 'plan', 'source_id' => $sourceId,
            'before_snapshot' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'after_snapshot' => $after === null ? null : json_encode($after, JSON_UNESCAPED_UNICODE),
            'reason' => $reason, 'created_at' => now(),
        ]);
    }

    public function organizationRow(Organization $organization): array
    {
        $subscription = $organization->subscription;
        $state = $subscription ? $this->entitlements->subscriptionState($subscription) : 'unopened';
        $version = $subscription?->plan_version_id ? PlatformPlanVersion::find($subscription->plan_version_id) : null;

        return [
            'id' => $organization->id, 'name' => $organization->primaryClinic?->name ?? $organization->name,
            'customer_code' => 'CL'.str_pad((string) $organization->id, 6, '0', STR_PAD_LEFT),
            'owner_name' => $organization->owner?->real_name,
            'contact' => $organization->owner?->phone ? substr($organization->owner->phone, 0, 3).'****'.substr($organization->owner->phone, -4) : null,
            'service_status' => $organization->service_status ?: 'active',
            'service_lock_reason' => $organization->service_lock_reason,
            'subscription_state' => $state,
            'plan_name' => $version?->name ?? $subscription?->edition?->name,
            'plan_version' => $version?->version,
            'source' => $subscription?->source,
            'starts_at' => $subscription?->starts_at?->toDateTimeString(),
            'expires_at' => $subscription?->expires_at?->toDateTimeString(),
            'permanent' => $subscription !== null && $subscription->expires_at === null,
            'remaining_days' => $subscription?->expires_at ? max(0, (int) ceil(now()->diffInSeconds($subscription->expires_at, false) / 86400)) : null,
        ];
    }

    public function change(int $organizationId, array $data, int $actorId): void
    {
        DB::transaction(function () use ($organizationId, $data, $actorId) {
            $organization = Organization::query()->lockForUpdate()->findOrFail($organizationId);
            $subscription = OrganizationSubscription::query()->where('organization_id', $organizationId)->lockForUpdate()->first();
            $before = $this->snapshot($subscription);
            $action = $data['action'];
            if (in_array($action, ['renew', 'pause', 'resume', 'adjust', 'switch'], true) && ! $subscription) {
                throw ValidationException::withMessages(['action' => ['该诊所尚未开通套餐']]);
            }
            if ($action === 'renew') {
                if (! $subscription->expires_at) {
                    throw ValidationException::withMessages(['action' => ['永久授权无需续期']]);
                }
                $base = $subscription->expires_at->isFuture() ? $subscription->expires_at->copy() : now();
                $subscription->update([
                    'expires_at' => $base->copy()->addMonthsNoOverflow((int) $data['months']),
                    'starts_at' => $subscription->expires_at->isFuture() ? $subscription->starts_at : now(),
                    'status' => 1, 'source' => 'manual', 'granted_by' => $actorId,
                ]);
            } elseif (in_array($action, ['pause', 'resume'], true)) {
                $subscription->update(['status' => $action === 'pause' ? 0 : 1, 'granted_by' => $actorId]);
            } elseif ($action === 'adjust') {
                $start = isset($data['starts_at']) ? \Carbon\Carbon::parse($data['starts_at']) : ($subscription->starts_at ?? now());
                $expiry = ($data['permanent'] ?? false) ? null : \Carbon\Carbon::parse($data['expires_at']);
                if ($expiry && $expiry->lte($start)) {
                    throw ValidationException::withMessages(['expires_at' => ['到期时间必须晚于生效时间']]);
                }
                $subscription->update(['starts_at' => $start, 'expires_at' => $expiry, 'granted_by' => $actorId]);
            } else {
                if ($action === 'trial' && $subscription && $subscription->source !== 'trial') {
                    throw ValidationException::withMessages(['action' => ['已有正式订阅，不能改为试用']]);
                }
                $plan = PlatformPlan::query()->where('status', 1)->lockForUpdate()->findOrFail($data['plan_id']);
                if ($plan->edition->code !== ClinicEdition::SOLO) {
                    throw ValidationException::withMessages(['plan_id' => ['当前仅支持单店诊所套餐']]);
                }
                $version = $plan->versions()->orderByDesc('version')->firstOrFail();
                if ($action === 'open' && $subscription) {
                    throw ValidationException::withMessages(['action' => ['已有订阅，请使用更换套餐']]);
                }
                $start = isset($data['starts_at']) ? \Carbon\Carbon::parse($data['starts_at']) : now();
                $expiry = ($data['permanent'] ?? false) ? null : $start->copy()->addMonthsNoOverflow($action === 'trial' ? (int) $data['months'] : $version->duration_months);
                if ($action === 'switch' && $subscription) {
                    // Switching plan preserves the paid period; renewal is a separate operation.
                    $start = $subscription->starts_at;
                    $expiry = $subscription->expires_at;
                }
                $subscription = OrganizationSubscription::query()->updateOrCreate(['organization_id' => $organizationId], [
                    'edition_id' => $plan->edition_id, 'plan_version_id' => $version->id,
                    'feature_codes' => $version->feature_codes, 'max_clinics' => $subscription?->max_clinics ?? 1,
                    'starts_at' => $start, 'expires_at' => $expiry, 'status' => $subscription?->status ?? 1,
                    'source' => $action === 'trial' ? 'trial' : 'manual', 'granted_by' => $actorId,
                ]);
            }
            $this->event($organization->id, $actorId, $action, $before, $this->snapshot($subscription->fresh()), $data['reason']);
        });
        $this->entitlements->forget($organizationId);
    }

    public function publishPlan(?int $id, array $data, int $actorId): PlatformPlan
    {
        return DB::transaction(function () use ($id, $data, $actorId) {
            $codes = array_values(array_unique([...self::REQUIRED_FEATURES, ...$data['feature_codes']]));
            $allowed = ClinicFeature::query()->where('status', 1)->where('workspace_type', '!=', 'platform')->where('code', '!=', 'MULTI_CLINIC')->pluck('code')->all();
            if (array_diff($codes, $allowed)) {
                throw ValidationException::withMessages(['feature_codes' => ['包含不存在、停用或不适用于单店诊所的功能']]);
            }
            $plan = $id ? PlatformPlan::query()->lockForUpdate()->findOrFail($id) : new PlatformPlan;
            if ($id && $plan->edition_id !== ClinicEdition::where('code', ClinicEdition::SOLO)->value('id')) {
                throw ValidationException::withMessages(['plan' => ['当前仅维护单店套餐']]);
            }
            $previous = $id ? $plan->versions()->orderByDesc('version')->first() : null;
            $plan->fill([
                'edition_id' => ClinicEdition::where('code', ClinicEdition::SOLO)->value('id'),
                'code' => $id ? $plan->code : $data['code'], 'name' => $data['name'], 'currency' => 'CNY',
                'annual_price_cents' => $data['price_cents'], 'status' => $data['status'],
            ])->save();
            $version = $plan->versions()->create([
                'version' => ($previous?->version ?? 0) + 1, 'name' => $data['name'], 'description' => $data['description'] ?? null,
                'price_cents' => $data['price_cents'], 'duration_months' => $data['duration_months'], 'feature_codes' => $codes,
            ]);
            $fields = ['plan_id', 'version', 'name', 'description', 'price_cents', 'duration_months', 'feature_codes'];
            $this->event(null, $actorId, 'plan_publish', $previous?->only($fields), $version->only($fields), $data['reason'], $plan->id);

            return $plan;
        });
    }

    public function grant(int $organizationId, array $data, int $actorId): void
    {
        DB::transaction(function () use ($organizationId, $data, $actorId) {
            Organization::query()->lockForUpdate()->findOrFail($organizationId);
            if (! OrganizationSubscription::where('organization_id', $organizationId)->exists()) {
                throw ValidationException::withMessages(['feature_code' => ['请先开通诊所订阅']]);
            }
            $feature = ClinicFeature::query()->where('code', $data['feature_code'])->where('status', 1)
                ->where('workspace_type', '!=', 'platform')->where('code', '!=', 'MULTI_CLINIC')->firstOrFail();
            $start = \Carbon\Carbon::parse($data['starts_at'] ?? now());
            $expiry = \Carbon\Carbon::parse($data['expires_at']);
            if ($expiry->lte($start) || $expiry->lte(now())) {
                throw ValidationException::withMessages(['expires_at' => ['授权到期时间必须晚于生效时间和当前时间']]);
            }
            $overlap = DB::table('organization_feature_grants')->where('organization_id', $organizationId)
                ->where('feature_id', $feature->id)->whereNull('revoked_at')->where('starts_at', '<', $expiry)->where('expires_at', '>', $start)->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['feature_code' => ['该功能已有重叠时段的临时授权']]);
            }
            $id = DB::table('organization_feature_grants')->insertGetId([
                'organization_id' => $organizationId, 'feature_id' => $feature->id,
                'starts_at' => $start, 'expires_at' => $expiry, 'reason' => $data['reason'],
                'granted_by' => $actorId, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->event($organizationId, $actorId, 'feature_grant', null, [
                'grant_id' => $id, 'feature_code' => $feature->code, 'starts_at' => $start, 'expires_at' => $expiry,
            ], $data['reason']);
        });
        $this->entitlements->forget($organizationId);
    }

    public function revoke(int $organizationId, int $grantId, string $reason, int $actorId): void
    {
        DB::transaction(function () use ($organizationId, $grantId, $reason, $actorId) {
            Organization::query()->lockForUpdate()->findOrFail($organizationId);
            $grant = DB::table('organization_feature_grants')->where('organization_id', $organizationId)->where('id', $grantId)->lockForUpdate()->first();
            abort_unless($grant, 404);
            if ($grant->revoked_at) {
                throw ValidationException::withMessages(['grant' => ['该授权已撤销']]);
            }
            DB::table('organization_feature_grants')->where('id', $grantId)->update(['revoked_at' => now(), 'updated_at' => now()]);
            $this->event($organizationId, $actorId, 'feature_revoke', ['grant_id' => $grantId, 'feature_id' => $grant->feature_id], ['revoked_at' => now()], $reason);
        });
        $this->entitlements->forget($organizationId);
    }
}
