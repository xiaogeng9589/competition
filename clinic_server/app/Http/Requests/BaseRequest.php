<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BaseRequest extends FormRequest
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
        return [];
    }

    /**
     * Get common pagination rules
     */
    protected function paginationRules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'size' => 'nullable|integer|min:1|max:100',
        ];
    }

    /**
     * Get common pagination messages
     */
    protected function paginationMessages(): array
    {
        return [
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'size.integer' => '每页条数必须是整数',
            'size.min' => '每页条数必须大于0',
            'size.max' => '每页条数不能超过100',
        ];
    }

    /**
     * Get common date range rules
     */
    protected function dateRangeRules(): array
    {
        return [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ];
    }

    /**
     * Get common date range messages
     */
    protected function dateRangeMessages(): array
    {
        return [
            'start_date.date' => '开始日期格式不正确',
            'end_date.date' => '结束日期格式不正确',
            'end_date.after_or_equal' => '结束日期必须大于或等于开始日期',
        ];
    }
}