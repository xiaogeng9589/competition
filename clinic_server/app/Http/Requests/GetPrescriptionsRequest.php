<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetPrescriptionsRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        return $this->user('sanctum') !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'patient_id' => 'nullable|integer|exists:patient_infos,id,deleted_at,NULL',
            'patient_name' => 'nullable|string|max:50',
            'doctor_id' => 'nullable|integer|exists:users,id,deleted_at,NULL',
            'status' => 'nullable|integer|in:1,2,3,4,5,6,7',
            'no' => 'nullable|string|max:50',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'page' => 'nullable|integer|min:1',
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
            'patient_name.string' => '患者姓名必须是字符串',
            'patient_name.max' => '患者姓名不能超过50个字符',
            'doctor_id.integer' => '医生ID必须是整数',
            'doctor_id.exists' => '医生不存在',
            'status.integer' => '状态必须是整数',
            'status.in' => '状态无效',
            'no.string' => '处方号必须是字符串',
            'no.max' => '处方号不能超过50个字符',
            'start_date.date' => '开始日期格式不正确',
            'end_date.date' => '结束日期格式不正确',
            'end_date.after_or_equal' => '结束日期必须大于或等于开始日期',
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'size.integer' => '每页数量必须是整数',
            'size.min' => '每页数量至少为1',
            'size.max' => '每页数量最多为100',
        ];
    }
}
