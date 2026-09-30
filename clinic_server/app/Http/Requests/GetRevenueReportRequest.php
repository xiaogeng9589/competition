<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetRevenueReportRequest extends FormRequest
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
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => 'nullable|string|in:daily,monthly,yearly',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => '统计类型',
            'start_date' => '开始日期',
            'end_date' => '结束日期',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => '统计类型不能为空',
            'type.in' => '统计类型必须是daily（按日）、monthly（按月）或yearly（按年）',
            'start_date.required' => '开始日期不能为空',
            'start_date.date' => '开始日期格式不正确',
            'end_date.required' => '结束日期不能为空',
            'end_date.date' => '结束日期格式不正确',
            'end_date.after_or_equal' => '结束日期不能早于开始日期',
        ];
    }
}
