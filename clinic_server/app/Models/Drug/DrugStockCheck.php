<?php

namespace App\Models\Drug;
use App\Models\System\User;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DrugStockCheck extends BaseModel
{
    use \App\Models\Concerns\BelongsToClinic;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id', 'check_date', 'checker_id', 'auditor_id', 'status'
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'check_date' => 'date',
        'checker_id' => 'integer',
        'auditor_id' => 'integer',
        'status' => 'integer'
    ];

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    // 关联盘点人（多对一）
    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checker_id')->withTrashed();
    }

    // 关联审核人（多对一）
    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_id')->withTrashed();
    }

    // 关联盘点明细（一对多）
    public function items(): HasMany
    {
        return $this->hasMany(DrugStockCheckItem::class, 'check_id')->withTrashed();
    }
}
