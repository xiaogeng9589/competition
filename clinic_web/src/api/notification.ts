import request from '@/utils/http'

export type NotificationLevel = 'info' | 'success' | 'warning' | 'error'
export type NotificationTarget = 'clinic' | 'role' | 'user'

export interface NotificationTargets {
  clinics: { id: number; name: string }[]
  roles: { code: string; name: string }[]
  users: {
    id: number
    real_name: string
    username: string
    clinic_name: string
    role_name: string
  }[]
}

export interface NotificationHistory {
  id: number
  title: string
  content: string
  level: NotificationLevel
  target_type?: NotificationTarget | null
  target_label: string | null
  recipient_count: number | null
  user_notifications_count: number
  read_count?: number
  created_at: string
  sender: { real_name: string } | null
}

export interface NotificationPayload {
  title: string
  content: string
  level: NotificationLevel
  target_type: NotificationTarget
  clinic_id?: number
  roles?: string[]
  user_ids?: number[]
}

export const fetchNotificationTargets = () =>
  request.get<NotificationTargets>({ url: '/api/platform/notifications/targets' })

export const fetchNotificationHistory = (params: {
  page: number
  size: number
  level?: NotificationLevel | ''
  keyword?: string
}) =>
  request.get<{ list: NotificationHistory[]; total: number }>({
    url: '/api/platform/notifications/history',
    params
  })

export const sendNotification = (data: NotificationPayload) =>
  request.post<{ id: number; recipient_count: number }>({
    url: '/api/platform/notifications/send',
    data
  })
