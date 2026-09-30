<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Organization\OrganizationMember;
use App\Models\System\Role;
use App\Models\System\User;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrganizationMemberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $members = OrganizationMember::query()
            ->with(['user:id,username,real_name,phone,status', 'role:id,name,code'])
            ->where('organization_id', app(WorkspaceContext::class)->organizationId)
            ->orderByRaw("FIELD(role_code, 'ORG_OWNER', 'ORG_ADMIN')")
            ->orderBy('id')
            ->get();

        return $this->success('获取总部成员成功', ['list' => $members]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);
        $organizationId = app(WorkspaceContext::class)->organizationId;

        $member = DB::transaction(function () use ($organizationId, $validated) {
            $user = User::query()
                ->whereKey($validated['user_id'])
                ->where('status', 1)
                ->whereHas('clinics', fn ($query) => $query->where('clinic_infos.organization_id', $organizationId))
                ->firstOrFail();
            $role = Role::query()->where('organization_id', $organizationId)->where('code', 'ORG_ADMIN')->firstOrFail();
            $member = OrganizationMember::withTrashed()->firstOrNew([
                'organization_id' => $organizationId,
                'user_id' => $user->id,
            ]);
            $member->fill(['role_id' => $role->id, 'role_code' => 'ORG_ADMIN', 'status' => 1]);
            $member->deleted_at = null;
            $member->save();

            return $member->load(['user:id,username,real_name,phone,status', 'role:id,name,code']);
        });

        return $this->created('总部管理员添加成功', ['member' => $member]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', 'integer', 'in:0,1']]);
        $organizationId = app(WorkspaceContext::class)->organizationId;

        $member = DB::transaction(function () use ($organizationId, $id, $validated) {
            $member = OrganizationMember::query()
                ->where('organization_id', $organizationId)
                ->lockForUpdate()
                ->findOrFail($id);

            if ((int) $validated['status'] === 0 && in_array($member->role_code, ['ORG_OWNER', 'ORG_ADMIN'], true)) {
                $activeManagers = OrganizationMember::query()
                    ->join('users', 'users.id', '=', 'organization_members.user_id')
                    ->where('organization_members.organization_id', $organizationId)
                    ->where('organization_members.status', 1)
                    ->whereIn('organization_members.role_code', ['ORG_OWNER', 'ORG_ADMIN'])
                    ->where('users.status', 1)
                    ->whereNull('users.deleted_at')
                    ->lockForUpdate()
                    ->count();

                if ($activeManagers <= 1) {
                    abort(response()->json([
                        'code' => 40910,
                        'msg' => '最后一个有效总部负责人或管理员不能停用',
                        'data' => null,
                    ], 409));
                }
            }

            $member->update(['status' => (int) $validated['status']]);

            return $member;
        });

        return $this->success('总部成员状态更新成功', ['member' => $member]);
    }

    public function transferOwner(Request $request): JsonResponse
    {
        if (app(WorkspaceContext::class)->roleCode !== 'ORG_OWNER') {
            return $this->error('只有当前负责人可以转移负责人身份', [], 40313, 403);
        }

        $validated = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $organizationId = app(WorkspaceContext::class)->organizationId;

        $target = DB::transaction(function () use ($organizationId, $validated) {
            $currentOwner = OrganizationMember::query()
                ->where('organization_id', $organizationId)
                ->where('role_code', 'ORG_OWNER')
                ->where('status', 1)
                ->lockForUpdate()
                ->firstOrFail();
            $target = OrganizationMember::query()
                ->where('organization_id', $organizationId)
                ->where('user_id', $validated['user_id'])
                ->where('status', 1)
                ->whereHas('user', fn ($query) => $query->where('status', 1))
                ->lockForUpdate()
                ->firstOrFail();

            if ($target->id === $currentOwner->id) {
                return $target;
            }

            $ownerRoleId = Role::query()->where('organization_id', $organizationId)->where('code', 'ORG_OWNER')->value('id');
            $adminRoleId = Role::query()->where('organization_id', $organizationId)->where('code', 'ORG_ADMIN')->value('id');

            $currentOwner->update(['role_id' => $adminRoleId, 'role_code' => 'ORG_ADMIN']);
            $target->update(['role_id' => $ownerRoleId, 'role_code' => 'ORG_OWNER']);
            DB::table('organizations')->where('id', $organizationId)->update([
                'owner_user_id' => $target->user_id,
                'updated_at' => now(),
            ]);

            return $target->fresh(['user:id,username,real_name,phone,status', 'role:id,name,code']);
        });

        return $this->success('负责人身份已转移', ['member' => $target]);
    }
}
