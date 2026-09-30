import request from '@/utils/http'

// ========== 医保配置管理 ==========

// 获取医保配置
export function fetchGetMedicareConfig(params?: any) {
  return request.get<any>({
    url: '/api/medicare/config',
    params
  })
}

// 保存医保配置
export function fetchSaveMedicareConfig(data: any) {
  return request.post({
    url: '/api/medicare/config',
    data
  })
}

// 测试医保连通性
export function fetchTestMedicareConnection(data?: any) {
  return request.post({
    url: '/api/medicare/config/test',
    data
  })
}
