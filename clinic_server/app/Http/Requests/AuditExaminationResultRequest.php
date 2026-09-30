<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditExaminationResultRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 医生、检验/检查人员、审计/合规员、诊所管理员、超级管理员可以审核检查结果
        return $user && (
            $user->isSuperAdmin() ||
            $user->isClinicAdmin() ||
            $user->hasRole('DOCTOR') ||
            $user->hasRole('EXAM_TECH') ||
            $user->hasRole('COMPLIANCE')
        );
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'audit_status' => 'required|integer|in:2,3',
            'remark' => 'nullable|string|max:200',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'audit_status.required' => '审核状态不能为空',
            'audit_status.integer' => '审核状态必须是整数',
            'audit_status.in' => '审核状态必须是2（通过）或3（不通过）',
            'remark.string' => '备注必须是字符串',
            'remark.max' => '备注不能超过200个字符',
        ];
    }
}
