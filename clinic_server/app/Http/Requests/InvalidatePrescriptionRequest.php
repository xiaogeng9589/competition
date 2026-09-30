<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InvalidatePrescriptionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'invalid_reason' => 'required|string|max:200',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'invalid_reason.required' => '作废原因不能为空',
            'invalid_reason.string' => '作废原因必须是字符串',
            'invalid_reason.max' => '作废原因不能超过200个字符',
        ];
    }
}