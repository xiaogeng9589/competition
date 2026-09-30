<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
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
            'old_password' => 'required|string',
            'new_password' => 'required|string|min:6|max:50|different:old_password',
            'confirm_password' => 'required|string|same:new_password',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'old_password.required' => '旧密码不能为空',
            'old_password.string' => '旧密码必须是字符串',
            'new_password.required' => '新密码不能为空',
            'new_password.string' => '新密码必须是字符串',
            'new_password.min' => '新密码至少6个字符',
            'new_password.max' => '新密码不能超过50个字符',
            'new_password.different' => '新密码不能与旧密码相同',
            'confirm_password.required' => '确认密码不能为空',
            'confirm_password.string' => '确认密码必须是字符串',
            'confirm_password.same' => '确认密码与新密码不一致',
        ];
    }
}