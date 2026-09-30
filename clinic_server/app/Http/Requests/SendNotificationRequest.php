<?php

namespace App\Http\Requests;

class SendNotificationRequest extends BaseRequest
{
    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        if ($this->has('send_to_all')) {
            $val = $this->input('send_to_all');
            if ($val === 'true') {
                $this->merge(['send_to_all' => true]);
            } elseif ($val === 'false') {
                $this->merge(['send_to_all' => false]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:100',
            'content' => 'required|string|max:1000',
            'level' => 'required|in:info,success,warning,error',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer|exists:users,id',
            'roles' => 'nullable|array',
            'roles.*' => 'string',
            'send_to_all' => 'nullable|boolean',
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'title.required' => '通知标题不能为空',
            'title.max' => '通知标题不能超过100个字符',
            'content.required' => '通知内容不能为空',
            'content.max' => '通知内容不能超过1000个字符',
            'level.required' => '通知级别不能为空',
            'level.in' => '通知级别必须是 info、success、warning 或 error',
            'user_ids.array' => '用户ID必须是数组格式',
            'user_ids.*.integer' => '用户ID必须是整数',
            'user_ids.*.exists' => '指定的用户不存在',
            'roles.array' => '角色必须是数组格式',
            'roles.*.string' => '角色代码必须是字符串',
            'send_to_all.boolean' => '全部发送标识必须是布尔值',
            'clinic_id.integer' => '诊所ID必须是整数',
            'clinic_id.exists' => '诊所不存在或已被删除',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $hasUserIds = !empty($this->input('user_ids'));
            $hasRoles = !empty($this->input('roles'));
            $sendToAll = $this->boolean('send_to_all');

            if (!$hasUserIds && !$hasRoles && !$sendToAll) {
                $validator->errors()->add('target', '必须指定接收目标：user_ids、roles 或 send_to_all 至少填一个');
            }
        });
    }
}
