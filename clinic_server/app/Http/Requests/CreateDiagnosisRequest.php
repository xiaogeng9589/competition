<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateDiagnosisRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');

        // 医生、诊所管理员、超级管理员可以开具诊断单
        return $user && (
            $user->isSuperAdmin() ||
            $user->isClinicAdmin() ||
            $user->hasRole('DOCTOR')
        );
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'visit_id' => 'required|integer|exists:patient_visit_records,id,deleted_at,NULL',
            'chief_complaint' => 'nullable|string|max:500',
            'diagnosis_type' => 'required|integer|in:1,2,3',
            'icd_code' => 'nullable|string|max:50',
            'diagnosis_name' => 'nullable|string|max:200',
            'diagnosis_desc' => 'nullable|string',
            'severity' => 'nullable|integer|in:1,2,3',
            'tcm_syndrome' => 'nullable|string|max:200',
            'tcm_tongue' => 'nullable|string|max:200',
            'tcm_pulse' => 'nullable|string|max:200',
            'tcm_treatment_method' => 'nullable|string|max:500',
            'treatment_plan' => 'nullable|string',
            'medical_advice' => 'nullable|string',
            'follow_up_date' => 'nullable|date|after_or_equal:today',
        ];
    }

    public function messages(): array
    {
        return [
            'visit_id.required' => '就诊记录ID不能为空',
            'visit_id.integer' => '就诊记录ID必须是整数',
            'visit_id.exists' => '就诊记录不存在',
            'diagnosis_type.required' => '请选择诊断类型',
            'diagnosis_type.in' => '诊断类型无效',
            'chief_complaint.max' => '主诉不能超过500个字符',
            'icd_code.max' => 'ICD-10编码不能超过50个字符',
            'diagnosis_name.max' => '诊断名称不能超过200个字符',
            'severity.in' => '严重程度无效',
            'tcm_syndrome.max' => '中医证型不能超过200个字符',
            'tcm_tongue.max' => '舌象不能超过200个字符',
            'tcm_pulse.max' => '脉象不能超过200个字符',
            'tcm_treatment_method.max' => '中医治法不能超过500个字符',
            'follow_up_date.date' => '随访日期格式不正确',
            'follow_up_date.after_or_equal' => '随访日期不能早于今天',
        ];
    }
}
