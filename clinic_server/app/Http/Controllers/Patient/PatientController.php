<?php

namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;

use App\Models\Patient\PatientInfo;
use App\Models\Patient\PatientVisitRecord;
use App\Models\Fee\FeeItem;
use App\Models\Clinic\ClinicInfo;
use App\Models\System\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PatientsExport;
use App\Http\Requests\CreatePatientRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Http\Requests\SearchPatientsRequest;
use App\Http\Requests\ExportPatientsRequest;
use App\Filters\PatientFilter;

class PatientController extends Controller
{
    private const OPTIONAL_PROFILE_FIELDS = [
        'phone_prefix',
        'cert_type',
        'archive_no',
        'source',
        'ethnicity',
        'marital_status',
        'height',
        'weight',
        'nationality',
        'category',
        'occupation',
        'email',
        'work_unit',
        'wechat',
        'enterprise_wechat',
        'guardian_name',
        'arrival',
    ];

    /**
     * 患者建档
     * @param CreatePatientRequest $request
     * @return IlluminateHttpJsonResponse
     */
    public function createPatient(CreatePatientRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        $validated = $request->validated();

        // 检查权限：前台必须填写，医生/护士可以补充
        // 确保用户有权限操作该诊所
        if ($user->clinic_id != $validated['clinic_id'] && !$user->isSuperAdmin()) {
            return $this->error('无权限操作该诊所的患者档案', [], 403);
        }

        // 检查是否已存在相同姓名和手机号的患者
        $existingPatient = PatientInfo::where('name', $validated['name'])
            ->where('phone', $validated['phone'])
            ->first();

        if ($existingPatient) {
            return $this->error('患者档案已存在：' . $existingPatient->name . '（' . $existingPatient->phone . '）', [
                'existing_patient' => [
                    'id' => $existingPatient->id,
                    'name' => $existingPatient->name,
                    'phone' => $existingPatient->phone,
                    'gender' => $existingPatient->gender,
                    'age' => $existingPatient->age
                ]
            ], 409);
        }

        // 创建患者档案
        $patientData = [
            'clinic_id' => $validated['clinic_id'],
            'name' => $validated['name'],
            'gender' => $validated['gender'],
            'age' => $validated['age'],
            'age_months' => $validated['age_months'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'id_card' => $validated['id_card'] ?? null,
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?? '',
            'past_history' => $validated['past_history'] ?? '',
            'allergy_history' => $validated['allergy_history'] ?? '',
            'insurance_no' => $validated['insurance_no'] ?? ''
        ];

        foreach (self::OPTIONAL_PROFILE_FIELDS as $field) {
            if (array_key_exists($field, $validated)) {
                $patientData[$field] = $validated[$field];
            }
        }

        $patient = PatientInfo::create($patientData);

        // 添加实时年龄和出生日期信息
        $patientData = $patient->toArray();
        $patientData['real_time_age'] = $patient->real_time_age;
        $patientData['birth_date'] = $patient->birth_date;

        return $this->created('患者建档成功', [
            'patient' => $patientData
        ]);
    }

    /**
     * 档案修改
     * @param UpdatePatientRequest $request
     * @param int $id
     * @return IlluminateHttpJsonResponse
     */
    public function updatePatient(UpdatePatientRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找患者档案
        $patient = PatientInfo::find($id);
        if (!$patient) {
            return $this->error('患者档案不存在', [], 404);
        }

        // 检查权限：前台、医生、护士可以修改
        // 确保用户有权限操作该诊所的患者档案
        if ($user->clinic_id != $patient->clinic_id && !$user->isSuperAdmin()) {
            return $this->error('无权限操作该诊所的患者档案', [], 403);
        }

        $validated = $request->validated();

        // 过滤更新数据：允许 nullable 字段设置为 null
        $updateData = [];
        $nullableFields = array_merge(
            ['id_card', 'address', 'past_history', 'allergy_history', 'insurance_no', 'birth_date', 'age_months'],
            self::OPTIONAL_PROFILE_FIELDS
        );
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

        if (array_key_exists('family_members', $validated)) {
            $updateData['family_members'] = app(\App\Services\PatientFamilyService::class)->snapshot($validated['family_members']);
        }

        // 更新患者档案
        $patient->update($updateData);

        // 添加实时年龄和出生日期信息
        $patientData = $patient->fresh()->toArray();
        $patientData['real_time_age'] = $patient->real_time_age;
        $patientData['birth_date'] = $patient->birth_date;

        return $this->success('患者档案更新成功', [
            'patient' => $patientData
        ]);
    }

    /**
     * 档案查询
     *
     * 患者档案全诊所互通，所有诊所都能查看患者基本信息
     *
     * @param SearchPatientsRequest $request
     * @return IlluminateHttpJsonResponse
     */
    public function searchPatients(SearchPatientsRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 构建查询 - 患者档案全诊所互通
        $query = PatientInfo::query();

        // 应用过滤器
        $filter = new PatientFilter($query, $request->validated());
        $query = $filter->apply();

        // 分页查询
        $patients = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 20));

        // 为每个患者添加实时年龄和出生日期
        $patients->getCollection()->transform(function ($patient) {
            $patientData = $patient->toArray();
            $patientData['real_time_age'] = $patient->real_time_age;
            $patientData['birth_date'] = $patient->birth_date;
            return $patientData;
        });

        return $this->paginateData($patients, '获取患者列表成功');
    }

    /**
     * 档案删除（仅诊所管理员可以删除）
     * @param Request $request
     * @param int $id
     * @return IlluminateHttpJsonResponse
     */
    public function deletePatient(Request $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找患者档案
        $patient = PatientInfo::find($id);
        if (!$patient) {
            return $this->error('患者档案不存在', [], 404);
        }

        // 检查权限：只有诊所管理员或超级管理员可以删除
        if (!$user->isSuperAdmin() && !$user->isClinicAdmin()) {
            return $this->error('只有诊所管理员可以删除患者档案', [], 403);
        }

        // 确保用户有权限操作该诊所的患者档案
        if ($user->clinic_id != $patient->clinic_id && !$user->isSuperAdmin()) {
            return $this->error('无权限操作该诊所的患者档案', [], 403);
        }

        // 软删除患者档案
        $patient->delete();

        return $this->success('患者档案删除成功');
    }

    /**
     * 档案导出（仅诊所管理员可以导出）
     * @param ExportPatientsRequest $request
     * @return SymfonyComponentHttpFoundationBinaryFileResponse
     */
    public function exportPatients(ExportPatientsRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 检查权限：只有诊所管理员或超级管理员可以导出
        if (!$user->isSuperAdmin() && !$user->isClinicAdmin()) {
            return $this->error('只有诊所管理员可以导出患者档案', [], 403);
        }

        $validated = $request->validated();

        // 获取诊所ID
        $clinic_id = $user->isSuperAdmin() ? ($validated['clinic_id'] ?? null) : $user->clinic_id;

        if (!$clinic_id) {
            return $this->error('请指定要导出的诊所ID', [], 400);
        }

        // 导出患者档案为Excel
        return Excel::download(new PatientsExport($clinic_id), 'patients_' . date('YmdHis') . '.xlsx');
    }

    /**
     * 获取患者详情
     *
     * 患者档案全诊所互通，所有诊所都能查看患者基本信息
     *
     * @param Request $request
     * @param int $id
     * @return IlluminateHttpJsonResponse
     */
    public function getPatientDetail(Request $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找患者档案 - 患者档案全诊所互通
        $patient = PatientInfo::withTrashed()->find($id);
        if (!$patient) {
            return $this->error('患者档案不存在', [], 404);
        }

        // 添加实时年龄和出生日期信息
        $patientData = $patient->toArray();
        $patientData['real_time_age'] = $patient->real_time_age;
        $patientData['birth_date'] = $patient->birth_date;

        // 统计本诊所内的就诊次数、最近到诊、消费金额、待结金额与会员积分
        $visitQuery = PatientVisitRecord::where('patient_id', $patient->id);
        $visitCount = (int) (clone $visitQuery)->count();
        $latestVisitTime = (clone $visitQuery)->max('visit_time')
            ?? (clone $visitQuery)->max('created_at');
        $lastVisitDate = $latestVisitTime ? Carbon::parse($latestVisitTime)->format('Y-m-d') : null;

        $feeStats = FeeItem::where('patient_id', $patient->id)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN COALESCE(settled_amount, actual_amount) ELSE 0 END), 0) as paid_amount, ' .
                'COALESCE(SUM(CASE WHEN status IN (?, ?) THEN actual_amount ELSE 0 END), 0) as unpaid_amount',
                [FeeItem::STATUS_PAID, FeeItem::STATUS_UNPAID, FeeItem::STATUS_ARREARS]
            )
            ->first();

        $totalAmount = round((float) ($feeStats->paid_amount ?? 0), 2);
        $unpaidAmount = round((float) ($feeStats->unpaid_amount ?? 0), 2);
        $points = (int) floor($totalAmount);

        $patientData['visit_count'] = $visitCount;
        $patientData['last_visit_date'] = $lastVisitDate;
        $patientData['total_amount'] = $totalAmount;
        $patientData['unpaid_amount'] = $unpaidAmount;
        $patientData['points'] = $points;
        $patientData['member_level'] = ($visitCount >= 3 || $totalAmount >= 300) ? '会员' : '普通';

        return $this->success('获取患者详情成功', [
            'patient' => $patientData
        ]);
    }
}
