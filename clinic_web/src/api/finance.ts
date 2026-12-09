import request from '@/utils/http'

export interface PatientFeeSummary {
  patient_id: number
  patient_name: string
  gender: number
  total_amount: number | string
  paid_amount?: number | string
  item_count?: number
  fee_types?: string[]
  doctor_name?: string | null
  latest_pay_type?: string | null
  latest_time: string
  has_unpaid: boolean
  has_arrears: boolean
  has_held: boolean
  has_history?: boolean
  has_fee: boolean
}
export interface FeeLine {
  line_id?: number
  kind?: 'drug_item' | 'examination' | 'fee'
  category?: string
  name: string
  detail?: string
  remark?: string
  quantity: number | string
  unit: string
  unit_price: number | string
  amount: number | string
}
export interface FeeGroup {
  fee_id: number
  type: string
  visit_id: number
  amount: number | string
  discount: number | string
  actual_amount: number | string
  status: number
  is_held: boolean
  status_text: string
  created_at: string
  detail_items: FeeLine[]
}
export interface FeeHistoryItem {
  id: number
  type: string
  visit_id: number
  amount: number | string
  discount: number | string
  actual_amount: number | string
  status: number
  status_text: string
  created_at: string
  detail_items: FeeLine[]
  settlement: { pay_type: string; pay_time: string; operator: string } | null
}
export interface PatientFeeDetail {
  patient: {
    id: number
    name: string
    gender: number
    age: number
    age_months?: number
    phone?: string
  }
  current_visit: {
    id: number
    doctor_name?: string
    department_name?: string
    diagnosis?: string | null
    visit_time: string
  } | null
  fee_groups: FeeGroup[]
  category_summary?: Array<{ type: string; count: number; amount: number }>
  fee_policy: { cashier_item_price_edit: boolean; arrears_enabled: boolean }
  total_amount: number | string
  unpaid_amount: number | string
  settlements: Array<{ id: number; no: string; actual_pay: string; pay_time: string }>
}
export type FeeWorkbenchAction = 'hold' | 'resume' | 'close' | 'arrears'
export const fetchFeeWorkbenchAction = (data: {
  patient_id: number
  fee_item_ids: number[]
  action: FeeWorkbenchAction
}) => request.put({ url: '/api/fees/workbench-action', data })

// ========== 费用管理 ==========

// 获取按患者分组的费用列表（左侧面板）
export function fetchGetPatientFeeList(
  params?: any,
  options?: {
    showErrorMessage?: boolean
  }
) {
  return request.get<{ list: PatientFeeSummary[]; tabs: Record<string, number> }>({
    url: '/api/fees/patient-list',
    params,
    ...options
  })
}

// 获取患者费用明细（右侧面板）
export function fetchGetPatientFeeDetail(patientId: number, params?: any) {
  return request.get<PatientFeeDetail>({
    url: `/api/fees/patient/${patientId}`,
    params
  })
}

// 获取患者收费历史（所有历史记录，不限日期）
export function fetchGetPatientFeeHistory(patientId: number) {
  return request.get<{ list: FeeHistoryItem[]; patient: { id: number; name: string } }>({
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
