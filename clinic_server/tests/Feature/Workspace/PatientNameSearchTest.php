<?php

use App\Models\Patient\PatientInfo;
use App\Models\System\User;
use App\Services\PatientNameSearchService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

test('bulk inserted demo patients receive reproducible search keys', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    $id = DB::table('patient_infos')->insertGetId([
        'clinic_id' => $user->clinic_id, 'name' => '单明', 'gender' => 1,
        'phone' => '19900004569', 'created_at' => now(), 'updated_at' => now(),
    ]);
    foreach ([1, 2] as $run) {
        $this->seed(\Database\Seeders\PatientNameSearchSeeder::class);
        $this->assertDatabaseHas('patient_infos', ['id' => $id, 'name_pinyin' => 'shanming', 'name_initials' => 'sm']);
    }
});

test('patient search matches names full pinyin initials and phone across pages', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $id = $this->postJson('/api/patients', [
        'clinic_id' => $user->clinic_id, 'name' => '单明', 'gender' => 1,
        'age' => 30, 'phone' => '19900004567',
    ])->assertCreated()->json('data.patient.id');

    foreach (['单明', 'shanming', 'SHAN MING', 'sm'] as $keyword) {
        $response = $this->getJson('/api/patients?'.http_build_query(['name' => $keyword]));
        $response->assertOk();
        expect(array_column($response->json('data.list'), 'id'))->toContain($id);
    }
    $response = $this->getJson('/api/patients?phone=19900004567')->assertOk();
    expect(array_column($response->json('data.list'), 'id'))->toContain($id);

    for ($index = 0; $index < 15; $index++) {
        PatientInfo::create([
            'clinic_id' => $user->clinic_id, 'name' => '分页拼音验证',
            'gender' => 1, 'age' => 30, 'phone' => '1990001'.str_pad($index, 4, '0', STR_PAD_LEFT),
        ]);
    }
    $this->getJson('/api/patients?name=fenyepinyinyanzheng&size=12&page=1')
        ->assertOk()->assertJsonPath('data.total', 15)->assertJsonCount(12, 'data.list');
    $this->getJson('/api/patients?name=fypyyz&size=12&page=2')
        ->assertOk()->assertJsonPath('data.total', 15)->assertJsonCount(3, 'data.list');
});

test('renaming a patient refreshes search keys and searches respect clinic and deletion scopes', function () {
    $user = User::where('username', 'admin')->firstOrFail();
    Sanctum::actingAs($user);
    $id = $this->postJson('/api/patients', [
        'clinic_id' => $user->clinic_id, 'name' => '检索甲', 'gender' => 1,
        'age' => 30, 'phone' => '19900004568',
    ])->assertCreated()->json('data.patient.id');
    $this->putJson("/api/patients/$id", ['name' => '检索乙'])->assertOk();
    $this->assertDatabaseHas('patient_infos', ['id' => $id, 'name_pinyin' => 'jiansuoyi', 'name_initials' => 'jsy']);
    $response = $this->getJson('/api/patients?name=jiansuojia')->assertOk();
    expect(array_column($response->json('data.list'), 'id'))->not->toContain($id);
    $response = $this->getJson('/api/patients?name=jsy')->assertOk();
    expect(array_column($response->json('data.list'), 'id'))->toContain($id);

    $clinic = (array) DB::table('clinic_infos')->where('id', $user->clinic_id)->first();
    unset($clinic['id']);
    $clinic['clinic_code'] = 'PINYIN-FOREIGN-TEST';
    $foreignClinicId = DB::table('clinic_infos')->insertGetId($clinic);
    $foreignId = DB::table('patient_infos')->insertGetId([
        'clinic_id' => $foreignClinicId, 'name' => '检索乙', 'gender' => 1,
        ...PatientNameSearchService::keys('检索乙'),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    foreach (['jsy', 'jiansuoyi'] as $keyword) {
        $response = $this->getJson('/api/patients?name='.$keyword)->assertOk();
        expect(array_column($response->json('data.list'), 'id'))->not->toContain($foreignId);
    }
    PatientInfo::findOrFail($id)->delete();
    $response = $this->getJson('/api/patients?name=jsy')->assertOk();
    expect(array_column($response->json('data.list'), 'id'))->not->toContain($id);
});
