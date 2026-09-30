<?php

namespace Database\Seeders;

use App\Models\Drug\Medicine;
use Illuminate\Database\Seeder;

class MedicineInsuranceCodeSeeder extends Seeder
{
    public function run(): void
    {
        // 医保官方编码数据
        $insuranceData = [
            [
                'generic_name' => '布洛芬颗粒',
                'medical_insurance_code' => 'XN02BE01A002010100001',
                'insurance_type' => '甲类',
                'insurance_category' => '解热镇痛常用药',
            ],
            [
                'generic_name' => '阿莫西林胶囊',
                'medical_insurance_code' => 'XJ01CA04A001010100001',
                'insurance_type' => '甲类',
                'insurance_category' => '广谱抗生素',
            ],
            [
                'generic_name' => '对乙酰氨基酚片',
                'medical_insurance_code' => 'XN02BE01A001010100001',
                'insurance_type' => '甲类',
                'insurance_category' => '感冒退热常用药',
            ],
            [
                'generic_name' => '注射用头孢他啶阿维巴坦钠',
                'medical_insurance_code' => 'XJ01DD51A001010100001',
                'insurance_type' => '乙类',
                'insurance_category' => '2025版医保目录品种',
                'insurance_remark' => '谈判药',
            ],
            [
                'generic_name' => '依若奇单抗注射液',
                'medical_insurance_code' => 'XL04ACY366B002010182957',
                'insurance_type' => '乙类',
                'insurance_category' => '2025年新增医保品种',
                'insurance_remark' => '谈判药，公示编码',
            ],
            [
                'generic_name' => '门冬胰岛素注射液',
                'medical_insurance_code' => 'XA10AB05A001010100001',
                'insurance_type' => '乙类',
                'insurance_category' => '糖尿病常用降糖药',
            ],
        ];

        foreach ($insuranceData as $data) {
            // 更新所有匹配的药品档案
            $updated = Medicine::where('generic_name', $data['generic_name'])
                ->update([
                    'medical_insurance_code' => $data['medical_insurance_code'],
                    'insurance_type' => $data['insurance_type'],
                    'insurance_category' => $data['insurance_category'],
                    'insurance_remark' => $data['insurance_remark'] ?? null,
                ]);

            if ($updated > 0) {
                $this->command->info("已更新 {$data['generic_name']}: {$data['medical_insurance_code']} ({$data['insurance_type']})");
            } else {
                // 如果没有匹配的药品，创建新档案
                Medicine::create([
                    'generic_name' => $data['generic_name'],
                    'trade_name' => $data['generic_name'],
                    'approval_number' => 'YB-' . substr($data['medical_insurance_code'], 0, 10),
                    'type' => '化学药',
                    'dosage_form' => $this->guessDosageForm($data['generic_name']),
                    'manufacturer' => '待补充',
                    'min_pack_qty' => 1,
                    'min_pack_unit' => '盒',
                    'pack_unit' => '盒',
                    'prescription_type' => '处方药',
                    'retail_price' => 0,
                    'medical_insurance_code' => $data['medical_insurance_code'],
                    'insurance_type' => $data['insurance_type'],
                    'insurance_category' => $data['insurance_category'],
                    'insurance_remark' => $data['insurance_remark'] ?? null,
                    'status' => 1,
                ]);
                $this->command->info("已新建 {$data['generic_name']}: {$data['medical_insurance_code']} ({$data['insurance_type']})");
            }
        }
    }

    private function guessDosageForm(string $name): string
    {
        if (str_contains($name, '颗粒')) {
            return '颗粒剂';
        }
        if (str_contains($name, '胶囊')) {
            return '胶囊';
        }
        if (str_contains($name, '片')) {
            return '片剂';
        }
        if (str_contains($name, '注射')) {
            return '注射剂';
        }
        return '其他';
    }
}
