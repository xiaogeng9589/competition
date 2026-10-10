<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateRegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'patient_id' => 'required|integer|exists:patient_infos,id,deleted_at,NULL',
            'dept_id' => 'nullable|integer|exists:clinic_departments,id,deleted_at,NULL',
            'doctor_id' => 'required|integer|exists:users,id,deleted_at,NULL',
            'type' => 'nullable|string|in:普通',
            'register_type' => 'nullable|string|in:register,appointment',
            'visit_kind' => 'required|string|in:初诊,复诊',
            'fee' => 'required|numeric|min:0',
            'visit_date' => 'required|date',
            'time_period' => 'required|string|in:am,pm,night',
            'visit_time' => 'nullable|string',
            'occupies_slot' => 'sometimes|boolean',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'patient_id' => '患者ID',
            'dept_id' => '科室ID',
            'doctor_id' => '医生ID',
            'type' => '挂号类型',
            'visit_kind' => '就诊类型',
            'fee' => '挂号费用',
            'visit_date' => '就诊日期',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'patient_id.required' => '患者ID不能为空',
            'patient_id.exists' => '患者不存在',
            'dept_id.required' => '科室ID不能为空',
            'dept_id.exists' => '科室不存在',
            'doctor_id.required' => '医生ID不能为空',
            'doctor_id.exists' => '医生不存在或角色不正确',
            'type.in' => '挂号类型必须是普通',
            'visit_kind.required' => '就诊类型不能为空',
            'visit_kind.in' => '就诊类型必须是初诊或复诊',
            'fee.required' => '挂号费用不能为空',
            'fee.numeric' => '挂号费用必须是数字',
            'fee.min' => '挂号费用不能小于0',
            'visit_date.required' => '就诊日期不能为空',
            'visit_date.date' => '就诊日期格式不正确',
        ];
    }
}
