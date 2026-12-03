import type { AppRouteRecord } from '@/types/router'

export const platformRoutes: AppRouteRecord[] = [
  {
    path: '/platform',
    name: 'Platform',
    component: '/index/index',
    meta: {
      title: 'menus.platform.dashboard',
      icon: 'ri:dashboard-line',
      workspaceTypes: ['platform']
    },
    children: [
      {
        path: '/platform/dashboard',
        name: 'PlatformDashboard',
        component: '/platform/dashboard',
        meta: {
          title: 'menus.platform.dashboard',
          icon: 'ri:dashboard-line',
          permission: 'PLATFORM_DASHBOARD_VIEW',
          workspaceTypes: ['platform'],
          fixedTab: true
        }
      }
    ]
  },
  {
    path: '/platform-clinics',
    name: 'PlatformClinics',
    component: '/index/index',
    meta: {
      title: '诊所管理',
      icon: 'ri:hospital-line',
      workspaceTypes: ['platform']
    },
    children: [
      {
        path: '/platform/subscriptions',
        name: 'PlatformSubscriptions',
        component: '/platform/subscriptions',
        meta: {
          title: '诊所与订阅',
          icon: 'ri:hospital-line',
          permission: 'PLATFORM_ORGANIZATIONS',
          workspaceTypes: ['platform']
        }
      },
      {
        path: '/platform/organizations',
        name: 'PlatformOrganizations',
        component: '/platform/applications',
        meta: {
          title: '入驻审核',
          icon: 'ri:file-user-line',
          permission: 'PLATFORM_APPLICATION_REVIEW',
          workspaceTypes: ['platform']
        }
      },
      {
        path: '/platform/store',
        name: 'PlatformStoreRedirect',
        redirect: '/platform/subscriptions',
        meta: {
          title: '诊所与订阅',
          isHide: true,
          isHideTab: true,
          permission: 'PLATFORM_ORGANIZATIONS',
          workspaceTypes: ['platform']
        }
      }
    ]
  },
  {
    path: '/platform-services',
    name: 'PlatformServices',
    component: '/index/index',
    meta: {
      title: '套餐授权',
      icon: 'ri:apps-2-line',
      workspaceTypes: ['platform']
    },
    children: [
      {
        path: '/platform/plans',
        name: 'PlatformPlans',
        component: '/platform/plans',
        meta: {
          title: '套餐与功能',
          icon: 'ri:apps-2-line',
          permission: 'PLATFORM_PLAN_MANAGE',
          workspaceTypes: ['platform']
        }
      },
      {
        path: '/platform/expiry',
        name: 'PlatformExpiry',
        component: '/platform/subscriptions',
        meta: {
          title: '到期与续期',
          icon: 'ri:calendar-check-line',
          permission: 'PLATFORM_ORGANIZATIONS',
          workspaceTypes: ['platform']
        }
      }
    ]
  },
  {
    path: '/platform-audit',
    name: 'PlatformAudit',
    component: '/index/index',
    meta: {
      title: '授权审计',
      icon: 'ri:history-line',
      workspaceTypes: ['platform']
    },
    children: [
      {
        path: '/platform/subscription-audit',
        name: 'PlatformSubscriptionAudit',
        component: '/platform/subscription-audit',
        meta: {
          title: '授权审计',
          icon: 'ri:history-line',
          permission: 'PLATFORM_AUDIT_VIEW',
          workspaceTypes: ['platform']
        }
      }
    ]
  }
]
