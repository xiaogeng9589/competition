<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateExaminationResultRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');

        // 医生、护士/治疗师、检验/检查人员、诊所管理员、超级管理员可以录入检查结果
        return $user && (
            $user->isSuperAdmin() ||
            $user->isClinicAdmin() ||
            $user->hasRole('DOCTOR') ||
            $user->hasRole('NURSE') ||
            $user->hasRole('EXAM_TECH')
        );
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'content' => 'required|string',
            'report_url' => 'nullable|url',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'content.required' => '检查结果内容不能为空',
            'content.string' => '检查结果内容必须是字符串',
            'report_url.url' => '报告URL格式不正确',
        ];
    }
}
