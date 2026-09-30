import { AppRouteRecord } from '@/types/router'

export const reportRoutes: AppRouteRecord = {
  path: '/report',
  name: 'Report',
  component: '/index/index',
  meta: {
    workspaceTypes: ['clinic'],
    title: 'menus.report.title',
    icon: 'ri:bar-chart-box-line',
    permission: 'REPORT_MANAGE',
    hideForSuperAdmin: true // 诊所业务报表，超级管理员不可见
  },
  children: [
    {
      path: '/report/revenue',
      name: 'RevenueReport',
      component: '/report/revenue',
      meta: {
        title: 'menus.report.revenue',
        keepAlive: true,
        permission: 'REPORT_REVENUE'
      }
    },
    {
      path: '/report/business',
      name: 'BusinessReport',
      component: '/report/business',
      meta: {
        title: 'menus.report.business',
        keepAlive: true,
        permission: 'BORDEREAUX'
      }
    }
  ]
}
