import request from '@/utils/http'

// 获取操作日志
export function fetchGetOperationLogs(params?: any) {
  return request.get({
    url: '/api/logs/operation',
    params
  })
}

// 获取登录日志
export function fetchGetLoginLogs(params?: any) {
  return request.get({
    url: '/api/logs/login',
    params
  })
}

// 获取敏感操作审计
export function fetchGetSensitiveLogs(params?: any) {
  return request.get({
    url: '/api/logs/sensitive',
    params
  })
}

// 导出操作日志
export function fetchExportOperationLogs(params?: any) {
  return request.get({
    url: '/api/logs/export',
    params
  })
}
