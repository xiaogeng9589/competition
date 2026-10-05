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
            'sell_price' => ['sometimes', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'allow_split_sale' => ['sometimes', 'boolean'],
            'split_price' => ['nullable', 'numeric', 'min:0', 'max:999999.9999', 'decimal:0,4', 'required_if:allow_split_sale,true'],
            'medicare_code' => ['nullable', 'string', 'max:50'],
            'storage_condition' => ['nullable', 'string', 'max:50'],
        ];
    }
}
