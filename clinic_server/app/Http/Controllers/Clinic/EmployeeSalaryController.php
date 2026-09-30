<?php

namespace App\Http\Controllers\Clinic;
use App\Http\Controllers\Controller;

use App\Models\Clinic\EmployeeSalary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Workspace\WorkspaceService;
use App\Support\Workspace\WorkspaceContext;

class EmployeeSalaryController extends Controller
{
    private function clinicId(Request $request): int
    {
        $context = app(WorkspaceContext::class);
        $clinicId = (int) $request->input('clinic_id', 0);
        if ($clinicId <= 0) {
            $clinicIds = DB::table('clinic_infos')->where('organization_id', $context->organizationId)
                ->whereNull('deleted_at')->pluck('id');
            if ($clinicIds->count() !== 1) {
                abort(response()->json(['code' => 42210, 'msg' => '请选择诊所', 'data' => null], 422));
            }
            $clinicId = (int) $clinicIds->first();
        }
        app(WorkspaceService::class)->assertClinicBelongsToOrganization($clinicId, $context->organizationId);
        return $clinicId;
    }

    private function assertEmployee(int $userId, int $clinicId): void
    {
        $exists = DB::table('user_clinics')->where('user_id', $userId)->where('clinic_id', $clinicId)
            ->where('status', 1)->whereNull('deleted_at')->exists();
        if (! $exists) {
            abort(response()->json(['code' => 40312, 'msg' => '员工不属于目标诊所', 'data' => null], 403));
        }
    }

    private function salary(int $id, int $clinicId): ?EmployeeSalary
    {
        return EmployeeSalary::query()->where('clinic_id', $clinicId)->find($id);
    }

    /**
     * 获取工资列表
     */
    public function index(Request $request)
    {
        $clinicId = $this->clinicId($request);
        $query = EmployeeSalary::with(['user:id,username,real_name,role_id', 'user.role:id,name'])
            ->whereNull('deleted_at')
            ->where('clinic_id', $clinicId);

        // 筛选条件
        if ($keyword = $request->input('keyword')) {
            $query->whereHas('user', function ($q) use ($keyword) {
                $q->where('real_name', 'like', "%{$keyword}%")
                    ->orWhere('username', 'like', "%{$keyword}%");
            });
        }

        if ($month = $request->input('month')) {
            $query->where('month', $month);
        }

        if ($payStatus = $request->input('pay_status')) {
            $query->where('pay_status', $payStatus);
        }

        $records = $query->orderBy('month', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($request->input('size', 20));

        // 格式化返回数据
        $data = $records->getCollection()->map(function ($item) {
            return [
                'id' => $item->id,
                'user_id' => $item->user_id,
                'employee_name' => $item->user->real_name ?? $item->user->username ?? '未知',
                'role_name' => $item->user->role->name ?? '无角色',
                'month' => $item->month,
                'base_salary' => $item->base_salary,
                'bonus' => $item->bonus,
                'deduction' => $item->deduction,
                'actual_salary' => $item->actual_salary,
                'pay_status' => $item->pay_status,
                'pay_date' => $item->pay_date?->format('Y-m-d'),
                'remark' => $item->remark,
                'created_at' => $item->created_at?->format('Y-m-d H:i:s'),
            ];
        });

        // 统计信息
        $statsQuery = EmployeeSalary::whereNull('deleted_at')->where('clinic_id', $clinicId);
        if ($month) {
            $statsQuery->where('month', $month);
        }

        $totalSalary = (clone $statsQuery)->sum('actual_salary');
        $paidSalary = (clone $statsQuery)->where('pay_status', 'paid')->sum('actual_salary');

        return $this->success('获取工资列表成功', [
            'records' => $data,
            'total' => $records->total(),
            'stats' => [
                'totalEmployees' => $records->total(),
                'totalSalary' => round($totalSalary, 2),
                'paidSalary' => round($paidSalary, 2),
                'unpaidSalary' => round($totalSalary - $paidSalary, 2),
            ]
        ]);
    }

    /**
     * 创建工资记录
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
            'user_id' => 'required|integer|exists:users,id',
            'month' => 'required|string|size:7',
            'base_salary' => 'required|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'deduction' => 'nullable|numeric|min:0',
            'actual_salary' => 'nullable|numeric|min:0',
            'remark' => 'nullable|string|max:500',
        ], [
            'user_id.required' => '请选择员工',
            'user_id.exists' => '员工不存在',
            'month.required' => '请选择工资月份',
            'base_salary.required' => '请输入基本工资',
        ]);

        $clinicId = $this->clinicId($request);
        $this->assertEmployee((int) $validated['user_id'], $clinicId);

        $exists = EmployeeSalary::where('user_id', $validated['user_id'])
            ->where('clinic_id', $clinicId)
            ->where('month', $validated['month'])
            ->whereNull('deleted_at')
            ->exists();

        if ($exists) {
            return $this->error('该员工本月工资记录已存在', [], 422);
        }

        $validated['clinic_id'] = $clinicId;
        $validated['bonus'] = $validated['bonus'] ?? 0;
        $validated['deduction'] = $validated['deduction'] ?? 0;
        $validated['actual_salary'] = $validated['actual_salary'] ??
            ($validated['base_salary'] + $validated['bonus'] - $validated['deduction']);

        $salary = EmployeeSalary::create($validated);

        return $this->success('工资记录创建成功', $salary->toArray(), 201, 201);
    }

    /**
     * 更新工资记录
     */
    public function update(Request $request, int $id)
    {
        $clinicId = $this->clinicId($request);
        $salary = $this->salary($id, $clinicId);
        if (!$salary) {
            return $this->error('工资记录不存在', [], 404);
        }

        if ($salary->pay_status === 'paid') {
            return $this->error('已发放的工资不能修改', [], 422);
        }

        $validated = $request->validate([
            'base_salary' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'deduction' => 'nullable|numeric|min:0',
            'remark' => 'nullable|string|max:500',
        ]);

        $salary->fill($validated);
        $salary->actual_salary = ($salary->base_salary ?? 0) + ($salary->bonus ?? 0) - ($salary->deduction ?? 0);
        $salary->save();

        return $this->success('工资记录更新成功', $salary->toArray());
    }

    /**
     * 发放工资
     */
    public function pay(Request $request, int $id)
    {
        $salary = $this->salary($id, $this->clinicId($request));
        if (!$salary) {
            return $this->error('工资记录不存在', [], 404);
        }

        if ($salary->pay_status === 'paid') {
            return $this->error('该工资已发放', [], 422);
        }

        $salary->pay_status = 'paid';
        $salary->pay_date = now()->toDateString();
        $salary->save();

        return $this->success('工资发放成功', $salary->toArray());
    }

    /**
     * 批量发放
     */
    public function batchPay(Request $request)
    {
        $validated = $request->validate([
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:employee_salaries,id',
        ]);

        $count = EmployeeSalary::where('clinic_id', $this->clinicId($request))
            ->whereIn('id', $validated['ids'])
            ->where('pay_status', 'pending')
            ->update([
                'pay_status' => 'paid',
                'pay_date' => now()->toDateString(),
            ]);

        return $this->success("成功发放 {$count} 条工资记录");
    }

    /**
     * 删除工资记录
     */
    public function destroy(Request $request, int $id)
    {
        $salary = $this->salary($id, $this->clinicId($request));
        if (!$salary) {
            return $this->error('工资记录不存在', [], 404);
        }

        $salary->delete();

        return $this->success('工资记录删除成功');
    }
}
