<?php

use App\Models\Clinic\ClinicInfo;
use App\Models\System\Role;
use App\Models\System\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

test('platform administrator maintains and reviews clinic license and replacements require a new review', function () {
    Storage::fake('public');
    $admin = User::create(['username' => 'credential_review_test', 'real_name' => '资质审核员', 'password' => 'password',
        'role_id' => Role::where('code', 'SUPER')->where('scope_type', 'platform')->value('id'), 'status' => 1]);
    Sanctum::actingAs($admin);
    $clinic = ClinicInfo::where('clinic_code', 'DEFAULT-001')->firstOrFail();
    $base = '/api/platform/organizations/'.$clinic->organization_id.'/credentials';
    $this->getJson($base)->assertOk()->assertJsonPath('data.id', $clinic->id);
    $url = $this->postJson($base.'/image', ['file' => UploadedFile::fake()->image('license.png')])->assertOk()->json('data.url');
    $this->putJson($base, ['license' => 'TEST-LICENSE-001', 'license_image' => $url])->assertOk()->assertJsonPath('data.audit_status', 0);
    $this->postJson($base.'/review', ['action' => 'approve', 'remark' => '演示审核通过'])->assertOk()
        ->assertJsonPath('data.audit_status', 2)->assertJsonPath('data.audit_user_name', '资质审核员');
    $this->getJson($base)->assertOk()->assertJsonPath('data.audit_status', 2);
    $replacement = $this->postJson($base.'/image', ['file' => UploadedFile::fake()->image('new.png')])->assertOk()->json('data.url');
    $this->putJson($base, ['license' => 'TEST-LICENSE-002', 'license_image' => $replacement])->assertOk()
        ->assertJsonPath('data.audit_status', 0)->assertJsonPath('data.audit_time', null);
    $this->postJson($base.'/review', ['action' => 'reject', 'remark' => ''])->assertUnprocessable();
    $this->postJson($base.'/review', ['action' => 'reject', 'remark' => '照片不清晰'])->assertOk()->assertJsonPath('data.audit_status', 3);
    $this->putJson($base, ['license' => 'TEST', 'license_image' => '/storage/clinic-licenses/999/foreign.png'])->assertUnprocessable();
    $this->getJson('/api/clinic-settings')->assertForbidden();
});
