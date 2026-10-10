<?php

namespace App\Models\Patient;
use App\Models\Clinic\ClinicInfo;
use App\Models\Drug\DrugInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionDrugItem extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'prescription_id',
        'clinic_id',
        'drug_id',
        'spec',
        'dosage',
        'dosage_unit',
        'usage',
        'group_no',
        'drop_rate',
        'skin_test',
        'remark',
        'unit',
        'frequency',
        'course',
        'quantity',
        'unit_price',
        'amount',
        'medicare_type',
        'is_split_sale'
    ];

    protected $casts = [
        'prescription_id' => 'integer',
        'clinic_id' => 'integer',
        'drug_id' => 'integer',
        'dosage' => 'decimal:2',
        'group_no' => 'integer',
        'course' => 'integer',
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'is_split_sale' => 'boolean'
    ];

    // 关联处方单（多对一）
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(PrescriptionOrder::class)->withTrashed();
    }

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联药品（多对一）
    public function drug(): BelongsTo
    {
        return $this->belongsTo(DrugInfo::class)->withTrashed();
    }
}
