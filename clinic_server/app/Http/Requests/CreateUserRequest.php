<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateUserRequest extends FormRequest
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
            'clinic_id' => 'nullable|integer|min:1|exists:clinic_infos,id,deleted_at,NULL',
            'role_id' => 'nullable|integer|exists:roles,id,deleted_at,NULL',
            'memberships' => 'required|array|size:1',
            'memberships.*.clinic_id' => 'required|integer|min:1|exists:clinic_infos,id,deleted_at,NULL',
            'memberships.*.role_id' => 'required|integer|min:1|exists:roles,id,deleted_at,NULL',
            'memberships.*.is_primary' => 'nullable|boolean',
            'gender' => 'nullable|integer|in:0,1,2',
            'creator_id' => 'nullable|integer|exists:users,id,deleted_at,NULL',
            'avatar' => 'nullable|string|max:255',
            'status' => 'nullable|integer|in:0,1',
        ];
    }

    /**
     * 准备验证数据
     */
    protected function prepareForValidation(): void
    {
        // 将 clinic_id 为 0 的情况转换为 null
        if ($this->clinic_id === 0 || $this->clinic_id === '0') {
            $this->merge(['clinic_id' => null]);
        }
        if (! $this->has('memberships') && $this->input('clinic_id') && $this->input('role_id')) {
            $this->merge(['memberships' => [[
                'clinic_id' => (int) $this->input('clinic_id'),
                'role_id' => (int) $this->input('role_id'),
                'is_primary' => true,
            ]]]);
        }
    }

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
            'clinic_id.integer' => '诊所ID必须是整数',
            'clinic_id.exists' => '诊所不存在',
            'memberships.required' => '请至少分配一个门店身份',
            'role_id.integer' => '角色ID必须是整数',
            'role_id.exists' => '角色不存在',
            'gender.integer' => '性别必须是整数',
            'gender.in' => '性别值无效（0-未知，1-男，2-女）',
            'creator_id.integer' => '创建者ID必须是整数',
            'creator_id.exists' => '创建者不存在',
            'avatar.string' => '头像必须是字符串',
            'avatar.max' => '头像地址不能超过255个字符',
            'status.integer' => '状态必须是整数',
            'status.in' => '状态值无效（0-禁用，1-启用）',
        ];
    }
}
