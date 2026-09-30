<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetDrugApplyListRequest extends FormRequest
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
            'applicant_id' => 'nullable|integer|exists:users,id,deleted_at,NULL',
            'status' => 'nullable|integer|in:1,2,3,4',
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
            'applicant_id.integer' => '申请人ID必须是整数',
            'applicant_id.exists' => '申请人不存在或已被删除',
            'status.integer' => '状态必须是整数',
            'status.in' => '状态只能是1(待审核)、2(已通过)、3(已拒绝)或4(已取消)',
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
