<?php

namespace App\Services\Platform;

use App\Models\Organization\OrganizationSubscription;
use App\Models\Platform\PlatformOrder;
use App\Models\Platform\PlatformPayment;
use App\Models\Platform\PlatformPlan;
use App\Models\Platform\PlatformPlanVersion;
use App\Models\Platform\PlatformRefund;
use App\Models\Platform\PlatformUpgradeRequest;
use App\Models\System\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommercialService
{
    public function __construct(private readonly WechatPayService $wechatPay) {}

    public function approveUpgrade(PlatformUpgradeRequest $upgrade, User $reviewer, ?string $remark): PlatformOrder
    {
        return DB::transaction(function () use ($upgrade, $reviewer, $remark) {
            $upgrade = PlatformUpgradeRequest::query()->lockForUpdate()->findOrFail($upgrade->id);
            if ($upgrade->status !== 'pending') {
                throw ValidationException::withMessages(['upgrade_request' => ['升级申请已经处理']]);
            }

            $subscription = OrganizationSubscription::query()->with('edition')->lockForUpdate()
                ->where('organization_id', $upgrade->organization_id)->firstOrFail();
            $targetPlan = PlatformPlan::query()->with('edition')->where('edition_id', $upgrade->to_edition_id)
                ->where('status', 1)->firstOrFail();
            $currentPlan = PlatformPlan::query()->where('edition_id', $subscription->edition_id)->first();
            $now = now();
            $currentExpiry = $subscription->expires_at?->copy();
            $remainingDays = $currentExpiry && $currentExpiry->isFuture()
                ? max(1, (int) ceil($now->diffInSeconds($currentExpiry) / 86400))
                : 0;
            $priceDifference = max(0, $targetPlan->annual_price_cents - (int) ($currentPlan?->annual_price_cents ?? 0));
            $amount = $remainingDays > 0
                ? max(1, (int) ceil($priceDifference * $remainingDays / 365))
                : $targetPlan->annual_price_cents;
            $serviceExpiry = $remainingDays > 0 ? $currentExpiry : $now->copy()->addYearNoOverflow();

            $order = $this->createOrder([
                'organization_id' => $upgrade->organization_id,
                'created_by' => $upgrade->requested_by,
                'plan' => $targetPlan,
                'upgrade_request_id' => $upgrade->id,
                'order_type' => 'upgrade',
                'amount_cents' => $amount,
                'service_starts_at' => $now,
                'service_expires_at' => $serviceExpiry,
                'max_clinics' => max(2, $targetPlan->edition->default_max_clinics),
                'pricing_meta' => ['remaining_days' => $remainingDays, 'price_difference_cents' => $priceDifference],
            ]);
            $upgrade->update([
                'status' => 'approved', 'reviewed_by' => $reviewer->id,
                'reviewed_at' => $now, 'review_remark' => $remark,
            ]);

            return $order;
        });
    }

    public function createRenewal(int $organizationId, User $user, PlatformPlan $plan): PlatformOrder
    {
        $subscription = OrganizationSubscription::query()->where('organization_id', $organizationId)->firstOrFail();
        if ((int) $subscription->edition_id !== (int) $plan->edition_id) {
            throw ValidationException::withMessages(['plan_id' => ['续费只能选择当前版本，版本升级必须先由平台审核']]);
        }
        if ((int) $plan->status !== 1) {
            throw ValidationException::withMessages(['plan_id' => ['该套餐尚未启用']]);
        }

        $version = $subscription->plan_version_id ? PlatformPlanVersion::findOrFail($subscription->plan_version_id) : $plan->versions()->orderByDesc('version')->firstOrFail();
        if ((int) $version->plan_id !== (int) $plan->id) {
            throw ValidationException::withMessages(['plan_id' => ['请续费当前套餐，更换套餐需先由平台调整授权']]);
        }
        if (! $subscription->expires_at) {
            throw ValidationException::withMessages(['plan_id' => ['永久授权无需续费']]);
        }

        $startsAt = $subscription->expires_at && $subscription->expires_at->isFuture()
            ? $subscription->expires_at->copy()
            : now();

        return $this->createOrder([
            'organization_id' => $organizationId,
            'created_by' => $user->id,
            'plan' => $plan,
            'upgrade_request_id' => null,
            'order_type' => 'renewal',
            'amount_cents' => $version->price_cents,
            'plan_version' => $version,
            'service_starts_at' => $startsAt,
            'service_expires_at' => $startsAt->copy()->addMonthsNoOverflow($version->duration_months),
            'max_clinics' => $subscription->max_clinics,
            'pricing_meta' => [],
        ]);
    }

    public function nativePayment(PlatformOrder $order): PlatformPayment
    {
        if ($order->status !== 'pending' || $order->payment_expires_at->isPast()) {
            throw ValidationException::withMessages(['order' => ['订单已失效，无法继续支付']]);
        }

        $payment = PlatformPayment::query()->firstOrCreate(
            ['order_id' => $order->id],
            [
                'channel' => 'wechat_native', 'out_trade_no' => $order->order_no,
                'status' => 'pending', 'amount_cents' => $order->payable_amount_cents,
            ],
        );
        if (! $payment->code_url) {
            $payment->update(['code_url' => $this->wechatPay->createNativeOrder($order)]);
        }

        return $payment->fresh();
    }

    public function markWechatPaid(array $notification): void
    {
        DB::transaction(function () use ($notification) {
            $payment = PlatformPayment::query()->where('out_trade_no', $notification['out_trade_no'] ?? '')
                ->lockForUpdate()->firstOrFail();
            $order = PlatformOrder::query()->lockForUpdate()->findOrFail($payment->order_id);
            if ($order->status === 'paid') {
                return;
            }
            $paidAmount = (int) data_get($notification, 'amount.total', -1);
            if (($notification['trade_state'] ?? null) !== 'SUCCESS' || $paidAmount !== $order->payable_amount_cents) {
                throw ValidationException::withMessages(['payment' => ['微信支付状态或金额不匹配']]);
            }

            $subscription = OrganizationSubscription::query()->lockForUpdate()
                ->where('organization_id', $order->organization_id)->firstOrFail();
            $management = app(SubscriptionManagementService::class);
            $before = $management->snapshot($subscription);
            $expiry = $order->order_type === 'renewal' && ! $subscription->expires_at ? null : $order->service_expires_at;
            if ($order->order_type === 'renewal' && $subscription->expires_at && $subscription->expires_at->gt($order->service_starts_at)) {
                $expiry = $subscription->expires_at->copy()->addMonthsNoOverflow((int) ($order->price_snapshot['duration_months'] ?? 12));
            }
            $subscription->update([
                'edition_id' => $order->order_type === 'renewal' ? $subscription->edition_id : $order->edition_id,
                'plan_version_id' => $order->order_type === 'renewal' ? $subscription->plan_version_id : ($order->price_snapshot['plan_version_id'] ?? null),
                'feature_codes' => $order->order_type === 'renewal' ? $subscription->feature_codes : ($order->price_snapshot['feature_codes'] ?? $order->edition->features->where('status', 1)->pluck('code')->all()),
                'max_clinics' => $order->order_type === 'renewal' ? $subscription->max_clinics : $order->max_clinics,
                'starts_at' => $order->order_type === 'renewal' && $subscription->expires_at?->isFuture() ? $subscription->starts_at : $order->service_starts_at,
                'expires_at' => $expiry,
                'status' => 1,
                'source' => 'paid',
            ]);
            DB::table('organizations')->where('id', $order->organization_id)->update([
                'max_clinics' => $subscription->max_clinics,
                'updated_at' => now(),
            ]);
            $order->update(['status' => 'paid', 'paid_at' => now()]);
            $payment->update([
                'status' => 'paid',
                'provider_transaction_id' => $notification['transaction_id'] ?? null,
                'notified_at' => now(),
                'provider_meta' => ['trade_state' => 'SUCCESS', 'trade_type' => $notification['trade_type'] ?? null],
            ]);
            if ($order->upgrade_request_id) {
                PlatformUpgradeRequest::query()->whereKey($order->upgrade_request_id)->update(['status' => 'completed']);
            }
            DB::table('platform_subscription_events')->insert([
                'organization_id' => $order->organization_id,
                'actor_id' => $order->created_by,
                'event_type' => $order->order_type.'_paid',
                'source_type' => 'order',
                'source_id' => $order->id,
                'before_snapshot' => json_encode($before, JSON_UNESCAPED_UNICODE),
                'after_snapshot' => json_encode($management->snapshot($subscription->fresh()), JSON_UNESCAPED_UNICODE),
                'reason' => null,
                'created_at' => now(),
            ]);
        });
    }

    public function refund(PlatformOrder $order, User $user, int $amountCents, string $reason): PlatformRefund
    {
        if ($order->status !== 'paid' || ! $order->payment || $order->payment->status !== 'paid') {
            throw ValidationException::withMessages(['order' => ['只有已支付订单可以退款']]);
        }
        if ($amountCents < 1 || $amountCents > $order->payable_amount_cents) {
            throw ValidationException::withMessages(['amount_cents' => ['退款金额超出可退范围']]);
        }

        return DB::transaction(function () use ($order, $user, $amountCents, $reason) {
            $order = PlatformOrder::query()->with('payment')->lockForUpdate()->findOrFail($order->id);
            if (PlatformRefund::query()->where('order_id', $order->id)->whereIn('status', ['processing', 'success'])->exists()) {
                throw ValidationException::withMessages(['order' => ['该订单已有退款申请']]);
            }
            $refundNo = 'GZYR'.now()->format('YmdHis').strtoupper(bin2hex(random_bytes(4)));
            $provider = $this->wechatPay->refund($order, $refundNo, $amountCents, $reason);
            $refund = PlatformRefund::query()->create([
                'refund_no' => $refundNo,
                'order_id' => $order->id,
                'payment_id' => $order->payment->id,
                'requested_by' => $user->id,
                'provider_refund_id' => $provider['refund_id'] ?? null,
                'status' => ($provider['status'] ?? null) === 'SUCCESS' ? 'success' : 'processing',
                'amount_cents' => $amountCents,
                'reason' => $reason,
                'notified_at' => ($provider['status'] ?? null) === 'SUCCESS' ? now() : null,
            ]);
            $order->update(['status' => $refund->status === 'success' ? 'refunded' : 'refunding']);

            return $refund;
        });
    }

    private function createOrder(array $data): PlatformOrder
    {
        /** @var PlatformPlan $plan */
        $plan = $data['plan'];
        $version = $data['plan_version'] ?? $plan->versions()->orderByDesc('version')->firstOrFail();
        $now = now();

        return PlatformOrder::query()->create([
            'order_no' => 'GZY'.now()->format('YmdHis').strtoupper(bin2hex(random_bytes(4))),
            'organization_id' => $data['organization_id'],
            'created_by' => $data['created_by'],
            'plan_id' => $plan->id,
            'edition_id' => $plan->edition_id,
            'upgrade_request_id' => $data['upgrade_request_id'],
            'order_type' => $data['order_type'],
            'status' => 'pending',
            'original_amount_cents' => $data['amount_cents'],
            'discount_amount_cents' => 0,
            'payable_amount_cents' => $data['amount_cents'],
            'currency' => 'CNY',
            'service_starts_at' => $data['service_starts_at'],
            'service_expires_at' => $data['service_expires_at'],
            'max_clinics' => $data['max_clinics'],
            'price_snapshot' => [
                'plan_code' => $plan->code,
                'plan_name' => $version->name,
                'annual_price_cents' => $version->price_cents,
                'plan_version_id' => $version->id,
                'feature_codes' => $version->feature_codes,
                'duration_months' => $version->duration_months,
                ...$data['pricing_meta'],
            ],
            'payment_expires_at' => $now->addMinutes(30),
        ]);
    }
}
