<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        $rules = [
            'generic_name'       => 'required|string|max:255',
            'trade_name'         => 'nullable|string|max:255',
            'approval_number'    => 'required|string|max:50|unique:medicines,approval_number' . ($id ? ",{$id}" : ''),
            'type'               => 'required|string|max:50',
            'sub_type'           => 'nullable|string|max:50',
            'department_id'      => 'nullable|integer',
            'dosage_form'        => 'required|string|max:50',
            'manufacturer'       => 'required|string|max:255',
            'barcode'            => 'nullable|string|max:50',
            'dosage'             => 'nullable|numeric|min:0',
            'dosage_unit'        => 'nullable|string|max:10',
            'default_usage'      => 'nullable|string|max:50',
            'default_dosage'     => 'nullable|string|max:30',
            'default_dosage_unit'=> 'nullable|string|max:20',
            'default_frequency'  => 'nullable|string|max:50',
            'default_days'       => 'nullable|integer|min:1|max:365',
            'default_remark'     => 'nullable|string|max:200',
            'min_pack_qty'       => 'required|integer|min:1',
            'min_pack_unit'      => 'required|string|max:10',
            'pack_unit'          => 'required|string|max:10',
            'drug_code'          => 'nullable|string|max:50|unique:medicines,drug_code' . ($id ? ",{$id}" : ''),
            'trace_code_flag'    => 'required|in:0,1',
            'trace_code_prefix'  => 'nullable|string|max:20',
            'label'              => 'nullable|string|max:255',
            'prescription_type'  => 'required|string|max:20',
            'controlled_drug'    => 'nullable|string|max:50',
            'antibacterial_drug' => 'nullable|in:0,1',
            'ddd_value'          => 'nullable|numeric|min:0',
            'pricing_mode'       => 'required|string|max:20',
            'retail_price'       => 'required|numeric|min:0',
            'allow_split_sale'   => 'required|in:0,1',
            'split_price'        => 'nullable|numeric|min:0',
            'input_tax_rate'     => 'required|numeric|min:0|max:100',
            'output_tax_rate'    => 'required|numeric|min:0|max:100',
            'medical_insurance_code'         => 'nullable|string|max:50',
            'medical_insurance_name'         => 'nullable|string|max:255',
            'medical_insurance_spec'         => 'nullable|string|max:255',
            'medical_insurance_manufacturer' => 'nullable|string|max:255',
            'medical_insurance_approval'     => 'nullable|string|max:50',
            'medical_insurance_price'        => 'nullable|string|max:50',
            'medical_insurance_limit_price'  => 'nullable|string|max:50',
            'medical_insurance_settlement'   => 'required|string|max:20',
            'remarks'                        => 'nullable|string',
            'status'                         => 'nullable|in:0,1',
        ];

        // 拆零销售时，拆零单价必填
        if ($this->input('allow_split_sale') == 1) {
            $rules['split_price'] = 'required|numeric|min:0';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'generic_name.required'       => '通用名不能为空',
            'approval_number.required'    => '批准文号不能为空',
            'approval_number.unique'      => '批准文号已存在',
            'type.required'               => '药品类型不能为空',
            'dosage_form.required'        => '剂型不能为空',
            'manufacturer.required'       => '生产厂家不能为空',
            'min_pack_qty.required'       => '最小包装数量不能为空',
            'min_pack_qty.min'            => '最小包装数量至少为1',
            'min_pack_unit.required'      => '最小包装单位不能为空',
            'pack_unit.required'          => '包装单位不能为空',
            'drug_code.unique'            => '商品编码已存在',
            'trace_code_flag.required'    => '药品标识码不能为空',
            'prescription_type.required'  => '处方药/OTC类型不能为空',
            'pricing_mode.required'       => '定价模式不能为空',
            'retail_price.required'       => '零售价格不能为空',
            'retail_price.min'            => '零售价格不能小于0',
            'allow_split_sale.required'   => '请选择是否允许拆零销售',
            'split_price.required'        => '允许拆零销售时，拆零单价不能为空',
            'input_tax_rate.required'     => '进项税率不能为空',
            'output_tax_rate.required'    => '销项税率不能为空',
            'medical_insurance_settlement.required' => '医保结算方式不能为空',
        ];
    }
}
