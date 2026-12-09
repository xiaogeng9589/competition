<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewClinicApplicationRequest;
use App\Models\Organization\ClinicRegistrationApplication;
use App\Services\Workspace\ClinicProvisioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicApplicationController extends Controller
{
    public function __construct(private readonly ClinicProvisioningService $provisioning) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'keyword' => ['nullable', 'string', 'max:100'],
            'size' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $applications = ClinicRegistrationApplication::query()
            ->select(['id', 'user_id', 'clinic_name', 'clinic_phone', 'clinic_address', 'status', 'reviewed_by', 'reviewed_at', 'review_remark', 'created_at'])
            ->with(['user:id,username,real_name,phone,status', 'reviewer:id,real_name'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', (int) $request->input('status')))
            ->when($request->filled('keyword'), function ($query) use ($request) {
                $kw = '%'.$request->string('keyword')->trim().'%';

                return $query->where(fn ($q) => $q->where('clinic_name', 'like', $kw)
                    ->orWhere('clinic_address', 'like', $kw)
                    ->orWhereHas('user', fn ($u) => $u->where('real_name', 'like', $kw)));
            })
            ->orderByDesc('id')
            ->paginate((int) $request->input('size', 20));
        $applications->getCollection()->each(fn ($application) => $this->maskContact($application));

        return $this->paginateData($applications, '获取诊所申请列表成功');
    }

    public function approve(ReviewClinicApplicationRequest $request, int $id): JsonResponse
    {
        $application = ClinicRegistrationApplication::query()->findOrFail($id);
        $validated = $request->validated();
        $organization = $this->provisioning->approve(
            $application,
            $request->user('sanctum'),
            $validated['remark'] ?? null,
            (int) ($validated['trial_months'] ?? 1),
        );

        return $this->success('诊所申请审核通过', ['organization' => app(\App\Services\Platform\SubscriptionManagementService::class)->organizationRow($organization)]);
    }

    public function reject(ReviewClinicApplicationRequest $request, int $id): JsonResponse
    {
        $application = ClinicRegistrationApplication::query()->findOrFail($id);
        $application = $this->provisioning->reject($application, $request->user('sanctum'), $request->validated()['remark'] ?? null);
        $this->maskContact($application);

        return $this->success('诊所申请已驳回', ['application' => $application]);
    }

    private function maskContact(ClinicRegistrationApplication $application): void
    {
        if ($application->clinic_phone) {
            $application->clinic_phone = substr($application->clinic_phone, 0, 3).'****'.substr($application->clinic_phone, -4);
        }
        if ($application->user?->phone) {
            $application->user->phone = substr($application->user->phone, 0, 3).'****'.substr($application->user->phone, -4);
        }
    }
}
