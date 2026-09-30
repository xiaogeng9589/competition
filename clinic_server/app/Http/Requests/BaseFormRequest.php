<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * 基础 FormRequest 类：封装通用的验证失败响应
 */
class BaseFormRequest extends FormRequest
{
    /**
     * 验证失败时的统一响应（封装核心逻辑）
     */
    protected function failedValidation(Validator $validator)
    {
        // 构造统一的验证错误响应格式
        $response = [
            'code' => 422,
            'message' => $this->getErrorMessage($validator), // 自定义错误消息逻辑
            'data' => $validator->errors()->toArray(),
        ];

        // 抛出JSON响应异常，避免重定向
        throw new HttpResponseException(
            response()->json($response, 422)
        );
    }

    /**
     * 自定义错误消息优先级（可选扩展）
     * 优先返回自定义字段（如account）的错误，否则返回第一个错误
     */
    protected function getErrorMessage(Validator $validator): string
    {
        // 可根据业务需求扩展优先级，比如优先返回account、password等核心字段错误
        $priorityFields = ['account', 'password', 'phone', 'email'];
        
        foreach ($priorityFields as $field) {
            if ($validator->errors()->has($field)) {
                return $validator->errors()->first($field);
            }
        }

        // 无优先级错误，返回第一个错误
        return $validator->errors()->first();
    }

    /**
     * 默认授权逻辑（子类可重写）
     */
    public function authorize(): bool
    {
        return true; // 默认允许所有请求，子类可按需重写
    }
}