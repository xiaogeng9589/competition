<?php

use App\Exceptions\InventoryException;
use App\Models\Fee\RefundApply;
use App\Models\System\User;
use App\Services\Dashboard\WorkloadQuery;
use App\Services\Inventory\InventoryQueryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

test('dashboard and sidebar share workload counts without loading inventory detail', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $this->withHeaders(['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $user->clinic_id]);

    DB::table('inventory_items')->insert([
        'clinic_id' => $user->clinic_id, 'item_type' => 'consumable',
        'item_code' => uniqid('WORKLOAD-'), 'name' => '工作台预警测试',
        'minimum_unit' => '个', 'warning_quantity' => 10, 'enabled' => true,
    ]);
    $this->putJson('/api/clinic-settings/inventory', [
        'expiry_warning_days' => 30, 'stock_warning_enabled' => true, 'stock_warning_mode' => 'quantity',
    ])->assertOk();
    $metrics = $this->getJson('/api/inventory/dashboard')->assertOk()->json('data.metrics');
    expect($metrics['low_stock_count'])->toBeGreaterThan(0);

    DB::enableQueryLog();
    try {
        $kpis = $this->getJson('/api/dashboard/overview')->assertOk()->json('data.kpis');
        $sidebar = $this->getJson('/api/dashboard/sidebar-badges')->assertOk()->json('data');
        $sql = implode("\n", array_column(DB::getQueryLog(), 'query'));
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    $refunds = RefundApply::where('clinic_id', $user->clinic_id)->where('status', 0)->count();
    $counts = $sidebar['counts'];
    expect($sql)->not->toContain('inventory_documents', 'inventory_movements', 'inventory_value')
        ->and($kpis['low_stock_count'])->toBe($metrics['low_stock_count'])
        ->and($kpis['expiry_alert_count'])->toBe($metrics['expiry_alert_count'])
        ->and($counts['inventory'])->toBe($metrics['low_stock_count'] + $metrics['expiry_alert_count'])
        ->and($counts['pharmacy'])->toBe($kpis['pending_pharmacy_count'])
        ->and($counts['execution'])->toBe($kpis['pending_execution_count'])
        ->and($counts['finance'])->toBe($kpis['unpaid_fee_count'] + $refunds)
        ->and($counts['outpatient'])->toBe($kpis['today_waiting'])
        ->and($sidebar['total'])->toBe(array_sum($counts) - $counts['register']);
});

test('inventory alerts reject a different dashboard clinic', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    expect(fn () => app(InventoryQueryService::class)->alertCounts($user, $user->clinic_id + 1))
        ->toThrow(InventoryException::class, '库存与工作台诊所不一致');
});

test('registration totals distinguish recalled, cancelled, visited and future records', function () {
    $template = DB::table('register_records')->first(['clinic_id', 'patient_id', 'dept_id', 'doctor_id', 'type']);
    $date = today()->addYears(5);
    $workload = app(WorkloadQuery::class);
    $clinicId = (int) $template->clinic_id;
    $day = $date->toDateString();
    $future = $workload->futureWaiting($clinicId, $day);

    foreach ([1, 5, 2, 3, 4, 1, 5, 4] as $index => $status) {
        DB::table('register_records')->insert([
            ...(array) $template,
            'visit_date' => $index < 5 ? $day : $date->copy()->addDay()->toDateString(),
            'queue_no' => 'TEST-'.$index,
            'status' => $status,
        ]);
    }

    expect($workload->registrations($clinicId, $day))->toBe(['total' => 4, 'waiting' => 2, 'visited' => 2])
        ->and($workload->futureWaiting($clinicId, $day))->toBe($future + 2);
});
