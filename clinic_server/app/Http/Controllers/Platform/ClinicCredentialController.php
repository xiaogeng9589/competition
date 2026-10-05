<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Platform\ClinicCredentialService;
use Illuminate\Http\Request;

class ClinicCredentialController extends Controller
{
    public function __construct(private readonly ClinicCredentialService $service) {}

    public function show(int $id)
    {
        return $this->success('营业执照获取成功', $this->service->details($id));
    }
    public function upload(Request $request, int $id)
    {
        $request->validate(['file' => 'required|image|mimes:jpg,jpeg,png,bmp|max:10240']);
        return $this->success('营业执照已上传', ['url' => $this->service->upload($id, $request->file('file'))]);
    }
    public function update(Request $request, int $id)
    {
        $data = $request->validate(['license' => 'required|string|max:50|not_regex:/^\s*$/u', 'license_image' => 'required|string|max:500']);
        $data['license'] = trim($data['license']);
        return $this->success('营业执照已保存', $this->service->save($id, $data));
    }
    public function review(Request $request, int $id)
    {
        $data = $request->validate(['action' => 'required|in:approve,reject', 'remark' => 'nullable|required_if:action,reject|string|max:500|not_regex:/^\s*$/u']);
        return $this->success('营业执照审核完成', $this->service->review($id, $request->user('sanctum'), $data['action'], $data['remark'] ?? null));
    }
}
