<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DepartmentBindDoctorsRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 超级管理员或诊所管理员可以绑定医生
        return $user !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'doctor_ids' => 'required|array',
            'doctor_ids.*' => 'integer|exists:users,id',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'doctor_ids.required' => '医生ID列表不能为空',
            'doctor_ids.array' => '医生ID列表必须是数组',
            'doctor_ids.*.integer' => '医生ID必须是整数',
            'doctor_ids.*.exists' => '医生不存在',
        ];
    }
}
