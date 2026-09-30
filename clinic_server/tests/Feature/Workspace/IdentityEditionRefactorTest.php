<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function createIdentityEditionFixture(): array
{
    $now = now();
    $superRoleId = DB::table('roles')->insertGetId([
        'name' => '超级管理员', 'code' => 'SUPER', 'scope_type' => 'platform',
        'organization_id' => null, 'clinic_id' => null, 'is_system' => 1,
        'is_assignable' => 0, 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
    ]);
    $platformFeatureId = DB::table('clinic_features')->where('code', 'PLATFORM')->value('id');
    foreach ([
        ['平台诊所管理', 'PLATFORM_ORGANIZATIONS', 1],
        ['维护诊所版本', 'PLATFORM_SUBSCRIPTION_EDIT', 2],
        ['审核诊所申请', 'PLATFORM_APPLICATION_REVIEW', 2],
    ] as [$name, $code, $type]) {
        DB::table('permissions')->updateOrInsert(['code' => $code], [
            'name' => $name, 'code' => $code, 'parent_id' => 0, 'type' => $type,
            'workspace_type' => 'platform', 'feature_id' => $platformFeatureId,
            'is_system' => 1, 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    $doctorRoleId = DB::table('roles')->insertGetId([
        'name' => '医生', 'code' => 'DOCTOR', 'scope_type' => 'clinic',
        'organization_id' => null, 'clinic_id' => null, 'is_system' => 1,
        'is_assignable' => 1, 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
    ]);
    $superId = DB::table('users')->insertGetId([
        'role_id' => $superRoleId, 'username' => 'edition_super', 'real_name' => '平台管理员',
        'password' => Hash::make('password'), 'phone' => '13900000001', 'status' => 1,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $ownerId = DB::table('users')->insertGetId([
        'role_id' => null, 'username' => 'clinic_owner', 'real_name' => '诊所负责人',
        'password' => Hash::make('password'), 'phone' => '13900000002', 'status' => 1,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $organizationId = DB::table('organizations')->insertGetId([
        'name' => '测试诊所组织', 'owner_user_id' => $ownerId, 'max_clinics' => 2,
        'status' => 1, 'created_at' => $now, 'updated_at' => $now,
    ]);
    $ownerRoleId = DB::table('roles')->insertGetId([
        'name' => '诊所负责人', 'code' => 'ORG_OWNER', 'scope_type' => 'organization',
        'organization_id' => $organizationId, 'clinic_id' => null, 'is_system' => 1,
        'is_assignable' => 0, 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
    ]);
    DB::table('organization_members')->insert([
        'organization_id' => $organizationId, 'user_id' => $ownerId, 'role_id' => $ownerRoleId,
        'role_code' => 'ORG_OWNER', 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
    ]);
    $primaryClinicId = DB::table('clinic_infos')->insertGetId([
        'organization_id' => $organizationId, 'name' => '主门店', 'address' => '测试地址 1',
        'phone' => '13900000003', 'principal_id' => $ownerId, 'status' => 1,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $secondaryClinicId = DB::table('clinic_infos')->insertGetId([
        'organization_id' => $organizationId, 'name' => '第二门店', 'address' => '测试地址 2',
        'phone' => '13900000004', 'principal_id' => $ownerId, 'status' => 1,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    DB::table('organizations')->where('id', $organizationId)->update(['primary_clinic_id' => $primaryClinicId]);
    foreach ([$primaryClinicId, $secondaryClinicId] as $index => $clinicId) {
        DB::table('user_clinics')->insert([
            'user_id' => $ownerId, 'clinic_id' => $clinicId, 'role_id' => $doctorRoleId,
            'is_primary' => $index === 0, 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    DB::table('organization_subscriptions')->insert([
        'organization_id' => $organizationId,
        'edition_id' => DB::table('clinic_editions')->where('code', 'MULTI_CLINIC')->value('id'),
        'max_clinics' => 2, 'starts_at' => $now->copy()->subMonth(),
        'expires_at' => $now->copy()->subDay(), 'status' => 1, 'granted_by' => $superId,
        'created_at' => $now, 'updated_at' => $now,
    ]);

    return compact('superId', 'ownerId', 'organizationId', 'primaryClinicId', 'secondaryClinicId');
}

test('super administrator defaults to the isolated platform workspace', function () {
    $fixture = createIdentityEditionFixture();
    Sanctum::actingAs(User::query()->findOrFail($fixture['superId']));

    $this->getJson('/api/auth/workspaces')
        ->assertOk()
        ->assertJsonPath('data.current_workspace.type', 'platform')
        ->assertJsonPath('data.home_path', '/platform/dashboard')
        ->assertJsonCount(1, 'data.workspaces');

    $this->withHeaders(['X-Workspace-Type' => 'platform', 'X-Workspace-Id' => '1'])
        ->getJson('/api/platform/organizations')
        ->assertOk();

    $this->postJson('/api/auth/workspaces/switch', [
        'type' => 'organization', 'id' => $fixture['organizationId'],
    ])->assertForbidden();

    $this->withHeaders([
        'X-Workspace-Type' => 'clinic',
        'X-Workspace-Id' => (string) $fixture['primaryClinicId'],
    ])->getJson('/api/patients')
        ->assertForbidden()
        ->assertJsonPath('code', 40310);
});

test('one account stays in its primary clinic while its edition is read only', function () {
    $fixture = createIdentityEditionFixture();
    Sanctum::actingAs(User::query()->findOrFail($fixture['ownerId']));

    $response = $this->getJson('/api/auth/workspaces')->assertOk();
    $response->assertJsonPath('data.current_workspace.type', 'clinic')
        ->assertJsonPath('data.current_workspace.id', $fixture['primaryClinicId']);

    $workspaces = collect($response->json('data.workspaces'));
    expect($workspaces)->toHaveCount(1)
        ->and($workspaces->first()['access_mode'])->toBe('read_only');

    $this->withHeaders([
        'X-Workspace-Type' => 'clinic',
        'X-Workspace-Id' => (string) $fixture['secondaryClinicId'],
    ])->postJson('/api/patients', [])
        ->assertForbidden()
        ->assertJsonPath('code', 40310);

    $this->postJson('/api/auth/workspaces/switch', [
        'type' => 'organization', 'id' => $fixture['organizationId'],
    ])->assertForbidden();
});
