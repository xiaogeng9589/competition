<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 创建就诊记录请求验证
 */
class CreateVisitRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patient_id' => 'required|integer|exists:patient_infos,id,deleted_at,NULL',
            'register_id' => 'nullable|integer|exists:register_records,id,deleted_at,NULL',
            'dept_id' => 'required|integer|exists:clinic_departments,id,deleted_at,NULL',
            'doctor_id' => 'required|integer|exists:users,id,deleted_at,NULL',
            'visit_time' => 'nullable|date',
            'complaint' => 'required|string|max:500',
            'present_illness' => 'nullable|string',
            'past_history' => 'nullable|string',
            'allergy_history' => 'nullable|string',
            'family_history' => 'nullable|string',
            'personal_history' => 'nullable|string',
            'look_diagnosis' => 'nullable|string',
            'listen_diagnosis' => 'nullable|string',
            'ask_diagnosis' => 'nullable|string',
            'pulse_diagnosis' => 'nullable|string',
            'syndrome' => 'nullable|string',
            'treatment' => 'nullable|string',
            'pe_temperature' => 'nullable|numeric|between:30,45',
            'pe_systolic_bp' => 'nullable|integer|between:40,250',
            'pe_diastolic_bp' => 'nullable|integer|between:20,200',
            'pe_heart_rate' => 'nullable|integer|between:20,250',
            'pe_respiratory_rate' => 'nullable|integer|between:5,60',
            'pe_height' => 'nullable|integer|between:30,250',
            'pe_weight' => 'nullable|integer|between:1,300',
            'diagnosis' => 'nullable|string',
            'differential_diagnosis' => 'nullable|string',
            'advice_medication' => 'nullable|string',
            'advice_lifestyle' => 'nullable|string',
            'advice_follow_up_date' => 'nullable|date',
            'advice_precautions' => 'nullable|string',
            'template_type' => 'nullable|string|in:western,chinese,dental',
            ...\App\Support\RevisitContext::rules(),
            ...\App\Support\MedicalRecordFormat::rules(),
            'prescription_editor' => 'nullable|array:items,services,regimen',
            'prescription_editor.items' => 'sometimes|array|max:200',
            'prescription_editor.services' => 'sometimes|array|max:100',
            'prescription_editor.regimen' => 'sometimes|array',
            'status' => 'nullable|integer|in:1,2,3',
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.required' => '患者ID不能为空',
            'patient_id.integer' => '患者ID必须是整数',
            'patient_id.exists' => '患者不存在',
            'register_id.integer' => '挂号ID必须是整数',
            'register_id.exists' => '挂号记录不存在',
            'dept_id.required' => '科室ID不能为空',
            'dept_id.integer' => '科室ID必须是整数',
            'dept_id.exists' => '科室不存在',
            'doctor_id.required' => '医生ID不能为空',
            'doctor_id.integer' => '医生ID必须是整数',
            'doctor_id.exists' => '医生不存在',
            'visit_time.date' => '就诊时间格式不正确',
            'complaint.required' => '主诉不能为空',
            'complaint.max' => '主诉不能超过500个字符',
            'record_format.fields.onsetDate.before_or_equal' => '发病日期不能晚于今天',
            'advice_follow_up_date.date' => '复诊日期格式无效，请选择正确的日期',
            'status.integer' => '状态必须是整数',
            'status.in' => '状态值无效',
        ];
    }
}
