<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Patient\ExecutionOrder;
use App\Services\ExecutionService;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\Request;

class ExecutionController extends Controller
{
    public function __construct(private ExecutionService $service) {}

    private function context(): WorkspaceContext
    {
        $c = app(WorkspaceContext::class);
        abort_unless($c->isClinic() && $c->clinicId, 403);

        return $c;
    }

    public function index(Request $request)
    {
        $data = $request->validate([
            'page' => 'nullable|integer|min:1',
            'size' => 'nullable|integer|min:1|max:100',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'include_active' => 'nullable|boolean',
        ]);
        $clinicId = $this->context()->clinicId;
        $q = ExecutionOrder::where('clinic_id', $clinicId)->with(['patient', 'items']);
        if (! empty($data['start_date']) || ! empty($data['end_date'])) {
            $activeIds = ! empty($data['include_active'])
                ? ExecutionOrder::activePendingIds($clinicId)
                : [];

            $q->where(function ($sub) use ($data, $activeIds) {
                $sub->where(function ($dateQuery) use ($data) {
                    if (! empty($data['start_date'])) {
                        $dateQuery->whereDate('created_at', '>=', $data['start_date']);
                    }
                    if (! empty($data['end_date'])) {
                        $dateQuery->whereDate('created_at', '<=', $data['end_date']);
                    }
                });

                if (! empty($activeIds)) {
                    $sub->orWhereIn('id', $activeIds);
                }
            });
        }

        return $this->paginateData($q->orderByDesc('created_at')->orderByDesc('id')->paginate($data['size'] ?? 100), '执行队列获取成功');
    }

    public function catalog()
    {
        return $this->success('诊疗项目获取成功', ['list' => $this->service->catalog($this->context()->clinicId)->toArray()]);
    }

    public function show(int $id)
    {
        return $this->success('执行单获取成功', $this->service->order($this->context()->clinicId, $id)->load(['patient', 'items', 'records'])->toArray());
    }

    public function store(Request $request)
    {
        $data = $request->validate(['patient_id' => 'required|integer|min:1', 'visit_id' => 'nullable|integer|min:1', 'diagnosis' => 'nullable|string|max:500',
            'items' => 'required|array|min:1|max:20', 'items.*.service_item_id' => 'required|integer|distinct|min:1', 'items.*.total_times' => 'required|integer|min:1|max:99',
            'items.*.frequency' => 'nullable|string|in:1日1次,1日2次,1日3次,隔日1次,每周1次,按需', 'items.*.days' => 'nullable|integer|min:1|max:99', 'items.*.remark' => 'nullable|string|max:500']);
        $c = $this->context();

        return $this->created('执行单已开立', $this->service->create($c->clinicId, $data, $this->service->actor($request->user(), $c))->toArray());
    }

    public function perform(Request $request, int $id)
    {
        $data = $request->validate(['item_ids' => 'required|array|min:1|max:20', 'item_ids.*' => 'required|integer|distinct|min:1', 'request_key' => 'required|uuid', 'remark' => 'nullable|string|max:500']);
        $data['item_ids'] = array_map('intval', $data['item_ids']);
        $c = $this->context();

        return $this->success('执行已记录', $this->service->perform($c->clinicId, $id, $data, $this->service->actor($request->user(), $c))->toArray());
    }
}
