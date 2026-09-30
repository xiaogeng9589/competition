import { AppRouteRecord } from '@/types/router'

export const notificationRoutes: AppRouteRecord = {
  path: '/notification',
  name: 'Notification',
  component: '/index/index',
  meta: {
    workspaceTypes: ['clinic'],
    title: 'menus.notification.title',
    icon: 'ri:notification-3-line',
    permission: 'MESSAGE_MANAGE'
  },
  children: [
    {
      path: '/notification/push',
      name: 'NotificationPush',
      component: '/system/notification',
      meta: {
        title: 'menus.notification.push',
        keepAlive: false,
        permission: 'MESSAGE_MANAGE'
      }
    }
  ]
}
