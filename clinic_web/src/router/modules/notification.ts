import { AppRouteRecord } from '@/types/router'

export const notificationRoutes: AppRouteRecord = {
  path: '/notification',
  name: 'Notification',
  component: '/index/index',
  meta: {
    workspaceTypes: ['platform'],
    title: 'menus.notification.title',
    icon: 'ri:notification-3-line',
    permission: 'PLATFORM_NOTIFICATION_MANAGE'
  },
  children: [
    {
      path: '/notification/push',
      name: 'NotificationPush',
      component: '/system/notification',
      meta: {
        title: 'menus.notification.push',
        workspaceTypes: ['platform'],
        keepAlive: false,
        permission: 'PLATFORM_NOTIFICATION_MANAGE'
      }
    }
  ]
}
