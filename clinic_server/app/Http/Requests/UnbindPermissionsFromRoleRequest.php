<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UnbindPermissionsFromRoleRequest extends FormRequest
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
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'perm_ids' => 'required|array',
            'perm_ids.*' => 'integer|exists:permissions,id',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'perm_ids' => '权限ID列表',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'perm_ids.required' => '请选择要解绑的权限',
            'perm_ids.array' => '权限ID必须是数组格式',
            'perm_ids.*.exists' => '权限ID不存在',
        ];
    }
}
