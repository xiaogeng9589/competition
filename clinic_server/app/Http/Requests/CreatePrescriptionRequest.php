<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreatePrescriptionRequest extends FormRequest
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
            'visit_id' => 'required|integer|exists:patient_visit_records,id,deleted_at,NULL',
            'amount' => 'nullable|numeric|between:0,99999999',
            'drug_items' => 'required|array|min:1',
            'drug_items.*.drug_id' => 'required|integer|exists:drug_infos,id,deleted_at,NULL',
            'drug_items.*.spec' => 'required|string|max:50',
            'drug_items.*.dosage' => 'required|numeric|min:0',
            'drug_items.*.dosage_unit' => 'nullable|string|max:20',
            'drug_items.*.usage' => 'nullable|string|max:50',
            'drug_items.*.drop_rate' => 'nullable|string|max:50',
            'drug_items.*.skin_test' => 'nullable|string|in:需皮试,免皮试,续用,阴性,阳性',
            'drug_items.*.group_no' => 'nullable|integer|between:0,99',
            'drug_items.*.remark' => 'nullable|string|max:200',
            'drug_items.*.unit' => 'required|string|max:20',
            'drug_items.*.frequency' => 'required|string|max:50',
            'drug_items.*.course' => 'required|integer|min:1',
            'drug_items.*.quantity' => 'required|numeric|min:0.1',
            'drug_items.*.is_split_sale' => 'nullable|boolean',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'visit_id.required' => '就诊记录ID不能为空',
            'visit_id.integer' => '就诊记录ID必须是整数',
            'visit_id.exists' => '就诊记录不存在或已被删除',
            'drug_items.required' => '药品明细不能为空',
            'drug_items.array' => '药品明细必须是数组格式',
            'drug_items.min' => '药品明细至少包含一项',
            'drug_items.*.drug_id.required' => '药品ID不能为空',
            'drug_items.*.drug_id.integer' => '药品ID必须是整数',
            'drug_items.*.drug_id.exists' => '药品不存在或已被删除',
            'drug_items.*.spec.required' => '药品规格不能为空',
            'drug_items.*.spec.string' => '药品规格必须是字符串',
            'drug_items.*.spec.max' => '药品规格不能超过50个字符',
            'drug_items.*.dosage.required' => '药品剂量不能为空',
            'drug_items.*.dosage.numeric' => '药品剂量必须是数字',
            'drug_items.*.dosage.min' => '药品剂量不能小于0',
            'drug_items.*.unit.required' => '药品单位不能为空',
            'drug_items.*.unit.string' => '药品单位必须是字符串',
            'drug_items.*.unit.max' => '药品单位不能超过20个字符',
            'drug_items.*.frequency.required' => '用药频次不能为空',
            'drug_items.*.frequency.string' => '用药频次必须是字符串',
            'drug_items.*.frequency.max' => '用药频次不能超过50个字符',
            'drug_items.*.course.required' => '疗程天数不能为空',
            'drug_items.*.course.integer' => '疗程天数必须是整数',
            'drug_items.*.course.min' => '疗程天数必须大于等于1',
            'drug_items.*.quantity.required' => '药品数量不能为空',
            'drug_items.*.quantity.numeric' => '药品数量必须是数字',
            'drug_items.*.quantity.min' => '药品数量必须大于0.1',
        ];
    }
}
