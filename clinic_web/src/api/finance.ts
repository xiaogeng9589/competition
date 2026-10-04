import request from '@/utils/http'

// ========== 费用管理 ==========

// 获取按患者分组的费用列表（左侧面板）
export function fetchGetPatientFeeList(
  params?: any,
  options?: {
    showErrorMessage?: boolean
  }
) {
  return request.get({
    url: '/api/fees/patient-list',
    params,
    ...options
  })
}

// 获取患者费用明细（右侧面板）
export function fetchGetPatientFeeDetail(patientId: number, params?: any) {
  return request.get({
    url: `/api/fees/patient/${patientId}`,
    params
  })
}

// 获取患者收费历史（所有历史记录，不限日期）
export function fetchGetPatientFeeHistory(patientId: number) {
  return request.get({
    url: `/api/fees/patient/${patientId}/history`,
    showErrorMessage: false
  })
}

// 获取费用列表
export function fetchGetFeeList(params?: any) {
  return request.get<Api.Finance.FeeList>({
    url: '/api/fees',
    params
  })
}

// 录入费用
export function fetchAddFee(data: any) {
  return request.post({
    url: '/api/fees',
    data
  })
}

// 修改费用
export function fetchUpdateFee(id: number, data: any) {
  return request.put({
    url: `/api/fees/${id}`,
    data
  })
}

// 费用减免
export function fetchDiscountFee(id: number, data: any) {
  return request.put({
    url: `/api/fees/${id}/discount`,
    data
  })
}

// 获取费用详情
export function fetchGetFeeDetail(id: number) {
  return request.get({
    url: `/api/fees/${id}`
  })
}

// 标记已付款
export function fetchMarkFeePaid(id: number) {
  return request.put({
    url: `/api/fees/${id}/mark-paid`
  })
}

// 标记欠费
export function fetchMarkFeeArrears(id: number) {
  return request.put({
    url: `/api/fees/${id}/mark-arrears`
  })
}

// 退费
export function fetchRefundFee(id: number, data?: { reason?: string }) {
  return request.put({
    url: `/api/fees/${id}/refund`,
    data
  })
}

// ========== 结算管理 ==========

// 获取结算列表
export function fetchGetSettlementList(params?: any) {
  return request.get({
    url: '/api/settlements',
    params
  })
}

// 现金结算
export function fetchCashSettlement(data: any) {
  return request.post({
    url: '/api/settlements/cash',
    data
  })
}

// 医保预结算
export function fetchInsurancePreSettlement(data: any) {
  return request.post({
    url: '/api/settlements/insurance/pre',
    data
  })
}

// 医保结算
export function fetchInsuranceSettlement(data: any) {
  return request.post({
    url: '/api/settlements/insurance',
    data
  })
}

// 线上结算
export function fetchOnlineSettlement(data: any) {
  return request.post({
    url: '/api/settlements/online',
    data
  })
}

// 获取打印信息
export function fetchGetSettlementPrint(id: number) {
  return request.get({
    url: `/api/settlements/${id}/print`
  })
}

export interface ChargeResult {
  settlement: { id: number; actual_pay: string; rounding_adjustment: string; pay_type: string }
  fee_items: Array<{ type: string; settled_amount: string }>
  change_amount: number
}
export const fetchCharge = (data: {
  patient_id: number
  fee_item_ids: number[]
  actual_amount: number
  payments: Array<{ method: string; amount: number }>
}) => request.post<ChargeResult>({ url: '/api/settlements/charge', data })
export const fetchUpdateFeeLine = (
  id: number,
  data: { kind: string; line_id: number; unit_price: number }
) => request.put({ url: `/api/fees/${id}/line-price`, data })
