<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

test('clinic manager can save expanded profile and inventory settings', function () {
    $membership = DB::table('user_clinics as uc')
        ->join('roles as r', 'r.id', '=', 'uc.role_id')
        ->join('users as u', 'u.id', '=', 'uc.user_id')
        ->whereIn('r.code', ['ADMIN', 'DOCTOR_ADMIN'])
        ->where('uc.status', 1)
        ->where('u.status', 1)
        ->select('uc.user_id', 'uc.clinic_id')
        ->first();

    if (! $membership) {
        $this->markTestSkipped('需要诊所管理员账号验证设置接口');
    }

    Sanctum::actingAs(User::query()->findOrFail($membership->user_id));
    $headers = [
        'X-Workspace-Type' => 'clinic',
        'X-Workspace-Id' => (string) $membership->clinic_id,
    ];

    $profile = $this->withHeaders($headers)
        ->getJson('/api/clinic-settings')
        ->assertOk()
        ->json('data.clinic');

    $this->withHeaders($headers)
        ->putJson('/api/clinic-settings/clinic', [
            'name' => $profile['name'],
            'address' => $profile['address'],
            'phone' => $profile['phone'],
            'short_name' => '测试简称',
            'emergency_phone' => '13900000000',
            'email' => 'clinic@example.com',
            'website' => 'https://example.com',
            'scope' => '中医门诊',
        ])
        ->assertOk()
        ->assertJsonPath('data.short_name', '测试简称')
        ->assertJsonPath('data.email', 'clinic@example.com');

    $this->withHeaders($headers)
        ->putJson('/api/clinic-settings/inventory', ['expiry_warning_days' => 45])
        ->assertOk()
        ->assertJsonPath('data.expiry_warning_days', 45);

    $this->withHeaders($headers)
        ->getJson('/api/clinic-settings')
        ->assertOk()
        ->assertJsonPath('data.inventory.expiry_warning_days', 45)
        ->assertJsonPath('data.clinic.short_name', '测试简称');

    $this->withHeaders($headers)
        ->putJson('/api/clinic-settings/inventory', ['expiry_warning_days' => 366])
        ->assertUnprocessable();
});

test('organization manager can update appointment rules for the single clinic', function () {
    $membership = DB::table('organization_members as m')
        ->join('users as u', 'u.id', '=', 'm.user_id')
        ->whereIn('m.role_code', ['ORG_OWNER', 'ORG_ADMIN'])
        ->where('m.status', 1)->where('u.status', 1)->whereNull('m.deleted_at')
        ->select('m.user_id', 'm.organization_id')->first();
    if (! $membership) {
        $this->markTestSkipped('需要组织管理员账号');
    }
    DB::table('user_clinics')->where('user_id', $membership->user_id)->update(['status' => 0]);
    Sanctum::actingAs(User::findOrFail($membership->user_id));
    $headers = ['X-Workspace-Type' => 'organization', 'X-Workspace-Id' => (string) $membership->organization_id];

    $this->withHeaders($headers)->getJson('/api/clinic-settings')
        ->assertOk()->assertJsonPath('data.can_edit', true);
    $this->withHeaders($headers)->putJson('/api/clinic-settings/registration', [
        'registration_fee' => 12, 'morning_slots' => 20,
        'afternoon_slots' => 18, 'evening_slots' => 8,
    ])->assertOk()->assertJsonPath('data.morning_slots', 20);
    $this->withHeaders($headers)->getJson('/api/clinic-settings')
        ->assertOk()->assertJsonPath('data.registration.morning_slots', 20);
    $this->withHeaders($headers)->putJson('/api/clinic-settings/printing', [
        'receipt_title' => '测试诊所小票', 'receipt_footer' => '感谢就诊', 'receipt_paper' => '58mm',
    ])->assertOk()->assertJsonPath('data.receipt_paper', '58mm');
    $this->withHeaders($headers)->getJson('/api/clinic-settings')
        ->assertOk()->assertJsonPath('data.printing.receipt_title', '测试诊所小票');
});

test('organization manager maintains clinic service catalog', function () {
    $membership = DB::table('organization_members as m')
        ->join('users as u', 'u.id', '=', 'm.user_id')
        ->whereIn('m.role_code', ['ORG_OWNER', 'ORG_ADMIN'])
        ->where('m.status', 1)->where('u.status', 1)->whereNull('m.deleted_at')
        ->select('m.user_id', 'm.organization_id')->first();
    if (! $membership) {
        $this->markTestSkipped('需要组织管理员账号');
    }
    DB::table('user_clinics')->where('user_id', $membership->user_id)->update(['status' => 0]);
    Sanctum::actingAs(User::findOrFail($membership->user_id));
    $headers = ['X-Workspace-Type' => 'organization', 'X-Workspace-Id' => (string) $membership->organization_id];
    $name = '测试诊疗项目'.uniqid();
    $id = $this->withHeaders($headers)->postJson('/api/clinic-service-items', [
        'name' => $name, 'type' => '诊疗费', 'price' => 80,
        'duration_minutes' => 30, 'enabled' => true,
    ])->assertOk()->json('data.id');
    $this->withHeaders($headers)->getJson('/api/clinic-service-items?enabled_only=1')
        ->assertOk()->assertJsonFragment(['name' => $name]);
    $this->withHeaders($headers)->putJson('/api/clinic-service-items/'.$id, [
        'name' => $name, 'type' => '诊疗费', 'price' => 90,
        'duration_minutes' => 45, 'enabled' => false,
    ])->assertOk()->assertJsonPath('data.enabled', false);
    $this->withHeaders($headers)->deleteJson('/api/clinic-service-items/'.$id)->assertOk();
});
