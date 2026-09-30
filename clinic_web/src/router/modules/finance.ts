import { AppRouteRecord } from '@/types/router'

export const financeRoutes: AppRouteRecord = {
  path: '/finance',
  name: 'Finance',
  component: '/index/index',
  meta: {
    workspaceTypes: ['clinic'],
    title: 'menus.finance.title',
    icon: 'ri:money-cny-circle-line',
    permission: 'FEE_MANAGE',
    hideForSuperAdmin: true // 诊所业务，超级管理员不可见
  },
  children: [
    {
      path: '/finance/fee',
      name: 'Fee',
      component: '/finance/fee',
      meta: {
        title: 'menus.finance.fee',
        keepAlive: true,
        permission: 'FEE_LIST'
      }
    },
    {
      path: '/finance/settlement',
      name: 'Settlement',
      component: '/finance/settlement',
      meta: {
        title: 'menus.finance.settlement',
        keepAlive: true,
        permission: 'SETTLEMENT_LIST'
      }
    }
  ]
}
