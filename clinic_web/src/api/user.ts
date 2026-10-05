import request from '@/utils/http'

/**
 * 登录
 * @param params 登录参数
 * @returns 登录响应
 */
export function fetchLogin(params: Api.User.LoginParams) {
  return request.post<Api.User.LoginResponse>({
    url: '/api/user/login',
    params // 登录页会在跳转后显示一次欢迎通知。
  })
}

export function fetchRegister(data: Api.User.RegisterParams) {
  return request.post<{
    user_id: number
    application_id: number
    application_status: 'pending'
  }>({
    url: '/api/user/register',
    data
  })
}

/**
 * 获取用户信息
 * @returns 用户信息
 */
export function fetchGetUserInfo() {
  return request.get<Api.User.UserInfo>({
    url: '/api/user/info',
    headers: {
      'Content-Type': 'application/json'
    }
  })
}

/**
 * 更新个人信息
 */
export function fetchUpdateProfile(data: { real_name?: string; phone?: string; gender?: number }) {
  return request.put({
    url: '/api/user/profile',
    data
  })
}

export function fetchUpdateAvatar(file: File) {
  const data = new FormData()
  data.append('_method', 'PUT')
  data.append('avatar_file', file)
  return request.post({ url: '/api/user/profile', data })
}

/**
 * 修改密码
 */
export function fetchChangePassword(data: {
  old_password: string
  new_password: string
  confirm_password: string
}) {
  return request.put({
    url: '/api/user/change-password',
    data
  })
}
