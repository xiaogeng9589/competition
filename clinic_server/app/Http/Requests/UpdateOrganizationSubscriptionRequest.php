<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrganizationSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'edition_code' => ['required', Rule::exists('clinic_editions', 'code')->where('status', 1)],
            'max_clinics' => ['required', 'integer', 'min:1', 'max:999'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'primary_clinic_id' => ['required', 'integer', 'exists:clinic_infos,id,deleted_at,NULL'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'edition_code.required' => '请选择诊所版本',
            'edition_code.exists' => '诊所版本不存在或已停用',
            'max_clinics.required' => '请填写门店上限',
            'primary_clinic_id.required' => '请选择主门店',
            'expires_at.after' => '到期时间必须晚于开始时间',
            'reason.required' => '人工授权必须填写原因',
        ];
    }
}
