import request from '@/utils/http'

// ========== 药品列表管理 ==========

// 获取药品列表
export function fetchGetDrugList(params: any) {
  return request.get<Api.Drug.DrugList>({
    url: '/api/drugs',
    params
  })
}

// 获取药品详情
export function fetchGetDrugDetail(id: number) {
  return request.get({
    url: `/api/drugs/${id}`
  })
}

// 添加药品
export function fetchAddDrug(data: any) {
  return request.post({
    url: '/api/drugs',
    data
  })
}

// 更新药品
export function fetchUpdateDrug(id: number, data: any) {
  return request.put({
    url: `/api/drugs/${id}`,
    data
  })
}

// 药品下架
export function fetchOfflineDrug(id: number) {
  return request.put({
    url: `/api/drugs/${id}/offline`
  })
}

// 药品上架
export function fetchOnlineDrug(id: number) {
  return request.put({
    url: `/api/drugs/${id}/online`
  })
}

// 删除药品
export function fetchDeleteDrug(id: number) {
  return request.del({
    url: `/api/drugs/${id}`
  })
}

// ========== 药品分类管理 ==========

// 获取药品分类列表/树形结构
export function fetchGetDrugCategories(params?: any) {
  return request.get<Api.Drug.CategoryItem[]>({
    url: '/api/drug-categories',
    params
  })
}

// 创建药品分类
export function fetchAddDrugCategory(data: any) {
  return request.post({
    url: '/api/drug-categories',
    data
  })
}

// 更新药品分类
export function fetchUpdateDrugCategory(id: number, data: any) {
  return request.put({
    url: `/api/drug-categories/${id}`,
    data
  })
}

// 删除药品分类
export function fetchDeleteDrugCategory(id: number) {
  return request.del({
    url: `/api/drug-categories/${id}`
  })
}

// 批量启用/禁用分类
export function fetchBatchToggleCategoryStatus(data: { ids: number[]; status: number }) {
  return request.post({
    url: '/api/drug-categories/batch-toggle-status',
    data
  })
}

// ========== 药品批次管理 ==========

// 获取药品批次列表
export function fetchGetDrugBatches(params?: any) {
  return request.get<Api.Drug.BatchList>({
    url: '/api/drug-batches',
    params
  })
}

// 获取药品可用批次
export function fetchGetAvailableBatches(params: { drug_id: number; clinic_id: number }) {
  return request.get<Api.Drug.BatchItem[]>({
    url: '/api/drug-batches/available',
    params
  })
}

// 获取批次详情
export function fetchGetDrugBatchDetail(id: number) {
  return request.get<Api.Drug.BatchItem>({
    url: `/api/drug-batches/${id}`
  })
}

// 更新批次信息
export function fetchUpdateDrugBatch(id: number, data: any) {
  return request.put({
    url: `/api/drug-batches/${id}`,
    data
  })
}

// ========== 库存入库管理 ==========

// 药品入库
export function fetchDrugStockIn(data: any) {
  return request.post({
    url: '/api/stocks/in',
    data
  })
}

// 入库记录列表
export function fetchGetInStockList(params?: any) {
  return request.get<Api.Drug.InStockList>({
    url: '/api/stocks/in',
    params
  })
}

// ========== 库存出库管理 ==========

// 药品出库
export function fetchDrugStockOut(data: any) {
  return request.post({
    url: '/api/stocks/out',
    data
  })
}

// 出库记录列表
export function fetchGetOutStockList(params?: any) {
  return request.get<Api.Drug.OutStockList>({
    url: '/api/stocks/out',
    params
  })
}

// ========== 库存盘点管理 ==========

// 创建盘点单
export function fetchCreateStockCheck(data: any) {
  return request.post({
    url: '/api/stocks/checks',
    data
  })
}

// 确认盘点
export function fetchConfirmStockCheck(id: number, data: { auditor_id: number }) {
  return request.put({
    url: `/api/stocks/checks/${id}/confirm`,
    data
  })
}

// 盘点记录列表
export function fetchGetStockCheckList(params?: any) {
  return request.get<Api.Drug.StockCheckList>({
    url: '/api/stocks/checks',
    params
  })
}

// ========== 库存预警管理 ==========

// 效期预警列表
export function fetchGetExpiryAlerts(params: { clinic_id: number; warning_days?: number }) {
  return request.get<Api.Drug.ExpiryAlert[]>({
    url: '/api/stocks/alerts/expiry',
    params
  })
}

// 库存预警列表
export function fetchGetStockAlerts(params: { clinic_id: number }) {
  return request.get<Api.Drug.StockAlert[]>({
    url: '/api/stocks/alerts/stock',
    params
  })
}
