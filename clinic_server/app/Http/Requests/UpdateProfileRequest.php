<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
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
        $userId = $this->user('sanctum')?->id;

        return [
            'username' => 'nullable|string|max:50|unique:users,username,' . $userId,
            'real_name' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:20|unique:users,phone,' . $userId,
            'gender' => 'nullable|integer|in:0,1,2',
            'avatar' => 'nullable|string|max:255',
            'avatar_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'username.string' => '用户名必须是字符串',
            'username.max' => '用户名不能超过50个字符',
            'username.unique' => '该用户名已被使用',
            'real_name.string' => '真实姓名必须是字符串',
            'real_name.max' => '真实姓名不能超过50个字符',
            'phone.string' => '手机号必须是字符串',
            'phone.max' => '手机号不能超过20个字符',
            'phone.unique' => '该手机号已被使用',
            'gender.integer' => '性别必须是整数',
            'gender.in' => '性别值无效（0-未知，1-男，2-女）',
            'avatar.string' => '头像必须是字符串',
            'avatar.max' => '头像地址不能超过255个字符',
        ];
    }
}
