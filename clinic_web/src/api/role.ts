import request from '@/utils/http'

// ========== 角色管理 ==========

// 获取角色列表
export function fetchGetRoleList(params?: any) {
  return request.get({
    url: '/api/roles',
    params
  })
}

// 新增角色
export function fetchAddRole(data: any) {
  return request.post({
    url: '/api/roles',
    data
  })
}

// 更新角色
export function fetchUpdateRole(id: number, data: any) {
  return request.put({
    url: `/api/roles/${id}`,
    data
  })
}

// 删除角色
export function fetchDeleteRole(id: number) {
  return request.del({
    url: `/api/roles/${id}`
  })
}

// 绑定权限到角色
export function fetchBindPermissions(roleId: number, data: { perm_ids: number[] }) {
  return request.post({
    url: `/api/roles/${roleId}/bind-permissions`,
    data
  })
}

// 解绑权限
export function fetchUnbindPermissions(roleId: number, data: { permission_ids: number[] }) {
  return request.del({
    url: `/api/roles/${roleId}/unbind-permissions`,
    data
  })
}

// 获取角色权限
export function fetchGetRolePermissions(roleId: number) {
  return request.get<{ perm_ids: number[]; permissions: any[] }>({
    url: `/api/roles/${roleId}/permissions`
  })
}

// ========== 权限管理 ==========

// 获取权限列表
export function fetchGetPermissionList(params?: any) {
  return request.get({
    url: '/api/permissions',
    params
  })
}

// 新增权限
export function fetchAddPermission(data: any) {
  return request.post({
    url: '/api/permissions',
    data
  })
}

// 更新权限
export function fetchUpdatePermission(id: number, data: any) {
  return request.put({
    url: `/api/permissions/${id}`,
    data
  })
}

// 删除权限
export function fetchDeletePermission(id: number) {
  return request.del({
    url: `/api/permissions/${id}`
  })
}

// 获取权限树结构
export function fetchGetPermissionTree() {
  return request.get<any[]>({
    url: '/api/permissions/tree'
  })
}

// ========== 权限模板管理 ==========

// 获取权限模板列表
export function fetchGetPermissionTemplateList(params?: any) {
  return request.get({
    url: '/api/permission-templates',
    params
  })
}

// 获取权限模板详情
export function fetchGetPermissionTemplate(id: number) {
  return request.get({
    url: `/api/permission-templates/${id}`
  })
}

// 创建权限模板
export function fetchCreatePermissionTemplate(data: { name: string; code?: string; description?: string; perm_ids: number[] }) {
  return request.post({
    url: '/api/permission-templates',
    data
  })
}

// 更新权限模板
export function fetchUpdatePermissionTemplate(id: number, data: { name: string; code?: string; description?: string; perm_ids: number[] }) {
  return request.put({
    url: `/api/permission-templates/${id}`,
    data
  })
}

// 删除权限模板
export function fetchDeletePermissionTemplate(id: number) {
  return request.del({
    url: `/api/permission-templates/${id}`
  })
}

// 获取权限模板的权限ID列表
export function fetchGetPermissionTemplatePermissions(id: number) {
  return request.get<{ perm_ids: number[] }>({
    url: `/api/permission-templates/${id}/permissions`
  })
}
