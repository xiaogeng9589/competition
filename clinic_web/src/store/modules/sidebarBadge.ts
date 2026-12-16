import { defineStore } from 'pinia'
import { ref } from 'vue'
import { fetchSidebarBadges, type SidebarBadgeCounts } from '@/api/dashboard'
import { getSubscriptionSummary } from '@/api/platform-subscriptions'
import { useUserStore } from './user'
import { useWorkspaceStore } from './workspace'

export interface SidebarBadgeDisplay {
  mode: 'none' | 'dot' | 'count'
  count: number
  text: string
  tone: 'danger' | 'warning'
  tipText: string
}

export interface PlatformBadgeCounts {
  applications: number
  expiring7: number
  expired: number
  tickets: number
  upgrades: number
  invoices: number
  orders: number
  readOnly: number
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

const emptyPlatformCounts = (): PlatformBadgeCounts => ({
  applications: 0,
  expiring7: 0,
  expired: 0,
  tickets: 0,
  upgrades: 0,
  invoices: 0,
  orders: 0,
  readOnly: 0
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
  const platformCounts = ref<PlatformBadgeCounts>(emptyPlatformCounts())
  const total = ref(0)
  const updatedAt = ref('')

  const failed = ref(false)
  let inflight = false
  let lastFetchedAt = 0
  let pollTimer: number | null = null
  let visibilityBound = false

  function getWorkspaceMode(): 'clinic' | 'platform' | 'none' {
    const userStore = useUserStore()
    const workspaceStore = useWorkspaceStore()
    if (!userStore.isLogin) return 'none'
    if (workspaceStore.type === 'platform') return 'platform'
    if (workspaceStore.type === 'clinic' && workspaceStore.permissions.includes('DASHBOARD')) return 'clinic'
    return 'none'
  }

  function reset() {
    failed.value = false
    counts.value = emptyCounts()
    platformCounts.value = emptyPlatformCounts()
    total.value = 0
    updatedAt.value = ''
    lastFetchedAt = 0
  }

  async function refresh(force = false) {
    const mode = getWorkspaceMode()
    if (mode === 'none') {
      reset()
      return
    }
    const now = Date.now()
    if (inflight) return
    if (!force && now - lastFetchedAt < 4000) return

    inflight = true
    try {
      if (mode === 'platform') {
        const res = await getSubscriptionSummary()
        const p: PlatformBadgeCounts = {
          applications: Number(res.pending?.applications ?? res.pending_applications ?? 0),
          expiring7: Number(res.expiring_7 ?? 0),
          expired: Number(res.expired ?? 0),
          tickets: Number(res.pending?.tickets ?? 0),
          upgrades: Number(res.pending?.upgrades ?? 0),
          invoices: Number(res.pending?.invoices ?? 0),
          orders: Number(res.pending?.orders ?? 0),
          readOnly: Number(res.read_only ?? 0)
        }
        platformCounts.value = p
        counts.value = emptyCounts()
        total.value = p.applications + p.tickets + p.upgrades + p.invoices + p.expiring7
        updatedAt.value = new Date().toISOString()
        lastFetchedAt = Date.now()
      } else {
        const res = await fetchSidebarBadges()
        counts.value = {
          ...emptyCounts(),
          ...(res?.counts || {})
        }
        platformCounts.value = emptyPlatformCounts()
        total.value = Number(res?.total || 0)
        updatedAt.value = res?.updated_at || ''
        lastFetchedAt = Date.now()
      }
      failed.value = false
    } catch {
      failed.value = true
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
    const p = platformCounts.value

    switch (key) {
      case 'platform':
        if (total.value > 0) {
          return {
            mode: 'dot',
            count: total.value,
            text: '',
            tone: 'danger',
            tipText: `${total.value} 项平台待办`
          }
        }
        return NONE_BADGE
      case 'platform-clinics': {
        const clinicPending = p.applications + p.expiring7
        if (clinicPending > 0) {
          const parts: string[] = []
          if (p.applications > 0) parts.push(`${p.applications} 份待审入驻`)
          if (p.expiring7 > 0) parts.push(`${p.expiring7} 家7天内到期`)
          return {
            mode: 'count',
            count: clinicPending,
            text: formatCount(clinicPending),
            tone: p.applications > 0 ? 'danger' : 'warning',
            tipText: parts.join(' · ')
          }
        }
        return NONE_BADGE
      }
      case 'platform-commercial': {
        const commercialPending = p.upgrades + p.invoices
        if (commercialPending > 0) {
          const parts: string[] = []
          if (p.upgrades > 0) parts.push(`${p.upgrades} 份升级待审`)
          if (p.invoices > 0) parts.push(`${p.invoices} 张待开票`)
          return {
            mode: 'count',
            count: commercialPending,
            text: formatCount(commercialPending),
            tone: 'warning',
            tipText: parts.join(' · ')
          }
        }
        return NONE_BADGE
      }
      case 'platform-service':
        return p.tickets > 0
          ? {
              mode: 'count',
              count: p.tickets,
              text: formatCount(p.tickets),
              tone: 'danger',
              tipText: `${p.tickets} 条工单待响应`
            }
          : NONE_BADGE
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
    failed,
    platformCounts,
    total,
    updatedAt,
    refresh,
    reset,
    startPolling,
    stopPolling,
    getBadgeForPath
  }
})
