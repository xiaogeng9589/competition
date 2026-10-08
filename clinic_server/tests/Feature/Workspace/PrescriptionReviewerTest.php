<?php

use App\Models\Patient\PrescriptionOrder;
use App\Models\System\User;
use App\Services\Inventory\PrescriptionInventoryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

test('review saves the authenticated account and returns it after refresh', function (int $status) {
    $user = User::where('username', 'admin')->firstOrFail();
    $source = PrescriptionOrder::where('clinic_id', $user->clinic_id)->firstOrFail();
    $plan = $source->replicate();
    $plan->fill(['no' => 'REVIEW-TEST-'.uniqid(), 'status' => 1, 'inventory_status' => 'unreserved', 'reviewer_id' => null, 'reviewer_name' => null, 'reviewer_username' => null, 'reviewer_role_name' => null, 'reviewed_at' => null]);
    $plan->save();
    if ($status === 2) {
        $this->mock(PrescriptionInventoryService::class, function ($mock) use ($plan) {
            $mock->shouldReceive('reserve')->once()->andReturn($plan);
        });
    }
    Sanctum::actingAs($user);
    $data = ['audit_status' => $status, 'remark' => '测试退回原因', 'reviewer_id' => 999999, 'reviewer_name' => '伪造审方人'];
    $this->putJson("/api/prescriptions/{$plan->id}/audit", $data)->assertOk()
        ->assertJsonPath('data.status', $status)
        ->assertJsonPath('data.reviewer_id', $user->id)
        ->assertJsonPath('data.reviewer_username', $user->username);
    $this->getJson("/api/prescriptions/{$plan->id}")->assertOk()
        ->assertJsonPath('data.reviewer_name', $user->real_name ?: $user->username);
    expect($plan->fresh()->reviewed_at)->not->toBeNull();
    expect($plan->fresh()->reviewer_role_name)->not->toBeNull();
    $this->putJson("/api/prescriptions/{$plan->id}/audit", $data)->assertStatus(400);
    expect($plan->fresh()->reviewer_id)->toBe($user->id);
})->with([2, 7]);

test('selected pharmacy staff is snapshotted separately from the authenticated reviewer', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    $member = (array) \Illuminate\Support\Facades\DB::table('user_clinics')->where('user_id', $user->id)->where('clinic_id', $user->clinic_id)->first();
    $selected = $user->replicate();
    $selected->username = 'qa-review-staff-'.uniqid();
    $selected->real_name = '测试审方人员';
    $selected->save();
    unset($member['id']);
    $member['user_id'] = $selected->id;
    \Illuminate\Support\Facades\DB::table('user_clinics')->insert($member);
    $source = PrescriptionOrder::where('clinic_id', $user->clinic_id)->firstOrFail();
    $plan = $source->replicate();
    $plan->fill(['no' => 'STAFF-TEST-'.uniqid(), 'status' => 1, 'review_staff' => null, 'reviewer_id' => null]);
    $plan->save();
    Sanctum::actingAs($user);
    $list = $this->getJson('/api/prescriptions/pharmacy-staff')->assertOk()->json('data.list');
    expect(array_column($list, 'id'))->toContain($selected->id);
    $this->putJson("/api/prescriptions/{$plan->id}/audit", ['audit_status' => 7, 'remark' => '测试退回', 'review_staff_id' => $selected->id])
        ->assertOk()->assertJsonPath('data.review_staff.id', $selected->id)->assertJsonPath('data.review_staff.name', '测试审方人员')->assertJsonPath('data.reviewer_id', $user->id);
    $this->getJson("/api/prescriptions/{$plan->id}")->assertOk()->assertJsonPath('data.review_staff.username', $selected->username)->assertJsonPath('data.reviewer_username', $user->username);
    $selected->update(['real_name' => '修改后的人员姓名']);
    expect($plan->fresh()->review_staff['name'])->toBe('测试审方人员');
});

test('pharmacy staff outside membership or disabled cannot be selected and review stays pending', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    $outside = $user->replicate();
    $outside->username = 'qa-outside-staff-'.uniqid();
    $outside->save();
    $plan = PrescriptionOrder::where('clinic_id', $user->clinic_id)->firstOrFail()->replicate();
    $plan->fill(['no' => 'STAFF-INVALID-'.uniqid(), 'status' => 1, 'review_staff' => null, 'reviewer_id' => null]);
    $plan->save();
    $this->mock(PrescriptionInventoryService::class, fn ($mock) => $mock->shouldNotReceive('reserve'));
    Sanctum::actingAs($user);
    $list = $this->getJson('/api/prescriptions/pharmacy-staff')->assertOk()->json('data.list');
    expect(array_column($list, 'id'))->not->toContain($outside->id);
    $this->putJson("/api/prescriptions/{$plan->id}/audit", ['audit_status' => 2, 'review_staff_id' => $outside->id])->assertUnprocessable();
    $this->putJson("/api/prescriptions/{$plan->id}/audit", ['audit_status' => 2, 'review_staff_id' => 0])->assertUnprocessable();
    expect($plan->fresh()->status)->toBe(1);
    expect($plan->fresh()->reviewer_id)->toBeNull();
});
