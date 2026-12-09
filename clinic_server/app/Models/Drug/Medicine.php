<?php

namespace App\Models\Drug;
use App\Models\Clinic\ClinicDepartment;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Medicine extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'generic_name',
        'trade_name',
        'approval_number',
        'type',
        'sub_type',
        'department_id',
        'dosage_form',
        'manufacturer',
        'barcode',
        'dosage',
        'dosage_unit',
        'default_usage',
        'default_dosage',
        'default_dosage_unit',
        'default_frequency',
        'default_days',
        'default_remark',
        'min_pack_qty',
        'min_pack_unit',
        'pack_unit',
        'drug_code',
        'trace_code_flag',
        'trace_code_prefix',
        'label',
        'prescription_type',
        'controlled_drug',
        'antibacterial_drug',
        'ddd_value',
        'pricing_mode',
        'retail_price',
        'allow_split_sale',
        'split_price',
        'input_tax_rate',
        'output_tax_rate',
        'medical_insurance_code',
        'insurance_type',
        'insurance_category',
        'medical_insurance_name',
        'medical_insurance_spec',
        'medical_insurance_manufacturer',
        'medical_insurance_approval',
        'medical_insurance_price',
        'medical_insurance_limit_price',
        'medical_insurance_settlement',
        'insurance_remark',
        'remarks',
        'status',
    ];

    protected $casts = [
        'department_id' => 'integer',
        'dosage' => 'decimal:2',
        'default_days' => 'integer',
        'min_pack_qty' => 'integer',
        'trace_code_flag' => 'integer',
        'antibacterial_drug' => 'integer',
        'ddd_value' => 'decimal:2',
        'retail_price' => 'decimal:2',
        'allow_split_sale' => 'integer',
        'split_price' => 'decimal:4',
        'input_tax_rate' => 'decimal:2',
        'output_tax_rate' => 'decimal:2',
        'status' => 'integer',
    ];

    // 关联科室
    public function department(): BelongsTo
    {
        return $this->belongsTo(ClinicDepartment::class, 'department_id');
    }

    // 作用域：启用
    public function scopeEnabled($query)
    {
        return $query->where('status', 1);
    }
}
