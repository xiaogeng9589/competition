<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function inventoryPolicyHeaders(): array
{
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);

    return ['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $user->clinic_id];
}

test('inventory policy round trips and preserves options on legacy day-only saves', function () {
    $headers = inventoryPolicyHeaders();
    $this->withHeaders($headers)->putJson('/api/clinic-settings/inventory', [
        'expiry_warning_days' => 180, 'stock_warning_enabled' => false,
        'expiry_warning_enabled' => false, 'split_sale_enabled' => false,
        'thresholds' => ['western' => 3, 'herbal' => 220, 'granule' => 100, 'product' => 5, 'consumable' => 5],
    ])->assertOk()->assertJsonPath('data.thresholds.herbal', 220)->assertJsonPath('data.split_sale_enabled', false);
    $this->withHeaders($headers)->getJson('/api/clinic-settings')->assertOk()
        ->assertJsonPath('data.inventory.stock_warning_enabled', false)->assertJsonPath('data.inventory.expiry_warning_days', 180);
    $this->withHeaders($headers)->putJson('/api/clinic-settings/inventory', ['expiry_warning_days' => 45])->assertOk()
        ->assertJsonPath('data.stock_warning_enabled', false)->assertJsonPath('data.thresholds.herbal', 220);
    $this->withHeaders($headers)->getJson('/api/inventory/alerts')->assertOk()->assertJsonPath('data.total', 0);
    $this->withHeaders($headers)->getJson('/api/inventory/dashboard')->assertOk()
        ->assertJsonPath('data.metrics.low_stock_count', 0)->assertJsonPath('data.metrics.expiry_alert_count', 0);
    $this->withHeaders($headers)->getJson('/api/inventory/stocks?warning=low_stock')->assertOk()->assertJsonPath('data.total', 0);
    $this->withHeaders($headers)->putJson('/api/clinic-settings/inventory', ['expiry_warning_days' => 30, 'thresholds' => ['herbal' => -1]])->assertUnprocessable();
});

test('global category thresholds affect stock filters without overwriting item settings', function () {
    $headers = inventoryPolicyHeaders();
    $user = User::where('username', 'admin')->firstOrFail();
    $drugId = DB::table('drug_infos')->insertGetId(['clinic_id' => $user->clinic_id, 'name' => '预警阈值验证药品', 'spec' => '20片/盒', 'type' => '西药', 'unit' => '盒']);
    $itemId = DB::table('inventory_items')->insertGetId([
        'clinic_id' => $user->clinic_id, 'drug_id' => $drugId, 'item_type' => 'drug',
        'item_code' => uniqid('POLICY-'), 'name' => 'POLICY-THRESHOLD-TEST', 'minimum_unit' => '盒', 'warning_quantity' => 20,
    ]);
    $this->withHeaders($headers)->putJson('/api/clinic-settings/inventory', ['expiry_warning_days' => 30, 'stock_warning_enabled' => true, 'thresholds' => ['western' => 6]])->assertOk();
    $this->withHeaders($headers)->getJson('/api/inventory/stocks?keyword=POLICY-THRESHOLD-TEST&warning=low_stock')->assertOk()
        ->assertJsonPath('data.total', 1)->assertJsonPath('data.list.0.warning_quantity', 6);
    expect((float) DB::table('inventory_items')->where('id', $itemId)->value('warning_quantity'))->toBe(20.0);
    DB::table('inventory_items')->where('id', $itemId)->update(['enabled' => false]);
    $this->withHeaders($headers)->getJson('/api/inventory/stocks?keyword=POLICY-THRESHOLD-TEST&warning=low_stock')->assertOk()->assertJsonPath('data.total', 0);
    $this->withHeaders($headers)->putJson('/api/clinic-settings/inventory', ['expiry_warning_days' => 30, 'stock_warning_include_disabled' => true])->assertOk();
    $this->withHeaders($headers)->getJson('/api/inventory/stocks?keyword=POLICY-THRESHOLD-TEST&warning=low_stock')->assertOk()->assertJsonPath('data.total', 1);
    $this->withHeaders($headers)->putJson('/api/clinic-settings/inventory', ['expiry_warning_days' => 30, 'stock_warning_mode' => 'turnover'])->assertOk();
    $this->withHeaders($headers)->getJson('/api/inventory/stocks?keyword=POLICY-THRESHOLD-TEST&warning=low_stock')->assertOk()->assertJsonPath('data.total', 0);
    $this->withHeaders($headers)->getJson('/api/inventory/dashboard')->assertOk();
});

test('whole package policy disables prescription split choices without changing drug archives', function () {
    $headers = inventoryPolicyHeaders();
    $user = User::where('username', 'admin')->firstOrFail();
    $drugId = DB::table('drug_infos')->insertGetId([
        'clinic_id' => $user->clinic_id, 'name' => 'POLICY-SPLIT-TEST', 'spec' => '10片/盒',
        'type' => '西药', 'unit' => '盒', 'status' => 1, 'allow_split_sale' => 1, 'split_price' => 1,
    ]);
    $this->withHeaders($headers)->putJson('/api/clinic-settings/inventory', ['expiry_warning_days' => 30, 'split_sale_enabled' => false])->assertOk();
    $this->withHeaders($headers)->getJson('/api/drugs?keyword=POLICY-SPLIT-TEST&prescription_kind=western')->assertOk()
        ->assertJsonPath('data.list.0.allow_split_sale', 0);
    expect((int) DB::table('drug_infos')->where('id', $drugId)->value('allow_split_sale'))->toBe(1);
    $visitId = DB::table('patient_visit_records')->where('clinic_id', $user->clinic_id)->whereNull('deleted_at')->value('id');
    $before = DB::table('prescription_orders')->count();
    $this->withHeaders($headers)->postJson('/api/prescriptions', [
        'visit_id' => $visitId,
        'drug_items' => [['drug_id' => $drugId, 'spec' => '10片/盒', 'dosage' => 1, 'unit' => '片', 'frequency' => '演示', 'course' => 1, 'quantity' => 1, 'is_split_sale' => true]],
    ])->assertUnprocessable();
    expect(DB::table('prescription_orders')->count())->toBe($before);
});
