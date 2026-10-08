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
    public function uploadPhoto(Request $request): JsonResponse
    {
        $context = app(WorkspaceContext::class);
        abort_unless($this->canEdit($context), 403, '仅诊所管理员可以上传诊所照片');
        $clinicId = $this->clinicId($context);
        $request->validate(['file' => 'required|image|mimes:jpg,jpeg,png,bmp|max:10240']);
        $path = $request->file('file')->store("clinic-photos/{$clinicId}", 'public');
        abort_unless($path, 500, '诊所照片上传失败');

        return $this->success('诊所照片已上传', ['url' => '/storage/'.$path]);
    }

    public function consultationFees(): JsonResponse
    {
        $context = app(WorkspaceContext::class);

        return $this->success('诊查费获取成功', [
            ...app(\App\Services\DoctorConsultationFeeService::class)->list($this->clinicId($context)),
            'can_edit' => $this->canEdit($context),
        ]);
    }

    public function updateConsultationFee(Request $request, int $doctorId): JsonResponse
    {
        $context = app(WorkspaceContext::class);
        abort_unless($this->canEdit($context), 403, '仅诊所管理员可以修改诊查费');
        $data = $request->validate([
            'price' => ['present', 'nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'cost' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'insurance_code' => ['nullable', 'string', 'max:64'],
        ]);
        app(\App\Services\DoctorConsultationFeeService::class)->save($this->clinicId($context), $doctorId, $data);

        return $this->success('医生诊查费已保存');
    }

    public function show(): JsonResponse
    {
        $context = app(WorkspaceContext::class);
        $clinicId = $this->clinicId($context);
        $clinic = ClinicInfo::query()->findOrFail($clinicId);

        return $this->success('诊所设置获取成功', [
            'clinic' => $this->clinicProfile($clinic),
            'registration' => $this->registration($clinicId),
            'fee' => app(\App\Services\FeePolicyService::class)->settings($clinicId),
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
        if ($section === 'clinic-display') {
            $data = $request->validate([
                'medical_institution_code' => ['nullable', 'string', 'max:50'],
                'scope' => ['nullable', 'string', 'max:500'],
                'license_image' => ['prohibited'],
                'license' => ['prohibited'],
                'audit_status' => ['prohibited'],
                'clinic_photos' => ['required', 'array', 'min:3', 'max:6'],
                'clinic_photos.*.url' => ['required', 'string', 'max:500', 'distinct'],
                'clinic_photos.*.type' => ['required', 'in:front,interior,other'],
            ]);
            $clinic = ClinicInfo::query()->findOrFail($clinicId);
            $types = array_column($data['clinic_photos'], 'type');
            if (! in_array('front', $types, true) || ! in_array('interior', $types, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['clinic_photos' => '请至少提供一张门面照片和一张室内照片']);
            }
            $existingUrls = array_column($clinic->clinic_photos ?? [], 'url');
            foreach ($data['clinic_photos'] as $photo) {
                if (in_array($photo['url'], $existingUrls, true)) {
                    continue;
                }
                $prefix = "/storage/clinic-photos/{$clinicId}/";
                $filename = str_starts_with($photo['url'], $prefix) ? substr($photo['url'], strlen($prefix)) : '';
                if (! preg_match('/\A[a-zA-Z0-9]+\.(jpg|jpeg|png|bmp)\z/i', $filename)
                    || ! \Illuminate\Support\Facades\Storage::disk('public')->exists("clinic-photos/{$clinicId}/{$filename}")) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['clinic_photos' => '请上传本诊所的照片']);
                }
            }
            $clinic->update($data);
            $result = $this->clinicProfile($clinic->refresh());
        } elseif ($section === 'consultation') {
            $data = $request->validate([
                'consultation_fee' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            ]);
            ClinicSetting::query()->updateOrCreate(['clinic_id' => $clinicId], $data);
            $result = $data;
        } elseif ($section === 'registration') {
            $data = $request->validate([
                'registration_fee' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999.99'],
                'morning_slots' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
                'afternoon_slots' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
                'evening_slots' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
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
            if (array_key_exists('intake_fields', $data)) {
                $data['intake_fields'] = array_values(array_unique(array_merge(
                    ['name', 'gender', 'age'], $data['intake_fields']
                )));
            }
            ClinicSetting::query()->updateOrCreate(['clinic_id' => $clinicId], $data);
            $result = $this->registration($clinicId);
        } elseif ($section === 'fee') {
            $data = $request->validate([
                'doctor_price_edit' => ['required', 'boolean'],
                'cashier_item_price_edit' => ['required', 'boolean'],
                'cashier_total_edit' => ['required', 'boolean'],
                'unpaid_auto_close' => ['required', 'boolean'],
                'arrears_enabled' => ['required', 'boolean'],
                'refund_return_drugs' => ['required', 'boolean'],
                'fee_rounding' => ['required', 'in:none,ceil_tenth,ceil_yuan,floor_tenth,floor_yuan,round_tenth,round_yuan'],
                'unpaid_close_hours' => ['required', 'integer', 'between:1,168'],
            ]);
            ClinicSetting::query()->updateOrCreate(['clinic_id' => $clinicId], $data);
            $result = app(\App\Services\FeePolicyService::class)->settings($clinicId);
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
                'stock_warning_enabled' => ['sometimes', 'boolean'],
                'stock_warning_mode' => ['sometimes', 'in:quantity,turnover'],
                'stock_warning_include_disabled' => ['sometimes', 'boolean'],
                'expiry_warning_enabled' => ['sometimes', 'boolean'],
                'expiry_warning_include_disabled' => ['sometimes', 'boolean'],
                'split_sale_enabled' => ['sometimes', 'boolean'],
                'thresholds' => ['sometimes', 'array:western,herbal,granule,product,consumable'],
                'thresholds.*' => ['required', 'numeric', 'min:0', 'max:1000000'],
            ]);
            $days = $data['expiry_warning_days'];
            unset($data['expiry_warning_days']);
            $existing = ClinicSetting::valuesForClinic($clinicId)['inventory_options'] ?? [];
            ClinicSetting::query()->updateOrCreate(['clinic_id' => $clinicId], [
                'expiry_warning_days' => $days,
                'inventory_options' => $data ? array_replace_recursive($existing, $data) : ($existing ?: null),
            ]);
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
        return app(\App\Services\Inventory\InventorySettingsService::class)->settings($clinicId);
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
            'description', 'license', 'medical_license_no', 'id', 'clinic_code',
            'medical_institution_code', 'license_image',
            'clinic_photos', 'audit_status', 'audit_user_name', 'audit_time', 'audit_remark',
        ]);
    }
}
