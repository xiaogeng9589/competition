<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\Organization\ClinicEdition;
use App\Models\Organization\OrganizationSubscription;
use App\Models\Platform\PlatformAnnouncement;
use App\Models\Platform\PlatformInvoice;
use App\Models\Platform\PlatformInvoiceProfile;
use App\Models\Platform\PlatformOrder;
use App\Models\Platform\PlatformPlan;
use App\Models\Platform\PlatformSupportMessage;
use App\Models\Platform\PlatformSupportTicket;
use App\Models\Platform\PlatformUpgradeRequest;
use App\Services\Platform\CommercialService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommercialController extends Controller
{
    public function __construct(private readonly CommercialService $commercial) {}

    public function overview(Request $request): JsonResponse
    {
        $organizationId = $this->organizationId($request);
        $subscription = OrganizationSubscription::query()->with('edition:id,code,name')
            ->where('organization_id', $organizationId)->firstOrFail();

        return $this->success('获取版本与服务成功', [
            'subscription' => $subscription,
            'plans' => PlatformPlan::query()->with('edition:id,code,name,default_max_clinics')->where('status', 1)->orderBy('id')->get(),
            'pending_upgrade' => PlatformUpgradeRequest::query()->with('toEdition:id,code,name')
                ->where('organization_id', $organizationId)->whereIn('status', ['pending', 'approved'])->latest('id')->first(),
        ]);
    }

    public function requestUpgrade(Request $request): JsonResponse
    {
        $organizationId = $this->organizationId($request);
        $target = ClinicEdition::query()->where('code', ClinicEdition::MULTI_CLINIC)->where('status', 1)->firstOrFail();
        $subscription = OrganizationSubscription::query()->where('organization_id', $organizationId)->firstOrFail();
        if ((int) $subscription->edition_id === (int) $target->id) {
            return $this->error('当前已经是多门店版', [], 422, 422);
        }
        if (PlatformUpgradeRequest::query()->where('organization_id', $organizationId)->whereIn('status', ['pending', 'approved'])->exists()) {
            return $this->error('已有待处理的升级申请', [], 422, 422);
        }
        $upgrade = PlatformUpgradeRequest::query()->create([
            'organization_id' => $organizationId,
            'requested_by' => $request->user('sanctum')->id,
            'from_edition_id' => $subscription->edition_id,
            'to_edition_id' => $target->id,
            'status' => 'pending',
        ]);

        return $this->created('升级申请已提交，等待平台审核', ['upgrade_request' => $upgrade]);
    }

    public function renew(Request $request): JsonResponse
    {
        $validated = $request->validate(['plan_id' => ['required', 'integer', 'exists:platform_plans,id']]);
        $plan = PlatformPlan::query()->findOrFail($validated['plan_id']);
        $order = $this->commercial->createRenewal($this->organizationId($request), $request->user('sanctum'), $plan);

        return $this->created('续费订单已创建', ['order' => $order]);
    }

    public function orders(Request $request): JsonResponse
    {
        $items = PlatformOrder::query()->with(['plan:id,name,code', 'payment', 'invoice'])
            ->where('organization_id', $this->organizationId($request))->orderByDesc('id')
            ->paginate((int) $request->input('size', 20));

        return $this->paginateData($items, '获取订单成功');
    }

    public function nativePay(Request $request, int $id): JsonResponse
    {
        $order = PlatformOrder::query()->where('organization_id', $this->organizationId($request))->findOrFail($id);
        $payment = $this->commercial->nativePayment($order);

        return $this->success('获取微信支付二维码成功', [
            'order_id' => $order->id,
            'status' => $payment->status,
            'code_url' => $payment->code_url,
            'expires_at' => $order->payment_expires_at,
        ]);
    }

    public function tickets(Request $request): JsonResponse
    {
        $items = PlatformSupportTicket::query()->where('organization_id', $this->organizationId($request))
            ->orderByDesc('id')->paginate((int) $request->input('size', 20));

        return $this->paginateData($items, '获取工单成功');
    }

    public function createTicket(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:5000'],
            'category' => ['nullable', 'in:technical,billing,invoice,account'],
            'priority' => ['nullable', 'in:low,normal,high'],
            'diagnostic' => ['nullable', 'array'],
        ]);
        $ticket = DB::transaction(function () use ($request, $validated) {
            $ticket = PlatformSupportTicket::query()->create([
                'ticket_no' => 'TK'.now()->format('YmdHis').strtoupper(bin2hex(random_bytes(3))),
                'organization_id' => $this->organizationId($request),
                'created_by' => $request->user('sanctum')->id,
                'subject' => $validated['subject'],
                'category' => $validated['category'] ?? 'technical',
                'priority' => $validated['priority'] ?? 'normal',
                'status' => 'open',
            ]);
            PlatformSupportMessage::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $request->user('sanctum')->id,
                'content' => $validated['content'],
                'diagnostic_snapshot' => $this->sanitizeDiagnostic($validated['diagnostic'] ?? []),
            ]);

            return $ticket;
        });

        return $this->created('工单已提交', ['ticket' => $ticket]);
    }

    public function announcements(Request $request): JsonResponse
    {
        $organizationId = $this->organizationId($request);
        $subscription = OrganizationSubscription::query()->where('organization_id', $organizationId)->firstOrFail();
        $list = PlatformAnnouncement::query()->where('status', 'published')
            ->where(function ($query) use ($organizationId, $subscription) {
                $query->where('audience_type', 'all')
                    ->orWhere(fn ($item) => $item->where('audience_type', 'organization')->where('audience_id', $organizationId))
                    ->orWhere(fn ($item) => $item->where('audience_type', 'edition')->where('audience_id', $subscription->edition_id));
            })->orderByDesc('published_at')->get();

        return $this->success('获取平台公告成功', ['list' => $list]);
    }

    public function invoiceProfile(Request $request): JsonResponse
    {
        return $this->success('获取开票资料成功', [
            'profile' => PlatformInvoiceProfile::query()->where('organization_id', $this->organizationId($request))->first(),
        ]);
    }

    public function saveInvoiceProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'tax_no' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:300'],
            'phone' => ['nullable', 'string', 'max:30'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
        ]);
        $profile = PlatformInvoiceProfile::withTrashed()->updateOrCreate(
            ['organization_id' => $this->organizationId($request)],
            [...$validated, 'deleted_at' => null],
        );

        return $this->success('开票资料已保存', ['profile' => $profile]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $items = PlatformInvoice::query()->with('order:id,order_no')
            ->where('organization_id', $this->organizationId($request))
            ->orderByDesc('id')->paginate((int) $request->input('size', 20));

        return $this->paginateData($items, '获取发票列表成功');
    }

    public function requestInvoice(Request $request, int $orderId): JsonResponse
    {
        $organizationId = $this->organizationId($request);
        $order = PlatformOrder::query()->where('organization_id', $organizationId)->findOrFail($orderId);
        if ($order->status !== 'paid') {
            return $this->error('只有已支付订单可以申请发票', [], 422, 422);
        }
        $profile = PlatformInvoiceProfile::query()->where('organization_id', $organizationId)->firstOrFail();
        $invoice = PlatformInvoice::query()->firstOrCreate(['order_id' => $order->id], [
            'organization_id' => $organizationId,
            'requested_by' => $request->user('sanctum')->id,
            'provider' => 'nuonuo',
            'status' => 'pending',
            'amount_cents' => $order->payable_amount_cents,
            'profile_snapshot' => $profile->toArray(),
        ]);

        return $this->created('开票申请已提交', ['invoice' => $invoice]);
    }

    private function organizationId(Request $request): int
    {
        $context = $request->attributes->get('workspace_context');
        abort_unless($context instanceof WorkspaceContext && $context->organizationId, 403);

        return $context->organizationId;
    }

    private function sanitizeDiagnostic(array $diagnostic): array
    {
        return collect($diagnostic)->only([
            'app_version', 'browser', 'browser_version', 'operating_system',
            'request_id', 'error_code', 'current_route', 'occurred_at',
        ])->map(fn ($value) => is_scalar($value) ? mb_substr((string) $value, 0, 500) : null)
            ->filter(fn ($value) => $value !== null)->all();
    }
}
