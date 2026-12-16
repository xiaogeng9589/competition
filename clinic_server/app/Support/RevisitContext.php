<?php

namespace App\Support;

use App\Models\Patient\PatientFollowUp;
use App\Models\Patient\PatientVisitRecord;
use Illuminate\Validation\ValidationException;

class RevisitContext
{
    public static function rules(): array
    {
        return [
            'revisit' => 'nullable|array:source,previous_visit_id,external_summary,changes,plan_id',
            'revisit.source' => 'required_with:revisit|in:clinic,external',
            'revisit.previous_visit_id' => 'nullable|integer|min:1',
            'revisit.external_summary' => 'nullable|string|max:2000',
            'revisit.changes' => 'nullable|string|max:2000',
            'revisit.plan_id' => 'nullable|integer|min:1',
        ];
    }

    public static function verify(?array $data, int $clinic, int $patient, ?int $register, bool $completing = false): void
    {
        if ($data === null) {
            return;
        }

        $external = ($data['source'] ?? '') === 'external';
        if (!$external && !empty($data['previous_visit_id'])) {
            $exists = PatientVisitRecord::where('clinic_id', $clinic)->where('patient_id', $patient)
                ->where('status', 2)->when($register, fn ($q) => $q->where(fn ($query) =>
                    $query->whereNull('register_id')->orWhere('register_id', '!=', $register)))
                ->whereKey($data['previous_visit_id'])->exists();
            if (!$exists) {
                throw ValidationException::withMessages(['revisit.previous_visit_id' => '请选择该患者在本诊所的其他已完成病历']);
            }
        }
        if ($completing && (blank($data['changes'] ?? null) || ($external
            ? blank($data['external_summary'] ?? null) : empty($data['previous_visit_id'])))) {
            throw ValidationException::withMessages(['revisit' => '请补全关联病历或外院摘要，并记录本次病情变化']);
        }
        if (!empty($data['plan_id'])) {
            $workspace = request()->attributes->get('workspace_context');
            abort_unless($workspace?->hasAnyPermission(['PATIENT_EDIT']), 403);
            $exists = PatientFollowUp::where('clinic_id', $clinic)->where('patient_id', $patient)
                ->where('method', '到院')->where('status', 'pending')->whereKey($data['plan_id'])->exists();
            if (!$exists) {
                throw ValidationException::withMessages(['revisit.plan_id' => '该到院计划不可用，请重新选择']);
            }
        }
    }
}
