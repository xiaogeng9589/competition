import { AppRouteRecord } from '@/types/router'

export const pharmacyRoutes: AppRouteRecord = {
  path: '/pharmacy',
  name: 'Pharmacy',
  component: '/index/index',
  meta: {
    workspaceTypes: ['clinic'],
    title: 'menus.pharmacy.title',
    icon: 'ri:first-aid-kit-line',
    permission: 'DRUG_MANAGE',
    hideForSuperAdmin: true
  },
  children: [
    {
      path: '/pharmacy/workbench',
      name: 'PharmacyWorkbench',
      component: '/pharmacy/index',
      meta: {
        title: 'menus.pharmacy.workbench',
        keepAlive: true,
        permission: 'DRUG_MANAGE',
        authList: [{ title: '审方与发药', authMark: 'PRESCRIPTION_AUDIT' }]
      }
    }
  ]
}
