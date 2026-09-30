import { AppRouteRecord } from '@/types/router'

export const outpatientRoutes: AppRouteRecord = {
  path: '/outpatient',
  name: 'Outpatient',
  component: '/index/index',
  redirect: '/outpatient/manage',
  meta: {
    workspaceTypes: ['clinic'],
    title: 'menus.outpatient.title',
    icon: 'ri:nurse-line',
    permission: 'OUTPATIENT_MANAGE',
    hideForSuperAdmin: true // 诊所业务，超级管理员不可见
  },
  children: [
    {
      path: '/outpatient/manage',
      name: 'OutpatientManage',
      component: '/outpatient/index',
      meta: {
        title: 'menus.outpatient.manage',
        keepAlive: true,
        permission: 'OUTPATIENT'
      }
    }
  ]
}
