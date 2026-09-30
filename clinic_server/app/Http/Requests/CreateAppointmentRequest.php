<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateAppointmentRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        // 所有认证用户都可以创建预约（控制器中会验证诊所所有权）
        return $this->user('sanctum') !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'patient_id' => 'required|integer|exists:patient_infos,id,deleted_at,NULL',
            'dept_id' => 'nullable|integer|exists:clinic_departments,id,deleted_at,NULL',
            'doctor_id' => 'nullable|integer|exists:users,id,deleted_at,NULL',
            'visit_kind' => 'required|string|in:初诊,复诊',
            'appoint_time' => 'required|date|after_or_equal:today',
            'fee' => 'nullable|numeric|min:0',
            'confirm_crowded' => 'nullable|boolean',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'patient_id.required' => '患者ID不能为空',
            'patient_id.integer' => '患者ID必须是整数',
            'patient_id.exists' => '患者不存在',
            'dept_id.required' => '科室ID不能为空',
            'dept_id.integer' => '科室ID必须是整数',
            'dept_id.exists' => '科室不存在',
            'doctor_id.integer' => '医生ID必须是整数',
            'doctor_id.exists' => '医生不存在',
            'visit_kind.required' => '就诊类型不能为空',
            'visit_kind.in' => '就诊类型必须是初诊或复诊',
            'appoint_time.required' => '预约时间不能为空',
            'appoint_time.date' => '预约时间格式不正确',
            'appoint_time.after_or_equal' => '预约时间不能早于今天',
            'fee.numeric' => '预约费用必须是数字',
            'fee.min' => '预约费用不能小于0',
            'confirm_crowded.boolean' => '拥挤确认参数格式不正确',
        ];
    }
}
