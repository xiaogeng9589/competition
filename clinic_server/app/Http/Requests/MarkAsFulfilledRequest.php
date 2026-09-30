<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MarkAsFulfilledRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 前台、医生、诊所管理员、超级管理员可以标记预约为已履约
        return $user && (
            $user->isSuperAdmin() || 
            $user->isClinicAdmin() || 
            $user->hasRole('RECEPTIONIST') || 
            $user->hasRole('DOCTOR')
        );
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        // 标记已履约不需要额外参数
        return [];
    }
}
