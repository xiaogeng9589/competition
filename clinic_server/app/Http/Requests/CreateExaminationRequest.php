<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateExaminationRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 医生、诊所管理员、超级管理员可以开具检查单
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
        return [
            'visit_id' => 'required|integer|exists:patient_visit_records,id,deleted_at,NULL',
            'type' => 'required|string|max:50',
            'part' => 'nullable|string|max:50',
            'requirement' => 'nullable|string|max:500',
            'fee' => 'required|numeric|min:0',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'visit_id.required' => '就诊记录ID不能为空',
            'visit_id.integer' => '就诊记录ID必须是整数',
            'visit_id.exists' => '就诊记录不存在',
            'type.required' => '检查类型不能为空',
            'type.string' => '检查类型必须是字符串',
            'type.max' => '检查类型不能超过50个字符',
            'part.string' => '检查部位必须是字符串',
            'part.max' => '检查部位不能超过50个字符',
            'requirement.string' => '检查要求必须是字符串',
            'requirement.max' => '检查要求不能超过500个字符',
            'fee.required' => '检查费用不能为空',
            'fee.numeric' => '检查费用必须是数字',
            'fee.min' => '检查费用不能小于0',
        ];
    }
}
