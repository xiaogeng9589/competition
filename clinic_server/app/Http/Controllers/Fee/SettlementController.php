<?php

namespace App\Http\Controllers\Fee;
use App\Http\Controllers\Controller;

use App\Models\Fee\SettlementRecord;
use App\Models\Fee\FeeItem;
use App\Models\Patient\PatientInfo;
use App\Http\Requests\CashSettlementRequest;
use App\Http\Requests\InsuranceSettlementRequest;
use App\Http\Requests\OnlineSettlementRequest;
use App\Filters\GetSettlementRecordsFilter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Carbon\Carbon;

class SettlementController extends Controller
{
    /**
     * 现金结算
     * @param CashSettlementRequest $request
     * @return JsonResponse
     */
    public function cashSettlement(CashSettlementRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 验证权限（前台/导诊、收银/财务可以进行结算）
        if (!$this->canSettle($user)) {
            return $this->error('无权限进行结算操作', [], 403);
        }

        // 查找患者，验证诊所所有权
        $patient = PatientInfo::find($validated['patient_id']);
        if (!$user->isSuperAdmin() && $patient->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的患者结算', [], 403);
        }

        // 获取费用明细
        $feeItems = FeeItem::whereIn('id', $validated['fee_item_ids'])
            ->where('patient_id', $validated['patient_id'])
            ->get();

        if ($feeItems->isEmpty()) {
            return $this->error('未找到符合条件的费用记录', [], 404);
        }

        // 计算费用总额和减免总额
        $total = $feeItems->sum('amount');
        $discount = $feeItems->sum('discount');
        $actualPay = $feeItems->sum('actual_amount');

        // 计算找零金额
        $changeAmount = $validated['received_amount'] - $actualPay;
        if ($changeAmount < 0) {
            return $this->error('收款金额不足', [], 400);
        }

        // 生成结算单号
        $settlementNo = 'SET' . Carbon::now()->format('YmdHis') . Str::random(6);

        // 创建结算记录
        $settlement = SettlementRecord::create([
            'clinic_id' => $patient->clinic_id,
            'patient_id' => $validated['patient_id'],
            'no' => $settlementNo,
            'total' => $total,
            'discount' => $discount,
            'actual_pay' => $actualPay,
            'pay_type' => '现金',
            'insurance_pay' => 0,
            'personal_pay' => $actualPay,
            'pay_no' => null,
            'pay_time' => now(),
            'status' => 1, // 已结算
            'operator_id' => $user->id,
            'receipt_url' => null,
        ]);

        // 更新费用项状态为已付款
        FeeItem::whereIn('id', $validated['fee_item_ids'])->update([
            'status' => FeeItem::STATUS_PAID,
            'paid_at' => now(),
        ]);

        return $this->success('现金结算成功', [
            'settlement' => $settlement->toArray(),
            'received_amount' => $validated['received_amount'],
            'change_amount' => $changeAmount,
            'fee_items' => $feeItems->toArray(),
        ]);
    }

    /**
     * 医保结算
     * @param InsuranceSettlementRequest $request
     * @return JsonResponse
     */
    public function insuranceSettlement(InsuranceSettlementRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 验证权限（前台/导诊、收银/财务可以进行结算）
        if (!$this->canSettle($user)) {
            return $this->error('无权限进行结算操作', [], 403);
        }

        // 查找患者，验证诊所所有权
        $patient = PatientInfo::find($validated['patient_id']);
        if (!$user->isSuperAdmin() && $patient->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的患者结算', [], 403);
        }

        // 获取费用明细
        $feeItems = FeeItem::whereIn('id', $validated['fee_item_ids'])
            ->where('patient_id', $validated['patient_id'])
            ->get();

        if ($feeItems->isEmpty()) {
            return $this->error('未找到符合条件的费用记录', [], 404);
        }

        // 计算费用总额和减免总额
        $total = $feeItems->sum('amount');
        $discount = $feeItems->sum('discount');
        $actualPay = $feeItems->sum('actual_amount');

        // 发起医保真实扣费（模拟调用服务商接口）
        $cashPay = $request->input('cash_pay', 0);
        $fundPay = $request->input('fund_pay', round($actualPay * 0.7, 2));
        $acctPay = $request->input('acct_pay', $actualPay - $fundPay - $cashPay);

        $insurancePay = $fundPay + $acctPay;
        $personalPay = $cashPay;

        // 生成结算单号
        $settlementNo = 'SET' . Carbon::now()->format('YmdHis') . Str::random(6);

        // 创建结算记录
        $settlement = SettlementRecord::create([
            'clinic_id' => $patient->clinic_id,
            'patient_id' => $validated['patient_id'],
            'no' => $settlementNo,
            'total' => $total,
            'discount' => $discount,
            'actual_pay' => $actualPay,
            'pay_type' => '医保',
            'insurance_pay' => $insurancePay,
            'personal_pay' => $personalPay,
            'pay_no' => $validated['insurance_no'],
            'pay_time' => now(),
            'status' => 1, // 已结算
            'operator_id' => $user->id,
            'receipt_url' => null,
            'medicare_trans_id' => 'M' . time() . rand(1000, 9999), // 模拟流水号
            'fund_pay' => $fundPay,
            'acct_pay' => $acctPay,
            'cash_pay' => $cashPay,
            'pre_settle_info' => json_encode(['msg' => 'mocked', 'source' => 'wechat_medicare'])
        ]);

        // 更新费用项状态为已付款
        FeeItem::whereIn('id', $validated['fee_item_ids'])->update([
            'status' => FeeItem::STATUS_PAID,
            'paid_at' => now(),
        ]);

        return $this->success('医保结算成功', [
            'settlement' => $settlement->toArray(),
            'fee_items' => $feeItems->toArray(),
            'insurance_no' => $validated['insurance_no'],
        ]);
    }

    public function insurancePreSettlement(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $validated = $request->validate([
            'patient_id' => 'required|integer|exists:patient_infos,id',
            'fee_item_ids' => 'required|array',
            'fee_item_ids.*' => 'integer|exists:fee_items,id',
        ]);

        $feeItems = FeeItem::whereIn('id', $validated['fee_item_ids'])
            ->where('patient_id', $validated['patient_id'])
            ->get();

        if ($feeItems->isEmpty()) {
            return $this->error('未找到符合条件的费用记录', [], 404);
        }

        $total = $feeItems->sum('amount');
        $discount = $feeItems->sum('discount');
        $actualPay = $feeItems->sum('actual_amount');

        // 模拟调用医保预结算接口返回结构
        $fundPay = round($actualPay * 0.4, 2); // 统筹支付 40%
        $acctPay = round($actualPay * 0.3, 2); // 账户支付 30%
        $cashPay = $actualPay - $fundPay - $acctPay; // 剩余自费

        return $this->success('预结算成功', [
            'total_amount' => $actualPay,
            'medicare_fund_pay' => $fundPay, // 医保统筹
            'medicare_acct_pay' => $acctPay, // 医保个账
            'self_cash_pay' => $cashPay, // 需要现金/微信/支付宝支付的金额
            'pre_settle_info' => [
                'simulated_msg' => '此为模拟预结算结果'
            ]
        ]);
    }

    /**
     * 线上结算
     * @param OnlineSettlementRequest $request
     * @return JsonResponse
     */
    public function onlineSettlement(OnlineSettlementRequest $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 获取验证后的数据
        $validated = $request->validated();

        // 验证权限（前台/导诊、收银/财务可以进行结算）
        if (!$this->canSettle($user)) {
            return $this->error('无权限进行结算操作', [], 403);
        }

        // 查找患者，验证诊所所有权
        $patient = PatientInfo::find($validated['patient_id']);
        if (!$user->isSuperAdmin() && $patient->clinic_id !== $user->clinic_id) {
            return $this->error('无法操作其他诊所的患者结算', [], 403);
        }

        // 获取费用明细
        $feeItems = FeeItem::whereIn('id', $validated['fee_item_ids'])
            ->where('patient_id', $validated['patient_id'])
            ->get();

        if ($feeItems->isEmpty()) {
            return $this->error('未找到符合条件的费用记录', [], 404);
        }

        // 计算费用总额和减免总额
        $total = $feeItems->sum('amount');
        $discount = $feeItems->sum('discount');
        $actualPay = $feeItems->sum('actual_amount');

        // 生成结算单号
        $settlementNo = 'SET' . Carbon::now()->format('YmdHis') . Str::random(6);

        // 创建结算记录
        $settlement = SettlementRecord::create([
            'clinic_id' => $patient->clinic_id,
            'patient_id' => $validated['patient_id'],
            'no' => $settlementNo,
            'total' => $total,
            'discount' => $discount,
            'actual_pay' => $actualPay,
            'pay_type' => $validated['pay_channel'],
            'insurance_pay' => 0,
            'personal_pay' => $actualPay,
            'pay_no' => $validated['pay_no'],
            'pay_time' => $validated['pay_time'],
            'status' => 1, // 已结算
            'operator_id' => $user->id,
            'receipt_url' => null,
        ]);

        // 更新费用项状态为已付款
        FeeItem::whereIn('id', $validated['fee_item_ids'])->update([
            'status' => FeeItem::STATUS_PAID,
            'paid_at' => now(),
        ]);

        return $this->success('线上结算成功', [
            'settlement' => $settlement->toArray(),
            'fee_items' => $feeItems->toArray(),
            'pay_channel' => $validated['pay_channel'],
        ]);
    }

    /**
     * 获取结算单信息（用于打印）
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function getSettlementPrintInfo(Request $request, int $id): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 查找结算记录
        $settlement = SettlementRecord::find($id);
        if (!$settlement) {
            return $this->error('结算单不存在', [], 404);
        }

        // 验证权限
        if (!$user->isSuperAdmin() && $settlement->clinic_id !== $user->clinic_id) {
            return $this->error('无权限查看该结算单', [], 403);
        }

        // 获取患者信息和操作人信息
        $settlement->load(['patient', 'operator', 'clinic']);

        // 获取费用明细（这里需要根据实际业务逻辑关联费用记录）
        // 假设我们可以通过患者ID获取该患者的所有未结算费用
        $feeItems = FeeItem::where('patient_id', $settlement->patient_id)
            ->where('created_at', '<=', $settlement->pay_time)
            ->get();

        return $this->success('获取结算单打印信息成功', [
            'settlement' => $settlement->toArray(),
            'fee_items' => $feeItems->toArray(),
        ]);
    }

    /**
     * 获取结算记录列表
     * @param Request $request
     * @return JsonResponse
     */
    public function getSettlementRecords(Request $request): JsonResponse
    {
        // 获取当前登录用户
        $user = $request->user('sanctum');

        // 构建查询条件
        $query = SettlementRecord::query()
            ->with(['patient', 'operator', 'clinic']);

        // 非超级管理员只能查看自己诊所的记录
        if (!$user->isSuperAdmin()) {
            $query->where('clinic_id', $user->clinic_id);
        }

        // 应用过滤器
        $filter = new GetSettlementRecordsFilter($query, $request->all());
        $query = $filter->apply();

        // 分页查询
        $settlements = $query->orderBy('pay_time', 'desc')
            ->paginate($request->input('size', 20));

        return $this->paginateData($settlements, '获取结算记录列表成功');
    }

    private function canSettle($user): bool
    {
        return $user->isSuperAdmin()
            || $user->isClinicAdmin()
            || $user->hasRole('RECEPTIONIST')
            || $user->hasRole('FINANCE');
    }
}
