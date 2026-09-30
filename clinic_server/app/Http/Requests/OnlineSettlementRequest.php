<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OnlineSettlementRequest extends FormRequest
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
            'pay_channel' => 'required|string|in:微信,支付宝',
            'pay_no' => 'required|string|max:100',
            'pay_time' => 'required|date',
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
            'pay_channel' => '支付渠道',
            'pay_no' => '支付流水号',
            'pay_time' => '支付时间',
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
            'pay_channel.required' => '支付渠道不能为空',
            'pay_channel.in' => '支付渠道必须是微信或支付宝',
            'pay_no.required' => '支付流水号不能为空',
            'pay_no.string' => '支付流水号必须是字符串',
            'pay_no.max' => '支付流水号不能超过100个字符',
            'pay_time.required' => '支付时间不能为空',
            'pay_time.date' => '支付时间格式不正确',
        ];
    }
}
