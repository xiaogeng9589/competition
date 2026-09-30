<?php

namespace App\Models\Organization;

use App\Models\BaseModel;
use App\Models\System\Role;
use App\Models\System\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationMember extends BaseModel
{
    use SoftDeletes;

    protected $fillable = ['organization_id', 'user_id', 'role_id', 'role_code', 'status'];

    protected $casts = ['organization_id' => 'integer', 'user_id' => 'integer', 'role_id' => 'integer', 'status' => 'integer'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class)->withTrashed();
    }
}
