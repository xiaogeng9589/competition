<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndexRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        // 所有认证用户都可以查询诊所列表
        return $this->user('sanctum') !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'size' => 'nullable|integer|min:1|max:100',
            'keyword' => 'nullable|string|max:255',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'page.integer' => '页码必须是整数',
            'page.min' => '页码至少为1',
            'size.integer' => '每页数量必须是整数',
            'size.min' => '每页数量至少为1',
            'size.max' => '每页数量最多为100',
            'keyword.string' => '关键词必须是字符串',
            'keyword.max' => '关键词不能超过255个字符',
        ];
    }
}
