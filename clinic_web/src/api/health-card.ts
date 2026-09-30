import request from '@/utils/http'

// 获取电子健康卡配置
export function fetchGetHealthCardConfig(params?: any) {
  return request.get<any>({
    url: '/api/health-card/config',
    params
  })
}

// 保存电子健康卡配置
export function fetchSaveHealthCardConfig(data: any) {
  return request.post({
    url: '/api/health-card/config',
    data
  })
}

// 测试健康卡网关连通性
export function fetchTestHealthCardConnection(data?: any) {
  return request.post({
    url: '/api/health-card/config/test',
    data
  })
}

// 扫码接诊
export function fetchScanHealthCard(data: { token: string }) {
  return request.post({
    url: '/api/health-card/scan',
    data
  })
}
