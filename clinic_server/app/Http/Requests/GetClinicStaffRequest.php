<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetClinicStaffRequest extends FormRequest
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
            'keyword' => 'nullable|string|max:100',
            'role_id' => 'nullable|integer|exists:roles,id,deleted_at,NULL',
            'page' => 'nullable|integer|min:1',
            'size' => 'nullable|integer|min:1|max:100',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'keyword.string' => '关键词必须是字符串',
            'keyword.max' => '关键词不能超过100个字符',
            'role_id.integer' => '角色ID必须是整数',
            'role_id.exists' => '角色不存在或已被删除',
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'size.integer' => '每页数量必须是整数',
            'size.min' => '每页数量必须大于0',
            'size.max' => '每页数量不能超过100',
        ];
    }
}
