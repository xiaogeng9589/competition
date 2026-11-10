<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    config(['patient_portal.demo_enabled' => true, 'patient_portal.clinic_code' => 'PORTAL-TEST']);
    Schema::create('personal_access_tokens', function (Blueprint $t) { $t->id(); $t->string('token'); });
    Schema::create('clinic_infos', function (Blueprint $t) { $t->id(); $t->string('clinic_code'); $t->string('name'); $t->string('address'); $t->softDeletes(); });
    Schema::create('patient_infos', function (Blueprint $t) { $t->id(); $t->integer('clinic_id'); $t->string('name'); $t->integer('gender'); $t->string('phone'); $t->text('allergy_history')->nullable(); $t->softDeletes(); });
    (require database_path('migrations/2026_11_10_000001_create_patient_portal_tables.php'))->up();
    DB::table('clinic_infos')->insert(['id'=>1,'clinic_code'=>'PORTAL-TEST','name'=>'测试诊所','address'=>'虚构地址']);
    foreach ([1,2] as $id) {
        DB::table('patient_infos')->insert(['id'=>$id,'clinic_id'=>1,'name'=>'虚构患者'.$id,'gender'=>1,'phone'=>'1990000000'.$id]);
        DB::table('patient_portal_accounts')->insert(['id'=>$id,'clinic_id'=>1,'patient_id'=>$id,'username'=>'patient'.$id,'password'=>Hash::make('test-password')]);
        DB::table('patient_portal_items')->insert(['id'=>$id,'clinic_id'=>1,'patient_id'=>$id,'kind'=>'care','title'=>'本人事项','content'=>'演示服务','status'=>'published','published_at'=>now()]);
    }
});
function portalToken($test, int $id = 1): string {
    return $test->postJson('/api/patient-portal/login',['username'=>'patient'.$id,'password'=>'test-password'])->assertOk()->json('data.token');
}
test('patient sessions require credentials expire and are revoked on logout', function () {
    $this->getJson('/api/patient-portal/me')->assertUnauthorized();
    $this->postJson('/api/patient-portal/login',['username'=>'patient1','password'=>'wrong'])->assertUnprocessable();
    $token = portalToken($this);
    expect(DB::table('patient_portal_sessions')->value('token_hash'))->not->toBe($token);
    $this->withToken($token)->getJson('/api/patient-portal/me')->assertOk()->assertJsonPath('data.profile.name','虚构患者1');
    $this->withToken($token)->postJson('/api/patient-portal/logout')->assertOk();
    $this->withToken($token)->getJson('/api/patient-portal/me')->assertUnauthorized();
    $token = portalToken($this);
    DB::table('patient_portal_sessions')->update(['expires_at'=>now()->subMinute()]);
    $this->withToken($token)->getJson('/api/patient-portal/me')->assertUnauthorized();
});
test('patients cannot see unpublished items or operate on another patient', function () {
    DB::table('patient_portal_items')->insert(['clinic_id'=>1,'patient_id'=>1,'kind'=>'visit','title'=>'内部草稿','content'=>'不可见','status'=>'draft']);
    $token = portalToken($this);
    $this->withToken($token)->getJson('/api/patient-portal/me?patient_id=2')->assertOk()->assertJsonCount(1,'data.items')->assertJsonPath('data.items.0.id',1);
    $this->withToken($token)->postJson('/api/patient-portal/items/2/action',['action'=>'understood'])->assertNotFound();
    $this->withToken($token)->postJson('/api/patient-portal/items/1/action',['action'=>'understood'])->assertOk();
    expect(DB::table('patient_portal_items')->where('id',2)->value('status'))->toBe('published');
});
test('appointment intent validates dates prevents duplicates and cancellation permits reapply', function () {
    $token=portalToken($this);
    $data=['kind'=>'appointment','content'=>'演示预约需求','visit_date'=>today()->addDay()->toDateString(),'period'=>'am','patient_id'=>2];
    $id=$this->withToken($token)->postJson('/api/patient-portal/items',$data)->assertCreated()->json('data.id');
    expect(DB::table('patient_portal_items')->where('id',$id)->value('patient_id'))->toBe(1);
    $this->withToken($token)->postJson('/api/patient-portal/items',$data)->assertUnprocessable();
    $this->withToken($token)->postJson('/api/patient-portal/items/'.$id.'/action',['action'=>'cancel'])->assertOk();
    $this->withToken($token)->postJson('/api/patient-portal/items',$data)->assertCreated();
    $data['visit_date']=today()->subDay()->toDateString();
    $this->withToken($token)->postJson('/api/patient-portal/items',$data)->assertUnprocessable();
    $data['visit_date']=today()->addDays(15)->toDateString();
    $this->withToken($token)->postJson('/api/patient-portal/items',$data)->assertUnprocessable();
});
test('cross clinic patient and disabled demo login are rejected', function () {
    $token=portalToken($this);
    DB::table('patient_portal_accounts')->where('id',1)->update(['clinic_id'=>2]);
    $this->withToken($token)->getJson('/api/patient-portal/me')->assertUnauthorized();
    config(['patient_portal.demo_enabled'=>false]);
    $this->postJson('/api/patient-portal/login',['username'=>'patient2','password'=>'test-password'])->assertForbidden();
});

test('login is rate limited independently from reading patient data', function () {
    for ($i=0;$i<5;$i++) {
        $this->postJson('/api/patient-portal/login',['username'=>'patient1','password'=>'incorrect'])->assertUnprocessable();
    }
    $this->postJson('/api/patient-portal/login',['username'=>'patient1','password'=>'incorrect'])->assertStatus(429);
});

test('staff publish and reply close the patient loop within the same clinic', function () {
    $service=app(\App\Services\PatientPortalService::class);
    $token=portalToken($this);
    $id=$this->withToken($token)->postJson('/api/patient-portal/items',['kind'=>'question','content'=>'请解释这项服务'])->assertCreated()->json('data.id');
    $service->reply(1,99,$id,'已收到，请携带就诊资料。');
    $published=$service->publish(1,99,['patient_id'=>1,'kind'=>'care','title'=>'复诊资料','content'=>'带好既往检查报告。']);
    $response=$this->withToken($token)->getJson('/api/patient-portal/me')->assertOk();
    expect(collect($response->json('data.items'))->firstWhere('id',$id)['reply'])->toBe('已收到，请携带就诊资料。');
    expect(collect($response->json('data.items'))->firstWhere('id',$published)['title'])->toBe('复诊资料');
    expect(fn()=>$service->publish(2,99,['patient_id'=>1,'kind'=>'care','title'=>'越权','content'=>'禁止']))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    expect(fn()=>$service->reply(2,99,1,'禁止'))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});
