<?php

namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;

use App\Models\Patient\DiagnosisOrder;
use App\Models\Patient\PatientVisitRecord;
use App\Models\Patient\PatientInfo;
use App\Http\Requests\CreateDiagnosisRequest;
use App\Http\Requests\UpdateDiagnosisRequest;
use App\Http\Requests\ArchiveDiagnosisRequest;
use App\Http\Requests\GetDiagnosesRequest;
use App\Http\Requests\GetPatientDiagnosesRequest;
use App\Http\Requests\GetDiagnosisDetailRequest;
use App\Filters\GetDiagnosesFilter;
use Illuminate\Http\JsonResponse;

class DiagnosisController extends Controller
{
    /**
     * 开具诊断单
     * @param CreateDiagnosisRequest $request
     * @return JsonResponse
     */
    public function createDiagnosis(CreateDiagnosisRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 查找就诊记录
        $visitRecord = PatientVisitRecord::find($validated['visit_id']);
        if (!$visitRecord) {
            return $this->error('就诊记录不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $visitRecord->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的诊断记录', [], 403);
        }

        // 如果是医生，只能操作自己接诊的患者
        if ($user->hasRole('DOCTOR') && !$user->isSuperAdmin() && !$user->isClinicAdmin() && $visitRecord->doctor_id !== $user->id) {
            return $this->error('无权限为该患者开具诊断单', [], 403);
        }

        // 创建诊断单
        $diagnosisOrder = DiagnosisOrder::create([
            'clinic_id' => $visitRecord->clinic_id,
            'visit_id' => $validated['visit_id'],
            'patient_id' => $visitRecord->patient_id,
            'doctor_id' => $visitRecord->doctor_id,
            'chief_complaint' => $validated['chief_complaint'] ?? null,
            'diagnosis_type' => $validated['diagnosis_type'],
            'icd_code' => $validated['icd_code'] ?? null,
            'diagnosis_name' => $validated['diagnosis_name'] ?? null,
            'diagnosis_desc' => $validated['diagnosis_desc'] ?? null,
            'severity' => $validated['severity'] ?? null,
            'tcm_syndrome' => $validated['tcm_syndrome'] ?? null,
            'tcm_tongue' => $validated['tcm_tongue'] ?? null,
            'tcm_pulse' => $validated['tcm_pulse'] ?? null,
            'tcm_treatment_method' => $validated['tcm_treatment_method'] ?? null,
            'treatment_plan' => $validated['treatment_plan'] ?? null,
            'medical_advice' => $validated['medical_advice'] ?? null,
            'follow_up_date' => $validated['follow_up_date'] ?? null,
            'archive_status' => 0
        ]);

        // 加载关联数据
        $diagnosisOrder->load(['visit', 'patient', 'doctor', 'clinic']);

        return $this->created('诊断单开具成功', $diagnosisOrder->toArray());
    }

    /**
     * 修改诊断单
     * @param UpdateDiagnosisRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function updateDiagnosis(UpdateDiagnosisRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 查找诊断单
        $diagnosisOrder = DiagnosisOrder::find($id);
        if (!$diagnosisOrder) {
            return $this->error('诊断单不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $diagnosisOrder->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的诊断记录', [], 403);
        }

        // 验证诊断单是否已归档（归档后不可修改）
        if ($diagnosisOrder->archive_status === 1) {
            return $this->error('已归档的诊断单不可修改', [], 400);
        }

        // 如果是医生，只能修改自己开具的诊断单
        if ($user->hasRole('DOCTOR') && !$user->isSuperAdmin() && !$user->isClinicAdmin() && $diagnosisOrder->doctor_id !== $user->id) {
            return $this->error('无权限修改该诊断单', [], 403);
        }

        // 更新诊断单
        $updateData = [];
        $allowedFields = [
            'chief_complaint', 'diagnosis_type', 'icd_code', 'diagnosis_name',
            'diagnosis_desc', 'severity', 'tcm_syndrome', 'tcm_tongue',
            'tcm_pulse', 'tcm_treatment_method', 'treatment_plan',
            'medical_advice', 'follow_up_date'
        ];
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field];
            }
        }

        if (!empty($updateData)) {
            $diagnosisOrder->update($updateData);
        }

        // 加载关联数据
        $diagnosisOrder->load(['visit', 'patient', 'doctor', 'clinic']);

        return $this->success('诊断单修改成功', $diagnosisOrder->toArray());
    }

    /**
     * 诊断单归档
     * @param ArchiveDiagnosisRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function archiveDiagnosis(ArchiveDiagnosisRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找诊断单
        $diagnosisOrder = DiagnosisOrder::find($id);
        if (!$diagnosisOrder) {
            return $this->error('诊断单不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $diagnosisOrder->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的诊断记录', [], 403);
        }

        // 如果是医生，只能归档自己开具的诊断单
        if ($user->hasRole('DOCTOR') && !$user->isSuperAdmin() && !$user->isClinicAdmin() && $diagnosisOrder->doctor_id !== $user->id) {
            return $this->error('无权限归档该诊断单', [], 403);
        }

        // 验证诊断单是否已归档
        if ($diagnosisOrder->archive_status === 1) {
            return $this->error('诊断单已归档', [], 400);
        }

        // 更新诊断单状态为已归档
        $diagnosisOrder->update([
            'archive_status' => 1 // 已归档
        ]);

        // 加载关联数据
        $diagnosisOrder->load(['visit', 'patient', 'doctor', 'clinic']);

        return $this->success('诊断单归档成功', $diagnosisOrder->toArray());
    }

    /**
     * 获取诊断单详情
     * @param GetDiagnosisDetailRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function getDiagnosisDetail(GetDiagnosisDetailRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找诊断单
        $diagnosisOrder = DiagnosisOrder::with(['visit', 'patient', 'doctor', 'clinic'])->find($id);
        if (!$diagnosisOrder) {
            return $this->error('诊断单不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $diagnosisOrder->clinic_id !== $user->clinic_id) {
            return $this->error('无法查看其他诊所的诊断记录', [], 403);
        }

        // 验证权限：医生只能查看自己的诊断单，诊所管理员可以查看所有
        if (!$user->isSuperAdmin() && !$user->isClinicAdmin() && $user->hasRole('DOCTOR') && $diagnosisOrder->doctor_id !== $user->id) {
            return $this->error('无权限查看该诊断单', [], 403);
        }

        return $this->success('获取诊断单详情成功', $diagnosisOrder->toArray());
    }

    /**
     * 获取诊断列表（支持多条件筛选）
     * @param GetDiagnosesRequest $request
     * @return JsonResponse
     */
    public function getDiagnoses(GetDiagnosesRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 使用过滤器构建查询
        $query = DiagnosisOrder::filter(new GetDiagnosesFilter(DiagnosisOrder::query(), $request->all()))
            ->with(['patient', 'doctor', 'visit', 'clinic']);

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 如果是医生角色，只能查看自己开具的诊断单
        if (!$user->isSuperAdmin() && !$user->isClinicAdmin() && $user->hasRole('DOCTOR')) {
            $query->where('doctor_id', $user->id);
        }

        // 分页查询
        $diagnoses = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($diagnoses, '诊断列表获取成功');
    }

    /**
     * 获取患者诊断记录列表
     * @param GetPatientDiagnosesRequest $request
     * @param int $patientId
     * @return JsonResponse
     */
    public function getPatientDiagnoses(GetPatientDiagnosesRequest $request, int|string $patientId)
    {
        $patientId = (int) $patientId;
        if ($patientId <= 0) {
            return $this->error('无效的患者ID', [], 400);
        }

        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 验证患者是否存在
        $patient = PatientInfo::find($patientId);
        if (!$patient) {
            return $this->error('患者不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $patient->clinic_id !== $user->clinic_id) {
            return $this->error('无法查看其他诊所的患者诊断记录', [], 403);
        }

        // 查询诊断记录列表
        $diagnoses = DiagnosisOrder::where('patient_id', $patientId)
            ->with(['doctor', 'visit', 'clinic'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($diagnoses, '获取患者诊断记录成功');
    }
}
