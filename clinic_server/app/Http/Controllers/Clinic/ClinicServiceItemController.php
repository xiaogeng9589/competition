<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Clinic\ClinicServiceItem;
use App\Support\Workspace\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicServiceItemController extends Controller
{
    private function clinicId(): int
    {
        $context = app(WorkspaceContext::class);
        if ($context->isClinic()) {
            return (int) $context->clinicId;
        }
        $ids = DB::table('clinic_infos')->where('organization_id', $context->organizationId)
            ->whereNull('deleted_at')->pluck('id');
        abort_unless($ids->count() === 1, 422, '当前管理空间需要且仅支持一家诊所');
        return (int) $ids->first();
    }

    private function assertManager(): void
    {
        $context = app(WorkspaceContext::class);
        abort_unless(in_array($context->roleCode, $context->isOrganization()
            ? ['ORG_ADMIN', 'ORG_OWNER'] : ['ADMIN', 'DOCTOR_ADMIN'], true), 403);
    }

    public function index(Request $request)
    {
        $query = ClinicServiceItem::query()->where('clinic_id', $this->clinicId())->orderBy('type')->orderBy('name');
        if ($request->boolean('enabled_only')) {
            $query->where('enabled', true);
        }
        return $this->success('诊疗项目获取成功', ['list' => $query->get()]);
    }

    public function store(Request $request)
    {
        $this->assertManager();
        $clinicId = $this->clinicId();
        $data = $this->validated($request, $clinicId);
        $this->assertUniqueName($clinicId, $data['name']);
        $item = ClinicServiceItem::create(['clinic_id' => $clinicId, ...$data]);
        return $this->success('诊疗项目已创建', $item->toArray());
    }

    public function update(Request $request, int $id)
    {
        $this->assertManager();
        $item = ClinicServiceItem::where('clinic_id', $this->clinicId())->findOrFail($id);
        $data = $this->validated($request, (int) $item->clinic_id);
        $this->assertUniqueName((int) $item->clinic_id, $data['name'], $id);
        $item->update($data);
        return $this->success('诊疗项目已更新', $item->toArray());
    }

    public function destroy(int $id)
    {
        $this->assertManager();
        ClinicServiceItem::where('clinic_id', $this->clinicId())->findOrFail($id)->delete();
        return $this->success('诊疗项目已删除');
    }

    private function validated(Request $request, int $clinicId): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'type' => 'required|in:诊疗费,检查费,护理费',
            'category' => 'sometimes|in:诊查费,检验,检查,治疗理疗,其他,套餐',
            'package_items' => 'nullable|array|max:30',
            'package_items.*.service_item_id' => 'required|integer|distinct',
            'package_items.*.quantity' => 'required|integer|between:1,99',
            'price' => 'required|numeric|min:0|max:99999999.99',
            'duration_minutes' => 'required|integer|between:5,480',
            'enabled' => 'required|boolean',
        ]);

        $data['category'] ??= match ($data['type']) {
            '检查费' => '检查',
            '护理费' => '治疗理疗',
            default => '诊查费',
        };

        if ($data['category'] !== '套餐') {
            $data['package_items'] = null;
            return $data;
        }

        if ($data['type'] !== '诊疗费') {
            throw ValidationException::withMessages(['type' => '套餐的收费类别须为诊疗费']);
        }

        $parts = $data['package_items'] ?? [];
        if (!$parts) {
            throw ValidationException::withMessages(['package_items' => '请至少选择一个套餐项目']);
        }

        $items = ClinicServiceItem::where('clinic_id', $clinicId)
            ->where('category', '!=', '套餐')
            ->whereIn('id', array_column($parts, 'service_item_id'))
            ->get()->keyBy('id');
        if ($items->count() !== count($parts)) {
            throw ValidationException::withMessages(['package_items' => '套餐包含无效或已删除的项目']);
        }

        $data['package_items'] = array_map(fn ($part) => [
            'service_item_id' => (int) $part['service_item_id'],
            'name' => $items[$part['service_item_id']]->name,
            'quantity' => (int) $part['quantity'],
        ], $parts);
        return $data;
    }

    private function assertUniqueName(int $clinicId, string $name, ?int $exceptId = null): void
    {
        $exists = ClinicServiceItem::where('clinic_id', $clinicId)->where('name', $name)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))->exists();
        if ($exists) {
            throw ValidationException::withMessages(['name' => '该诊疗项目名称已存在']);
        }
    }
}
