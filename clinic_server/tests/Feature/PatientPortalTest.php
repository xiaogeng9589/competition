<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config(['patient_portal.demo_enabled' => true, 'patient_portal.clinic_code' => 'PORTAL-TEST']);
    Schema::create('personal_access_tokens', function (Blueprint $t) {
        $t->id();
        $t->string('token');
    });
    Schema::create('clinic_infos', function (Blueprint $t) {
        $t->id();
        $t->string('clinic_code');
        $t->string('name');
        $t->string('address');
        $t->softDeletes();
    });
    Schema::create('patient_infos', function (Blueprint $t) {
        $t->id();
        $t->integer('clinic_id');
        $t->string('name');
        $t->integer('gender');
        $t->integer('age')->nullable();
        $t->date('birth_date')->nullable();
        $t->string('phone');
        $t->string('address')->nullable();
        $t->text('allergy_history')->nullable();
        $t->text('past_history')->nullable();
        $t->timestamps();
        $t->softDeletes();
    });
    (require database_path('migrations/2026_11_10_000001_create_patient_portal_tables.php'))->up();
    DB::table('clinic_infos')->insert(['id' => 1, 'clinic_code' => 'PORTAL-TEST', 'name' => '测试诊所', 'address' => '虚构地址']);
    foreach ([1, 2] as $id) {
        DB::table('patient_infos')->insert(['id' => $id, 'clinic_id' => 1, 'name' => '虚构患者'.$id, 'gender' => 1, 'phone' => '1990000000'.$id]);
        DB::table('patient_portal_accounts')->insert(['id' => $id, 'clinic_id' => 1, 'patient_id' => $id, 'username' => 'patient'.$id, 'password' => Hash::make('test-password')]);
        DB::table('patient_portal_items')->insert(['id' => $id, 'clinic_id' => 1, 'patient_id' => $id, 'kind' => 'care', 'title' => '本人事项', 'content' => '演示服务', 'status' => 'published', 'published_at' => now()]);
    }
});

function portalToken($test, int $id = 1): string
{
    return $test->postJson('/api/patient-portal/login', ['username' => 'patient'.$id, 'password' => 'test-password'])->assertOk()->json('data.token');
}

function setupRegisterTables(): void
{
    Schema::create('clinic_departments', function (Blueprint $t) {
        $t->id();
        $t->integer('clinic_id');
        $t->string('name');
        $t->softDeletes();
    });
    Schema::create('users', function (Blueprint $t) {
        $t->id();
        $t->integer('clinic_id')->nullable();
        $t->string('real_name');
        $t->integer('status')->default(1);
        $t->softDeletes();
    });
    Schema::create('dept_doctor_relations', function (Blueprint $t) {
        $t->id();
        $t->integer('dept_id');
        $t->integer('doctor_id');
        $t->integer('is_primary')->default(1);
        $t->softDeletes();
    });
    Schema::create('doctor_consultation_fees', function (Blueprint $t) {
        $t->id();
        $t->integer('clinic_id');
        $t->integer('doctor_id');
        $t->decimal('price', 10, 2)->default(15);
        $t->decimal('cost', 10, 2)->default(0);
        $t->string('insurance_code')->nullable();
        $t->timestamps();
    });
    Schema::create('clinic_settings', function (Blueprint $t) {
        $t->id();
        $t->integer('clinic_id');
        $t->decimal('registration_fee', 10, 2)->default(10);
        $t->decimal('consultation_fee', 10, 2)->default(0);
        $t->integer('morning_slots')->default(8);
        $t->integer('afternoon_slots')->default(12);
        $t->integer('evening_slots')->default(6);
        $t->string('booking_mode')->default('period');
        $t->integer('booking_interval')->default(30);
        $t->boolean('booking_enabled')->default(true);
        $t->integer('release_days')->default(3);
        $t->string('release_time')->default('00:00');
        $t->integer('expiry_minutes')->default(0);
        $t->json('schedule_shifts')->nullable();
        $t->timestamps();
        $t->softDeletes();
    });
    Schema::create('employee_week_schedules', function (Blueprint $t) {
        $t->id();
        $t->integer('clinic_id');
        $t->integer('doctor_id');
        $t->integer('dept_id')->nullable();
        $t->integer('weekday');
        $t->integer('status')->default(1);
        $t->string('am_start')->nullable();
        $t->string('am_end')->nullable();
        $t->string('pm_start')->nullable();
        $t->string('pm_end')->nullable();
        $t->string('night_start')->nullable();
        $t->string('night_end')->nullable();
        $t->string('remark')->nullable();
        $t->json('shift_details')->nullable();
        $t->timestamps();
        $t->softDeletes();
    });
    Schema::create('employee_temp_schedules', function (Blueprint $t) {
        $t->id();
        $t->integer('clinic_id');
        $t->integer('doctor_id');
        $t->integer('dept_id')->nullable();
        $t->date('schedule_date');
        $t->integer('status')->default(1);
        $t->string('am_start')->nullable();
        $t->string('am_end')->nullable();
        $t->string('pm_start')->nullable();
        $t->string('pm_end')->nullable();
        $t->string('night_start')->nullable();
        $t->string('night_end')->nullable();
        $t->string('remark')->nullable();
        $t->json('shift_details')->nullable();
        $t->timestamps();
        $t->softDeletes();
    });
    Schema::create('register_records', function (Blueprint $t) {
        $t->id();
        $t->integer('clinic_id');
        $t->integer('patient_id');
        $t->integer('dept_id');
        $t->integer('doctor_id');
        $t->string('type')->default('普通');
        $t->string('register_type')->default('appointment');
        $t->string('visit_kind')->default('初诊');
        $t->decimal('fee', 10, 2)->default(10);
        $t->timestamp('register_time')->nullable();
        $t->date('visit_date');
        $t->string('time_period');
        $t->string('visit_time')->nullable();
        $t->boolean('occupies_slot')->default(true);
        $t->string('queue_no');
        $t->integer('status')->default(1);
        $t->string('cancel_reason')->nullable();
        $t->timestamps();
        $t->softDeletes();
    });

    DB::table('clinic_departments')->insert(['id' => 10, 'clinic_id' => 1, 'name' => '全科']);
    DB::table('users')->insert(['id' => 20, 'clinic_id' => 1, 'real_name' => '林医生', 'status' => 1]);
    DB::table('dept_doctor_relations')->insert(['dept_id' => 10, 'doctor_id' => 20, 'is_primary' => 1]);
    DB::table('doctor_consultation_fees')->insert(['clinic_id' => 1, 'doctor_id' => 20, 'price' => 18.00, 'cost' => 0]);
    DB::table('clinic_settings')->insert([
        'clinic_id' => 1,
        'morning_slots' => 5,
        'afternoon_slots' => 6,
        'evening_slots' => 4,
        'booking_mode' => 'period',
        'booking_enabled' => true,
        'release_days' => 3,
        'release_time' => '00:00',
        'expiry_minutes' => 0,
    ]);
}

test('patient sessions require credentials expire and are revoked on logout', function () {
    $this->getJson('/api/patient-portal/me')->assertUnauthorized();
    $this->postJson('/api/patient-portal/login', ['username' => 'patient1', 'password' => 'wrong'])->assertUnprocessable();
    $token = portalToken($this);
    expect(DB::table('patient_portal_sessions')->value('token_hash'))->not->toBe($token);
    $this->withToken($token)->getJson('/api/patient-portal/me')->assertOk()->assertJsonPath('data.profile.name', '虚构患者1');
    $this->withToken($token)->postJson('/api/patient-portal/logout')->assertOk();
    $this->withToken($token)->getJson('/api/patient-portal/me')->assertUnauthorized();
    $token = portalToken($this);
    DB::table('patient_portal_sessions')->update(['expires_at' => now()->subMinute()]);
    $this->withToken($token)->getJson('/api/patient-portal/me')->assertUnauthorized();
});

test('patients cannot see unpublished items or operate on another patient', function () {
    DB::table('patient_portal_items')->insert(['clinic_id' => 1, 'patient_id' => 1, 'kind' => 'visit', 'title' => '内部草稿', 'content' => '不可见', 'status' => 'draft']);
    $token = portalToken($this);
    $this->withToken($token)->getJson('/api/patient-portal/me?patient_id=2')->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.id', 1);
    $this->withToken($token)->postJson('/api/patient-portal/items/2/action', ['action' => 'understood'])->assertNotFound();
    $this->withToken($token)->postJson('/api/patient-portal/items/1/action', ['action' => 'understood'])->assertOk();
    expect(DB::table('patient_portal_items')->where('id', 2)->value('status'))->toBe('published');
});

test('appointment intent validates dates prevents duplicates and cancellation permits reapply', function () {
    $token = portalToken($this);
    $data = ['kind' => 'appointment', 'content' => '演示预约需求', 'visit_date' => today()->addDay()->toDateString(), 'period' => 'am', 'patient_id' => 2];
    $id = $this->withToken($token)->postJson('/api/patient-portal/items', $data)->assertCreated()->json('data.id');
    expect(DB::table('patient_portal_items')->where('id', $id)->value('patient_id'))->toBe(1);
    $this->withToken($token)->postJson('/api/patient-portal/items', $data)->assertUnprocessable();
    $this->withToken($token)->postJson('/api/patient-portal/items/'.$id.'/action', ['action' => 'cancel'])->assertOk();
    $this->withToken($token)->postJson('/api/patient-portal/items', $data)->assertCreated();
    $data['visit_date'] = today()->subDay()->toDateString();
    $this->withToken($token)->postJson('/api/patient-portal/items', $data)->assertUnprocessable();
    $data['visit_date'] = today()->addDays(15)->toDateString();
    $this->withToken($token)->postJson('/api/patient-portal/items', $data)->assertUnprocessable();
});

test('cross clinic patient and disabled demo login are rejected', function () {
    $token = portalToken($this);
    DB::table('patient_portal_accounts')->where('id', 1)->update(['clinic_id' => 2]);
    $this->withToken($token)->getJson('/api/patient-portal/me')->assertUnauthorized();
    config(['patient_portal.demo_enabled' => false]);
    $this->postJson('/api/patient-portal/login', ['username' => 'patient2', 'password' => 'test-password'])->assertForbidden();
});

test('login is rate limited independently from reading patient data', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/patient-portal/login', ['username' => 'patient1', 'password' => 'incorrect'])->assertUnprocessable();
    }
    $this->postJson('/api/patient-portal/login', ['username' => 'patient1', 'password' => 'incorrect'])->assertStatus(429);
});

test('staff publish and reply close the patient loop within the same clinic', function () {
    $service = app(\App\Services\PatientPortalService::class);
    $token = portalToken($this);
    $id = $this->withToken($token)->postJson('/api/patient-portal/items', ['kind' => 'question', 'content' => '请解释这项服务'])->assertCreated()->json('data.id');
    $service->reply(1, 99, $id, '已收到，请携带就诊资料。');
    $published = $service->publish(1, 99, ['patient_id' => 1, 'kind' => 'care', 'title' => '复诊资料', 'content' => '带好既往检查报告。']);
    $response = $this->withToken($token)->getJson('/api/patient-portal/me')->assertOk();
    expect(collect($response->json('data.items'))->firstWhere('id', $id)['reply'])->toBe('已收到，请携带就诊资料。');
    expect(collect($response->json('data.items'))->firstWhere('id', $published)['title'])->toBe('复诊资料');
    expect(fn () => $service->publish(2, 99, ['patient_id' => 1, 'kind' => 'care', 'title' => '越权', 'content' => '禁止']))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    expect(fn () => $service->reply(2, 99, 1, '禁止'))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});

test('patient can view doctors slots book real register track queue and cancel to release slot', function () {
    setupRegisterTables();
    $token1 = portalToken($this, 1);
    $token2 = portalToken($this, 2);
    $visitDate = today()->addDay()->toDateString();

    $this->getJson('/api/patient-portal/doctors')
        ->assertOk()
        ->assertJsonPath('data.doctors.0.doctor_id', 20)
        ->assertJsonPath('data.doctors.0.name', '林医生')
        ->assertJsonPath('data.doctors.0.fee', '18.00');

    $this->getJson("/api/patient-portal/slots?doctor_id=20&visit_date={$visitDate}")
        ->assertOk()
        ->assertJsonPath('data.scheduled', true)
        ->assertJsonPath('data.slots.0.period', 'am')
        ->assertJsonPath('data.slots.0.remaining', 5);

    // Patient 2 registers first
    $reg2 = $this->withToken($token2)->postJson('/api/patient-portal/registers', [
        'doctor_id' => 20,
        'visit_date' => $visitDate,
        'time_period' => 'am',
    ])->assertCreated()->json('data.register');
    expect($reg2['queue_no'])->toBe('001');

    // Patient 1 registers second with precheck note
    $reg1 = $this->withToken($token1)->postJson('/api/patient-portal/registers', [
        'doctor_id' => 20,
        'visit_date' => $visitDate,
        'time_period' => 'am',
        'visit_kind' => '复诊',
        'precheck_note' => '咽痛两天，偶有干咳',
    ])->assertCreated()->json('data.register');
    expect($reg1['queue_no'])->toBe('002');
    expect($reg1['fee'])->toBe('18.00');

    // Remaining slots decremented from 5 to 3
    $this->getJson("/api/patient-portal/slots?doctor_id=20&visit_date={$visitDate}")
        ->assertOk()
        ->assertJsonPath('data.slots.0.remaining', 3);

    // Duplicate registration on same day + doctor rejected
    $this->withToken($token1)->postJson('/api/patient-portal/registers', [
        'doctor_id' => 20,
        'visit_date' => $visitDate,
        'time_period' => 'pm',
    ])->assertUnprocessable();

    // Patient 1 cannot cancel patient 2's registration
    $this->withToken($token1)->postJson('/api/patient-portal/registers/'.$reg2['id'].'/cancel')
        ->assertNotFound();

    // Snapshot includes real register and generated precheck item
    $me = $this->withToken($token1)->getJson('/api/patient-portal/me')->assertOk();
    expect($me->json('data.upcoming_register.queue_no'))->toBe('002');
    expect(collect($me->json('data.items'))->contains(fn ($i) => $i['kind'] === 'precheck' && str_contains($i['content'], '咽痛两天')))->toBeTrue();

    // Patient 1 cancels own registration and slot is released
    $this->withToken($token1)->postJson('/api/patient-portal/registers/'.$reg1['id'].'/cancel')
        ->assertOk()
        ->assertJsonPath('data.register.status', 4);

    $this->getJson("/api/patient-portal/slots?doctor_id=20&visit_date={$visitDate}")
        ->assertOk()
        ->assertJsonPath('data.slots.0.remaining', 4);

    // Rebooking after cancel succeeds
    $this->withToken($token1)->postJson('/api/patient-portal/registers', [
        'doctor_id' => 20,
        'visit_date' => $visitDate,
        'time_period' => 'am',
    ])->assertCreated();
});

test('patient can update own health profile without altering locked identity or another patient', function () {
    $token = portalToken($this, 1);
    $res = $this->withToken($token)->putJson('/api/patient-portal/profile', [
        'gender' => 2,
        'birth_date' => '1996-05-10',
        'address' => '梧州市万秀区示例路88号',
        'allergy_history' => '青霉素',
        'past_history' => '慢性咽炎',
        'name' => '越权改名',
        'phone' => '13800000000',
        'patient_id' => 2,
        'clinic_id' => 2,
    ])->assertOk();

    expect($res->json('data.profile.name'))->toBe('虚构患者1');
    expect($res->json('data.profile.phone'))->toBe('19900000001');
    expect($res->json('data.profile.gender'))->toBe(2);
    expect($res->json('data.profile.birth_date'))->toBe('1996-05-10');
    expect($res->json('data.profile.address'))->toBe('梧州市万秀区示例路88号');
    expect($res->json('data.profile.allergy_history'))->toBe('青霉素');
    expect($res->json('data.profile.past_history'))->toBe('慢性咽炎');
    expect($res->json('data.profile.age'))->toBeGreaterThanOrEqual(29);

    // Patient 2 remains untouched
    expect(DB::table('patient_infos')->where('id', 2)->value('allergy_history'))->toBeNull();
});

test('phone login resolves first clinic or X-Clinic-Id, matches existing db patients and auto creates new ones', function () {
    // Reject wrong verification code
    $this->postJson('/api/patient-portal/phone-login', [
        'phone' => '19900000001',
        'code' => '000000',
    ])->assertUnprocessable();

    // Existing DB patient logs in directly by phone without pre-seeded username
    $existing = $this->postJson('/api/patient-portal/phone-login', [
        'phone' => '19900000001',
        'code' => '123456',
    ])->assertOk()->json('data');
    expect($existing['is_new'])->toBeFalse();
    expect($existing['clinic_id'])->toBe(1);
    expect($existing['patient_id'])->toBe(1);
    $this->withToken($existing['token'])->getJson('/api/patient-portal/me')
        ->assertOk()
        ->assertJsonPath('data.profile.name', '虚构患者1');

    // Brand-new phone auto-creates patient_infos record in clinic 1
    $created = $this->postJson('/api/patient-portal/phone-login', [
        'phone' => '13900001122',
        'code' => '123456',
        'name' => '新来患者',
    ])->assertOk()->json('data');
    expect($created['is_new'])->toBeTrue();
    expect($created['clinic_id'])->toBe(1);
    expect(DB::table('patient_infos')->where('id', $created['patient_id'])->value('name'))->toBe('新来患者');
    $this->withToken($created['token'])->getJson('/api/patient-portal/me')
        ->assertOk()
        ->assertJsonPath('data.profile.name', '新来患者');

    // X-Clinic-Id header switches clinic context cleanly
    DB::table('clinic_infos')->insert(['id' => 2, 'clinic_code' => 'SECOND-002', 'name' => '第二诊所', 'address' => '二号路']);
    $this->withHeader('X-Clinic-Id', '2')->getJson('/api/patient-portal/clinic')
        ->assertOk()
        ->assertJsonPath('data.clinic.id', 2)
        ->assertJsonPath('data.clinic.name', '第二诊所');
});

it('exposes ordered clinic photos and doctor avatars for miniprogram display', function () {
    Schema::table('clinic_infos', function (Blueprint $t) {
        $t->json('clinic_photos')->nullable();
        $t->integer('audit_status')->default(0);
    });
    DB::table('clinic_infos')->where('id', 1)->update([
        'audit_status' => 2,
        'clinic_photos' => json_encode([
            ['url' => '/storage/clinic-photos/1/room.jpg', 'type' => 'interior'],
            ['url' => '/storage/clinic-photos/1/front.jpg', 'type' => 'front'],
        ]),
    ]);

    setupRegisterTables();
    Schema::table('users', function (Blueprint $t) {
        $t->string('avatar')->nullable();
    });
    DB::table('clinic_departments')->insert(['id' => 1, 'clinic_id' => 1, 'name' => '中医科']);
    DB::table('users')->insert([
        'id' => 11,
        'clinic_id' => 1,
        'real_name' => '林医生',
        'avatar' => '/storage/avatars/11/doc.jpg',
        'status' => 1,
    ]);
    DB::table('dept_doctor_relations')->insert(['dept_id' => 1, 'doctor_id' => 11, 'is_primary' => 1]);

    $this->getJson('/api/patient-portal/clinic')
        ->assertOk()
        ->assertJsonPath('data.clinic.audit_status', 2)
        ->assertJsonPath('data.clinic.front_photo', '/storage/clinic-photos/1/front.jpg')
        ->assertJsonPath('data.clinic.clinic_photos.0.type', 'front');

    $this->getJson('/api/patient-portal/doctors')
        ->assertOk()
        ->assertJsonPath('data.doctors.0.name', '林医生')
        ->assertJsonPath('data.doctors.0.avatar', '/storage/avatars/11/doc.jpg')
        ->assertJsonPath('data.doctors.0.on_duty_today', true);
});

test('doctor and AI share the consultation account but keep distinct message sources', function () {
    setupRegisterTables();
    (require database_path('migrations/2026_12_05_000001_create_patient_ai_doctor_tables.php'))->up();
    (require database_path('migrations/2026_12_14_190100_add_reply_account_to_patient_ai_messages.php'))->up();
    $service = app(\App\Services\PatientAiDoctorService::class);
    $account = DB::table('patient_portal_accounts')->find(1);
    $doctor = DB::table('users')->find(20);
    $session = $service->getOrCreatePatientSession($account);
    $detail = $service->staffReply(1, $doctor, $session['session']['id'], '已收到消息');
    $messages = $service->getOrCreatePatientSession($account)['messages'];

    expect(array_column($messages, 'sender_type'))->toBe(['ai', 'staff'])
        ->and(array_column($messages, 'sender_name'))->toBe(['林医生', '林医生'])
        ->and($detail['messages'])->toBe($messages)
        ->and(DB::table('patient_portal_ai_messages')->orderBy('id')->pluck('reply_account_id')->all())->toBe([20, 20])
        ->and($messages[0])->not->toHaveKey('reply_account_id');

    DB::table('patient_portal_ai_messages')->where('sender_type', 'ai')->update([
        'reply_account_id' => null, 'sender_name' => '林医生的 AI 助手',
    ]);
    $legacy = $service->getOrCreatePatientSession($account)['messages'][0];
    expect($legacy['sender_name'])->toBe('林医生')->and($legacy['sender_type'])->toBe('ai');
});

test('only the clinic doctor heartbeat pauses automatic replies and explicit handoffs stay pending', function () {
    setupRegisterTables();
    (require database_path('migrations/2026_12_05_000001_create_patient_ai_doctor_tables.php'))->up();
    (require database_path('migrations/2026_12_14_190100_add_reply_account_to_patient_ai_messages.php'))->up();
    Schema::table('clinic_infos', function (Blueprint $table) {
        foreach (['scope', 'hours', 'phone'] as $key) {
            $table->string($key)->nullable();
        }
    });
    config(['services.baichuan.api_key' => '']);
    $service = app(\App\Services\PatientAiDoctorService::class);
    $account = DB::table('patient_portal_accounts')->find(1);
    $service->markOnline(1, 20);
    $online = $service->sendPatientMessage($account, '请问几点开门');
    expect(array_column($online['messages'], 'sender_type'))->toBe(['patient'])
        ->and($online['session']['status'])->toBe('human_active');
    $service->staffReply(1, DB::table('users')->find(20), $online['session']['id'], '已收到');
    $this->travel(31)->seconds();
    $service->markOnline(2, 20);
    $service->markOnline(1, 21);
    $offline = $service->sendPatientMessage($account, '请问几点开门');
    expect(array_column($offline['messages'], 'sender_type'))->toBe(['patient', 'staff', 'patient', 'ai'])
        ->and($offline['session']['status'])->toBe('ai');
    $service->markOnline(1, 20);
    $back = $service->sendPatientMessage($account, '您好');
    expect(array_column($back['messages'], 'sender_type'))->toBe(['patient', 'staff', 'patient', 'ai', 'patient']);
    $this->travel(31)->seconds();
    $service->requestManualHandoff($account);
    $pending = $service->sendPatientMessage($account, '请医生回复');
    expect($pending['session']['status'])->toBe('handoff_pending')
        ->and(collect($pending['messages'])->last()['sender_type'])->toBe('patient');

    $risk = $service->sendPatientMessage($account, '胸痛');
    expect($risk['session']['red_card_flag'])->toBeTrue()
        ->and($risk['session']['status'])->toBe('handoff_pending');
    $service->staffReply(1, DB::table('users')->find(20), $online['session']['id'], '已收到');
    $answered = $service->getOrCreatePatientSession($account);
    expect($answered['session']['status'])->toBe('human_active')
        ->and(collect($answered['messages'])->contains('is_red_card', true))->toBeTrue();
});
