<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Clinic\ClinicInfo;
use App\Models\Clinic\ClinicSetting;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClinicSettingController extends Controller
{
    public function show(): JsonResponse
    {
        $context = app(WorkspaceContext::class);
        $clinicId = $this->clinicId($context);
        $clinic = ClinicInfo::query()->findOrFail($clinicId);

        return $this->success('诊所设置获取成功', [
            'clinic' => $this->clinicProfile($clinic),
            'registration' => $this->registration($clinicId),
            'pharmacy' => $this->pharmacy($clinicId),
            'inventory' => $this->inventory($clinicId),
            'printing' => $this->printing($clinicId),
            'can_edit' => $this->canEdit($context),
        ]);
    }

    public function update(Request $request, string $section): JsonResponse
    {
        $context = app(WorkspaceContext::class);
        if (! $this->canEdit($context)) {
            return $this->error('仅诊所管理员可以修改设置', [], 403, 403);
        }

        $clinicId = $this->clinicId($context);
        if ($section === 'clinic') {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:100'],
                'address' => ['required', 'string', 'max:500'],
                'phone' => ['required', 'string', 'max:20'],
                'hours' => ['nullable', 'string', 'max:100'],
                'short_name' => ['nullable', 'string', 'max:50'],
                'emergency_phone' => ['nullable', 'string', 'max:20'],
                'email' => ['nullable', 'email', 'max:100'],
                'website' => ['nullable', 'url', 'max:200'],
                'principal_name' => ['nullable', 'string', 'max:50'],
                'principal_phone' => ['nullable', 'string', 'max:20'],
                'scope' => ['nullable', 'string', 'max:500'],
                'description' => ['nullable', 'string', 'max:2000'],
            ]);
            ClinicInfo::query()->findOrFail($clinicId)->update($data);
            $result = $this->clinicProfile(ClinicInfo::query()->findOrFail($clinicId));
        } elseif ($section === 'registration') {
            $data = $request->validate([
                'registration_fee' => ['required', 'numeric', 'min:0', 'max:9999.99'],
                'morning_slots' => ['required', 'integer', 'min:1', 'max:100'],
                'afternoon_slots' => ['required', 'integer', 'min:1', 'max:100'],
                'evening_slots' => ['required', 'integer', 'min:1', 'max:100'],
                'booking_mode' => ['sometimes', 'required', 'in:period,interval'],
                'booking_interval' => ['sometimes', 'required', 'integer', 'in:15,30,60'],
                'booking_enabled' => ['sometimes', 'required', 'boolean'],
                'release_days' => ['sometimes', 'required', 'integer', 'between:0,30'],
                'release_time' => ['sometimes', 'required', 'date_format:H:i'],
                'expiry_minutes' => ['sometimes', 'required', 'integer', 'between:0,120'],
                'onsite_checkin' => ['sometimes', 'required', 'boolean'],
                'intake_fields' => ['sometimes', 'array'],
                'intake_fields.*' => ['in:name,gender,age,address,id_card'],
            ]);
            ClinicSetting::query()->updateOrCreate(['clinic_id' => $clinicId], $data);
            $result = $this->registration($clinicId);
        } elseif ($section === 'pharmacy') {
            $data = $request->validate([
                'rejection_reasons' => ['required', 'array', 'min:1', 'max:8'],
                'rejection_reasons.*' => ['required', 'string', 'max:40', 'distinct'],
            ]);
            ClinicSetting::query()->updateOrCreate(['clinic_id' => $clinicId], $data);
            $result = $this->pharmacy($clinicId);
        } elseif ($section === 'inventory') {
            $data = $request->validate([
                'expiry_warning_days' => ['required', 'integer', 'min:1', 'max:365'],
            ]);
            ClinicSetting::query()->updateOrCreate(['clinic_id' => $clinicId], $data);
            $result = $this->inventory($clinicId);
        } elseif ($section === 'printing') {
            $data = $request->validate([
                'receipt_title' => ['nullable', 'string', 'max:80'],
                'receipt_footer' => ['nullable', 'string', 'max:200'],
                'receipt_paper' => ['required', 'in:58mm,80mm'],
            ]);
            ClinicSetting::query()->updateOrCreate(['clinic_id' => $clinicId], $data);
            $result = $this->printing($clinicId);
        } else {
            return $this->error('未知的设置分组', [], 404, 404);
        }

        return $this->success('设置已保存', $result);
    }

    private function clinicId(WorkspaceContext $context): int
    {
        if ($context->isClinic()) {
            return (int) $context->clinicId;
        }

        $ids = DB::table('clinic_infos')->where('organization_id', $context->organizationId)
            ->whereNull('deleted_at')->pluck('id');
        abort_unless($ids->count() === 1, 422, '当前管理空间需要且仅支持一家诊所');
        return (int) $ids->first();
    }

    private function canEdit(WorkspaceContext $context): bool
    {
        return in_array($context->roleCode, $context->isOrganization()
            ? ['ORG_ADMIN', 'ORG_OWNER'] : ['ADMIN', 'DOCTOR_ADMIN'], true);
    }

    private function registration(int $clinicId): array
    {
        return collect(ClinicSetting::valuesForClinic($clinicId))
            ->only(['registration_fee', 'morning_slots', 'afternoon_slots', 'evening_slots',
                'booking_mode', 'booking_interval', 'booking_enabled', 'release_days',
                'release_time', 'expiry_minutes', 'onsite_checkin', 'intake_fields'])->all();
    }

    private function pharmacy(int $clinicId): array
    {
        return collect(ClinicSetting::valuesForClinic($clinicId))->only(['rejection_reasons'])->all();
    }

    private function inventory(int $clinicId): array
    {
        return collect(ClinicSetting::valuesForClinic($clinicId))->only(['expiry_warning_days'])->all();
    }

    private function printing(int $clinicId): array
    {
        return collect(ClinicSetting::valuesForClinic($clinicId))
            ->only(['receipt_title', 'receipt_footer', 'receipt_paper'])->all();
    }

    private function clinicProfile(ClinicInfo $clinic): array
    {
        return $clinic->only([
            'name', 'short_name', 'address', 'phone', 'hours', 'emergency_phone',
            'email', 'website', 'principal_name', 'principal_phone', 'scope',
            'description', 'license', 'medical_license_no',
        ]);
    }
}
