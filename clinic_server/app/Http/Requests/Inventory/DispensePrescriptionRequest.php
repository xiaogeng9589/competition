<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class DispensePrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'dispense_staff_id' => ['nullable', 'integer', 'min:1'],
            'prescription_id' => ['required', 'integer'],
            'idempotency_key' => ['nullable', 'string', 'max:160'],
            'remark' => ['nullable', 'string', 'max:500'],
        ];
    }
}
