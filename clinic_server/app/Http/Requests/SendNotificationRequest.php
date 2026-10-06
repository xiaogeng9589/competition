<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class SendNotificationRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return $this->user('sanctum')?->isSuperAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
            'content' => is_string($this->input('content')) ? trim($this->input('content')) : $this->input('content')]);
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:100',
            'content' => 'required|string|max:1000',
            'level' => 'required|in:info,success,warning,error',
            'target_type' => 'required|in:clinic,role,user',
            'clinic_id' => ['required_if:target_type,clinic', 'prohibited_unless:target_type,clinic', 'integer', Rule::exists('clinic_infos', 'id')->whereNull('deleted_at')],
            'roles' => 'required_if:target_type,role|prohibited_unless:target_type,role|array|min:1|max:100',
            'roles.*' => ['string', 'distinct', Rule::exists('roles', 'code')->where('scope_type', 'clinic')->where('status', 1)->whereNull('deleted_at'), Rule::notIn(['SUPER'])],
            'user_ids' => 'required_if:target_type,user|prohibited_unless:target_type,user|array|min:1|max:500',
            'user_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('status', 1)->whereNull('deleted_at')],
            'send_to_all' => 'prohibited',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => '通知标题不能为空', 'content.required' => '通知内容不能为空',
            'clinic_id.required_if' => '请选择目标诊所', 'roles.required_if' => '请至少选择一个角色',
            'user_ids.required_if' => '请至少选择一名人员',
        ];
    }
}
