<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Clinic\EmployeeTempSchedule;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DoctorScheduleRequestController extends Controller
{
    private const TIME_FIELDS = ['am_start', 'am_end', 'pm_start', 'pm_end', 'night_start', 'night_end'];

    private function clinicId(): int
    {
        $context = app(WorkspaceContext::class);
        if ($context->isClinic()) {
            return (int) $context->clinicId;
        }
        $ids = DB::table('clinic_infos')->where('organization_id', $context->organizationId)
            ->whereNull('deleted_at')->pluck('id');
        abort_unless($ids->count() === 1, 422, '请选择诊所');
        return (int) $ids->first();
    }

    public function mine(Request $request)
    {
        $clinicId = $this->clinicId();
        $doctorId = (int) $request->user()->id;
        abort_unless(str_starts_with(app(WorkspaceContext::class)->roleCode, 'DOCTOR'), 403);
        $requests = DB::table('doctor_schedule_requests')->where('clinic_id', $clinicId)
            ->where('doctor_id', $doctorId)->orderByDesc('schedule_date')->orderByDesc('id')->limit(100)->get();
        return $this->success('排班申请获取成功', ['list' => $requests]);
    }

    public function submit(Request $request)
    {
        abort_unless(str_starts_with(app(WorkspaceContext::class)->roleCode, 'DOCTOR'), 403);
        $rules = ['schedule_date' => 'required|date|after_or_equal:today', 'status' => 'required|integer|in:1,3',
            'remark' => 'nullable|string|max:255'];
        foreach (self::TIME_FIELDS as $field) {
            $rules[$field] = 'nullable|date_format:H:i';
        }
        $data = $request->validate($rules);
        foreach (['am', 'pm', 'night'] as $period) {
            $start = $data[$period.'_start'] ?? null;
            $end = $data[$period.'_end'] ?? null;
            if (($start && !$end) || (!$start && $end) || ($start && $end && $start >= $end)) {
                throw ValidationException::withMessages([$period.'_start' => '时段起止时间不完整或顺序不正确']);
            }
        }
        if ((int) $data['status'] === 1 && ! collect(['am', 'pm', 'night'])->contains(fn ($p) => !empty($data[$p.'_start']))) {
            throw ValidationException::withMessages(['status' => '出诊至少需要一个时段']);
        }
        $clinicId = $this->clinicId();
        $doctorId = (int) $request->user()->id;
        $belongs = DB::table('user_clinics')->where('clinic_id', $clinicId)->where('user_id', $doctorId)
            ->where('status', 1)->whereNull('deleted_at')->exists();
        abort_unless($belongs, 403);
        $existing = DB::table('doctor_schedule_requests')->where('clinic_id', $clinicId)
            ->where('doctor_id', $doctorId)->whereDate('schedule_date', $data['schedule_date'])
            ->where('review_status', 'pending')->exists();
        if ($existing) {
            throw ValidationException::withMessages(['schedule_date' => '该日期已有待审批申请']);
        }
        $id = DB::table('doctor_schedule_requests')->insertGetId([
            ...$data, 'clinic_id' => $clinicId, 'doctor_id' => $doctorId,
            'review_status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
        return $this->success('排班申请已提交', ['id' => $id]);
    }

    public function pending(Request $request)
    {
        $status = $request->validate(['status' => 'nullable|in:pending,approved,rejected'])['status'] ?? 'pending';
        $list = DB::table('doctor_schedule_requests as r')->join('users as u', 'u.id', '=', 'r.doctor_id')
            ->where('r.clinic_id', $this->clinicId())->where('r.review_status', $status)
            ->select('r.*', 'u.real_name as doctor_name', 'u.username as doctor_username')
            ->orderByDesc('r.created_at')->limit(100)->get();
        return $this->success('排班审批列表获取成功', ['list' => $list]);
    }

    public function review(Request $request, int $id)
    {
        $data = $request->validate(['decision' => 'required|in:approved,rejected', 'note' => 'nullable|string|max:255']);
        $clinicId = $this->clinicId();
        DB::transaction(function () use ($id, $clinicId, $data, $request) {
            $row = DB::table('doctor_schedule_requests')->where('id', $id)->where('clinic_id', $clinicId)
                ->lockForUpdate()->first();
            abort_unless($row, 404);
            if ($row->review_status !== 'pending') {
                throw ValidationException::withMessages(['decision' => '该申请已处理']);
            }
            if ($data['decision'] === 'approved') {
                $active = DB::table('user_clinics')->where('clinic_id', $clinicId)->where('user_id', $row->doctor_id)
                    ->where('status', 1)->whereNull('deleted_at')->exists();
                abort_unless($active, 422, '医生已不属于该诊所');
                abort_if($row->schedule_date < now()->toDateString(), 422, '过去日期不能批准');
                $values = ['status' => $row->status, 'remark' => $row->remark, 'deleted_at' => null];
                foreach (self::TIME_FIELDS as $field) {
                    $values[$field] = $row->$field;
                }
                EmployeeTempSchedule::withTrashed()->updateOrCreate(
                    ['clinic_id' => $clinicId, 'doctor_id' => $row->doctor_id, 'schedule_date' => $row->schedule_date],
                    $values
                );
            }
            DB::table('doctor_schedule_requests')->where('id', $id)->update([
                'review_status' => $data['decision'], 'reviewer_id' => $request->user()->id,
                'review_note' => $data['note'] ?? null, 'reviewed_at' => now(), 'updated_at' => now(),
            ]);
        });
        return $this->success('审批完成');
    }
}
