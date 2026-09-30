<?php

use App\Models\Organization\ClinicEdition;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationSubscription;
use App\Models\Platform\PlatformPayment;
use App\Models\System\Role;
use App\Models\System\User;
use App\Services\Platform\CommercialService;
use App\Services\Platform\SubscriptionManagementService;
use App\Services\Workspace\EditionEntitlementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

function platformSubscriptionFixture(): array
{
    $admin = User::create([
        'username' => 'test_platform_subscription', 'real_name' => '授权测试管理员', 'password' => 'password',
        'role_id' => Role::where('code', 'SUPER')->where('scope_type', 'platform')->value('id'), 'status' => 1,
    ]);
    $owner = User::create(['username' => 'test_subscription_owner', 'real_name' => '服务联系人', 'phone' => '13912345678', 'password' => 'password', 'status' => 1]);
    $organization = Organization::create(['name' => '订阅测试诊所', 'owner_user_id' => $owner->id, 'status' => 1, 'max_clinics' => 1, 'service_status' => 'active']);
    $subscription = OrganizationSubscription::create([
        'organization_id' => $organization->id, 'edition_id' => ClinicEdition::where('code', 'SOLO')->value('id'),
        'max_clinics' => 1, 'starts_at' => now()->subMonth(), 'expires_at' => now()->addDays(10),
        'status' => 1, 'source' => 'manual', 'feature_codes' => ['CORE', 'WORKFORCE', 'SETTINGS', 'AUDIT', 'PATIENT'],
    ]);

    return [$admin, $owner, $organization, $subscription];
}

it('returns only service information and masks contact details', function () {
    [$admin, , $organization] = platformSubscriptionFixture();
    Sanctum::actingAs($admin);
    $response = $this->getJson('/api/platform/subscriptions/'.$organization->id)->assertOk();
    expect($response->json('data.organization.contact'))->toBe('139****5678');
    expect(array_keys($response->json('data.organization')))->not->toContain('patients', 'password', 'owner_user_id');
    $this->getJson('/api/platform/subscriptions?expiring_days=30&size=10')->assertOk();
    $this->getJson('/api/patient/list')->assertForbidden();
});

it('extends a valid subscription from its current expiry without clearing a service lock', function () {
    [$admin, , $organization, $subscription] = platformSubscriptionFixture();
    $organization->update(['service_status' => 'read_only', 'service_lock_reason' => '人工限制']);
    $expected = $subscription->expires_at->copy()->addMonthsNoOverflow(2)->toDateTimeString();
    Sanctum::actingAs($admin);
    $this->postJson('/api/platform/subscriptions/'.$organization->id.'/change', ['action' => 'renew', 'months' => 2, 'reason' => '续期测试'])->assertOk();
    expect($subscription->fresh()->expires_at->toDateTimeString())->toBe($expected);
    expect($organization->fresh()->service_status)->toBe('read_only');
    expect(DB::table('platform_subscription_events')->where('organization_id', $organization->id)->where('event_type', 'renew')->count())->toBe(1);
});

it('starts an expired renewal now and rejects blank reasons and invalid dates', function () {
    [$admin, , $organization, $subscription] = platformSubscriptionFixture();
    $this->travelTo(now()->startOfSecond());
    $subscription->update(['expires_at' => now()->subDays(8)]);
    Sanctum::actingAs($admin);
    $this->postJson('/api/platform/subscriptions/'.$organization->id.'/change', ['action' => 'renew', 'months' => 1, 'reason' => '   '])->assertUnprocessable();
    $this->postJson('/api/platform/subscriptions/'.$organization->id.'/change', ['action' => 'adjust', 'starts_at' => now()->toDateTimeString(), 'expires_at' => now()->subDay()->toDateTimeString(), 'reason' => '无效期限'])->assertUnprocessable();
    $this->postJson('/api/platform/subscriptions/'.$organization->id.'/change', ['action' => 'renew', 'months' => 1, 'reason' => '续期'])->assertOk();
    expect($subscription->fresh()->starts_at->toDateTimeString())->toBe(now()->toDateTimeString());
    expect($subscription->fresh()->expires_at->toDateTimeString())->toBe(now()->addMonthNoOverflow()->toDateTimeString());
});

it('keeps old subscriber features after a new plan version is published', function () {
    [$admin, , $organization, $subscription] = platformSubscriptionFixture();
    $service = app(SubscriptionManagementService::class);
    $data = ['code' => 'TEST_SUBSCRIPTION_PLAN', 'name' => '测试套餐', 'price_cents' => 1000, 'duration_months' => 12, 'status' => 1, 'feature_codes' => ['PATIENT'], 'reason' => '测试发布'];
    $plan = $service->publishPlan(null, $data, $admin->id);
    $service->change($organization->id, ['action' => 'switch', 'plan_id' => $plan->id, 'reason' => '测试切换'], $admin->id);
    $firstVersion = $subscription->fresh()->plan_version_id;
    $data['feature_codes'] = ['PATIENT', 'INVENTORY'];
    $service->publishPlan($plan->id, $data, $admin->id);
    expect($plan->versions()->count())->toBe(2);
    expect($subscription->fresh()->plan_version_id)->toBe($firstVersion);
    expect(app(EditionEntitlementService::class)->enabledFeatureCodes($organization->id))->not->toContain('INVENTORY');
});

it('expires temporary features automatically and prevents cross-customer revocation', function () {
    [$admin, , $organization] = platformSubscriptionFixture();
    $this->travelTo(now()->startOfSecond());
    Sanctum::actingAs($admin);
    $this->postJson('/api/platform/subscriptions/'.$organization->id.'/grants', [
        'feature_code' => 'INVENTORY', 'expires_at' => now()->addDay()->toDateTimeString(), 'reason' => '模块试用',
    ])->assertOk()->assertJsonFragment(['INVENTORY']);
    $grantId = DB::table('organization_feature_grants')->where('organization_id', $organization->id)->value('id');
    $other = Organization::create(['name' => '其他测试诊所', 'status' => 1, 'max_clinics' => 1]);
    $this->postJson('/api/platform/subscriptions/'.$other->id.'/grants/'.$grantId.'/revoke', ['reason' => '错误客户'])->assertNotFound();
    $this->travel(2)->days();
    expect(app(EditionEntitlementService::class)->enabledFeatureCodes($organization->id))->not->toContain('INVENTORY');
});

it('rejects customer accounts at platform management endpoints', function () {
    [, $owner] = platformSubscriptionFixture();
    Sanctum::actingAs($owner);
    $this->getJson('/api/platform/subscriptions')->assertForbidden();
    $this->postJson('/api/platform/service-plans', [])->assertForbidden();
});

it('distinguishes scheduled paused expired and trial subscriptions', function () {
    [, , , $subscription] = platformSubscriptionFixture();
    $service = app(EditionEntitlementService::class);
    $subscription->update(['starts_at' => now()->addDay()]);
    expect($service->subscriptionState($subscription))->toBe('scheduled');
    $subscription->update(['status' => 0]);
    expect($service->subscriptionState($subscription))->toBe('paused');
    $subscription->update(['status' => 1, 'starts_at' => now()->subMonth(), 'expires_at' => now()->subDay()]);
    expect($service->subscriptionState($subscription))->toBe('expired');
    $subscription->update(['source' => 'trial', 'expires_at' => now()->addDay()]);
    expect($service->subscriptionState($subscription))->toBe('trial');
});

it('preserves purchased versions service locks and later manual extensions on payment notification', function () {
    [$admin, $owner, $organization, $subscription] = platformSubscriptionFixture();
    $this->travelTo(now()->startOfSecond());
    $management = app(SubscriptionManagementService::class);
    $definition = ['code' => 'TEST_PAID_PLAN', 'name' => '支付测试套餐', 'price_cents' => 1000, 'duration_months' => 6, 'status' => 1, 'feature_codes' => ['PATIENT'], 'reason' => '测试配置'];
    $plan = $management->publishPlan(null, $definition, $admin->id);
    $management->change($organization->id, ['action' => 'switch', 'plan_id' => $plan->id, 'reason' => '绑定测试套餐'], $admin->id);
    $versionId = $subscription->fresh()->plan_version_id;
    $definition['feature_codes'] = ['PATIENT', 'INVENTORY'];
    $definition['price_cents'] = 2000;
    $management->publishPlan($plan->id, $definition, $admin->id);
    $commercial = app(CommercialService::class);
    $order = $commercial->createRenewal($organization->id, $owner, $plan->fresh());
    expect($order->payable_amount_cents)->toBe(1000);
    expect($order->price_snapshot['plan_version_id'])->toBe($versionId);
    PlatformPayment::create(['order_id' => $order->id, 'channel' => 'wechat_native', 'out_trade_no' => $order->order_no, 'status' => 'pending', 'amount_cents' => 1000]);
    $organization->update(['service_status' => 'read_only', 'service_lock_reason' => '人工限制']);
    $management->change($organization->id, ['action' => 'renew', 'months' => 1, 'reason' => '支付前人工延长'], $admin->id);
    $expectedExpiry = $subscription->fresh()->expires_at->copy()->addMonthsNoOverflow(6)->toDateTimeString();
    $notification = ['out_trade_no' => $order->order_no, 'trade_state' => 'SUCCESS', 'amount' => ['total' => 1000], 'transaction_id' => 'TEST_PAYMENT'];
    $commercial->markWechatPaid($notification);
    $commercial->markWechatPaid($notification);
    expect($subscription->fresh()->expires_at->toDateTimeString())->toBe($expectedExpiry);
    expect($subscription->fresh()->plan_version_id)->toBe($versionId);
    expect($subscription->fresh()->feature_codes)->not->toContain('INVENTORY');
    expect($organization->fresh()->service_status)->toBe('read_only');
    expect(DB::table('platform_subscription_events')->where('organization_id', $organization->id)->where('event_type', 'renewal_paid')->count())->toBe(1);
});

it('rolls back subscription changes when the audit record cannot be saved', function () {
    [$admin, , $organization, $subscription] = platformSubscriptionFixture();
    $expected = $subscription->expires_at->toDateTimeString();
    $management = new class(app(EditionEntitlementService::class)) extends SubscriptionManagementService
    {
        public function event(?int $organizationId, int $actorId, string $type, ?array $before, ?array $after, string $reason, ?int $sourceId = null): void
        {
            throw new RuntimeException('Audit storage unavailable');
        }
    };
    try {
        $management->change($organization->id, ['action' => 'renew', 'months' => 2, 'reason' => '回滚测试'], $admin->id);
        $this->fail('Unavailable audit storage should fail');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Audit storage unavailable');
        expect($subscription->fresh()->expires_at->toDateTimeString())->toBe($expected);
    }
});
