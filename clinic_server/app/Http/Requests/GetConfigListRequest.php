<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetConfigListRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        // 所有认证用户都可以查询配置列表
        return $this->user('sanctum') !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
            'key' => 'nullable|string|max:50',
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
            'key.string' => '参数键必须是字符串',
            'key.max' => '参数键不能超过50个字符',
            'size.integer' => '每页数量必须是整数',
            'size.min' => '每页数量至少为1',
            'size.max' => '每页数量最多为100',
        ];
    }
}
