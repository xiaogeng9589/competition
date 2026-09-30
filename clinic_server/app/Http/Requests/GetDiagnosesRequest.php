<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetDiagnosesRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        // 所有认证用户都可以查询诊断列表（控制器中会根据权限过滤数据）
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
            'archive_status' => 'nullable|integer|in:0,1',
            'code' => 'nullable|string|max:20',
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
            'archive_status.integer' => '归档状态必须是整数',
            'archive_status.in' => '归档状态必须是0或1',
            'code.string' => 'ICD-10诊断编码必须是字符串',
            'code.max' => 'ICD-10诊断编码不能超过20个字符',
            'start_date.date' => '开始日期格式不正确',
            'end_date.date' => '结束日期格式不正确',
            'end_date.after_or_equal' => '结束日期必须大于或等于开始日期',
            'size.integer' => '每页数量必须是整数',
            'size.min' => '每页数量至少为1',
            'size.max' => '每页数量最多为100',
        ];
    }
}
