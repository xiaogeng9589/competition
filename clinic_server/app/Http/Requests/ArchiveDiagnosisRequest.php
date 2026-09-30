<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ArchiveDiagnosisRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');

        // 医生、诊所管理员、超级管理员可以归档诊断单
        return $user && (
            $user->isSuperAdmin() ||
            $user->isClinicAdmin() ||
            $user->hasRole('DOCTOR')
        );
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        // 归档操作不需要额外参数
        return [];
    }
}
