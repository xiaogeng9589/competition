<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendReminderRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');

        // 前台、医生、护士、诊所管理员、超级管理员可以发送预约提醒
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
        // 发送提醒不需要额外参数
        return [];
    }
}
