<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateDrugInStockRequest extends FormRequest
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
            'drug_id' => 'required|integer|exists:drug_infos,id,deleted_at,NULL',
            'quantity' => 'required|numeric|min:0.1',
            'price' => 'required|numeric|min:0',
            'batch_no' => 'required|string|max:50',
            'expiry_date' => 'required|date|after:today',
            'manufacturer' => 'required|string|max:100',
            'in_time' => 'nullable|date',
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
            'drug_id' => '药品ID',
            'quantity' => '入库数量',
            'price' => '采购价格',
            'batch_no' => '批次号',
            'expiry_date' => '有效期',
            'manufacturer' => '生产厂家',
            'in_time' => '入库时间',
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
            'drug_id.required' => '药品ID不能为空',
            'drug_id.exists' => '药品不存在',
            'quantity.required' => '入库数量不能为空',
            'quantity.numeric' => '入库数量必须是数字',
            'quantity.min' => '入库数量不能小于0.1',
            'price.required' => '采购价格不能为空',
            'price.numeric' => '采购价格必须是数字',
            'price.min' => '采购价格不能小于0',
            'batch_no.required' => '批次号不能为空',
            'batch_no.max' => '批次号不能超过50个字符',
            'expiry_date.required' => '有效期不能为空',
            'expiry_date.date' => '有效期格式不正确',
            'expiry_date.after' => '有效期必须晚于今天',
            'manufacturer.required' => '生产厂家不能为空',
            'manufacturer.max' => '生产厂家不能超过100个字符',
            'in_time.date' => '入库时间格式不正确',
        ];
    }
}
