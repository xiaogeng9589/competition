<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Organization\ClinicRegistrationApplication;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationSubscription;
use App\Models\Platform\PlatformAnnouncement;
use App\Models\Platform\PlatformInvoice;
use App\Models\Platform\PlatformOrder;
use App\Models\Platform\PlatformPlan;
use App\Models\Platform\PlatformRefund;
use App\Models\Platform\PlatformSupportMessage;
use App\Models\Platform\PlatformSupportTicket;
use App\Models\Platform\PlatformUpgradeRequest;
use App\Services\Platform\CommercialService;
use App\Services\Platform\NuoNuoInvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;

class PlatformCommercialController extends Controller
{
    public function __construct(
        private readonly CommercialService $commercial,
        private readonly NuoNuoInvoiceService $nuonuo,
    ) {}

    public function dashboard(): JsonResponse
    {
        $now = now();

        return $this->success('获取平台概览成功', [
            'organizations' => [
                'total' => Organization::query()->count(),
                'active' => Organization::query()->where('service_status', 'active')->count(),
                'read_only' => Organization::query()->where('service_status', 'read_only')->count(),
                'expiring_30_days' => OrganizationSubscription::query()
                    ->whereBetween('expires_at', [$now, $now->copy()->addDays(30)])->count(),
            ],
            'pending' => [
                'applications' => ClinicRegistrationApplication::query()->where('status', 0)->count(),
                'upgrades' => PlatformUpgradeRequest::query()->where('status', 'pending')->count(),
                'orders' => PlatformOrder::query()->where('status', 'pending')->count(),
                'tickets' => PlatformSupportTicket::query()->whereIn('status', ['open', 'processing'])->count(),
                'invoices' => DB::table('platform_invoices')->whereIn('status', ['pending', 'issuing'])->whereNull('deleted_at')->count(),
            ],
        ]);
    }

    public function plans(): JsonResponse
    {
        return $this->success('获取套餐列表成功', [
            'list' => PlatformPlan::query()->with('edition:id,code,name,default_max_clinics')->orderBy('id')->get(),
        ]);
    }

    public function updatePlan(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'annual_price_cents' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'integer', 'in:0,1'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $plan = PlatformPlan::query()->findOrFail($id);
        $version = $plan->versions()->orderByDesc('version')->firstOrFail();
        $plan = app(\App\Services\Platform\SubscriptionManagementService::class)->publishPlan($id, [
            'name' => $validated['name'], 'price_cents' => $validated['annual_price_cents'], 'status' => $validated['status'],
            'description' => $version->description, 'duration_months' => $version->duration_months,
            'feature_codes' => $version->feature_codes, 'reason' => $validated['reason'],
        ], $request->user('sanctum')->id);

        return $this->success('套餐已更新', ['plan' => $plan->fresh('edition:id,code,name,default_max_clinics')]);
    }

    public function upgradeRequests(Request $request): JsonResponse
    {
        $items = PlatformUpgradeRequest::query()
            ->with(['organization:id,name', 'requester:id,real_name,phone', 'fromEdition:id,code,name', 'toEdition:id,code,name', 'order.payment'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderByDesc('id')->paginate((int) $request->input('size', 20));

        return $this->paginateData($items, '获取升级申请成功');
    }

    public function reviewUpgrade(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);
        $upgrade = PlatformUpgradeRequest::query()->findOrFail($id);
        if ($validated['action'] === 'reject') {
            $upgrade->update([
                'status' => 'rejected', 'reviewed_by' => $request->user('sanctum')->id,
                'reviewed_at' => now(), 'review_remark' => $validated['remark'] ?? null,
            ]);

            return $this->success('升级申请已驳回', ['upgrade_request' => $upgrade->fresh()]);
        }

        $order = $this->commercial->approveUpgrade($upgrade, $request->user('sanctum'), $validated['remark'] ?? null);

        return $this->success('升级申请已通过，等待客户支付', ['order' => $order]);
    }

    public function orders(Request $request): JsonResponse
    {
        $items = PlatformOrder::query()
            ->with(['organization:id,name', 'plan:id,name,code', 'payment', 'invoice'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderByDesc('id')->paginate((int) $request->input('size', 20));

        return $this->paginateData($items, '获取平台订单成功');
    }

    public function refunds(Request $request): JsonResponse
    {
        $items = PlatformRefund::query()->with(['order.organization:id,name', 'requester:id,real_name'])
            ->orderByDesc('id')->paginate((int) $request->input('size', 20));

        return $this->paginateData($items, '获取退款列表成功');
    }

    public function refund(Request $request, int $orderId): JsonResponse
    {
        $validated = $request->validate([
            'amount_cents' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $order = PlatformOrder::query()->with('payment')->findOrFail($orderId);
        $refund = $this->commercial->refund(
            $order,
            $request->user('sanctum'),
            $validated['amount_cents'],
            $validated['reason'],
        );

        return $this->created('退款申请已提交微信支付', ['refund' => $refund]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $items = PlatformInvoice::query()->with(['organization:id,name', 'order:id,order_no'])
            ->orderByDesc('id')->paginate((int) $request->input('size', 20));

        return $this->paginateData($items, '获取发票列表成功');
    }

    public function issueInvoice(int $id): JsonResponse
    {
        $invoice = PlatformInvoice::query()->with('order')->findOrFail($id);
        if (! in_array($invoice->status, ['pending', 'failed'], true)) {
            return $this->error('当前发票状态不可重复开具', [], 422, 422);
        }
        $invoice->update(['status' => 'issuing', 'error_message' => null]);
        try {
            $result = $this->nuonuo->issue($invoice);
            $invoice->update(['provider_invoice_id' => $result['provider_invoice_id']]);
        } catch (\Throwable $exception) {
            $invoice->update(['status' => 'failed', 'error_message' => mb_substr($exception->getMessage(), 0, 500)]);
            throw $exception;
        }

        return $this->success('发票已提交诺诺开票', ['invoice' => $invoice->fresh()]);
    }

    public function coupons(Request $request): JsonResponse
    {
        return $this->success('获取优惠券列表成功', [
            'list' => DB::table('platform_coupons')->whereNull('deleted_at')->orderByDesc('id')->get(),
        ]);
    }

    public function storeCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:50', 'unique:platform_coupons,code'],
            'name' => ['required', 'string', 'max:100'],
            'discount_type' => ['required', 'in:fixed,percent'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'status' => ['required', 'integer', 'in:0,1'],
        ]);
        $id = DB::table('platform_coupons')->insertGetId([...$validated, 'used_count' => 0, 'created_at' => now(), 'updated_at' => now()]);

        return $this->created('优惠券已创建', ['id' => $id]);
    }

    public function customerNotes(Request $request, int $organizationId): JsonResponse
    {
        return $this->success('获取客户跟进记录成功', [
            'list' => DB::table('platform_customer_notes as notes')
                ->leftJoin('users', 'users.id', '=', 'notes.created_by')
                ->where('notes.organization_id', $organizationId)
                ->whereNull('notes.deleted_at')
                ->select(['notes.*', 'users.real_name as creator_name'])
                ->orderByDesc('notes.id')
                ->get(),
        ]);
    }

    public function storeCustomerNote(Request $request, int $organizationId): JsonResponse
    {
        $validated = $request->validate([
            'stage' => ['required', 'string', 'max:30'],
            'content' => ['required', 'string', 'max:5000'],
            'next_contact_at' => ['nullable', 'date'],
        ]);
        $id = DB::table('platform_customer_notes')->insertGetId([
            ...$validated, 'organization_id' => $organizationId,
            'created_by' => $request->user('sanctum')->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $this->created('客户跟进记录已保存', ['id' => $id]);
    }

    public function tickets(Request $request): JsonResponse
    {
        $items = PlatformSupportTicket::query()->with(['organization:id,name', 'creator:id,real_name,phone'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderByDesc('id')->paginate((int) $request->input('size', 20));

        return $this->paginateData($items, '获取客户工单成功');
    }

    public function ticket(int $id): JsonResponse
    {
        $ticket = PlatformSupportTicket::query()->with([
            'organization:id,name', 'creator:id,real_name,phone', 'messages.user:id,real_name',
        ])->findOrFail($id);

        return $this->success('获取工单详情成功', ['ticket' => $ticket]);
    }

    public function replyTicket(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
            'status' => ['nullable', 'in:open,processing,resolved,closed'],
        ]);
        $ticket = PlatformSupportTicket::query()->findOrFail($id);
        $message = PlatformSupportMessage::query()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user('sanctum')->id,
            'content' => $validated['content'],
        ]);
        $status = $validated['status'] ?? 'processing';
        $ticket->update([
            'assigned_to' => $request->user('sanctum')->id,
            'status' => $status,
            'resolved_at' => $status === 'resolved' ? now() : null,
        ]);

        return $this->success('工单回复成功', ['message' => $message]);
    }

    public function announcements(): JsonResponse
    {
        return $this->success('获取平台公告成功', [
            'list' => PlatformAnnouncement::query()->orderByDesc('id')->get(),
        ]);
    }

    public function storeAnnouncement(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:20000'],
            'audience_type' => ['required', 'in:all,edition,organization'],
            'audience_id' => ['nullable', 'integer', 'min:1'],
            'publish' => ['nullable', 'boolean'],
        ]);
        $published = (bool) ($validated['publish'] ?? false);
        $announcement = PlatformAnnouncement::query()->create([
            ...$validated,
            'status' => $published ? 'published' : 'draft',
            'published_by' => $published ? $request->user('sanctum')->id : null,
            'published_at' => $published ? now() : null,
        ]);

        return $this->created('平台公告已保存', ['announcement' => $announcement]);
    }

    public function audit(Request $request): JsonResponse
    {
        $items = DB::table('operation_logs as logs')
            ->leftJoin('users', 'users.id', '=', 'logs.user_id')
            ->where('logs.workspace_type', 'platform')
            ->whereNull('logs.deleted_at')
            ->select(['logs.*', 'users.username', 'users.real_name'])
            ->orderByDesc('logs.id')
            ->paginate((int) $request->input('size', 20));

        return $this->paginateData($items, '获取平台审计日志成功');
    }

    public function health(): JsonResponse
    {
        $database = true;
        $redis = true;
        try {
            DB::select('select 1');
        } catch (\Throwable) {
            $database = false;
        }
        try {
            Redis::connection()->ping();
        } catch (\Throwable) {
            $redis = false;
        }

        return $this->success('获取系统健康状态成功', [
            'application' => ['status' => 'ok', 'version' => config('app.version', 'development')],
            'database' => ['status' => $database ? 'ok' : 'error'],
            'redis' => ['status' => $redis ? 'ok' : 'error'],
            'queue' => ['failed_jobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0],
            'generated_at' => now()->toDateTimeString(),
        ]);
    }
}
