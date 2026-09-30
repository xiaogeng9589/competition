<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrganizationSubscriptionRequest;
use App\Models\Organization\ClinicEdition;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationSubscription;
use App\Services\Workspace\EditionEntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationController extends Controller
{
    public function __construct(private readonly EditionEntitlementService $entitlements) {}

    public function index(Request $request): JsonResponse
    {
        $organizations = Organization::query()
            ->with(['owner:id,real_name,phone', 'primaryClinic:id,name', 'subscription.edition:id,code,name'])
            ->withCount('clinics')
            ->when($request->input('keyword'), fn ($query, $keyword) => $query->where('name', 'like', '%'.$keyword.'%'))
            ->orderByDesc('id')
            ->paginate((int) $request->input('size', 20));

        $organizations->getCollection()->each(fn ($organization) => $this->maskContact($organization));

        return $this->paginateData($organizations, '获取诊所组织列表成功');
    }

    public function subscription(int $id): JsonResponse
    {
        $organization = Organization::query()
            ->with(['owner:id,real_name,phone', 'clinics:id,organization_id,name', 'primaryClinic:id,name', 'subscription.edition.features'])
            ->findOrFail($id);
        $this->maskContact($organization);

        return $this->success('获取版本授权成功', [
            'organization' => $organization,
            ...$this->entitlements->snapshot($organization->id),
            'editions' => ClinicEdition::query()->where('status', 1)->orderBy('id')->get(['id', 'code', 'name', 'default_max_clinics']),
        ]);
    }

    public function updateSubscription(UpdateOrganizationSubscriptionRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();
        $organization = Organization::query()->findOrFail($id);
        $edition = ClinicEdition::query()->where('code', $validated['edition_code'])->where('status', 1)->firstOrFail();
        $belongs = $organization->clinics()->whereKey($validated['primary_clinic_id'])->exists();
        if (! $belongs) {
            throw ValidationException::withMessages(['primary_clinic_id' => ['主门店不属于该诊所组织']]);
        }

        $maxClinics = $edition->code === ClinicEdition::SOLO ? 1 : max(2, (int) $validated['max_clinics']);
        $clinicCount = $organization->clinics()->count();
        if ($edition->code === ClinicEdition::MULTI_CLINIC && $maxClinics < $clinicCount) {
            throw ValidationException::withMessages([
                'max_clinics' => ["门店额度不能小于当前已有门店数 {$clinicCount}"],
            ]);
        }
        DB::transaction(function () use ($request, $organization, $edition, $validated, $maxClinics) {
            $management = app(\App\Services\Platform\SubscriptionManagementService::class);
            $before = $management->snapshot($organization->subscription);
            OrganizationSubscription::query()->updateOrCreate(
                ['organization_id' => $organization->id],
                [
                    'edition_id' => $edition->id,
                    'plan_version_id' => null,
                    'feature_codes' => $edition->features->where('status', 1)->where('workspace_type', '!=', 'platform')->pluck('code')->all(),
                    'max_clinics' => $maxClinics,
                    'starts_at' => $validated['starts_at'] ?? now(),
                    'expires_at' => $validated['expires_at'] ?? null,
                    'status' => 1,
                    'source' => 'manual',
                    'granted_by' => $request->user('sanctum')->id,
                ]
            );
            $organization->update([
                'primary_clinic_id' => $validated['primary_clinic_id'],
                'max_clinics' => $maxClinics,
            ]);
            DB::table('platform_subscription_events')->insert([
                'organization_id' => $organization->id,
                'actor_id' => $request->user('sanctum')->id,
                'event_type' => 'manual_grant',
                'source_type' => 'platform',
                'source_id' => null,
                'before_snapshot' => $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
                'after_snapshot' => json_encode($management->snapshot(OrganizationSubscription::query()->where('organization_id', $organization->id)->firstOrFail()), JSON_UNESCAPED_UNICODE),
                'reason' => $validated['reason'],
                'created_at' => now(),
            ]);
        });
        $this->entitlements->forget($organization->id);

        return $this->success('诊所版本授权已更新', [
            ...$this->entitlements->snapshot($organization->id),
            'organization' => $organization->fresh(['primaryClinic:id,name', 'subscription.edition']),
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'service_status' => ['required', 'in:active,read_only'],
            'reason' => ['required', 'string', 'max:500', 'not_regex:/^\s*$/u'],
        ]);
        $organization = Organization::query()->findOrFail($id);
        DB::transaction(function () use ($organization, $validated, $request) {
            $organization = Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $before = $organization->only(['service_status', 'service_lock_reason']);
            $organization->update([
                'service_status' => $validated['service_status'],
                'service_lock_reason' => $validated['service_status'] === 'read_only' ? $validated['reason'] : null,
                'service_locked_at' => $validated['service_status'] === 'read_only' ? now() : null,
                'service_locked_by' => $validated['service_status'] === 'read_only' ? $request->user('sanctum')->id : null,
            ]);
            app(\App\Services\Platform\SubscriptionManagementService::class)->event(
                $organization->id, $request->user('sanctum')->id, 'service_status', $before,
                $organization->only(['service_status', 'service_lock_reason']), $validated['reason']
            );
        });
        $this->entitlements->forget($id);

        return $this->success($validated['service_status'] === 'active' ? '组织服务已恢复' : '组织已切换为只读', [
            'organization' => $organization->fresh(),
        ]);
    }

    private function maskContact(Organization $organization): void
    {
        if ($organization->owner?->phone) {
            $phone = $organization->owner->phone;
            $organization->owner->phone = substr($phone, 0, 3).'****'.substr($phone, -4);
        }
    }
}
