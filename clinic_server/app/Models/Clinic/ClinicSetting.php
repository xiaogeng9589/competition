<?php

namespace App\Models\Clinic;

use App\Models\BaseModel;

class ClinicSetting extends BaseModel
{
    protected $fillable = [
        'clinic_id', 'registration_fee', 'morning_slots', 'afternoon_slots',
        'evening_slots', 'rejection_reasons', 'expiry_warning_days',
        'receipt_title', 'receipt_footer', 'receipt_paper',
        'booking_mode', 'booking_interval', 'booking_enabled', 'release_days',
        'release_time', 'expiry_minutes', 'onsite_checkin', 'intake_fields',
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'registration_fee' => 'decimal:2',
        'morning_slots' => 'integer',
        'afternoon_slots' => 'integer',
        'evening_slots' => 'integer',
        'rejection_reasons' => 'array',
        'expiry_warning_days' => 'integer',
        'booking_interval' => 'integer',
        'booking_enabled' => 'boolean',
        'release_days' => 'integer',
        'expiry_minutes' => 'integer',
        'onsite_checkin' => 'boolean',
        'intake_fields' => 'array',
    ];

    public static function defaults(): array
    {
        return [
            'registration_fee' => '10.00',
            'morning_slots' => 8,
            'afternoon_slots' => 12,
            'evening_slots' => 6,
            'rejection_reasons' => ['药品用量需核对', '过敏史需核对', '处方信息不完整'],
            'expiry_warning_days' => 30,
            'receipt_title' => null,
            'receipt_footer' => '请妥善保管此凭证',
            'receipt_paper' => '80mm',
            'booking_mode' => 'period',
            'booking_interval' => 30,
            'booking_enabled' => true,
            'release_days' => 3,
            'release_time' => '23:00',
            'expiry_minutes' => 15,
            'onsite_checkin' => false,
            'intake_fields' => ['name', 'gender', 'age'],
        ];
    }

    public static function valuesForClinic(int $clinicId): array
    {
        $setting = self::query()->where('clinic_id', $clinicId)->first();

        $values = array_merge(self::defaults(), $setting?->only(array_keys(self::defaults())) ?? []);
        foreach (self::defaults() as $key => $default) {
            if ($values[$key] === null) {
                $values[$key] = $default;
            }
        }

        return $values;
    }
}
