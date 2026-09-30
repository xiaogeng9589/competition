<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DepartmentDestroyRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        $user = $this->user('sanctum');
        
        // 超级管理员或诊所管理员可以删除科室
        return $user !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        // 删除操作不需要额外参数
        return [];
    }
}
