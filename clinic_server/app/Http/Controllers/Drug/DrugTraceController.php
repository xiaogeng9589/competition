<?php

namespace App\Http\Controllers\Drug;
use App\Http\Controllers\Controller;

use App\Models\Drug\DrugTraceRecord;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DrugTraceController extends Controller
{
    /**
     * 追溯记录列表
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $query = DrugTraceRecord::with(['drug', 'batch', 'operator']);

        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        } elseif ($request->input('clinic_id')) {
            $query->where('clinic_id', $request->input('clinic_id'));
        }

        // 药品名称搜索
        if ($request->input('drug_name')) {
            $query->whereHas('drug', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->input('drug_name') . '%');
            });
        }

        // 追溯类型筛选
        if ($request->input('trace_type')) {
            $query->where('trace_type', $request->input('trace_type'));
        }

        // 批次号搜索
        if ($request->input('batch_no')) {
            $query->whereHas('batch', function ($q) use ($request) {
                $q->where('batch_no', 'like', '%' . $request->input('batch_no') . '%');
            });
        }

        // 日期范围
        if ($request->input('start_date')) {
            $query->where('operate_time', '>=', $request->input('start_date'));
        }
        if ($request->input('end_date')) {
            $query->where('operate_time', '<=', $request->input('end_date') . ' 23:59:59');
        }

        $data = $query->orderBy('operate_time', 'desc')
            ->paginate($request->input('page_size', 20));

        return $this->paginateData($data, '获取追溯记录成功');
    }

    /**
     * 按药品查询追溯链
     */
    public function traceByDrug(Request $request, int $drugId): JsonResponse
    {
        $user = $request->user('sanctum');
        $query = DrugTraceRecord::with(['drug', 'batch', 'operator'])
            ->where('drug_id', $drugId);

        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        if ($request->input('batch_id')) {
            $query->where('batch_id', $request->input('batch_id'));
        }

        $records = $query->orderBy('operate_time', 'desc')->get();

        return $this->success('获取药品追溯链成功', $records->toArray());
    }
}
