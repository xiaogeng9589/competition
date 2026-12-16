import { AppRouteRecord } from '@/types/router'

const settingsPageMeta = {
  pageKey: 'clinic-settings',
  keepAlive: true,
  disableTransition: true
}

export const systemRoutes: AppRouteRecord = {
  path: '/system',
  name: 'System',
  component: '/index/index',
  meta: {
    title: 'menus.system.title',
    icon: 'ri:settings-3-line',
    hideTopSubMenu: true
  },
  children: [
    {
      path: '/system/clinic-settings',
      name: 'ClinicSettings',
      component: '/system/clinic-settings',
      meta: {
        ...settingsPageMeta,
        title: 'menus.system.clinicSettings',
        workspaceTypes: ['organization', 'clinic']
      }
    },
    {
      path: '/system/appointment-settings',
      name: 'AppointmentSettings',
      component: '/system/clinic-settings',
      meta: {
        ...settingsPageMeta,
        title: 'menus.system.appointmentSettings',
        workspaceTypes: ['organization', 'clinic']
      }
    },
    {
      path: '/system/consultation-settings',
      name: 'ConsultationSettings',
      component: '/system/clinic-settings',
      meta: {
        ...settingsPageMeta,
        title: 'menus.system.consultationSettings',
        permission: 'EMPLOYEE_SCHEDULE',
        workspaceTypes: ['organization']
      }
    },
    {
      path: '/system/fee-settings',
      name: 'FeeSettings',
      component: '/system/clinic-settings',
      meta: {
        ...settingsPageMeta,
        title: 'menus.system.feeSettings',
        workspaceTypes: ['organization', 'clinic']
      }
    },
    {
      path: '/system/inventory-settings',
      name: 'InventorySettings',
      component: '/system/clinic-settings',
      meta: {
        ...settingsPageMeta,
        title: 'menus.system.inventorySettings',
        workspaceTypes: ['organization', 'clinic']
      }
    },
    {
      path: '/system/printing-settings',
      name: 'PrintingSettings',
      component: '/system/clinic-settings',
      meta: {
        ...settingsPageMeta,
        title: 'menus.system.printingSettings',
        workspaceTypes: ['organization', 'clinic']
      }
    },
    {
      path: '/system/service-items',
      name: 'ClinicServiceItems',
      component: '/system/clinic-settings',
      meta: {
        ...settingsPageMeta,
        title: 'menus.system.serviceItems',
        workspaceTypes: ['organization', 'clinic']
      }
    },
    {
      path: '/system/department-settings',
      name: 'DepartmentSettings',
      component: '/system/clinic-settings',
      meta: {
        ...settingsPageMeta,
        title: 'menus.system.departmentSettings',
        permission: 'DEPARTMENT_MANAGE',
        workspaceTypes: ['organization', 'clinic']
      }
    },
    {
      path: '/system/user',
      name: 'User',
      component: '/system/user',
      meta: {
        title: 'menus.system.user',
        keepAlive: true,
        permission: 'USER_LIST',
        workspaceTypes: ['organization']
      }
    },
    {
      path: '/system/organization-members',
      name: 'OrganizationMembers',
      component: '/system/organization-members',
      meta: {
        title: 'menus.system.organizationMembers',
        keepAlive: true,
        permission: 'ORG_MEMBER_MANAGE',
        workspaceTypes: ['organization']
      }
    },
    {
      path: '/system/role',
      name: 'Role',
      component: '/system/clinic-settings',
      meta: {
        ...settingsPageMeta,
        title: 'menus.system.dataPermissions',
        permission: 'ROLE_LIST',
        workspaceTypes: ['organization']
      }
    },
    {
      path: '/system/user-center',
      name: 'UserCenter',
      component: '/system/user-center',
      meta: {
        title: 'menus.system.userCenter',
        isHide: true,
        keepAlive: true,
        isHideTab: true,
        workspaceTypes: ['organization', 'clinic']
      }
    },
    {
      path: '/system/menu',
      name: 'Menus',
      component: '/system/menu',
      meta: {
        title: 'menus.system.menu',
        keepAlive: true,
        permission: 'CONFIG_MANAGE',
        hideForAdmin: true,
        hideForSuperAdmin: true,
        workspaceTypes: ['organization']
      }
    },
    {
      path: '/system/log',
      name: 'OperationLog',
      component: '/system/clinic-settings',
      meta: {
        ...settingsPageMeta,
        title: 'menus.system.log',
        permission: 'LOG_OPERATION',
        workspaceTypes: ['organization']
      }
    },
    {
      path: '/system/commercial',
      name: 'ManagementCommercial',
      component: '/system/clinic-settings',
      meta: {
        ...settingsPageMeta,
        title: 'menus.system.commercial',
        permission: 'ORG_COMMERCIAL',
        workspaceTypes: ['organization']
      }
    },
    {
      path: '/system/schedule-approval',
      name: 'ManagementScheduleApproval',
      component: '/employee/schedule-approval',
      meta: {
        title: 'menus.employee.approval',
        permission: 'EMPLOYEE_SCHEDULE',
        workspaceTypes: ['organization']
      }
    },
    {
      path: '/system/medicare',
      name: 'MedicareConfig',
      component: '/system/medicare',
      meta: {
        title: 'menus.system.medicare',
        keepAlive: true,
        permission: 'MEDICARE_CONFIG',
        workspaceTypes: ['organization']
      }
    },
    {
      path: '/system/health-card',
      name: 'HealthCardConfig',
      component: '/system/health-card',
      meta: {
        title: 'menus.system.healthCard',
        keepAlive: true,
        permission: 'HEALTH_CARD_CONFIG',
        workspaceTypes: ['organization']
      }
    }
  ]
}
