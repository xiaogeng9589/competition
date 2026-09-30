<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
            'username' => 'required|string|max:50|unique:users,username',
            'password' => 'required|string|min:6|max:50',
            'real_name' => 'required|string|max:50',
            'phone' => 'required|string|max:20|unique:users,phone',
            'clinic_name' => 'required|string|max:100',
            'clinic_phone' => 'required|string|max:20',
            'clinic_address' => 'required|string|max:500',
        ];
    }

    /**
     * 准备验证数据
     */
    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'username.required' => '用户名不能为空',
            'username.string' => '用户名必须是字符串',
            'username.max' => '用户名不能超过50个字符',
            'username.unique' => '该用户名已被使用',
            'password.required' => '密码不能为空',
            'password.string' => '密码必须是字符串',
            'password.min' => '密码至少6个字符',
            'password.max' => '密码不能超过50个字符',
            'real_name.required' => '真实姓名不能为空',
            'real_name.string' => '真实姓名必须是字符串',
            'real_name.max' => '真实姓名不能超过50个字符',
            'phone.required' => '手机号不能为空',
            'phone.string' => '手机号必须是字符串',
            'phone.max' => '手机号不能超过20个字符',
            'phone.unique' => '该手机号已被使用',
            'clinic_name.required' => '诊所名称不能为空',
            'clinic_phone.required' => '诊所联系电话不能为空',
            'clinic_address.required' => '诊所地址不能为空',
        ];
    }
}
