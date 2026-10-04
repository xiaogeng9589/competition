<?php

use App\Models\Organization\ClinicRegistrationApplication;
use App\Models\System\User;
use App\Services\Workspace\ClinicProvisioningService;
use App\Services\Workspace\SoleDoctorOwnershipService;
use App\Services\Workspace\WorkspaceService;
use Database\Seeders\CompetitionDemoSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SingleClinicDemoSeeder;
use Database\Seeders\SingleClinicSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function soleDoctorFixture(int $doctorCount = 1): array
{
    $organizationId = DB::table('organizations')->insertGetId([
        'name' => '负责人权限测试'.uniqid(), 'max_clinics' => 1, 'status' => 1,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $clinicId = DB::table('clinic_infos')->insertGetId([
        'organization_id' => $organizationId, 'name' => '单医生测试诊所',
        'address' => '测试地址', 'phone' => '021-00000000', 'status' => 3,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('organizations')->where('id', $organizationId)->update(['primary_clinic_id' => $clinicId]);
    DB::table('organization_subscriptions')->insert([
        'organization_id' => $organizationId,
        'edition_id' => DB::table('clinic_editions')->where('code', 'SOLO')->value('id'),
        'starts_at' => now()->subDay(), 'expires_at' => null, 'status' => 1, 'max_clinics' => 1,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $doctorRoleId = DB::table('roles')->where('code', 'DOCTOR')->whereNull('clinic_id')
        ->whereNull('organization_id')->where('status', 1)->value('id');
    $doctors = [];
    for ($index = 0; $index < $doctorCount; $index++) {
        $doctor = User::query()->create([
            'username' => 'owner_doctor_'.uniqid(), 'real_name' => '测试医生'.$index,
            'password' => Hash::make('password'), 'clinic_id' => $clinicId,
            'role_id' => $doctorRoleId, 'status' => 1,
        ]);
        DB::table('user_clinics')->insert([
            'clinic_id' => $clinicId, 'user_id' => $doctor->id, 'role_id' => $doctorRoleId,
            'is_primary' => 1, 'status' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $doctors[] = $doctor;
    }

    return compact('organizationId', 'clinicId', 'doctorRoleId', 'doctors');
}

test('data migration restores scoped doctor administrator and ownership idempotently', function () {
    $fixture = soleDoctorFixture();
    $migration = require database_path('migrations/2026_10_04_000001_restore_sole_doctor_ownership.php');
    $migration->up();
    $migration->up();
    $doctor = $fixture['doctors'][0]->fresh();
    $role = $doctor->role;

    expect($role->code)->toBe('DOCTOR_ADMIN')
        ->and($role->clinic_id)->toBe($fixture['clinicId'])
        ->and($role->is_assignable)->toBeFalse()
        ->and(DB::table('clinic_infos')->where('id', $fixture['clinicId'])->value('principal_id'))->toBe($doctor->id)
        ->and(DB::table('organizations')->where('id', $fixture['organizationId'])->value('owner_user_id'))->toBe($doctor->id)
        ->and(DB::table('roles')->where('code', 'DOCTOR_ADMIN')->where('clinic_id', $fixture['clinicId'])->count())->toBe(1)
        ->and(DB::table('organization_members')->where('organization_id', $fixture['organizationId'])->where('role_code', 'ORG_OWNER')->count())->toBe(1);

    $expectedIds = DB::table('permissions')->whereIn('workspace_type', ['clinic', 'both'])
        ->where('status', 1)->whereNull('deleted_at')->where('code', '!=', 'SUPER')->pluck('id')->sort()->values()->all();
    $actualIds = DB::table('role_permissions')->where('role_id', $role->id)
        ->whereNull('deleted_at')->pluck('perm_id')->sort()->values()->all();
    expect($actualIds)->toBe($expectedIds);
});

test('owner doctor receives administrator snapshot and can write clinic settings and service catalog', function () {
    $fixture = soleDoctorFixture();
    app(SoleDoctorOwnershipService::class)->syncClinic($fixture['clinicId']);
    Sanctum::actingAs($fixture['doctors'][0]->fresh());
    $this->getJson('/api/user/info')->assertOk()
        ->assertJsonPath('data.is_clinic_admin', true)
        ->assertJsonPath('data.workspace_role.code', 'DOCTOR_ADMIN');
    $this->getJson('/api/clinic-settings')->assertOk()->assertJsonPath('data.can_edit', true);
    $this->putJson('/api/clinic-settings/inventory', ['expiry_warning_days' => 42])
        ->assertOk()->assertJsonPath('data.expiry_warning_days', 42);
    $this->postJson('/api/clinic-service-items', [
        'name' => '负责人测试诊疗', 'type' => '诊疗费', 'price' => 20, 'enabled' => true, 'duration_minutes' => 30,
    ])->assertOk();
    $this->postJson('/api/employee-schedules/weekly', [
        'doctor_id' => $fixture['doctors'][0]->id,
        'items' => array_map(fn ($weekday) => [
            'weekday' => $weekday, 'status' => 2, 'am_start' => null, 'am_end' => null,
            'pm_start' => null, 'pm_end' => null, 'night_start' => null, 'night_end' => null,
        ], range(1, 7)),
    ])->assertOk();
    expect($fixture['doctors'][0]->fresh()->hasRole('DOCTOR'))->toBeTrue();
    $this->getJson('/api/platform/organizations')->assertForbidden();
    $this->withHeaders(['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => '999999'])
        ->getJson('/api/clinic-settings')->assertForbidden();
});

test('multiple active doctors remain ordinary doctors without administrator access', function () {
    $fixture = soleDoctorFixture(2);
    app(SoleDoctorOwnershipService::class)->syncClinic($fixture['clinicId']);
    foreach ($fixture['doctors'] as $doctor) {
        expect($doctor->fresh()->role->code)->toBe('DOCTOR');
    }
    Sanctum::actingAs($fixture['doctors'][0]);
    $this->getJson('/api/clinic-settings')->assertOk()->assertJsonPath('data.can_edit', false);
    $this->putJson('/api/clinic-settings/inventory', ['expiry_warning_days' => 42])->assertForbidden();
});

test('inactive or deleted doctors and stale legacy clinic assignments do not affect sole doctor count', function () {
    $fixture = soleDoctorFixture(3);
    $fixture['doctors'][1]->update(['status' => 0]);
    $fixture['doctors'][2]->delete();
    User::query()->create([
        'username' => 'legacy_doctor_'.uniqid(), 'real_name' => '旧归属医生',
        'password' => Hash::make('password'), 'clinic_id' => $fixture['clinicId'],
        'role_id' => $fixture['doctorRoleId'], 'status' => 1,
    ]);
    app(SoleDoctorOwnershipService::class)->syncClinic($fixture['clinicId']);
    expect($fixture['doctors'][0]->fresh()->role->code)->toBe('DOCTOR_ADMIN')
        ->and($fixture['doctors'][1]->fresh()->role->code)->toBe('DOCTOR');
});

test('a successor replaces the previous owner without granting a second owner on reactivation', function () {
    $fixture = soleDoctorFixture(2);
    $fixture['doctors'][1]->update(['status' => 0]);
    app(SoleDoctorOwnershipService::class)->syncClinic($fixture['clinicId']);
    $fixture['doctors'][0]->update(['status' => 0]);
    $fixture['doctors'][1]->update(['status' => 1]);
    app(SoleDoctorOwnershipService::class)->syncForUser($fixture['doctors'][1]->id);
    $fixture['doctors'][0]->update(['status' => 1]);
    app(SoleDoctorOwnershipService::class)->syncForUser($fixture['doctors'][0]->id);
    expect($fixture['doctors'][0]->fresh()->role->code)->toBe('DOCTOR')
        ->and($fixture['doctors'][1]->fresh()->role->code)->toBe('DOCTOR_ADMIN')
        ->and(DB::table('organizations')->where('id', $fixture['organizationId'])->value('owner_user_id'))->toBe($fixture['doctors'][1]->id)
        ->and(DB::table('organization_members')->where('organization_id', $fixture['organizationId'])->where('role_code', 'ORG_OWNER')->count())->toBe(1);
});

test('repeating default and demo seeders preserves the sole doctor ownership', function () {
    $this->seed([SingleClinicSeeder::class, SingleClinicDemoSeeder::class, CompetitionDemoSeeder::class, RolesSeeder::class]);
    $this->seed([SingleClinicSeeder::class, SingleClinicDemoSeeder::class]);
    $doctor = User::query()->where('username', 'doctor')->firstOrFail();
    expect($doctor->role->code)->toBe('DOCTOR_ADMIN')
        ->and(DB::table('clinic_infos')->where('id', $doctor->clinic_id)->value('principal_id'))->toBe($doctor->id)
        ->and($doctor->role->status)->toBe(1);
});

test('employee status updates promote the sole remaining doctor automatically', function () {
    $fixture = soleDoctorFixture(2);
    $manager = User::query()->create([
        'username' => 'owner_manager_'.uniqid(), 'real_name' => '测试管理员',
        'password' => Hash::make('password'), 'status' => 1,
    ]);
    $managerRoleId = DB::table('roles')->insertGetId([
        'name' => '测试管理员', 'code' => 'ORG_ADMIN', 'scope_type' => 'organization',
        'organization_id' => $fixture['organizationId'], 'status' => 1, 'is_system' => 1, 'is_assignable' => 0,
    ]);
    DB::table('organization_members')->insert([
        'organization_id' => $fixture['organizationId'], 'user_id' => $manager->id,
        'role_id' => $managerRoleId,
        'role_code' => 'ORG_ADMIN', 'status' => 1,
    ]);
    $permissionId = DB::table('permissions')->where('code', 'USER_TOGGLE_STATUS')->value('id');
    DB::table('role_permissions')->insert(['role_id' => $managerRoleId, 'perm_id' => $permissionId]);
    Sanctum::actingAs($manager);
    $this->putJson('/api/users/'.$fixture['doctors'][1]->id.'/toggle-status')->assertOk();
    expect($fixture['doctors'][0]->fresh()->role->code)->toBe('DOCTOR_ADMIN');
});

test('a clinic owner keeps administrator rights when another doctor joins', function () {
    $fixture = soleDoctorFixture(2);
    $fixture['doctors'][1]->update(['status' => 0]);
    app(SoleDoctorOwnershipService::class)->syncClinic($fixture['clinicId']);
    $fixture['doctors'][1]->update(['status' => 1]);
    DB::table('user_clinics')->where('user_id', $fixture['doctors'][0]->id)->update(['role_id' => $fixture['doctorRoleId']]);
    app(SoleDoctorOwnershipService::class)->syncClinic($fixture['clinicId']);
    $roleId = DB::table('user_clinics')->where('user_id', $fixture['doctors'][0]->id)->value('role_id');
    expect(DB::table('roles')->where('id', $roleId)->value('code'))->toBe('DOCTOR_ADMIN')
        ->and($fixture['doctors'][1]->fresh()->role->code)->toBe('DOCTOR');
});

test('approval provisions the sole doctor with administrator privileges immediately', function () {
    $applicant = User::query()->create([
        'username' => 'new_owner_'.uniqid(), 'real_name' => '申请医生',
        'password' => Hash::make('password'), 'status' => 0,
    ]);
    $application = ClinicRegistrationApplication::query()->create([
        'user_id' => $applicant->id, 'clinic_name' => '新诊所', 'clinic_address' => '测试地址',
        'clinic_phone' => '021-00000000', 'status' => 0,
    ]);
    $reviewer = User::query()->whereHas('role', fn ($q) => $q->where('code', 'SUPER'))->firstOrFail();
    $organization = app(ClinicProvisioningService::class)->approve($application, $reviewer);
    $context = app(WorkspaceService::class)->defaultContext($applicant->fresh());
    expect($context->roleCode)->toBe('DOCTOR_ADMIN')
        ->and($applicant->fresh()->role->code)->toBe('DOCTOR_ADMIN')
        ->and($applicant->fresh()->clinic_id)->toBe($organization->primary_clinic_id)
        ->and($context->clinicId)->toBe($organization->primary_clinic_id)
        ->and($context->hasAnyPermission(['DEPARTMENT_CREATE']))->toBeTrue();
});

test('administrator permissions remain subject to edition write restrictions', function () {
    $fixture = soleDoctorFixture();
    app(SoleDoctorOwnershipService::class)->syncClinic($fixture['clinicId']);
    DB::table('organization_subscriptions')->where('organization_id', $fixture['organizationId'])
        ->update(['expires_at' => now()->subDay()]);
    Sanctum::actingAs($fixture['doctors'][0]->fresh());
    $this->getJson('/api/user/info')->assertOk()
        ->assertJsonPath('data.is_clinic_admin', true)
        ->assertJsonPath('data.current_workspace.access_mode', 'read_only')
        ->assertJsonPath('data.buttons', []);
    $this->putJson('/api/clinic-settings/inventory', ['expiry_warning_days' => 42])
        ->assertForbidden()->assertJsonPath('code', 40320);
});
