<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmAppointmentRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');

        // 前台、医生、护士、诊所管理员、超级管理员可以确认预约
        return $user && (
            $user->isSuperAdmin() ||
            $user->isClinicAdmin() ||
            $user->hasRole('DOCTOR') ||
            $user->hasRole('NURSE') ||
            $user->hasRole('RECEPTIONIST')
        );
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        // 确认预约不需要额外参数
        return [];
    }
}
