<?php

namespace App\Services\Platform;

use App\Models\Clinic\ClinicInfo;
use App\Models\Organization\Organization;
use App\Models\System\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ClinicCredentialService
{
    public function clinic(int $organizationId): ClinicInfo
    {
        $organization = Organization::findOrFail($organizationId);
        return ClinicInfo::where('organization_id', $organizationId)->findOrFail($organization->primary_clinic_id);
    }

    public function details(int $organizationId): array
    {
        return $this->clinic($organizationId)->only(['id', 'name', 'license', 'license_image', 'audit_status', 'audit_user_name', 'audit_time', 'audit_remark']);
    }

    public function upload(int $organizationId, UploadedFile $file): string
    {
        $clinic = $this->clinic($organizationId);
        $path = $file->store("clinic-licenses/{$clinic->id}", 'public');
        abort_unless($path, 500, '营业执照上传失败');
        return '/storage/'.$path;
    }

    public function save(int $organizationId, array $data): array
    {
        return DB::transaction(function () use ($organizationId, $data) {
            $clinic = ClinicInfo::whereKey($this->clinic($organizationId)->id)->lockForUpdate()->firstOrFail();
            if ($data['license_image'] !== $clinic->license_image) {
                $prefix = "/storage/clinic-licenses/{$clinic->id}/";
                $filename = str_starts_with($data['license_image'], $prefix) ? substr($data['license_image'], strlen($prefix)) : '';
                if (!preg_match('/\A[a-zA-Z0-9]+\.(jpg|jpeg|png|bmp)\z/i', $filename)
                    || !Storage::disk('public')->exists("clinic-licenses/{$clinic->id}/{$filename}")) {
                    throw ValidationException::withMessages(['license_image' => '请上传该诊所的营业执照']);
                }
            }
            $changed = $data['license'] !== $clinic->license || $data['license_image'] !== $clinic->license_image;
            $clinic->fill($data);
            if ($changed) $clinic->fill(['audit_status' => 0, 'audit_user_id' => null, 'audit_user_name' => null, 'audit_time' => null, 'audit_remark' => null]);
            $clinic->save();
            return $this->details($organizationId);
        });
    }

    public function review(int $organizationId, User $reviewer, string $action, ?string $remark): array
    {
        return DB::transaction(function () use ($organizationId, $reviewer, $action, $remark) {
            $clinic = ClinicInfo::whereKey($this->clinic($organizationId)->id)->lockForUpdate()->firstOrFail();
            if (!$clinic->license || !$clinic->license_image) {
                throw ValidationException::withMessages(['license' => '请先录入营业执照号和图片']);
            }
            $clinic->update([
                'audit_status' => $action === 'approve' ? ClinicInfo::AUDIT_FINAL_PASS : ClinicInfo::AUDIT_REJECTED,
                'audit_user_id' => $reviewer->id, 'audit_user_name' => $reviewer->real_name ?: $reviewer->username,
                'audit_time' => now(), 'audit_remark' => $remark,
            ]);
            return $this->details($organizationId);
        });
    }
}
