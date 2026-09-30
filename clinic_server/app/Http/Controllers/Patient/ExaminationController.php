<?php

namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;

use App\Models\Patient\ExaminationOrder;
use App\Models\Patient\ExaminationResult;
use App\Models\Patient\PatientInfo;
use App\Models\Patient\PatientVisitRecord;
use App\Http\Requests\CreateExaminationRequest;
use App\Http\Requests\GetExaminationsRequest;
use App\Http\Requests\GetPatientExaminationsRequest;
use App\Http\Requests\CreateExaminationResultRequest;
use App\Http\Requests\AuditExaminationResultRequest;
use App\Filters\GetExaminationsFilter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ExaminationController extends Controller
{
    /**
     * 开具检查单
     * @param CreateExaminationRequest $request
     * @return JsonResponse
     */
    public function createExamination(CreateExaminationRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 验证就诊记录
        $visit = PatientVisitRecord::find($validated['visit_id']);
        if (!$visit) {
            return $this->error('就诊记录不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $visit->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的检查单', [], 403);
        }

        // 创建检查单
        $examination = ExaminationOrder::create([
            'clinic_id' => $visit->clinic_id,
            'visit_id' => $validated['visit_id'],
            'patient_id' => $visit->patient_id,
            'doctor_id' => $user->id,
            'type' => $validated['type'],
            'part' => $validated['part'] ?? null,
            'requirement' => $validated['requirement'] ?? null,
            'fee' => $validated['fee'],
            'status' => 1 // 默认未执行
        ]);

        // 加载关联数据
        $examination->load(['clinic', 'visit', 'patient', 'doctor']);

        return $this->created('检查单开具成功', $examination->toArray());
    }

    /**
     * 获取检查列表（支持多条件筛选）
     * @param GetExaminationsRequest $request
     * @return JsonResponse
     */
    public function getExaminations(GetExaminationsRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 使用过滤器构建查询
        $query = ExaminationOrder::filter(new GetExaminationsFilter(ExaminationOrder::query(), $request->all()))
            ->with(['clinic', 'patient', 'doctor', 'visit', 'results']);

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 分页查询
        $examinations = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($examinations, '检查列表获取成功');
    }

    /**
     * 获取检查单详情
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function getExaminationDetail(Request $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找检查单
        $examination = ExaminationOrder::with(['clinic', 'visit', 'patient', 'doctor', 'results'])
            ->find($id);

        if (!$examination) {
            return $this->error('检查单不存在', [], 404);
        }

        // 验证权限
        if (!$user->isSuperAdmin() && $examination->clinic_id !== $user->clinic_id) {
            return $this->error('无权限查看该检查单', [], 403);
        }

        return $this->success('获取检查单详情成功', $examination->toArray());
    }

    /**
     * 获取患者检查记录列表
     * @param GetPatientExaminationsRequest $request
     * @param int $patientId
     * @return JsonResponse
     */
    public function getPatientExaminations(GetPatientExaminationsRequest $request, int $patientId)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 验证患者
        $patient = PatientInfo::find($patientId);
        if (!$patient) {
            return $this->error('患者不存在', [], 404);
        }

        // 验证权限
        if (!$user->isSuperAdmin() && $patient->clinic_id !== $user->clinic_id) {
            return $this->error('无权限查看该患者的检查记录', [], 403);
        }

        // 获取检查记录列表
        $examinations = ExaminationOrder::with(['clinic', 'visit', 'doctor', 'results'])
            ->where('patient_id', $patientId)
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($examinations, '获取患者检查记录列表成功');
    }

    /**
     * 录入检查结果
     * @param CreateExaminationResultRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function createExaminationResult(CreateExaminationResultRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 查找检查单
        $examination = ExaminationOrder::find($id);
        if (!$examination) {
            return $this->error('检查单不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $examination->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的检查结果', [], 403);
        }

        // 创建检查结果
        $result = ExaminationResult::create([
            'exam_id' => $id,
            'clinic_id' => $examination->clinic_id,
            'patient_id' => $examination->patient_id,
            'executor_id' => $user->id,
            'content' => $validated['content'],
            'report_url' => $validated['report_url'] ?? null,
            'audit_status' => 1 // 默认待审核
        ]);

        // 更新检查单状态为已出结果
        $examination->update(['status' => 3]);

        // 加载关联数据
        $result->load(['examination', 'clinic', 'patient', 'executor']);

        return $this->created('检查结果录入成功', $result->toArray());
    }

    /**
     * 审核检查结果
     * @param AuditExaminationResultRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function auditExaminationResult(AuditExaminationResultRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 查找检查结果
        $result = ExaminationResult::find($id);
        if (!$result) {
            return $this->error('检查结果不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $result->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的检查结果', [], 403);
        }

        // 更新检查结果审核状态
        $result->update([
            'audit_status' => $validated['audit_status'],
            'auditor_id' => $user->id,
        ]);

        // 加载关联数据
        $result->load(['examination', 'clinic', 'patient', 'executor', 'auditor']);

        $message = $validated['audit_status'] == 2 ? '检查结果审核通过' : '检查结果审核不通过';

        return $this->success($message, $result->toArray());
    }

    /**
     * 发送检查单到检验科（status 1→2）
     */
    public function sendExamination(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');

        $examination = ExaminationOrder::find($id);
        if (!$examination) {
            return $this->error('检查单不存在', [], 404);
        }

        if (!$user->isSuperAdmin() && $examination->clinic_id !== $user->clinic_id) {
            return $this->error('无权限操作', [], 403);
        }

        if ($examination->status !== 1) {
            return $this->error('该检查单已发送，无需重复操作');
        }

        $examination->update(['status' => 2]);
        $examination->load(['clinic', 'visit', 'patient', 'doctor']);

        return $this->success('检查单已发送到检验科', $examination->toArray());
    }

    /**
     * 批量发送检查单到检验科
     */
    public function batchSendExaminations(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return $this->error('请选择要发送的检查单');
        }

        $query = ExaminationOrder::whereIn('id', $ids)->where('status', 1);
        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        $count = $query->update(['status' => 2]);

        return $this->success("已发送 {$count} 个检查单到检验科", ['count' => $count]);
    }

    /**
     * 获取就诊记录的检查单状态（医生端轮询用）
     */
    public function getVisitExaminationStatus(Request $request, int $visitId): JsonResponse
    {
        $user = $request->user('sanctum');

        $examinations = ExaminationOrder::where('visit_id', $visitId)
            ->with(['results.executor'])
            ->orderBy('created_at', 'asc')
            ->get();

        if ($examinations->isEmpty()) {
            return $this->success('暂无检查单', []);
        }

        if (!$user->isSuperAdmin() && $examinations->first()->clinic_id !== $user->clinic_id) {
            return $this->error('无权限查看', [], 403);
        }

        $data = $examinations->map(function ($exam) {
            $latestResult = $exam->results->sortByDesc('created_at')->first();
            return [
                'id' => $exam->id,
                'type' => $exam->type,
                'part' => $exam->part,
                'fee' => $exam->fee,
                'status' => $exam->status,
                'status_text' => $this->getExamStatusText($exam->status),
                'created_at' => $exam->created_at,
                'result' => $latestResult ? [
                    'id' => $latestResult->id,
                    'content' => $latestResult->content,
                    'report_url' => $latestResult->report_url,
                    'executor_name' => $latestResult->executor->real_name ?? $latestResult->executor->username ?? '未知',
                    'audit_status' => $latestResult->audit_status,
                    'created_at' => $latestResult->created_at,
                ] : null,
            ];
        })->values()->toArray();

        return $this->success('获取检查单状态成功', $data);
    }

    /**
     * 获取检验科待处理列表（检验科工作站）
     */
    public function getLabWorkList(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $query = ExaminationOrder::with(['patient', 'doctor', 'visit', 'results'])
            ->where('status', '>=', 2); // 已发送的才显示

        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('patient_name')) {
            $query->whereHas('patient', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->input('patient_name') . '%');
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->input('date'));
        }

        $examinations = $query->orderByRaw("CASE WHEN status = 2 THEN 0 ELSE 1 END")
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 50));

        return $this->paginateData($examinations, '获取检验科工作列表成功');
    }

    private function getExamStatusText(int $status): string
    {
        return match ($status) {
            1 => '待发送',
            2 => '待检查',
            3 => '已出结果',
            4 => '已完成',
            default => '未知',
        };
    }
}
