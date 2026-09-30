<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetDrugApplyRecordsRequest extends FormRequest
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
            'drug_id' => 'nullable|integer|exists:drug_infos,id,deleted_at,NULL',
            'applicant_id' => 'nullable|integer|exists:users,id,deleted_at,NULL',
            'drug_name' => 'nullable|string|max:100',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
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
            'drug_id.integer' => '药品ID必须是整数',
            'drug_id.exists' => '药品不存在或已被删除',
            'applicant_id.integer' => '申请人ID必须是整数',
            'applicant_id.exists' => '申请人不存在或已被删除',
            'drug_name.string' => '药品名称必须是字符串',
            'drug_name.max' => '药品名称不能超过100个字符',
            'start_date.date' => '开始日期格式不正确',
            'end_date.date' => '结束日期格式不正确',
            'end_date.after_or_equal' => '结束日期必须大于或等于开始日期',
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'size.integer' => '每页数量必须是整数',
            'size.min' => '每页数量必须大于0',
            'size.max' => '每页数量不能超过100',
        ];
    }
}
