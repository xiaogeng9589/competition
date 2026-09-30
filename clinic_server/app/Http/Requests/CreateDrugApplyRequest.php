<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateDrugApplyRequest extends FormRequest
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
            'title' => 'nullable|string|max:100',
            'remark' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.drug_id' => 'required|integer|exists:drug_infos,id,deleted_at,NULL',
            'items.*.quantity' => 'required|numeric|min:0.1',
            'items.*.remark' => 'nullable|string|max:200',
            'apply_time' => 'nullable|date',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'title.string' => '申请标题必须是字符串',
            'title.max' => '申请标题不能超过100个字符',
            'remark.string' => '申请备注必须是字符串',
            'remark.max' => '申请备注不能超过500个字符',
            'items.required' => '申请明细不能为空',
            'items.array' => '申请明细必须是数组格式',
            'items.min' => '申请明细至少包含一项',
            'items.*.drug_id.required' => '药品ID不能为空',
            'items.*.drug_id.integer' => '药品ID必须是整数',
            'items.*.drug_id.exists' => '药品不存在或已被删除',
            'items.*.quantity.required' => '申请数量不能为空',
            'items.*.quantity.numeric' => '申请数量必须是数字',
            'items.*.quantity.min' => '申请数量必须大于0.1',
            'items.*.remark.string' => '明细备注必须是字符串',
            'items.*.remark.max' => '明细备注不能超过200个字符',
            'apply_time.date' => '申请时间格式不正确',
        ];
    }
}