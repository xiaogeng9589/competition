import request from '@/utils/http'

// 获取用户列表
export function fetchGetUserList(params: Api.SystemManage.UserSearchParams) {
  return request.get<Api.SystemManage.UserList>({
    url: '/api/users',
    params
  })
}

// 添加用户
export function fetchAddUser(data: any) {
  return request.post({
    url: '/api/users',
    data
  })
}

// 更新用户
export function fetchUpdateUser(id: number, data: any) {
  return request.put({
    url: `/api/users/${id}`,
    data
  })
}

// 删除用户
export function fetchDeleteUser(id: number) {
  return request.del({
    url: `/api/users/${id}`
  })
}

// 获取诊所列表
export function fetchGetClinicList(params?: any) {
  return request.get<any>({
    url: '/api/clinics',
    params
  })
}

// 获取角色列表
export function fetchGetRoleList(params?: any) {
  return request.get<Api.SystemManage.RoleList>({
    url: '/api/roles',
    params
  })
}
