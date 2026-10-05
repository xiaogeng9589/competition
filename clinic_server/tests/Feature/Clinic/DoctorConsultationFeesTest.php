<?php

use App\Models\Clinic\ClinicSetting;
use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function consultationManager(): array
{
    $membership = DB::table('user_clinics as uc')->join('roles as r', 'r.id', '=', 'uc.role_id')
        ->join('users as u', 'u.id', '=', 'uc.user_id')->whereIn('r.code', ['ADMIN', 'DOCTOR_ADMIN'])
        ->where('uc.status', 1)->where('u.status', 1)->whereNull('uc.deleted_at')->whereNull('u.deleted_at')
        ->select('uc.user_id', 'uc.clinic_id')->first();
    expect($membership)->not->toBeNull();
    Sanctum::actingAs(User::findOrFail($membership->user_id));
    return ['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $membership->clinic_id];
}

test('doctor consultation fees inherit defaults and persist explicit prices including zero', function () {
    $headers = consultationManager();
    $registrationFee = ClinicSetting::valuesForClinic((int) $headers['X-Workspace-Id'])['registration_fee'];
    $endpoint = '/api/clinic-settings/consultation/doctors';
    $doctor = $this->withHeaders($headers)->getJson($endpoint)->assertOk()->json('data.list.0');
    expect($doctor)->not->toBeNull();
    $url = $endpoint.'/'.$doctor['id'];
    $this->putJson($url, ['price' => null, 'cost' => 0, 'insurance_code' => null])->assertOk();
    $this->putJson('/api/clinic-settings/consultation', ['consultation_fee' => 25.50])->assertOk();
    $this->getJson($endpoint)->assertOk()->assertJsonFragment(['id' => $doctor['id'], 'price' => '25.50', 'use_default' => true]);
    $this->putJson($url, ['price' => 0, 'cost' => 3.25, 'insurance_code' => 'TEST-001'])->assertOk();
    $this->putJson('/api/clinic-settings/consultation', ['consultation_fee' => 35])->assertOk();
    $this->getJson($endpoint)->assertOk()->assertJsonFragment(['id' => $doctor['id'], 'price' => '0.00', 'cost' => '3.25', 'insurance_code' => 'TEST-001', 'use_default' => false]);
    $this->putJson($url, ['price' => null, 'cost' => 0, 'insurance_code' => null])->assertOk();
    $this->getJson($endpoint)->assertOk()->assertJsonFragment(['id' => $doctor['id'], 'price' => '35.00', 'use_default' => true]);
    expect(ClinicSetting::valuesForClinic((int) $headers['X-Workspace-Id'])['registration_fee'])->toBe($registrationFee);
    $this->putJson($url, ['price' => -1, 'cost' => 0])->assertUnprocessable();
    $this->putJson($url, ['price' => 10.123, 'cost' => 0])->assertUnprocessable();
    $this->putJson($endpoint.'/999999999', ['price' => 10, 'cost' => 0])->assertNotFound();
    DB::table('user_clinics')->where('clinic_id', $headers['X-Workspace-Id'])
        ->where('user_id', $doctor['id'])->update(['status' => 0]);
    app(\App\Services\DoctorConsultationFeeService::class)->list((int) $headers['X-Workspace-Id']);
    expect(fn () => app(\App\Services\DoctorConsultationFeeService::class)->save(
        (int) $headers['X-Workspace-Id'], $doctor['id'], ['price' => 100, 'cost' => 0]
    ))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});

test('ordinary doctors cannot change consultation fees', function () {
    $headers = consultationManager();
    $user = auth()->user();
    $role = \App\Models\System\Role::create([
        'clinic_id' => (int) $headers['X-Workspace-Id'], 'code' => 'DOCTOR',
        'name' => '诊查费测试医生', 'status' => 1,
    ]);
    DB::table('user_clinics')->where('clinic_id', $headers['X-Workspace-Id'])
        ->where('user_id', $user->id)->update(['role_id' => $role->id]);
    Sanctum::actingAs(User::findOrFail($user->id));
    $this->withHeaders($headers)->getJson('/api/clinic-settings/consultation/doctors')->assertOk()->assertJsonPath('data.can_edit', false);
    $this->putJson('/api/clinic-settings/consultation', ['consultation_fee' => 20])->assertForbidden();
    $this->putJson('/api/clinic-settings/consultation/doctors/'.$user->id, ['price' => 20, 'cost' => 0])->assertForbidden();
});
