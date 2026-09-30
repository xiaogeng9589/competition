<?php

namespace App\Http\Controllers\Drug;
use App\Http\Controllers\Controller;

use App\Models\Drug\DrugApply;
use App\Models\Drug\DrugApplyItem;
use App\Models\Drug\DrugInfo;
use App\Http\Requests\CreateDrugApplyRequest;
use App\Http\Requests\AuditDrugApplyRequest;
use App\Http\Requests\GetDrugApplyListRequest;
use App\Http\Requests\GetDrugApplyRecordsRequest;
use App\Filters\DrugApplyFilter;
use App\Filters\DrugApplyRecordFilter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;



class DrugApplyController extends Controller
{
    /**
     * 创建药品领用申请
     * @param CreateDrugApplyRequest $request
     * @return JsonResponse
     */
    public function createDrugApply(CreateDrugApplyRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');
        
        $validated = $request->validated();
        
        // 超级管理员不能创建领用申请（因为没有诊所）
        if ($user->isSuperAdmin()) {
            return $this->error('超级管理员无法创建药品领用申请', [], 403);
        }
        
        // 验证权限（医生、护士/治疗师、药房和库管可创建领用申请）
        if (!$this->canCreateDrugApply($user)) {
            return $this->error('无权限创建药品领用申请', [], 403);
        }
        
        // 验证用户是否有诊所
        if (!$user->clinic_id) {
            return $this->error('用户未关联诊所，无法创建领用申请', [], 400);
        }
        
        // 使用数据库事务处理
        return DB::transaction(function () use ($validated, $user) {
            // 创建领用申请主记录
            $drugApply = DrugApply::create([
                'clinic_id' => $user->clinic_id,
                'applicant_id' => $user->id,
                'title' => $validated['title'] ?? '药品领用申请',
                'remark' => $validated['remark'] ?? '',
                'apply_time' => $validated['apply_time'] ?? now(),
                'status' => 1, // 待审核
            ]);
            
            // 创建领用申请明细
            $totalQuantity = 0;
            $items = [];
            
            foreach ($validated['items'] as $itemData) {
                // 查找药品
                $drug = DrugInfo::find($itemData['drug_id']);
                
                // 验证诊所所有权
                if ($drug->clinic_id !== $user->clinic_id) {
                    return $this->error('无法申请其他诊所的药品', [], 403);
                }
                
                $item = [
                    'apply_id' => $drugApply->id,
                    'drug_id' => $itemData['drug_id'],
                    'apply_quantity' => $itemData['quantity'],
                    'actual_quantity' => 0,
                    'purpose' => $itemData['remark'] ?? '',
                ];
                
                $items[] = $item;
                $totalQuantity += $itemData['quantity'];
            }
            
            // 批量插入明细
            DrugApplyItem::insert($items);
            
            // 加载关联数据
            $drugApply->load(['applicant', 'items.drug']);
            
            return $this->created('药品领用申请创建成功', $drugApply->toArray());
        });
    }
    
    /**
     * 审核药品领用申请
     * @param AuditDrugApplyRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function auditDrugApply(AuditDrugApplyRequest $request, int $id): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');
        
        $validated = $request->validated();
        
        // 验证权限（药房、库管和合规角色可审核）
        if (!$this->canAuditDrugApply($user)) {
            return $this->error('无权限审核药品领用申请', [], 403);
        }
        
        // 查找领用申请
        $drugApply = DrugApply::with(['items.drug'])->find($id);
        if (!$drugApply) {
            return $this->error('药品领用申请不存在', [], 404);
        }
        
        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $drugApply->clinic_id !== $user->clinic_id) {
            return $this->error('无法审核其他诊所的药品领用申请', [], 403);
        }
        
        // 验证状态
        if ($drugApply->status !== 1) {
            return $this->error('该药品领用申请已审核或已完成', [], 400);
        }
        
        // 使用数据库事务处理
        return DB::transaction(function () use ($validated, $user, $drugApply) {
            // 更新领用申请状态
            $drugApply->update([
                'status' => $validated['audit_status'],
                'auditor_id' => $user->id,
                'audit_time' => now(),
                'reject_reason' => $validated['reject_reason'] ?? null,
            ]);
            
            // 如果审核通过，更新实际领用数量并扣减库存
            if ($validated['audit_status'] === 2) {
                foreach ($validated['items'] as $itemData) {
                    // 查找领用明细
                    $item = DrugApplyItem::find($itemData['item_id']);
                    
                    // 验证明细是否属于当前领用申请
                    if ($item->apply_id !== $drugApply->id) {
                        return $this->error('无效的领用明细', [], 400);
                    }
                    
                    // 更新实际领用数量
                    $item->update([
                        'actual_quantity' => $itemData['actual_quantity'],
                    ]);
                    
                    // 查找药品
                    $drug = DrugInfo::find($item->drug_id);
                    
                    // 扣减库存
                    if ($itemData['actual_quantity'] > 0) {
                        $drug->update([
                            'stock' => $drug->stock - $itemData['actual_quantity'],
                        ]);
                    }
                }
            }
            
            // 重新加载关联数据
            $drugApply->load(['applicant', 'auditor', 'items.drug']);
            
            $message = $validated['audit_status'] === 2 ? '药品领用申请审核通过' : '药品领用申请审核拒绝';
            
            return $this->success($message, $drugApply->toArray());
        });
    }
    
    /**
     * 获取药品领用申请列表
     * @param GetDrugApplyListRequest $request
     * @return JsonResponse
     */
    public function getDrugApplyList(GetDrugApplyListRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');
        
        // 构建查询
        $query = DrugApply::with(['applicant', 'auditor']);
        
        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }
        
        // 应用过滤器
        $filter = new DrugApplyFilter($query, $request->validated());
        $query = $filter->apply();
        
        // 分页查询
        $drugApplies = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 20));
        
        return $this->paginateData($drugApplies, '药品领用申请列表获取成功');
    }
    
    /**
     * 获取药品领用申请详情
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function getDrugApplyDetail(Request $request, int $id): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');
        
        // 查找领用申请
        $drugApply = DrugApply::with(['applicant', 'auditor', 'items.drug'])->find($id);
        if (!$drugApply) {
            return $this->error('药品领用申请不存在', [], 404);
        }
        
        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $drugApply->clinic_id !== $user->clinic_id) {
            return $this->error('无法查看其他诊所的药品领用申请', [], 403);
        }
        
        return $this->success('药品领用申请详情获取成功', $drugApply->toArray());
    }
    
    /**
     * 查询药品领用记录
     * @param GetDrugApplyRecordsRequest $request
     * @return JsonResponse
     */
    public function getDrugApplyRecords(GetDrugApplyRecordsRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');
        
        // 构建查询
        $query = DrugApplyItem::with(['apply', 'apply.applicant', 'drug'])
            ->whereHas('apply', function ($q) use ($user) {
                if (!$user->isSuperAdmin()) {
                    $q->where('clinic_id', $user->clinic_id);
                }
                // 只查询已通过的领用申请
                $q->where('status', 2);
            });
        
        // 应用过滤器
        $filter = new DrugApplyRecordFilter($query, $request->validated());
        $query = $filter->apply();
        
        // 分页查询
        $records = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('size', 20));
        
        return $this->paginateData($records, '药品领用记录查询成功');
    }
    
    /**
     * 取消药品领用申请
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function cancelDrugApply(Request $request, int $id): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');
        
        // 查找领用申请
        $drugApply = DrugApply::find($id);
        if (!$drugApply) {
            return $this->error('药品领用申请不存在', [], 404);
        }
        
        // 验证权限（申请人或管理员可以取消）
        if (!$user->isSuperAdmin() && !$user->isClinicAdmin() && $drugApply->applicant_id !== $user->id) {
            return $this->error('无权限取消该药品领用申请', [], 403);
        }
        
        // 验证诊所所有权
        if (!$user->isSuperAdmin() && $drugApply->clinic_id !== $user->clinic_id) {
            return $this->error('无法取消其他诊所的药品领用申请', [], 403);
        }
        
        // 验证状态
        if ($drugApply->status !== 1) {
            return $this->error('该药品领用申请已审核或已完成，无法取消', [], 400);
        }
        
        // 更新状态为已取消
        $drugApply->update([
            'status' => 4, // 已取消
        ]);
        
        return $this->success('药品领用申请取消成功', $drugApply->toArray());
    }

    private function canCreateDrugApply($user): bool
    {
        return $user->isClinicAdmin()
            || $user->hasRole('DOCTOR')
            || $user->hasRole('NURSE')
            || $user->hasRole('PHARMACIST')
            || $user->hasRole('STOCK_MANAGER');
    }

    private function canAuditDrugApply($user): bool
    {
        return $user->isSuperAdmin()
            || $user->isClinicAdmin()
            || $user->hasRole('PHARMACIST')
            || $user->hasRole('STOCK_MANAGER')
            || $user->hasRole('COMPLIANCE');
    }
}
