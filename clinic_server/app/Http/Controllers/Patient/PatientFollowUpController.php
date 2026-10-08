<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Services\PatientFollowUpService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\Request;

class PatientFollowUpController extends Controller
{
    public function __construct(private PatientFollowUpService $service) {}

    private function clinicId(): int
    {
        $context = app(WorkspaceContext::class);
        abort_unless($context->isClinic() && $context->clinicId, 403);

        return $context->clinicId;
    }

    public function index(int $patientId)
    {
        return $this->success('随访计划获取成功', ['list' => $this->service->plans($this->clinicId(), $patientId)->toArray()]);
    }

    public function store(Request $request, int $patientId)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'scheduled_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'method' => ['required', 'in:电话,线上,到院'],
            'content' => ['required', 'string', 'max:2000'],
        ]);
        $plan = $this->service->create($this->clinicId(), $patientId, $request->user()->id, $data);

        return $this->created('随访计划已创建', ['plan' => $plan->toArray()]);
    }

    public function complete(Request $request, int $patientId, int $id)
    {
        $data = $request->validate(['result' => ['required', 'string', 'max:2000']]);
        $plan = $this->service->complete($this->clinicId(), $patientId, $id, $request->user()->id, $data['result']);

        return $this->success('随访已完成', ['plan' => $plan->toArray()]);
    }
}
