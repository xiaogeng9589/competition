<?php

use App\Models\Patient\ExecutionOrder;
use App\Models\Patient\ExecutionRecord;
use App\Models\Patient\PatientInfo;
use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);
function executionInput(int $clinicId): array
{
    $patient = PatientInfo::where('clinic_id', $clinicId)->firstOrFail();
    $services = DB::table('clinic_service_items')->where('clinic_id', $clinicId)->where('enabled', true)->where('category', '治疗理疗')->limit(2)->get();

    return ['patient_id' => $patient->id, 'diagnosis' => '执行流程测试', 'items' => $services->map(fn ($s) => ['service_item_id' => $s->id, 'total_times' => 2])->all()];
}
test('executions persist counts, actor snapshots and idempotent retries with no excess executions', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $input = executionInput($user->clinic_id);
    $created = $this->postJson('/api/executions', $input)->assertCreated();
    $id = $created->json('data.id');
    $items = array_column($created->json('data.items'), 'id');
    $payload = ['item_ids' => $items, 'request_key' => (string) Str::uuid(), 'operator_id' => 99999];
    $this->postJson("/api/executions/$id/perform", $payload)->assertOk()->assertJsonPath('data.items.0.executed_times', 1)->assertJsonPath('data.records.0.operator_id', $user->id);
    $this->postJson("/api/executions/$id/perform", $payload)->assertOk()->assertJsonCount(1, 'data.records');
    $this->getJson("/api/executions/$id")->assertOk()->assertJsonPath('data.items.1.executed_times', 1)->assertJsonPath('data.records.0.operator_username', $user->username);
    $this->postJson("/api/executions/$id/perform", [...$payload, 'request_key' => (string) Str::uuid()])->assertOk()->assertJsonPath('data.items.0.executed_times', 2);
    expect(ExecutionOrder::findOrFail($id)->completed_at)->not->toBeNull();
    $this->postJson("/api/executions/$id/perform", [...$payload, 'request_key' => (string) Str::uuid()])->assertConflict();
    expect(ExecutionRecord::where('order_id', $id)->count())->toBe(2);
    $this->postJson("/api/executions/$id/perform", $payload)->assertOk()->assertJsonCount(2, 'data.records');
});
test('foreign items fail atomically and another clinic cannot read or execute an order', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $input = executionInput($user->clinic_id);
    $a = $this->postJson('/api/executions', $input)->assertCreated()->json('data');
    $b = $this->postJson('/api/executions', $input)->assertCreated()->json('data');
    $this->postJson("/api/executions/{$a['id']}/perform", ['item_ids' => [$a['items'][0]['id'], $b['items'][0]['id']], 'request_key' => (string) Str::uuid()])->assertUnprocessable();
    expect(ExecutionOrder::find($a['id'])->items->sum('executed_times'))->toBe(0);
    $clinic = (array) DB::table('clinic_infos')->where('id', $user->clinic_id)->first();
    unset($clinic['id']);
    $clinic['clinic_code'] = 'EX-FOREIGN-TEST';
    $other = DB::table('clinic_infos')->insertGetId($clinic);
    ExecutionOrder::whereKey($a['id'])->update(['clinic_id' => $other]);
    $this->getJson("/api/executions/{$a['id']}")->assertNotFound();
    $this->postJson("/api/executions/{$a['id']}/perform", ['item_ids' => [$a['items'][0]['id']], 'request_key' => (string) Str::uuid()])->assertNotFound();
});
test('executing role cannot open orders without create permission', function () {
    $user = User::where('username', 'doctor')->firstOrFail();
    $roleId = DB::table('user_clinics')->where('user_id', $user->id)->where('clinic_id', $user->clinic_id)->value('role_id');
    $perm = DB::table('permissions')->where('code', 'EXECUTION_CREATE')->value('id');
    DB::table('role_permissions')->where('role_id', $roleId)->where('perm_id', $perm)->delete();
    Sanctum::actingAs($user);
    $this->getJson('/api/executions')->assertOk();
    $this->postJson('/api/executions', executionInput($user->clinic_id))->assertForbidden();
});
test('execution demo seeder preserves progress and does not duplicate orders', function () {
    $this->seed(\Database\Seeders\ExecutionDemoSeeder::class);
    $count = ExecutionOrder::count();
    $order = ExecutionOrder::where('no', 'like', 'DEMO-EX-%')->firstOrFail();
    $order->items()->update(['executed_times' => 1]);
    $this->seed(\Database\Seeders\ExecutionDemoSeeder::class);
    expect(ExecutionOrder::count())->toBe($count);
    expect($order->items()->first()->executed_times)->toBe(1);
});
