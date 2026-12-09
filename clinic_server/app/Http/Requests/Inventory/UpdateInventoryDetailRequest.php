<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInventoryDetailRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'generic_name' => ['nullable', 'string', 'max:100'],
            'specification' => ['nullable', 'string', 'max:50'],
            'manufacturer' => ['nullable', 'string', 'max:100'],
            'enabled' => ['sometimes', 'boolean'],
            'warning_quantity' => ['sometimes', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,4'],
            'type' => ['sometimes', 'string', 'max:50'],
            'unit' => ['sometimes', 'required', 'string', 'max:20'],
            'min_pack_qty' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'min_pack_unit' => ['sometimes', 'nullable', 'string', 'max:20'],
            'sell_price' => ['sometimes', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'allow_split_sale' => ['sometimes', 'boolean'],
            'split_price' => ['nullable', 'numeric', 'min:0', 'max:999999.9999', 'decimal:0,4', 'required_if:allow_split_sale,true'],
            'medicare_code' => ['nullable', 'string', 'max:50'],
            'storage_condition' => ['nullable', 'string', 'max:50'],
            'usage' => ['nullable', 'string', 'max:50'],
            'dosage' => ['nullable', 'string', 'max:30'],
            'dosage_unit' => ['nullable', 'string', 'max:20'],
            'frequency' => ['nullable', 'string', 'max:50'],
            'default_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'remark' => ['nullable', 'string', 'max:200'],
        ];
    }
}
