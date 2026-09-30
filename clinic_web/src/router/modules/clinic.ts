import { AppRouteRecord } from '@/types/router'

export const clinicRoutes: AppRouteRecord = {
  path: '/clinic',
  name: 'Clinic',
  component: '/index/index',
  meta: {
    title: 'menus.clinic.title',
    icon: 'ri:hospital-line',
    permission: 'CLINIC_MANAGE',
    workspaceTypes: ['organization']
  },
  children: [
    {
      path: '/clinic/list',
      name: 'ClinicList',
      component: '/clinic/list',
      meta: {
        title: 'menus.clinic.list',
        keepAlive: true,
        permission: 'CLINIC_LIST'
      }
    },
    {
      path: '/clinic/department',
      name: 'Department',
      component: '/clinic/department',
      meta: {
        title: 'menus.clinic.department',
        keepAlive: true,
        permission: 'DEPARTMENT_MANAGE'
      }
    }
  ]
}
