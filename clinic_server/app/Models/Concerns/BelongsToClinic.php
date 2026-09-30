<?php

namespace App\Models\Concerns;

use App\Support\Workspace\WorkspaceContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToClinic
{
    public static function bootBelongsToClinic(): void
    {
        static::addGlobalScope('workspace_clinic', function (Builder $builder) {
            if (! app()->bound(WorkspaceContext::class)) {
                return;
            }

            $context = app(WorkspaceContext::class);
            if ($context->isClinic()) {
                $builder->where($builder->getModel()->qualifyColumn('clinic_id'), $context->clinicId);
            } else {
                // Headquarters may only use dedicated aggregate services, never clinical models.
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function (Model $model) {
            if (app()->bound(WorkspaceContext::class) && app(WorkspaceContext::class)->isClinic()) {
                $model->setAttribute('clinic_id', app(WorkspaceContext::class)->clinicId);
            }
        });
    }
}
