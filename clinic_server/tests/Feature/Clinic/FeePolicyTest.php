<?php

use App\Models\Clinic\ClinicSetting;
use App\Models\Fee\FeeItem;
use App\Models\Patient\PatientInfo;
use App\Models\Patient\PatientVisitRecord;
use App\Models\Patient\PrescriptionOrder;
use App\Models\Patient\PrescriptionDrugItem;
use App\Models\System\User;
use App\Services\FeePolicyService;
use App\Services\Inventory\PrescriptionInventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

test('completed visits without fees stay selectable but closed bills never return to pending', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    $newPatient = PatientInfo::create(['clinic_id' => $visit->clinic_id, 'name' => '收费列表测试患者', 'gender' => 1, 'age' => 30, 'phone' => '19900000099']);
    $register = \App\Models\Patient\RegisterRecord::create([
        'clinic_id' => $visit->clinic_id, 'patient_id' => $newPatient->id, 'dept_id' => $visit->dept_id,
        'doctor_id' => $user->id, 'type' => '普通', 'fee' => 0, 'register_time' => now(),
        'visit_date' => today(), 'queue_no' => 'T'.uniqid(), 'status' => 3,
    ]);
    $newVisit = $visit->replicate();
    $newVisit->patient_id = $newPatient->id; $newVisit->register_id = $register->id; $newVisit->save();
    $list = $this->withHeaders($headers)->getJson('/api/fees/patient-list?tab=pending')->assertOk()->json('data.list');
    expect(collect($list)->pluck('patient_id'))->toContain($newPatient->id);
    $fee = billingFee($newVisit, 10);
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', [
        'patient_id' => $newPatient->id, 'fee_item_ids' => [$fee->id], 'action' => 'close',
    ])->assertOk();
    $list = $this->withHeaders($headers)->getJson('/api/fees/patient-list?tab=pending')->assertOk()->json('data.list');
    expect(collect($list)->pluck('patient_id'))->not->toContain($newPatient->id);
    $history = $this->withHeaders($headers)->getJson('/api/fees/patient-list?tab=history')->assertOk()->json('data.list');
    expect(collect($history)->pluck('patient_id'))->toContain($newPatient->id);
});

test('workbench holds resumes and charges selected bills with exact totals', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    $fee = billingFee($visit, 6.86);
    $other = billingFee($visit, 20);
    $data = ['patient_id' => $patient->id, 'fee_item_ids' => [$fee->id], 'action' => 'hold'];
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', $data)->assertOk();
    expect($fee->fresh()->is_held)->toBeTrue()->and($other->fresh()->is_held)->toBeFalse();
    $list = $this->withHeaders($headers)->getJson('/api/fees/patient-list?tab=held')->assertOk()->json('data.list');
    expect(collect($list)->pluck('patient_id'))->toContain($patient->id);
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', array_merge($data, ['action' => 'resume']))->assertOk();
    expect($fee->fresh()->is_held)->toBeFalse();
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', $data)->assertOk();
    $this->withHeaders($headers)->postJson('/api/settlements/charge', [
        'patient_id' => $patient->id, 'fee_item_ids' => [$fee->id], 'actual_amount' => 6.86,
        'payments' => [['method' => '现金', 'amount' => 6.86]],
    ])->assertOk()->assertJsonPath('data.settlement.actual_pay', '6.86');
    expect($fee->fresh()->status)->toBe(2)->and($fee->fresh()->is_held)->toBeFalse()->and($other->fresh()->status)->toBe(1);
});

test('workbench actions are atomic and enforce patient clinic and paid state boundaries', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    $fee = billingFee($visit, 10);
    $paid = billingFee($visit, 8); $paid->update(['status' => 2]);
    $data = ['patient_id' => $patient->id, 'fee_item_ids' => [$fee->id, $paid->id], 'action' => 'close'];
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', $data)->assertUnprocessable();
    expect($fee->fresh()->status)->toBe(1);
    $foreignClinic = \App\Models\Clinic\ClinicInfo::withoutGlobalScopes()->firstOrFail()->replicate();
    $foreignClinic->name = '收费边界测试诊所';
    $foreignClinic->clinic_code = 'TEST-'.uniqid();
    $foreignClinic->save();
    $foreign = $fee->replicate();
    $foreign->clinic_id = $foreignClinic->id;
    $foreign->saveQuietly();
    expect(DB::table('fee_items')->where('id', $foreign->id)->value('clinic_id'))->toBe($foreignClinic->id);
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', array_merge($data, ['fee_item_ids' => [$foreign->id]]))->assertUnprocessable();
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', array_merge($data, ['fee_item_ids' => [$fee->id], 'patient_id' => $patient->id + 999999]))->assertUnprocessable();
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', array_merge($data, ['fee_item_ids' => [$fee->id, $fee->id]]))->assertUnprocessable();
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', array_merge($data, ['fee_item_ids' => [$fee->id], 'action' => 'arrears']))->assertUnprocessable();
    expect($fee->fresh()->status)->toBe(1);
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', array_merge($data, ['fee_item_ids' => [$fee->id]]))->assertOk();
    expect($fee->fresh()->status)->toBe(5);
});

test('manual closure protects dispensed prescriptions and releases reserved stock', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    $rx = billingPrescription($visit, $user);
    $fee = billingFee($visit, 12, '药品费');
    $rx->update(['inventory_status' => 'dispensed']);
    $data = ['patient_id' => $patient->id, 'fee_item_ids' => [$fee->id], 'action' => 'close'];
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', $data)->assertUnprocessable();
    expect($fee->fresh()->status)->toBe(1);
    $rx->update(['inventory_status' => 'none']);
    app(PrescriptionInventoryService::class)->reserve($rx, $user, 'workbench-test:'.$rx->id);
    $this->withHeaders($headers)->putJson('/api/fees/workbench-action', $data)->assertOk();
    expect($rx->fresh()->inventory_status)->toBe('released')->and($rx->fresh()->status)->toBe(4)->and($fee->fresh()->status)->toBe(5);
});

test('catalogue fee creation requires a visit belonging to the selected patient', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    $different = PatientInfo::where('clinic_id', $visit->clinic_id)->where('id', '!=', $patient->id)->firstOrFail();
    $data = ['patient_id' => $different->id, 'visit_id' => $visit->id, 'type' => '诊疗费', 'amount' => 10];
    $this->withHeaders($headers)->postJson('/api/fees', $data)->assertUnprocessable();
    $this->withHeaders($headers)->postJson('/api/fees', array_merge($data, ['patient_id' => $patient->id]))->assertCreated();
    $this->withHeaders($headers)->getJson('/api/fees/patient/'.$patient->id)->assertOk()
        ->assertJsonPath('data.current_visit.id', $visit->id)->assertJsonPath('data.patient.age', $patient->real_time_age);
});

function billingFixture($test): array
{
    $member = DB::table('user_clinics as uc')->join('roles as r', 'r.id', '=', 'uc.role_id')
        ->whereIn('r.code', ['ADMIN', 'DOCTOR_ADMIN'])->where('uc.status', 1)->whereNull('uc.deleted_at')->first(['uc.user_id', 'uc.clinic_id']);
    $user = User::findOrFail($member->user_id);
    Sanctum::actingAs($user);
    $headers = ['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $member->clinic_id];
    $test->withHeaders($headers)->getJson('/api/clinic-settings')->assertOk();
    ClinicSetting::query()->updateOrCreate(['clinic_id' => $member->clinic_id], array_merge(
        array_intersect_key(ClinicSetting::defaults(), array_flip(FeePolicyService::FIELDS)),
        ['unpaid_auto_close' => false, 'fee_rounding' => 'none']
    ));
    $patient = PatientInfo::where('clinic_id', $member->clinic_id)->firstOrFail();
    $visit = PatientVisitRecord::create(['clinic_id' => $member->clinic_id, 'patient_id' => $patient->id,
        'dept_id' => DB::table('clinic_departments')->where('clinic_id', $member->clinic_id)->value('id'),
        'doctor_id' => $user->id, 'visit_time' => now(), 'complaint' => '收费规则验证']);
    return [$headers, $user, $patient, $visit];
}

function billingFee($visit, float $amount, string $type = '诊疗费'): FeeItem
{
    return FeeItem::create(['clinic_id' => $visit->clinic_id, 'patient_id' => $visit->patient_id,
        'visit_id' => $visit->id, 'type' => $type, 'amount' => $amount, 'actual_amount' => $amount, 'discount' => 0, 'status' => 1]);
}

function billingPrescription($visit, $user): PrescriptionOrder
{
    $item = DB::table('inventory_items')->where('clinic_id', $visit->clinic_id)->where('enabled', true)->whereNotNull('drug_id')
        ->whereNull('deleted_at')->whereExists(fn ($q) => $q->selectRaw('1')->from('inventory_balances')
            ->whereColumn('inventory_balances.inventory_item_id', 'inventory_items.id')->where('available_qty', '>', 2))->first();
    $rx = PrescriptionOrder::create(['clinic_id' => $visit->clinic_id, 'patient_id' => $visit->patient_id, 'visit_id' => $visit->id,
        'doctor_id' => $user->id, 'no' => 'TEST-'.uniqid(), 'status' => 2, 'amount' => 12]);
    PrescriptionDrugItem::create(['clinic_id' => $visit->clinic_id, 'prescription_id' => $rx->id, 'drug_id' => $item->drug_id,
        'spec' => '测试', 'dosage' => 1, 'unit' => '盒', 'frequency' => '每日一次', 'course' => 1,
        'quantity' => 1, 'unit_price' => 12, 'amount' => 12, 'is_split_sale' => false]);
    return $rx;
}

test('fee rules save and reload without changing registration quotas', function () {
    [$headers, $user] = billingFixture($this);
    $old = ClinicSetting::valuesForClinic($user->clinic_id);
    $policy = app(FeePolicyService::class)->settings($user->clinic_id);
    $policy['arrears_enabled'] = true; $policy['fee_rounding'] = 'floor_tenth'; $policy['doctor_price_edit'] = false;
    $this->withHeaders($headers)->putJson('/api/clinic-settings/fee', $policy)->assertOk()->assertJsonPath('data.arrears_enabled', true);
    $this->withHeaders($headers)->getJson('/api/clinic-settings')->assertOk()
        ->assertJsonPath('data.fee.doctor_price_edit', false)->assertJsonPath('data.fee.fee_rounding', 'floor_tenth')
        ->assertJsonPath('data.registration.morning_slots', $old['morning_slots']);
});

test('rounding uses integer cents for every configured mode', function () {
    $service = app(FeePolicyService::class);
    foreach (['none'=>1234, 'ceil_tenth'=>1240, 'ceil_yuan'=>1300, 'floor_tenth'=>1230, 'floor_yuan'=>1200, 'round_tenth'=>1230, 'round_yuan'=>1200] as $mode => $expected) {
        expect($service->roundCents(1234, $mode))->toBe($expected);
    }
    expect($service->roundCents(1250, 'round_yuan'))->toBe(1300);
});

test('whole order settlement records discounts rounding cash change and exact refundable shares', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    ClinicSetting::where('clinic_id', $user->clinic_id)->update(['fee_rounding' => 'ceil_yuan']);
    $a = billingFee($visit, 12.34); $b = billingFee($visit, 7.89);
    $payload = ['patient_id' => $patient->id, 'fee_item_ids' => [$a->id,$b->id], 'actual_amount' => 18.23,
        'payments' => [['method'=>'现金','amount'=>10], ['method'=>'微信','amount'=>10]]];
    $result = $this->withHeaders($headers)->postJson('/api/settlements/charge', $payload)->assertOk()
        ->assertJsonPath('data.settlement.actual_pay', '19.00')->assertJsonPath('data.settlement.rounding_adjustment', '0.77')
        ->assertJsonPath('data.change_amount', 1)->assertJsonPath('data.settlement.payment_breakdown.0.amount', 9)->assertJsonPath('data.settlement.payment_breakdown.1.amount', 10)->assertJsonPath('data.settlement.pay_type', '组合支付');
    expect((float) $a->fresh()->settled_amount + (float) $b->fresh()->settled_amount)->toBe(19.0);
    $this->withHeaders($headers)->postJson('/api/settlements/charge', $payload)->assertUnprocessable();
    $this->withHeaders($headers)->putJson('/api/fees/'.$a->id.'/refund', [])->assertOk();
    $this->withHeaders($headers)->putJson('/api/fees/'.$a->id.'/refund', [])->assertUnprocessable();
    $this->withHeaders($headers)->putJson('/api/fees/'.$b->id.'/refund', [])->assertOk();
    $refund = DB::table('settlement_records')->where('patient_id', $patient->id)->where('pay_type', '退费')->where('created_at', '>=', now()->startOfMinute())->sum('actual_pay');
    expect((float) $refund)->toBe(-19.0);
});

test('closed bills cannot be paid while enabled arrears can be repaid', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    ClinicSetting::where('clinic_id', $user->clinic_id)->update(['unpaid_auto_close' => true, 'unpaid_close_hours'=>24]);
    $old = billingFee($visit, 10); $old->forceFill(['created_at'=>now()->subHours(25)])->save();
    $this->withHeaders($headers)->getJson('/api/fees/patient/'.$patient->id)->assertOk();
    expect($old->fresh()->status)->toBe(5);
    $this->withHeaders($headers)->putJson('/api/fees/'.$old->id.'/mark-paid')->assertUnprocessable();
    $fee = billingFee($visit, 10);
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id.'/mark-arrears')->assertUnprocessable();
    ClinicSetting::where('clinic_id', $user->clinic_id)->update(['arrears_enabled'=>true]);
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id.'/mark-arrears')->assertOk();
    $fee->forceFill(['created_at'=>now()->subHours(48)])->save();
    app(FeePolicyService::class)->closeExpired($user->clinic_id);
    expect($fee->fresh()->status)->toBe(3);
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id.'/mark-paid')->assertOk();
    expect($fee->fresh()->status)->toBe(2);
});

test('price permissions and patient ownership are enforced before any settlement', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    ClinicSetting::where('clinic_id', $user->clinic_id)->update(['cashier_total_edit'=>false, 'cashier_item_price_edit'=>false]);
    $fee = billingFee($visit, 10);
    $this->withHeaders($headers)->postJson('/api/settlements/charge', ['patient_id'=>$patient->id, 'fee_item_ids'=>[$fee->id], 'actual_amount'=>8, 'payments'=>[['method'=>'现金','amount'=>8]]])->assertUnprocessable();
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id, ['amount'=>8, 'modify_reason'=>'验证禁止议价'])->assertForbidden();
    $other = PatientInfo::where('clinic_id', $user->clinic_id)->where('id','!=',$patient->id)->firstOrFail();
    $this->withHeaders($headers)->postJson('/api/settlements/charge', ['patient_id'=>$other->id, 'fee_item_ids'=>[$fee->id], 'payments'=>[['method'=>'现金','amount'=>10]]])->assertUnprocessable();
    expect($fee->fresh()->status)->toBe(1);
});

test('cashier line editing updates prescription and fee totals', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    $rx = billingPrescription($visit, $user); $fee = billingFee($visit, 12, '药品费');
    $line = $rx->drugItems()->first();
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id.'/line-price', ['kind'=>'drug_item','line_id'=>$line->id,'unit_price'=>9])->assertOk();
    expect($rx->fresh()->amount)->toBe('9.00'); expect($fee->fresh()->actual_amount)->toBe('9.00');
    ClinicSetting::where('clinic_id', $user->clinic_id)->update(['cashier_item_price_edit'=>false]);
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id.'/line-price', ['kind'=>'drug_item','line_id'=>$line->id,'unit_price'=>8])->assertUnprocessable();
});

test('arrears dispense and refund return inventory exactly once to the original frozen batch', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    $rx = billingPrescription($visit, $user); $fee = billingFee($visit, 12, '药品费');
    $inventory = app(PrescriptionInventoryService::class);
    $inventory->reserve($rx, $user, 'fee-test:'.$rx->id);
    expect(fn () => $inventory->dispense($rx, $user, 'fee-dispense:'.$rx->id))->toThrow(\App\Exceptions\InventoryException::class);
    ClinicSetting::where('clinic_id', $user->clinic_id)->update(['arrears_enabled'=>true]);
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id.'/mark-arrears')->assertOk();
    $inventory->dispense($rx, $user, 'fee-dispense:'.$rx->id);
    $batchId = DB::table('inventory_reservations')->where('prescription_id',$rx->id)->value('batch_id');
    $before = DB::table('inventory_balances')->where('batch_id',$batchId)->first();
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id.'/mark-paid')->assertOk();
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id.'/refund')->assertOk();
    expect($rx->fresh()->inventory_status)->toBe('returned');
    $after = DB::table('inventory_balances')->where('batch_id',$batchId)->first();
    expect((float)$after->frozen_qty)->toBe((float)$before->frozen_qty + 1);
    expect((float)$after->available_qty)->toBe((float)$before->available_qty);
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id.'/refund')->assertUnprocessable();
    expect((float)DB::table('inventory_balances')->where('batch_id',$batchId)->value('frozen_qty'))->toBe((float)$after->frozen_qty);
});


test('doctor negotiated prescription amount follows clinic policy', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    $rx = billingPrescription($visit, $user);
    $line = $rx->drugItems()->first();
    $payload = ['visit_id'=>$visit->id, 'amount'=>12345.67, 'drug_items'=>[[
        'drug_id'=>$line->drug_id, 'spec'=>'测试', 'dosage'=>1, 'unit'=>'盒', 'frequency'=>'每日一次', 'course'=>1, 'quantity'=>1,
    ]]];
    ClinicSetting::where('clinic_id',$user->clinic_id)->update(['doctor_price_edit'=>false]);
    $this->withHeaders($headers)->postJson('/api/prescriptions', $payload)->assertForbidden();
    ClinicSetting::where('clinic_id',$user->clinic_id)->update(['doctor_price_edit'=>true]);
    $this->withHeaders($headers)->postJson('/api/prescriptions', $payload)->assertCreated()->assertJsonPath('data.amount','12345.67');
});

test('refund only keeps dispensed prescription inventory unchanged', function () {
    [$headers, $user, $patient, $visit] = billingFixture($this);
    ClinicSetting::where('clinic_id',$user->clinic_id)->update(['refund_return_drugs'=>false]);
    $rx = billingPrescription($visit,$user); $fee = billingFee($visit,12,'药品费');
    $inventory = app(PrescriptionInventoryService::class);
    $inventory->reserve($rx,$user,'only-refund:'.$rx->id);
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id.'/mark-paid')->assertOk();
    $inventory->dispense($rx,$user,'only-refund-dispense:'.$rx->id);
    $batchId = DB::table('inventory_reservations')->where('prescription_id',$rx->id)->value('batch_id');
    $before = DB::table('inventory_balances')->where('batch_id',$batchId)->first();
    $this->withHeaders($headers)->putJson('/api/fees/'.$fee->id.'/refund')->assertOk();
    $after = DB::table('inventory_balances')->where('batch_id',$batchId)->first();
    expect($rx->fresh()->inventory_status)->toBe('dispensed');
    expect($after->available_qty)->toBe($before->available_qty);
    expect($after->frozen_qty)->toBe($before->frozen_qty);
});
