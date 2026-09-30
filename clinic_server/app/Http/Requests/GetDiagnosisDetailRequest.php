<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetDiagnosisDetailRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        // 所有认证用户都可以查询诊断详情（控制器中会根据权限过滤数据）
        return $this->user('sanctum') !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        // 获取详情不需要额外参数，ID 从路由获取
        return [];
    }
}
