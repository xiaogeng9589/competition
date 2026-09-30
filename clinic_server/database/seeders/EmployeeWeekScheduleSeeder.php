<?php

namespace Database\Seeders;

use App\Models\Clinic\EmployeeWeekSchedule;
use App\Models\Clinic\DeptDoctorRelation;
use App\Models\System\User;
use Illuminate\Database\Seeder;

/**
 * 医生默认周排班 Seeder
 *
 * 为所有已关联科室的医生生成默认固定周排班：
 * - 周一到周五：上午 08:00-12:00，下午 14:00-17:30
 * - 周六：上午 08:00-12:00（半天）
 * - 周日：休息
 *
 * 使用方式：php artisan db:seed --class=EmployeeWeekScheduleSeeder
 * 注意：已有排班的医生不会被覆盖（使用 firstOrCreate）
 */
class EmployeeWeekScheduleSeeder extends Seeder
{
    public function run(): void
    {
        // 获取所有有科室关联的医生（取主科室）
        $doctorDepts = DeptDoctorRelation::whereNull('deleted_at')
            ->whereHas('doctor', function ($q) {
                $q->whereNull('deleted_at');
            })
            ->whereHas('department', function ($q) {
                $q->whereNull('deleted_at');
            })
            ->orderByDesc('is_primary')
            ->get()
            ->unique('doctor_id'); // 每个医生只取一条（主科室优先）

        $count = 0;

        foreach ($doctorDepts as $relation) {
            $doctor = User::find($relation->doctor_id);
            if (!$doctor || !$doctor->clinic_id) {
                continue;
            }

            // 默认排班模板
            $weekTemplate = [
                // 周一到周五：全天出诊
                1 => ['am_start' => '08:00:00', 'am_end' => '12:00:00', 'pm_start' => '14:00:00', 'pm_end' => '17:30:00', 'night_start' => null, 'night_end' => null, 'status' => 1, 'remark' => '默认排班'],
                2 => ['am_start' => '08:00:00', 'am_end' => '12:00:00', 'pm_start' => '14:00:00', 'pm_end' => '17:30:00', 'night_start' => null, 'night_end' => null, 'status' => 1, 'remark' => '默认排班'],
                3 => ['am_start' => '08:00:00', 'am_end' => '12:00:00', 'pm_start' => '14:00:00', 'pm_end' => '17:30:00', 'night_start' => null, 'night_end' => null, 'status' => 1, 'remark' => '默认排班'],
                4 => ['am_start' => '08:00:00', 'am_end' => '12:00:00', 'pm_start' => '14:00:00', 'pm_end' => '17:30:00', 'night_start' => null, 'night_end' => null, 'status' => 1, 'remark' => '默认排班'],
                5 => ['am_start' => '08:00:00', 'am_end' => '12:00:00', 'pm_start' => '14:00:00', 'pm_end' => '17:30:00', 'night_start' => null, 'night_end' => null, 'status' => 1, 'remark' => '默认排班'],
                // 周六：上午半天
                6 => ['am_start' => '08:00:00', 'am_end' => '12:00:00', 'pm_start' => null, 'pm_end' => null, 'night_start' => null, 'night_end' => null, 'status' => 1, 'remark' => '周六半天'],
                // 周日：休息
                7 => ['am_start' => null, 'am_end' => null, 'pm_start' => null, 'pm_end' => null, 'night_start' => null, 'night_end' => null, 'status' => 2, 'remark' => '周日休息'],
            ];

            foreach ($weekTemplate as $weekday => $schedule) {
                EmployeeWeekSchedule::firstOrCreate(
                    [
                        'clinic_id' => $doctor->clinic_id,
                        'doctor_id' => $doctor->id,
                        'weekday' => $weekday,
                    ],
                    array_merge($schedule, [
                        'dept_id' => $relation->dept_id,
                    ])
                );
            }

            $count++;
        }

        $this->command->info("已为 {$count} 位医生生成默认周排班数据。");
    }
}
