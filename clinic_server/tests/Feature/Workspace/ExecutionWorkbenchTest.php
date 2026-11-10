<?php

use App\Models\Patient\ExecutionOrder;
use App\Models\Patient\ExecutionRecord;
use App\Models\Clinic\ClinicServiceItem;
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
    $services = ClinicServiceItem::where('clinic_id', $clinicId)->standaloneExecutable()->limit(2)->get();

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

test('standalone execution catalog excludes prescription procedures and rejects forged submissions atomically', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $input = executionInput($user->clinic_id);
    $count = ExecutionOrder::count();
    foreach (['静脉输液', '输注治疗', '肌肉注射', '皮试', '一次性注射器', '雾化治疗', '中药代煎'] as $name) {
        $service = ClinicServiceItem::create(['clinic_id' => $user->clinic_id, 'name' => $name, 'type' => '护理费', 'category' => '治疗理疗', 'price' => 12, 'duration_minutes' => 10, 'enabled' => true]);
        $ids = array_column($this->getJson('/api/executions/catalog')->assertOk()->json('data.list'), 'id');
        expect($ids)->not->toContain($service->id);
        $this->postJson('/api/executions', [...$input, 'items' => [$input['items'][0], ['service_item_id' => $service->id, 'total_times' => 1]]])->assertUnprocessable();
        expect(ExecutionOrder::count())->toBe($count);
    }
    $catalog = $this->getJson('/api/executions/catalog')->assertOk()->json('data.list');
    expect(array_column($catalog, 'id'))->toContain($input['items'][0]['service_item_id']);
    expect($catalog[0])->toHaveKeys(['price', 'category', 'enabled']);
});

test('execution course and remarks persist with the catalog price snapshot', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $input = executionInput($user->clinic_id);
    $service = ClinicServiceItem::findOrFail($input['items'][0]['service_item_id']);
    $input['items'] = [['service_item_id' => $service->id, 'total_times' => 6, 'frequency' => '1日2次', 'days' => 3, 'remark' => '测试执行备注', 'price' => 0.01]];
    $order = $this->postJson('/api/executions', $input)->assertCreated()->assertJsonPath('data.items.0.frequency', '1日2次')->assertJsonPath('data.items.0.days', 3)->assertJsonPath('data.items.0.total_times', 6)->assertJsonPath('data.items.0.remark', '测试执行备注')->assertJsonPath('data.items.0.price', $service->price)->json('data');
    $originalPrice = $service->price;
    $service->update(['price' => 999]);
    $this->getJson("/api/executions/{$order['id']}")->assertOk()->assertJsonPath('data.items.0.price', $originalPrice)->assertJsonPath('data.items.0.days', 3);
    foreach ([['frequency' => 'invalid'], ['days' => 0], ['days' => 100]] as $invalid) {
        $this->postJson('/api/executions', [...$input, 'items' => [[...$input['items'][0], ...$invalid]]])->assertUnprocessable();
    }
});
