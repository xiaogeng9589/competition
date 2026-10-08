<?php

namespace App\Models\Clinic;

use App\Models\BaseModel;

class ClinicSetting extends BaseModel
{
    protected $fillable = [
        'clinic_id', 'registration_fee', 'consultation_fee', 'morning_slots', 'afternoon_slots',
        'evening_slots', 'rejection_reasons', 'expiry_warning_days', 'inventory_options',
        'receipt_title', 'receipt_footer', 'receipt_paper',
        'doctor_price_edit', 'cashier_item_price_edit', 'cashier_total_edit', 'unpaid_auto_close', 'arrears_enabled', 'refund_return_drugs', 'fee_rounding', 'unpaid_close_hours',
        'booking_mode', 'booking_interval', 'booking_enabled', 'release_days',
        'release_time', 'expiry_minutes', 'onsite_checkin', 'intake_fields', 'schedule_shifts',
    ];

    protected $casts = [
        'clinic_id' => 'integer',
        'doctor_price_edit' => 'boolean',
        'cashier_item_price_edit' => 'boolean',
        'cashier_total_edit' => 'boolean',
        'unpaid_auto_close' => 'boolean',
        'arrears_enabled' => 'boolean',
        'refund_return_drugs' => 'boolean',
        'unpaid_close_hours' => 'integer',
        'registration_fee' => 'decimal:2',
        'consultation_fee' => 'decimal:2',
        'morning_slots' => 'integer',
        'afternoon_slots' => 'integer',
        'evening_slots' => 'integer',
        'rejection_reasons' => 'array',
        'expiry_warning_days' => 'integer',
        'inventory_options' => 'array',
        'booking_interval' => 'integer',
        'booking_enabled' => 'boolean',
        'release_days' => 'integer',
        'expiry_minutes' => 'integer',
        'onsite_checkin' => 'boolean',
        'intake_fields' => 'array',
        'schedule_shifts' => 'array',
    ];

    public static function defaults(): array
    {
        return [
            'registration_fee' => '10.00',
            'consultation_fee' => '0.00',
            'doctor_price_edit' => true,
            'cashier_item_price_edit' => true,
            'cashier_total_edit' => true,
            'fee_rounding' => 'ceil_yuan',
            'unpaid_auto_close' => true,
            'unpaid_close_hours' => 24,
            'arrears_enabled' => false,
            'refund_return_drugs' => true,
            'morning_slots' => 8,
            'afternoon_slots' => 12,
            'evening_slots' => 6,
            'rejection_reasons' => ['药品用量需核对', '过敏史需核对', '处方信息不完整'],
            'expiry_warning_days' => 30,
            'inventory_options' => null,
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
            'schedule_shifts' => [
                ['id' => 'am', 'name' => '上午班', 'period' => 'am', 'start' => '06:00', 'end' => '12:00'],
                ['id' => 'pm', 'name' => '下午班', 'period' => 'pm', 'start' => '12:00', 'end' => '18:00'],
                ['id' => 'night', 'name' => '晚上班', 'period' => 'night', 'start' => '18:00', 'end' => '23:59'],
            ],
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
