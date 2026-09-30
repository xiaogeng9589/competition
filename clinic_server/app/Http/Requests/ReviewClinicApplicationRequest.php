<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewClinicApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'remark' => ['nullable', 'string', 'max:500'],
            'trial_months' => ['nullable', 'integer', 'in:1,2,3'],
        ];
    }

    public function messages(): array
    {
        return [
            'remark.max' => '审核备注不能超过500个字符',
            'trial_months.in' => '免费试用期只能选择1、2或3个月',
        ];
    }
}
