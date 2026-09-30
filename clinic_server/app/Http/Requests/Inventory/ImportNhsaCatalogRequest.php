<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class ImportNhsaCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'version' => ['required', 'string', 'max:80'],
            'rows' => ['required', 'array', 'min:1', 'max:10000'],
            'rows.*.med_list_codg' => ['required', 'string', 'max:80'],
            'rows.*.drug_name' => ['required', 'string', 'max:250'],
            'rows.*.generic_name' => ['nullable', 'string', 'max:250'],
            'rows.*.dosage_form' => ['nullable', 'string', 'max:100'],
            'rows.*.specification' => ['nullable', 'string', 'max:250'],
            'rows.*.manufacturer' => ['nullable', 'string', 'max:250'],
            'rows.*.effective_from' => ['nullable', 'date'],
            'rows.*.effective_to' => ['nullable', 'date'],
            'rows.*.active' => ['nullable', 'boolean'],
        ];
    }
}
