<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CashSettlementRequest extends FormRequest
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
            'patient_id' => 'required|integer|exists:patient_infos,id,deleted_at,NULL',
            'fee_item_ids' => 'required|array',
            'fee_item_ids.*' => 'integer|exists:fee_items,id,deleted_at,NULL',
            'received_amount' => 'required|numeric|min:0',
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
            'patient_id' => '患者ID',
            'fee_item_ids' => '费用项目ID列表',
            'received_amount' => '收款金额',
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
            'patient_id.required' => '患者ID不能为空',
            'patient_id.exists' => '患者不存在',
            'fee_item_ids.required' => '费用项目ID列表不能为空',
            'fee_item_ids.array' => '费用项目ID必须是数组格式',
            'fee_item_ids.*.exists' => '费用项目不存在',
            'received_amount.required' => '收款金额不能为空',
            'received_amount.numeric' => '收款金额必须是数字',
            'received_amount.min' => '收款金额不能小于0',
        ];
    }
}
