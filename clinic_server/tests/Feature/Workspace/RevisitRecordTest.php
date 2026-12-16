<?php

use App\Models\Patient\PatientFollowUp;
use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $doctor = User::where('username', 'doctor')->firstOrFail();
    Sanctum::actingAs($doctor);
    $this->doctor = $doctor;
    $this->payload = [
        'doctor_id' => $doctor->id,
        'dept_id' => DB::table('clinic_departments')->where('clinic_id', $doctor->clinic_id)->value('id'),
        'patient_id' => DB::table('patient_infos')->where('clinic_id', $doctor->clinic_id)->value('id'),
        'complaint' => '复诊流程测试',
    ];
});

test('external revisit may be drafted but completion requires summary and changes', function () {
    $id = $this->postJson('/api/visit-records', [...$this->payload, 'revisit' => ['source' => 'external']])
        ->assertCreated()->json('data.id');
    $this->putJson("/api/visit-records/$id/complete")->assertUnprocessable();
    $context = ['source' => 'external', 'external_summary' => '外院检查后返诊', 'changes' => '本次复查记录'];
    $this->putJson("/api/visit-records/$id", ['revisit' => $context])->assertOk();
    $this->getJson("/api/visit-records/$id")->assertJsonPath('data.revisit.changes', $context['changes']);
    $this->putJson("/api/visit-records/$id/complete")->assertOk()->assertJsonPath('data.status', 2);
});

test('only a completed visit belonging to the same patient can be linked', function () {
    $prior = $this->postJson('/api/visit-records', $this->payload)->assertCreated()->json('data.id');
    $payload = [...$this->payload, 'revisit' => ['source' => 'clinic', 'previous_visit_id' => $prior, 'changes' => '复查']];
    $this->postJson('/api/visit-records', $payload)->assertUnprocessable();
    $this->putJson("/api/visit-records/$prior/complete")->assertOk();
    $other = DB::table('patient_infos')->where('clinic_id', $this->doctor->clinic_id)->where('id', '!=', $payload['patient_id'])->value('id');
    $this->postJson('/api/visit-records', [...$payload, 'patient_id' => $other])->assertUnprocessable();
    $id = $this->postJson('/api/visit-records', $payload)->assertCreated()->json('data.id');
    expect($id)->not->toBe($prior);
    $this->putJson("/api/visit-records/$id/complete")->assertOk()->assertJsonPath('data.revisit.previous_visit_id', $prior);
});

test('only the selected in-person plan completes and only at visit completion', function () {
    Sanctum::actingAs(User::where('clinic_id', $this->doctor->clinic_id)->get()->first(fn ($user) => $user->isClinicAdmin()));
    $plan = ['patient_id' => $this->payload['patient_id'], 'clinic_id' => $this->doctor->clinic_id,
        'title' => '复诊计划测试', 'scheduled_date' => today(), 'method' => '到院', 'content' => '返诊',
        'status' => 'pending', 'created_by' => $this->doctor->id];
    $selected = PatientFollowUp::create($plan);
    $other = PatientFollowUp::create($plan);
    $context = ['source' => 'external', 'external_summary' => '既往外院就诊', 'changes' => '本次复诊', 'plan_id' => $selected->id];
    $id = $this->postJson('/api/visit-records', [...$this->payload, 'revisit' => $context])->assertCreated()->json('data.id');
    expect($selected->fresh()->status)->toBe('pending');
    $this->putJson("/api/visit-records/$id/complete")->assertOk();
    $this->putJson("/api/visit-records/$id/complete")->assertOk();
    expect($selected->fresh()->status)->toBe('completed')->and($other->fresh()->status)->toBe('pending');
});

test('switching a registered draft back to initial visit updates the register and keeps the complaint', function () {
    $register = DB::table('register_records')->where('clinic_id', $this->doctor->clinic_id)
        ->whereNotNull('patient_id')->first();
    $payload = [...$this->payload, 'register_id' => $register->id, 'patient_id' => $register->patient_id,
        'revisit' => ['source' => 'external', 'external_summary' => '上次就诊摘要', 'changes' => '本次病情变化']];
    $id = $this->postJson('/api/visit-records', $payload)->assertCreated()->json('data.id');
    expect(DB::table('register_records')->where('id', $register->id)->value('visit_kind'))->toBe('复诊');
    $this->putJson("/api/visit-records/$id", ['revisit' => null])->assertOk()->assertJsonPath('data.revisit', null);
    expect(DB::table('register_records')->where('id', $register->id)->value('visit_kind'))->toBe('初诊');
    $this->getJson("/api/visit-records/$id")->assertOk()->assertJsonPath('data.complaint', $payload['complaint']);
});
