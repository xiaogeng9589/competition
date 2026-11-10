<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Services\PatientPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientPortalController extends Controller
{
    public function __construct(private PatientPortalService $portal) {}

    public function clinic()
    {
        $clinic = $this->portal->clinic();
        return $this->success('获取成功', ['clinic' => [
            'name' => $clinic->name, 'address' => $clinic->address, 'phone' => $clinic->phone ?? '',
            'hours' => $clinic->hours ?? '', 'description' => $clinic->description ?? '',
        ], 'demo_enabled' => (bool) config('patient_portal.demo_enabled')]);
    }
    public function login(Request $request)
    {
        return $this->success('登录成功', $this->portal->login($request->validate([
            'username' => 'required|string|max:60', 'password' => 'required|string|max:100',
        ])));
    }
    public function me(Request $request)
    {
        return $this->success('获取成功', $this->portal->snapshot($this->portal->account($request)));
    }
    public function logout(Request $request)
    {
        DB::table('patient_portal_sessions')->where('token_hash', hash('sha256', $request->bearerToken() ?? ''))->delete();
        return $this->success();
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
}
