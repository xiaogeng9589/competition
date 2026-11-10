<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientPortalService
{
    public function clinic(): object
    {
        return DB::table('clinic_infos')->where('clinic_code', config('patient_portal.clinic_code'))
            ->whereNull('deleted_at')->firstOrFail();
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
        $profile = DB::table('patient_infos')->where('id', $account->patient_id)
            ->first(['name', 'gender', 'phone', 'allergy_history']);
        $items = $this->items($account)->whereNotNull('published_at')->orderByDesc('id')->get([
            'id', 'kind', 'title', 'content', 'status', 'visit_date', 'period', 'reply', 'read_at', 'created_at',
        ]);
        return ['profile' => $profile, 'items' => $items];
    }

    public function create(object $account, array $input): int
    {
        return DB::transaction(function () use ($account, $input) {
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
                'kind' => $input['kind'], 'title' => ['appointment' => '预约申请', 'precheck' => '就诊前补充', 'question' => '诊后问题反馈'][$input['kind']],
                'content' => $input['content'], 'visit_date' => $input['visit_date'] ?? null,
                'period' => $input['period'] ?? null, 'status' => 'pending',
                'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function action(object $account, int $id, string $action): void
    {
        DB::transaction(function () use ($account, $id, $action) {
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
            }
            $this->items($account)->where('id', $id)->update($changes);
        });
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

}
