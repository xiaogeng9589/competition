<?php

namespace App\Http\Controllers\Fee;
use App\Http\Controllers\Controller;

use App\Models\Fee\SettlementRecord;
use App\Models\Fee\FeeItem;
use App\Http\Requests\CashSettlementRequest;
use App\Http\Requests\InsuranceSettlementRequest;
use App\Http\Requests\OnlineSettlementRequest;
use App\Filters\GetSettlementRecordsFilter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SettlementController extends Controller
{
    public function charge(Request $request): JsonResponse
    {
        $data = $request->validate([
            'patient_id' => 'required|integer', 'fee_item_ids' => 'required|array|min:1',
            'fee_item_ids.*' => 'required|integer|distinct',
            'actual_amount' => 'nullable|numeric|between:0,99999999',
            'payments' => 'required|array|min:1|max:7',
            'payments.*.method' => 'required|in:聚合支付,现金,医保,微信,支付宝,美团,抖音',
            'payments.*.amount' => 'required|numeric|between:0,99999999',
        ]);
        return $this->success('收费成功', app(\App\Services\FeePolicyService::class)->settle($request->user(), $data));
    }

    /**
     * 现金结算
     * @param CashSettlementRequest $request
     * @return JsonResponse
     */
    public function cashSettlement(CashSettlementRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['payments'] = [['method' => '现金', 'amount' => $data['received_amount']]];
        return $this->success('现金结算成功', app(\App\Services\FeePolicyService::class)->settle($request->user(), $data));
    }

    /**
     * 医保结算
     * @param InsuranceSettlementRequest $request
     * @return JsonResponse
     */
    public function insuranceSettlement(InsuranceSettlementRequest $request): JsonResponse
    {
        $data = $request->validated();
        $policy = app(\App\Services\FeePolicyService::class);
        $sum = FeeItem::where('patient_id', $data['patient_id'])->whereIn('id', $data['fee_item_ids'])->sum('actual_amount');
        $amount = $policy->roundCents($policy->cents($sum), $policy->settings((int) app(\App\Support\Workspace\WorkspaceContext::class)->clinicId)['fee_rounding']) / 100;
        $data['payments'] = [['method' => '医保', 'amount' => $amount]];
        $data['pay_no'] = $data['insurance_no'];
        return $this->success('医保结算成功', app(\App\Services\FeePolicyService::class)->settle($request->user(), $data));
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
        $data = $request->validated();
        $policy = app(\App\Services\FeePolicyService::class);
        $sum = FeeItem::where('patient_id', $data['patient_id'])->whereIn('id', $data['fee_item_ids'])->sum('actual_amount');
        $amount = $policy->roundCents($policy->cents($sum), $policy->settings((int) app(\App\Support\Workspace\WorkspaceContext::class)->clinicId)['fee_rounding']) / 100;
        $data['payments'] = [['method' => $data['pay_channel'], 'amount' => $amount]];
        return $this->success('线上结算成功', $policy->settle($request->user(), $data));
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

        $feeItems = FeeItem::where('clinic_id', $settlement->clinic_id)
            ->where('settlement_id', $settlement->id)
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

}
