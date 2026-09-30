<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendSystemMessageRequest extends FormRequest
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
            'title' => 'required|string|max:100',
            'content' => 'required|string|max:1000',
            'roles' => 'required|array',
            'roles.*' => 'string',
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'title.required' => '消息标题不能为空',
            'title.string' => '消息标题必须是字符串',
            'title.max' => '消息标题不能超过100个字符',
            'content.required' => '消息内容不能为空',
            'content.string' => '消息内容必须是字符串',
            'content.max' => '消息内容不能超过1000个字符',
            'roles.required' => '接收角色不能为空',
            'roles.array' => '接收角色必须是数组格式',
            'roles.*.string' => '角色代码必须是字符串',
            'clinic_id.integer' => '诊所ID必须是整数',
            'clinic_id.exists' => '诊所不存在或已被删除',
        ];
    }
}