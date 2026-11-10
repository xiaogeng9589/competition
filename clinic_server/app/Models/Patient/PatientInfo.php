<?php

namespace App\Models\Patient;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;
use App\Models\Concerns\BelongsToClinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Helpers\IdCardHelper;
use App\Services\PatientNameSearchService;

class PatientInfo extends BaseModel
{
    use BelongsToClinic, HasFactory;

    protected $fillable = [
        'family_members',
        'clinic_id',
        'name',
        'gender',
        'age',
        'age_months',
        'birth_date',
        'id_card',
        'archive_no',
        'source',
        'ethnicity',
        'marital_status',
        'height',
        'weight',
        'nationality',
        'category',
        'occupation',
        'email',
        'work_unit',
        'wechat',
        'enterprise_wechat',
        'guardian_name',
        'arrival',
        'phone_prefix',
        'cert_type',
        'phone',
        'address',
        'past_history',
        'allergy_history',
        'insurance_no'
    ];

    protected $casts = [
        'family_members' => 'array',
        'clinic_id' => 'integer',
        'gender' => 'integer',
        'age' => 'integer',
        'age_months' => 'integer'
    ];

    /**
     * 自动追加到 JSON 响应的属性
     * 使用 real_time_age 确保年龄是实时计算的
     */
    protected $appends = ['real_time_age', 'health_tags'];

    protected $hidden = ['name_pinyin', 'name_initials'];

    /**
     * 模型启动方法
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($patient) {
            if ($patient->isDirty('name')) {
                foreach (PatientNameSearchService::keys($patient->name) as $field => $value) {
                    $patient->setAttribute($field, $value);
                }
            }
        });

        // 创建患者时，如果有身份证号，自动计算年龄
        static::creating(function ($patient) {
            if (!empty($patient->id_card)) {
                $age = IdCardHelper::getAgeFromIdCard($patient->id_card);
                if ($age !== null) {
                    $patient->age = $age;
                }
            }
        });

        // 更新患者时，如果身份证号有变化，自动更新年龄
        static::updating(function ($patient) {
            if ($patient->isDirty('id_card') && !empty($patient->id_card)) {
                $age = IdCardHelper::getAgeFromIdCard($patient->id_card);
                if ($age !== null) {
                    $patient->age = $age;
                }
            }
        });
    }

    public function getHealthTagsAttribute(): array
    {
        $tags = [];
        if (\App\Services\PatientHealthProfileService::isPositiveHistory($this->allergy_history)) $tags[] = '过敏史';
        if (\App\Services\PatientHealthProfileService::isPositiveHistory($this->past_history)) $tags[] = '既往史';
        return $tags;
    }

    // 关联诊所（多对一）
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    /**
     * 获取实时年龄（基于身份证号）
     * 如果有身份证号，返回根据身份证计算的年龄
     * 否则返回数据库中存储的年龄
     *
     * @return int
     */
    public function getRealTimeAgeAttribute(): int
    {
        if (!empty($this->id_card)) {
            $age = IdCardHelper::getAgeFromIdCard($this->id_card);
            if ($age !== null) {
                return $age;
            }
        }

        return $this->age ?? 0;
    }

    /**
     * 获取出生日期
     * 优先使用数据库存储的值，没有则从身份证号提取
     *
     * @return string|null
     */
    public function getBirthDateAttribute(): ?string
    {
        // 优先使用数据库中存储的 birth_date
        $stored = $this->attributes['birth_date'] ?? null;
        if (!empty($stored)) {
            return $stored;
        }

        // 回退：从身份证号提取
        if (!empty($this->id_card)) {
            return IdCardHelper::getBirthDateFromIdCard($this->id_card);
        }

        return null;
    }

    // 关联就诊记录（一对多）
    public function visitRecords(): HasMany
    {
        return $this->hasMany(PatientVisitRecord::class)->withTrashed();
    }

    // 关联挂号记录（一对多）
    public function registerRecords(): HasMany
    {
        return $this->hasMany(RegisterRecord::class)->withTrashed();
    }


    /**
     * 搜索患者（用于患者列表查询）
     * @param \Illuminate\Database\Eloquent\Builder $query 查询构建器
     * @param array $filters 搜索条件
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSearch($query, array $filters = [])
    {
        if (isset($filters['name'])) {
            $query->where('name', 'like', '%' . $filters['name'] . '%');
        }

        if (isset($filters['id_card'])) {
            $query->where('id_card', 'like', '%' . $filters['id_card'] . '%');
        }

        if (isset($filters['phone'])) {
            $query->where('phone', 'like', '%' . $filters['phone'] . '%');
        }

        if (isset($filters['clinic_id'])) {
            $query->where('clinic_id', $filters['clinic_id']);
        }

        return $query;
    }
}
