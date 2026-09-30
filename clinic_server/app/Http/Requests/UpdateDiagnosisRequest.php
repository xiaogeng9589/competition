<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDiagnosisRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');

        // 医生、诊所管理员、超级管理员可以修改诊断单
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
            'chief_complaint' => 'nullable|string|max:500',
            'diagnosis_type' => 'nullable|integer|in:1,2,3',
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
            'follow_up_date' => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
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
        ];
    }
}
