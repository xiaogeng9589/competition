<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssignRolePermissionsRequest extends FormRequest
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
            'perm_ids' => 'required|array',
            'perm_ids.*' => 'integer|exists:permissions,id,deleted_at,NULL',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'perm_ids.required' => '请选择要分配的权限',
            'perm_ids.array' => '权限ID必须是数组格式',
            'perm_ids.*.integer' => '权限ID必须是整数',
            'perm_ids.*.exists' => '权限不存在或已被删除',
        ];
    }
}
