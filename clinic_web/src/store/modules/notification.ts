import { defineStore } from 'pinia'
import { ref, computed, watch } from 'vue'
import { useUserStore } from './user'
import { useWorkspaceStore } from './workspace'
import {
  fetchGetNotificationList,
  fetchGetUnreadCount,
  fetchMarkNotificationRead,
  fetchMarkAllNotificationsRead,
  fetchDeleteNotification
} from '@/api/system'

export interface NotificationItem {
  id: number
  user_id: number
  sender_id: number | null
  clinic_id: number | null
  title: string
  content: string
  level: 'info' | 'success' | 'warning' | 'error'
  is_read: boolean
  created_at: string
  sender?: {
    id: number
    real_name: string
    avatar: string
  } | null
}

export const useNotificationStore = defineStore('notificationStore', () => {
  const notifications = ref<NotificationItem[]>([])
  const unreadCount = ref(0)
  const loading = ref(false)
  const pollingTimer = ref<ReturnType<typeof setInterval> | null>(null)

  const userStore = useUserStore()
  const workspaceStore = useWorkspaceStore()

  /** 未读通知列表 */
  const unreadNotifications = computed(() => notifications.value.filter((n) => !n.is_read))

  /** 获取通知列表 */
  async function getNotifications(params?: any) {
    loading.value = true
    try {
      const res = (await fetchGetNotificationList({ size: 20, ...params })) as any
      notifications.value = res.list || []
      return res
    } finally {
      loading.value = false
    }
  }

  /** 获取未读数量 */
  async function getUnreadCount() {
    try {
      const res = (await fetchGetUnreadCount()) as any
      unreadCount.value = res.unread_count ?? 0
    } catch {
      // 静默失败
    }
  }

  /** 切换单条已读/未读 */
  async function toggleRead(id: number) {
    await fetchMarkNotificationRead(id)
    const item = notifications.value.find((n) => n.id === id)
    if (item) {
      item.is_read = !item.is_read
      unreadCount.value += item.is_read ? -1 : 1
      unreadCount.value = Math.max(0, unreadCount.value)
    }
  }

  /** 全部标记已读 */
  async function markAllAsRead() {
    await fetchMarkAllNotificationsRead()
    notifications.value.forEach((n) => (n.is_read = true))
    unreadCount.value = 0
  }

  /** 删除通知 */
  async function deleteNotification(id: number) {
    await fetchDeleteNotification(id)
    const item = notifications.value.find((n) => n.id === id)
    notifications.value = notifications.value.filter((n) => n.id !== id)
    if (item && !item.is_read) {
      unreadCount.value = Math.max(0, unreadCount.value - 1)
    }
  }

  /** 处理实时推送的新通知 */
  function handleIncoming(notification: NotificationItem) {
    // 添加到列表最前面
    notifications.value.unshift(notification)
    unreadCount.value++
  }

  /** 初始化 Echo 实时推送监听 */
  function setupEcho(userId: number | string, clinicId: number | null) {
    if (!window.Echo || !clinicId) return

    window.Echo.private(`workspace.clinic.${clinicId}.notification.${userId}`).listen(
      '.notification.sent',
      (e: any) => {
        if (e.notification) {
          handleIncoming(e.notification as NotificationItem)
        }
      }
    )
  }

  /** 停止 Echo 监听 */
  function leaveEcho(userId: number | string, clinicId: number | null) {
    if (window.Echo && clinicId) {
      window.Echo.leave(`workspace.clinic.${clinicId}.notification.${userId}`)
    }
  }

  /** 启动轮询未读数 (备用方案) */
  function startPolling(intervalMs = 30000) {
    stopPolling()
    getUnreadCount()
    pollingTimer.value = setInterval(() => {
      getUnreadCount()
    }, intervalMs)
  }

  /** 停止轮询 */
  function stopPolling() {
    if (pollingTimer.value) {
      clearInterval(pollingTimer.value)
      pollingTimer.value = null
    }
  }

  function clearWorkspaceState() {
    stopPolling()
    notifications.value = []
    unreadCount.value = 0
    loading.value = false
  }

  // 监听用户登录/登出，自动管理 Echo 和轮询
  watch(
    () => [userStore.info.id, workspaceStore.current?.clinic_id] as const,
    ([newId, newClinicId], previous) => {
      const [oldId, oldClinicId] = previous || []
      if (oldId) {
        leaveEcho(oldId, oldClinicId ?? null)
        stopPolling()
      }
      if (newId && newClinicId) {
        setupEcho(newId, newClinicId)
        startPolling()
      }
    },
    { immediate: true }
  )

  return {
    notifications,
    unreadCount,
    loading,
    unreadNotifications,
    getNotifications,
    getUnreadCount,
    toggleRead,
    markAllAsRead,
    deleteNotification,
    handleIncoming,
    stopPolling,
    clearWorkspaceState
  }
})
