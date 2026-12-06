<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Services\PatientAiDoctorService;
use App\Services\PatientPortalService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientPortalController extends Controller
{
    public function __construct(
        private PatientPortalService $portal,
        private PatientAiDoctorService $aiDoctor,
    ) {}

    public function clinic()
    {
        $clinic = $this->portal->clinic();
        $photos = $this->normalizeClinicPhotos($clinic->clinic_photos ?? null);

        return $this->success('获取成功', ['clinic' => [
            'id' => (int) $clinic->id,
            'name' => $clinic->name,
            'short_name' => $clinic->short_name ?? '',
            'scope' => $clinic->scope ?? '',
            'address' => $clinic->address,
            'phone' => $clinic->phone ?? '',
            'hours' => $clinic->hours ?? '',
            'description' => $clinic->description ?? '',
            'logo' => $clinic->logo ?? '',
            'audit_status' => (int) ($clinic->audit_status ?? 0),
            'medical_institution_code' => $clinic->medical_institution_code ?? '',
            'clinic_photos' => $photos,
            'front_photo' => $photos[0]['url'] ?? '',
        ], 'demo_enabled' => (bool) config('patient_portal.demo_enabled')]);
    }

    /**
     * @return array<int, array{url: string, type: string}>
     */
    private function normalizeClinicPhotos(mixed $raw): array
    {
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }

        $rank = ['front' => 0, 'interior' => 1, 'other' => 2];
        $photos = [];
        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $url = trim((string) ($item['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            $type = (string) ($item['type'] ?? 'other');
            if (!array_key_exists($type, $rank)) {
                $type = 'other';
            }
            $photos[] = ['url' => $url, 'type' => $type];
        }

        usort($photos, fn (array $a, array $b) => ($rank[$a['type']] ?? 2) <=> ($rank[$b['type']] ?? 2));

        return array_values($photos);
    }

    public function doctors()
    {
        return $this->success('获取成功', $this->portal->doctors());
    }

    public function slots(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => 'required|integer|min:1',
            'visit_date' => 'required|date_format:Y-m-d',
        ]);
        return $this->success('获取成功', $this->portal->slots((int) $data['doctor_id'], (string) $data['visit_date']));
    }

    public function login(Request $request)
    {
        return $this->success('登录成功', $this->portal->login($request->validate([
            'username' => 'required|string|max:60', 'password' => 'required|string|max:100',
        ])));
    }

    public function phoneLogin(Request $request)
    {
        return $this->success('登录成功', $this->portal->phoneLogin($request->validate([
            'phone' => ['required', 'string', 'regex:/^1\d{10}$/'],
            'code' => ['required', 'string', 'max:12'],
            'name' => ['nullable', 'string', 'max:50'],
        ], [
            'phone.regex' => '请输入正确的11位手机号',
        ])));
    }

    public function me(Request $request)
    {
        return $this->success('获取成功', $this->portal->snapshot($this->portal->account($request)));
    }

    public function updateProfile(Request $request)
    {
        $account = $this->portal->account($request);
        $data = $request->validate([
            'gender' => 'sometimes|integer|in:1,2',
            'birth_date' => 'sometimes|nullable|date_format:Y-m-d|before_or_equal:today',
            'address' => 'sometimes|nullable|string|max:200',
            'allergy_history' => 'sometimes|nullable|string|max:500',
            'past_history' => 'sometimes|nullable|string|max:500',
        ]);
        return $this->success('健康档案已更新', [
            'profile' => $this->portal->updateProfile($account, $data),
        ]);
    }

    public function logout(Request $request)
    {
        DB::table('patient_portal_sessions')->where('token_hash', hash('sha256', $request->bearerToken() ?? ''))->delete();
        return $this->success();
    }

    public function registers(Request $request)
    {
        $account = $this->portal->account($request);
        return $this->success('获取成功', ['list' => $this->portal->patientRegisters($account)]);
    }

    public function createRegister(Request $request)
    {
        $account = $this->portal->account($request);
        $data = $request->validate([
            'doctor_id' => 'required|integer|min:1',
            'visit_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'time_period' => 'required|in:am,pm,night',
            'visit_time' => 'nullable|date_format:H:i',
            'visit_kind' => 'nullable|in:初诊,复诊',
            'precheck_note' => 'nullable|string|max:1000',
        ]);
        return $this->created('预约挂号成功', [
            'register' => $this->portal->createRegister($account, $data),
        ]);
    }

    public function cancelRegister(Request $request, int $id)
    {
        $account = $this->portal->account($request);
        $data = $request->validate([
            'reason' => 'nullable|string|max:200',
        ]);
        return $this->success('已取消挂号', [
            'register' => $this->portal->cancelRegister($account, $id, $data['reason'] ?? null),
        ]);
    }

    public function store(Request $request)
    {
        $account = $this->portal->account($request);
        $data = $request->validate([
            'kind' => 'required|in:appointment,precheck,question', 'content' => 'required|string|min:2|max:2000',
            'visit_date' => 'exclude_unless:kind,appointment|required|date_format:Y-m-d|after_or_equal:today|before_or_equal:'.now()->addDays(14)->toDateString(),
            'period' => 'exclude_unless:kind,appointment|required|in:am,pm',
        ]);
        return $this->created('已提交，等待诊所处理', ['id' => $this->portal->create($account, $data)]);
    }

    public function action(Request $request, int $id)
    {
        $account = $this->portal->account($request);
        $input = $request->validate(['action' => 'required|in:read,cancel,understood,needs_help']);
        $this->portal->action($account, $id, $input['action']);
        return $this->success();
    }

    public function inbox(Request $request)
    {
        return $this->success('获取成功', ['list' => $this->portal->staffItems((int) $request->user()->clinic_id, $request->integer('patient_id'))]);
    }

    public function publish(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|integer', 'kind' => 'required|in:visit,care,message',
            'title' => 'required|string|max:120', 'content' => 'required|string|max:2000',
        ]);
        $id = $this->portal->publish((int) $request->user()->clinic_id, (int) $request->user()->id, $data);
        return $this->created('已发布给患者', ['id' => $id]);
    }

    public function reply(Request $request, int $id)
    {
        $data = $request->validate(['reply' => 'required|string|max:2000']);
        $this->portal->reply((int) $request->user()->clinic_id, (int) $request->user()->id, $id, $data['reply']);
        return $this->success();
    }

    public function aiDoctorSession(Request $request)
    {
        $account = $this->portal->account($request);
        return $this->success('获取成功', $this->aiDoctor->getOrCreatePatientSession($account));
    }

    public function aiDoctorSend(Request $request)
    {
        $account = $this->portal->account($request);
        $data = $request->validate([
            'content' => 'required|string|min:1|max:1000',
            'scenario' => 'nullable|string|in:pre_visit,medication,diet_care,symptom_check',
        ]);
        return $this->success('发送成功', $this->aiDoctor->sendPatientMessage($account, (string) $data['content'], $data['scenario'] ?? null));
    }

    public function aiDoctorHandoff(Request $request)
    {
        $account = $this->portal->account($request);
        $data = $request->validate([
            'reason' => 'nullable|string|max:200',
        ]);
        return $this->success('已为您转接本诊所医师', $this->aiDoctor->requestManualHandoff($account, $data['reason'] ?? null));
    }

    public function aiDoctorResume(Request $request)
    {
        $account = $this->portal->account($request);
        return $this->success('已恢复 AI 身边医生', $this->aiDoctor->resumeAiByPatient($account));
    }

    public function aiHandoffList(Request $request)
    {
        $clinicId = $this->resolveStaffClinicId($request);
        return $this->success('获取成功', $this->aiDoctor->staffList($clinicId));
    }

    public function aiHandoffDetail(Request $request, int $sessionId)
    {
        $clinicId = $this->resolveStaffClinicId($request);
        return $this->success('获取成功', $this->aiDoctor->staffDetail($clinicId, $sessionId));
    }

    public function aiHandoffReply(Request $request, int $sessionId)
    {
        $clinicId = $this->resolveStaffClinicId($request);
        $data = $request->validate([
            'content' => 'required|string|min:1|max:2000',
        ]);
        return $this->success('已回复患者', $this->aiDoctor->staffReply($clinicId, $request->user(), $sessionId, (string) $data['content']));
    }

    public function aiHandoffResolve(Request $request, int $sessionId)
    {
        $clinicId = $this->resolveStaffClinicId($request);
        return $this->success('已结单并交回 AI 身边医生', $this->aiDoctor->staffResolve($clinicId, $request->user(), $sessionId));
    }

    public function aiHandoffDraft(Request $request, int $sessionId)
    {
        $clinicId = $this->resolveStaffClinicId($request);
        return $this->success('生成成功', $this->aiDoctor->generateDoctorDraftWithBaichuan($clinicId, $request->user(), $sessionId));
    }

    private function resolveStaffClinicId(Request $request): int
    {
        if (app()->bound(WorkspaceContext::class)) {
            $ctxId = (int) (app(WorkspaceContext::class)->clinicId ?? 0);
            if ($ctxId > 0) {
                return $ctxId;
            }
        }
        return (int) $request->user()->clinic_id;
    }
}
