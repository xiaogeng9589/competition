<?php

namespace App\Http\Requests;

class GetMessagesRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return array_merge(
            $this->paginationRules(),
            [
                'is_read' => 'nullable|boolean',
                'type' => 'nullable|string',
            ]
        );
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return array_merge(
            $this->paginationMessages(),
            [
                'is_read.boolean' => '已读状态必须是布尔值',
                'type.string' => '消息类型必须是字符串',
            ]
        );
    }
}