<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreatePatientRequest extends FormRequest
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
            'name' => 'required|string|max:50',
            'gender' => 'required|integer|in:0,1,2',
            'age' => 'required|integer|min:0|max:150',
            'age_months' => 'nullable|integer|min:0|max:11',
            'id_card' => 'nullable|string|max:20|unique:patient_infos,id_card,NULL,id,deleted_at,NULL',
            'archive_no' => 'nullable|string|max:50',
            'source' => 'nullable|string|max:50',
            'ethnicity' => 'nullable|string|max:30',
            'marital_status' => 'nullable|string|max:20',
            'height' => 'nullable|numeric|min:0|max:300',
            'weight' => 'nullable|numeric|min:0|max:1000',
            'nationality' => 'nullable|string|max:50',
            'category' => 'nullable|string|max:50',
            'occupation' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'work_unit' => 'nullable|string|max:100',
            'wechat' => 'nullable|string|max:100',
            'enterprise_wechat' => 'nullable|string|max:100',
            'guardian_name' => 'nullable|string|max:50',
            'arrival' => 'nullable|string|max:50',
            'phone_prefix' => 'nullable|string|max:10',
            'cert_type' => 'nullable|string|max:30',
            'phone' => 'required|string|max:20',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string|max:500',
            'past_history' => 'nullable|string',
            'allergy_history' => 'nullable|string',
            'insurance_no' => 'nullable|string|max:50',
            'clinic_id' => 'required|integer|exists:clinic_infos,id,deleted_at,NULL',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => '患者姓名不能为空',
            'name.string' => '患者姓名必须是字符串',
            'name.max' => '患者姓名不能超过50个字符',
            'gender.required' => '性别不能为空',
            'gender.integer' => '性别必须是整数',
            'gender.in' => '性别只能是0(未知)、1(男)或2(女)',
            'age.required' => '年龄不能为空',
            'age.integer' => '年龄必须是整数',
            'age.min' => '年龄不能小于0',
            'age.max' => '年龄不能超过150',
            'id_card.string' => '身份证号必须是字符串',
            'id_card.max' => '身份证号不能超过20个字符',
            'id_card.unique' => '身份证号已存在',
            'phone.required' => '手机号不能为空',
            'phone.string' => '手机号必须是字符串',
            'phone.max' => '手机号不能超过20个字符',
            'address.string' => '地址必须是字符串',
            'address.max' => '地址不能超过500个字符',
            'past_history.string' => '既往病史必须是字符串',
            'allergy_history.string' => '过敏史必须是字符串',
            'insurance_no.string' => '医保号必须是字符串',
            'insurance_no.max' => '医保号不能超过50个字符',
            'clinic_id.required' => '诊所ID不能为空',
            'clinic_id.integer' => '诊所ID必须是整数',
            'clinic_id.exists' => '诊所不存在或已被删除',
        ];
    }
}
