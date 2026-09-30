import { AppRouteRecord } from '@/types/router'

export const registerRoutes: AppRouteRecord = {
  path: '/register',
  name: 'RegisterManage',
  component: '/index/index',
  meta: {
    workspaceTypes: ['clinic'],
    title: 'menus.registration.title',
    icon: 'ri:calendar-check-line',
    permission: 'REGISTER_MANAGE',
    hideForSuperAdmin: true // 诊所业务，超级管理员不可见
  },
  children: [
    {
      path: '/register/list',
      name: 'RegisterList',
      component: '/register/list',
      meta: {
        title: 'menus.registration.list',
        keepAlive: true,
        permission: 'REGISTER_LIST'
      }
    }
  ]
}
