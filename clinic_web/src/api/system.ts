import request from '@/utils/http'

// ========== 参数配置 ==========

// 获取配置列表
export function fetchGetConfigList(params?: any) {
  return request.get({
    url: '/api/configs',
    params
  })
}

// 设置配置
export function fetchSetConfig(data: any) {
  return request.post({
    url: '/api/configs',
    data
  })
}

// 删除配置
export function fetchDeleteConfig(id: number) {
  return request.del({
    url: `/api/configs/${id}`
  })
}

// ========== 操作日志 ==========

// 获取操作日志列表
export function fetchGetOperationLogList(params?: any) {
  return request.get({
    url: '/api/logs/operation',
    params
  })
}

// 导出日志
export function fetchExportLogs(params?: any) {
  return request.get({
    url: '/api/logs/export',
    params,
    responseType: 'blob'
  })
}

// ========== 通知管理 ==========

// 发送通知（管理员）
export function fetchSendNotification(data: any) {
  return request.post({
    url: '/api/platform/notifications/send',
    data
  })
}

// 获取通知列表
export function fetchGetNotificationList(params?: any) {
  return request.get({
    url: '/api/notifications',
    params
  })
}

// 获取未读通知数量
export function fetchGetUnreadCount() {
  return request.get({
    url: '/api/notifications/unread-count',
    showErrorMessage: false
  })
}

// 标记单条通知已读
export function fetchMarkNotificationRead(id: number) {
  return request.put({
    url: `/api/notifications/${id}/read`
  })
}

// 全部标记已读
export function fetchMarkAllNotificationsRead() {
  return request.put({
    url: '/api/notifications/read-all'
  })
}

// 删除通知
export function fetchDeleteNotification(id: number) {
  return request.del({
    url: `/api/notifications/${id}`
  })
}

// ========== 图片管理 ==========

// 上传图片
export function fetchUploadImage(data: FormData) {
  return request.post({
    url: '/api/images/upload',
    data,
    headers: {
      'Content-Type': 'multipart/form-data'
    }
  })
}

// 获取图片列表
export function fetchGetImageList(params?: any) {
  return request.get({
    url: '/api/images',
    params
  })
}

// 设置默认图片
export function fetchSetDefaultImage(id: number) {
  return request.put({
    url: `/api/images/${id}/set-default`
  })
}

// 删除图片
export function fetchDeleteImage(id: number) {
  return request.del({
    url: `/api/images/${id}`
  })
}

// ========== 菜单权限管理 ==========

// 获取菜单树
export function fetchGetMenuTree() {
  return request.get({
    url: '/api/menu-permissions/tree'
  })
}

// 获取当前用户菜单
export function fetchGetCurrentMenu() {
  return request.get({
    url: '/api/menu-permissions/current'
  })
}

// 获取诊所角色列表
export function fetchGetClinicRoles(params?: any) {
  return request.get({
    url: '/api/menu-permissions/roles',
    params
  })
}

// 创建诊所角色
export function fetchAddClinicRole(data: any) {
  return request.post({
    url: '/api/menu-permissions/roles',
    data
  })
}

// 删除诊所角色
export function fetchDeleteClinicRole(id: number) {
  return request.del({
    url: `/api/menu-permissions/roles/${id}`
  })
}

// 获取角色权限
export function fetchGetClinicRolePermissions(id: number) {
  return request.get({
    url: `/api/menu-permissions/roles/${id}/permissions`
  })
}

// 分配角色权限
export function fetchSetClinicRolePermissions(id: number, data: any) {
  return request.put({
    url: `/api/menu-permissions/roles/${id}/permissions`,
    data
  })
}

// 获取员工列表
export function fetchGetStaffList(params?: any) {
  return request.get({
    url: '/api/menu-permissions/staff',
    params
  })
}

// 获取员工权限
export function fetchGetStaffPermissions(id: number) {
  return request.get({
    url: `/api/menu-permissions/staff/${id}/permissions`
  })
}

// 修改员工角色
export function fetchSetStaffRole(id: number, data: any) {
  return request.put({
    url: `/api/menu-permissions/staff/${id}/role`,
    data
  })
}
