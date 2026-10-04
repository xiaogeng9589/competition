<?php

namespace App\Services\Workspace;

use App\Models\Clinic\ClinicInfo;
use App\Models\Organization\ClinicEdition;
use App\Models\Organization\ClinicRegistrationApplication;
use App\Models\Organization\Organization;
use App\Models\Organization\OrganizationMember;
use App\Models\Organization\OrganizationSubscription;
use App\Models\System\Permission;
use App\Models\System\Role;
use App\Models\System\RolePermission;
use App\Models\System\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicProvisioningService
{
    public function approve(ClinicRegistrationApplication $application, User $reviewer, ?string $remark = null, int $trialMonths = 1): Organization
    {
        return DB::transaction(function () use ($application, $reviewer, $remark, $trialMonths) {
            $application = ClinicRegistrationApplication::query()->lockForUpdate()->findOrFail($application->id);
            if ($application->status !== ClinicRegistrationApplication::PENDING) {
                throw ValidationException::withMessages(['application' => ['该申请已完成审核']]);
            }

            $user = User::query()->withTrashed()->lockForUpdate()->findOrFail($application->user_id);
            $organization = Organization::query()->create([
                'name' => $application->clinic_name.'总部',
                'owner_user_id' => $user->id,
                'max_clinics' => 1,
                'status' => 1,
            ]);
            $clinic = ClinicInfo::query()->create([
                'organization_id' => $organization->id,
                'name' => $application->clinic_name,
                'clinic_code' => ClinicInfo::generateClinicCode(),
                'address' => $application->clinic_address,
                'phone' => $application->clinic_phone,
                'principal_id' => $user->id,
                'principal_name' => $user->real_name,
                'principal_phone' => $user->phone,
                'status' => ClinicInfo::STATUS_DRAFT,
            ]);
            $organization->update(['primary_clinic_id' => $clinic->id]);

            $soloEdition = ClinicEdition::query()->where('code', ClinicEdition::SOLO)->where('status', 1)->firstOrFail();
            OrganizationSubscription::query()->create([
                'organization_id' => $organization->id,
                'edition_id' => $soloEdition->id,
                'feature_codes' => $soloEdition->features->where('status', 1)->where('workspace_type', '!=', 'platform')->pluck('code')->all(),
                'max_clinics' => 1,
                'starts_at' => now(),
                'expires_at' => now()->addMonthsNoOverflow($trialMonths),
                'status' => 1,
                'source' => 'trial',
                'granted_by' => $reviewer->id,
            ]);

            DB::table('platform_subscription_events')->insert([
                'organization_id' => $organization->id,
                'actor_id' => $reviewer->id,
                'event_type' => 'trial_granted',
                'source_type' => 'application',
                'source_id' => $application->id,
                'before_snapshot' => null,
                'after_snapshot' => json_encode([
                    'edition_code' => ClinicEdition::SOLO,
                    'trial_months' => $trialMonths,
                    'expires_at' => now()->addMonthsNoOverflow($trialMonths)->toDateTimeString(),
                ], JSON_UNESCAPED_UNICODE),
                'reason' => $remark,
                'created_at' => now(),
            ]);

            $ownerRole = $this->organizationRole($organization->id, 'ORG_OWNER', '负责人');
            $this->organizationRole($organization->id, 'ORG_ADMIN', '管理员');
            OrganizationMember::query()->create([
                'organization_id' => $organization->id,
                'user_id' => $user->id,
                'role_id' => $ownerRole->id,
                'role_code' => 'ORG_OWNER',
                'status' => 1,
            ]);

            $doctorRole = Role::query()->where('scope_type', 'clinic')->where('code', 'DOCTOR')->whereNull('clinic_id')->where('status', 1)->firstOrFail();
            DB::table('user_clinics')->insert([
                'user_id' => $user->id,
                'clinic_id' => $clinic->id,
                'role_id' => $doctorRole->id,
                'is_primary' => 1,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $user->update(['status' => 1]);
            app(SoleDoctorOwnershipService::class)->syncClinic((int) $clinic->id);
            $application->update([
                'status' => ClinicRegistrationApplication::APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_remark' => $remark,
            ]);

            return $organization->load(['owner', 'primaryClinic', 'subscription.edition']);
        });
    }

    public function reject(ClinicRegistrationApplication $application, User $reviewer, ?string $remark): ClinicRegistrationApplication
    {
        if (! $remark) {
            throw ValidationException::withMessages(['remark' => ['驳回申请时必须填写原因']]);
        }

        $application->update([
            'status' => ClinicRegistrationApplication::REJECTED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_remark' => $remark,
        ]);

        return $application->fresh(['user:id,username,real_name,phone,status']);
    }

    private function organizationRole(int $organizationId, string $code, string $name): Role
    {
        $role = Role::query()->create([
            'name' => $name,
            'code' => $code,
            'scope_type' => 'organization',
            'organization_id' => $organizationId,
            'clinic_id' => null,
            'description' => $name.'固定管理身份',
            'is_system' => true,
            'is_assignable' => false,
            'status' => 1,
        ]);
        $permissionIds = Permission::query()->whereIn('workspace_type', ['organization', 'both'])->where('status', 1)->pluck('id');
        foreach ($permissionIds as $permissionId) {
            RolePermission::query()->create(['role_id' => $role->id, 'perm_id' => $permissionId]);
        }

        return $role;
    }
}
