import request from '@/utils/http'

// ========== 库存管理 ==========

// 入库
export function fetchStockIn(data: any) {
  return request.post({
    url: '/api/stocks/in',
    data
  })
}

// 获取入库记录
export function fetchGetStockInList(params?: any) {
  return request.get({
    url: '/api/stocks/in',
    params
  })
}

// 出库
export function fetchStockOut(data: any) {
  return request.post({
    url: '/api/stocks/out',
    data
  })
}

// 获取出库记录
export function fetchGetStockOutList(params?: any) {
  return request.get({
    url: '/api/stocks/out',
    params
  })
}

// 创建盘点记录
export function fetchAddStock(data: any) {
  return request.post({
    url: '/api/stocks',
    data
  })
}

// 获取盘点记录列表
export function fetchGetStockList(params?: any) {
  return request.get({
    url: '/api/stocks',
    params
  })
}

// 获取盘点详情
export function fetchGetStockDetail(id: number) {
  return request.get({
    url: `/api/stocks/${id}`
  })
}

// 添加盘点明细
export function fetchAddStockItems(id: number, data: any) {
  return request.post({
    url: `/api/stocks/${id}/items`,
    data
  })
}

// 提交盘点
export function fetchSubmitStock(id: number) {
  return request.put({
    url: `/api/stocks/${id}/submit`
  })
}

// 审核盘点
export function fetchAuditStock(id: number, data: any) {
  return request.put({
    url: `/api/stocks/${id}/audit`,
    data
  })
}

// 获取库存预警
export function fetchGetStockAlerts(params?: any) {
  return request.get({
    url: '/api/stocks/alerts',
    params
  })
}

// ========== 药品领用 ==========

// 获取领用申请列表
export function fetchGetDrugApplyList(params?: any) {
  return request.get<Api.Drug.DrugApplyList>({
    url: '/api/drug-applies',
    params
  })
}

// 创建领用申请
export function fetchAddDrugApply(data: any) {
  return request.post({
    url: '/api/drug-applies',
    data
  })
}

// 审核领用申请
export function fetchAuditDrugApply(id: number, data: any) {
  return request.put({
    url: `/api/drug-applies/${id}/audit`,
    data
  })
}

// 取消领用申请
export function fetchCancelDrugApply(id: number) {
  return request.put({
    url: `/api/drug-applies/${id}/cancel`
  })
}

// 获取领用申请详情
export function fetchGetDrugApplyDetail(id: number) {
  return request.get({
    url: `/api/drug-applies/${id}`
  })
}

// 获取领用记录
export function fetchGetDrugApplyRecords(params?: any) {
  return request.get({
    url: '/api/drug-applies/records',
    params
  })
}
