<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

test('the owner has all store administrator menu and button permissions', function () {
    Sanctum::actingAs(User::where('username', 'admin')->firstOrFail());
    $admin = $this->getJson('/api/auth/workspaces')->assertOk()->json('data');
    Sanctum::actingAs(User::where('username', 'doctor')->firstOrFail());
    $owner = $this->getJson('/api/auth/workspaces')->assertOk()
        ->assertJsonPath('data.workspace_role.code', 'DOCTOR_ADMIN')->json('data');

    expect(array_diff($admin['permissions'], $owner['permissions']))->toBeEmpty()
        ->and(array_diff($admin['buttons'], $owner['buttons']))->toBeEmpty()
        ->and($owner['permissions'])->toContain('DEPARTMENT_MANAGE', 'DEPARTMENT_LIST')
        ->and($owner['buttons'])->toContain('DEPARTMENT_CREATE', 'DEPARTMENT_EDIT', 'DEPARTMENT_DELETE');
});

test('clinic managers can create edit search and remove their own department', function (string $name) {
    $user = User::where('username', $name)->firstOrFail();
    Sanctum::actingAs($user);
    $id = $this->postJson('/api/departments', ['name' => '科室测试', 'clinic_id' => $user->clinic_id])
        ->assertCreated()->json('data.department.id');
    $this->putJson('/api/departments/'.$id, ['name' => '修改后的科室', 'sort' => 6])->assertOk();
    $this->getJson('/api/departments?name='.urlencode('修改后的科室'))->assertOk()
        ->assertJsonPath('data.list.0.id', $id)->assertJsonPath('data.list.0.sort', 6);
    $this->deleteJson('/api/departments/'.$id)->assertOk();
    $this->assertSoftDeleted('clinic_departments', ['id' => $id]);
})->with(['doctor', 'admin']);

test('clinic operation history excludes other workspaces, read requests and other dates', function (string $username) {
    $user = User::where('username', $username)->firstOrFail();
    Sanctum::actingAs($user);
    $clinic = $user->clinic_id;
    $date = today()->subYears(5);
    foreach (['local', 'foreign', 'organization', 'read', 'otherDate'] as $kind) {
        DB::table('operation_logs')->insert([
            'user_id' => $user->id, 'type' => $kind === 'read' ? 'get' : 'put',
            'clinic_id' => $kind === 'foreign' ? $clinic + 1 : $clinic,
            'workspace_id' => $kind === 'foreign' ? $clinic + 1 : $clinic,
            'workspace_type' => $kind === 'organization' ? 'organization' : 'clinic',
            'description' => $kind, 'ip' => '127.0.0.1', 'perm_code' => 'TEST',
            'operation_time' => $kind === 'otherDate' ? now() : $date,
        ]);
    }
    $this->getJson('/api/clinic-operations?date='.$date->toDateString())->assertOk()
        ->assertJsonPath('data.total', 1)->assertJsonPath('data.list.0.description', 'local')
        ->assertJsonMissingPath('data.list.0.ip');
    $this->getJson('/api/clinic-operations?type=delete&date='.$date->toDateString())
        ->assertOk()->assertJsonPath('data.total', 0);
})->with(['doctor', 'admin']);

test('clinic history is restricted to clinic managers', function (string $username) {
    Sanctum::actingAs(User::where('username', $username)->firstOrFail());
    $this->getJson('/api/clinic-operations')->assertForbidden();
})->with(['nurse', 'pharmacist', 'reception', 'super']);
