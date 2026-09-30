<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Drug\DrugInfo;
use Carbon\Carbon;

class DrugSeeder extends Seeder
{
    /**
     * 填充药品数据
     */
    public function run(): void
    {
        DrugInfo::truncate();

        $drugs = [
            // 诊所1的药品
            [
                'clinic_id' => 1,
                'name' => '阿莫西林胶囊',
                'spec' => '0.5g*24粒/盒',
                'manufacturer' => '华北制药',
                'batch_no' => 'HB20250101',
                'expiry_date' => Carbon::now()->addYears(2),
                'purchase_price' => 8.50,
                'sell_price' => 15.00,
                'stock' => 100,
                'type' => '抗生素',
                'warning_stock' => 20,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'name' => '布洛芬缓释胶囊',
                'spec' => '0.3g*20粒/盒',
                'manufacturer' => '中美史克',
                'batch_no' => 'ZM20250102',
                'expiry_date' => Carbon::now()->addYears(2),
                'purchase_price' => 12.00,
                'sell_price' => 22.00,
                'stock' => 80,
                'type' => '解热镇痛',
                'warning_stock' => 15,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'name' => '氯雷他定片',
                'spec' => '10mg*6片/盒',
                'manufacturer' => '扬子江药业',
                'batch_no' => 'YZ20250103',
                'expiry_date' => Carbon::now()->addYears(2),
                'purchase_price' => 6.00,
                'sell_price' => 12.00,
                'stock' => 150,
                'type' => '抗过敏',
                'warning_stock' => 30,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 1,
                'name' => '奥美拉唑肠溶胶囊',
                'spec' => '20mg*14粒/盒',
                'manufacturer' => '阿斯利康',
                'batch_no' => 'AZ20250104',
                'expiry_date' => Carbon::now()->addYears(2),
                'purchase_price' => 25.00,
                'sell_price' => 45.00,
                'stock' => 60,
                'type' => '消化系统',
                'warning_stock' => 10,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 诊所2的药品
            [
                'clinic_id' => 2,
                'name' => '感冒灵颗粒',
                'spec' => '10g*9袋/盒',
                'manufacturer' => '三九医药',
                'batch_no' => 'SJ20250201',
                'expiry_date' => Carbon::now()->addYears(2),
                'purchase_price' => 10.00,
                'sell_price' => 18.00,
                'stock' => 200,
                'type' => '感冒药',
                'warning_stock' => 50,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'name' => '板蓝根颗粒',
                'spec' => '10g*20袋/盒',
                'manufacturer' => '白云山制药',
                'batch_no' => 'BY20250202',
                'expiry_date' => Carbon::now()->addYears(2),
                'purchase_price' => 15.00,
                'sell_price' => 28.00,
                'stock' => 180,
                'type' => '中成药',
                'warning_stock' => 40,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'name' => '硝苯地平缓释片',
                'spec' => '30mg*7片/盒',
                'manufacturer' => '拜耳医药',
                'batch_no' => 'BE20250203',
                'expiry_date' => Carbon::now()->addYears(2),
                'purchase_price' => 20.00,
                'sell_price' => 35.00,
                'stock' => 50,
                'type' => '心血管',
                'warning_stock' => 10,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'clinic_id' => 2,
                'name' => '二甲双胍片',
                'spec' => '0.5g*20片/盒',
                'manufacturer' => '中美上海施贵宝',
                'batch_no' => 'SG20250204',
                'expiry_date' => Carbon::now()->addYears(2),
                'purchase_price' => 8.00,
                'sell_price' => 15.00,
                'stock' => 120,
                'type' => '降糖药',
                'warning_stock' => 25,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]
        ];

        DrugInfo::insert($drugs);
    }
}
