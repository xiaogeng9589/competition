<?php

namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;

use App\Models\Patient\RegisterRecord;
use App\Models\Patient\PatientInfo;
use App\Models\Patient\QueueCallRecord;
use App\Models\Clinic\DeptDoctorRelation;
use App\Models\Clinic\ClinicSetting;
use App\Http\Requests\CreateRegisterRequest;
use App\Http\Requests\CancelRegisterRequest;
use App\Http\Requests\AdjustQueueOrderRequest;
use App\Filters\SearchRegistersFilter;
use App\Jobs\BroadcastRegisterUpdateJob;
use App\Services\EmployeeScheduleService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class RegisterRecordController extends Controller
{
    public function __construct(private readonly EmployeeScheduleService $doctorScheduleService)
    {
    }

    /**
     * 调试用户信息和角色
     * @param Request $request
     * @return JsonResponse
     */
    public function debugUser(Request $request)
    {
        $user = $request->user('sanctum');
        $user->load('role', 'clinic');

        return response()->json([
            'user_id' => $user->id,
            'username' => $user->username,
            'real_name' => $user->real_name,
            'clinic_id' => $user->clinic_id,
            'clinic_name' => $user->clinic?->name,
            'role_id' => $user->role_id,
            'role_code' => $user->role?->code,
            'role_name' => $user->role?->name,
            'is_super_admin' => $user->isSuperAdmin(),
            'is_clinic_admin' => $user->isClinicAdmin(),
            'has_doctor_role' => $user->hasRole('DOCTOR'),
            'has_nurse_role' => $user->hasRole('NURSE'),
            'has_receptionist_role' => $user->hasRole('RECEPTIONIST'),
        ]);
    }

    /**
     * 创建挂号记录
     * @param CreateRegisterRequest $request
     * @return JsonResponse
     */
    public function createRegister(CreateRegisterRequest $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 验证患者所属诊所
        $patient = PatientInfo::find($validated['patient_id']);
        if (!$user->isSuperAdmin() && $patient->clinic_id !== $user->clinic_id) {
            return $this->error('无权限操作该患者的挂号记录', [], 403);
        }

        $doctorDeptId = $this->resolveDeptForDoctor((int) $patient->clinic_id, (int) $validated['doctor_id']);
        $deptId = $validated['dept_id'] ?? $doctorDeptId;
        if (!$doctorDeptId || !DeptDoctorRelation::where('doctor_id', $validated['doctor_id'])
            ->where('dept_id', $deptId)->whereNull('deleted_at')
            ->whereHas('department', fn ($query) => $query->where('clinic_id', $patient->clinic_id)->whereNull('deleted_at'))
            ->exists()) {
            return $this->error('请选择本诊所科室内的医生', [], 400);
        }
        if (!$deptId) {
            return $this->error('该医生未关联科室，无法挂号', [], 400);
        }

        // 获取排班信息
        $schedule = $this->doctorScheduleService->getMergedScheduleForDate(
            (int) $patient->clinic_id,
            (int) $validated['doctor_id'],
            (string) $validated['visit_date']
        );

        $timePeriod = $validated['time_period'];
        $isAppointment = ($validated['register_type'] ?? 'register') === 'appointment';
        $hasSchedule = $schedule && (int) $schedule['status'] === 1
            && collect(['am', 'pm', 'night'])->contains(
                fn ($period) => !empty($schedule[$period . '_start']) && !empty($schedule[$period . '_end'])
            );

        // 现场挂号可直接记录未排班就诊；预约继续校验排班和号源。
        $occupiesSlot = $isAppointment || (bool) ($validated['occupies_slot'] ?? $hasSchedule);
        if (!$isAppointment && !$occupiesSlot) {
            $periodEnd = ['am' => '12:00', 'pm' => '18:00', 'night' => '23:59'][$timePeriod];
            if (now()->gte(Carbon::parse($validated['visit_date'] . ' ' . $periodEnd))) {
                return $this->error('该就诊时段已结束，请选择其他时段', [], 400);
            }
        }

        if ($occupiesSlot) {
            if (!$schedule || (int) $schedule['status'] !== 1) {
                return $this->error('该医生当天休息停诊，无法挂号', [], 400);
            }

            // 验证所选时段是否有排班
            $periodScheduled = match ($timePeriod) {
                'am' => !empty($schedule['am_start']) && !empty($schedule['am_end']),
                'pm' => !empty($schedule['pm_start']) && !empty($schedule['pm_end']),
                'night' => !empty($schedule['night_start']) && !empty($schedule['night_end']),
                default => false,
            };

            if (!$periodScheduled) {
                $periodLabel = match ($timePeriod) { 'am' => '上午', 'pm' => '下午', 'night' => '晚上', default => '' };
                return $this->error("该医生{$periodLabel}没有排班，无法挂号", [], 400);
            }

            if (now()->gte(Carbon::parse($validated['visit_date'] . ' ' . $schedule[$timePeriod . '_end']))) {
                return $this->error('该就诊时段已结束，请选择其他时段', [], 400);
            }

            $clinicSettings = ClinicSetting::valuesForClinic((int) $patient->clinic_id);
            if (($validated['register_type'] ?? 'register') === 'appointment') {
                if (! $clinicSettings['booking_enabled']) {
                    return $this->error('诊所暂未开放预约', [], 400);
                }
                $releaseAt = Carbon::parse($validated['visit_date'])
                    ->subDays((int) $clinicSettings['release_days'])
                    ->setTimeFromTimeString($clinicSettings['release_time']);
                if (now()->lt($releaseAt)) {
                    return $this->error('该日期尚未放号', [], 400);
                }
                $periodEnd = $schedule[$timePeriod . '_end'];
                $deadline = Carbon::parse($validated['visit_date'] . ' ' . $periodEnd)
                    ->subMinutes((int) $clinicSettings['expiry_minutes']);
                if (now()->gte($deadline)) {
                    return $this->error('该时段已停止预约', [], 400);
                }
                if ($clinicSettings['booking_mode'] === 'interval') {
                    $visitTime = $validated['visit_time'] ?? null;
                    if (! $visitTime || ! preg_match('/^\d{2}:\d{2}$/', $visitTime)) {
                        return $this->error('请选择有效的预约时间', [], 400);
                    }
                    $start = Carbon::parse($validated['visit_date'] . ' ' . $schedule[$timePeriod . '_start']);
                    $selected = Carbon::parse($validated['visit_date'] . ' ' . $visitTime);
                    $minutes = $start->diffInMinutes($selected, false);
                    if ($minutes < 0 || $selected->gte(Carbon::parse($validated['visit_date'] . ' ' . $periodEnd))
                        || $minutes % (int) $clinicSettings['booking_interval'] !== 0) {
                        return $this->error('预约时间不在可选时段内', [], 400);
                    }
                }
            }
            // 号源上限以诊所设置为准
            $maxSlots = $schedule['shift_details'][$timePeriod]['quota'] ?? match ($timePeriod) {
                'am' => $schedule['shift_details']['am']['quota'] ?? $clinicSettings['morning_slots'],
                'pm' => $schedule['shift_details']['pm']['quota'] ?? $clinicSettings['afternoon_slots'],
                'night' => $schedule['shift_details']['night']['quota'] ?? $clinicSettings['evening_slots'],
                default => 0,
            };

            // 查询该医生当天该时段已挂号数（排除已取消的）
            $usedSlots = RegisterRecord::where('doctor_id', $validated['doctor_id'])
                ->whereDate('visit_date', $validated['visit_date'])
                ->where('time_period', $timePeriod)
                ->where('occupies_slot', true)
                ->whereNotIn('status', [4]) // 排除已取消
                ->count();

            if ($usedSlots >= $maxSlots) {
                $periodLabel = match ($timePeriod) { 'am' => '上午', 'pm' => '下午', 'night' => '晚上', default => '' };
                return $this->error("该医生{$periodLabel}号源已满（{$maxSlots}个），请选择其他时段", [], 400);
            }
        }

        // 生成排队号（当天该诊所的序号）
        $count = RegisterRecord::whereDate('register_time', today())
            ->where('clinic_id', $patient->clinic_id)
            ->count();
        $queueNo = str_pad($count + 1, 3, '0', STR_PAD_LEFT);

        // 创建挂号记录
        $registerRecord = RegisterRecord::create([
            'clinic_id' => $patient->clinic_id,
            'patient_id' => $validated['patient_id'],
            'dept_id' => $deptId,
            'doctor_id' => $validated['doctor_id'],
            'type' => $validated['type'] ?? '普通',
            'register_type' => $validated['register_type'] ?? 'register',
            'visit_kind' => $validated['visit_kind'],
            'fee' => $validated['fee'],
            'register_time' => now(),
            'visit_date' => $validated['visit_date'],
            'time_period' => $timePeriod,
            'visit_time' => $validated['visit_time'] ?? null,
            'occupies_slot' => $occupiesSlot,
            'queue_no' => $queueNo,
            'status' => 1, // 默认待就诊
            'cancel_reason' => null
        ]);

        // 加载关联数据
        $registerRecord->load(['patient', 'department', 'doctor']);

        // 🔥 触发队列任务：广播挂号记录创建事件
        BroadcastRegisterUpdateJob::dispatch($registerRecord->id, 'created');

        return $this->created('挂号记录创建成功', $registerRecord->toArray());
    }

    private function resolveDeptForDoctor(int $clinicId, int $doctorId): ?int
    {
        return DeptDoctorRelation::where('doctor_id', $doctorId)
            ->whereNull('deleted_at')
            ->whereHas('department', function ($query) use ($clinicId) {
                $query->where('clinic_id', $clinicId)->whereNull('deleted_at');
            })
            ->orderByDesc('is_primary')
            ->value('dept_id');
    }

    /**
     * 查询医生某天各时段的号源情况
     * @param Request $request
     * @return JsonResponse
     */
    public function getAvailableSlots(Request $request)
    {
        $request->validate([
            'doctor_id' => 'required|integer',
            'visit_date' => 'required|date',
        ]);

        $user = $request->user('sanctum');
        $doctorId = (int) $request->input('doctor_id');
        $visitDate = $request->input('visit_date');
        $clinicId = $user->clinic_id;

        // 获取排班
        $schedule = $this->doctorScheduleService->getMergedScheduleForDate($clinicId, $doctorId, $visitDate);

        if (!$schedule || (int) $schedule['status'] !== 1) {
            return $this->success('获取号源成功', [
                'scheduled' => false,
                'slots' => []
            ]);
        }

        // 号源上限
        $clinicSettings = ClinicSetting::valuesForClinic((int) $clinicId);
        $limits = [
            'am' => $schedule['shift_details']['am']['quota'] ?? $clinicSettings['morning_slots'],
            'pm' => $schedule['shift_details']['pm']['quota'] ?? $clinicSettings['afternoon_slots'],
            'night' => $schedule['shift_details']['night']['quota'] ?? $clinicSettings['evening_slots'],
        ];

        // 查询已用号源
        $usedCounts = RegisterRecord::where('doctor_id', $doctorId)
            ->where('occupies_slot', true)
            ->whereDate('visit_date', $visitDate)
            ->whereNotIn('status', [4])
            ->selectRaw("time_period, COUNT(*) as used")
            ->groupBy('time_period')
            ->pluck('used', 'time_period')
            ->toArray();

        $slots = [];

        // 上午
        if (!empty($schedule['am_start']) && !empty($schedule['am_end'])) {
            $used = $usedCounts['am'] ?? 0;
            $slots[] = [
                'period' => 'am',
                'label' => '上午',
                'time_range' => substr($schedule['am_start'], 0, 5) . '-' . substr($schedule['am_end'], 0, 5),
                'max' => $limits['am'],
                'used' => $used,
                'remaining' => max(0, $limits['am'] - $used),
            ];
        }

        // 下午
        if (!empty($schedule['pm_start']) && !empty($schedule['pm_end'])) {
            $used = $usedCounts['pm'] ?? 0;
            $slots[] = [
                'period' => 'pm',
                'label' => '下午',
                'time_range' => substr($schedule['pm_start'], 0, 5) . '-' . substr($schedule['pm_end'], 0, 5),
                'max' => $limits['pm'],
                'used' => $used,
                'remaining' => max(0, $limits['pm'] - $used),
            ];
        }

        // 晚上
        if (!empty($schedule['night_start']) && !empty($schedule['night_end'])) {
            $used = $usedCounts['night'] ?? 0;
            $slots[] = [
                'period' => 'night',
                'label' => '晚上',
                'time_range' => substr($schedule['night_start'], 0, 5) . '-' . substr($schedule['night_end'], 0, 5),
                'max' => $limits['night'],
                'used' => $used,
                'remaining' => max(0, $limits['night'] - $used),
            ];
        }

        return $this->success('获取号源成功', [
            'scheduled' => true,
            'slots' => $slots
        ]);
    }

    /**
     * 取消挂号记录
     * @param CancelRegisterRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function cancelRegister(CancelRegisterRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 查找挂号记录
        $registerRecord = RegisterRecord::find($id);
        if (!$registerRecord) {
            return $this->error('挂号记录不存在', [], 404);
        }

        // 验证权限：前台和医生可以取消挂号
        if (
            !$user->isSuperAdmin() && !$user->isClinicAdmin()
            && !$user->hasRole('RECEPTIONIST') && !$user->hasRole('DOCTOR')
        ) {
            return $this->error('无权限取消挂号记录', [], 403);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $registerRecord->clinic_id !== $user->clinic_id) {
            return $this->error('无法取消其他诊所的挂号记录', [], 403);
        }

        // 验证挂号状态：只能取消待就诊或就诊中状态的挂号
        if (!in_array($registerRecord->status, [1, 2])) {
            return $this->error('只能取消待就诊或就诊中状态的挂号记录', [], 400);
        }

        // 验证是否需要诊所管理员审核（大额）
        $isLargeAmount = $registerRecord->fee > 500; // 假设500元以上为大额
        if ($isLargeAmount && $user->role === 'receptionist' && !$user->isClinicAdmin()) {
            return $this->error('大额挂号取消需要诊所管理员审核', [], 403);
        }

        // 更新挂号记录状态为已取消
        $registerRecord->update([
            'status' => 4, // 已取消
            'cancel_reason' => $validated['cancel_reason']
        ]);

        // 加载关联数据
        $registerRecord->load(['patient', 'department', 'doctor']);

        // 🔥 触发队列任务：广播挂号记录取消事件
        BroadcastRegisterUpdateJob::dispatch($registerRecord->id, 'cancelled');

        return $this->success('挂号记录取消成功', $registerRecord->toArray());
    }

    /**
     * 查询挂号记录
     * @param Request $request
     * @return JsonResponse
     */
    public function searchRegisters(Request $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 确保加载 role 关联
        $user->load('role');

        // 验证权限：医生、护士、前台可以查询挂号记录
        if (
            !$user->isSuperAdmin() && !$user->isClinicAdmin() &&
            !$user->hasRole('DOCTOR') && !$user->hasRole('NURSE') && !$user->hasRole('RECEPTIONIST')
        ) {
            return $this->error('无权限查询挂号记录', [], 403);
        }

        // 构建查询
        $query = RegisterRecord::with([
            'patient',
            'department',
            'doctor',
            'visitRecords.diagnosisOrders:id,visit_id'
        ]);

        // 根据角色自动过滤数据
        if ($user->isSuperAdmin()) {
            // 超级管理员：可以查看所有诊所的挂号记录
        } elseif ($user->isClinicAdmin()) {
            // 诊所管理员：查看本诊所的所有挂号记录
            $query->where('clinic_id', $user->clinic_id);
        } elseif ($user->hasRole('DOCTOR')) {
            // 医生：只查看挂号到自己的患者
            $query->where('clinic_id', $user->clinic_id)
                ->where('doctor_id', $user->id);
        } else {
            // 护士、前台：查看本诊所的所有挂号记录
            $query->where('clinic_id', $user->clinic_id);
        }

        // 应用过滤器（支持额外的筛选条件）
        $filter = new SearchRegistersFilter($query, $request->all());
        $query = $filter->apply();

        // 执行查询 - 按挂号时间倒序排列
        $registers = $query->orderBy('register_time', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($registers, '查询挂号记录成功');
    }

    /**
     * 获取挂号记录详情
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function getRegisterDetail(Request $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找挂号记录
        $registerRecord = RegisterRecord::with(['patient', 'department', 'doctor'])
            ->find($id);

        if (!$registerRecord) {
            return $this->error('挂号记录不存在', [], 404);
        }

        // 验证权限：超级管理员、诊所管理员、医生、护士、前台可以查看
        if (
            !$user->isSuperAdmin() && !$user->isClinicAdmin() &&
            !$user->hasRole('DOCTOR') && !$user->hasRole('NURSE') && !$user->hasRole('RECEPTIONIST')
        ) {
            return $this->error('无权限查看挂号记录', [], 403);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $registerRecord->clinic_id !== $user->clinic_id) {
            return $this->error('无法查看其他诊所的挂号记录', [], 403);
        }

        return $this->success('获取挂号记录详情成功', $registerRecord->toArray());
    }

    /**
     * 叫号功能
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function callQueue(Request $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 验证权限：前台、护士或医生可以叫号
        if (
            !$user->isSuperAdmin() && !$user->isClinicAdmin() &&
            !$user->hasRole('DOCTOR') && !$user->hasRole('NURSE') && !$user->hasRole('RECEPTIONIST')
        ) {
            return $this->error('无权限进行叫号操作', [], 403);
        }

        // 查找挂号记录
        $registerRecord = RegisterRecord::find($id);
        if (!$registerRecord) {
            return $this->error('挂号记录不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $registerRecord->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的挂号记录', [], 403);
        }

        // 验证挂号状态：只能对待就诊状态的患者叫号
        if ($registerRecord->status === 2) {
            return $this->error('该患者已在就诊中，请勿重复叫号', [], 400);
        }
        if ($registerRecord->status === 3) {
            return $this->error('该患者已完成就诊', [], 400);
        }
        if ($registerRecord->status === 4) {
            return $this->error('该挂号已取消', [], 400);
        }
        if ($registerRecord->status !== 1) {
            return $this->error('只能对待就诊状态的患者叫号', [], 400);
        }

        // 使用数据库事务和锁防止并发重复叫号
        $result = DB::transaction(function () use ($id, $user) {
            $registerRecord = RegisterRecord::where('id', $id)
                ->where('status', 1)
                ->lockForUpdate()
                ->first();

            if (!$registerRecord) {
                return ['error' => '该患者状态已变更，请刷新后重试'];
            }

            // 创建叫号记录
            $queueCallRecord = QueueCallRecord::create([
                'clinic_id' => $registerRecord->clinic_id,
                'register_id' => $registerRecord->id,
                'queue_no' => $registerRecord->queue_no,
                'person_id' => $user->id,
                'call_time' => now(),
                'status' => 1, // 已叫号
                'is_adjusted' => 0, // 未调整
                'adjust_reason' => null
            ]);

            // 更新挂号记录状态为正在就诊
            $registerRecord->update([
                'status' => 2 // 正在就诊
            ]);

            return [
                'success' => true,
                'queueCallRecord' => $queueCallRecord,
                'registerRecord' => $registerRecord
            ];
        });

        // 检查事务结果
        if (isset($result['error'])) {
            return $this->error($result['error'], [], 400);
        }

        // 加载关联数据
        $result['queueCallRecord']->load(['register', 'caller', 'register.patient', 'register.doctor']);

        // 🔥 触发队列任务：广播挂号记录叫号事件
        BroadcastRegisterUpdateJob::dispatch($result['registerRecord']->id, 'called');

        return $this->success('叫号成功', $result['queueCallRecord']->toArray());
    }

    /**
     * 获取当前就诊号
     * @param Request $request
     * @return JsonResponse
     */
    public function getCurrentQueue(Request $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 验证权限：医生、护士、前台可以查看当前就诊号
        if (
            !$user->isSuperAdmin() && !$user->isClinicAdmin() &&
            !$user->hasRole('DOCTOR') && !$user->hasRole('NURSE') && !$user->hasRole('RECEPTIONIST')
        ) {
            return $this->error('无权限查看当前就诊号', [], 403);
        }

        // 构建查询
        $query = QueueCallRecord::with(['register', 'register.patient', 'register.doctor'])
            ->orderBy('call_time', 'desc');

        // 诊所过滤
        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 获取最新的叫号记录
        $currentQueue = $query->first();

        if (!$currentQueue) {
            return $this->success('当前暂无就诊记录', []);
        }

        return $this->success('获取当前就诊号成功', $currentQueue->toArray());
    }

    /**
     * 调整队列顺序
     * @param AdjustQueueOrderRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function adjustQueueOrder(AdjustQueueOrderRequest $request, int $id)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 验证权限：前台可以提交调整请求，管理员可以直接调整
        if (!$user->isSuperAdmin() && !$user->isClinicAdmin() && !$user->hasRole('RECEPTIONIST')) {
            return $this->error('无权限调整队列顺序', [], 403);
        }

        // 获取验证后的数据
        $validated = $request->validated();

        // 查找挂号记录
        $registerRecord = RegisterRecord::find($id);
        if (!$registerRecord) {
            return $this->error('挂号记录不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $registerRecord->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的挂号记录', [], 403);
        }

        // 验证挂号状态：只能对待就诊状态的患者调整顺序
        if ($registerRecord->status !== 1) {
            return $this->error('只能对待就诊状态的患者调整顺序', [], 400);
        }

        // 如果是前台提交的调整请求，需要管理员确认
        $status = $user->role === 'receptionist' ? 0 : 1; // 0: 待确认, 1: 已确认

        // 创建队列调整记录
        $queueCallRecord = QueueCallRecord::create([
            'clinic_id' => $registerRecord->clinic_id,
            'register_id' => $registerRecord->id,
            'queue_no' => $registerRecord->queue_no,
            'person_id' => $user->id,
            'call_time' => now(),
            'status' => $status,
            'is_adjusted' => 1, // 已调整
            'adjust_reason' => $validated['adjust_reason']
        ]);

        // 如果是管理员直接调整，可以更新挂号记录状态
        if ($status === 1) {
            // 这里可以根据业务需求添加具体的顺序调整逻辑
            // 例如：可以将该患者的queue_no设置为一个较小的数值
        }

        // 加载关联数据
        $queueCallRecord->load(['register', 'caller', 'register.patient', 'register.doctor']);

        // 🔥 触发队列任务：广播队列调整事件
        BroadcastRegisterUpdateJob::dispatch($registerRecord->id, 'adjusted');

        $message = $status === 0 ? '队列顺序调整请求已提交，等待管理员确认' : '队列顺序调整成功';

        return $this->success($message, $queueCallRecord->toArray());
    }

    /**
     * 轮询获取挂号记录更新（临时方案，等待 WebSocket 实施）
     * @param Request $request
     * @return JsonResponse
     */
    public function pollRegisters(Request $request)
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 验证权限
        if (
            !$user->isSuperAdmin() && !$user->isClinicAdmin() &&
            !$user->hasRole('DOCTOR') && !$user->hasRole('NURSE') && !$user->hasRole('RECEPTIONIST')
        ) {
            return $this->error('无权限查询挂号记录', [], 403);
        }

        // 获取上次轮询时间戳
        $lastPollTime = $request->input('last_poll_time');

        // 构建查询
        $query = RegisterRecord::with(['patient', 'department', 'doctor']);

        // 根据角色自动过滤数据
        if ($user->isSuperAdmin()) {
            // 超级管理员：可以查看所有诊所的挂号记录
        } elseif ($user->isClinicAdmin()) {
            // 诊所管理员：查看本诊所的所有挂号记录
            $query->where('clinic_id', $user->clinic_id);
        } elseif ($user->hasRole('DOCTOR')) {
            // 医生：只查看挂号到自己的患者
            $query->where('clinic_id', $user->clinic_id)
                ->where('doctor_id', $user->id);
        } else {
            // 护士、前台：查看本诊所的所有挂号记录
            $query->where('clinic_id', $user->clinic_id);
        }

        // 只获取今天的挂号记录
        $query->whereDate('visit_date', today());

        // 如果提供了上次轮询时间，只返回更新的记录
        if ($lastPollTime) {
            $query->where('updated_at', '>', $lastPollTime);
        }

        // 执行查询
        $registers = $query->orderBy('register_time', 'desc')->get();

        return $this->success('获取挂号记录更新成功', [
            'registers' => $registers->toArray(),
            'poll_time' => now()->toISOString(),
            'count' => $registers->count()
        ]);
    }

    /**
     * 暂停就诊（患者去做检查）
     * 将挂号状态改为 5（待检查/待回诊）
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function pauseForExamination(Request $request, int $id)
    {
        $user = $request->user('sanctum');

        // 验证权限：医生可以暂停就诊
        if (!$user->isSuperAdmin() && !$user->isClinicAdmin() && !$user->hasRole('DOCTOR')) {
            return $this->error('无权限执行此操作', [], 403);
        }

        $registerRecord = RegisterRecord::find($id);
        if (!$registerRecord) {
            return $this->error('挂号记录不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $registerRecord->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的挂号记录', [], 403);
        }

        // 只能对就诊中的患者暂停
        if ($registerRecord->status !== 2) {
            return $this->error('只能对就诊中的患者执行此操作', [], 400);
        }

        // 更新状态为待检查
        $registerRecord->update(['status' => 5]);
        $registerRecord->load(['patient', 'department', 'doctor']);

        // 广播状态更新
        BroadcastRegisterUpdateJob::dispatch($registerRecord->id, 'paused');

        return $this->success('患者已转为待检查状态', $registerRecord->toArray());
    }

    /**
     * 恢复就诊（检查完成后继续看诊）
     * 将挂号状态从 5 改回 2
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function resumeFromExamination(Request $request, int $id)
    {
        $user = $request->user('sanctum');

        // 验证权限
        if (
            !$user->isSuperAdmin() && !$user->isClinicAdmin() &&
            !$user->hasRole('DOCTOR') && !$user->hasRole('NURSE') && !$user->hasRole('RECEPTIONIST')
        ) {
            return $this->error('无权限执行此操作', [], 403);
        }

        $registerRecord = RegisterRecord::find($id);
        if (!$registerRecord) {
            return $this->error('挂号记录不存在', [], 404);
        }

        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $registerRecord->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的挂号记录', [], 403);
        }

        // 只能对待检查状态的患者恢复
        if ($registerRecord->status !== 5) {
            return $this->error('只能对待检查状态的患者执行此操作', [], 400);
        }

        // 更新状态为就诊中
        $registerRecord->update(['status' => 2]);
        $registerRecord->load(['patient', 'department', 'doctor']);

        // 广播状态更新
        BroadcastRegisterUpdateJob::dispatch($registerRecord->id, 'resumed');

        return $this->success('患者已恢复就诊状态', $registerRecord->toArray());
    }

    /**
     * 获取挂号月历的每日预约/挂号汇总，用于左上角月历标红点与预约日期提醒
     */
    public function getCalendarSummary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'doctor_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user('sanctum');
        $clinicId = app()->bound(\App\Support\Workspace\WorkspaceContext::class)
            ? (int) (app(\App\Support\Workspace\WorkspaceContext::class)->clinicId ?: $user->clinic_id)
            : (int) $user->clinic_id;

        if ($clinicId <= 0) {
            return $this->success('获取成功', [
                'days' => [],
                'upcoming_appointments' => [],
                'upcoming_appointment_total' => 0,
            ]);
        }

        $doctorId = isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null;

        $rangeRows = RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->whereBetween('visit_date', [$validated['start_date'], $validated['end_date']])
            ->where('status', '!=', 4)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->selectRaw("DATE(visit_date) as date_key, COUNT(*) as total, SUM(CASE WHEN register_type = 'appointment' THEN 1 ELSE 0 END) as appointment_count, SUM(CASE WHEN status IN (1, 5) THEN 1 ELSE 0 END) as waiting_count")
            ->groupBy('date_key')
            ->get();

        $days = [];
        foreach ($rangeRows as $row) {
            $dateKey = substr((string) $row->date_key, 0, 10);
            $days[$dateKey] = [
                'total' => (int) $row->total,
                'appointment_count' => (int) $row->appointment_count,
                'waiting_count' => (int) $row->waiting_count,
            ];
        }

        $todayStr = today()->toDateString();
        $upcomingRows = RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->whereDate('visit_date', '>=', $todayStr)
            ->where('register_type', 'appointment')
            ->where('status', '!=', 4)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->selectRaw('DATE(visit_date) as date_key, COUNT(*) as appointment_count')
            ->groupBy('date_key')
            ->orderBy('date_key')
            ->limit(6)
            ->get();

        $upcomingAppointments = [];
        foreach ($upcomingRows as $row) {
            $upcomingAppointments[] = [
                'date' => substr((string) $row->date_key, 0, 10),
                'count' => (int) $row->appointment_count,
            ];
        }

        $upcomingAppointmentTotal = (int) RegisterRecord::query()
            ->where('clinic_id', $clinicId)
            ->whereDate('visit_date', '>=', $todayStr)
            ->where('register_type', 'appointment')
            ->where('status', '!=', 4)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->count();

        return $this->success('获取成功', [
            'days' => $days,
            'upcoming_appointments' => $upcomingAppointments,
            'upcoming_appointment_total' => $upcomingAppointmentTotal,
        ]);
    }
}
