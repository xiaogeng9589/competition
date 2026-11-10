<?php

namespace App\Services;

use App\Models\Clinic\ClinicServiceItem;
use App\Models\Patient\ExecutionOrder;
use App\Models\Patient\ExecutionRecord;
use App\Models\Patient\PatientInfo;
use App\Models\Patient\PatientVisitRecord;
use App\Models\System\Role;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExecutionService
{
    public function catalog(int $clinicId)
    {
        return ClinicServiceItem::where('clinic_id', $clinicId)->standaloneExecutable()->orderBy('id')->get();
    }

    public function order(int $clinicId, int $id): ExecutionOrder
    {
        return ExecutionOrder::where('clinic_id', $clinicId)->findOrFail($id);
    }

    public function actor(object $user, WorkspaceContext $context): array
    {
        return ['id' => $user->id, 'name' => $user->real_name ?: $user->username, 'username' => $user->username, 'role_name' => Role::find($context->roleId)?->name];
    }

    public function create(int $clinicId, array $data, array $actor): ExecutionOrder
    {
        $patient = PatientInfo::where('clinic_id', $clinicId)->findOrFail($data['patient_id']);
        if (! empty($data['visit_id'])) {
            PatientVisitRecord::where('clinic_id', $clinicId)->where('patient_id', $patient->id)->findOrFail($data['visit_id']);
        }
        $catalog = $this->catalog($clinicId)->keyBy('id');
        foreach ($data['items'] as $item) {
            abort_unless(isset($catalog[$item['service_item_id']]), 422, '该项目不支持单独开执行单、已停用或不属于当前诊所');
        }

        return DB::transaction(function () use ($clinicId, $data, $actor, $catalog) {
            $order = ExecutionOrder::create(['clinic_id' => $clinicId, 'patient_id' => $data['patient_id'], 'visit_id' => $data['visit_id'] ?? null,
                'no' => 'EX-'.Str::ulid(), 'diagnosis' => $data['diagnosis'] ?? null, 'source' => '门诊',
                'creator_id' => $actor['id'], 'creator_name' => $actor['name'], 'creator_username' => $actor['username'], 'creator_role_name' => $actor['role_name']]);
            foreach ($data['items'] as $item) {
                $service = $catalog[$item['service_item_id']];
                $order->items()->create(['service_item_id' => $item['service_item_id'], 'name' => $service->name, 'price' => $service->price,
                    'total_times' => $item['total_times'], 'frequency' => $item['frequency'] ?? '1日1次', 'days' => $item['days'] ?? null, 'remark' => $item['remark'] ?? null]);
            }

            return $order->load(['patient', 'items', 'records']);
        });
    }

    public function perform(int $clinicId, int $id, array $data, array $actor): ExecutionOrder
    {
        return DB::transaction(function () use ($clinicId, $id, $data, $actor) {
            $order = ExecutionOrder::where('clinic_id', $clinicId)->lockForUpdate()->findOrFail($id);
            $ids = $data['item_ids'];
            sort($ids);
            $existing = ExecutionRecord::where('clinic_id', $clinicId)->where('request_key', $data['request_key'])->first();
            if ($existing) {
                $oldIds = array_column($existing->items, 'id');
                sort($oldIds);
                abort_unless($existing->order_id === $order->id && $oldIds === $ids && $existing->operator_id === $actor['id'], 409, '请求标识已用于其他执行操作');

                return $order->load(['patient', 'items', 'records']);
            }
            abort_if($order->completed_at, 409, '执行单已完成');
            $items = $order->items()->whereIn('id', $ids)->lockForUpdate()->get();
            abort_unless($items->count() === count($ids), 422, '执行项目不属于当前执行单');
            foreach ($items as $item) {
                abort_unless($item->executed_times < $item->total_times, 409, '所选项目已全部执行，请刷新后重试');
            }
            $snapshots = [];
            foreach ($items as $item) {
                $item->increment('executed_times');
                $snapshots[] = ['id' => $item->id, 'name' => $item->name, 'sequence' => $item->executed_times, 'total_times' => $item->total_times];
            }
            $order->records()->create(['clinic_id' => $clinicId, 'request_key' => $data['request_key'], 'items' => $snapshots,
                'operator_id' => $actor['id'], 'operator_name' => $actor['name'], 'operator_username' => $actor['username'], 'operator_role_name' => $actor['role_name'], 'remark' => $data['remark'] ?? null]);
            if (! $order->items()->whereColumn('executed_times', '<', 'total_times')->exists()) {
                $order->update(['completed_at' => now()]);
            }

            return $order->load(['patient', 'items', 'records']);
        }, 3);
    }
}
