<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Organization\ClinicFeature;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationSubscription;
use App\Models\Platform\PlatformPlan;
use App\Services\Platform\SubscriptionManagementService;
use App\Services\Workspace\EditionEntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SubscriptionManagementController extends Controller
{
    public function __construct(private readonly SubscriptionManagementService $service, private readonly EditionEntitlementService $entitlements) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'size' => ['sometimes', 'integer', 'min:1', 'max:100'], 'keyword' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'in:unopened,scheduled,trial,active,expired,paused'],
            'expiring_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'service_status' => ['nullable', 'in:active,read_only'], 'plan_id' => ['nullable', 'integer'],
        ]);
        $query = Organization::query()->with(['owner:id,real_name,phone', 'primaryClinic:id,name', 'subscription.edition:id,name']);
        if (! empty($data['keyword'])) {
            $keyword = $data['keyword'];
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$keyword.'%')->orWhereHas('primaryClinic', fn ($c) => $c->where('name', 'like', '%'.$keyword.'%')));
        }
        if (! empty($data['service_status'])) {
            $query->where('service_status', $data['service_status']);
        }
        if (($data['state'] ?? null) === 'unopened') {
            $query->whereDoesntHave('subscription');
        } elseif (! empty($data['state'])) {
            $state = $data['state'];
            $query->whereHas('subscription', function ($q) use ($state) {
                if ($state === 'paused') {
                    return $q->where('status', 0);
                }
                $q->where('status', 1);
                if ($state === 'scheduled') {
                    return $q->where('starts_at', '>', now());
                }
                $q->where(fn ($s) => $s->whereNull('starts_at')->orWhere('starts_at', '<=', now()));
                if ($state === 'expired') {
                    return $q->whereNotNull('expires_at')->where('expires_at', '<=', now());
                }
                $q->where(fn ($e) => $e->whereNull('expires_at')->orWhere('expires_at', '>', now()));

                return $state === 'trial' ? $q->where('source', 'trial') : $q->where('source', '!=', 'trial');
            });
        }
        if (! empty($data['expiring_days'])) {
            $query->whereHas('subscription', fn ($q) => $q->where('status', 1)
                ->where(fn ($s) => $s->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->whereBetween('expires_at', [now(), now()->addDays((int) $data['expiring_days'])]));
        }
        if (! empty($data['plan_id'])) {
            $query->whereHas('subscription', fn ($q) => $q->whereIn('plan_version_id', DB::table('platform_plan_versions')->where('plan_id', $data['plan_id'])->select('id')));
        }
        $items = $query->orderByDesc('id')->paginate($data['size'] ?? 20);
        $items->setCollection($items->getCollection()->map(fn ($organization) => $this->service->organizationRow($organization)));

        return $this->paginateData($items);
    }

    public function summary(): JsonResponse
    {
        $subscriptions = OrganizationSubscription::query()->whereHas('organization');
        $active = (clone $subscriptions)->where('status', 1)->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));

        return $this->success('订阅概览', [
            'total' => Organization::count(), 'active' => (clone $active)->where('source', '!=', 'trial')->count(),
            'trial' => (clone $active)->where('source', 'trial')->count(),
            'expired' => (clone $subscriptions)->where('status', 1)->where('expires_at', '<=', now())->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->count(),
            'expiring_7' => (clone $active)->whereBetween('expires_at', [now(), now()->addDays(7)])->count(),
            'expiring_30' => (clone $active)->whereBetween('expires_at', [now(), now()->addDays(30)])->count(),
            'paused' => (clone $subscriptions)->where('status', 0)->count(),
            'read_only' => Organization::where('service_status', 'read_only')->count(),
            'pending_applications' => \App\Models\Organization\ClinicRegistrationApplication::where('status', 0)->count(),
        ]);
    }

    public function detail(int $id): JsonResponse
    {
        $organization = Organization::with(['owner:id,real_name,phone', 'primaryClinic:id,name', 'subscription.edition.features'])->findOrFail($id);
        $subscription = $organization->subscription;
        $grants = DB::table('organization_feature_grants as grants')->join('clinic_features as features', 'features.id', '=', 'grants.feature_id')
            ->where('organization_id', $id)->orderByDesc('grants.id')->get(['grants.id', 'features.code', 'features.name', 'grants.starts_at', 'grants.expires_at', 'grants.revoked_at', 'grants.reason']);

        return $this->success('订阅详情', [
            'organization' => $this->service->organizationRow($organization),
            'subscription' => $this->service->snapshot($subscription),
            'base_features' => $subscription?->feature_codes ?? $subscription?->edition?->features->pluck('code')->all() ?? [],
            'enabled_features' => $subscription ? $this->entitlements->enabledFeatureCodes($id) : [],
            'grants' => $grants,
        ]);
    }

    public function change(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:open,switch,trial,renew,pause,resume,adjust'],
            'reason' => ['required', 'string', 'max:500', 'not_regex:/^\s*$/u'],
            'plan_id' => ['required_if:action,open,switch,trial', 'nullable', 'integer'],
            'months' => ['required_if:action,renew,trial', 'nullable', 'integer', 'min:1', 'max:36'],
            'starts_at' => ['nullable', 'date'], 'permanent' => ['sometimes', 'boolean'],
            'expires_at' => [Rule::requiredIf(fn () => $request->input('action') === 'adjust' && ! $request->boolean('permanent')), 'nullable', 'date'],
        ]);
        if ($data['action'] === 'trial') {
            $data['permanent'] = false;
        }
        $this->service->change($id, $data, $request->user('sanctum')->id);

        return $this->detail($id);
    }

    public function plans(): JsonResponse
    {
        return $this->success('套餐与功能', [
            'list' => PlatformPlan::with(['versions' => fn ($q) => $q->orderByDesc('version'), 'edition:id,code,name'])->orderBy('id')->get(),
            'features' => ClinicFeature::where('status', 1)->where('workspace_type', '!=', 'platform')->where('code', '!=', 'MULTI_CLINIC')->get(['id', 'code', 'name']),
            'required_features' => SubscriptionManagementService::REQUIRED_FEATURES,
        ]);
    }

    public function publish(Request $request, ?int $id = null): JsonResponse
    {
        $data = $request->validate([
            'code' => $id ? ['nullable', 'string'] : ['required', 'alpha_dash', 'max:50', 'unique:platform_plans,code'],
            'name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:1000'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:999999999'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:36'], 'status' => ['required', 'integer', 'in:0,1'],
            'feature_codes' => ['required', 'array'], 'feature_codes.*' => ['string', 'distinct'],
            'reason' => ['required', 'string', 'max:500', 'not_regex:/^\s*$/u'],
        ]);
        $plan = $this->service->publishPlan($id, $data, $request->user('sanctum')->id);

        return $this->success('套餐新版本已保存，已有客户授权保持原版本', ['plan' => $plan->load('versions')]);
    }

    public function grant(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'feature_code' => ['required', 'string'], 'starts_at' => ['nullable', 'date'], 'expires_at' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:500', 'not_regex:/^\s*$/u'],
        ]);
        $this->service->grant($id, $data, $request->user('sanctum')->id);

        return $this->detail($id);
    }

    public function revoke(Request $request, int $id, int $grantId): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500', 'not_regex:/^\s*$/u']]);
        $this->service->revoke($id, $grantId, $data['reason'], $request->user('sanctum')->id);

        return $this->detail($id);
    }

    public function events(Request $request): JsonResponse
    {
        $data = $request->validate([
            'organization_id' => ['nullable', 'integer'], 'event_type' => ['nullable', 'string', 'max:30'],
            'keyword' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
            'size' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $items = DB::table('platform_subscription_events as events')->leftJoin('organizations', 'organizations.id', '=', 'events.organization_id')
            ->leftJoin('clinic_infos as clinics', 'clinics.id', '=', 'organizations.primary_clinic_id')
            ->leftJoin('users', 'users.id', '=', 'events.actor_id')
            ->select(['events.id', 'events.organization_id', DB::raw('COALESCE(clinics.name, organizations.name) as organization_name'), 'users.real_name as actor_name',
                'events.event_type', 'events.source_type', 'events.before_snapshot', 'events.after_snapshot', 'events.reason', 'events.created_at'])
            ->when($data['organization_id'] ?? null, fn ($q, $v) => $q->where('events.organization_id', $v))
            ->when($data['keyword'] ?? null, function ($q, $keyword) {
                if (preg_match('/^CL(\d+)$/i', $keyword, $match)) {
                    return $q->where('events.organization_id', (int) $match[1]);
                }

                return $q->where(fn ($names) => $names->where('organizations.name', 'like', '%'.$keyword.'%')->orWhere('clinics.name', 'like', '%'.$keyword.'%'));
            })
            ->when($data['event_type'] ?? null, fn ($q, $v) => $q->where('events.event_type', $v))
            ->when($data['from'] ?? null, fn ($q, $v) => $q->where('events.created_at', '>=', $v))
            ->when($data['to'] ?? null, fn ($q, $v) => $q->where('events.created_at', '<=', $v))
            ->orderByDesc('events.id')->paginate($data['size'] ?? 20);
        // Historical events may contain serialized models; return only subscription fields.
        $allowed = ['edition_id', 'plan_version_id', 'feature_codes', 'max_clinics', 'starts_at', 'expires_at', 'status', 'source',
            'service_status', 'service_lock_reason', 'grant_id', 'feature_id', 'feature_code', 'revoked_at',
            'plan_id', 'version', 'name', 'description', 'price_cents', 'duration_months', 'edition_code', 'trial_months'];
        $items->setCollection($items->getCollection()->map(function ($event) use ($allowed) {
            foreach (['before_snapshot', 'after_snapshot'] as $key) {
                $event->$key = array_intersect_key(json_decode($event->$key ?? '{}', true) ?? [], array_flip($allowed));
            }

            return $event;
        }));

        return $this->paginateData($items);
    }

    public function reminder(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500', 'not_regex:/^\s*$/u']]);
        Organization::findOrFail($id);
        DB::transaction(fn () => $this->service->event($id, $request->user('sanctum')->id, 'reminder_record', null, [], $data['reason']));

        return $this->success('跟进记录已保存（不会自动发送短信或消息）');
    }
}
