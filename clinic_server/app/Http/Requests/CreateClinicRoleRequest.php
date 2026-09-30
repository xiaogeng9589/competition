<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateClinicRoleRequest extends FormRequest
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
            'name' => 'required|string|max:50',
            'code' => 'required|string|max:50|regex:/^[A-Z_]+$/',
            'description' => 'nullable|string|max:200',
            'perm_ids' => 'nullable|array',
            'perm_ids.*' => 'integer|exists:permissions,id,deleted_at,NULL',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => '角色名称不能为空',
            'name.string' => '角色名称必须是字符串',
            'name.max' => '角色名称不能超过50个字符',
            'code.required' => '角色编码不能为空',
            'code.string' => '角色编码必须是字符串',
            'code.max' => '角色编码不能超过50个字符',
            'code.regex' => '角色编码只能包含大写字母和下划线',
            'description.string' => '角色描述必须是字符串',
            'description.max' => '角色描述不能超过200个字符',
            'perm_ids.array' => '权限ID必须是数组格式',
            'perm_ids.*.integer' => '权限ID必须是整数',
            'perm_ids.*.exists' => '权限不存在或已被删除',
        ];
    }
}
