<?php

namespace App\Services;

use App\Models\Clinic\ClinicSetting;
use Illuminate\Validation\ValidationException;

class ScheduleShiftService
{
    public function list(int $clinicId): array
    {
        $settings = ClinicSetting::valuesForClinic($clinicId);
        $limits = ['am' => $settings['morning_slots'], 'pm' => $settings['afternoon_slots'], 'night' => $settings['evening_slots']];
        return array_map(fn ($shift) => array_merge($shift, [
            'preset' => in_array($shift['id'], ['am', 'pm', 'night'], true),
            'quota' => $shift['quota'] ?? $limits[$shift['period']],
        ]), $settings['schedule_shifts']);
    }

    public function save(int $clinicId, array $items): array
    {
        $presets = collect(ClinicSetting::defaults()['schedule_shifts'])->keyBy('id');
        foreach ($presets as $id => $preset) {
            if (collect(collect($items)->firstWhere('id', $id))->except('quota')->all() != $preset) {
                throw ValidationException::withMessages(['items' => '预设班次不可修改或删除']);
            }
        }
        foreach ($items as $item) {
            if ($item['start'] >= $item['end']) {
                throw ValidationException::withMessages(['items' => '班次结束时间必须晚于开始时间']);
            }
        }
        $data = ['schedule_shifts' => $items];
        $columns = ['am' => 'morning_slots', 'pm' => 'afternoon_slots', 'night' => 'evening_slots'];
        foreach ($items as $item) {
            if (isset($columns[$item['id']], $item['quota'])) {
                $data[$columns[$item['id']]] = $item['quota'];
            }
        }
        ClinicSetting::query()->updateOrCreate(['clinic_id' => $clinicId], $data);
        return $this->list($clinicId);
    }
}
