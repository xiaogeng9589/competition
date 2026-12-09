<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetDrugListRequest extends FormRequest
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
            'name' => 'nullable|string|max:100',
            'keyword' => 'nullable|string|max:100',
            'prescription_kind' => 'nullable|string|in:western,herbal,infusion,external,catalog',
            'status' => 'nullable|integer|in:0,1',
            'category_id' => 'nullable|integer',
            'catalog_group' => 'nullable|string|in:western,proprietary,herbal,infusion,external',
            'sort_by' => 'nullable|string|in:created_at,stock,sell_price,purchase_price,name',
            'sort_order' => 'nullable|string|in:asc,desc',
            'deprioritize_ids' => 'nullable|string|max:1000',
            'page' => 'nullable|integer|min:1',
            'size' => 'nullable|integer|min:1|max:500',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.string' => '药品名称必须是字符串',
            'name.max' => '药品名称不能超过100个字符',
            'status.integer' => '状态必须是整数',
            'status.in' => '状态只能是0(下架)或1(上架)',
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'size.integer' => '每页数量必须是整数',
            'size.min' => '每页数量必须大于0',
            'size.max' => '每页数量不能超过500',
        ];
    }
}
