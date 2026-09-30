<?php

namespace App\Support\Workspace;

use App\Models\System\Permission;
use Illuminate\Support\Collection;

final class WorkspaceContext
{
    public const ORGANIZATION = 'organization';

    public const CLINIC = 'clinic';

    public const PLATFORM = 'platform';

    private ?Collection $permissions = null;

    public function __construct(
        public readonly string $type,
        public readonly int $id,
        public readonly ?int $organizationId,
        public readonly ?int $clinicId,
        public readonly ?int $roleId,
        public readonly string $roleCode,
        public readonly string $name,
        public readonly string $accessMode = 'read_write',
        public readonly ?string $lockReason = null,
        public readonly array $edition = [],
        public readonly array $enabledFeatures = [],
        public readonly array $enabledFeatureIds = [],
        public readonly bool $isSuperAdmin = false,
    ) {}

    public function isPlatform(): bool
    {
        return $this->type === self::PLATFORM;
    }

    public function isOrganization(): bool
    {
        return $this->type === self::ORGANIZATION;
    }

    public function isClinic(): bool
    {
        return $this->type === self::CLINIC;
    }

    public function permissionModels(): Collection
    {
        if ($this->permissions !== null) {
            return $this->permissions;
        }

        if (! $this->roleId && ! $this->isSuperAdmin) {
            return $this->permissions = collect();
        }

        $query = Permission::query()
            ->select('permissions.*')
            ->whereNull('permissions.deleted_at')
            ->where('permissions.status', 1)
            ->whereIn('permissions.workspace_type', [$this->type, 'both']);

        if (! $this->isPlatform()) {
            $query->where(fn ($featureQuery) => $featureQuery
                ->whereNull('permissions.feature_id')
                ->orWhereIn('permissions.feature_id', $this->enabledFeatureIds));
        }

        if (! $this->isSuperAdmin) {
            $query->join('role_permissions', 'role_permissions.perm_id', '=', 'permissions.id')
                ->where('role_permissions.role_id', $this->roleId)
                ->whereNull('role_permissions.deleted_at');
        }

        return $this->permissions = $query->distinct()->get();
    }

    public function permissionCodes(?int $type = null): array
    {
        return $this->permissionModels()
            ->when($type !== null, fn (Collection $items) => $items->where('type', $type))
            ->pluck('code')->unique()->values()->all();
    }

    public function hasAnyPermission(array $codes): bool
    {
        return count(array_intersect($codes, $this->permissionCodes())) > 0;
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'id' => $this->id,
            'organization_id' => $this->organizationId,
            'clinic_id' => $this->clinicId,
            'name' => $this->name,
            'access_mode' => $this->accessMode,
            'lock_reason' => $this->lockReason,
        ];
    }
}
