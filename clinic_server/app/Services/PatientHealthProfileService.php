<?php

namespace App\Services;

use App\Models\Patient\PatientInfo;
use App\Models\Patient\PatientVisitRecord;

class PatientHealthProfileService
{
    public function sync(PatientVisitRecord $visit, array $fields): void
    {
        $patient = PatientInfo::where('clinic_id', $visit->clinic_id)->lockForUpdate()->find($visit->patient_id);
        if (! $patient) return;

        foreach (['past_history', 'allergy_history'] as $field) {
            if (! array_key_exists($field, $fields)) continue;
            $incoming = trim((string) ($fields[$field] ?? ''));
            if ($incoming === '' || in_array($incoming, ['-', '不详', '未知', '待补充', '未填写'], true)) continue;
            $existing = trim((string) $patient->$field);

            if ($existing === '') {
                $patient->$field = $incoming;
            } elseif (self::isPositiveHistory($incoming)) {
                if (! self::isPositiveHistory($existing) || str_contains($incoming, $existing)) {
                    $patient->$field = $incoming;
                } elseif (! str_contains($existing, $incoming)) {
                    $patient->$field = $existing.'；'.$incoming;
                }
            }
        }

        if ($patient->isDirty()) $patient->save();
    }

    public static function isPositiveHistory(?string $text): bool
    {
        $text = trim((string) $text);
        if ($text === '' || $text === '-') return false;

        // 只生成信息类别标签；否认、不详与待确认的陈述不自动标为阳性。
        foreach (preg_split('/[；;。\r\n]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $statement) {
            $statement = trim($statement);
            if ($statement !== '' && ! preg_match('/否认|疑似|待排|待确认|不详|未知|(?:无|没有|未见|未发现).{0,12}(?:过敏|病史)|^(?:无|既往体健|既往健康|未见|未发现|暂无|未填写|待补充)/u', $statement)) return true;
        }
        return false;
    }
}
