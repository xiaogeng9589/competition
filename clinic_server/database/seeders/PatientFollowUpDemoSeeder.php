<?php

namespace Database\Seeders;

use App\Models\Patient\PatientFollowUp;
use App\Models\Patient\PatientInfo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PatientFollowUpDemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinicId = DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->value('id');
        if (! $clinicId) {
            return;
        }
        $patients = PatientInfo::where('clinic_id', $clinicId)->where('phone', 'like', '1390000%')->get();
        foreach ($patients as $patient) {
            foreach ([
                ['title' => '诊后情况回访（演示）', 'scheduled_date' => now()->addDays(2)->toDateString(), 'method' => '电话', 'content' => '了解诊后情况，记录患者反馈及复诊安排。', 'status' => 'pending', 'result' => null, 'completed_at' => null],
                ['title' => '复诊安排确认（演示）', 'scheduled_date' => now()->subDays(3)->toDateString(), 'method' => '线上', 'content' => '确认患者是否收到复诊安排，记录沟通结果。', 'status' => 'completed', 'result' => '已联系患者，确认收到复诊安排。以上为演示记录。', 'completed_at' => now()->subDays(3)],
            ] as $data) {
                PatientFollowUp::firstOrCreate(['clinic_id' => $patient->clinic_id, 'patient_id' => $patient->id, 'title' => $data['title']], $data);
            }
        }
    }
}
