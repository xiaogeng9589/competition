<?php

namespace App\Models\Clinic;
use App\Models\System\User;
use App\Models\Patient\PatientInfo;
use App\Models\Organization\Organization;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicInfo extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'organization_id',
        // 基础信息
        'name',
        'short_name',
        'clinic_code',
        'clinic_type',
        'clinic_level',
        'nature',
        'founded_date',
        // 地址信息
        'province',
        'city',
        'district',
        'address',
        'longitude',
        'latitude',
        // 联系信息
        'phone',
        'emergency_phone',
        'email',
        'website',
        // 负责人信息
        'principal_id',
        'principal_name',
        'principal_phone',
        'principal_id_card',
        // 营业信息
        'scope',
        'bed_count',
        'area',
        'hours',
        'description',
        'logo',
        // 资质证照
        'license',
        'license_image',
        'clinic_photos',
        'license_expire_date',
        'medical_license_no',
        'medical_license_image',
        'medical_license_expire_date',
        'medical_institution_code',
        'unified_social_credit_code',
        'tax_registration_no',
        'health_permit_no',
        'health_permit_image',
        'radiation_permit_no',
        'radiation_permit_image',
        // 状态与审核
        'status',
        'audit_status',
        'audit_user_id',
        'audit_user_name',
        'audit_time',
        'audit_remark',
        'submitted_at',
    ];

    protected $casts = [
        'clinic_photos' => 'array',
        'organization_id' => 'integer',
        'principal_id' => 'integer',
        'clinic_type' => 'integer',
        'clinic_level' => 'integer',
        'nature' => 'integer',
        'status' => 'integer',
        'audit_status' => 'integer',
        'audit_user_id' => 'integer',
        'bed_count' => 'integer',
        'area' => 'decimal:2',
        'longitude' => 'decimal:7',
        'latitude' => 'decimal:7',
        'founded_date' => 'date',
        'license_expire_date' => 'date',
        'medical_license_expire_date' => 'date',
        'audit_time' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    protected $appends = ['status_text', 'audit_status_text', 'clinic_type_text', 'nature_text'];

    // ========== 状态常量 ==========
    // 综合状态
    const STATUS_DRAFT = 0;        // 待提交
    const STATUS_PENDING = 1;      // 待审核
    const STATUS_AUDITING = 2;     // 审核中
    const STATUS_APPROVED = 3;     // 已通过
    const STATUS_REJECTED = 4;     // 已驳回
    const STATUS_DISABLED = 5;     // 已停用
    const STATUS_CANCELLED = 6;    // 已注销

    // 审核状态
    const AUDIT_NONE = 0;          // 未审核
    const AUDIT_FIRST_PASS = 1;    // 初审通过
    const AUDIT_FINAL_PASS = 2;    // 复审通过
    const AUDIT_REJECTED = 3;      // 审核驳回

    // 诊所类型
    const TYPE_GENERAL = 1;        // 综合诊所
    const TYPE_TCM = 2;            // 中医诊所
    const TYPE_INTEGRATED = 3;     // 中西医结合
    const TYPE_DENTAL = 4;         // 口腔诊所
    const TYPE_COSMETIC = 5;       // 美容诊所
    const TYPE_COMMUNITY = 6;      // 社区卫生服务站
    const TYPE_OTHER = 7;          // 其他

    // 机构性质
    const NATURE_PUBLIC = 1;       // 公立
    const NATURE_PRIVATE = 2;      // 民营
    const NATURE_JOINT = 3;        // 中外合资

    /**
     * 状态映射
     */
    public static function statusMap(): array
    {
        return [
            self::STATUS_DRAFT => '待提交',
            self::STATUS_PENDING => '待审核',
            self::STATUS_AUDITING => '审核中',
            self::STATUS_APPROVED => '已通过',
            self::STATUS_REJECTED => '已驳回',
            self::STATUS_DISABLED => '已停用',
            self::STATUS_CANCELLED => '已注销',
        ];
    }

    public static function auditStatusMap(): array
    {
        return [
            self::AUDIT_NONE => '未审核',
            self::AUDIT_FIRST_PASS => '初审通过',
            self::AUDIT_FINAL_PASS => '复审通过',
            self::AUDIT_REJECTED => '审核驳回',
        ];
    }

    public static function clinicTypeMap(): array
    {
        return [
            self::TYPE_GENERAL => '综合诊所',
            self::TYPE_TCM => '中医诊所',
            self::TYPE_INTEGRATED => '中西医结合诊所',
            self::TYPE_DENTAL => '口腔诊所',
            self::TYPE_COSMETIC => '美容诊所',
            self::TYPE_COMMUNITY => '社区卫生服务站',
            self::TYPE_OTHER => '其他',
        ];
    }

    public static function natureMap(): array
    {
        return [
            self::NATURE_PUBLIC => '公立',
            self::NATURE_PRIVATE => '民营',
            self::NATURE_JOINT => '中外合资',
        ];
    }

    /**
     * 获取状态文本
     */
    public function getStatusTextAttribute(): string
    {
        return self::statusMap()[$this->status] ?? '未知';
    }

    /**
     * 获取审核状态文本
     */
    public function getAuditStatusTextAttribute(): string
    {
        return self::auditStatusMap()[$this->audit_status] ?? '未知';
    }

    /**
     * 获取诊所类型文本
     */
    public function getClinicTypeTextAttribute(): string
    {
        return self::clinicTypeMap()[$this->clinic_type] ?? '未知';
    }

    /**
     * 获取机构性质文本
     */
    public function getNatureTextAttribute(): string
    {
        return self::natureMap()[$this->nature] ?? '未知';
    }

    /**
     * 生成诊所编码
     */
    public static function generateClinicCode(): string
    {
        $prefix = 'CL' . date('Ym');
        $lastClinic = self::withTrashed()
            ->where('clinic_code', 'like', $prefix . '%')
            ->orderBy('clinic_code', 'desc')
            ->first();

        if ($lastClinic) {
            $lastNum = intval(substr($lastClinic->clinic_code, -4));
            $newNum = $lastNum + 1;
        } else {
            $newNum = 1;
        }

        return $prefix . str_pad($newNum, 4, '0', STR_PAD_LEFT);
    }

    // ========== 关联关系 ==========

    // 关联负责人（多对一：诊所负责人是一个用户）
    public function principal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'principal_id')->withTrashed();
    }

    // 关联审核人
    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'audit_user_id')->withTrashed();
    }

    // 关联科室（一对多：一个诊所有多个科室）
    public function departments(): HasMany
    {
        return $this->hasMany(ClinicDepartment::class)->withTrashed();
    }

    // 关联用户（一对多：一个诊所有多个用户）
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'clinic_id')->withTrashed();
    }

    // 关联患者（一对多：一个诊所有多个患者）
    public function patients(): HasMany
    {
        return $this->hasMany(PatientInfo::class, 'clinic_id')->withTrashed();
    }
}
