<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

test('organization manager saves clinic overview and uploaded photos for its clinic', function () {
    Storage::fake('public');
    $member = DB::table('organization_members as m')->join('users as u', 'u.id', '=', 'm.user_id')
        ->whereIn('m.role_code', ['ORG_OWNER', 'ORG_ADMIN'])->where('m.status', 1)
        ->where('u.status', 1)->whereNull('m.deleted_at')
        ->select('m.user_id', 'm.organization_id')->first();
    expect($member)->not->toBeNull();
    DB::table('user_clinics')->where('user_id', $member->user_id)->update(['status' => 0]);
    Sanctum::actingAs(User::findOrFail($member->user_id));
    $headers = ['X-Workspace-Type' => 'organization', 'X-Workspace-Id' => (string) $member->organization_id];
    $profile = $this->withHeaders($headers)->getJson('/api/clinic-settings')->assertOk()->json('data.clinic');
    expect($profile)->toHaveKeys(['id', 'clinic_code', 'medical_institution_code', 'license_image']);
    $url = $this->postJson('/api/clinic-settings/photo', ['file' => UploadedFile::fake()->image('license.png')])
        ->assertOk()->json('data.url');
    expect($url)->toStartWith('/storage/clinic-photos/'.$profile['id'].'/');
    Storage::disk('public')->assertExists(substr($url, strlen('/storage/')));
    $photos = [];
    foreach (['front', 'interior', 'other'] as $type) {
        $photoUrl = $this->postJson('/api/clinic-settings/photo', ['file' => UploadedFile::fake()->image($type.'.png')])->assertOk()->json('data.url');
        $photos[] = ['url' => $photoUrl, 'type' => $type];
    }
    $this->putJson('/api/clinic-settings/clinic-display', [
        'medical_institution_code'  => 'TEST-001', 'scope' => '内科、中医科', 'clinic_photos' => $photos,
    ])->assertOk()->assertJsonPath('data.medical_institution_code', 'TEST-001')
        ->assertJsonPath('data.scope', '内科、中医科')->assertJsonPath('data.license_image', $profile['license_image']);
    $this->getJson('/api/clinic-settings')->assertOk()->assertJsonPath('data.clinic.clinic_photos', $photos)
        ->assertJsonPath('data.clinic.name', $profile['name'])->assertJsonPath('data.clinic.phone', $profile['phone']);
    $this->putJson('/api/clinic-settings/clinic-display', ['license_image' => '/storage/clinic-licenses/999/foreign.png'])->assertUnprocessable();
    $this->putJson('/api/clinic-settings/clinic-display', ['clinic_photos' => array_slice($photos, 0, 2)])->assertUnprocessable();
    $this->putJson('/api/clinic-settings/clinic-display', ['clinic_photos' => array_map(fn ($photo) => [...$photo, 'type' => 'other'], $photos)])->assertUnprocessable();
    $this->putJson('/api/clinic-settings/clinic-display', ['clinic_photos' => $photos, 'audit_status' => 2])->assertUnprocessable();
    $this->postJson('/api/clinic-settings/photo', ['file' => UploadedFile::fake()->create('file.txt')])->assertUnprocessable();
    $this->postJson('/api/clinic-settings/photo', ['file' => UploadedFile::fake()->image('large.jpg')->size(10241)])->assertUnprocessable();
});

test('ordinary doctor cannot save clinic overview or upload a license', function () {
    $member = DB::table('user_clinics as uc')->join('roles as r', 'r.id', '=', 'uc.role_id')
        ->join('users as u', 'u.id', '=', 'uc.user_id')->whereIn('r.code', ['ADMIN', 'DOCTOR_ADMIN'])
        ->where('uc.status', 1)->where('u.status', 1)->whereNull('uc.deleted_at')->whereNull('u.deleted_at')
        ->select('uc.user_id', 'uc.clinic_id')->first();
    expect($member)->not->toBeNull();
    $role = \App\Models\System\Role::create(['clinic_id' => $member->clinic_id, 'code' => 'DOCTOR', 'name' => '设置测试医生', 'status' => 1]);
    DB::table('user_clinics')->where('clinic_id', $member->clinic_id)->where('user_id', $member->user_id)->update(['role_id' => $role->id]);
    Sanctum::actingAs(User::findOrFail($member->user_id));
    $this->withHeaders(['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $member->clinic_id])
        ->putJson('/api/clinic-settings/clinic-display', ['scope' => '内科'])->assertForbidden();
    $this->postJson('/api/clinic-settings/photo')->assertForbidden();
});
