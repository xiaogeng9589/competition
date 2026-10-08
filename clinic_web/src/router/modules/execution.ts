import type { AppRouteRecord } from '@/types/router'
export const executionRoutes: AppRouteRecord = {
  path: '/execution',
  name: 'Execution',
  component: '/index/index',
  meta: {
    workspaceTypes: ['clinic'],
    title: 'menus.execution.title',
    icon: 'ri:checkbox-circle-line',
    permission: 'EXECUTION_VIEW',
    hideForSuperAdmin: true
  },
  children: [
    {
      path: '/execution/workbench',
      name: 'ExecutionWorkbench',
      component: '/execution/index',
      meta: {
        title: 'menus.execution.workbench',
        permission: 'EXECUTION_VIEW',
        authList: [
          { title: '开立执行单', authMark: 'EXECUTION_CREATE' },
          { title: '执行诊疗项目', authMark: 'EXECUTION_PERFORM' }
        ]
      }
    }
  ]
}
