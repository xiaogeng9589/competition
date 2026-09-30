<?php

namespace App\Models\Fee;
use App\Models\Clinic\ClinicInfo;

use App\Models\BaseModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicareConfig extends BaseModel
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'is_enabled',
        'sp_appid',
        'sp_mchid',
        'sub_appid',
        'sub_mchid',
        'api_key_v3',
        'serial_no',
        'private_key',
        'fixmedins_code',
        'insuplc_admdvs',
        'medicare_org_id',
        'notify_url',
        'env',
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'is_enabled' => 'integer',
    ];

    /**
     * 敏感字段：API 返回时隐藏
     */
    protected $hidden = [
        'private_key',
        'api_key_v3',
    ];

    /**
     * 关联诊所（多对一）
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(ClinicInfo::class)->withTrashed();
    }

    /**
     * 获取脱敏后的私钥（仅显示前后各 10 个字符）
     */
    public function getMaskedPrivateKeyAttribute(): ?string
    {
        if (empty($this->private_key)) {
            return null;
        }
        $key = $this->private_key;
        if (strlen($key) <= 30) {
            return '***已配置***';
        }
        return substr($key, 0, 15) . '...' . substr($key, -15);
    }

    /**
     * 获取脱敏后的 APIv3 密钥
     */
    public function getMaskedApiKeyAttribute(): ?string
    {
        if (empty($this->api_key_v3)) {
            return null;
        }
        $key = $this->api_key_v3;
        if (strlen($key) <= 8) {
            return '***已配置***';
        }
        return substr($key, 0, 4) . '****' . substr($key, -4);
    }
}
