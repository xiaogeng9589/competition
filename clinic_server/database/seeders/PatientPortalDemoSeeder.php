<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class PatientPortalDemoSeeder extends Seeder {
    public function run(): void {
        if (!config('patient_portal.demo_enabled')) { throw new \RuntimeException('Demo disabled in production'); }
        DB::transaction(function () {
            $clinic = DB::table('clinic_infos')->where('clinic_code', config('patient_portal.clinic_code'))->firstOrFail();
            foreach (['patient_demo' => '体验患者小禾', 'patient_other' => '体验患者小安'] as $username => $name) {
                if (DB::table('patient_portal_accounts')->where('username', $username)->exists()) { continue; }
                $patientId = DB::table('patient_infos')->insertGetId([
                    'clinic_id' => $clinic->id, 'name' => $name, 'gender' => 1,
                    'phone' => '1990000'.($username === 'patient_demo' ? '0901' : '0902'),
                    'allergy_history' => '演示档案，过敏史待核实', 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('patient_portal_accounts')->insert([
                    'clinic_id' => $clinic->id, 'patient_id' => $patientId, 'username' => $username,
                    'password' => Hash::make('PatientDemo2026!'), 'created_at' => now(), 'updated_at' => now(),
                ]);
                foreach ([
                    ['visit', '全科门诊 · 就诊摘要', '演示资料：已完成一次门诊沟通。实际病历与处方需由医师核实并发布，此处不展示内部诊疗草稿。'],
                    ['care', '下次复诊前，带齐这些资料', '请准备近期检查资料、正在使用的药品清单与需要咨询的问题，到诊时交给医师核对。本条为演示服务内容。'],
                    ['message', '欢迎使用桂诊云诊所管家', '您可以提交预约意向、补充就诊信息和查看诊后服务。预约申请需诊所人工确认，不代表已经占用号源。'],
                ] as [$kind, $title, $content]) {
                    DB::table('patient_portal_items')->insert([
                        'clinic_id' => $clinic->id, 'patient_id' => $patientId, 'kind' => $kind,
                        'title' => $title, 'content' => $content, 'status' => 'published',
                        'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
    }
}
