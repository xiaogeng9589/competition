<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDrugRequest extends FormRequest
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
            'category_id' => 'nullable|exists:drug_categories,id',
            'name' => 'nullable|string|max:100',
            'code' => 'nullable|string|max:50',
            'generic_name' => 'nullable|string|max:100',
            'spec' => 'nullable|string|max:50',
            'dosage_form' => 'nullable|string|max:50',
            'manufacturer' => 'nullable|string|max:100',
            'batch_no' => 'nullable|string|max:50',
            'expiry_date' => 'nullable|date',
            'purchase_price' => 'nullable|numeric|min:0',
            'sell_price' => 'nullable|numeric|min:0',
            'stock' => 'nullable|numeric|min:0',
            'min_stock' => 'nullable|numeric|min:0',
            'max_stock' => 'nullable|numeric|min:0',
            'type' => 'nullable|string|max:50',
            'warning_stock' => 'nullable|numeric|min:0',
            'allow_split_sale' => 'nullable|integer|in:0,1',
            'split_price' => 'nullable|numeric|min:0',
            'min_pack_qty' => 'nullable|integer|min:1',
            'min_pack_unit' => 'nullable|string|max:20',
            'usage' => 'nullable|string|max:50',
            'dosage' => 'nullable|string|max:30',
            'dosage_unit' => 'nullable|string|max:20',
            'frequency' => 'nullable|string|max:50',
            'default_days' => 'nullable|integer|min:1|max:365',
            'remark' => 'nullable|string|max:200',
            'storage_condition' => 'nullable|string|max:20',
            'is_light_sensitive' => 'nullable|boolean',
            'temperature_min' => 'nullable|numeric',
            'temperature_max' => 'nullable|numeric',
            'humidity_min' => 'nullable|numeric',
            'humidity_max' => 'nullable|numeric',
            'is_special_drug' => 'nullable|boolean',
            'special_drug_type' => 'nullable|string|max:50',
            'supplier_name' => 'nullable|string|max:100',
            'medicare_code' => 'nullable|string|max:50',
            'medicare_type' => 'nullable|in:A,B,C',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'category_id.exists' => '药品分类不存在',
            'name.string' => '药品名称必须是字符串',
            'name.max' => '药品名称不能超过100个字符',
            'code.string' => '药品编码必须是字符串',
            'code.max' => '药品编码不能超过50个字符',
            'generic_name.string' => '通用名必须是字符串',
            'generic_name.max' => '通用名不能超过100个字符',
            'spec.string' => '药品规格必须是字符串',
            'spec.max' => '药品规格不能超过50个字符',
            'dosage_form.string' => '剂型必须是字符串',
            'dosage_form.max' => '剂型不能超过50个字符',
            'manufacturer.string' => '生产厂家必须是字符串',
            'manufacturer.max' => '生产厂家不能超过100个字符',
            'batch_no.string' => '批次号必须是字符串',
            'batch_no.max' => '批次号不能超过50个字符',
            'expiry_date.date' => '有效期格式不正确',
            'purchase_price.numeric' => '进货价必须是数字',
            'purchase_price.min' => '进货价不能小于0',
            'sell_price.numeric' => '销售价必须是数字',
            'sell_price.min' => '销售价不能小于0',
            'stock.numeric' => '库存必须是数字',
            'stock.min' => '库存不能小于0',
            'min_stock.numeric' => '最小库存必须是数字',
            'min_stock.min' => '最小库存不能小于0',
            'max_stock.numeric' => '最大库存必须是数字',
            'max_stock.min' => '最大库存不能小于0',
            'type.string' => '药品类型必须是字符串',
            'type.max' => '药品类型不能超过50个字符',
            'warning_stock.numeric' => '预警库存必须是数字',
            'warning_stock.min' => '预警库存不能小于0',
            'allow_split_sale.integer' => '拆售标识必须是整数',
            'allow_split_sale.in' => '拆售标识只能是0或1',
            'split_price.numeric' => '拆售单价必须是数字',
            'split_price.min' => '拆售单价不能小于0',
            'min_pack_qty.integer' => '最小包装数量必须是整数',
            'min_pack_qty.min' => '最小包装数量不能小于1',
            'min_pack_unit.string' => '拆售单位必须是字符串',
            'min_pack_unit.max' => '拆售单位不能超过20个字符',
        ];
    }
}
