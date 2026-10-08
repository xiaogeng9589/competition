<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditPrescriptionRequest extends FormRequest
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
            'review_staff_id' => 'nullable|integer|min:1',
            'audit_status' => 'required|integer|in:2,7',
            'remark' => 'required_if:audit_status,7|nullable|string|max:200',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'audit_status.required' => '审核状态不能为空',
            'audit_status.integer' => '审核状态必须是整数',
            'audit_status.in' => '审核状态只能是2(通过)或7(退回)',
            'remark.required_if' => '退回处方时必须填写原因',
            'remark.string' => '审核备注必须是字符串',
            'remark.max' => '审核备注不能超过200个字符',
        ];
    }
}
