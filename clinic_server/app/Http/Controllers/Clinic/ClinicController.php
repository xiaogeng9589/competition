<?php

namespace App\Http\Controllers\Clinic;

use App\Filters\DepartmentIndexFilter;
use App\Filters\IndexFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\DepartmentBindDoctorsRequest;
use App\Http\Requests\DepartmentDestroyRequest;
use App\Http\Requests\DepartmentIndexRequest;
use App\Http\Requests\DepartmentStoreRequest;
use App\Http\Requests\DepartmentUpdateRequest;
use App\Http\Requests\IndexRequest;
use App\Http\Requests\StoreRequest;
use App\Http\Requests\UpdateRequest;
use App\Models\Clinic\ClinicDepartment;
use App\Models\Clinic\ClinicInfo;
use App\Models\Clinic\DeptDoctorRelation;
use App\Models\System\User;
use Illuminate\Http\Request;
use App\Services\Workspace\WorkspaceService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Support\Facades\DB;

class ClinicController extends Controller
{
    /**
     * 获取所有诊所信息列表
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(IndexRequest $request)
    {
        // 使用过滤器查询诊所列表
        $context = app(WorkspaceContext::class);
        $baseQuery = ClinicInfo::query()->where('organization_id', $context->organizationId);
        $query = ClinicInfo::filter(new IndexFilter($baseQuery, $request->all()));

        // 分页查询，并计算角色数量和患者数量
        $clinics = $query->with('principal:id,username,real_name')
            ->orderBy('id', 'desc')
            ->paginate($request->input('size', 20));

        // 计算每个诊所的角色数量和患者数量
        $clinics->getCollection()->transform(function ($clinic) {
            // 角色数量：通过诊所关联的用户获取不同角色的数量
            $roleCount = DB::table('user_clinics')->where('clinic_id', $clinic->id)->where('status', 1)->whereNull('deleted_at')->distinct()->count('role_id');

            // 患者数量
            $patientCount = $clinic->patients()->count();

            // 添加计算字段
            $clinic->role_count = $roleCount;
            $clinic->patient_count = $patientCount;

            return $clinic;
        });

        return $this->paginateData($clinics, '获取诊所列表成功');
    }

    /**
     * 创建新诊所
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreRequest $request)
    {
        return response()->json([
            'code' => 40320,
            'msg' => '当前项目为单店版本，不支持新增门店',
            'data' => null,
        ], 403);
    }

    /**
     * 更新诊所信息
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateRequest $request, int $id)
    {
        // 查找诊所
        $clinic = ClinicInfo::query()
            ->where('organization_id', app(WorkspaceContext::class)->organizationId)
            ->find($id);
        if (! $clinic) {
            return $this->error('诊所不存在', [], 404);
        }

        // 获取验证后的数据（只包含前端传入的字段）
        $validated = $request->validated();
        foreach (['license', 'license_image', 'license_expire_date'] as $field) {
            if (array_key_exists($field, $validated) && $validated[$field] !== $clinic->getRawOriginal($field)) {
                throw \Illuminate\Validation\ValidationException::withMessages([$field => '营业执照由平台管理员录入并审核，门店不可修改']);
            }
        }

        // 过滤掉值为 null 的字段（除非是 principal_id，它可以被设置为 null）
        $updateData = [];
        foreach ($validated as $key => $value) {
            // principal_id 和 hours 允许设置为 null
            if (in_array($key, ['principal_id', 'hours'])) {
                $updateData[$key] = $value;
            } elseif ($value !== null) {
                $updateData[$key] = $value;
            }
        }

        // 如果没有需要更新的数据
        if (empty($updateData)) {
            return $this->error('没有需要更新的数据', [], 400);
        }

        // 更新诊所信息
        $clinic->update($updateData);

        return $this->success('诊所信息更新成功', [
            'clinic' => $clinic->load('principal:id,username,real_name'),
        ]);
    }

    /**
     * 获取单个诊所详情
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, int $id)
    {
        // 查找诊所
        $clinic = ClinicInfo::with('principal:id,username,real_name')
            ->where('organization_id', app(WorkspaceContext::class)->organizationId)
            ->find($id);
        if (! $clinic) {
            return $this->error('诊所不存在', [], 404);
        }

        // 计算角色数量和患者数量
        $roleCount = DB::table('user_clinics')->where('clinic_id', $clinic->id)->where('status', 1)->whereNull('deleted_at')->distinct()->count('role_id');

        $patientCount = $clinic->patients()->count();

        // 使用模型的toArray()方法，并添加计算字段
        $clinicData = $clinic->toArray();
        $clinicData['role_count'] = $roleCount;
        $clinicData['patient_count'] = $patientCount;

        return $this->success('获取诊所详情成功', [
            'clinic' => $clinicData,
        ]);
    }

    /**
     * 创建科室
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function departmentStore(DepartmentStoreRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 检查权限：诊所管理员只能操作自己的诊所
        if (! $this->canAccessDepartmentClinic((int) $validated['clinic_id'])) {
            return $this->error('无权限创建科室', [], 403);
        }

        // 创建科室
        $department = ClinicDepartment::create([
            'clinic_id' => $validated['clinic_id'],
            'name' => $validated['name'],
            'leader_id' => $validated['leader_id'] ?? null,
            'description' => $validated['description'] ?? '',
            'sort' => $validated['sort'] ?? 0,
            'status' => $validated['status'] ?? 1,
        ]);

        return $this->created('科室创建成功', [
            'department' => $department->load('leader:id,username,real_name'),
        ]);
    }

    /**
     * 更新科室信息
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function departmentUpdate(DepartmentUpdateRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找科室
        $department = ClinicDepartment::find($id);
        if (! $department) {
            return $this->error('科室不存在', [], 404);
        }

        // 检查权限：诊所管理员只能操作自己的诊所
        if (! $this->canAccessDepartmentClinic((int) $department->clinic_id)) {
            return $this->error('无权限更新科室', [], 403);
        }

        // 获取验证后的数据
        $validated = $request->validated();

        // 过滤更新数据：leader_id、description、sort、status 允许为 null
        $updateData = [];
        $nullableFields = ['leader_id', 'description', 'sort', 'status'];
        foreach ($validated as $key => $value) {
            if (in_array($key, $nullableFields)) {
                $updateData[$key] = $value;
            } elseif ($value !== null) {
                $updateData[$key] = $value;
            }
        }

        if (empty($updateData)) {
            return $this->error('没有需要更新的数据', [], 400);
        }

        // 更新科室信息
        $department->update($updateData);

        return $this->success('科室信息更新成功', [
            'department' => $department->load('leader:id,username,real_name'),
        ]);
    }

    /**
     * 删除科室
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function departmentDestroy(DepartmentDestroyRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找科室
        $department = ClinicDepartment::find($id);
        if (! $department) {
            return $this->error('科室不存在', [], 404);
        }

        // 检查权限：诊所管理员只能操作自己的诊所
        if (! $this->canAccessDepartmentClinic((int) $department->clinic_id)) {
            return $this->error('无权限删除科室', [], 403);
        }

        // 检查科室是否有关联医生
        $doctorCount = $department->doctorRelations()->count();
        if ($doctorCount > 0) {
            return $this->error('科室下有关联医生，无法删除', [], 400);
        }

        // 删除科室
        $department->delete();

        return $this->success('科室删除成功');
    }

    /**
     * 绑定医生到科室
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function departmentBindDoctors(DepartmentBindDoctorsRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找科室
        $department = ClinicDepartment::find($id);
        if (! $department) {
            return $this->error('科室不存在', [], 404);
        }

        // 检查权限：诊所管理员只能操作自己的诊所
        if (! $this->canAccessDepartmentClinic((int) $department->clinic_id)) {
            return $this->error('无权限绑定医生', [], 403);
        }

        // 获取验证后的数据
        $validated = $request->validated();

        // 检查医生是否属于当前诊所
        $doctorCount = User::whereIn('id', $validated['doctor_ids'])
            ->whereHas('clinics', fn ($query) => $query->where('clinic_infos.id', $department->clinic_id))
            ->count();

        if ($doctorCount != count($validated['doctor_ids'])) {
            return $this->error('部分医生不属于当前诊所或不是医生角色', [], 400);
        }

        // 先删除现有绑定
        DeptDoctorRelation::where('dept_id', $id)->delete();

        // 绑定新医生
        $relations = [];
        foreach ($validated['doctor_ids'] as $doctorId) {
            $relations[] = new DeptDoctorRelation([
                'dept_id' => $id,
                'doctor_id' => $doctorId,
                'is_primary' => 0,
            ]);
        }

        $department->doctorRelations()->saveMany($relations);

        return $this->success('医生绑定成功', [
            'department_id' => $id,
            'doctor_ids' => $validated['doctor_ids'],
        ]);
    }

    /**
     * 获取科室列表
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function departmentIndex(DepartmentIndexRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 构建查询，使用过滤器
        $query = ClinicDepartment::filter(new DepartmentIndexFilter(ClinicDepartment::query(), $request->all()))
            ->with(['clinic:id,name', 'leader:id,username,real_name']);

        // 非超级管理员只能查看自己诊所的科室
        $organizationId = app(WorkspaceContext::class)->organizationId;
        $context = app(WorkspaceContext::class);
        if ($context->isClinic()) {
            $query->where('clinic_id', $context->clinicId);
        } else {
            $query->whereHas('clinic', fn ($clinicQuery) => $clinicQuery->where('organization_id', $organizationId));
        }

        // 分页查询
        $departments = $query->orderBy('sort', 'asc')
            ->orderBy('id', 'desc')
            ->paginate($request->input('size', 20));

        // 添加医生数量
        $departments->getCollection()->transform(function ($dept) {
            $dept->doctor_count = $dept->doctorRelations()->count();

            return $dept;
        });

        return $this->paginateData($departments, '获取科室列表成功');
    }

    /**
     * 获取科室下的医生列表
     */
    public function departmentDoctors(Request $request, int $id)
    {
        $user = $request->user('sanctum');

        $department = ClinicDepartment::find($id);
        if (! $department) {
            return $this->error('科室不存在', [], 404);
        }

        if (! $this->canAccessDepartmentClinic((int) $department->clinic_id)) {
            return $this->error('无权限查看该科室医生', [], 403);
        }

        $doctors = User::whereIn('id', function ($query) use ($id) {
            $query->select('doctor_id')
                ->from('dept_doctor_relations')
                ->where('dept_id', $id)
                ->whereNull('deleted_at');
        })
            ->whereNull('deleted_at')
            ->select('id', 'real_name', 'username', 'phone')
            ->get();

        return $this->success('获取科室医生成功', ['list' => $doctors]);
    }

    private function canAccessDepartmentClinic(int $clinicId): bool
    {
        $context = app(WorkspaceContext::class);

        if ($context->isClinic()) {
            return $context->clinicId === $clinicId;
        }

        return app(WorkspaceService::class)
            ->assertClinicBelongsToOrganization($clinicId, $context->organizationId) !== null;
    }
}
