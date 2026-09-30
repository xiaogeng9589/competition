<?php

namespace Database\Seeders;

use App\Models\Clinic\ClinicSetting;
use App\Models\System\Config;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DefaultClinicSettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('clinic_infos')->whereNull('deleted_at')->pluck('id') as $clinicId) {
            ClinicSetting::query()->firstOrCreate(
                ['clinic_id' => $clinicId],
                ClinicSetting::defaults()
            );
        }

        foreach ([
            ['system_name', '桂医云诊所管理系统', '系统名称'],
            ['system_version', '1.0.0', '系统版本'],
        ] as [$key, $value, $description]) {
            Config::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'clinic_id' => null, 'description' => $description]
            );
        }
    }
}
