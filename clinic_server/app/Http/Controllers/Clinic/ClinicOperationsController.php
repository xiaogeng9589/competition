<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ClinicOperationsController extends Controller
{
    public function __invoke(Request $request, WorkspaceContext $context): JsonResponse
    {
        abort_unless($context->isClinic() && in_array($context->roleCode, ['ADMIN', 'DOCTOR_ADMIN'], true), 403);
        $filters = $request->validate([
            'page' => 'sometimes|integer|min:1',
            'type' => 'nullable|in:post,put,patch,delete,update',
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        // 中间件也会记录失败的请求，记录只表明发起过操作。
        $query = DB::table('operation_logs as l')
            ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->whereNull('l.deleted_at')
            ->where('l.workspace_type', 'clinic')
            ->where('l.clinic_id', $context->clinicId)
            ->where('l.workspace_id', $context->id)
            ->whereIn('l.type', ['post', 'put', 'patch', 'delete', 'update'])
            ->select('l.id', 'l.operation_time', 'l.description', 'l.type', 'u.real_name as operator');
        if (! empty($filters['type'])) {
            $query->where('l.type', $filters['type']);
        }
        if (! empty($filters['date'])) {
            $query->whereDate('l.operation_time', $filters['date']);
        }

        return $this->paginateData($query->orderByDesc('l.id')->paginate(15));
    }
}
