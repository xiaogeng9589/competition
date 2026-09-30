<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditStockCheckRequest extends FormRequest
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
            'audit_status' => 'required|integer|in:3,4',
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
            'audit_status' => '审核状态',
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
            'audit_status.required' => '审核状态不能为空',
            'audit_status.integer' => '审核状态必须是整数',
            'audit_status.in' => '审核状态必须是3（审核通过）或4（审核不通过）',
        ];
    }
}
