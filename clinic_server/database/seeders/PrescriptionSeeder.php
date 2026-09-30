<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Patient\PrescriptionOrder;
use App\Models\Patient\PrescriptionDrugItem;
use App\Models\System\User;
use App\Models\System\Role;

class PrescriptionSeeder extends Seeder
{
    /**
     * 填充处方数据
     */
    public function run(): void
    {
        PrescriptionOrder::truncate();
        PrescriptionDrugItem::truncate();

        // 获取医生
        $doctorRole = Role::where('code', 'DOCTOR')->first();
        $clinic1Doctors = User::where('clinic_id', 1)->where('role_id', $doctorRole->id)->get();
        $clinic2Doctors = User::where('clinic_id', 2)->where('role_id', $doctorRole->id)->get();

        // 处方单
        $prescriptions = [
            [
                'clinic_id' => 1,
                'visit_id' => 1,
                'patient_id' => 1, // 张三
                'doctor_id' => $clinic1Doctors[0]->id ?? 3,
                'no' => 'RX202601110001',
                'status' => 1, // 已审核
                'amount' => 37.00,
                'invalid_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'visit_id' => 2,
                'patient_id' => 2, // 李四
                'doctor_id' => $clinic1Doctors[1]->id ?? 4,
                'no' => 'RX202601110002',
                'status' => 1, // 已审核
                'amount' => 22.00,
                'invalid_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'visit_id' => 3,
                'patient_id' => 4, // 赵六
                'doctor_id' => $clinic2Doctors[0]->id ?? 11,
                'no' => 'RX202601110003',
                'status' => 1, // 已审核
                'amount' => 63.00,
                'invalid_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'visit_id' => 4,
                'patient_id' => 6, // 孙八
                'doctor_id' => $clinic2Doctors[0]->id ?? 11,
                'no' => 'RX202601110004',
                'status' => 1, // 已审核
                'amount' => 30.00,
                'invalid_reason' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        PrescriptionOrder::insert($prescriptions);

        // 处方药品明细
        $drugItems = [
            // 处方1的药品（张三 - 上呼吸道感染）
            [
                'clinic_id' => 1,
                'prescription_id' => 1,
                'drug_id' => 1, // 阿莫西林胶囊
                'spec' => '0.5g*24粒/盒',
                'dosage' => 2,
                'unit' => '粒',
                'frequency' => '每日3次，饭后服用',
                'course' => 5,
                'quantity' => 1,
                'unit_price' => 15.00,
                'amount' => 15.00,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'prescription_id' => 1,
                'drug_id' => 2, // 布洛芬缓释胶囊
                'spec' => '0.3g*20粒/盒',
                'dosage' => 1,
                'unit' => '粒',
                'frequency' => '发热时服用，每日不超过3次',
                'course' => 3,
                'quantity' => 1,
                'unit_price' => 22.00,
                'amount' => 22.00,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 处方2的药品（李四 - 腕关节扭伤）
            [
                'clinic_id' => 1,
                'prescription_id' => 2,
                'drug_id' => 2, // 布洛芬缓释胶囊
                'spec' => '0.3g*20粒/盒',
                'dosage' => 1,
                'unit' => '粒',
                'frequency' => '疼痛时服用，每日2次',
                'course' => 5,
                'quantity' => 1,
                'unit_price' => 22.00,
                'amount' => 22.00,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 处方3的药品（赵六 - 冠心病）
            [
                'clinic_id' => 2,
                'prescription_id' => 3,
                'drug_id' => 7, // 硝苯地平缓释片
                'spec' => '30mg*7片/盒',
                'dosage' => 1,
                'unit' => '片',
                'frequency' => '每日1次，早餐后服用',
                'course' => 30,
                'quantity' => 2,
                'unit_price' => 35.00,
                'amount' => 70.00,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 处方4的药品（孙八 - 糖尿病）
            [
                'clinic_id' => 2,
                'prescription_id' => 4,
                'drug_id' => 8, // 二甲双胍片
                'spec' => '0.5g*20片/盒',
                'dosage' => 1,
                'unit' => '片',
                'frequency' => '每日2次，随餐服用',
                'course' => 30,
                'quantity' => 2,
                'unit_price' => 15.00,
                'amount' => 30.00,
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        PrescriptionDrugItem::insert($drugItems);
    }
}
