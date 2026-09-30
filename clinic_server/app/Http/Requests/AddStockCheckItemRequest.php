<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddStockCheckItemRequest extends FormRequest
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
            'actual_quantity' => 'required|numeric|min:0',
            'reason' => 'nullable|string|max:200',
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
            'actual_quantity' => '实际数量',
            'reason' => '差异原因',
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
            'actual_quantity.required' => '实际数量不能为空',
            'actual_quantity.numeric' => '实际数量必须是数字',
            'actual_quantity.min' => '实际数量不能小于0',
            'reason.string' => '差异原因必须是字符串',
            'reason.max' => '差异原因不能超过200个字符',
        ];
    }
}
