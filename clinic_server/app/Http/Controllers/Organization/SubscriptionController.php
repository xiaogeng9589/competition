<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Organization\ClinicEdition;
use App\Models\Organization\Organization;
use App\Services\Workspace\EditionEntitlementService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SubscriptionController extends Controller
{
    public function __construct(private readonly EditionEntitlementService $entitlements) {}

    public function show(): JsonResponse
    {
        $organization = Organization::query()
            ->with(['primaryClinic:id,name', 'clinics:id,organization_id,name'])
            ->findOrFail(app(WorkspaceContext::class)->organizationId);

        return $this->success('获取当前诊所版本成功', [
            'organization' => $organization,
            ...$this->entitlements->snapshot($organization->id),
        ]);
    }

    public function updatePrimaryClinic(Request $request): JsonResponse
    {
        $validated = $request->validate(['primary_clinic_id' => ['required', 'integer', 'exists:clinic_infos,id,deleted_at,NULL']]);
        $context = app(WorkspaceContext::class);
        if ($context->roleCode !== 'ORG_OWNER') {
            return $this->error('只有负责人可以设置主门店', [], 40313, 403);
        }
        $organization = Organization::query()->findOrFail($context->organizationId);
        if (! $organization->clinics()->whereKey($validated['primary_clinic_id'])->exists()) {
            throw ValidationException::withMessages(['primary_clinic_id' => ['主门店不属于当前诊所组织']]);
        }
        if ($this->entitlements->snapshot($organization->id)['edition']['code'] !== ClinicEdition::MULTI_CLINIC) {
            return $this->error('当前版本不可变更主门店，请联系超级管理员', [], 40320, 403);
        }
        $organization->update(['primary_clinic_id' => $validated['primary_clinic_id']]);

        return $this->success('主门店设置成功', ['organization' => $organization->fresh('primaryClinic:id,name')]);
    }
}
