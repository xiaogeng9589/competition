<?php

namespace Database\Seeders;

use App\Models\Clinic\ClinicServiceItem;
use App\Models\Patient\ExecutionOrder;
use App\Models\Patient\PatientInfo;
use App\Models\System\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExecutionDemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinicId = DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->value('id');
        $doctor = User::where('clinic_id', $clinicId)->where('username', 'doctor')->first();
        if (! $doctor) {
            return;
        }
        $catalog = ClinicServiceItem::where('clinic_id', $clinicId)->where('enabled', true)->where('category', '治疗理疗')->get();
        if (! $catalog->count()) {
            return;
        }
        foreach (PatientInfo::where('clinic_id', $clinicId)->where('phone', 'like', '1390000%')->orderBy('id')->limit(8)->get() as $index => $patient) {
            $no = 'DEMO-EX-'.$patient->id;
            if (ExecutionOrder::where('no', $no)->exists()) {
                continue;
            }
            DB::transaction(function () use ($clinicId, $doctor, $catalog, $patient, $index, $no) {
                $order = ExecutionOrder::create(['clinic_id' => $clinicId, 'patient_id' => $patient->id, 'no' => $no, 'diagnosis' => '诊疗执行演示', 'creator_id' => $doctor->id, 'creator_name' => $doctor->real_name ?: $doctor->username, 'creator_username' => $doctor->username, 'creator_role_name' => '负责人兼医生', 'created_at' => now()->subDays($index)]);
                $total = $index % 3 + 1;
                $done = $index === 2 ? $total : ($index === 1 ? 1 : 0);
                $item = $order->items()->create(['service_item_id' => $catalog[$index % $catalog->count()]->id, 'name' => $catalog[$index % $catalog->count()]->name, 'total_times' => $total, 'executed_times' => $done, 'remark' => '比赛演示项目']);
                for ($i = 1; $i <= $done; $i++) {
                    $order->records()->create(['clinic_id' => $clinicId, 'request_key' => (string) \Illuminate\Support\Str::uuid(), 'items' => [['id' => $item->id, 'name' => $item->name, 'sequence' => $i, 'total_times' => $total]], 'operator_id' => $doctor->id, 'operator_name' => $doctor->real_name ?: $doctor->username, 'operator_username' => $doctor->username, 'operator_role_name' => '负责人兼医生', 'remark' => '演示执行记录', 'created_at' => now()->subDays($index)]);
                }
                if ($done === $total) {
                    $order->update(['completed_at' => now()->subDays($index)]);
                }
            });
        }
    }
}
