<?php

use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

test('only the current clinic principal manages the nursing position', function (string $username) {
    Sanctum::actingAs(User::where('username', $username)->firstOrFail());
    $this->getJson('/api/clinic-team')->assertForbidden();
    $this->postJson('/api/clinic-team/nurses', [])->assertForbidden();
    $this->putJson('/api/clinic-team/nurses/1', ['enabled' => false])->assertForbidden();
})->with(['nurse', 'admin', 'super', 'reception', 'pharmacist']);

test('owner sees both positions and can pause and restore the nurse without altering the global account', function () {
    $owner = User::where('username', 'doctor')->firstOrFail();
    $nurse = User::where('username', 'nurse')->firstOrFail();
    Sanctum::actingAs($owner);
    $data = $this->getJson('/api/clinic-team')->assertOk()->assertJsonPath('data.owner.username', 'doctor')
        ->assertJsonPath('data.nurses.0.username', 'nurse')->json('data');
    $id = $data['nurses'][0]['id'];
    $uri = '/api/clinic-team/nurses/'.$id;
    $this->putJson($uri, ['enabled' => false])->assertOk();
    $this->putJson($uri, ['enabled' => false])->assertOk();
    expect((int) $nurse->fresh()->status)->toBe(1);
    Sanctum::actingAs($nurse);
    $this->getJson('/api/dashboard/sidebar-badges')->assertForbidden();
    Sanctum::actingAs($owner);
    $this->putJson($uri, ['enabled' => true])->assertOk();
    $this->getJson('/api/clinic-team')->assertOk()->assertJsonPath('data.nurses.0.status', 1)
        ->assertJsonCount(2, 'data.events');
    Sanctum::actingAs($nurse);
    $this->getJson('/api/dashboard/sidebar-badges')->assertOk();
});

test('nurse onboarding fixes the role and clinic and enforces one active membership', function () {
    $owner = User::where('username', 'doctor')->firstOrFail();
    Sanctum::actingAs($owner);
    $uri = '/api/clinic-team/nurses';
    $new = ['username' => 'clinic_nurse_test', 'real_name' => '测试护士', 'password' => 'temporary-test-password'];
    $old = $this->getJson('/api/clinic-team')->json('data.nurses.0.id');
    $this->postJson($uri, $new)->assertConflict();
    $this->putJson($uri.'/'.$old, ['enabled' => false])->assertOk();
    $this->postJson($uri, $new + ['role_id' => $owner->role_id])->assertUnprocessable();
    $this->postJson($uri, $new + ['clinic_id' => 9876])->assertUnprocessable();
    $this->postJson($uri, $new)->assertOk();
    $this->putJson($uri.'/'.$old, ['enabled' => true])->assertConflict();
    $nurse = User::where('username', $new['username'])->firstOrFail();
    expect($nurse->role->code)->toBe('NURSE')
        ->and($nurse->clinic_id)->toBe($owner->clinic_id)
        ->and(Hash::check($new['password'], $nurse->password))->toBeTrue();
    Sanctum::actingAs($nurse);
    $this->getJson('/api/auth/workspaces')->assertOk()->assertJsonPath('data.home_path', '/execution/workbench');
    $this->getJson('/api/reports/revenue')->assertForbidden();
});

test('non nurse and other clinic membership ids cannot be managed', function () {
    $owner = User::where('username', 'doctor')->firstOrFail();
    Sanctum::actingAs($owner);
    $own = DB::table('user_clinics')->where('user_id', $owner->id)->value('id');
    $this->putJson('/api/clinic-team/nurses/'.$own, ['enabled' => false])->assertNotFound();
    $nurseId = $this->getJson('/api/clinic-team')->json('data.nurses.0.id');
    $clinic = (array) DB::table('clinic_infos')->where('id', $owner->clinic_id)->first();
    unset($clinic['id']);
    $clinic['clinic_code'] = uniqid('TEAM');
    $foreign = DB::table('clinic_infos')->insertGetId($clinic);
    DB::table('user_clinics')->where('id', $nurseId)->update(['clinic_id' => $foreign]);
    $this->getJson('/api/clinic-team')->assertOk()->assertJsonCount(0, 'data.nurses');
    $this->putJson('/api/clinic-team/nurses/'.$nurseId, ['enabled' => false])->assertNotFound();
    DB::table('clinic_infos')->where('id', $owner->clinic_id)->update(['principal_id' => null]);
    $this->getJson('/api/clinic-team')->assertForbidden();
});
