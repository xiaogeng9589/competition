import request from '@/utils/http'

// ========== 药品验收管理 ==========

// 验收列表
export function fetchGetAcceptanceList(params?: any) {
  return request.get({
    url: '/api/drug-acceptance',
    params
  })
}

// 执行验收
export function fetchAcceptDrug(id: number, data: any) {
  return request.put({
    url: `/api/drug-acceptance/${id}/accept`,
    data
  })
}

// ========== 药品养护管理 ==========

// 养护记录列表
export function fetchGetMaintenanceList(params?: any) {
  return request.get({
    url: '/api/drug-maintenance',
    params
  })
}

// 创建养护记录
export function fetchAddMaintenance(data: any) {
  return request.post({
    url: '/api/drug-maintenance',
    data
  })
}

// ========== 温湿度监测 ==========

// 温湿度记录列表
export function fetchGetTemperatureList(params?: any) {
  return request.get({
    url: '/api/temperature-humidity',
    params
  })
}

// 创建温湿度记录
export function fetchAddTemperature(data: any) {
  return request.post({
    url: '/api/temperature-humidity',
    data
  })
}

// ========== 药品追溯 ==========

// 追溯记录列表
export function fetchGetTraceList(params?: any) {
  return request.get({
    url: '/api/drug-trace',
    params
  })
}

// 按药品追溯
export function fetchTraceByDrug(drugId: number, params?: any) {
  return request.get({
    url: `/api/drug-trace/drug/${drugId}`,
    params
  })
}
