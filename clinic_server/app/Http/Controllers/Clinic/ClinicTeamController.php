<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\System\User;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class ClinicTeamController extends Controller
{
    private function owner(Request $request, bool $write = false): WorkspaceContext
    {
        $context = app(WorkspaceContext::class);
        abort_unless($context->isClinic() && $context->roleCode === 'DOCTOR_ADMIN', 403);
        abort_if($write && $context->accessMode !== 'read_write', 403, '当前诊所只读');
        $clinic = DB::table('clinic_infos')->where('id', $context->clinicId)
            ->where('principal_id', $request->user()->id)->whereNull('deleted_at');
        if ($write) {
            $clinic->lockForUpdate();
        }
        abort_unless($clinic->first(['id']), 403, '仅本诊所负责人可以管理护士账号');

        return $context;
    }

    private function nurses(WorkspaceContext $context): Builder
    {
        return DB::table('user_clinics as m')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->join('roles as r', 'r.id', '=', 'm.role_id')
            ->where('m.clinic_id', $context->clinicId)
            ->whereNull('m.deleted_at')->whereNull('u.deleted_at')->whereNull('r.deleted_at')
            ->where('r.scope_type', 'clinic')->where('r.code', 'NURSE')->where('r.status', 1)
            ->where(fn ($q) => $q->whereNull('r.clinic_id')->orWhere('r.clinic_id', $context->clinicId))
            ->where(fn ($q) => $q->whereNull('r.organization_id')->orWhere('r.organization_id', $context->organizationId));
    }

    public function show(Request $request): JsonResponse
    {
        $context = $this->owner($request);

        return $this->success('已加载诊所成员', [
            'owner' => $request->user()->only(['real_name', 'username']),
            'nurses' => $this->nurses($context)->orderByDesc('m.status')->orderByDesc('m.id')
                ->get(['m.id', 'm.status', 'u.status as account_status', 'u.real_name', 'u.username']),
            'events' => DB::table('operation_logs')->where('clinic_id', $context->clinicId)
                ->where('perm_code', 'CLINIC_TEAM')->whereNull('deleted_at')->latest('id')
                ->limit(10)->get(['id', 'description', 'operation_time']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $context = $this->owner($request, true);
            $data = $request->validate([
                'real_name' => 'required|string|max:50',
                'username' => 'required|string|alpha_dash:ascii|min:3|max:50|unique:users,username',
                'password' => 'required|string|min:8|max:72',
                'role_id' => 'prohibited', 'clinic_id' => 'prohibited',
            ]);
            abort_if($this->nurses($context)->where('m.status', 1)->exists(), 409, '请先停用原护士的本店权限');
            $roleId = DB::table('roles')->where('scope_type', 'clinic')->where('code', 'NURSE')
                ->whereNull('organization_id')->whereNull('clinic_id')->whereNull('deleted_at')
                ->where('status', 1)->value('id');
            abort_unless($roleId, 409, '护士岗位尚未配置');
            $user = User::create([
                'username' => $data['username'], 'real_name' => $data['real_name'],
                'password' => Hash::make($data['password']), 'creator_id' => $request->user()->id,
                'clinic_id' => $context->clinicId, 'role_id' => $roleId, 'status' => 1,
            ]);
            DB::table('user_clinics')->insert([
                'clinic_id' => $context->clinicId, 'user_id' => $user->id, 'role_id' => $roleId,
                'status' => 1, 'is_primary' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->record($request, $context, '新增护士 '.$user->real_name);

            return $this->success('已创建护士账号');
        });
    }

    public function update(Request $request, int $membership): JsonResponse
    {
        return DB::transaction(function () use ($request, $membership) {
            $context = $this->owner($request, true);
            $data = $request->validate(['enabled' => 'required|boolean']);
            $member = $this->nurses($context)->where('m.id', $membership)
                ->where('m.user_id', '!=', $request->user()->id)->lockForUpdate()
                ->first(['m.status', 'u.real_name', 'u.status as account_status']);
            abort_unless($member, 404);
            $status = (int) $data['enabled'];
            if ((int) $member->status === $status) {
                return $this->success('权限未变化');
            }
            if ($status) {
                abort_unless($member->account_status, 409, '该账号已停用');
                abort_if($this->nurses($context)->where('m.status', 1)->exists(), 409, '本店已有在岗护士');
            }
            DB::table('user_clinics')->where('clinic_id', $context->clinicId)->where('id', $membership)
                ->update(['status' => $status, 'updated_at' => now()]);
            $this->record($request, $context, ($status ? '恢复' : '停用').'护士 '.$member->real_name.' 的本店权限');

            return $this->success('护士权限已更新');
        });
    }

    private function record(Request $request, WorkspaceContext $context, string $action): void
    {
        DB::table('operation_logs')->insert([
            'user_id' => $request->user()->id, 'clinic_id' => $context->clinicId,
            'workspace_type' => 'clinic', 'workspace_id' => $context->id,
            'organization_id' => $context->organizationId, 'context_role_code' => $context->roleCode,
            'type' => 'update', 'perm_code' => 'CLINIC_TEAM', 'ip' => $request->ip(),
            'description' => $request->user()->real_name.' · '.$action,
            'operation_time' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
