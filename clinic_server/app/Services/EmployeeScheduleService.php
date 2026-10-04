<?php

namespace App\Services;

use App\Models\Clinic\EmployeeTempSchedule;
use App\Models\Clinic\EmployeeWeekSchedule;
use Carbon\Carbon;

class EmployeeScheduleService
{
    public function getMergedScheduleForDate(int $clinicId, int $doctorId, string $date): ?array
    {
        $targetDate = Carbon::parse($date)->toDateString();

        $temp = EmployeeTempSchedule::where('clinic_id', $clinicId)
            ->where('doctor_id', $doctorId)
            ->whereDate('schedule_date', $targetDate)
            ->first();

        if ($temp) {
            return [
                'source' => 'temporary',
                'shift_details' => $temp->shift_details ?? [],
                'id' => $temp->id,
                'clinic_id' => $temp->clinic_id,
                'doctor_id' => $temp->doctor_id,
                'dept_id' => $temp->dept_id,
                'date' => $targetDate,
                'weekday' => Carbon::parse($targetDate)->dayOfWeekIso,
                'am_start' => $temp->am_start,
                'am_end' => $temp->am_end,
                'pm_start' => $temp->pm_start,
                'pm_end' => $temp->pm_end,
                'night_start' => $temp->night_start,
                'night_end' => $temp->night_end,
                'status' => $temp->status,
                'remark' => $temp->remark
            ];
        }

        $weekday = Carbon::parse($targetDate)->dayOfWeekIso;
        $weekly = EmployeeWeekSchedule::where('clinic_id', $clinicId)
            ->where('doctor_id', $doctorId)
            ->where('weekday', $weekday)
            ->first();

        if (!$weekly) {
            return null;
        }

        return [
            'source' => 'weekly',
            'id' => $weekly->id,
            'clinic_id' => $weekly->clinic_id,
            'doctor_id' => $weekly->doctor_id,
            'dept_id' => $weekly->dept_id,
            'date' => $targetDate,
            'weekday' => $weekday,
            'am_start' => $weekly->am_start,
            'am_end' => $weekly->am_end,
            'pm_start' => $weekly->pm_start,
            'pm_end' => $weekly->pm_end,
            'night_start' => $weekly->night_start,
            'night_end' => $weekly->night_end,
            'status' => $weekly->status,
            'remark' => $weekly->remark
        ];
    }

    public function canBookOnDate(int $clinicId, int $doctorId, string $date): bool
    {
        $schedule = $this->getMergedScheduleForDate($clinicId, $doctorId, $date);
        if (!$schedule) {
            return false;
        }

        return (int) $schedule['status'] === 1;
    }

    public function canBookAtDateTime(int $clinicId, int $doctorId, string $datetime): bool
    {
        $time = Carbon::parse($datetime)->format('H:i:s');
        $schedule = $this->getMergedScheduleForDate($clinicId, $doctorId, $datetime);

        if (!$schedule || (int) $schedule['status'] !== 1) {
            return false;
        }

        $inMorning = $schedule['am_start'] && $schedule['am_end']
            && $time >= $schedule['am_start']
            && $time <= $schedule['am_end'];

        $inAfternoon = $schedule['pm_start'] && $schedule['pm_end']
            && $time >= $schedule['pm_start']
            && $time <= $schedule['pm_end'];

        $inNight = $schedule['night_start'] && $schedule['night_end']
            && $time >= $schedule['night_start']
            && $time <= $schedule['night_end'];

        return $inMorning || $inAfternoon || $inNight;
    }
}
