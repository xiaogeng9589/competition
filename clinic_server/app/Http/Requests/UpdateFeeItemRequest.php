<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFeeItemRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 诊所管理员和超级管理员可以修改费用
        return $user && ($user->isSuperAdmin() || $user->isClinicAdmin());
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'type' => 'nullable|string|in:挂号费,诊疗费,检查费,药品费,护理费',
            'relate_id' => 'nullable|integer',
            'amount' => 'nullable|numeric|min:0',
            'modify_reason' => 'required|string|max:200',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'type.in' => '费用类型必须是：挂号费、诊疗费、检查费、药品费、护理费之一',
            'relate_id.integer' => '关联ID必须是整数',
            'amount.numeric' => '费用金额必须是数字',
            'amount.min' => '费用金额不能小于0',
            'modify_reason.required' => '修改原因不能为空',
            'modify_reason.max' => '修改原因不能超过200个字符',
        ];
    }
}
