<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetConfigRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 超级管理员或诊所管理员可以设置配置
        return $user && ($user->isSuperAdmin() || $user->isClinicAdmin());
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'key' => 'required|string|max:50',
            'value' => 'required|string',
            'description' => 'nullable|string|max:200',
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'key.required' => '参数键不能为空',
            'key.string' => '参数键必须是字符串',
            'key.max' => '参数键不能超过50个字符',
            'value.required' => '参数值不能为空',
            'value.string' => '参数值必须是字符串',
            'description.string' => '参数描述必须是字符串',
            'description.max' => '参数描述不能超过200个字符',
            'clinic_id.integer' => '诊所ID必须是整数',
            'clinic_id.exists' => '诊所不存在',
        ];
    }
}
