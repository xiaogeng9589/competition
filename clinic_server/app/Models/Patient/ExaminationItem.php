<?php

namespace App\Models\Patient;
use App\Models\Clinic\ClinicInfo;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\Filterable;

class ExaminationItem extends Model
{
    use \App\Models\Concerns\BelongsToClinic;
    use SoftDeletes, Filterable;

    protected $fillable = [
        'clinic_id',
        'name',
        'code',
        'type',
        'category',
        'price',
        'unit',
        'description',
        'reference_range',
        'status',
        'sort',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'status' => 'integer',
        'sort' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 关联诊所
     */
    public function clinic()
    {
        return $this->belongsTo(ClinicInfo::class, 'clinic_id');
    }
}
