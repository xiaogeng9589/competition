<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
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
        $userId = $this->route('id');

        return [
            'username' => 'sometimes|string|max:50|unique:users,username,'.$userId,
            'real_name' => 'sometimes|string|max:50',
            'phone' => 'sometimes|string|max:20|unique:users,phone,'.$userId,
            'clinic_id' => 'nullable|integer|min:1|exists:clinic_infos,id,deleted_at,NULL',
            'role_id' => 'nullable|integer|min:1|exists:roles,id,deleted_at,NULL',
            'memberships' => 'sometimes|array|size:1',
            'memberships.*.clinic_id' => 'required|integer|min:1|exists:clinic_infos,id,deleted_at,NULL',
            'memberships.*.role_id' => 'required|integer|min:1|exists:roles,id,deleted_at,NULL',
            'memberships.*.is_primary' => 'nullable|boolean',
            'gender' => 'nullable|integer|in:0,1,2',
            'avatar' => 'nullable|string|max:255',
            'status' => 'nullable|integer|in:0,1',
            'password' => 'nullable|string|min:6|max:50',
        ];
    }

    /**
     * 准备验证数据
     */
    protected function prepareForValidation(): void
    {
        // 将 clinic_id 和 role_id 为 0 的情况转换为 null
        if ($this->has('clinic_id') && ($this->clinic_id === 0 || $this->clinic_id === '0')) {
            $this->merge(['clinic_id' => null]);
        }
        if ($this->has('role_id') && ($this->role_id === 0 || $this->role_id === '0')) {
            $this->merge(['role_id' => null]);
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
            'username.string' => '用户名必须是字符串',
            'username.max' => '用户名不能超过50个字符',
            'username.unique' => '该用户名已被使用',
            'real_name.string' => '真实姓名必须是字符串',
            'real_name.max' => '真实姓名不能超过50个字符',
            'phone.string' => '手机号必须是字符串',
            'phone.max' => '手机号不能超过20个字符',
            'phone.unique' => '该手机号已被使用',
            'clinic_id.integer' => '诊所ID必须是整数',
            'clinic_id.min' => '诊所ID必须大于0',
            'clinic_id.exists' => '诊所不存在',
            'role_id.integer' => '角色ID必须是整数',
            'role_id.min' => '角色ID必须大于0',
            'role_id.exists' => '角色不存在',
            'gender.integer' => '性别必须是整数',
            'gender.in' => '性别值无效（0-未知，1-男，2-女）',
            'avatar.string' => '头像必须是字符串',
            'avatar.max' => '头像地址不能超过255个字符',
            'status.integer' => '状态必须是整数',
            'status.in' => '状态值无效（0-禁用，1-启用）',
            'password.string' => '密码必须是字符串',
            'password.min' => '密码至少6个字符',
            'password.max' => '密码不能超过50个字符',
        ];
    }
}
