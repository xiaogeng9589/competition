<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class SubmitTraceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['nullable', 'string', 'max:160'],
            'transaction_code' => ['required', 'string', 'max:50'],
            'biz_no' => ['nullable', 'string', 'max:120'],
            'payload' => ['required', 'array'],
        ];
    }
}
