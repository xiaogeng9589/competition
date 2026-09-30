<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DiscountFeeItemRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 诊所管理员和超级管理员可以减免费用
        return $user && ($user->isSuperAdmin() || $user->isClinicAdmin());
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'discount' => 'required|numeric|min:0',
            'discount_reason' => 'required|string|max:200',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'discount.required' => '减免金额不能为空',
            'discount.numeric' => '减免金额必须是数字',
            'discount.min' => '减免金额不能小于0',
            'discount_reason.required' => '减免原因不能为空',
            'discount_reason.max' => '减免原因不能超过200个字符',
        ];
    }
}
