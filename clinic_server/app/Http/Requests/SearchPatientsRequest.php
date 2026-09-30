<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchPatientsRequest extends FormRequest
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
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
            'name' => 'nullable|string|max:50',
            'id_card' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'page' => 'nullable|integer|min:1',
            'size' => 'nullable|integer|min:1|max:100',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'clinic_id.integer' => '诊所ID必须是整数',
            'clinic_id.exists' => '诊所不存在或已被删除',
            'name.string' => '患者姓名必须是字符串',
            'name.max' => '患者姓名不能超过50个字符',
            'id_card.string' => '身份证号必须是字符串',
            'id_card.max' => '身份证号不能超过20个字符',
            'phone.string' => '手机号必须是字符串',
            'phone.max' => '手机号不能超过20个字符',
            'page.integer' => '页码必须是整数',
            'page.min' => '页码必须大于0',
            'size.integer' => '每页数量必须是整数',
            'size.min' => '每页数量必须大于0',
            'size.max' => '每页数量不能超过100',
        ];
    }
}
