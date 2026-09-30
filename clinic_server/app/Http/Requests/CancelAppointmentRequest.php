<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelAppointmentRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');

        // 前台、医生、护士、诊所管理员、超级管理员可以取消预约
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
        return [
            'cancel_reason' => 'required|string|max:500',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'cancel_reason.required' => '取消原因不能为空',
            'cancel_reason.string' => '取消原因必须是字符串',
            'cancel_reason.max' => '取消原因不能超过500个字符',
        ];
    }
}
