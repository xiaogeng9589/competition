<?php

namespace Database\Seeders;

use App\Models\Clinic\ClinicInfo;
use App\Models\System\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ClinicMediaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinic = ClinicInfo::where('clinic_code', 'DEFAULT-001')->first();
        if (!$clinic) return;
        $reviewer = User::whereHas('role', fn ($query) => $query->where('code', 'SUPER'))->first();
        foreach (['front', 'room', 'lobby', 'license'] as $asset) {
            Storage::disk('public')->put("demo/clinic/{$clinic->id}/{$asset}.png", file_get_contents(public_path("demo/clinic/{$asset}.png")));
        }
        $base = "/storage/demo/clinic/{$clinic->id}";
        $data = [];
        if (!$clinic->clinic_photos) $data['clinic_photos'] = [
            ['url' => "{$base}/front.png", 'type' => 'front'],
            ['url' => "{$base}/room.png", 'type' => 'interior'],
            ['url' => "{$base}/lobby.png", 'type' => 'other'],
        ];
        if (!$clinic->scope) $data['scope'] = '内科、中医科';
        if (!$clinic->medical_institution_code) $data['medical_institution_code'] = 'DEMO-001';
        if (!$clinic->license_image) {
            $data += ['license' => $clinic->license ?: 'DEMO-LICENSE-001', 'license_image' => "{$base}/license.png",
                'audit_status' => $reviewer ? ClinicInfo::AUDIT_FINAL_PASS : ClinicInfo::AUDIT_NONE,
                'audit_user_id' => $reviewer?->id, 'audit_user_name' => $reviewer ? ($reviewer->real_name ?: $reviewer->username) : null,
                'audit_time' => $reviewer ? now() : null, 'audit_remark' => '模拟营业执照，供比赛原型演示'];
        }
        $clinic->update($data);
    }
}
