<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 补充护理记录请求验证（护士）
 */
class SupplementNursingRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nursing_record' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'nursing_record.required' => '护理记录不能为空',
            'nursing_record.string' => '护理记录必须是字符串',
        ];
    }
}
