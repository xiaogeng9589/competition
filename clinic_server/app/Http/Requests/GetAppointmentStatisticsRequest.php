<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetAppointmentStatisticsRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 诊所管理员、超级管理员可以查看预约统计数据
        return $user && ($user->isSuperAdmin() || $user->isClinicAdmin());
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'period' => 'required|string|in:daily,weekly',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'period.required' => '统计周期不能为空',
            'period.in' => '统计周期必须是daily（按天）或weekly（按周）',
            'start_date.required' => '开始日期不能为空',
            'start_date.date' => '开始日期格式不正确',
            'end_date.required' => '结束日期不能为空',
            'end_date.date' => '结束日期格式不正确',
            'end_date.after_or_equal' => '结束日期必须大于或等于开始日期',
        ];
    }
}
