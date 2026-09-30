<?php

namespace App\Http\Controllers\Drug;
use App\Http\Controllers\Controller;

use App\Filters\DrugBatchFilter;
use App\Models\Drug\DrugBatch;
use Illuminate\Http\Request;
use Exception;

class DrugBatchController extends Controller
{
    /**
     * 批次列表
     */
    public function index(Request $request)
    {
        try {
            $query = DrugBatch::with(['drug', 'clinic']);
            
            // 应用过滤器
            $filter = new DrugBatchFilter($query, $request);
            $query = $filter->apply();

            $pageSize = (int) $request->input('page_size', 15);
            $data = $query->orderBy('expiry_date', 'asc')->paginate($pageSize);

            $list = $data->items();
            foreach ($list as &$item) {
                $item->remaining_days = $item->remaining_days;
                $item->is_near_expiry = $item->isNearExpiry();
                $item->is_expired = $item->isExpired();
            }

            return $this->success('获取成功', [
                'list' => $list,
                'total' => $data->total()
            ]);
        } catch (Exception $e) {
            return $this->error('获取失败：' . $e->getMessage(), [], 500, 500);
        }
    }

    /**
     * 批次详情
     */
    public function show($id)
    {
        try {
            $batch = DrugBatch::with(['drug', 'inStocks', 'outStocks'])->findOrFail($id);
            
            $batch->remaining_days = $batch->remaining_days;
            $batch->is_near_expiry = $batch->isNearExpiry();
            $batch->is_expired = $batch->isExpired();

            return $this->success('获取成功', $batch->toArray());
        } catch (Exception $e) {
            return $this->error('批次不存在', [], 404, 404);
        }
    }

    /**
     * 更新批次
     */
    public function update(Request $request, $id)
    {
        try {
            $batch = DrugBatch::findOrFail($id);

            $validated = $request->validate([
                'purchase_price' => 'nullable|numeric|min:0',
                'sell_price' => 'nullable|numeric|min:0',
                'supplier' => 'nullable|string|max:100',
                'manufacturer' => 'nullable|string|max:100',
                'status' => 'nullable|integer|in:0,1,2,3'
            ]);

            $batch->update($validated);

            return $this->success('更新成功', $batch->toArray());
        } catch (Exception $e) {
            return $this->error('更新失败：' . $e->getMessage());
        }
    }

    /**
     * 获取药品的可用批次
     */
    public function getAvailableBatches(Request $request)
    {
        try {
            $drugId = $request->input('drug_id');
            $clinicId = $request->input('clinic_id');

            $batches = DrugBatch::where('drug_id', $drugId)
                ->where('clinic_id', $clinicId)
                ->where('status', 1)
                ->where('quantity', '>', 0)
                ->orderBy('expiry_date', 'asc')
                ->get();

            foreach ($batches as &$batch) {
                $batch->remaining_days = $batch->remaining_days;
                $batch->is_near_expiry = $batch->isNearExpiry();
            }

            return $this->success('获取成功', $batches->toArray());
        } catch (Exception $e) {
            return $this->error('获取失败：' . $e->getMessage(), [], 500, 500);
        }
    }
}
