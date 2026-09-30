<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Fee\FeeItem;
use App\Models\Fee\SettlementRecord;
use App\Models\System\User;
use App\Models\System\Role;
use Carbon\Carbon;

class FeeSeeder extends Seeder
{
    /**
     * 填充费用和结算数据
     */
    public function run(): void
    {
        FeeItem::truncate();
        SettlementRecord::truncate();

        // 获取前台
        $receptionistRole = Role::where('code', 'RECEPTIONIST')->first();
        $clinic1Receptionist = User::where('clinic_id', 1)->where('role_id', $receptionistRole->id)->first();
        $clinic2Receptionist = User::where('clinic_id', 2)->where('role_id', $receptionistRole->id)->first();

        // 费用明细
        $feeItems = [
            // 张三的费用（诊所1）
            [
                'clinic_id' => 1,
                'patient_id' => 1,
                'visit_id' => 1,
                'type' => '挂号费',
                'relate_id' => 1,
                'amount' => 10.00,
                'discount' => 0,
                'actual_amount' => 10.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'patient_id' => 1,
                'visit_id' => 1,
                'type' => '检查费',
                'relate_id' => 1,
                'amount' => 35.00,
                'discount' => 0,
                'actual_amount' => 35.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'patient_id' => 1,
                'visit_id' => 1,
                'type' => '药费',
                'relate_id' => 1,
                'amount' => 37.00,
                'discount' => 0,
                'actual_amount' => 37.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 李四的费用（诊所1）
            [
                'clinic_id' => 1,
                'patient_id' => 2,
                'visit_id' => 2,
                'type' => '挂号费',
                'relate_id' => 2,
                'amount' => 30.00,
                'discount' => 0,
                'actual_amount' => 30.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'patient_id' => 2,
                'visit_id' => 2,
                'type' => '检查费',
                'relate_id' => 2,
                'amount' => 80.00,
                'discount' => 10.00,
                'actual_amount' => 70.00,
                'discount_reason' => '会员优惠',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'patient_id' => 2,
                'visit_id' => 2,
                'type' => '药费',
                'relate_id' => 2,
                'amount' => 22.00,
                'discount' => 0,
                'actual_amount' => 22.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 赵六的费用（诊所2）
            [
                'clinic_id' => 2,
                'patient_id' => 4,
                'visit_id' => 3,
                'type' => '挂号费',
                'relate_id' => 5,
                'amount' => 10.00,
                'discount' => 0,
                'actual_amount' => 10.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'patient_id' => 4,
                'visit_id' => 3,
                'type' => '检查费',
                'relate_id' => 3,
                'amount' => 50.00,
                'discount' => 0,
                'actual_amount' => 50.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'patient_id' => 4,
                'visit_id' => 3,
                'type' => '检查费',
                'relate_id' => 4,
                'amount' => 120.00,
                'discount' => 0,
                'actual_amount' => 120.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'patient_id' => 4,
                'visit_id' => 3,
                'type' => '药费',
                'relate_id' => 3,
                'amount' => 70.00,
                'discount' => 0,
                'actual_amount' => 70.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 孙八的费用（诊所2）
            [
                'clinic_id' => 2,
                'patient_id' => 6,
                'visit_id' => 4,
                'type' => '挂号费',
                'relate_id' => 7,
                'amount' => 10.00,
                'discount' => 0,
                'actual_amount' => 10.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'patient_id' => 6,
                'visit_id' => 4,
                'type' => '检查费',
                'relate_id' => 5,
                'amount' => 80.00,
                'discount' => 0,
                'actual_amount' => 80.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'patient_id' => 6,
                'visit_id' => 4,
                'type' => '药费',
                'relate_id' => 4,
                'amount' => 30.00,
                'discount' => 0,
                'actual_amount' => 30.00,
                'discount_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        FeeItem::insert($feeItems);

        // 结算记录
        $settlements = [
            // 张三的结算（已结算 - 现金）
            [
                'clinic_id' => 1,
                'patient_id' => 1,
                'no' => 'ST202601110001',
                'total' => 82.00,
                'discount' => 0,
                'actual_pay' => 82.00,
                'pay_type' => '现金',
                'insurance_pay' => 0,
                'personal_pay' => 82.00,
                'pay_no' => null,
                'pay_time' => Carbon::now()->subDays(2),
                'status' => 1, // 已结算
                'operator_id' => $clinic1Receptionist->id ?? 6,
                'receipt_url' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 李四的结算（已结算 - 微信）
            [
                'clinic_id' => 1,
                'patient_id' => 2,
                'no' => 'ST202601110002',
                'total' => 132.00,
                'discount' => 10.00,
                'actual_pay' => 122.00,
                'pay_type' => '微信',
                'insurance_pay' => 0,
                'personal_pay' => 122.00,
                'pay_no' => 'WX202601110001',
                'pay_time' => Carbon::now()->subDay(),
                'status' => 1, // 已结算
                'operator_id' => $clinic1Receptionist->id ?? 6,
                'receipt_url' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 赵六的结算（已结算 - 医保）
            [
                'clinic_id' => 2,
                'patient_id' => 4,
                'no' => 'ST202601110003',
                'total' => 250.00,
                'discount' => 0,
                'actual_pay' => 250.00,
                'pay_type' => '医保',
                'insurance_pay' => 175.00, // 医保报销70%
                'personal_pay' => 75.00,
                'pay_no' => 'YB202601110001',
                'pay_time' => Carbon::now()->subDays(3),
                'status' => 1, // 已结算
                'operator_id' => $clinic2Receptionist->id ?? 14,
                'receipt_url' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 孙八的结算（未结算 - 用于测试缴费提醒）
            [
                'clinic_id' => 2,
                'patient_id' => 6,
                'no' => 'ST202601110004',
                'total' => 120.00,
                'discount' => 0,
                'actual_pay' => 120.00,
                'pay_type' => null,
                'insurance_pay' => 0,
                'personal_pay' => 120.00,
                'pay_no' => null,
                'pay_time' => null,
                'status' => 0, // 未结算
                'operator_id' => null,
                'receipt_url' => null,
                'created_at' => Carbon::now()->subDays(2),
                'updated_at' => now()
            ],
        ];

        SettlementRecord::insert($settlements);
    }
}
