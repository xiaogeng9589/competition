import type { AppRouteRecord } from '@/types/router'

export const headquartersRoutes: AppRouteRecord = {
  name: 'Headquarters',
  path: '/headquarters',
  component: '/index/index',
  meta: {
    title: 'menus.headquarters.title',
    icon: 'ri:building-4-line',
    permission: 'ORG_DASHBOARD',
    workspaceTypes: ['organization']
  },
  children: [
    {
      path: '/headquarters/dashboard',
      name: 'HeadquartersDashboard',
      component: '/headquarters/dashboard',
      meta: {
        title: 'menus.headquarters.dashboard',
        icon: 'ri:dashboard-3-line',
        permission: 'ORG_DASHBOARD',
        workspaceTypes: ['organization'],
        fixedTab: true,
        keepAlive: false
      }
    },
    {
      path: '/headquarters/commercial',
      name: 'HeadquartersCommercial',
      component: '/headquarters/commercial',
      meta: {
        title: 'menus.headquarters.commercial',
        icon: 'ri:vip-crown-line',
        permission: 'ORG_COMMERCIAL',
        workspaceTypes: ['organization']
      }
    }
  ]
}
