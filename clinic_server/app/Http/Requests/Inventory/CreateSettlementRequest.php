<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class CreateSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['nullable', 'string', 'max:160'],
            'supplier_id' => ['required', 'integer'],
            'receipt_document_ids' => ['required', 'array', 'min:1', 'max:100'],
            'receipt_document_ids.*' => ['required', 'integer', 'distinct'],
            'invoice_no' => ['nullable', 'string', 'max:120'],
            'invoice_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'tax_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'difference_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
