import request from '@/utils/http'

/**
 * 按钮权限列表
 * @param params 查询参数
 * @returns 按钮权限列表
 */
export function fetchGetAuthMarkList(params?: any) {
  return request.get({
    url: '/api/auth-marks',
    params
  })
}

/**
 * 按钮权限详情
 * @param id 按钮权限ID
 * @returns 按钮权限详情
 */
export function fetchGetAuthMarkDetail(id: number) {
  return request.get({
    url: `/api/auth-marks/${id}`
  })
}

/**
 * 创建按钮权限
 * @param data 按钮权限数据
 * @returns 创建结果
 */
export function fetchAddAuthMark(data: any) {
  return request.post({
    url: '/api/auth-marks',
    data
  })
}

/**
 * 更新按钮权限
 * @param id 按钮权限ID
 * @param data 按钮权限数据
 * @returns 更新结果
 */
export function fetchUpdateAuthMark(id: number, data: any) {
  return request.put({
    url: `/api/auth-marks/${id}`,
    data
  })
}

/**
 * 删除按钮权限
 * @param id 按钮权限ID
 * @returns 删除结果
 */
export function fetchDeleteAuthMark(id: number) {
  return request.del({
    url: `/api/auth-marks/${id}`
  })
}
