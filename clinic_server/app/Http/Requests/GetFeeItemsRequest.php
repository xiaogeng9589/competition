<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetFeeItemsRequest extends FormRequest
{
    /**
     * 判断用户是否有权限进行此请求
     */
    public function authorize(): bool
    {
        // 所有认证用户都可以查询费用列表（控制器中会根据权限过滤数据）
        return $this->user('sanctum') !== null;
    }

    /**
     * 获取验证规则
     */
    public function rules(): array
    {
        return [
            'patient_id' => 'nullable|integer|exists:patient_infos,id,deleted_at,NULL',
            'visit_id' => 'nullable|integer|exists:patient_visit_records,id,deleted_at,NULL',
            'type' => 'nullable|string|in:挂号费,诊疗费,检查费,药品费,护理费',
            'size' => 'nullable|integer|min:1|max:100',
        ];
    }

    /**
     * 获取验证错误的自定义消息
     */
    public function messages(): array
    {
        return [
            'patient_id.integer' => '患者ID必须是整数',
            'patient_id.exists' => '患者不存在',
            'visit_id.integer' => '就诊记录ID必须是整数',
            'visit_id.exists' => '就诊记录不存在',
            'type.in' => '费用类型必须是：挂号费、诊疗费、检查费、药品费、护理费之一',
            'size.integer' => '每页数量必须是整数',
            'size.min' => '每页数量至少为1',
            'size.max' => '每页数量最多为100',
        ];
    }
}
