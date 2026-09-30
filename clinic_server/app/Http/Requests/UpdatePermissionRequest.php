<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePermissionRequest extends FormRequest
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
        $id = $this->route('id');
        
        return [
            'name' => 'required|string|max:50|unique:permissions,name,' . $id,
            'code' => 'required|string|max:50|unique:permissions,code,' . $id,
            'parent_id' => 'nullable|integer|exists:permissions,id',
            'type' => 'required|integer|in:1,2',
            'description' => 'nullable|string|max:200',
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
            'name' => '权限名称',
            'code' => '权限编码',
            'parent_id' => '父级权限ID',
            'type' => '权限类型',
            'description' => '权限描述',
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
            'name.required' => '权限名称不能为空',
            'name.unique' => '权限名称已存在',
            'code.required' => '权限编码不能为空',
            'code.unique' => '权限编码已存在',
            'type.in' => '权限类型只能是1（菜单）或2（按钮）',
        ];
    }
}
