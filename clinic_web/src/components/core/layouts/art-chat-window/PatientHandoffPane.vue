<template>
  <div class="handoff-pane">
    <!-- 左侧：极简患者会话列表 -->
    <div v-show="!isMobile || showListOnMobile" class="handoff-list-col">
      <div class="list-top">
        <ElInput
          v-model="keyword"
          size="small"
          clearable
          placeholder="搜索患者"
          :prefix-icon="Search"
        />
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

      <ElScrollbar class="handoff-list-scroll app-scrollbar">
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
        </div>

        <ElEmpty
          v-if="!handoffStore.listLoading && filteredSessions.length === 0"
          :image-size="48"
          description="暂无患者咨询"
        />
      </ElScrollbar>
    </div>

    <!-- 右侧：微信式极简对话区 -->
    <div v-show="!isMobile || !showListOnMobile" class="handoff-chat-col">
      <template v-if="handoffStore.activeDetail">
        <div class="chat-header">
          <div class="chat-patient">
            <ElButton
              v-if="isMobile"
              text
              circle
              size="small"
              @click="showListOnMobile = true"
            >
              <ArtSvgIcon icon="ri:arrow-left-s-line" />
            </ElButton>
            <strong>{{ handoffStore.activeDetail.session.patient_name }}</strong>
            <span v-if="briefContext" class="chat-context">{{ briefContext }}</span>
          </div>

          <ElButton
            v-if="
              handoffStore.activeDetail.session.status === 'handoff_pending' ||
              handoffStore.activeDetail.session.status === 'human_active'
            "
            size="small"
            plain
            @click="handleResolve"
          >
            交回 AI
          </ElButton>
        </div>

        <!-- 仅在真正红牌急症时显示一行紧凑红条 -->
        <div
          v-if="
            handoffStore.activeDetail.session.red_card_flag &&
            handoffStore.activeDetail.session.red_card_reason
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
          view-style="padding: 18px 20px;"
        >
          <div class="msg-list">
            <template v-for="msg in handoffStore.activeDetail.messages" :key="msg.id">
              <!-- 系统提示：居中极简一行灰字 -->
              <div v-if="msg.sender_type === 'system'" class="system-line">
                <span>{{ msg.source_tag || msg.content }}</span>
              </div>

              <!-- 患者 / AI / 医生 气泡 -->
              <div v-else class="msg-row" :class="`from-${msg.sender_type}`">
                <div class="msg-sender-row">
                  <span>{{ senderName(msg) }}</span>
                  <small>{{ formatTime(msg.created_at) }}</small>
                </div>
                <div class="msg-bubble" :class="{ 'is-red-card': msg.is_red_card }">
                  {{ msg.content }}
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
              :disabled="draftGenerating"
              @click="applyAiDraft"
            >
              <ArtSvgIcon icon="ri:sparkling-2-line" />
              <span>{{ draftGenerating ? '百川 Plus 正在帮写…' : 'AI 帮我写回复（百川 Plus）' }}</span>
            </button>
            <span class="composer-hint">
              {{
                handoffStore.activeDetail.session.status === 'ai'
                  ? '当前由百川 Plus AI 自动回复，发送消息即可亲自介入'
                  : '回复后将实时同步给患者小程序'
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
              :disabled="!draft.trim()"
              @click="handleSend"
            >
              发送
            </ElButton>
          </div>
        </div>
      </template>

      <div v-else class="empty-chat">
        <ArtSvgIcon icon="ri:chat-smile-3-line" class="empty-icon" />
        <p>选择左侧患者即可查看 AI 对话或亲自回复</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { computed, nextTick, ref, watch } from 'vue'
  import { ElMessage, type ScrollbarInstance } from 'element-plus'
  import { Search } from '@element-plus/icons-vue'
  import { usePatientHandoffStore } from '@/store/modules/patientHandoff'
  import {
    generateAiHandoffDraft,
    type AiHandoffMessage,
    type AiHandoffSessionItem
  } from '@/api/ai-handoff'

  const props = defineProps<{ isMobile?: boolean }>()

  const handoffStore = usePatientHandoffStore()
  const msgScrollRef = ref<ScrollbarInstance>()
  const draft = ref('')
  const keyword = ref('')
  const statusFilter = ref<'all' | 'pending' | 'ai'>('all')
  const showListOnMobile = ref(true)
  const draftGenerating = ref(false)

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
    await handoffStore.loadDetail(id)
    if (props.isMobile) showListOnMobile.value = false
    scrollToBottom()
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
  .handoff-pane {
    display: flex;
    flex: 1;
    min-height: 0;
    overflow: hidden;
  }

  .handoff-list-col {
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    width: 280px;
    border-right: 1px solid var(--el-border-color-lighter);
  }

  .list-top {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 10px 12px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .filter-pills {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 4px;
  }

  .filter-pill {
    padding: 4px 0;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: var(--el-fill-color-light);
    border: 0;
    border-radius: 7px;
    transition: all 0.15s ease;

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    }
  }

  .handoff-list-scroll {
    flex: 1;
    min-height: 0;
  }

  .session-row {
    display: flex;
    gap: 10px;
    align-items: center;
    padding: 11px 12px;
    cursor: pointer;
    border-bottom: 1px solid var(--el-border-color-extra-light);
    transition: background-color 0.15s ease;

    &:hover {
      background: var(--el-fill-color-light);
    }

    &.is-active {
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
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
    width: 36px;
    height: 36px;
    font-size: 14px;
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
    min-width: 15px;
    height: 15px;
    padding: 0 4px;
    font-size: 9px;
    font-weight: 700;
    line-height: 15px;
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
      font-size: 13px;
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

  .handoff-chat-col {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
  }

  .chat-header {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    height: 50px;
    padding: 0 18px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .chat-patient {
    display: flex;
    gap: 8px;
    align-items: baseline;
    min-width: 0;

    strong {
      flex-shrink: 0;
      font-size: 15px;
      font-weight: 600;
    }
  }

  .chat-context {
    overflow: hidden;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .urgent-strip {
    display: flex;
    gap: 6px;
    align-items: center;
    padding: 7px 18px;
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
    flex-direction: column;
    gap: 4px;
    max-width: 78%;

    &.from-patient,
    &.from-ai {
      align-self: flex-start;
    }

    &.from-staff {
      align-items: flex-end;
      align-self: flex-end;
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
    border-radius: 12px;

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
    padding: 10px 16px 14px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .composer-tools {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-bottom: 8px;
  }

  .ai-assist-btn {
    display: inline-flex;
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
  }

  .composer-hint {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .composer-input-row {
    display: flex;
    gap: 10px;
    align-items: flex-end;
  }

  .send-btn {
    height: 52px;
    padding: 0 22px;
    font-weight: 600;
  }

  .empty-chat {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 8px;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    color: var(--el-text-color-secondary);

    .empty-icon {
      font-size: 38px;
      opacity: 0.35;
    }
  }

  @media (width <= 640px) {
    .handoff-list-col {
      width: 100%;
      border-right: 0;
    }
  }
</style>
