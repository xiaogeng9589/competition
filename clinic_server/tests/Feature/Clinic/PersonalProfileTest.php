<?php

use App\Models\Clinic\ClinicDepartment;
use App\Models\Clinic\ClinicInfo;
use App\Models\Clinic\DeptDoctorRelation;
use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function personalProfileMember(): object
{
    $member = DB::table('user_clinics as m')->join('users as u', 'u.id', '=', 'm.user_id')
        ->where('m.status', 1)->where('u.status', 1)->whereNull('m.deleted_at')->whereNull('u.deleted_at')
        ->select('m.user_id', 'm.clinic_id')->first();
    expect($member)->not->toBeNull();
    Sanctum::actingAs(User::findOrFail($member->user_id));
    return $member;
}

test('self profile only includes active assigned departments of the current clinic', function () {
    $member = personalProfileMember();
    DeptDoctorRelation::where('doctor_id', $member->user_id)->delete();
    $other = ClinicInfo::findOrFail($member->clinic_id)->replicate();
    $other->fill(['name' => '资料隔离测试诊所', 'clinic_code' => 'PROFILE-ISOLATION']);
    $other->save();
    $expected = [];
    foreach (['secondary', 'primary', 'inactive', 'deleted', 'removed', 'foreign'] as $kind) {
        $dept = ClinicDepartment::create(['clinic_id' => $kind === 'foreign' ? $other->id : $member->clinic_id,
            'name' => $kind, 'description' => '科室简介', 'leader_id' => $member->user_id, 'status' => $kind === 'inactive' ? 0 : 1]);
        $relation = DeptDoctorRelation::create(['doctor_id' => $member->user_id, 'dept_id' => $dept->id, 'is_primary' => $kind === 'primary' ? 1 : 0]);
        if ($kind === 'deleted') $dept->delete();
        if ($kind === 'removed') $relation->delete();
        if (in_array($kind, ['primary', 'secondary'])) $expected[$kind] = $dept->id;
    }
    $response = $this->withHeaders(['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $member->clinic_id])
        ->getJson('/api/user/info')->assertOk();
    $response->assertJsonPath('data.department.id', $expected['primary'])->assertJsonCount(2, 'data.departments');
    expect(array_column($response->json('data.departments'), 'id'))->toBe([$expected['primary'], $expected['secondary']]);
    expect($response->json('data.departments.0.description'))->toBe('科室简介');
    expect($response->json('data.created_at'))->not->toBeNull();
    $this->putJson('/api/user/profile', ['real_name' => '个人资料测试', 'gender' => 2, 'role_id' => 99999, 'clinic_id' => $other->id])->assertOk();
    $this->getJson('/api/user/info')->assertOk()->assertJsonPath('data.real_name', '个人资料测试')->assertJsonPath('data.gender', 2)->assertJsonPath('data.clinic_id', $member->clinic_id);
});

test('self profile accepts multipart avatar and rejects invalid files', function () {
    Storage::fake('public');
    $member = personalProfileMember();
    $this->withHeaders(['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $member->clinic_id]);
    $this->post('/api/user/profile', ['_method' => 'PUT', 'avatar_file' => UploadedFile::fake()->image('avatar.png')])->assertOk();
    $avatar = $this->getJson('/api/user/info')->assertOk()->json('data.avatar');
    expect($avatar)->toStartWith('/storage/avatars/'.$member->user_id.'/');
    Storage::disk('public')->assertExists(substr($avatar, strlen('/storage/')));
    $this->putJson('/api/user/profile', ['avatar_file' => UploadedFile::fake()->create('file.txt')])->assertUnprocessable();
    $this->putJson('/api/user/profile', ['avatar_file' => UploadedFile::fake()->image('large.png')->size(2049)])->assertUnprocessable();
});
