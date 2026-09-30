<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateDrugOutStockRequest extends FormRequest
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
            'prescription_id' => 'nullable|integer|exists:prescription_orders,id,deleted_at,NULL',
            'quantity' => 'required|numeric|min:0.1',
            'type' => 'required|string|in:处方,领用,其他',
            'recipient_id' => 'nullable|integer|exists:users,id,deleted_at,NULL',
            'out_time' => 'nullable|date',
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
            'prescription_id' => '处方单ID',
            'quantity' => '出库数量',
            'type' => '出库类型',
            'recipient_id' => '领用人ID',
            'out_time' => '出库时间',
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
            'prescription_id.exists' => '处方单不存在',
            'quantity.required' => '出库数量不能为空',
            'quantity.numeric' => '出库数量必须是数字',
            'quantity.min' => '出库数量不能小于0.1',
            'type.required' => '出库类型不能为空',
            'type.in' => '出库类型必须是处方、领用或其他',
            'recipient_id.exists' => '领用人不存在',
            'out_time.date' => '出库时间格式不正确',
        ];
    }
}
