<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeleteConfigRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 超级管理员或诊所管理员可以删除配置
        return $user && ($user->isSuperAdmin() || $user->isClinicAdmin());
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        // 删除操作不需要额外参数
        return [];
    }
}
