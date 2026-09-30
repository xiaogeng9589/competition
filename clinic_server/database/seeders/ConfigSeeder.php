<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\System\Config;

class ConfigSeeder extends Seeder
{
    /**
     * 填充系统配置数据
     */
    public function run(): void
    {
        Config::truncate();

        $configs = [
            // 全局配置（clinic_id = null）
            [
                'key' => 'system_name',
                'value' => '诊所管理系统',
                'clinic_id' => null,
                'description' => '系统名称',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'key' => 'system_version',
                'value' => '1.0.0',
                'clinic_id' => null,
                'description' => '系统版本',
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 诊所1配置
            [
                'key' => 'clinic_1_appointment_advance_days',
                'value' => '7',
                'clinic_id' => 1,
                'description' => '预约提前天数',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'key' => 'clinic_1_register_fee_normal',
                'value' => '10',
                'clinic_id' => 1,
                'description' => '普通门诊挂号费',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'key' => 'clinic_1_register_fee_expert',
                'value' => '30',
                'clinic_id' => 1,
                'description' => '专家门诊挂号费',
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 诊所2配置
            [
                'key' => 'clinic_2_appointment_advance_days',
                'value' => '14',
                'clinic_id' => 2,
                'description' => '预约提前天数',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'key' => 'clinic_2_register_fee_normal',
                'value' => '10',
                'clinic_id' => 2,
                'description' => '普通门诊挂号费',
                'created_at' => now(),
                'updated_at' => now()
            ]
        ];

        Config::insert($configs);
    }
}
