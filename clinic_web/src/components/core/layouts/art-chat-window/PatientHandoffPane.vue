<template>
  <div class="detached-handoff-stage" :class="{ 'has-chat': isChatOpen }">
    <!-- 左板块：无硬件边框的纯手机截图风格患者列表 -->
    <section
      v-show="!isCompact || !isChatOpen"
      class="floating-panel phone-list-card"
      aria-label="患者列表"
    >
      <!-- 手机顶部状态栏（纯手机截图样式，无硬件边框与“患者咨询”标题） -->
      <div class="phone-status-bar" aria-hidden="true">
        <span class="phone-status-time">{{ statusBarTime }}</span>
        <div class="phone-status-icons">
          <ArtSvgIcon icon="ri:signal-cellular-3-fill" />
          <ArtSvgIcon icon="ri:wifi-fill" />
          <ArtSvgIcon icon="ri:battery-2-charge-fill" />
        </div>
      </div>

      <div class="list-top">
        <div class="phone-search-row">
          <ElInput
            v-model="keyword"
            class="phone-search-input"
            size="small"
            clearable
            placeholder="搜索患者"
            :prefix-icon="Search"
          />
          <div class="phone-capsule-actions">
            <button
              type="button"
              class="capsule-btn"
              title="刷新列表"
              aria-label="刷新列表"
              :disabled="handoffStore.listLoading"
              @click="handoffStore.refreshList(false)"
            >
              <ArtSvgIcon icon="ri:refresh-line" :class="{ 'is-spinning': handoffStore.listLoading }" />
            </button>
            <span class="capsule-divider" aria-hidden="true" />
            <button
              type="button"
              class="capsule-btn"
              title="关闭消息弹窗"
              aria-label="关闭消息弹窗"
              @click="emit('close')"
            >
              <ArtSvgIcon icon="ri:close-line" />
            </button>
          </div>
        </div>
        <div class="filter-pills">
          <button
            v-for="tab in filterTabs"
            :key="tab.value"
            type="button"
            class="filter-pill"
            :class="{ 'is-active': statusFilter === tab.value }"
            @click="statusFilter = tab.value"
          >
            {{ tab.label }}<span v-if="tab.count > 0"> {{ tab.count }}</span>
          </button>
        </div>
      </div>

      <ElScrollbar
        v-loading="handoffStore.listLoading && handoffStore.sessions.length === 0"
        class="handoff-list-scroll app-scrollbar"
      >
        <div class="session-list-inner">
          <div
            v-for="item in filteredSessions"
            :key="item.id"
            class="session-row"
            :class="{ 'is-active': handoffStore.activeSessionId === item.id }"
            @click="selectSession(item.id)"
          >
            <div class="avatar-wrap">
              <span class="avatar-circle" :class="{ 'is-urgent': item.red_card_flag }">
                {{ item.patient_name.slice(0, 1) || '患' }}
              </span>
              <span v-if="item.unread_by_staff > 0" class="unread-dot">
                {{ item.unread_by_staff > 99 ? '99+' : item.unread_by_staff }}
              </span>
            </div>

            <div class="session-info">
              <div class="session-line-1">
                <strong>{{ item.patient_name }}</strong>
                <span class="mini-tag" :class="tagTone(item)">
                  {{ shortStatus(item) }}
                </span>
              </div>
              <p class="session-line-2">{{ item.last_message || '点击查看对话' }}</p>
            </div>

            <ArtSvgIcon icon="ri:arrow-right-s-line" class="session-chevron" />
          </div>
        </div>

        <ElEmpty
          v-if="!handoffStore.listLoading && filteredSessions.length === 0"
          :image-size="48"
          description="暂无患者咨询"
        />
      </ElScrollbar>

      <!-- 手机底部 Home 指示条 -->
      <div class="phone-home-indicator" aria-hidden="true">
        <span />
      </div>
    </section>

    <!-- 右板块：分离弹出的独立对话卡片 -->
    <Transition name="chat-card-pop">
      <section
        v-if="isChatOpen"
        class="floating-panel detached-chat-card"
        aria-label="患者对话窗口"
      >
        <header class="chat-header">
          <div class="chat-patient">
            <ElButton
              v-if="isCompact"
              text
              circle
              size="small"
              title="返回患者列表"
              @click="closeChatPanel"
            >
              <ArtSvgIcon icon="ri:arrow-left-s-line" />
            </ElButton>
            <span
              class="chat-header-avatar"
              :class="{ 'is-urgent': activeSessionSummary?.red_card_flag }"
            >
              {{ activePatientName.slice(0, 1) || '患' }}
            </span>
            <div class="chat-patient-text">
              <strong>{{ activePatientName }}</strong>
              <span v-if="briefContext" class="chat-context">{{ briefContext }}</span>
            </div>
          </div>

          <div class="chat-header-actions">
            <ElButton
              v-if="
                handoffStore.activeDetail &&
                (handoffStore.activeDetail.session.status === 'handoff_pending' ||
                  handoffStore.activeDetail.session.status === 'human_active')
              "
              size="small"
              plain
              @click="handleResolve"
            >
              交回 AI
            </ElButton>
            <ElButton
              :icon="Close"
              circle
              size="small"
              text
              title="收起对话窗口"
              @click="closeChatPanel"
            />
          </div>
        </header>

        <!-- 仅在真正红牌急症时显示一行紧凑红条 -->
        <div
          v-if="
            handoffStore.activeDetail?.session.red_card_flag &&
            handoffStore.activeDetail?.session.red_card_reason
          "
          class="urgent-strip"
        >
          <ArtSvgIcon icon="ri:alarm-warning-fill" />
          <span>红牌提醒：{{ handoffStore.activeDetail.session.red_card_reason }}</span>
        </div>

        <ElScrollbar
          ref="msgScrollRef"
          v-loading="handoffStore.detailLoading"
          class="handoff-msg-scroll app-scrollbar"
          view-style="padding: 16px 18px;"
        >
          <div v-if="handoffStore.activeDetail" class="msg-list">
            <template v-for="msg in handoffStore.activeDetail.messages" :key="msg.id">
              <div v-if="msg.sender_type === 'system'" class="system-line">
                <span>{{ msg.source_tag || msg.content }}</span>
              </div>

              <div v-else class="msg-row" :class="`from-${msg.sender_type}`">
                <div class="msg-avatar" :class="`is-${msg.sender_type}`">
                  <img
                    v-if="msg.sender_type === 'ai'"
                    :src="baichuanLogo"
                    alt="AI 助手"
                    class="msg-avatar-ai"
                  />
                  <ElAvatar
                    v-else-if="msg.sender_type === 'staff'"
                    :size="34"
                    :src="staffAvatarUrl"
                    class="msg-avatar-staff"
                  >
                    {{ senderInitial(msg) }}
                  </ElAvatar>
                  <span
                    v-else
                    class="msg-avatar-patient"
                    :class="{ 'is-urgent': msg.is_red_card || activeSessionSummary?.red_card_flag }"
                  >
                    {{ senderInitial(msg) }}
                  </span>
                </div>

                <div class="msg-content-col">
                  <div class="msg-sender-row">
                    <span>{{ senderName(msg) }}</span>
                    <small>{{ formatTime(msg.created_at) }}</small>
                  </div>
                  <div class="msg-bubble" :class="{ 'is-red-card': msg.is_red_card }">
                    {{ msg.content }}
                  </div>
                </div>
              </div>
            </template>
          </div>
        </ElScrollbar>

        <div class="chat-composer">
          <div class="composer-tools">
            <button
              type="button"
              class="ai-assist-btn"
              :disabled="draftGenerating || !handoffStore.activeDetail"
              @click="applyAiDraft"
            >
              <ArtSvgIcon icon="ri:sparkling-2-line" />
              <span>{{ draftGenerating ? '百川 Plus 正在帮写…' : 'AI 帮我写回复（百川 Plus）' }}</span>
            </button>
            <span class="composer-hint">
              {{
                handoffStore.activeDetail?.session.status === 'ai'
                  ? '发送消息即可亲自介入'
                  : '回复实时同步至小程序'
              }}
            </span>
          </div>

          <div class="composer-input-row">
            <ElInput
              v-model="draft"
              type="textarea"
              :rows="2"
              resize="none"
              placeholder="输入回复内容，按 Enter 发送…"
              @keydown.enter.exact.prevent="handleSend"
            />
            <ElButton
              type="primary"
              class="send-btn"
              :loading="handoffStore.sending"
              :disabled="!draft.trim() || !handoffStore.activeDetail"
              @click="handleSend"
            >
              发送
            </ElButton>
          </div>
        </div>
      </section>
    </Transition>
  </div>
</template>

<script setup lang="ts">
  import { computed, nextTick, ref, watch } from 'vue'
  import { ElMessage, type ScrollbarInstance } from 'element-plus'
  import { Close, Search } from '@element-plus/icons-vue'
  import { usePatientHandoffStore } from '@/store/modules/patientHandoff'
  import { useUserStore } from '@/store/modules/user'
  import baichuanLogo from '@/assets/images/baichuan-logo.png'
  import {
    generateAiHandoffDraft,
    type AiHandoffMessage,
    type AiHandoffSessionItem
  } from '@/api/ai-handoff'

  defineProps<{ isCompact?: boolean }>()
  const emit = defineEmits<{ close: [] }>()

  const handoffStore = usePatientHandoffStore()
  const userStore = useUserStore()
  const msgScrollRef = ref<ScrollbarInstance>()
  const staffAvatarUrl = computed(() => userStore.info?.avatar || '')
  const draft = ref('')
  const keyword = ref('')
  const statusFilter = ref<'all' | 'pending' | 'ai'>('all')
  const draftGenerating = ref(false)
  const formatStatusBarTime = () => {
    const now = new Date()
    return `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
  }
  const statusBarTime = ref(formatStatusBarTime())

  const isChatOpen = computed(() => handoffStore.activeSessionId !== null)

  const activeSessionSummary = computed(() =>
    handoffStore.sessions.find((s) => s.id === handoffStore.activeSessionId)
  )

  const activePatientName = computed(
    () =>
      handoffStore.activeDetail?.session.patient_name ||
      activeSessionSummary.value?.patient_name ||
      '患者对话'
  )

  const filterTabs = computed(() => {
    const list = handoffStore.sessions
    return [
      { label: '全部', value: 'all' as const, count: list.length },
      {
        label: '待回复',
        value: 'pending' as const,
        count: list.filter((s) => s.status === 'handoff_pending' || s.unread_by_staff > 0).length
      },
      {
        label: 'AI代答',
        value: 'ai' as const,
        count: list.filter((s) => s.status === 'ai').length
      }
    ]
  })

  const filteredSessions = computed(() => {
    const q = keyword.value.trim().toLowerCase()
    return handoffStore.sessions.filter((item) => {
      if (
        statusFilter.value === 'pending' &&
        item.status !== 'handoff_pending' &&
        item.unread_by_staff <= 0
      ) {
        return false
      }
      if (statusFilter.value === 'ai' && item.status !== 'ai') return false
      if (!q) return true
      return (
        item.patient_name.toLowerCase().includes(q) ||
        item.patient_phone.toLowerCase().includes(q)
      )
    })
  })

  const briefContext = computed(() => {
    const s = handoffStore.activeDetail?.session
    if (!s) return ''
    const parts: string[] = []
    if (s.recent_diagnosis) parts.push(s.recent_diagnosis)
    if (s.recent_drugs?.length) parts.push(s.recent_drugs.slice(0, 2).join('、'))
    if (s.allergy_history && !s.allergy_history.includes('无')) {
      parts.push(`过敏:${s.allergy_history}`)
    }
    return parts.join(' · ')
  })

  async function applyAiDraft() {
    const sid = handoffStore.activeSessionId
    if (!sid || draftGenerating.value) return
    draftGenerating.value = true
    try {
      const res = await generateAiHandoffDraft(sid)
      if (res?.draft) {
        draft.value = res.draft
        ElMessage.success(res.fallback ? '已填入回复建议' : '已由百川 M3 Plus 生成回复草稿')
      }
    } catch {
      const local = handoffStore.activeDetail?.ai_suggestions?.[0]?.text
      if (local) draft.value = local
    } finally {
      draftGenerating.value = false
    }
  }

  function shortStatus(item: AiHandoffSessionItem) {
    if (item.status === 'handoff_pending') return item.red_card_flag ? '急' : '待回'
    if (item.status === 'human_active') return '医生'
    if (item.status === 'ai') return 'AI'
    return '已结'
  }

  function tagTone(item: AiHandoffSessionItem) {
    if (item.status === 'handoff_pending') return item.red_card_flag ? 'is-red' : 'is-orange'
    if (item.status === 'human_active') return 'is-green'
    if (item.status === 'ai') return 'is-blue'
    return 'is-gray'
  }

  function senderName(msg: AiHandoffMessage) {
    if (msg.sender_type === 'patient') return msg.sender_name || '患者'
    if (msg.sender_type === 'staff') return msg.sender_name || '医生'
    return 'AI 助手'
  }

  function senderInitial(msg: AiHandoffMessage) {
    if (msg.sender_type === 'patient') {
      return (msg.sender_name || activePatientName.value || '患').slice(0, 1)
    }
    if (msg.sender_type === 'staff') {
      return (msg.sender_name || userStore.info?.real_name || '医').slice(0, 1)
    }
    return 'AI'
  }

  function formatTime(val: string) {
    return val ? val.slice(11, 16) : ''
  }

  function scrollToBottom() {
    nextTick(() => {
      const wrap = msgScrollRef.value?.wrapRef
      if (wrap) msgScrollRef.value?.setScrollTop(wrap.scrollHeight)
    })
  }

  async function selectSession(id: number) {
    if (handoffStore.activeSessionId === id) {
      return
    }
    draft.value = ''
    await handoffStore.loadDetail(id)
    scrollToBottom()
  }

  function closeChatPanel() {
    draft.value = ''
    handoffStore.clearActive()
  }

  async function handleSend() {
    const sid = handoffStore.activeSessionId
    const content = draft.value.trim()
    if (!sid || !content || handoffStore.sending) return
    try {
      await handoffStore.sendReply(sid, content)
      draft.value = ''
      ElMessage.success('已发送给患者')
      scrollToBottom()
    } catch {
      // 统一提示
    }
  }

  async function handleResolve() {
    const sid = handoffStore.activeSessionId
    if (!sid || handoffStore.sending) return
    try {
      await handoffStore.resolveSession(sid)
      ElMessage.success('已交回 AI 助手')
      scrollToBottom()
    } catch {
      // 统一提示
    }
  }

  watch(
    () => handoffStore.activeDetail?.messages.length,
    () => scrollToBottom()
  )
</script>

<style scoped lang="scss">
  .detached-handoff-stage {
    display: flex;
    gap: 16px;
    align-items: stretch;
    justify-content: center;
    height: min(680px, 84vh);
    max-width: 100%;
    color: var(--el-text-color-primary);
  }

  .floating-panel {
    display: flex;
    flex-direction: column;
    min-height: 0;
    overflow: hidden;
    background: var(--el-bg-color);
    border: 1px solid var(--art-card-border, var(--el-border-color-lighter));
    border-radius: 22px;
    box-shadow:
      0 22px 54px rgb(15 23 42 / 18%),
      0 4px 16px rgb(15 23 42 / 8%);
  }

  /* 左侧：无硬件边框的纯手机截图比例患者列表 */
  .phone-list-card {
    flex-shrink: 0;
    width: min(360px, 92vw);
    border: 0;
    border-radius: 28px;
  }

  .phone-status-bar {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: space-between;
    height: 36px;
    padding: 6px 22px 0;
    color: var(--el-text-color-primary);
    user-select: none;
  }

  .phone-status-time {
    font-size: 13px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    letter-spacing: 0.01em;
  }

  .phone-status-icons {
    display: inline-flex;
    gap: 5px;
    align-items: center;
    font-size: 14px;
  }

  .list-top {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 10px 16px 12px;
    border-bottom: 1px solid var(--el-border-color-extra-light);
  }

  .phone-search-row {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .phone-search-input {
    flex: 1;
    min-width: 0;

    :deep(.el-input__wrapper) {
      height: 32px;
      padding: 0 11px;
      background: var(--el-fill-color-light);
      border-radius: 999px;
      box-shadow: none;
    }
  }

  .phone-capsule-actions {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    height: 30px;
    padding: 0 4px;
    background: var(--el-fill-color-light);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 999px;
  }

  .capsule-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 24px;
    padding: 0;
    font-size: 15px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 999px;
    transition:
      color 0.16s ease,
      background-color 0.16s ease;

    &:hover:not(:disabled) {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    }

    &:disabled {
      cursor: not-allowed;
      opacity: 0.5;
    }
  }

  .capsule-divider {
    width: 1px;
    height: 12px;
    margin: 0 2px;
    background: var(--el-border-color-lighter);
  }

  .is-spinning {
    animation: phone-spin 0.9s linear infinite;
  }

  @keyframes phone-spin {
    from {
      transform: rotate(0deg);
    }

    to {
      transform: rotate(360deg);
    }
  }

  .filter-pills {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 3px;
    padding: 3px;
    background: var(--el-fill-color);
    border-radius: 10px;
  }

  .filter-pill {
    padding: 5px 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 8px;
    transition: all 0.15s ease;

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: var(--el-bg-color);
      box-shadow: 0 1px 3px rgb(15 23 42 / 8%);
    }
  }

  .phone-home-indicator {
    display: flex;
    flex-shrink: 0;
    justify-content: center;
    padding: 8px 0 10px;

    span {
      width: 112px;
      height: 4px;
      background: color-mix(in srgb, var(--el-text-color-primary) 20%, transparent);
      border-radius: 999px;
    }
  }

  .handoff-list-scroll {
    flex: 1;
    min-height: 0;
  }

  .session-list-inner {
    padding: 6px 8px 10px;
  }

  .session-row {
    display: flex;
    gap: 10px;
    align-items: center;
    padding: 11px 10px;
    margin-bottom: 2px;
    cursor: pointer;
    border-radius: 14px;
    transition: background-color 0.16s ease;

    &:hover {
      background: var(--el-fill-color-light);

      .session-chevron {
        opacity: 0.7;
        transform: translateX(2px);
      }
    }

    &.is-active {
      background: color-mix(in srgb, var(--el-color-primary) 11%, transparent);

      .session-chevron {
        color: var(--el-color-primary);
        opacity: 1;
      }
    }
  }

  .avatar-wrap {
    position: relative;
    flex-shrink: 0;
  }

  .avatar-circle {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    font-size: 15px;
    font-weight: 700;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-radius: 50%;

    &.is-urgent {
      color: #fff;
      background: #ef4444;
    }
  }

  .unread-dot {
    position: absolute;
    top: -3px;
    right: -3px;
    min-width: 16px;
    height: 16px;
    padding: 0 4px;
    font-size: 10px;
    font-weight: 700;
    line-height: 16px;
    color: #fff;
    text-align: center;
    background: #ef4444;
    border-radius: 999px;
  }

  .session-info {
    flex: 1;
    min-width: 0;
  }

  .session-line-1 {
    display: flex;
    gap: 6px;
    align-items: center;
    justify-content: space-between;

    strong {
      overflow: hidden;
      font-size: 14px;
      font-weight: 600;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .mini-tag {
    flex-shrink: 0;
    padding: 1px 6px;
    font-size: 10px;
    font-weight: 600;
    border-radius: 5px;

    &.is-red {
      color: #fff;
      background: #ef4444;
    }

    &.is-orange {
      color: #d97706;
      background: rgb(245 158 11 / 14%);
    }

    &.is-green {
      color: #059669;
      background: rgb(16 185 129 / 12%);
    }

    &.is-blue {
      color: #2563eb;
      background: rgb(59 130 246 / 12%);
    }

    &.is-gray {
      color: var(--el-text-color-secondary);
      background: var(--el-fill-color-light);
    }
  }

  .session-line-2 {
    margin: 4px 0 0;
    overflow: hidden;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .session-chevron {
    flex-shrink: 0;
    font-size: 16px;
    color: var(--el-text-color-placeholder);
    opacity: 0.35;
    transition: all 0.16s ease;
  }

  /* 右侧：分离弹出的独立信息对话框 */
  .detached-chat-card {
    width: min(560px, calc(94vw - 372px));
    min-width: 360px;
  }

  .chat-header {
    display: flex;
    flex-shrink: 0;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    height: 54px;
    padding: 0 14px 0 16px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .chat-patient {
    display: flex;
    gap: 10px;
    align-items: center;
    min-width: 0;
  }

  .chat-header-avatar {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    font-size: 13px;
    font-weight: 700;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-radius: 50%;

    &.is-urgent {
      color: #fff;
      background: #ef4444;
    }
  }

  .chat-patient-text {
    display: flex;
    flex-direction: column;
    min-width: 0;

    strong {
      overflow: hidden;
      font-size: 14px;
      font-weight: 600;
      line-height: 1.3;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .chat-context {
    overflow: hidden;
    font-size: 11px;
    line-height: 1.3;
    color: var(--el-text-color-secondary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .chat-header-actions {
    display: flex;
    flex-shrink: 0;
    gap: 6px;
    align-items: center;
  }

  .urgent-strip {
    display: flex;
    gap: 6px;
    align-items: center;
    padding: 7px 16px;
    font-size: 12px;
    font-weight: 500;
    color: #dc2626;
    background: rgb(239 68 68 / 8%);
    border-bottom: 1px solid rgb(239 68 68 / 16%);
  }

  .handoff-msg-scroll {
    flex: 1;
    min-height: 0;
  }

  .msg-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
  }

  .system-line {
    display: flex;
    justify-content: center;
    margin: 2px 0;

    span {
      padding: 2px 10px;
      font-size: 11px;
      color: var(--el-text-color-secondary);
      background: var(--el-fill-color-light);
      border-radius: 999px;
    }
  }

  .msg-row {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    max-width: 88%;

    &.from-patient,
    &.from-ai {
      align-self: flex-start;
    }

    &.from-staff {
      flex-direction: row-reverse;
      align-self: flex-end;
    }
  }

  .msg-avatar {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    margin-top: 2px;
    overflow: hidden;
    border-radius: 50%;

    &.is-ai {
      padding: 4px;
      background: var(--el-bg-color);
      border: 1px solid var(--el-border-color-lighter);
      box-shadow: 0 2px 6px rgb(15 23 42 / 6%);
    }
  }

  .msg-avatar-ai {
    width: 100%;
    height: 100%;
    object-fit: contain;
  }

  .msg-avatar-patient {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    font-size: 13px;
    font-weight: 700;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);

    &.is-urgent {
      color: #fff;
      background: #ef4444;
    }
  }

  .msg-avatar-staff {
    font-size: 13px;
    font-weight: 700;
    color: #fff;
    background: var(--el-color-primary);
  }

  .msg-content-col {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;

    .from-staff & {
      align-items: flex-end;
    }
  }

  .msg-sender-row {
    display: flex;
    gap: 6px;
    align-items: center;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .msg-bubble {
    padding: 10px 14px;
    font-size: 13px;
    line-height: 1.6;
    white-space: pre-wrap;
    background: var(--el-fill-color-light);
    border-radius: 14px;

    .from-ai & {
      background: color-mix(in srgb, var(--el-color-primary) 7%, transparent);
    }

    .from-staff & {
      color: #fff;
      background: var(--el-color-primary);
    }

    &.is-red-card {
      color: #b91c1c;
      background: rgb(239 68 68 / 9%);
      border: 1px solid rgb(239 68 68 / 26%);
    }
  }

  .chat-composer {
    padding: 10px 14px 14px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .composer-tools {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
  }

  .ai-assist-btn {
    display: inline-flex;
    flex-shrink: 0;
    gap: 4px;
    align-items: center;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-color-primary);
    cursor: pointer;
    background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    border: 0;
    border-radius: 999px;
    transition: background-color 0.15s ease;

    &:hover {
      background: color-mix(in srgb, var(--el-color-primary) 18%, transparent);
    }

    &:disabled {
      cursor: not-allowed;
      opacity: 0.55;
    }
  }

  .composer-hint {
    overflow: hidden;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .composer-input-row {
    display: flex;
    gap: 8px;
    align-items: flex-end;
  }

  .send-btn {
    height: 52px;
    padding: 0 20px;
    font-weight: 600;
  }

  /* 右侧对话框分离弹出过渡 */
  .chat-card-pop-enter-active,
  .chat-card-pop-leave-active {
    transition:
      opacity 0.22s ease,
      transform 0.24s cubic-bezier(0.22, 1, 0.36, 1);
  }

  .chat-card-pop-enter-from,
  .chat-card-pop-leave-to {
    opacity: 0;
    transform: translateX(-18px) scale(0.97);
  }

  @media (width <= 860px) {
    .detached-handoff-stage {
      width: min(420px, 94vw);
      height: min(680px, 86vh);
    }

    .phone-list-card,
    .detached-chat-card {
      width: 100%;
      min-width: 0;
    }
  }
</style>
