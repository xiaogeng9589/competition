import { AppRouteRecord } from '@/types/router'

export const patientRoutes: AppRouteRecord = {
  path: '/patient',
  name: 'Patient',
  component: '/index/index',
  redirect: '/patient/list',
  meta: {
    workspaceTypes: ['clinic'],
    title: 'menus.patient.title',
    icon: 'ri:user-heart-line',
    hideTopSubMenu: true,
    permission: 'PATIENT_MANAGE',
    hideForSuperAdmin: true // 对超级管理员隐藏
  },
  children: [
    {
      path: '/patient/list',
      name: 'PatientList',
      component: '/patient/list',
      meta: {
        title: 'menus.patient.list',
        keepAlive: true,
        permission: 'PATIENT_LIST'
      }
    }
  ]
}
