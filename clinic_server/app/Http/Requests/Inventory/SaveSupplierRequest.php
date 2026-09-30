<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class SaveSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['nullable', 'string', 'max:160'],
            'supplier_code' => ['nullable', 'string', 'max:80'],
            'supplier_name' => ['required', 'string', 'max:200'],
            'uscc' => ['nullable', 'string', 'max:80'],
            'license_no' => ['nullable', 'string', 'max:120'],
            'license_valid_from' => ['nullable', 'date'],
            'license_valid_to' => ['nullable', 'date', 'after_or_equal:license_valid_from'],
            'contact_name' => ['nullable', 'string', 'max:80'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'qualifications' => ['nullable', 'array', 'max:20'],
            'qualifications.*.qual_type' => ['required_with:qualifications', 'string', 'max:80'],
            'qualifications.*.qual_no' => ['nullable', 'string', 'max:120'],
            'qualifications.*.valid_from' => ['nullable', 'date'],
            'qualifications.*.valid_to' => ['nullable', 'date'],
            'qualifications.*.file_url' => ['nullable', 'string', 'max:500'],
        ];
    }
}
