import type { AppRouteRecord } from '@/types/router'

export const platformRoutes: AppRouteRecord[] = [
  {
    path: '/platform',
    name: 'Platform',
    component: '/index/index',
    meta: {
      title: '概览',
      icon: 'ri:dashboard-3-line',
      workspaceTypes: ['platform']
    },
    children: [
      {
        path: '/platform/dashboard',
        name: 'PlatformDashboard',
        component: '/platform/dashboard',
        meta: {
          title: '平台概览',
          icon: 'ri:dashboard-3-line',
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
      title: '诊所',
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
        path: '/platform/expiry',
        name: 'PlatformExpiry',
        component: '/platform/expiry',
        meta: {
          title: '到期与续期',
          icon: 'ri:calendar-schedule-line',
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
      title: '套餐',
      icon: 'ri:vip-crown-2-line',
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
      }
    ]
  },
  {
    path: '/platform-commercial',
    name: 'PlatformCommercialRoot',
    component: '/index/index',
    meta: {
      title: '商业',
      icon: 'ri:exchange-cny-line',
      workspaceTypes: ['platform']
    },
    children: [
      {
        path: '/platform/commercial/orders',
        name: 'PlatformCommercialOrders',
        component: '/platform/commercial/orders',
        meta: {
          title: '订单与财务',
          icon: 'ri:bill-line',
          permission: 'PLATFORM_ORDER_VIEW',
          workspaceTypes: ['platform']
        }
      },
      {
        path: '/platform/commercial/growth',
        name: 'PlatformCommercialGrowth',
        component: '/platform/commercial/growth',
        meta: {
          title: '升级与营销',
          icon: 'ri:coupon-3-line',
          permission: 'PLATFORM_COUPON_MANAGE',
          workspaceTypes: ['platform']
        }
      }
    ]
  },
  {
    path: '/platform-service',
    name: 'PlatformServiceDesk',
    component: '/index/index',
    meta: {
      title: '服务',
      icon: 'ri:customer-service-2-line',
      workspaceTypes: ['platform']
    },
    children: [
      {
        path: '/platform/tickets',
        name: 'PlatformTickets',
        component: '/platform/tickets',
        meta: {
          title: '客户工单',
          icon: 'ri:question-answer-line',
          permission: 'PLATFORM_TICKET_MANAGE',
          workspaceTypes: ['platform']
        }
      },
      {
        path: '/notification/push',
        name: 'NotificationPush',
        component: '/system/notification',
        meta: {
          title: '通知与公告',
          icon: 'ri:megaphone-line',
          permission: 'PLATFORM_NOTIFICATION_MANAGE',
          workspaceTypes: ['platform'],
          keepAlive: false
        }
      }
    ]
  },
  {
    path: '/platform-governance',
    name: 'PlatformGovernance',
    component: '/index/index',
    meta: {
      title: '运维',
      icon: 'ri:shield-check-line',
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
      },
      {
        path: '/platform/health',
        name: 'PlatformHealth',
        component: '/platform/health',
        meta: {
          title: '系统健康',
          icon: 'ri:heart-pulse-line',
          permission: 'PLATFORM_SYSTEM_HEALTH',
          workspaceTypes: ['platform']
        }
      }
    ]
  }
]
