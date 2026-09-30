<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Clinic\EmployeeTempSchedule;
use App\Models\Clinic\EmployeeWeekSchedule;
use App\Services\EmployeeScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Workspace\WorkspaceService;
use App\Support\Workspace\WorkspaceContext;

class EmployeeScheduleController extends Controller
{
    public function __construct(private readonly EmployeeScheduleService $scheduleService)
    {
    }

    private function getClinicIdForView(Request $request): int
    {
        $context = app(WorkspaceContext::class);
        if ($context->isClinic()) {
            $clinicId = (int) $context->clinicId;
            $requestedId = (int) $request->input('clinic_id', $clinicId);
            abort_unless($requestedId === $clinicId, 403, '无权访问其他诊所排班');
            return $clinicId;
        }

        abort_unless($context->isOrganization(), 403, '无权访问排班');
        $clinicId = (int) $request->input('clinic_id', 0);
        if ($clinicId <= 0) {
            $clinicIds = DB::table('clinic_infos')->where('organization_id', $context->organizationId)
                ->whereNull('deleted_at')->pluck('id');
            if ($clinicIds->count() !== 1) {
                abort(response()->json(['code' => 42210, 'msg' => '请选择诊所', 'data' => null], 422));
            }
            $clinicId = (int) $clinicIds->first();
        }
        app(WorkspaceService::class)->assertClinicBelongsToOrganization($clinicId, $context->organizationId);
        return $clinicId;
    }

    private function organizationClinicId(Request $request): int
    {
        $context = app(WorkspaceContext::class);
        if ($context->isClinic()) {
            abort_unless(
                in_array($context->roleCode, ['ADMIN', 'DOCTOR_ADMIN'], true) || $context->hasAnyPermission(['EMPLOYEE_SCHEDULE']),
                403,
                '仅诊所管理员可以管理排班'
            );
            $clinicId = (int) $context->clinicId;
            $requestedId = (int) $request->input('clinic_id', $clinicId);
            abort_unless($requestedId === $clinicId, 403, '无权访问其他诊所排班');
            return $clinicId;
        }
        abort_unless($context->isOrganization() && $context->hasAnyPermission(['EMPLOYEE_SCHEDULE']), 403, '无权管理排班');
        $clinicId = (int) $request->input('clinic_id', 0);
        if ($clinicId <= 0) {
            $clinicIds = DB::table('clinic_infos')->where('organization_id', $context->organizationId)
                ->whereNull('deleted_at')->pluck('id');
            if ($clinicIds->count() !== 1) {
                abort(response()->json(['code' => 42210, 'msg' => '请选择诊所', 'data' => null], 422));
            }
            $clinicId = (int) $clinicIds->first();
        }
        app(WorkspaceService::class)->assertClinicBelongsToOrganization($clinicId, $context->organizationId);
        return $clinicId;
    }

    public function doctors(Request $request)
    {
        $clinicId = $this->getClinicIdForView($request);
        $list = DB::table('user_clinics as membership')
            ->join('users as user', 'user.id', '=', 'membership.user_id')
            ->join('roles as role', 'role.id', '=', 'membership.role_id')
            ->where('membership.clinic_id', $clinicId)
            ->where('membership.status', 1)
            ->whereNull('membership.deleted_at')
            ->whereNull('user.deleted_at')
            ->where('role.code', 'like', 'DOCTOR%')
            ->select('user.id', 'user.real_name', 'user.username')
            ->orderBy('user.id')
            ->get();
        return $this->success('医生列表获取成功', ['list' => $list]);
    }

    private function assertDoctor(int $doctorId, int $clinicId): void
    {
        $exists = DB::table('user_clinics as membership')
            ->join('roles as role', 'role.id', '=', 'membership.role_id')
            ->where('membership.user_id', $doctorId)->where('membership.clinic_id', $clinicId)
            ->where('membership.status', 1)->whereNull('membership.deleted_at')
            ->where('role.code', 'like', 'DOCTOR%')->exists();
        if (! $exists) {
            abort(response()->json(['code' => 40312, 'msg' => '医生不属于目标诊所', 'data' => null], 403));
        }
    }

    private function assertDepartment(?int $departmentId, int $clinicId): void
    {
        if (! $departmentId) {
            return;
        }
        $exists = DB::table('clinic_departments')->where('id', $departmentId)->where('clinic_id', $clinicId)
            ->whereNull('deleted_at')->exists();
        if (! $exists) {
            abort(response()->json(['code' => 40312, 'msg' => '科室不属于目标诊所', 'data' => null], 403));
        }
    }

    public function weekly(Request $request)
    {
        $validated = $request->validate([
            'doctor_id' => 'required|integer|exists:users,id,deleted_at,NULL',
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
        ]);
        $clinicId = $this->getClinicIdForView($request);
        $this->assertDoctor((int) $validated['doctor_id'], $clinicId);

        $query = EmployeeWeekSchedule::with(['doctor:id,real_name,username', 'department:id,name'])
            ->where('doctor_id', $validated['doctor_id'])
            ->where('clinic_id', $clinicId)
            ->orderBy('weekday');

        return $this->success('固定周排班获取成功', [
            'list' => $query->get()->toArray()
        ]);
    }

    public function saveWeekly(Request $request)
    {
        $validated = $request->validate([
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
            'doctor_id' => 'required|integer|exists:users,id,deleted_at,NULL',
            'dept_id' => 'nullable|integer|exists:clinic_departments,id,deleted_at,NULL',
            'items' => 'required|array|size:7',
            'items.*.weekday' => 'required|integer|between:1,7',
            'items.*.am_start' => 'nullable|date_format:H:i',
            'items.*.am_end' => 'nullable|date_format:H:i',
            'items.*.pm_start' => 'nullable|date_format:H:i',
            'items.*.pm_end' => 'nullable|date_format:H:i',
            'items.*.night_start' => 'nullable|date_format:H:i',
            'items.*.night_end' => 'nullable|date_format:H:i',
            'items.*.status' => 'required|integer|in:1,2',
            'items.*.remark' => 'nullable|string|max:255'
        ]);

        $clinicId = $this->organizationClinicId($request);
        $this->assertDoctor((int) $validated['doctor_id'], $clinicId);
        $this->assertDepartment(isset($validated['dept_id']) ? (int) $validated['dept_id'] : null, $clinicId);

        DB::transaction(function () use ($validated, $clinicId) {
            foreach ($validated['items'] as $item) {
                EmployeeWeekSchedule::updateOrCreate(
                    [
                        'clinic_id' => $clinicId,
                        'doctor_id' => $validated['doctor_id'],
                        'weekday' => $item['weekday']
                    ],
                    [
                        'dept_id' => $validated['dept_id'] ?? null,
                        'am_start' => $item['am_start'] ? $item['am_start'] . ':00' : null,
                        'am_end' => $item['am_end'] ? $item['am_end'] . ':00' : null,
                        'pm_start' => $item['pm_start'] ? $item['pm_start'] . ':00' : null,
                        'pm_end' => $item['pm_end'] ? $item['pm_end'] . ':00' : null,
                        'night_start' => $item['night_start'] ? $item['night_start'] . ':00' : null,
                        'night_end' => $item['night_end'] ? $item['night_end'] . ':00' : null,
                        'status' => $item['status'],
                        'remark' => $item['remark'] ?? null
                    ]
                );
            }
        });

        return $this->success('固定周排班保存成功');
    }

    public function tempList(Request $request)
    {
        $validated = $request->validate([
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
            'doctor_id' => 'nullable|integer|exists:users,id,deleted_at,NULL',
            'dept_id' => 'nullable|integer|exists:clinic_departments,id,deleted_at,NULL',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'page' => 'nullable|integer|min:1',
            'size' => 'nullable|integer|min:1|max:100'
        ]);
        $clinicId = $this->getClinicIdForView($request);
        if (! empty($validated['doctor_id'])) {
            $this->assertDoctor((int) $validated['doctor_id'], $clinicId);
        }
        $this->assertDepartment(isset($validated['dept_id']) ? (int) $validated['dept_id'] : null, $clinicId);

        $query = EmployeeTempSchedule::with(['doctor:id,real_name,username', 'department:id,name'])
            ->orderBy('schedule_date')
            ->orderBy('doctor_id')
            ->where('clinic_id', $clinicId);

        if (!empty($validated['doctor_id'])) {
            $query->where('doctor_id', $validated['doctor_id']);
        }

        if (!empty($validated['dept_id'])) {
            $query->where('dept_id', $validated['dept_id']);
        }

        if (!empty($validated['start_date'])) {
            $query->whereDate('schedule_date', '>=', $validated['start_date']);
        }

        if (!empty($validated['end_date'])) {
            $query->whereDate('schedule_date', '<=', $validated['end_date']);
        }

        $rows = $query->paginate($request->input('size', 20));

        return $this->paginateData($rows, '临时排班获取成功');
    }

    public function saveTemp(Request $request)
    {
        $validated = $request->validate([
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
            'id' => 'nullable|integer|exists:employee_temp_schedules,id,deleted_at,NULL',
            'doctor_id' => 'required|integer|exists:users,id,deleted_at,NULL',
            'dept_id' => 'nullable|integer|exists:clinic_departments,id,deleted_at,NULL',
            'schedule_date' => 'required|date',
            'am_start' => 'nullable|date_format:H:i',
            'am_end' => 'nullable|date_format:H:i',
            'pm_start' => 'nullable|date_format:H:i',
            'pm_end' => 'nullable|date_format:H:i',
            'night_start' => 'nullable|date_format:H:i',
            'night_end' => 'nullable|date_format:H:i',
            'status' => 'required|integer|in:1,3',
            'remark' => 'nullable|string|max:255'
        ]);

        $clinicId = $this->organizationClinicId($request);
        $this->assertDoctor((int) $validated['doctor_id'], $clinicId);
        $this->assertDepartment(isset($validated['dept_id']) ? (int) $validated['dept_id'] : null, $clinicId);

        $record = EmployeeTempSchedule::withTrashed()->updateOrCreate(
            [
                'clinic_id' => $clinicId,
                'doctor_id' => $validated['doctor_id'],
                'schedule_date' => $validated['schedule_date']
            ],
            [
                'deleted_at' => null,
                'dept_id' => $validated['dept_id'] ?? null,
                'am_start' => $validated['am_start'] ? $validated['am_start'] . ':00' : null,
                'am_end' => $validated['am_end'] ? $validated['am_end'] . ':00' : null,
                'pm_start' => $validated['pm_start'] ? $validated['pm_start'] . ':00' : null,
                'pm_end' => $validated['pm_end'] ? $validated['pm_end'] . ':00' : null,
                'night_start' => $validated['night_start'] ? $validated['night_start'] . ':00' : null,
                'night_end' => $validated['night_end'] ? $validated['night_end'] . ':00' : null,
                'status' => $validated['status'],
                'remark' => $validated['remark'] ?? null
            ]
        );

        return $this->success('临时排班保存成功', $record->toArray());
    }

    public function deleteTemp(Request $request, int $id)
    {
        $clinicId = $this->organizationClinicId($request);
        $record = EmployeeTempSchedule::query()->where('clinic_id', $clinicId)->find($id);

        if (!$record) {
            return $this->error('临时排班不存在', [], 404);
        }

        $record->delete();

        return $this->success('临时排班删除成功');
    }

    public function merged(Request $request)
    {
        $validated = $request->validate([
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
            'doctor_id' => 'nullable|integer|exists:users,id,deleted_at,NULL',
            'dept_id' => 'nullable|integer|exists:clinic_departments,id,deleted_at,NULL',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);
        $clinicId = $this->getClinicIdForView($request);
        if (! empty($validated['doctor_id'])) {
            $this->assertDoctor((int) $validated['doctor_id'], $clinicId);
        }
        $this->assertDepartment(isset($validated['dept_id']) ? (int) $validated['dept_id'] : null, $clinicId);

        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);

        if ($start->diffInDays($end) > 93) {
            return $this->error('查询日期范围不能超过93天');
        }

        $weeklyQuery = EmployeeWeekSchedule::with(['doctor:id,real_name,username', 'department:id,name']);
        $tempQuery = EmployeeTempSchedule::with(['doctor:id,real_name,username', 'department:id,name'])
            ->whereBetween('schedule_date', [$start->toDateString(), $end->toDateString()]);
        $weeklyQuery->where('clinic_id', $clinicId);
        $tempQuery->where('clinic_id', $clinicId);

        if (!empty($validated['doctor_id'])) {
            $weeklyQuery->where('doctor_id', $validated['doctor_id']);
            $tempQuery->where('doctor_id', $validated['doctor_id']);
        }

        if (!empty($validated['dept_id'])) {
            $weeklyQuery->where('dept_id', $validated['dept_id']);
            $tempQuery->where('dept_id', $validated['dept_id']);
        }

        $weekly = $weeklyQuery->get()->groupBy(fn($row) => $row->doctor_id . '_' . $row->weekday);
        $temp = $tempQuery->get()->keyBy(fn($row) => $row->doctor_id . '_' . Carbon::parse($row->schedule_date)->toDateString());

        $doctorIds = array_values(array_unique(array_merge(
            $weekly->map(fn($group) => $group->first()->doctor_id)->toArray(),
            $temp->map(fn($row) => $row->doctor_id)->toArray()
        )));

        $list = [];
        foreach ($doctorIds as $doctorId) {
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $date = $cursor->toDateString();
                $tempKey = $doctorId . '_' . $date;

                if ($temp->has($tempKey)) {
                    $row = $temp->get($tempKey);
                    $list[] = [
                        'id' => $row->id,
                        'source' => 'temporary',
                        'doctor_id' => $row->doctor_id,
                        'doctor_name' => $row->doctor?->real_name ?: $row->doctor?->username,
                        'dept_id' => $row->dept_id,
                        'dept_name' => $row->department?->name,
                        'date' => $date,
                        'weekday' => $cursor->dayOfWeekIso,
                        'am_start' => $row->am_start,
                        'am_end' => $row->am_end,
                        'pm_start' => $row->pm_start,
                        'pm_end' => $row->pm_end,
                        'night_start' => $row->night_start,
                        'night_end' => $row->night_end,
                        'status' => (int) $row->status,
                        'remark' => $row->remark
                    ];
                    $cursor->addDay();
                    continue;
                }

                $weekKey = $doctorId . '_' . $cursor->dayOfWeekIso;
                if ($weekly->has($weekKey)) {
                    $row = $weekly->get($weekKey)->first();
                    $list[] = [
                        'id' => $row->id,
                        'source' => 'weekly',
                        'doctor_id' => $row->doctor_id,
                        'doctor_name' => $row->doctor?->real_name ?: $row->doctor?->username,
                        'dept_id' => $row->dept_id,
                        'dept_name' => $row->department?->name,
                        'date' => $date,
                        'weekday' => $cursor->dayOfWeekIso,
                        'am_start' => $row->am_start,
                        'am_end' => $row->am_end,
                        'pm_start' => $row->pm_start,
                        'pm_end' => $row->pm_end,
                        'night_start' => $row->night_start,
                        'night_end' => $row->night_end,
                        'status' => (int) $row->status,
                        'remark' => $row->remark
                    ];
                }

                $cursor->addDay();
            }
        }

        return $this->success('排班记录获取成功', [
            'list' => $list
        ]);
    }

    public function copyLastWeek(Request $request)
    {
        $validated = $request->validate([
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
            'doctor_id' => 'required|integer|exists:users,id,deleted_at,NULL',
            'week_start' => 'required|date'
        ]);
        $clinicId = $this->organizationClinicId($request);
        $this->assertDoctor((int) $validated['doctor_id'], $clinicId);

        $weekStart = Carbon::parse($validated['week_start'])->startOfWeek(Carbon::MONDAY);
        $lastWeekStart = $weekStart->copy()->subWeek();
        $lastWeekEnd = $weekStart->copy()->subDay();

        $rows = [];

        for ($i = 0; $i < 7; $i++) {
            $target = $weekStart->copy()->addDays($i);
            $sourceDate = $lastWeekStart->copy()->addDays($i);
            $merged = $this->scheduleService->getMergedScheduleForDate($clinicId, (int) $validated['doctor_id'], $sourceDate->toDateString());

            if (!$merged) {
                continue;
            }

            $rows[] = [
                'clinic_id' => $clinicId,
                'doctor_id' => (int) $validated['doctor_id'],
                'dept_id' => $merged['dept_id'] ?? null,
                'schedule_date' => $target->toDateString(),
                'am_start' => $merged['am_start'],
                'am_end' => $merged['am_end'],
                'pm_start' => $merged['pm_start'],
                'pm_end' => $merged['pm_end'],
                'night_start' => $merged['night_start'],
                'night_end' => $merged['night_end'],
                'status' => (int) $merged['status'] === 1 ? 1 : 3,
                'remark' => '复制上周(' . $sourceDate->toDateString() . ')',
                'deleted_at' => null,
                'updated_at' => now(),
                'created_at' => now()
            ];
        }

        if (!empty($rows)) {
            DB::table('employee_temp_schedules')->upsert(
                $rows,
                ['clinic_id', 'doctor_id', 'schedule_date'],
                ['deleted_at', 'dept_id', 'am_start', 'am_end', 'pm_start', 'pm_end', 'night_start', 'night_end', 'status', 'remark', 'updated_at']
            );
        }

        return $this->success('复制上周排班成功', [
            'count' => count($rows),
            'from' => $lastWeekStart->toDateString() . ' ~ ' . $lastWeekEnd->toDateString()
        ]);
    }

    public function batchSet(Request $request)
    {
        $validated = $request->validate([
            'clinic_id' => 'nullable|integer|exists:clinic_infos,id,deleted_at,NULL',
            'doctor_id' => 'required|integer|exists:users,id,deleted_at,NULL',
            'dept_id' => 'nullable|integer|exists:clinic_departments,id,deleted_at,NULL',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'weekdays' => 'nullable|array',
            'weekdays.*' => 'integer|between:1,7',
            'am_start' => 'nullable|date_format:H:i',
            'am_end' => 'nullable|date_format:H:i',
            'pm_start' => 'nullable|date_format:H:i',
            'pm_end' => 'nullable|date_format:H:i',
            'night_start' => 'nullable|date_format:H:i',
            'night_end' => 'nullable|date_format:H:i',
            'status' => 'required|integer|in:1,3',
            'remark' => 'nullable|string|max:255'
        ]);
        $clinicId = $this->organizationClinicId($request);
        $this->assertDoctor((int) $validated['doctor_id'], $clinicId);
        $this->assertDepartment(isset($validated['dept_id']) ? (int) $validated['dept_id'] : null, $clinicId);

        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);
        $weekdayFilter = collect($validated['weekdays'] ?? [1, 2, 3, 4, 5, 6, 7])->values()->all();

        $rows = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            if (in_array($cursor->dayOfWeekIso, $weekdayFilter)) {
                $rows[] = [
                    'clinic_id' => $clinicId,
                    'doctor_id' => (int) $validated['doctor_id'],
                    'dept_id' => $validated['dept_id'] ?? null,
                    'schedule_date' => $cursor->toDateString(),
                    'am_start' => !empty($validated['am_start']) ? $validated['am_start'] . ':00' : null,
                    'am_end' => !empty($validated['am_end']) ? $validated['am_end'] . ':00' : null,
                    'pm_start' => !empty($validated['pm_start']) ? $validated['pm_start'] . ':00' : null,
                    'pm_end' => !empty($validated['pm_end']) ? $validated['pm_end'] . ':00' : null,
                    'night_start' => !empty($validated['night_start']) ? $validated['night_start'] . ':00' : null,
                    'night_end' => !empty($validated['night_end']) ? $validated['night_end'] . ':00' : null,
                    'status' => (int) $validated['status'],
                    'remark' => $validated['remark'] ?? null,
                    'deleted_at' => null,
                    'updated_at' => now(),
                    'created_at' => now()
                ];
            }
            $cursor->addDay();
        }

        if (!empty($rows)) {
            DB::table('employee_temp_schedules')->upsert(
                $rows,
                ['clinic_id', 'doctor_id', 'schedule_date'],
                ['deleted_at', 'dept_id', 'am_start', 'am_end', 'pm_start', 'pm_end', 'night_start', 'night_end', 'status', 'remark', 'updated_at']
            );
        }

        return $this->success('批量排班成功', [
            'count' => count($rows)
        ]);
    }

    public function oneClickRest(Request $request)
    {
        $request->merge(['status' => 3]);
        return $this->batchSet($request);
    }

    /**
     * 我的排班 - 工作台用，自动取当前登录用户本月排班
     */
    public function mySchedule(Request $request)
    {
        $user = $request->user('sanctum');
        $clinicId = (int) app(WorkspaceContext::class)->clinicId;
        $doctorId = (int) $user->id;

        $validated = $request->validate([
            'year' => 'nullable|integer|min:2020|max:2099',
            'month' => 'nullable|integer|between:1,12'
        ]);

        $year = $validated['year'] ?? now()->year;
        $month = $validated['month'] ?? now()->month;
        $now = Carbon::create($year, $month, 1);
        $start = $now->copy()->startOfMonth()->toDateString();
        $end = $now->copy()->endOfMonth()->toDateString();

        $weekly = EmployeeWeekSchedule::with(['department:id,name'])
            ->where('clinic_id', $clinicId)
            ->where('doctor_id', $doctorId)
            ->get()
            ->keyBy('weekday');

        $temp = EmployeeTempSchedule::with(['department:id,name'])
            ->where('clinic_id', $clinicId)
            ->where('doctor_id', $doctorId)
            ->whereBetween('schedule_date', [$start, $end])
            ->get()
            ->keyBy(fn($row) => Carbon::parse($row->schedule_date)->toDateString());

        $list = [];
        $cursor = Carbon::parse($start);
        $endCursor = Carbon::parse($end);

        while ($cursor->lte($endCursor)) {
            $date = $cursor->toDateString();
            $weekday = $cursor->dayOfWeekIso;

            if ($temp->has($date)) {
                $row = $temp->get($date);
                $list[] = [
                    'date' => $date,
                    'weekday' => $weekday,
                    'am_start' => $row->am_start,
                    'am_end' => $row->am_end,
                    'pm_start' => $row->pm_start,
                    'pm_end' => $row->pm_end,
                    'night_start' => $row->night_start,
                    'night_end' => $row->night_end,
                    'status' => (int) $row->status,
                    'source' => 'temporary',
                    'remark' => $row->remark
                ];
            } elseif ($weekly->has($weekday)) {
                $row = $weekly->get($weekday);
                $list[] = [
                    'date' => $date,
                    'weekday' => $weekday,
                    'am_start' => $row->am_start,
                    'am_end' => $row->am_end,
                    'pm_start' => $row->pm_start,
                    'pm_end' => $row->pm_end,
                    'night_start' => $row->night_start,
                    'night_end' => $row->night_end,
                    'status' => (int) $row->status,
                    'source' => 'weekly',
                    'remark' => $row->remark
                ];
            }

            $cursor->addDay();
        }

        return $this->success('我的排班获取成功', [
            'list' => $list,
            'month' => $now->format('Y-m')
        ]);
    }
}
