<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['nullable', 'string', 'max:160'],
            'supplier_id' => ['nullable', 'integer'],
            'department_name' => ['nullable', 'string', 'max:120'],
            'applicant_id' => ['nullable', 'integer'],
            'receiver_id' => ['nullable', 'integer'],
            'signed_at' => ['nullable', 'date'],
            'remark' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.inventory_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['nullable', 'numeric', 'gt:0', 'decimal:0,4'],
            'items.*.batch_id' => ['nullable', 'integer'],
            'items.*.location_id' => ['nullable', 'integer'],
            'items.*.batch_no' => ['nullable', 'string', 'max:100'],
            'items.*.production_date' => ['nullable', 'date'],
            'items.*.expiry_date' => ['nullable', 'date'],
            'items.*.qualified_qty' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
            'items.*.pending_qty' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
            'items.*.unqualified_qty' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
            'items.*.actual_qty' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'decimal:0,4'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'between:0,1', 'decimal:0,4'],
        ];
    }
}
