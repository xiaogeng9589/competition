<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'new_password' => 'required|string|min:6|max:50',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'new_password.required' => '新密码不能为空',
            'new_password.string' => '新密码必须是字符串',
            'new_password.min' => '新密码至少6个字符',
            'new_password.max' => '新密码不能超过50个字符',
        ];
    }
}