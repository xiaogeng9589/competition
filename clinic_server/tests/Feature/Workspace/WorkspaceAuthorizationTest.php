<?php

use App\Models\Organization\OrganizationMember;
use App\Models\System\Permission;
use App\Models\System\Role;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function workspaceOwnerMembership(bool $organizationOnly = true): OrganizationMember
{
    $membership = OrganizationMember::query()
        ->where('status', 1)
        ->whereIn('role_code', ['ORG_OWNER', 'ORG_ADMIN'])
        ->whereHas('user', fn ($query) => $query->where('status', 1))
        ->with(['user', 'organization'])
        ->firstOrFail();

    if ($organizationOnly) {
        DB::table('user_clinics')->where('user_id', $membership->user_id)->update(['status' => 0]);
    }

    return $membership;
}

function organizationHeaders(OrganizationMember $membership): array
{
    return [
        'X-Workspace-Type' => 'organization',
        'X-Workspace-Id' => (string) $membership->organization_id,
    ];
}

test('organization context cannot call patient detail APIs', function () {
    $membership = workspaceOwnerMembership();
    Sanctum::actingAs($membership->user);

    $this->withHeaders(organizationHeaders($membership))
        ->getJson('/api/patients')
        ->assertForbidden()
        ->assertJsonPath('code', 40311);
});

test('organization manager cannot select a clinic owned by another organization', function () {
    $membership = workspaceOwnerMembership();
    $foreignClinicId = DB::table('clinic_infos')
        ->where('organization_id', '!=', $membership->organization_id)
        ->whereNull('deleted_at')
        ->value('id');

    if (! $foreignClinicId) {
        $this->markTestSkipped('需要至少两个总部验证跨组织诊所隔离');
    }

    Sanctum::actingAs($membership->user);
    $this->withHeaders(organizationHeaders($membership))
        ->getJson('/api/medicare/config?clinic_id='.$foreignClinicId)
        ->assertForbidden()
        ->assertJsonPath('code', 40312);

    $this->withHeaders(organizationHeaders($membership))
        ->getJson('/api/employee-salaries?clinic_id='.$foreignClinicId)
        ->assertForbidden()
        ->assertJsonPath('code', 40312);

    $this->withHeaders(organizationHeaders($membership))
        ->getJson('/api/employee-schedules/temporary?clinic_id='.$foreignClinicId)
        ->assertForbidden()
        ->assertJsonPath('code', 40312);
});

test('organization manager cannot grant organization permissions to a clinic role', function () {
    $membership = workspaceOwnerMembership();
    $clinicId = DB::table('clinic_infos')
        ->where('organization_id', $membership->organization_id)
        ->whereNull('deleted_at')
        ->value('id');
    $organizationPermission = Permission::query()
        ->where('workspace_type', 'organization')
        ->where('status', 1)
        ->firstOrFail();

    $role = Role::query()->create([
        'name' => '测试诊所角色'.uniqid(),
        'code' => 'TEST_CLINIC_'.strtoupper(uniqid()),
        'scope_type' => 'clinic',
        'organization_id' => $membership->organization_id,
        'clinic_id' => $clinicId,
        'description' => 'workspace authorization test',
        'is_system' => false,
        'status' => 1,
    ]);

    Sanctum::actingAs($membership->user);
    $this->withHeaders(organizationHeaders($membership))
        ->postJson('/api/roles/'.$role->id.'/bind-permissions', [
            'perm_ids' => [$organizationPermission->id],
        ])
        ->assertForbidden()
        ->assertJsonPath('code', 40313);
});

test('single clinic organization cannot create another clinic', function () {
    $membership = workspaceOwnerMembership();
    $organization = $membership->organization;

    expect($organization->clinics()->count())->toBeGreaterThanOrEqual(1);
    $organization->update(['max_clinics' => 1]);

    Sanctum::actingAs($membership->user);
    $this->withHeaders(organizationHeaders($membership))
        ->postJson('/api/clinics', [
            'name' => 'Quota Test Clinic',
            'clinic_type' => 1,
            'nature' => 1,
            'phone' => '07710000000',
        ])
        ->assertForbidden();
});

test('organization manager can create a department for its clinic', function () {
    $membership = workspaceOwnerMembership();
    $clinicId = $membership->organization->clinics()->value('id');

    Sanctum::actingAs($membership->user);
    $this->withHeaders(organizationHeaders($membership))
        ->postJson('/api/departments', [
            'clinic_id' => $clinicId,
            'name' => 'Workspace Test Department '.uniqid(),
            'status' => 1,
        ])
        ->assertCreated()
        ->assertJsonPath('code', 201)
        ->assertJsonPath('data.department.clinic_id', $clinicId);
});

test('clinic requests use validated workspace membership instead of legacy user clinic id', function () {
    $membership = workspaceOwnerMembership(false);
    $user = $membership->user;
    $clinicId = $membership->organization->clinics()
        ->whereHas('users', fn ($query) => $query->where('users.id', $user->id))
        ->value('clinic_infos.id');
    $foreignClinicId = DB::table('clinic_infos')
        ->where('id', '!=', $clinicId)
        ->whereNull('deleted_at')
        ->value('id');

    if (! $foreignClinicId) {
        $this->markTestSkipped('需要至少两个诊所验证旧兼容字段不会参与授权');
    }

    $user->forceFill(['clinic_id' => $foreignClinicId])->save();
    Sanctum::actingAs($user->fresh());

    $this->withHeaders([
        'X-Workspace-Type' => 'clinic',
        'X-Workspace-Id' => (string) $clinicId,
    ])->getJson('/api/reports/revenue')
        ->assertOk()
        ->assertJsonPath('code', 200);

    expect($user->fresh()->clinic_id)->toBe($foreignClinicId);
});

test('organization manager can access authorized clinic configuration endpoints', function () {
    $membership = workspaceOwnerMembership();
    $clinicId = $membership->organization->clinics()->value('id');

    Sanctum::actingAs($membership->user);
    $this->withHeaders(organizationHeaders($membership))
        ->getJson('/api/configs?clinic_id='.$clinicId)
        ->assertOk()
        ->assertJsonPath('code', 200);

    $this->withHeaders(organizationHeaders($membership))
        ->getJson('/api/medicare/config?clinic_id='.$clinicId)
        ->assertOk()
        ->assertJsonPath('code', 200);
});

test('clinic administrator can manage only their own schedules', function () {
    $membership = DB::table('user_clinics as membership')
        ->join('roles as role', 'role.id', '=', 'membership.role_id')
        ->join('users as user', 'user.id', '=', 'membership.user_id')
        ->whereIn('role.code', ['ADMIN', 'DOCTOR_ADMIN'])
        ->where('membership.status', 1)->where('user.status', 1)
        ->whereNull('membership.deleted_at')->first(['membership.clinic_id', 'membership.user_id']);
    if (! $membership) {
        $this->markTestSkipped('需要诊所管理员账号');
    }

    Sanctum::actingAs(\App\Models\System\User::findOrFail($membership->user_id));
    $headers = ['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $membership->clinic_id];
    $this->withHeaders($headers)->getJson('/api/employee-schedules/doctors')
        ->assertOk()->assertJsonPath('code', 200);

    $foreignClinicId = DB::table('clinic_infos')->where('id', '!=', $membership->clinic_id)
        ->whereNull('deleted_at')->value('id');
    if ($foreignClinicId) {
        $this->withHeaders($headers)
            ->getJson('/api/employee-schedules/doctors?clinic_id='.$foreignClinicId)
            ->assertForbidden();
    }
});

test('ordinary doctor cannot manage clinic schedules', function () {
    $clinicId = DB::table('clinic_infos')->whereNull('deleted_at')->value('id');
    $roleId = DB::table('roles')->where('code', 'DOCTOR')->whereNull('clinic_id')
        ->whereNull('organization_id')->where('status', 1)->value('id');
    $doctor = \App\Models\System\User::query()->create([
        'username' => 'ordinary_schedule_doctor_'.uniqid(), 'real_name' => '普通医生测试',
        'password' => \Illuminate\Support\Facades\Hash::make('password'), 'status' => 1,
    ]);
    DB::table('user_clinics')->insert([
        'clinic_id' => $clinicId, 'user_id' => $doctor->id, 'role_id' => $roleId,
        'is_primary' => 1, 'status' => 1, 'created_at' => now(), 'updated_at' => now(),
    ]);

    Sanctum::actingAs($doctor);
    // 查看医生列表允许普通岗位访问；修改排班必须拥有管理员权限。
    $this->withHeaders(['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $clinicId])
        ->postJson('/api/employee-schedules/weekly', [
            'doctor_id' => $doctor->id,
            'items' => array_map(fn ($weekday) => ['weekday' => $weekday, 'status' => 2], range(1, 7)),
        ])->assertForbidden();
});

test('clinic administrator can save and reload appointment settings', function () {
    $membership = DB::table('user_clinics as membership')
        ->join('roles as role', 'role.id', '=', 'membership.role_id')
        ->join('users as user', 'user.id', '=', 'membership.user_id')
        ->whereIn('role.code', ['ADMIN', 'DOCTOR_ADMIN'])
        ->where('membership.status', 1)->where('user.status', 1)
        ->whereNull('membership.deleted_at')->first(['membership.clinic_id', 'membership.user_id']);
    if (! $membership) {
        $this->markTestSkipped('需要诊所管理员账号');
    }

    Sanctum::actingAs(\App\Models\System\User::findOrFail($membership->user_id));
    $headers = ['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $membership->clinic_id];
    $registration = $this->withHeaders($headers)->getJson('/api/clinic-settings')
        ->assertOk()->json('data.registration');
    $this->withHeaders($headers)->putJson('/api/clinic-settings/registration', array_merge($registration, [
        'booking_mode' => 'interval',
        'booking_interval' => 30,
        'booking_enabled' => true,
        'release_days' => 5,
        'release_time' => '21:00',
        'expiry_minutes' => 20,
        'onsite_checkin' => true,
        'intake_fields' => ['address', 'id_card'],
    ]))->assertOk()->assertJsonPath('data.release_days', 5);
    $this->withHeaders($headers)->getJson('/api/clinic-settings')
        ->assertOk()->assertJsonPath('data.registration.booking_mode', 'interval')
        ->assertJsonPath('data.registration.release_days', 5)
        ->assertJsonPath('data.registration.booking_interval', 30)
        ->assertJsonPath('data.registration.release_time', '21:00')
        ->assertJsonPath('data.registration.expiry_minutes', 20)
        ->assertJsonPath('data.registration.onsite_checkin', true)
        ->assertJsonPath('data.registration.intake_fields', ['name', 'gender', 'age', 'address', 'id_card']);
});

test('clinic administrator schedule changes appear in the weekly grid data', function () {
    $membership = DB::table('user_clinics as membership')
        ->join('roles as role', 'role.id', '=', 'membership.role_id')
        ->join('users as user', 'user.id', '=', 'membership.user_id')
        ->whereIn('role.code', ['ADMIN', 'DOCTOR_ADMIN'])
        ->where('membership.status', 1)->where('user.status', 1)
        ->whereNull('membership.deleted_at')->first(['membership.clinic_id', 'membership.user_id']);
    if (! $membership) {
        $this->markTestSkipped('需要诊所管理员账号');
    }

    Sanctum::actingAs(\App\Models\System\User::findOrFail($membership->user_id));
    $headers = ['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $membership->clinic_id];
    $doctors = $this->withHeaders($headers)->getJson('/api/employee-schedules/doctors')
        ->assertOk()->json('data.list');
    if (! $doctors) {
        $this->markTestSkipped('需要当前诊所医生');
    }

    $date = now()->addDays(3)->toDateString();
    $doctorId = $doctors[0]['id'];
    $this->withHeaders($headers)->postJson('/api/employee-schedules/temporary', [
        'doctor_id' => $doctorId,
        'schedule_date' => $date,
        'am_start' => '09:00', 'am_end' => '12:00',
        'pm_start' => null, 'pm_end' => null,
        'night_start' => null, 'night_end' => null,
        'status' => 1,
    ])->assertOk();
    $this->withHeaders($headers)->getJson('/api/employee-schedules/merged?doctor_id='.$doctorId
        .'&start_date='.$date.'&end_date='.$date)
        ->assertOk()->assertJsonPath('data.list.0.am_start', '09:00:00');
});
