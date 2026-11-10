<?php

namespace Database\Seeders;

use App\Services\PatientNameSearchService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PatientNameSearchSeeder extends Seeder
{
    public function run(): void
    {
        // 部分演示数据通过批量插入写入，不会触发模型保存事件。
        DB::table('patient_infos')->select(['id', 'name'])->orderBy('id')
            ->chunkById(500, function ($patients) {
                foreach ($patients as $patient) {
                    DB::table('patient_infos')->where('id', $patient->id)
                        ->update(PatientNameSearchService::keys($patient->name));
                }
            });
    }
}
