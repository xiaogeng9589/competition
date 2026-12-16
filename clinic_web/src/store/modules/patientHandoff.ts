import { defineStore } from 'pinia'
import { ref } from 'vue'
import {
  fetchAiHandoffDetail,
  fetchAiHandoffList,
  replyAiHandoff,
  type AiHandoffSessionDetail,
  type AiHandoffSessionItem
} from '@/api/ai-handoff'
import { useUserStore } from './user'
import { useWorkspaceStore } from './workspace'

export const usePatientHandoffStore = defineStore('patientHandoffStore', () => {
  const sessions = ref<AiHandoffSessionItem[]>([])
  const pendingCount = ref(0)
  const aiHandledCount = ref(0)
  const humanActiveCount = ref(0)
  const hasRedCard = ref(false)
  const activeSessionId = ref<number | null>(null)
  const activeDetail = ref<AiHandoffSessionDetail | null>(null)
  const listLoading = ref(false)
  const detailLoading = ref(false)
  const sending = ref(false)

  let pollTimer: number | null = null
  let visibilityBound = false
  let inflight = false

  function canPoll(): boolean {
    const userStore = useUserStore()
    const workspaceStore = useWorkspaceStore()
    return Boolean(userStore.isLogin && workspaceStore.type === 'clinic')
  }

  let detailRequest = 0

  function clearActive() {
    detailRequest++
    activeSessionId.value = null
    activeDetail.value = null
    detailLoading.value = false
  }

  function reset() {
    sessions.value = []
    pendingCount.value = 0
    aiHandledCount.value = 0
    humanActiveCount.value = 0
    hasRedCard.value = false
    clearActive()
  }

  async function refreshList(silent = true) {
    if (!canPoll()) {
      reset()
      return
    }
    if (inflight) return
    inflight = true
    if (!silent) listLoading.value = true
    try {
      const res = await fetchAiHandoffList()
      sessions.value = res?.list || []
      pendingCount.value = Number(res?.pending_count || 0)
      aiHandledCount.value = Number(res?.ai_handled_count || 0)
      humanActiveCount.value = Number(res?.human_active_count || 0)
      hasRedCard.value = Boolean(res?.has_red_card)

      // 若当前正打开某个会话，顺带拉取最新消息
      if (activeSessionId.value) {
        const exists = sessions.value.some((s) => s.id === activeSessionId.value)
        if (exists) {
          void loadDetail(activeSessionId.value, true)
        }
      }
    } catch {
      // 后台轮询静默失败
    } finally {
      inflight = false
      listLoading.value = false
    }
  }

  async function loadDetail(sessionId: number, silent = false) {
    if (silent && detailLoading.value) return
    const request = ++detailRequest
    if (activeSessionId.value !== sessionId) activeDetail.value = null
    activeSessionId.value = sessionId
    if (!silent) detailLoading.value = true
    try {
      const result = await fetchAiHandoffDetail(sessionId)
      if (request === detailRequest && result.session.id === sessionId) activeDetail.value = result
    } catch {
      if (!silent && request === detailRequest) activeDetail.value = null
    } finally {
      if (!silent && request === detailRequest) detailLoading.value = false
    }
  }

  async function sendReply(sessionId: number, content: string) {
    sending.value = true
    try {
      const result = await replyAiHandoff(sessionId, content)
      if (activeSessionId.value === sessionId) activeDetail.value = result
      await refreshList(true)
      return true
    } finally {
      sending.value = false
    }
  }

  function handleVisibility() {
    if (document.visibilityState === 'visible') {
      void refreshList(true)
    }
  }

  function startPolling() {
    void refreshList(true)
    if (pollTimer !== null) return
    pollTimer = window.setInterval(() => {
      if (document.visibilityState === 'visible') {
        void refreshList(true)
      }
    }, 10000)
    if (!visibilityBound) {
      document.addEventListener('visibilitychange', handleVisibility)
      visibilityBound = true
    }
  }

  function stopPolling() {
    if (pollTimer !== null) {
      window.clearInterval(pollTimer)
      pollTimer = null
    }
    if (visibilityBound) {
      document.removeEventListener('visibilitychange', handleVisibility)
      visibilityBound = false
    }
  }

  return {
    sessions,
    pendingCount,
    aiHandledCount,
    humanActiveCount,
    hasRedCard,
    activeSessionId,
    activeDetail,
    listLoading,
    detailLoading,
    sending,
    refreshList,
    loadDetail,
    clearActive,
    sendReply,
    startPolling,
    stopPolling,
    reset
  }
})
