<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetExaminationsRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        // 所有认证用户都可以查询检查列表（控制器中会根据权限过滤数据）
        return $this->user('sanctum') !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'patient_id' => 'nullable|integer|exists:patient_infos,id,deleted_at,NULL',
            'visit_id' => 'nullable|integer|exists:patient_visit_records,id,deleted_at,NULL',
            'doctor_id' => 'nullable|integer|exists:users,id,deleted_at,NULL',
            'type' => 'nullable|string|max:50',
            'status' => 'nullable|integer|in:1,2,3',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'size' => 'nullable|integer|min:1|max:100',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'patient_id.integer' => '患者ID必须是整数',
            'patient_id.exists' => '患者不存在',
            'visit_id.integer' => '就诊记录ID必须是整数',
            'visit_id.exists' => '就诊记录不存在',
            'doctor_id.integer' => '医生ID必须是整数',
            'doctor_id.exists' => '医生不存在',
            'type.string' => '检查类型必须是字符串',
            'type.max' => '检查类型不能超过50个字符',
            'status.integer' => '状态必须是整数',
            'status.in' => '状态必须是1（未执行）、2（已执行）或3（已取消）',
            'start_date.date' => '开始日期格式不正确',
            'end_date.date' => '结束日期格式不正确',
            'end_date.after_or_equal' => '结束日期必须大于或等于开始日期',
            'size.integer' => '每页数量必须是整数',
            'size.min' => '每页数量至少为1',
            'size.max' => '每页数量最多为100',
        ];
    }
}
