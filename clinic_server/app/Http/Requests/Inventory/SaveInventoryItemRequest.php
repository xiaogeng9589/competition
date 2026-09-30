<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class SaveInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'item_type' => ['required', 'string', 'in:drug,consumable'],
            'drug_id' => ['nullable', 'integer', 'required_if:item_type,drug'],
            'item_code' => ['required', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:200'],
            'generic_name' => ['nullable', 'string', 'max:200'],
            'specification' => ['nullable', 'string', 'max:200'],
            'manufacturer' => ['nullable', 'string', 'max:200'],
            'minimum_unit' => ['required', 'string', 'max:30'],
            'warning_quantity' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
            'reference_cost' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
            'is_special' => ['nullable', 'boolean'],
            'trace_required' => ['nullable', 'boolean'],
            'enabled' => ['nullable', 'boolean'],
            'units' => ['nullable', 'array', 'max:20'],
            'units.*.unit_name' => ['required_with:units', 'string', 'max:30'],
            'units.*.conversion_to_minimum' => ['required_with:units', 'numeric', 'gt:0', 'decimal:0,4'],
        ];
    }
}
