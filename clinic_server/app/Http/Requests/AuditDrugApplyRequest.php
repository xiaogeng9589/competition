<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditDrugApplyRequest extends FormRequest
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
            'audit_status' => 'required|integer|in:2,3',
            'reject_reason' => 'nullable|string|max:200',
            'items' => 'required_if:audit_status,2|array',
            'items.*.item_id' => 'required_if:audit_status,2|integer|exists:drug_apply_items,id,deleted_at,NULL',
            'items.*.actual_quantity' => 'required_if:audit_status,2|numeric|min:0',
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
            'audit_status.in' => '审核状态只能是2(通过)或3(拒绝)',
            'reject_reason.string' => '拒绝原因必须是字符串',
            'reject_reason.max' => '拒绝原因不能超过200个字符',
            'items.required_if' => '审核通过时必须提供明细信息',
            'items.array' => '明细信息必须是数组格式',
            'items.*.item_id.required_if' => '明细ID不能为空',
            'items.*.item_id.integer' => '明细ID必须是整数',
            'items.*.item_id.exists' => '明细记录不存在或已被删除',
            'items.*.actual_quantity.required_if' => '实际数量不能为空',
            'items.*.actual_quantity.numeric' => '实际数量必须是数字',
            'items.*.actual_quantity.min' => '实际数量不能小于0',
        ];
    }
}