import { defineStore } from 'pinia'
import { ref } from 'vue'
import { fetchSidebarBadges, type SidebarBadgeCounts } from '@/api/dashboard'
import { useUserStore } from './user'
import { useWorkspaceStore } from './workspace'

export interface SidebarBadgeDisplay {
  mode: 'none' | 'dot' | 'count'
  count: number
  text: string
  tone: 'danger' | 'warning'
  tipText: string
}

const emptyCounts = (): SidebarBadgeCounts => ({
  patient: 0,
  register: 0,
  outpatient: 0,
  inventory: 0,
  pharmacy: 0,
  execution: 0,
  finance: 0
})

const NONE_BADGE: SidebarBadgeDisplay = {
  mode: 'none',
  count: 0,
  text: '',
  tone: 'danger',
  tipText: ''
}

export const useSidebarBadgeStore = defineStore('sidebarBadgeStore', () => {
  const counts = ref<SidebarBadgeCounts>(emptyCounts())
  const total = ref(0)
  const updatedAt = ref('')

  let inflight = false
  let lastFetchedAt = 0
  let pollTimer: number | null = null
  let visibilityBound = false

  function canFetch(): boolean {
    const userStore = useUserStore()
    const workspaceStore = useWorkspaceStore()
    if (!userStore.isLogin) return false
    return workspaceStore.type === 'clinic' || workspaceStore.type === 'organization'
  }

  function reset() {
    counts.value = emptyCounts()
    total.value = 0
    updatedAt.value = ''
    lastFetchedAt = 0
  }

  async function refresh(force = false) {
    if (!canFetch()) {
      reset()
      return
    }
    const now = Date.now()
    if (inflight) return
    if (!force && now - lastFetchedAt < 4000) return

    inflight = true
    try {
      const res = await fetchSidebarBadges()
      counts.value = {
        ...emptyCounts(),
        ...(res?.counts || {})
      }
      total.value = Number(res?.total || 0)
      updatedAt.value = res?.updated_at || ''
      lastFetchedAt = Date.now()
    } catch {
      // 后台角标轮询静默失败，不干扰主流程
    } finally {
      inflight = false
    }
  }

  function handleVisibilityChange() {
    if (document.visibilityState === 'visible') {
      void refresh(true)
    }
  }

  function startPolling() {
    void refresh(true)
    if (pollTimer !== null) return
    pollTimer = window.setInterval(() => {
      if (document.visibilityState === 'visible') {
        void refresh(true)
      }
    }, 30000)
    if (!visibilityBound) {
      document.addEventListener('visibilitychange', handleVisibilityChange)
      visibilityBound = true
    }
  }

  function stopPolling() {
    if (pollTimer !== null) {
      window.clearInterval(pollTimer)
      pollTimer = null
    }
    if (visibilityBound) {
      document.removeEventListener('visibilitychange', handleVisibilityChange)
      visibilityBound = false
    }
  }

  function formatCount(n: number): string {
    return n > 99 ? '99+' : String(n)
  }

  function getBadgeForPath(path: string): SidebarBadgeDisplay {
    const key = path.split('/').filter(Boolean)[0] || ''
    const c = counts.value

    switch (key) {
      case 'dashboard':
        if (total.value > 0) {
          return {
            mode: 'dot',
            count: total.value,
            text: '',
            tone: 'danger',
            tipText: `${total.value} 项待处理`
          }
        }
        return NONE_BADGE
      case 'patient':
        // 患者留言与咨询已统一收口至右上角消息盒，左侧患者栏不再单独展示待回复红点
        return NONE_BADGE
      case 'register':
        return c.register > 0
          ? {
              mode: 'dot',
              count: c.register,
              text: '',
              tone: 'danger',
              tipText: `${c.register} 位今日待就诊`
            }
          : NONE_BADGE
      case 'outpatient':
        return c.outpatient > 0
          ? {
              mode: 'count',
              count: c.outpatient,
              text: formatCount(c.outpatient),
              tone: 'danger',
              tipText: `${c.outpatient} 位候诊待接诊`
            }
          : NONE_BADGE
      case 'inventory':
        return c.inventory > 0
          ? {
              mode: 'count',
              count: c.inventory,
              text: formatCount(c.inventory),
              tone: 'warning',
              tipText: `${c.inventory} 项库存效期预警`
            }
          : NONE_BADGE
      case 'pharmacy':
        return c.pharmacy > 0
          ? {
              mode: 'count',
              count: c.pharmacy,
              text: formatCount(c.pharmacy),
              tone: 'danger',
              tipText: `${c.pharmacy} 张处方待处理`
            }
          : NONE_BADGE
      case 'execution':
        return c.execution > 0
          ? {
              mode: 'count',
              count: c.execution,
              text: formatCount(c.execution),
              tone: 'danger',
              tipText: `${c.execution} 项医嘱待执行`
            }
          : NONE_BADGE
      case 'finance':
        return c.finance > 0
          ? {
              mode: 'count',
              count: c.finance,
              text: formatCount(c.finance),
              tone: 'danger',
              tipText: `${c.finance} 笔待收费/退费`
            }
          : NONE_BADGE
      default:
        return NONE_BADGE
    }
  }

  return {
    counts,
    total,
    updatedAt,
    refresh,
    reset,
    startPolling,
    stopPolling,
    getBadgeForPath
  }
})
