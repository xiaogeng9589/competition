<?php

use App\Events\NotificationSent;
use App\Jobs\BroadcastNotificationJob;
use App\Models\Clinic\ClinicInfo;
use App\Models\System\Notification;
use App\Models\System\Role;
use App\Models\System\User;
use App\Services\NotificationDeliveryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function notificationFixture(): array
{
    Queue::fake();
    $admin = User::whereHas('role', fn ($q) => $q->where('code', 'SUPER'))->firstOrFail();
    $clinic = ClinicInfo::firstOrFail();
    $role = Role::create(['name' => '通知测试岗位', 'code' => 'NOTICE_TEST', 'scope_type' => 'clinic', 'clinic_id' => $clinic->id, 'status' => 1]);
    $user = User::create(['username' => 'notice_test_recipient', 'real_name' => '通知测试人员', 'password' => 'password', 'status' => 1]);
    DB::table('user_clinics')->insert(['user_id' => $user->id, 'clinic_id' => $clinic->id, 'role_id' => $role->id, 'is_primary' => 1, 'status' => 1]);
    Sanctum::actingAs($admin);

    return [$admin, $clinic, $role, $user];
}

function notificationPayload(array $target): array
{
    return $target + ['title' => '通知测试标题', 'content' => '通知测试内容', 'level' => 'info'];
}

it('uses clinic memberships for roles and records actual sent history independently of the inbox', function () {
    [, $clinic, $role, $user] = notificationFixture();
    $this->getJson('/api/platform/notifications/targets')->assertOk()->assertJsonFragment(['code' => $role->code, 'name' => $role->name]);
    $response = $this->postJson('/api/platform/notifications/send', notificationPayload(['target_type' => 'role', 'roles' => [$role->code]]))
        ->assertOk()->assertJsonPath('data.recipient_count', 1);
    $id = $response->json('data.id');
    $this->assertDatabaseHas('user_notifications', ['notification_id' => $id, 'user_id' => $user->id]);
    $this->getJson('/api/platform/notifications/history')->assertOk()->assertJsonFragment(['id' => $id, 'target_type' => 'role', 'recipient_count' => 1]);
    Queue::assertPushed(BroadcastNotificationJob::class);
    Sanctum::actingAs($user);
    $this->withHeaders(['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $clinic->id])
        ->getJson('/api/notifications')->assertOk()->assertJsonFragment(['title' => '通知测试标题']);
    $this->getJson('/api/platform/notifications/history')->assertForbidden();
    $this->getJson('/api/platform/notifications/targets')->assertForbidden();
    $this->postJson('/api/platform/notifications/send', notificationPayload(['target_type' => 'clinic', 'clinic_id' => $clinic->id]))->assertForbidden();
});

it('restricts clinic targets and sends a single receipt to each specified person', function () {
    [$admin, $clinic, , $user] = notificationFixture();
    $otherClinic = ClinicInfo::create(['name' => '通知测试其他诊所', 'address' => '测试地址', 'phone' => '13900009999', 'organization_id' => $clinic->organization_id, 'status' => 1]);
    $otherRole = Role::create(['name' => '通知测试岗位', 'code' => 'NOTICE_TEST', 'scope_type' => 'clinic', 'clinic_id' => $otherClinic->id, 'status' => 1]);
    $otherUser = User::create(['username' => 'notice_other_recipient', 'real_name' => '其他诊所测试人员', 'password' => 'password', 'status' => 1]);
    DB::table('user_clinics')->insert(['user_id' => $otherUser->id, 'clinic_id' => $otherClinic->id, 'role_id' => $otherRole->id, 'is_primary' => 1, 'status' => 1]);
    $expected = app(NotificationDeliveryService::class)->recipients()->where('uc.clinic_id', $clinic->id)->distinct()->pluck('u.id')->sort()->values()->all();
    $response = $this->postJson('/api/platform/notifications/send', notificationPayload(['target_type' => 'clinic', 'clinic_id' => $clinic->id]))->assertOk();
    $actual = DB::table('user_notifications')->where('notification_id', $response->json('data.id'))->pluck('user_id')->sort()->values()->all();
    expect($actual)->toBe($expected)->toContain($user->id)->not->toContain($admin->id, $otherUser->id);
    $response = $this->postJson('/api/platform/notifications/send', notificationPayload(['target_type' => 'role', 'roles' => ['NOTICE_TEST']]))
        ->assertOk()->assertJsonPath('data.recipient_count', 2);
    expect(DB::table('user_notifications')->where('notification_id', $response->json('data.id'))->pluck('user_id')->all())
        ->toContain($user->id, $otherUser->id);
    $response = $this->postJson('/api/platform/notifications/send', notificationPayload(['target_type' => 'user', 'user_ids' => [$user->id]]))
        ->assertOk()->assertJsonPath('data.recipient_count', 1);
    $receipt = DB::table('user_notifications')->where('notification_id', $response->json('data.id'))->first();
    expect(DB::table('user_notifications')->where('notification_id', $response->json('data.id'))->count())->toBe(1);
    $user->update(['status' => 0]);
    $this->postJson('/api/platform/notifications/send', notificationPayload(['target_type' => 'user', 'user_ids' => [$user->id]]))->assertUnprocessable();
    $this->postJson('/api/platform/notifications/send', notificationPayload(['target_type' => 'role', 'roles' => ['SUPER']]))->assertUnprocessable();
    $this->postJson('/api/platform/notifications/send', notificationPayload(['target_type' => 'clinic', 'clinic_id' => $clinic->id, 'user_ids' => [$admin->id]]))->assertUnprocessable();
    Sanctum::actingAs(User::findOrFail($expected[0]));
    $this->withHeaders(['X-Workspace-Type' => 'clinic', 'X-Workspace-Id' => (string) $clinic->id])
        ->deleteJson('/api/notifications/'.$receipt->id)->assertNotFound();
});

it('rejects empty recipient ranges and broadcasts on the recipient clinic channel', function () {
    [, $clinic, $role, $user] = notificationFixture();
    $this->postJson('/api/platform/notifications/send', notificationPayload(['target_type' => 'role', 'roles' => []]))->assertUnprocessable();
    DB::table('user_clinics')->where('user_id', $user->id)->update(['status' => 0]);
    $before = Notification::count();
    $this->postJson('/api/platform/notifications/send', notificationPayload(['target_type' => 'role', 'roles' => [$role->code]]))->assertUnprocessable();
    expect(Notification::count())->toBe($before);
    $notification = new Notification(['title' => 'test', 'content' => 'test', 'level' => 'info']);
    $event = new NotificationSent($notification, $user->id, 123, $clinic->id);
    expect($event->broadcastOn()[0]->name)->toBe('private-workspace.clinic.'.$clinic->id.'.notification.'.$user->id);
});
