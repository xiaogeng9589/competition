<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DepartmentIndexRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        // 所有认证用户都可以查询科室列表
        return $this->user('sanctum') !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id',
            'name' => 'nullable|string|max:50',
            'status' => 'nullable|integer|in:0,1',
            'size' => 'nullable|integer|min:1|max:100',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'clinic_id.integer' => '诊所ID必须是整数',
            'clinic_id.exists' => '诊所不存在',
            'name.string' => '科室名称必须是字符串',
            'name.max' => '科室名称不能超过50个字符',
            'status.integer' => '状态必须是整数',
            'status.in' => '状态必须是0（禁用）或1（启用）',
            'size.integer' => '每页数量必须是整数',
            'size.min' => '每页数量至少为1',
            'size.max' => '每页数量最多为100',
        ];
    }
}
