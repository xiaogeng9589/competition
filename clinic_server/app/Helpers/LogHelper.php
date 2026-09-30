<?php

namespace App\Helpers;

use App\Models\System\OperationLog;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\Request;

class LogHelper
{
    public static function logOperation(Request $request, string $type, string $description, string $permCode): OperationLog
    {
        $user = $request->user('sanctum');
        $context = $request->attributes->get('workspace_context');

        return OperationLog::create([
            'user_id' => $user->id,
            'clinic_id' => $context instanceof WorkspaceContext ? $context->clinicId : $user->clinic_id,
            'workspace_type' => $context instanceof WorkspaceContext ? $context->type : null,
            'workspace_id' => $context instanceof WorkspaceContext ? $context->id : null,
            'organization_id' => $context instanceof WorkspaceContext ? $context->organizationId : null,
            'context_role_code' => $context instanceof WorkspaceContext ? $context->roleCode : null,
            'type' => $type,
            'perm_code' => $permCode,
            'description' => $description,
            'ip' => $request->ip(),
            'operation_time' => now(),
        ]);
    }
}
