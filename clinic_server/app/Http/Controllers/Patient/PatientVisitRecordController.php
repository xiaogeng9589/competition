<?php

namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;

use App\Models\Patient\PatientVisitRecord;
use App\Models\Patient\PatientInfo;
use App\Models\Patient\RegisterRecord;
use App\Models\Fee\FeeItem;
use App\Models\Patient\ExaminationOrder;
use App\Models\System\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\CreateVisitRecordRequest;
use App\Http\Requests\SupplementVisitRecordRequest;
use App\Http\Requests\SupplementNursingRecordRequest;
use App\Filters\GetVisitRecordsListFilter;
use App\Filters\GetPatientVisitRecordsFilter;
use Illuminate\Support\Facades\Log;
use App\Jobs\BroadcastRegisterUpdateJob;
use App\Services\PatientHealthProfileService;
use App\Support\RevisitContext;
use App\Services\PatientFollowUpService;
use Illuminate\Support\Facades\DB;

/**
 * 就诊记录控制器
 *
 * 处理就诊记录的创建、查询、补充等功能
 */
class PatientVisitRecordController extends Controller
{

    private function checkClinicOwnership(User $user, int $clinicId, string $action): ?JsonResponse
    {
        if (!$user->isSuperAdmin() && $clinicId !== $user->clinic_id) {
            return $this->error("无法{$action}其他诊所的就诊记录", [], 403);
        }
        return null;
    }

    /**
     * 查找就诊记录
     */
    private function findVisitRecord(int $id, array $with = []): ?PatientVisitRecord
    {
        $query = PatientVisitRecord::query();
        if (!empty($with)) {
            $query->with($with);
        }
        return $query->find($id);
    }

    /**
     * 完成就诊时自动生成费用项
     *
     * 根据就诊记录关联的挂号、处方、检查自动创建费用项
     * 避免重复生成（检查是否已存在同类型费用）
     */
    private function generateFeeItems(PatientVisitRecord $visitRecord): void
    {
        $clinicId = $visitRecord->clinic_id;
        $patientId = $visitRecord->patient_id;
        $visitId = $visitRecord->id;

        // 检查是否已生成过费用（防止重复完成就诊时重复生成）
        $existingFees = FeeItem::where('visit_id', $visitId)->whereNull('service_item_id')->pluck('type')->toArray();

        try {
            // 1. 挂号费
            if (!in_array('挂号费', $existingFees) && $visitRecord->register) {
                $registerFee = $visitRecord->register->fee ?? 0;
                if ($registerFee > 0) {
                    FeeItem::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $patientId,
                        'visit_id' => $visitId,
                        'type' => '挂号费',
                        'relate_id' => $visitRecord->register->id,
                        'amount' => $registerFee,
                        'discount' => 0,
                        'actual_amount' => $registerFee,
                    ]);
                }
            }

            // 2. 药品费（从处方单汇总）
            if (!in_array('药品费', $existingFees)) {
                $prescriptions = $visitRecord->prescriptionOrders()->get();
                $totalDrugAmount = $prescriptions->sum('amount');
                if ($prescriptions->isNotEmpty() && $totalDrugAmount >= 0) {
                    FeeItem::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $patientId,
                        'visit_id' => $visitId,
                        'type' => '药品费',
                        'relate_id' => $prescriptions->first()->id,
                        'amount' => $totalDrugAmount,
                        'discount' => 0,
                        'actual_amount' => $totalDrugAmount,
                    ]);
                }
            }

            // 3. 检查费（从检查单汇总）
            if (!in_array('检查费', $existingFees)) {
                $examinations = ExaminationOrder::where('visit_id', $visitId)->get();
                $totalExamFee = $examinations->sum('fee');
                if ($totalExamFee > 0) {
                    FeeItem::create([
                        'clinic_id' => $clinicId,
                        'patient_id' => $patientId,
                        'visit_id' => $visitId,
                        'type' => '检查费',
                        'relate_id' => $examinations->first()->id,
                        'amount' => $totalExamFee,
                        'discount' => 0,
                        'actual_amount' => $totalExamFee,
                    ]);
                }
            }
        } catch (\Exception $e) {
            // 费用生成失败不影响就诊完成流程，仅记录日志
            Log::error('自动生成费用项失败', [
                'visit_id' => $visitId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * 创建就诊记录
     *
     * 患者档案全诊所互通，就诊记录归属于当前诊所
     *
     * @param CreateVisitRecordRequest $request 创建就诊记录请求（已验证）
     * @return JsonResponse
     */
    public function createVisitRecord(CreateVisitRecordRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $validated = $request->validated();

        // 验证患者是否存在（患者档案全诊所互通）
        $patient = PatientInfo::find($validated['patient_id']);
        if (!$patient) {
            return $this->error('患者不存在', [], 404);
        }

        // 如果提供了挂号ID，验证挂号记录
        $register = null;
        $clinicId = $user->clinic_id; // 就诊记录归属于当前用户的诊所

        if (isset($validated['register_id'])) {
            $register = RegisterRecord::find($validated['register_id']);
            if (!$register || $register->patient_id !== $validated['patient_id']) {
                return $this->error('无效的挂号记录');
            }
            // 使用挂号记录的诊所ID
            $clinicId = $register->clinic_id;
        }

        if (!empty($validated['revisit']) && (int) ($validated['status'] ?? 1) === 2) {
            throw \Illuminate\Validation\ValidationException::withMessages(['status' => '请通过完成就诊提交复诊记录']);
        }
        RevisitContext::verify($validated['revisit'] ?? null, $clinicId, $patient->id, $register?->id);
        $visitRecord = DB::transaction(function () use ($validated, $clinicId, $register) {
            // 创建就诊记录
            $visitRecord = PatientVisitRecord::create([
                'clinic_id' => $clinicId,
                'patient_id' => $validated['patient_id'],
                'register_id' => $validated['register_id'] ?? null,
                'dept_id' => $validated['dept_id'],
                'doctor_id' => $validated['doctor_id'],
                'visit_time' => $validated['visit_time'] ?? now(),
                'complaint' => $validated['complaint'],
                'present_illness' => $validated['present_illness'] ?? '',
                'past_history' => $validated['past_history'] ?? null,
                'allergy_history' => $validated['allergy_history'] ?? null,
                'family_history' => $validated['family_history'] ?? null,
                'personal_history' => $validated['personal_history'] ?? null,
                'look_diagnosis' => $validated['look_diagnosis'] ?? null,
                'listen_diagnosis' => $validated['listen_diagnosis'] ?? null,
                'ask_diagnosis' => $validated['ask_diagnosis'] ?? null,
                'pulse_diagnosis' => $validated['pulse_diagnosis'] ?? null,
                'syndrome' => $validated['syndrome'] ?? null,
                'treatment' => $validated['treatment'] ?? null,
                'pe_temperature' => $validated['pe_temperature'] ?? null,
                'pe_systolic_bp' => $validated['pe_systolic_bp'] ?? null,
                'pe_diastolic_bp' => $validated['pe_diastolic_bp'] ?? null,
                'pe_heart_rate' => $validated['pe_heart_rate'] ?? null,
                'pe_respiratory_rate' => $validated['pe_respiratory_rate'] ?? null,
                'pe_height' => $validated['pe_height'] ?? null,
                'pe_weight' => $validated['pe_weight'] ?? null,
                'diagnosis' => $validated['diagnosis'] ?? null,
                'differential_diagnosis' => $validated['differential_diagnosis'] ?? null,
                'advice_medication' => $validated['advice_medication'] ?? null,
                'advice_lifestyle' => $validated['advice_lifestyle'] ?? null,
                'advice_follow_up_date' => $validated['advice_follow_up_date'] ?? null,
                'advice_precautions' => $validated['advice_precautions'] ?? null,
                'template_type' => $validated['template_type'] ?? 'western',
                'prescription_editor' => $validated['prescription_editor'] ?? null,
                'revisit' => $validated['revisit'] ?? null,
                'record_format' => $validated['record_format'] ?? null,
                'status' => $validated['status'] ?? 1,
            ]);

            app(PatientHealthProfileService::class)->sync($visitRecord, $validated);

            // 更新挂号状态为已就诊
            $registerUpdate = ['status' => 2];
            if (array_key_exists('revisit', $validated)) {
                $registerUpdate['visit_kind'] = $validated['revisit'] ? '复诊' : '初诊';
            }
            $register?->update($registerUpdate);
            return $visitRecord;
        });

        $visitRecord->load(['patient', 'department', 'doctor']);
        return $this->created('就诊记录创建成功', $visitRecord->toArray());
    }

    /**
     * 获取就诊记录详情
     *
     * @param Request $request
     * @param int $id 就诊记录ID
     * @return JsonResponse
     */
    public function getVisitRecordDetail(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');

        $visitRecord = $this->findVisitRecord($id, [
            'patient',
            'department',
            'doctor',
            'register',
            'diagnosisOrders',
            'prescriptionOrders.drugItems.drug.category',
            'examinationOrders'
        ]);
        if (!$visitRecord) {
            return $this->error('就诊记录不存在', [], 404);
        }

        if ($error = $this->checkClinicOwnership($user, $visitRecord->clinic_id, '查看')) {
            return $error;
        }

        return $this->success('获取就诊记录成功', $visitRecord->toArray());
    }

    /**
     * 获取患者就诊记录列表
     *
     * 就诊记录按当前诊所隔离，只返回当前诊所的记录。
     *
     * @param Request $request
     * @param int $patientId 患者ID
     * @return JsonResponse
     */
    public function getPatientVisitRecords(Request $request, int|string $patientId): JsonResponse
    {
        $patientId = (int) $patientId;
        if ($patientId <= 0) {
            return $this->error('无效的患者ID', [], 400);
        }

        $user = $request->user('sanctum');

        $patient = PatientInfo::find($patientId);
        if (!$patient) {
            return $this->error('患者不存在', [], 404);
        }

        $query = PatientVisitRecord::where('patient_id', $patientId)
            ->with([
                'department',
                'doctor',
                'clinic',
                'register',
                'diagnosisOrders',
                'prescriptionOrders.drugItems.drug.category',
                'examinationOrders'
            ]);

        // 隐私隔离：就诊记录只能查询当前诊所，忽略客户端传入的 scope=all。
        $clinicId = (int) ($request->attributes->get('current_clinic_id') ?: $user->clinic_id);
        if ($clinicId <= 0) {
            return $this->error('缺少当前诊所上下文，无法获取就诊记录', [], 403);
        }
        $query->where('clinic_id', $clinicId);

        // 应用过滤器
        $filter = new GetPatientVisitRecordsFilter($query, $request->all());
        $query = $filter->apply();

        $visitRecords = $query->orderBy('visit_time', 'desc')
            ->paginate($request->input('size', 10));

        return $this->paginateData($visitRecords, '获取患者就诊记录成功');
    }

    /**
     * 补充就诊记录（医生）
     *
     * @param SupplementVisitRecordRequest $request 补充就诊记录请求（已验证）
     * @param int $id 就诊记录ID
     * @return JsonResponse
     */
    public function supplementVisitRecord(SupplementVisitRecordRequest $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');

        $visitRecord = $this->findVisitRecord($id);
        if (!$visitRecord) {
            return $this->error('就诊记录不存在', [], 404);
        }

        if ($error = $this->checkClinicOwnership($user, $visitRecord->clinic_id, '操作')) {
            return $error;
        }

        $validated = $request->validated();

        RevisitContext::verify($validated['revisit'] ?? null, $visitRecord->clinic_id, $visitRecord->patient_id, $visitRecord->register_id);

        // 收集所有可更新的病历字段
        $updateData = [];
        $medicalFields = [
            'complaint',
            'present_illness',
            'past_history',
            'allergy_history',
            'family_history',
            'personal_history',
            'look_diagnosis',
            'listen_diagnosis',
            'ask_diagnosis',
            'pulse_diagnosis',
            'syndrome',
            'treatment',
            'pe_temperature',
            'pe_systolic_bp',
            'pe_diastolic_bp',
            'pe_heart_rate',
            'pe_respiratory_rate',
            'pe_height',
            'pe_weight',
            'diagnosis',
            'differential_diagnosis',
            'suggestion',
            'advice_medication',
            'advice_lifestyle',
            'advice_follow_up_date',
            'advice_precautions',
            'template_type',
            'prescription_editor',
            'record_format',
            'revisit',
            'status',
        ];

        foreach ($medicalFields as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field];
            }
        }

        DB::transaction(function () use (&$visitRecord, $updateData) {
            $visitRecord = PatientVisitRecord::lockForUpdate()->findOrFail($visitRecord->id);
            if (($visitRecord->revisit || !empty($updateData['revisit'])) && (int) ($updateData['status'] ?? 0) === 2) {
                throw \Illuminate\Validation\ValidationException::withMessages(['status' => '请通过完成就诊提交复诊记录']);
            }
            if (array_key_exists('revisit', $updateData)) {
                abort_if((int) $visitRecord->status === 2, 409, '已完成的复诊记录不可修改');
                $visitRecord->register()->update(['visit_kind' => $updateData['revisit'] ? '复诊' : '初诊']);
            }
            if (!empty($updateData)) $visitRecord->update($updateData);
            app(PatientHealthProfileService::class)->sync($visitRecord, $updateData);
        });

        $visitRecord->load(['patient', 'department', 'doctor']);
        return $this->success('就诊记录补充成功', $visitRecord->toArray());
    }

    /**
     * 补充护理记录（护士）
     *
     * @param SupplementNursingRecordRequest $request 补充护理记录请求（已验证）
     * @param int $id 就诊记录ID
     * @return JsonResponse
     */
    public function supplementNursingRecord(SupplementNursingRecordRequest $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');

        $visitRecord = $this->findVisitRecord($id);
        if (!$visitRecord) {
            return $this->error('就诊记录不存在', [], 404);
        }

        if ($error = $this->checkClinicOwnership($user, $visitRecord->clinic_id, '操作')) {
            return $error;
        }

        $visitRecord->update(['nursing_record' => $request->validated()['nursing_record']]);
        $visitRecord->load(['patient', 'department', 'doctor']);

        return $this->success('护理记录补充成功', $visitRecord->toArray());
    }

    /**
     * 完成就诊
     *
     * 将就诊记录状态改为已完成，同时更新挂号记录状态
     * 自动从诊断单中同步诊断信息到就诊记录
     *
     * @param Request $request
     * @param int $id 就诊记录ID
     * @return JsonResponse
     */
    public function completeVisit(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');

        $visitRecord = $this->findVisitRecord($id, ['register', 'diagnosisOrders', 'prescriptionOrders']);
        if (!$visitRecord) {
            return $this->error('就诊记录不存在', [], 404);
        }

        if ($error = $this->checkClinicOwnership($user, $visitRecord->clinic_id, '操作')) {
            return $error;
        }

        DB::transaction(function () use (&$visitRecord, $user) {
            $visitRecord = PatientVisitRecord::with(['register', 'diagnosisOrders', 'prescriptionOrders'])
                ->lockForUpdate()->findOrFail($visitRecord->id);
            if ((int) $visitRecord->status === 2) {
                return;
            }
            $context = $visitRecord->revisit;
            if ($visitRecord->register?->visit_kind === '复诊' && !$context) {
                throw \Illuminate\Validation\ValidationException::withMessages(['revisit' => '请补全复诊记录']);
            }
            RevisitContext::verify($context, $visitRecord->clinic_id, $visitRecord->patient_id, $visitRecord->register_id, true);
            if (!empty($context['plan_id'])) {
                app(PatientFollowUpService::class)->complete($visitRecord->clinic_id, $visitRecord->patient_id,
                    $context['plan_id'], $user->id, $context['changes']);
            }

            // 从诊断单中同步诊断信息
            $diagnosisText = '';
            if ($visitRecord->diagnosisOrders->isNotEmpty()) {
                $firstDiagnosis = $visitRecord->diagnosisOrders->first();
                $diagnosisText = $firstDiagnosis->conclusion
                    ?? $firstDiagnosis->diagnosis_name
                    ?? '';
            }

            // 更新就诊记录状态为已完成，并同步诊断信息
            $visitRecord->update([
                'status' => 2,
                'diagnosis' => $diagnosisText ?: $visitRecord->diagnosis
            ]);

            // 更新挂号记录状态为已完成
            if ($visitRecord->register) {
                $visitRecord->register->update(['status' => 3]);
                BroadcastRegisterUpdateJob::dispatch($visitRecord->register->id, 'completed')->afterCommit();
            } elseif (!$context) {
                // 旧版初诊记录可能缺少挂号关联。复诊仅完成本次明确关联的挂号。
                $fallbackRegister = RegisterRecord::where('patient_id', $visitRecord->patient_id)
                    ->where('clinic_id', $visitRecord->clinic_id)
                    ->where('status', 2)
                    ->orderBy('register_time', 'desc')
                    ->first();

                if ($fallbackRegister) {
                    $fallbackRegister->update(['status' => 3]);
                    // 补充关联
                    $visitRecord->update(['register_id' => $fallbackRegister->id]);
                    BroadcastRegisterUpdateJob::dispatch($fallbackRegister->id, 'completed')->afterCommit();
                } else {
                    Log::warning('就诊记录完成但没有关联的挂号记录', [
                        'visit_record_id' => $visitRecord->id,
                        'patient_id' => $visitRecord->patient_id,
                        'register_id' => $visitRecord->register_id
                    ]);
                }
            }

            // ========== 自动生成费用项 ==========
            $this->generateFeeItems($visitRecord);
        });

        $visitRecord->load(['patient', 'department', 'doctor', 'register']);
        return $this->success('就诊完成', $visitRecord->toArray());
    }

    /**
     * 获取就诊记录列表
     *
     * 支持按患者姓名/手机搜索，按状态和日期范围筛选
     *
     * 权限说明：
     * - 所有角色：只能查看当前诊所的就诊记录
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getVisitRecordsList(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $query = PatientVisitRecord::with(['patient', 'department', 'doctor', 'diagnosisOrders']);

        $clinicId = (int) ($request->attributes->get('current_clinic_id') ?: $user->clinic_id);
        if ($clinicId <= 0) {
            return $this->error('缺少当前诊所上下文，无法获取就诊记录', [], 403);
        }
        $query->where('clinic_id', $clinicId);

        // 应用过滤器
        $filter = new GetVisitRecordsListFilter($query, $request->all());
        $query = $filter->apply();

        $visitRecords = $query->orderBy('visit_time', 'desc')
            ->paginate($request->input('size', 10));

        // 处理诊断信息：如果 diagnosis 字段为空，从 diagnosisOrders 中获取
        $visitRecords->getCollection()->transform(function ($record) {
            if (empty($record->diagnosis) && $record->diagnosisOrders->isNotEmpty()) {
                // 获取第一个诊断单的诊断名称
                $firstDiagnosis = $record->diagnosisOrders->first();
                $record->diagnosis = $firstDiagnosis->conclusion
                    ?? $firstDiagnosis->diagnosis_name
                    ?? '';
            }
            return $record;
        });

        return $this->paginateData($visitRecords, '获取就诊记录列表成功');
    }
}
