<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

test('clinic management has access to the operating dashboard', function (string $username) {
    Sanctum::actingAs(User::where('username', $username)->firstOrFail());
    $this->getJson('/api/dashboard/overview')->assertOk()->assertJsonStructure([
        'data' => ['kpis' => ['today_revenue'], 'today_queue', 'revenue_chart'],
    ]);
})->with(['admin', 'doctor']);

test('staff see only authorized badge categories and cannot load management data', function (string $username, array $hidden) {
    Sanctum::actingAs(User::where('username', $username)->firstOrFail());
    $this->getJson('/api/dashboard/overview')->assertForbidden();
    $data = $this->getJson('/api/dashboard/sidebar-badges')->assertOk()->json('data');
    foreach ($hidden as $key) {
        expect($data['counts'][$key])->toBe(0);
    }
    expect($data['total'])->toBe(array_sum($data['counts']) - $data['counts']['register']);
})->with([
    ['nurse', ['finance']],
    ['reception', ['pharmacy', 'execution', 'outpatient']],
    ['pharmacist', ['register', 'outpatient', 'finance', 'execution']],
]);

test('platform administrators cannot fetch clinic dashboard data', function () {
    Sanctum::actingAs(User::where('username', 'super')->firstOrFail());
    $this->getJson('/api/dashboard/overview')->assertForbidden();
    $this->getJson('/api/dashboard/sidebar-badges')->assertForbidden();
});

test('workspace directs each role to its daily work', function (string $username, string $home) {
    Sanctum::actingAs(User::where('username', $username)->firstOrFail());
    $this->getJson('/api/auth/workspaces')->assertOk()->assertJsonPath('data.home_path', $home);
})->with([
    ['admin', '/dashboard/console'],
    ['doctor', '/dashboard/console'],
    ['nurse', '/execution/workbench'],
    ['reception', '/register/list'],
    ['pharmacist', '/pharmacy/workbench'],
    ['super', '/platform/dashboard'],
]);

test('revenue reports require their own permission independent of dashboard access', function (string $username, int $status) {
    Sanctum::actingAs(User::where('username', $username)->firstOrFail());
    $this->getJson('/api/reports/revenue')->assertStatus($status);
})->with([
    ['admin', 200],
    ['doctor', 200],
    ['reception', 200],
    ['nurse', 403],
    ['pharmacist', 403],
]);
