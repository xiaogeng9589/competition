<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class InspectReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.qualified_qty' => ['required', 'numeric', 'min:0', 'decimal:0,4'],
            'items.*.pending_qty' => ['required', 'numeric', 'min:0', 'decimal:0,4'],
            'items.*.unqualified_qty' => ['required', 'numeric', 'min:0', 'decimal:0,4'],
        ];
    }
}
