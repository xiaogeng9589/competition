<?php

use App\Models\Clinic\ClinicInfo;
use App\Models\System\User;
use App\Services\Workspace\WorkspaceService;
use Database\Seeders\InitialTestClinicSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

it('consolidates demo accounts idempotently without changing passwords, business records or platform identity', function () {
    $usernames = [env('CLINIC_ADMIN_USERNAME', 'admin'), 'doctor', 'nurse', 'reception', 'pharmacist'];
    $passwords = DB::table('users')->whereIn('username', $usernames)->orderBy('username')->pluck('password', 'username')->all();
    $registrationCount = DB::table('register_records')->count();
    $clinicId = DB::table('clinic_infos')->where('clinic_code', 'DEFAULT-001')->value('id');
    $otherClinic = ClinicInfo::create(['name' => '其他诊所归属测试', 'address' => '测试地址', 'phone' => '13900008888', 'status' => 1,
        'organization_id' => DB::table('clinic_infos')->where('id', $clinicId)->value('organization_id')]);
    $nurse = User::where('username', 'nurse')->firstOrFail();
    $unrelated = User::create(['username' => 'unrelated_clinic_member', 'real_name' => '其他诊所员工', 'password' => 'password', 'status' => 1]);
    foreach ([$nurse, $unrelated] as $member) {
        DB::table('user_clinics')->insert([
            'user_id' => $member->id, 'clinic_id' => $otherClinic->id, 'role_id' => $nurse->role_id,
            'status' => 1, 'is_primary' => 1,
        ]);
    }

    app(InitialTestClinicSeeder::class)->run();
    app(InitialTestClinicSeeder::class)->run();

    $departmentId = DB::table('clinic_departments')->where('clinic_id', $clinicId)->where('name', '全科')->value('id');
    expect(DB::table('clinic_departments')->where('clinic_id', $clinicId)->where('name', '全科')->count())->toBe(1);
    $expectedRoles = ['admin' => 'ADMIN', 'doctor' => 'DOCTOR_ADMIN', 'nurse' => 'NURSE', 'reception' => 'RECEPTIONIST', 'pharmacist' => 'PHARMACIST'];
    foreach ($usernames as $username) {
        $user = User::where('username', $username)->firstOrFail();
        $memberships = DB::table('user_clinics')->where('user_id', $user->id)->where('status', 1)->whereNull('deleted_at')->get();
        expect($memberships)->toHaveCount(1);
        expect((int) $memberships[0]->clinic_id)->toBe((int) $clinicId);
        expect((int) $memberships[0]->department_id)->toBe((int) $departmentId);
        expect((int) $memberships[0]->is_primary)->toBe(1);
        $context = app(WorkspaceService::class)->defaultContext($user);
        expect($context->clinicId)->toBe((int) $clinicId);
        expect($context->roleCode)->toBe($expectedRoles[$username] ?? 'ADMIN');
    }
    expect(DB::table('users')->whereIn('username', $usernames)->orderBy('username')->pluck('password', 'username')->all())->toBe($passwords);
    expect(DB::table('register_records')->count())->toBe($registrationCount);
    $this->assertDatabaseHas('user_clinics', ['user_id' => $unrelated->id, 'clinic_id' => $otherClinic->id, 'status' => 1, 'deleted_at' => null]);
    $super = User::whereHas('role', fn ($q) => $q->where('code', 'SUPER'))->firstOrFail();
    expect(app(WorkspaceService::class)->defaultContext($super)->isPlatform())->toBeTrue();
    expect(DB::table('user_clinics')->where('user_id', $super->id)->whereNull('deleted_at')->count())->toBe(0);
    $doctorId = User::where('username', 'doctor')->value('id');
    $this->assertDatabaseHas('dept_doctor_relations', ['doctor_id' => $doctorId, 'dept_id' => $departmentId, 'is_primary' => 1, 'deleted_at' => null]);
});
