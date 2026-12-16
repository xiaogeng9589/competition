<?php

namespace App\Services;

use App\Jobs\BroadcastRegisterUpdateJob;
use App\Models\Clinic\ClinicSetting;
use App\Models\Clinic\DeptDoctorRelation;
use App\Models\Clinic\DoctorConsultationFee;
use App\Models\Clinic\EmployeeTempSchedule;
use App\Models\Clinic\EmployeeWeekSchedule;
use App\Models\Patient\PatientInfo;
use App\Models\Patient\RegisterRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientPortalService
{
    public function __construct(private readonly EmployeeScheduleService $scheduleService) {}

    public function clinic(?int $clinicId = null): object
    {
        if ($clinicId === null) {
            $raw = request()->header('X-Clinic-Id') ?? request()->query('clinic_id');
            if (is_numeric($raw) && (int) $raw > 0) {
                $clinicId = (int) $raw;
            }
        }

        if ($clinicId !== null && $clinicId > 0) {
            return DB::table('clinic_infos')
                ->where('id', $clinicId)
                ->whereNull('deleted_at')
                ->firstOrFail();
        }

        return DB::table('clinic_infos')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->firstOrFail();
    }

    public function login(array $input): array
    {
        abort_unless(config('patient_portal.demo_enabled'), 403, '演示登录未开放');
        $account = DB::table('patient_portal_accounts')->where('username', $input['username'])
            ->where('clinic_id', $this->clinic()->id)->first();
        if (!$account || !Hash::check($input['password'], $account->password)) {
            throw ValidationException::withMessages(['username' => '账号或密码不正确']);
        }
        $token = 'patient_'.Str::random(64);
        DB::table('patient_portal_sessions')->insert([
            'account_id' => $account->id, 'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours(12),
        ]);
        return ['token' => $token];
    }

    public function phoneLogin(array $input): array
    {
        abort_unless(config('patient_portal.demo_enabled'), 403, '演示登录未开放');
        if (trim((string) ($input['code'] ?? '')) !== '123456') {
            throw ValidationException::withMessages(['code' => '验证码不正确，演示验证码为 123456']);
        }

        $clinic = $this->clinic();

        return $this->completePhoneLogin(
            (int) $clinic->id,
            trim((string) $input['phone']),
            trim((string) ($input['name'] ?? ''))
        );
    }

    /**
     * 微信小程序手机号一键登录（使用 wx button open-type="getPhoneNumber" 返回的动态 code 换取手机号）
     */
    public function wechatPhoneLogin(array $input): array
    {
        $code = trim((string) ($input['code'] ?? ''));
        if ($code === '') {
            throw ValidationException::withMessages(['code' => '未获取到微信手机号授权凭证']);
        }

        $clinic = $this->clinic();
        $appId = trim((string) config('patient_portal.wechat_mini_app_id', ''));
        $appSecret = trim((string) config('patient_portal.wechat_mini_app_secret', ''));

        // 若尚未配置真实小程序 AppID/AppSecret，演示模式下允许平滑兜底到演示患者手机号以便比赛/模拟器联调
        if ($appId === '' || $appSecret === '') {
            if (config('patient_portal.demo_enabled')) {
                $result = $this->completePhoneLogin((int) $clinic->id, '19900000901');
                $result['phone'] = '19900000901';
                $result['demo_fallback'] = true;

                return $result;
            }
            throw ValidationException::withMessages([
                'code' => '服务端尚未配置 WECHAT_MINI_APP_ID / WECHAT_MINI_APP_SECRET，暂无法解析微信手机号',
            ]);
        }

        $accessToken = $this->fetchWechatAccessToken($appId, $appSecret);
        try {
            $resp = Http::timeout(15)->acceptJson()->post(
                'https://api.weixin.qq.com/wxa/business/getuserphonenumber?access_token='.urlencode($accessToken),
                ['code' => $code]
            );
        } catch (\Throwable $e) {
            Log::warning('WeChat getuserphonenumber request failed', ['error' => $e->getMessage()]);
            throw ValidationException::withMessages(['code' => '微信手机号服务连接失败，请稍后重试']);
        }

        $payload = $resp->json();
        $errcode = (int) ($payload['errcode'] ?? -1);
        $phone = trim((string) ($payload['phone_info']['purePhoneNumber'] ?? $payload['phone_info']['phoneNumber'] ?? ''));
        if (! $resp->successful() || $errcode !== 0 || ! preg_match('/^1\d{10}$/', $phone)) {
            Log::warning('WeChat getuserphonenumber failed', ['status' => $resp->status(), 'errcode' => $errcode, 'errmsg' => $payload['errmsg'] ?? '']);
            throw ValidationException::withMessages(['code' => '微信手机号解析失败，请重试或改用其他手机号登录']);
        }

        $result = $this->completePhoneLogin((int) $clinic->id, $phone);
        $result['phone'] = $phone;
        $result['demo_fallback'] = false;

        return $result;
    }

    private function fetchWechatAccessToken(string $appId, string $appSecret): string
    {
        $cacheKey = 'wechat_mini_access_token_'.md5($appId);
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        try {
            $resp = Http::timeout(15)->acceptJson()->get('https://api.weixin.qq.com/cgi-bin/token', [
                'grant_type' => 'client_credential',
                'appid' => $appId,
                'secret' => $appSecret,
            ]);
        } catch (\Throwable $e) {
            Log::warning('WeChat access_token request failed', ['error' => $e->getMessage()]);
            throw ValidationException::withMessages(['code' => '微信服务连接失败，请稍后重试']);
        }

        $token = (string) ($resp->json('access_token') ?? '');
        $expiresIn = max(120, (int) ($resp->json('expires_in') ?? 7200) - 300);
        if (! $resp->successful() || $token === '') {
            throw ValidationException::withMessages(['code' => '微信凭据获取失败，请检查小程序 AppID 与 AppSecret 配置']);
        }

        Cache::put($cacheKey, $token, $expiresIn);

        return $token;
    }

    private function completePhoneLogin(int $clinicId, string $phone, string $inputName = ''): array
    {
        return DB::transaction(function () use ($clinicId, $phone, $inputName) {
            $patient = DB::table('patient_infos')
                ->where('clinic_id', $clinicId)
                ->where('phone', $phone)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->first();

            $isNew = false;
            if ($patient) {
                $patientId = (int) $patient->id;
            } else {
                $isNew = true;
                $name = $inputName !== '' ? $inputName : '患者'.substr($phone, -4);
                $row = [
                    'clinic_id' => $clinicId,
                    'name' => $name,
                    'gender' => 1,
                    'phone' => $phone,
                ];
                if (Schema::hasColumn('patient_infos', 'address')) {
                    $row['address'] = '';
                }
                if (Schema::hasColumn('patient_infos', 'allergy_history')) {
                    $row['allergy_history'] = '';
                }
                if (Schema::hasColumn('patient_infos', 'past_history')) {
                    $row['past_history'] = '';
                }
                if (Schema::hasColumn('patient_infos', 'name_pinyin') && Schema::hasColumn('patient_infos', 'name_initials')) {
                    foreach (PatientNameSearchService::keys($name) as $k => $v) {
                        $row[$k] = $v;
                    }
                }
                if (Schema::hasColumn('patient_infos', 'created_at')) {
                    $row['created_at'] = now();
                }
                if (Schema::hasColumn('patient_infos', 'updated_at')) {
                    $row['updated_at'] = now();
                }
                $patientId = (int) DB::table('patient_infos')->insertGetId($row);
            }

            $account = DB::table('patient_portal_accounts')
                ->where('clinic_id', $clinicId)
                ->where('patient_id', $patientId)
                ->first();

            if ($account) {
                $accountId = (int) $account->id;
            } else {
                $accountId = (int) DB::table('patient_portal_accounts')->insertGetId([
                    'clinic_id' => $clinicId,
                    'patient_id' => $patientId,
                    'username' => 'p_'.$clinicId.'_'.$patientId,
                    'password' => Hash::make(Str::random(32)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $token = 'patient_'.Str::random(64);
            DB::table('patient_portal_sessions')->insert([
                'account_id' => $accountId,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours(12),
            ]);

            return [
                'token' => $token,
                'is_new' => $isNew,
                'clinic_id' => $clinicId,
                'patient_id' => $patientId,
            ];
        });
    }

    public function account(Request $request): object
    {
        $session = DB::table('patient_portal_sessions')->where('token_hash', hash('sha256', $request->bearerToken() ?? ''))
            ->where('expires_at', '>', now())->first();
        abort_unless($session, 401, '登录已过期，请重新登录');
        $account = DB::table('patient_portal_accounts')->where('id', $session->account_id)
            ->where('clinic_id', $this->clinic()->id)->first();
        abort_unless($account && DB::table('patient_infos')->where('id', $account->patient_id)
            ->where('clinic_id', $account->clinic_id)->whereNull('deleted_at')->exists(), 401, '患者档案不可用');
        return $account;
    }

    public function items(object $account)
    {
        return DB::table('patient_portal_items')->where('clinic_id', $account->clinic_id)
            ->where('patient_id', $account->patient_id);
    }

    public function snapshot(object $account): array
    {
        $profile = $this->profileData((int) $account->patient_id);
        $items = $this->items($account)->whereNotNull('published_at')->orderByDesc('id')->get([
            'id', 'kind', 'title', 'content', 'status', 'visit_date', 'period', 'reply', 'read_at', 'created_at',
        ]);
        $registers = $this->patientRegisters($account);
        $today = today()->toDateString();
        $activeQueue = collect($registers)->first(
            fn (array $r) => $r['visit_date'] === $today && in_array($r['status'], [1, 2, 5], true)
        );
        $upcomingRegister = $activeQueue ?: collect($registers)->first(
            fn (array $r) => $r['visit_date'] >= $today && $r['status'] === 1
        );

        return [
            'profile' => $profile,
            'items' => $items,
            'registers' => $registers,
            'active_queue' => $activeQueue,
            'upcoming_register' => $upcomingRegister,
        ];
    }

    public function updateProfile(object $account, array $input): array
    {
        $allowed = ['gender', 'birth_date', 'address', 'allergy_history', 'past_history'];
        $update = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $input) && Schema::hasColumn('patient_infos', $field)) {
                $value = $input[$field];
                if (is_string($value)) {
                    $value = trim($value);
                }
                $update[$field] = ($field === 'birth_date' && $value === '') ? null : $value;
            }
        }

        if (array_key_exists('birth_date', $update) && !empty($update['birth_date']) && Schema::hasColumn('patient_infos', 'age')) {
            $update['age'] = max(0, Carbon::parse($update['birth_date'])->age);
        }

        if ($update !== []) {
            if (Schema::hasColumn('patient_infos', 'updated_at')) {
                $update['updated_at'] = now();
            }
            DB::table('patient_infos')
                ->where('id', $account->patient_id)
                ->where('clinic_id', $account->clinic_id)
                ->whereNull('deleted_at')
                ->update($update);
        }

        return $this->profileData((int) $account->patient_id);
    }

    public function doctors(): array
    {
        $clinic = $this->clinic();
        $clinicId = (int) $clinic->id;
        $settings = $this->clinicSettings($clinicId);

        $availableDates = $this->availableDates($settings);

        if (!Schema::hasTable('dept_doctor_relations') || !Schema::hasTable('clinic_departments') || !Schema::hasTable('users')) {
            return [
                'booking_enabled' => (bool) $settings['booking_enabled'],
                'booking_mode' => (string) $settings['booking_mode'],
                'booking_interval' => (int) $settings['booking_interval'],
                'release_days' => (int) $settings['release_days'],
                'available_dates' => $availableDates,
                'doctors' => [],
            ];
        }

        $baseFee = (float) ($settings['registration_fee'] ?? 0) + (float) ($settings['consultation_fee'] ?? 0);
        $customFees = Schema::hasTable('doctor_consultation_fees')
            ? DoctorConsultationFee::where('clinic_id', $clinicId)->pluck('price', 'doctor_id')->all()
            : [];

        $hasAvatar = Schema::hasColumn('users', 'avatar');
        $hasGender = Schema::hasColumn('users', 'gender');
        $hasRoleTitle = Schema::hasTable('roles') && Schema::hasColumn('users', 'role_id');

        $query = DB::table('dept_doctor_relations as r')
            ->join('clinic_departments as d', 'd.id', '=', 'r.dept_id')
            ->join('users as u', 'u.id', '=', 'r.doctor_id')
            ->where('d.clinic_id', $clinicId)
            ->whereNull('r.deleted_at')
            ->whereNull('d.deleted_at')
            ->whereNull('u.deleted_at')
            ->where('u.status', 1);

        $select = [
            'r.doctor_id',
            'r.dept_id',
            'r.is_primary',
            'd.name as dept_name',
            'u.real_name',
        ];
        if ($hasAvatar) {
            $select[] = 'u.avatar';
        }
        if ($hasGender) {
            $select[] = 'u.gender';
        }
        if ($hasRoleTitle) {
            $query->leftJoin('roles as role', 'role.id', '=', 'u.role_id');
            $select[] = 'role.name as role_name';
        }

        $rows = $query
            ->orderByDesc('r.is_primary')
            ->orderBy('r.doctor_id')
            ->get($select);

        $today = today()->toDateString();
        $doctors = [];
        $seen = [];
        foreach ($rows as $row) {
            if (isset($seen[$row->doctor_id])) {
                continue;
            }
            $seen[$row->doctor_id] = true;
            $fee = isset($customFees[$row->doctor_id])
                ? (float) $customFees[$row->doctor_id]
                : $baseFee;
            $todaySchedule = $this->resolveScheduleForDate($clinicId, (int) $row->doctor_id, $today, $settings);
            $roleName = trim((string) ($row->role_name ?? ''));
            $doctors[] = [
                'doctor_id' => (int) $row->doctor_id,
                'name' => (string) $row->real_name,
                'avatar' => $hasAvatar ? trim((string) ($row->avatar ?? '')) : '',
                'gender' => $hasGender ? (int) ($row->gender ?? 0) : 0,
                'title' => $roleName !== '' ? $roleName : '执业医师',
                'dept_id' => (int) $row->dept_id,
                'dept_name' => (string) $row->dept_name,
                'fee' => number_format($fee, 2, '.', ''),
                'on_duty_today' => (bool) ($todaySchedule['scheduled'] ?? false),
            ];
        }

        usort($doctors, function (array $a, array $b) {
            if ($a['on_duty_today'] !== $b['on_duty_today']) {
                return $a['on_duty_today'] ? -1 : 1;
            }
            return $a['doctor_id'] <=> $b['doctor_id'];
        });

        return [
            'booking_enabled' => (bool) $settings['booking_enabled'],
            'booking_mode' => (string) $settings['booking_mode'],
            'booking_interval' => (int) $settings['booking_interval'],
            'release_days' => (int) $settings['release_days'],
            'available_dates' => $availableDates,
            'doctors' => $doctors,
        ];
    }

    public function slots(int $doctorId, string $visitDate): array
    {
        $clinicId = (int) $this->clinic()->id;
        $settings = $this->clinicSettings($clinicId);

        if (!$settings['booking_enabled']) {
            return [
                'scheduled' => false,
                'booking_enabled' => false,
                'booking_mode' => (string) $settings['booking_mode'],
                'reason' => '诊所暂未开放线上预约',
                'slots' => [],
            ];
        }

        $deptId = $this->resolveDeptForDoctor($clinicId, $doctorId);
        abort_unless($deptId, 404, '未找到该诊所的可挂号医生');

        if ($visitDate < today()->toDateString()) {
            return [
                'scheduled' => false,
                'booking_enabled' => true,
                'booking_mode' => (string) $settings['booking_mode'],
                'reason' => '不能预约过去的日期',
                'slots' => [],
            ];
        }

        if (!$this->isDateReleased($visitDate, $settings)) {
            return [
                'scheduled' => false,
                'booking_enabled' => true,
                'booking_mode' => (string) $settings['booking_mode'],
                'reason' => '该日期尚未放号',
                'slots' => [],
            ];
        }

        $resolved = $this->resolveScheduleForDate($clinicId, $doctorId, $visitDate, $settings);
        if (!$resolved['scheduled']) {
            return [
                'scheduled' => false,
                'booking_enabled' => true,
                'booking_mode' => (string) $settings['booking_mode'],
                'reason' => $resolved['reason'],
                'slots' => [],
            ];
        }

        $schedule = $resolved['schedule'];
        $limits = [
            'am' => (int) ($schedule['shift_details']['am']['quota'] ?? $settings['morning_slots']),
            'pm' => (int) ($schedule['shift_details']['pm']['quota'] ?? $settings['afternoon_slots']),
            'night' => (int) ($schedule['shift_details']['night']['quota'] ?? $settings['evening_slots']),
        ];

        $usedCounts = RegisterRecord::where('clinic_id', $clinicId)
            ->where('doctor_id', $doctorId)
            ->where('occupies_slot', true)
            ->whereDate('visit_date', $visitDate)
            ->whereNotIn('status', [4])
            ->selectRaw('time_period, COUNT(*) as used')
            ->groupBy('time_period')
            ->pluck('used', 'time_period')
            ->toArray();

        $labels = ['am' => '上午', 'pm' => '下午', 'night' => '晚上'];
        $slots = [];
        foreach (['am', 'pm', 'night'] as $period) {
            $start = $schedule[$period.'_start'] ?? null;
            $end = $schedule[$period.'_end'] ?? null;
            if (empty($start) || empty($end)) {
                continue;
            }
            $startShort = substr((string) $start, 0, 5);
            $endShort = substr((string) $end, 0, 5);
            $max = max(0, $limits[$period]);
            $used = (int) ($usedCounts[$period] ?? 0);
            $remaining = max(0, $max - $used);

            $deadline = Carbon::parse($visitDate.' '.$endShort)->subMinutes((int) $settings['expiry_minutes']);
            $expired = now()->gte($deadline);
            $available = !$expired && $remaining > 0;
            $reason = $expired ? '该时段已停止预约' : ($remaining <= 0 ? '号源已满' : null);

            $times = [];
            if ($settings['booking_mode'] === 'interval' && $available) {
                $times = $this->intervalTimes($visitDate, $startShort, $endShort, (int) $settings['booking_interval'], (int) $settings['expiry_minutes']);
                if ($times === []) {
                    $available = false;
                    $reason = '该时段暂无可选时间点';
                }
            }

            $slots[] = [
                'period' => $period,
                'label' => $labels[$period],
                'time_range' => $startShort.'-'.$endShort,
                'max' => $max,
                'used' => $used,
                'remaining' => $remaining,
                'available' => $available,
                'reason' => $reason,
                'times' => $times,
            ];
        }

        return [
            'scheduled' => true,
            'booking_enabled' => true,
            'booking_mode' => (string) $settings['booking_mode'],
            'slots' => $slots,
        ];
    }

    public function patientRegisters(object $account): array
    {
        if (!Schema::hasTable('register_records')) {
            return [];
        }

        $records = RegisterRecord::with(['doctor:id,real_name', 'department:id,name'])
            ->where('clinic_id', $account->clinic_id)
            ->where('patient_id', $account->patient_id)
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return $records->map(fn (RegisterRecord $record) => $this->formatRegister($record))->values()->all();
    }

    public function createRegister(object $account, array $input): array
    {
        $clinicId = (int) $account->clinic_id;
        $patientId = (int) $account->patient_id;
        $doctorId = (int) $input['doctor_id'];
        $visitDate = (string) $input['visit_date'];
        $timePeriod = (string) $input['time_period'];
        $visitTime = isset($input['visit_time']) && $input['visit_time'] !== '' ? (string) $input['visit_time'] : null;
        $precheckNote = isset($input['precheck_note']) ? trim((string) $input['precheck_note']) : '';

        $deptId = $this->resolveDeptForDoctor($clinicId, $doctorId);
        if (!$deptId) {
            throw ValidationException::withMessages(['doctor_id' => '请选择本诊所可挂号的医生']);
        }

        $settings = $this->clinicSettings($clinicId);
        if (!$settings['booking_enabled']) {
            throw ValidationException::withMessages(['visit_date' => '诊所暂未开放线上预约']);
        }
        if (!$this->isDateReleased($visitDate, $settings)) {
            throw ValidationException::withMessages(['visit_date' => '该日期尚未放号']);
        }

        $resolved = $this->resolveScheduleForDate($clinicId, $doctorId, $visitDate, $settings);
        if (!$resolved['scheduled']) {
            throw ValidationException::withMessages(['visit_date' => $resolved['reason']]);
        }

        $schedule = $resolved['schedule'];
        $periodStart = $schedule[$timePeriod.'_start'] ?? null;
        $periodEnd = $schedule[$timePeriod.'_end'] ?? null;
        $periodLabel = ['am' => '上午', 'pm' => '下午', 'night' => '晚上'][$timePeriod] ?? $timePeriod;
        if (empty($periodStart) || empty($periodEnd)) {
            throw ValidationException::withMessages(['time_period' => "该医生{$periodLabel}没有排班，请选择其他时段"]);
        }

        $startShort = substr((string) $periodStart, 0, 5);
        $endShort = substr((string) $periodEnd, 0, 5);
        $deadline = Carbon::parse($visitDate.' '.$endShort)->subMinutes((int) $settings['expiry_minutes']);
        if (now()->gte($deadline)) {
            throw ValidationException::withMessages(['time_period' => '该时段已停止预约，请选择其他时段']);
        }

        if ($settings['booking_mode'] === 'interval') {
            $validTimes = $this->intervalTimes($visitDate, $startShort, $endShort, (int) $settings['booking_interval'], (int) $settings['expiry_minutes']);
            if (!$visitTime || !in_array($visitTime, $validTimes, true)) {
                throw ValidationException::withMessages(['visit_time' => '请选择有效的预约时间点']);
            }
        }

        $maxSlots = (int) ($schedule['shift_details'][$timePeriod]['quota'] ?? match ($timePeriod) {
            'am' => $settings['morning_slots'],
            'pm' => $settings['afternoon_slots'],
            'night' => $settings['evening_slots'],
            default => 0,
        });

        $fee = $this->doctorFee($clinicId, $doctorId, $settings);
        $visitKind = !empty($input['visit_kind'])
            ? (string) $input['visit_kind']
            : ($this->hasHistoricalVisit($clinicId, $patientId) ? '复诊' : '初诊');

        $record = DB::transaction(function () use (
            $account, $clinicId, $patientId, $deptId, $doctorId, $visitDate, $timePeriod, $visitTime,
            $maxSlots, $periodLabel, $fee, $visitKind, $precheckNote
        ) {
            // Serialize submissions per patient account
            DB::table('patient_portal_accounts')->where('id', $account->id)->lockForUpdate()->first();

            $duplicate = RegisterRecord::where('clinic_id', $clinicId)
                ->where('patient_id', $patientId)
                ->where('doctor_id', $doctorId)
                ->whereDate('visit_date', $visitDate)
                ->whereNotIn('status', [4])
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['visit_date' => '您当天已预约该医生，请勿重复挂号']);
            }

            $usedSlots = RegisterRecord::where('clinic_id', $clinicId)
                ->where('doctor_id', $doctorId)
                ->whereDate('visit_date', $visitDate)
                ->where('time_period', $timePeriod)
                ->where('occupies_slot', true)
                ->whereNotIn('status', [4])
                ->lockForUpdate()
                ->count();
            if ($usedSlots >= $maxSlots) {
                throw ValidationException::withMessages(['time_period' => "该医生{$periodLabel}号源已满（{$maxSlots}个），请选择其他时段"]);
            }

            $dailyCount = RegisterRecord::where('clinic_id', $clinicId)
                ->whereDate('visit_date', $visitDate)
                ->lockForUpdate()
                ->count();
            $queueNo = str_pad((string) ($dailyCount + 1), 3, '0', STR_PAD_LEFT);

            $created = RegisterRecord::create([
                'clinic_id' => $clinicId,
                'patient_id' => $patientId,
                'dept_id' => $deptId,
                'doctor_id' => $doctorId,
                'type' => '普通',
                'register_type' => 'appointment',
                'visit_kind' => $visitKind,
                'fee' => $fee,
                'register_time' => now(),
                'visit_date' => $visitDate,
                'time_period' => $timePeriod,
                'visit_time' => $visitTime,
                'occupies_slot' => true,
                'queue_no' => $queueNo,
                'status' => 1,
                'cancel_reason' => null,
            ]);

            if ($precheckNote !== '' && Schema::hasTable('patient_portal_items')) {
                DB::table('patient_portal_items')->insert([
                    'clinic_id' => $clinicId,
                    'patient_id' => $patientId,
                    'kind' => 'precheck',
                    'title' => '挂号诊前补充（'.$visitDate.' '.$periodLabel.'）',
                    'content' => $precheckNote,
                    'visit_date' => $visitDate,
                    'period' => $timePeriod === 'am' ? 'am' : 'pm',
                    'status' => 'pending',
                    'published_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $created;
        });

        $record->load(['doctor:id,real_name', 'department:id,name']);
        $this->dispatchRegisterBroadcast($record->id, 'created');

        return $this->formatRegister($record);
    }

    public function cancelRegister(object $account, int $registerId, ?string $reason = null): array
    {
        $record = DB::transaction(function () use ($account, $registerId, $reason) {
            $item = RegisterRecord::where('id', $registerId)
                ->where('clinic_id', $account->clinic_id)
                ->where('patient_id', $account->patient_id)
                ->lockForUpdate()
                ->first();
            abort_unless($item, 404, '挂号记录不存在');
            abort_unless((int) $item->status === 1, 409, '仅待就诊状态的挂号支持自助取消');

            $item->update([
                'status' => 4,
                'cancel_reason' => trim((string) ($reason ?: '患者小程序自助取消')),
            ]);

            return $item->fresh(['doctor:id,real_name', 'department:id,name']);
        });

        $this->dispatchRegisterBroadcast($record->id, 'cancelled');

        return $this->formatRegister($record);
    }

    public function create(object $account, array $input): int
    {
        $title = ['appointment' => '预约申请', 'precheck' => '就诊前补充', 'question' => '诊后问题反馈'][$input['kind']];

        $id = DB::transaction(function () use ($account, $input, $title) {
            // Serialize submissions for this account; retries cannot reserve the same request twice.
            DB::table('patient_portal_accounts')->where('id', $account->id)->lockForUpdate()->first();
            if ($input['kind'] === 'appointment') {
                if ($this->items($account)->where('kind', 'appointment')->where('status', '!=', 'cancelled')
                    ->where('visit_date', $input['visit_date'])->exists()) {
                    throw ValidationException::withMessages(['visit_date' => '当天已有预约申请，请先查看或取消']);
                }
            }
            return DB::table('patient_portal_items')->insertGetId([
                'clinic_id' => $account->clinic_id, 'patient_id' => $account->patient_id,
                'kind' => $input['kind'], 'title' => $title,
                'content' => $input['content'], 'visit_date' => $input['visit_date'] ?? null,
                'period' => $input['period'] ?? null, 'status' => 'pending',
                'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        app(PatientAiDoctorService::class)->ingestPortalMessage(
            (int) $account->clinic_id,
            (int) $account->patient_id,
            $title,
            (string) $input['content']
        );

        return $id;
    }

    public function action(object $account, int $id, string $action): void
    {
        $needsHelpItem = null;
        DB::transaction(function () use ($account, $id, $action, &$needsHelpItem) {
            $item = $this->items($account)->where('id', $id)->whereNotNull('published_at')->lockForUpdate()->first();
            abort_unless($item, 404);
            $changes = ['updated_at' => now()];
            if ($action === 'read') {
                $changes['read_at'] = now();
            } elseif ($action === 'cancel') {
                abort_unless($item->kind === 'appointment' && in_array($item->status, ['pending', 'cancelled']), 409, '当前申请不能取消，请联系诊所');
                $changes['status'] = 'cancelled';
            } else {
                abort_unless($item->kind === 'care', 409);
                $changes['status'] = $action === 'understood' ? 'understood' : 'needs_help';
                if ($action === 'needs_help') {
                    $needsHelpItem = $item;
                }
            }
            $this->items($account)->where('id', $id)->update($changes);
        });

        if ($needsHelpItem !== null) {
            app(PatientAiDoctorService::class)->ingestPortalMessage(
                (int) $account->clinic_id,
                (int) $account->patient_id,
                '诊后事项需要解释',
                "我对「{$needsHelpItem->title}」还有疑问，想请医生再解释一下。"
            );
        }
    }

    public function staffItems(int $clinicId, int $patientId)
    {
        return DB::table('patient_portal_items as i')->join('patient_infos as p', 'p.id', '=', 'i.patient_id')
            ->where('i.clinic_id', $clinicId)->when($patientId, fn ($query) => $query->where('i.patient_id', $patientId))
            ->orderByDesc('i.id')->paginate(30, ['i.*', 'p.name'])->items();
    }

    public function publish(int $clinicId, int $staffId, array $data): int
    {
        abort_unless(DB::table('patient_infos')->where('id', $data['patient_id'])
            ->where('clinic_id', $clinicId)->whereNull('deleted_at')->exists(), 404);
        return DB::table('patient_portal_items')->insertGetId([
            ...$data, 'clinic_id' => $clinicId, 'status' => 'published',
            'replied_by' => $staffId, 'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function reply(int $clinicId, int $staffId, int $id, string $reply): void
    {
        $changed = DB::table('patient_portal_items')->where('id', $id)->where('clinic_id', $clinicId)
            ->whereIn('status', ['pending', 'needs_help'])->update([
                'reply' => $reply, 'replied_by' => $staffId, 'status' => 'replied', 'updated_at' => now(),
            ]);
        abort_unless($changed, 409, '记录不存在或已经处理');
    }

    private function profileData(int $patientId): array
    {
        $wanted = ['id', 'name', 'gender', 'age', 'birth_date', 'phone', 'address', 'allergy_history', 'past_history'];
        $columns = array_values(array_filter($wanted, fn (string $col) => Schema::hasColumn('patient_infos', $col)));
        $row = DB::table('patient_infos')->where('id', $patientId)->first($columns);
        abort_unless($row, 401, '患者档案不可用');

        $birthDate = $row->birth_date ?? null;
        $age = isset($row->age) && $row->age !== null
            ? (int) $row->age
            : ($birthDate ? max(0, Carbon::parse($birthDate)->age) : null);

        return [
            'id' => (int) ($row->id ?? $patientId),
            'name' => (string) ($row->name ?? ''),
            'gender' => (int) ($row->gender ?? 1),
            'age' => $age,
            'birth_date' => $birthDate ? substr((string) $birthDate, 0, 10) : '',
            'phone' => (string) ($row->phone ?? ''),
            'address' => (string) ($row->address ?? ''),
            'allergy_history' => (string) ($row->allergy_history ?? ''),
            'past_history' => (string) ($row->past_history ?? ''),
        ];
    }

    private function clinicSettings(int $clinicId): array
    {
        if (!Schema::hasTable('clinic_settings')) {
            return ClinicSetting::defaults();
        }
        return ClinicSetting::valuesForClinic($clinicId);
    }

    private function availableDates(array $settings): array
    {
        $releaseDays = max(1, min(14, (int) ($settings['release_days'] ?? 3)));
        $weekNames = ['周日', '周一', '周二', '周三', '周四', '周五', '周六'];
        $dates = [];
        for ($i = 0; $i <= $releaseDays; $i++) {
            $date = today()->addDays($i);
            $dateStr = $date->toDateString();
            if (!$this->isDateReleased($dateStr, $settings)) {
                continue;
            }
            $dayLabel = match ($i) {
                0 => '今天',
                1 => '明天',
                2 => '后天',
                default => $weekNames[$date->dayOfWeek],
            };
            $dates[] = [
                'date' => $dateStr,
                'short' => $date->format('m-d'),
                'label' => $dayLabel,
                'weekday' => $weekNames[$date->dayOfWeek],
            ];
        }
        return $dates;
    }

    private function isDateReleased(string $visitDate, array $settings): bool
    {
        $releaseDays = (int) ($settings['release_days'] ?? 3);
        $releaseTime = (string) ($settings['release_time'] ?? '23:00');
        $releaseAt = Carbon::parse($visitDate)->subDays($releaseDays)->setTimeFromTimeString($releaseTime);
        return now()->gte($releaseAt);
    }

    private function resolveDeptForDoctor(int $clinicId, int $doctorId): ?int
    {
        if (!Schema::hasTable('dept_doctor_relations') || !Schema::hasTable('clinic_departments')) {
            return null;
        }
        $deptId = DeptDoctorRelation::where('doctor_id', $doctorId)
            ->whereNull('deleted_at')
            ->whereHas('department', fn ($query) => $query->where('clinic_id', $clinicId)->whereNull('deleted_at'))
            ->orderByDesc('is_primary')
            ->value('dept_id');

        return $deptId ? (int) $deptId : null;
    }

    private function resolveScheduleForDate(int $clinicId, int $doctorId, string $visitDate, array $settings): array
    {
        $hasScheduleTables = Schema::hasTable('employee_week_schedules') && Schema::hasTable('employee_temp_schedules');
        $schedule = $hasScheduleTables
            ? $this->scheduleService->getMergedScheduleForDate($clinicId, $doctorId, $visitDate)
            : null;

        if ($schedule) {
            if ((int) $schedule['status'] !== 1) {
                return ['scheduled' => false, 'reason' => '该医生当天休息停诊', 'schedule' => null];
            }
            return ['scheduled' => true, 'reason' => null, 'schedule' => $schedule];
        }

        // Only treat the doctor as actively scheduled when weekly shifts or today/future temporary shifts exist.
        $hasAnyConfiguredSchedule = $hasScheduleTables && (
            EmployeeWeekSchedule::where('clinic_id', $clinicId)->where('doctor_id', $doctorId)->exists()
            || EmployeeTempSchedule::where('clinic_id', $clinicId)
                ->where('doctor_id', $doctorId)
                ->whereDate('schedule_date', '>=', today()->toDateString())
                ->exists()
        );
        if ($hasAnyConfiguredSchedule) {
            return ['scheduled' => false, 'reason' => '该医生当天未排班', 'schedule' => null];
        }

        // Single-doctor clinic fallback: derive default periods from clinic schedule_shifts when no shifts are configured yet.
        $fallback = ['status' => 1, 'shift_details' => []];
        foreach ((array) ($settings['schedule_shifts'] ?? []) as $shift) {
            $period = $shift['period'] ?? null;
            if (!in_array($period, ['am', 'pm', 'night'], true)) {
                continue;
            }
            if (!empty($shift['start']) && !empty($shift['end'])) {
                $fallback[$period.'_start'] = $shift['start'];
                $fallback[$period.'_end'] = $shift['end'];
            }
        }
        if (empty($fallback['am_start']) && empty($fallback['pm_start']) && empty($fallback['night_start'])) {
            $fallback['am_start'] = '08:00';
            $fallback['am_end'] = '12:00';
            $fallback['pm_start'] = '14:00';
            $fallback['pm_end'] = '18:00';
        }

        return ['scheduled' => true, 'reason' => null, 'schedule' => $fallback];
    }

    private function intervalTimes(string $visitDate, string $start, string $end, int $interval, int $expiryMinutes): array
    {
        $step = max(5, $interval);
        $cursor = Carbon::parse($visitDate.' '.$start);
        $limit = Carbon::parse($visitDate.' '.$end);
        $cutoff = now()->addMinutes($expiryMinutes);
        $times = [];
        while ($cursor->lt($limit)) {
            if ($cursor->gt($cutoff)) {
                $times[] = $cursor->format('H:i');
            }
            $cursor->addMinutes($step);
        }
        return $times;
    }

    private function doctorFee(int $clinicId, int $doctorId, array $settings): float
    {
        if (Schema::hasTable('doctor_consultation_fees')) {
            $custom = DoctorConsultationFee::where('clinic_id', $clinicId)
                ->where('doctor_id', $doctorId)
                ->value('price');
            if ($custom !== null) {
                return (float) $custom;
            }
        }
        return (float) ($settings['registration_fee'] ?? 0) + (float) ($settings['consultation_fee'] ?? 0);
    }

    private function hasHistoricalVisit(int $clinicId, int $patientId): bool
    {
        if (!Schema::hasTable('register_records')) {
            return false;
        }
        return RegisterRecord::where('clinic_id', $clinicId)
            ->where('patient_id', $patientId)
            ->where('status', 3)
            ->exists();
    }

    private function formatRegister(RegisterRecord $record): array
    {
        $visitDate = $record->visit_date instanceof Carbon
            ? $record->visit_date->toDateString()
            : substr((string) $record->visit_date, 0, 10);
        $periodLabels = ['am' => '上午', 'pm' => '下午', 'night' => '晚上'];
        $statusLabels = [
            1 => '待就诊',
            2 => '就诊中',
            3 => '已完成',
            4 => '已取消',
            5 => '检查暂挂',
        ];
        $status = (int) $record->status;

        $aheadCount = 0;
        if ($status === 1 && $visitDate === today()->toDateString()) {
            $aheadCount = RegisterRecord::where('clinic_id', $record->clinic_id)
                ->where('doctor_id', $record->doctor_id)
                ->whereDate('visit_date', $visitDate)
                ->whereIn('status', [1, 2])
                ->where('id', '<', $record->id)
                ->count();
        }

        return [
            'id' => (int) $record->id,
            'queue_no' => (string) $record->queue_no,
            'doctor_id' => (int) $record->doctor_id,
            'doctor_name' => (string) ($record->doctor?->real_name ?? '值班医师'),
            'dept_id' => (int) $record->dept_id,
            'dept_name' => (string) ($record->department?->name ?? '全科'),
            'visit_date' => $visitDate,
            'time_period' => (string) $record->time_period,
            'period_label' => $periodLabels[$record->time_period] ?? (string) $record->time_period,
            'visit_time' => $record->visit_time ? substr((string) $record->visit_time, 0, 5) : null,
            'visit_kind' => (string) ($record->visit_kind ?? '初诊'),
            'fee' => number_format((float) $record->fee, 2, '.', ''),
            'status' => $status,
            'status_label' => $statusLabels[$status] ?? '未知状态',
            'ahead_count' => $aheadCount,
            'can_cancel' => $status === 1,
            'cancel_reason' => $record->cancel_reason,
            'register_time' => $record->register_time ? $record->register_time->format('Y-m-d H:i') : '',
        ];
    }

    private function dispatchRegisterBroadcast(int $registerId, string $action): void
    {
        try {
            BroadcastRegisterUpdateJob::dispatch($registerId, $action);
        } catch (\Throwable $e) {
            Log::warning('Patient portal register broadcast skipped', [
                'register_id' => $registerId,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
