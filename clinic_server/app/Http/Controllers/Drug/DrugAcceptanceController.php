<?php

namespace App\Http\Controllers\Drug;
use App\Http\Controllers\Controller;

use App\Models\Drug\DrugInStock;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DrugAcceptanceController extends Controller
{
    /**
     * 待验收列表
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $query = DrugInStock::with(['drug', 'operator', 'acceptancePerson', 'clinic']);

        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        } elseif ($request->input('clinic_id')) {
            $query->where('clinic_id', $request->input('clinic_id'));
        }

        // 验收状态筛选
        if ($request->has('acceptance_status')) {
            $query->where('acceptance_status', $request->input('acceptance_status'));
        }

        // 药品名称搜索
        if ($request->input('drug_name')) {
            $query->whereHas('drug', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->input('drug_name') . '%');
            });
        }

        // 批次号搜索
        if ($request->input('batch_no')) {
            $query->where('batch_no', 'like', '%' . $request->input('batch_no') . '%');
        }

        $data = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('page_size', 20));

        return $this->paginateData($data, '获取验收列表成功');
    }

    /**
     * 执行验收
     */
    public function accept(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');
        $inStock = DrugInStock::find($id);

        if (!$inStock) {
            return $this->error('入库记录不存在', [], 404);
        }

        if (!$user->isSuperAdmin() && $inStock->clinic_id !== $user->clinic_id) {
            return $this->error('无权操作其他诊所的记录', [], 403);
        }

        $validated = $request->validate([
            'appearance_check' => 'required|in:1,2',
            'package_check' => 'required|in:1,2',
            'label_check' => 'required|in:1,2',
            'document_check' => 'required|in:1,2',
            'acceptance_remark' => 'nullable|string|max:500',
            'invoice_no' => 'nullable|string|max:100',
            'transport_no' => 'nullable|string|max:100',
        ]);

        // 判断验收结果：所有检查项都合格才算合格
        $allPassed = $validated['appearance_check'] == 1
            && $validated['package_check'] == 1
            && $validated['label_check'] == 1
            && $validated['document_check'] == 1;

        $inStock->update(array_merge($validated, [
            'acceptance_status' => $allPassed ? 2 : 3,
            'acceptance_person_id' => $user->id,
            'acceptance_time' => now(),
        ]));

        $inStock->load(['drug', 'operator', 'acceptancePerson']);

        return $this->success(
            $allPassed ? '验收合格' : '验收不合格，已标记',
            $inStock->toArray()
        );
    }
}
