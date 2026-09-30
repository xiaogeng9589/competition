<?php

use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationMember;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function workspaceTestMembership(): OrganizationMember
{
    return OrganizationMember::query()
        ->with(['user', 'organization.clinics'])
        ->where('status', 1)
        ->whereIn('role_code', ['ORG_OWNER', 'ORG_ADMIN'])
        ->whereHas('user', fn ($query) => $query->where('status', 1))
        ->whereHas('organization.clinics', fn ($query) => $query->whereHas('users'))
        ->firstOrFail();
}

function workspaceHeaders(string $type, int $id): array
{
    return [
        'X-Workspace-Type' => $type,
        'X-Workspace-Id' => (string) $id,
    ];
}

test('an authenticated account has exactly one clinic workspace', function () {
    $membership = workspaceTestMembership();
    $user = $membership->user;
    Sanctum::actingAs($user);

    $response = $this->getJson('/api/auth/workspaces');

    $response->assertOk()
        ->assertJsonPath('code', 200)
        ->assertJsonPath('data.current_workspace.type', 'clinic')
        ->assertJsonStructure([
            'code', 'msg',
            'data' => [
                'current_workspace', 'workspaces', 'workspace_role',
                'permissions', 'buttons', 'home_path',
            ],
        ]);

    $response->assertJsonCount(1, 'data.workspaces')
        ->assertJsonPath('data.workspaces.0.type', 'clinic');
});

test('user info uses the effective workspace permissions after login', function () {
    $membership = workspaceTestMembership();
    Sanctum::actingAs($membership->user);

    $response = $this->getJson('/api/user/info');

    $response->assertOk()
        ->assertJsonPath('code', 200)
        ->assertJsonPath('data.current_workspace.type', 'clinic')
        ->assertJsonStructure([
            'code', 'msg',
            'data' => [
                'id', 'username', 'current_workspace', 'workspace_role',
                'workspaces', 'permissions', 'buttons', 'enabled_features',
            ],
        ]);

    expect($response->json('data.permissions'))->toBeArray()
        ->and($response->json('data.buttons'))->toBeArray();
});

test('an account cannot select its headquarters membership as another workspace', function () {
    $membership = workspaceTestMembership();
    Sanctum::actingAs($membership->user);

    $this->withHeaders(workspaceHeaders('organization', $membership->organization_id))
        ->getJson('/api/user/info')
        ->assertForbidden()
        ->assertJsonPath('code', 40310);
});

test('workspace switch endpoint is removed', function () {
    $membership = workspaceTestMembership();
    $user = $membership->user;
    Sanctum::actingAs($user);

    $this->postJson('/api/auth/workspaces/switch', [
            'type' => 'organization',
            'id' => $membership->organization_id,
        ])->assertNotFound();
});

test('headquarters workspace cannot access patient detail APIs', function () {
    $membership = workspaceTestMembership();
    \Illuminate\Support\Facades\DB::table('user_clinics')
        ->where('user_id', $membership->user_id)->update(['status' => 0]);
    Sanctum::actingAs($membership->user);

    $this->withHeaders(workspaceHeaders('organization', $membership->organization_id))
        ->getJson('/api/patients')
        ->assertForbidden()
        ->assertJsonPath('code', 40311);
});

test('forged organization and clinic workspace headers are rejected', function () {
    $membership = workspaceTestMembership();
    $user = $membership->user;
    Sanctum::actingAs($user);

    $otherOrganization = Organization::query()
        ->whereKeyNot($membership->organization_id)
        ->whereDoesntHave('members', fn ($query) => $query->where('user_id', $user->id)->where('status', 1))
        ->first();

    if ($otherOrganization) {
        $this->withHeaders(workspaceHeaders('organization', $otherOrganization->id))
            ->getJson('/api/auth/workspaces')
            ->assertForbidden()
            ->assertJsonPath('code', 40310);
    }

    $otherClinic = \App\Models\Clinic\ClinicInfo::query()
        ->where('organization_id', '!=', $membership->organization_id)
        ->first();

    if ($otherClinic) {
        $this->withHeaders(workspaceHeaders('clinic', $otherClinic->id))
            ->getJson('/api/auth/workspaces')
            ->assertForbidden()
            ->assertJsonPath('code', 40310);
    }
});

test('the last active headquarters manager cannot be disabled', function () {
    $membership = workspaceTestMembership();
    $organizationId = $membership->organization_id;
    \Illuminate\Support\Facades\DB::table('user_clinics')
        ->where('user_id', $membership->user_id)->update(['status' => 0]);

    OrganizationMember::query()
        ->where('organization_id', $organizationId)
        ->whereKeyNot($membership->id)
        ->whereIn('role_code', ['ORG_OWNER', 'ORG_ADMIN'])
        ->update(['status' => 0]);

    Sanctum::actingAs($membership->user);

    $this->withHeaders(workspaceHeaders('organization', $organizationId))
        ->putJson("/api/organization/members/{$membership->id}/status", ['status' => 0])
        ->assertConflict()
        ->assertJsonPath('code', 40910);
});
