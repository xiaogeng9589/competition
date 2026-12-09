<template>
  <div class="platform-page tickets-page">
    <div class="tickets-split">
      <!-- 左侧工单列表 -->
      <aside class="ticket-list-panel art-card">
        <div class="list-filters">
          <div class="segmented-tabs">
            <button
              v-for="tab in statusTabs"
              :key="tab.value"
              type="button"
              class="seg-btn"
              :class="{ 'is-active': statusFilter === tab.value }"
              @click="switchStatus(tab.value)"
            >
              {{ tab.label }}
            </button>
          </div>
          <div class="list-search-row mt-2.5">
            <ElInput
              v-model="keyword"
              placeholder="搜索工单主题、诊所或单号"
              clearable
              size="small"
            >
              <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
            </ElInput>
            <ElButton size="small" :loading="listLoading" @click="loadTickets">
              <ArtSvgIcon icon="ri:refresh-line" />
            </ElButton>
          </div>
        </div>

        <ElScrollbar class="list-scroll" v-loading="listLoading">
          <div v-if="!filteredTickets.length" class="empty-pad">
            <ElEmpty :image-size="60" description="暂无匹配工单" />
          </div>
          <div v-else class="ticket-items">
            <button
              v-for="item in filteredTickets"
              :key="item.id"
              type="button"
              class="ticket-row"
              :class="{ 'is-active': activeId === item.id }"
              @click="selectTicket(item.id)"
            >
              <div class="row-top">
                <span class="priority-pill" :class="`p-${item.priority}`">
                  {{ priorityLabel(item.priority) }}
                </span>
                <ElTag :type="statusTone(item.status)" size="small" effect="light">
                  {{ statusLabel(item.status) }}
                </ElTag>
              </div>
              <strong class="row-subject">{{ item.subject }}</strong>
              <div class="row-meta">
                <span>{{ item.organization?.name || '未知诊所' }}</span>
                <span>{{ item.created_at.slice(5, 16) }}</span>
              </div>
            </button>
          </div>
        </ElScrollbar>
      </aside>

      <!-- 右侧对话与处置区 -->
      <section class="ticket-detail-panel art-card" v-loading="detailLoading">
        <div v-if="!activeTicket" class="detail-empty">
          <ElEmpty description="请选择左侧工单查看会话与回复" />
        </div>

        <template v-else>
          <div class="detail-head">
            <div class="detail-head-main">
              <div class="detail-badges">
                <span class="mono code-chip">{{ activeTicket.ticket_no }}</span>
                <span class="priority-pill" :class="`p-${activeTicket.priority}`">
                  {{ priorityLabel(activeTicket.priority) }}
                </span>
                <ElTag :type="statusTone(activeTicket.status)" size="small">
                  {{ statusLabel(activeTicket.status) }}
                </ElTag>
                <ElTag size="small" effect="plain">{{ categoryLabel(activeTicket.category) }}</ElTag>
              </div>
              <h3>{{ activeTicket.subject }}</h3>
              <p class="muted">
                来源诊所：{{ activeTicket.organization?.name || '—' }} · 提交人：{{
                  activeTicket.creator?.real_name || '—'
                }}
                · 创建于 {{ activeTicket.created_at }}
              </p>
            </div>
          </div>

          <ElScrollbar ref="msgScrollRef" class="detail-messages">
            <div class="msg-thread">
              <div
                v-for="msg in activeTicket.messages || []"
                :key="msg.id"
                class="msg-bubble-row"
                :class="{ 'is-platform': isPlatformMessage(msg) }"
              >
                <div class="msg-bubble">
                  <div class="msg-meta">
                    <strong>{{ msg.user?.real_name || '系统用户' }}</strong>
                    <span>{{ msg.created_at.slice(5, 16) }}</span>
                  </div>
                  <p class="msg-text">{{ msg.content }}</p>
                </div>
              </div>
              <ElEmpty
                v-if="!(activeTicket.messages || []).length"
                :image-size="56"
                description="暂无对话内容"
              />
            </div>
          </ElScrollbar>

          <div class="detail-composer">
            <div class="quick-replies">
              <button
                v-for="tpl in quickReplyTemplates"
                :key="tpl"
                type="button"
                class="quick-chip"
                @click="replyContent = tpl"
              >
                {{ tpl }}
              </button>
            </div>
            <ElInput
              v-model="replyContent"
              type="textarea"
              :rows="3"
              maxlength="5000"
              placeholder="输入回复内容，诊所负责人将在服务工单中实时收到..."
            />
            <div class="composer-bar">
              <div class="status-picker">
                <span class="muted">回复后状态：</span>
                <ElRadioGroup v-model="nextStatus" size="small">
                  <ElRadioButton value="processing">处理中</ElRadioButton>
                  <ElRadioButton value="resolved">已解决</ElRadioButton>
                  <ElRadioButton value="closed">已关闭</ElRadioButton>
                </ElRadioGroup>
              </div>
              <ElButton type="primary" :loading="sending" @click="sendReply">
                <ArtSvgIcon icon="ri:send-plane-fill" class="mr-1" />
                发送回复
              </ElButton>
            </div>
          </div>
        </template>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { ElMessage, type ScrollbarInstance } from 'element-plus'
  import { useSidebarBadgeStore } from '@/store/modules/sidebarBadge'
  import {
    fetchPlatformTickets,
    fetchPlatformTicketDetail,
    fetchReplyPlatformTicket,
    type SupportTicket,
    type SupportMessage
  } from '@/api/platform-commercial'

  defineOptions({ name: 'PlatformTickets' })

  const sidebarBadgeStore = useSidebarBadgeStore()

  const statusTabs = [
    { label: '全部', value: '' },
    { label: '待受理', value: 'open' },
    { label: '处理中', value: 'processing' },
    { label: '已解决', value: 'resolved' }
  ]

  const quickReplyTemplates = [
    '您好，我们已收到您的反馈，正在核实处理并将在 30 分钟内同步结果。',
    '您好，相关授权/资质信息已更新完成，请刷新页面确认。',
    '您好，电子发票已提交开具，开具成功后将推送至预留邮箱。'
  ]

  const listLoading = ref(false)
  const detailLoading = ref(false)
  const sending = ref(false)
  const statusFilter = ref('')
  const keyword = ref('')
  const tickets = ref<SupportTicket[]>([])
  const activeId = ref<number | null>(null)
  const activeTicket = ref<SupportTicket | null>(null)
  const replyContent = ref('')
  const nextStatus = ref('processing')
  const msgScrollRef = ref<ScrollbarInstance>()

  const filteredTickets = computed(() => {
    const kw = keyword.value.trim().toLowerCase()
    if (!kw) return tickets.value
    return tickets.value.filter(
      (t) =>
        t.subject.toLowerCase().includes(kw) ||
        t.ticket_no.toLowerCase().includes(kw) ||
        (t.organization?.name || '').toLowerCase().includes(kw)
    )
  })

  const priorityLabel = (p: string) =>
    ({ urgent: '紧急', high: '高优', normal: '普通', low: '低优' }[p] || p)
  const statusLabel = (s: string) =>
    ({ open: '待受理', processing: '处理中', resolved: '已解决', closed: '已关闭' }[s] || s)
  const statusTone = (s: string) =>
    s === 'open' ? 'danger' : s === 'processing' ? 'warning' : s === 'resolved' ? 'success' : 'info'
  const categoryLabel = (c: string) =>
    ({ billing: '账单发票', subscription: '套餐续费', compliance: '资质合规', technical: '技术支持' }[c] || c)

  function isPlatformMessage(msg: SupportMessage) {
    return activeTicket.value?.creator?.id !== msg.user_id
  }

  async function loadTickets() {
    listLoading.value = true
    try {
      const res = await fetchPlatformTickets({
        status: statusFilter.value || undefined,
        size: 100
      })
      tickets.value = res.list
      if (!activeId.value && tickets.value.length) {
        await selectTicket(tickets.value[0].id)
      } else if (activeId.value && tickets.value.some((t) => t.id === activeId.value)) {
        await selectTicket(activeId.value)
      } else if (tickets.value.length) {
        await selectTicket(tickets.value[0].id)
      } else {
        activeId.value = null
        activeTicket.value = null
      }
    } finally {
      listLoading.value = false
    }
  }

  async function selectTicket(id: number) {
    activeId.value = id
    detailLoading.value = true
    try {
      const res = await fetchPlatformTicketDetail(id)
      activeTicket.value = res.ticket
      nextStatus.value = res.ticket.status === 'resolved' ? 'resolved' : 'processing'
      await nextTick()
      msgScrollRef.value?.setScrollTop(99999)
    } finally {
      detailLoading.value = false
    }
  }

  function switchStatus(val: string) {
    statusFilter.value = val
    void loadTickets()
  }

  async function sendReply() {
    if (!activeTicket.value || sending.value) return
    if (!replyContent.value.trim()) return void ElMessage.warning('请输入回复内容')
    sending.value = true
    try {
      await fetchReplyPlatformTicket(
        activeTicket.value.id,
        replyContent.value.trim(),
        nextStatus.value
      )
      replyContent.value = ''
      ElMessage.success('工单回复已发送')
      await loadTickets()
      void sidebarBadgeStore.refresh(true)
    } finally {
      sending.value = false
    }
  }

  onMounted(loadTickets)
</script>

<style scoped lang="scss">
  .platform-page {
    display: flex;
    flex-direction: column;
    gap: 14px;
    height: 100%;
    min-height: 0;
    background: transparent;
  }

  .page-head {
    display: flex;
    flex-wrap: wrap;
    flex-shrink: 0;
    gap: 12px 16px;
    align-items: center;
    justify-content: space-between;

    h2 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
    }

    p {
      margin: 4px 0 0;
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }
  }

  .tickets-split {
    display: grid;
    grid-template-columns: minmax(310px, 0.85fr) minmax(420px, 1.45fr);
    gap: 16px;
    flex: 1;
    min-height: 540px;
  }

  .ticket-list-panel,
  .ticket-detail-panel {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    overflow: hidden;
  }

  .list-filters {
    flex-shrink: 0;
    padding: 14px 14px 12px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .list-search-row {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .segmented-tabs {
    display: flex;
    gap: 3px;
    padding: 3px;
    background: color-mix(in srgb, var(--el-text-color-primary) 5%, transparent);
    border-radius: 999px;
  }

  .seg-btn {
    flex: 1;
    padding: 5px 8px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 999px;
    transition: all 0.16s ease;

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, var(--el-bg-color));
    }
  }

  .list-scroll {
    flex: 1;
    min-height: 0;
  }

  .empty-pad {
    padding: 40px 16px;
  }

  .ticket-items {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 12px;
  }

  .ticket-row {
    display: flex;
    flex-direction: column;
    gap: 6px;
    width: 100%;
    padding: 12px;
    text-align: left;
    cursor: pointer;
    background: color-mix(in srgb, var(--el-text-color-primary) 2.5%, transparent);
    border: 1px solid transparent;
    border-radius: calc(var(--custom-radius) - 2px);
    transition: all 0.16s ease;

    &:hover {
      border-color: color-mix(in srgb, var(--el-color-primary) 30%, transparent);
    }

    &.is-active {
      background: color-mix(in srgb, var(--el-color-primary) 9%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 45%, transparent);
    }
  }

  .row-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .row-subject {
    font-size: 13px;
    font-weight: 600;
    line-height: 1.45;
    color: var(--el-text-color-primary);
  }

  .row-meta {
    display: flex;
    gap: 8px;
    justify-content: space-between;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .priority-pill {
    padding: 1px 7px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 999px;

    &.p-urgent {
      color: #dc2626;
      background: rgb(239 68 68 / 14%);
    }

    &.p-high {
      color: #d97706;
      background: rgb(245 158 11 / 14%);
    }

    &.p-normal {
      color: #2563eb;
      background: rgb(59 130 246 / 12%);
    }

    &.p-low {
      color: var(--el-text-color-secondary);
      background: color-mix(in srgb, var(--el-text-color-primary) 6%, transparent);
    }
  }

  .detail-empty {
    display: flex;
    flex: 1;
    align-items: center;
    justify-content: center;
  }

  .detail-head {
    flex-shrink: 0;
    padding: 16px 20px;
    border-bottom: 1px solid var(--el-border-color-lighter);

    h3 {
      margin: 8px 0 4px;
      font-size: 16px;
      font-weight: 700;
    }

    p {
      margin: 0;
    }
  }

  .detail-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
  }

  .code-chip {
    padding: 2px 7px;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    background: color-mix(in srgb, var(--el-text-color-primary) 6%, transparent);
    border-radius: 4px;
  }

  .detail-messages {
    flex: 1;
    min-height: 220px;
    padding: 16px 20px;
  }

  .msg-thread {
    display: flex;
    flex-direction: column;
    gap: 14px;
  }

  .msg-bubble-row {
    display: flex;
    justify-content: flex-start;

    &.is-platform {
      justify-content: flex-end;

      .msg-bubble {
        background: color-mix(in srgb, var(--el-color-primary) 11%, transparent);
        border-color: color-mix(in srgb, var(--el-color-primary) 24%, transparent);
      }
    }
  }

  .msg-bubble {
    max-width: 82%;
    padding: 12px 14px;
    background: color-mix(in srgb, var(--el-text-color-primary) 4%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: var(--custom-radius);
  }

  .msg-meta {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 6px;
    font-size: 11px;
    color: var(--el-text-color-secondary);

    strong {
      font-size: 12px;
      color: var(--el-text-color-primary);
    }
  }

  .msg-text {
    margin: 0;
    font-size: 13px;
    line-height: 1.65;
    color: var(--el-text-color-primary);
    white-space: pre-wrap;
  }

  .detail-composer {
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 14px 20px 16px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .quick-replies {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  .quick-chip {
    max-width: 260px;
    padding: 3px 10px;
    overflow: hidden;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    text-overflow: ellipsis;
    white-space: nowrap;
    cursor: pointer;
    background: color-mix(in srgb, var(--el-text-color-primary) 4%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 999px;
    transition: all 0.15s ease;

    &:hover {
      color: var(--el-color-primary);
      border-color: color-mix(in srgb, var(--el-color-primary) 35%, transparent);
    }
  }

  .composer-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
  }

  .status-picker {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .muted {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  @media (width <= 960px) {
    .tickets-split {
      grid-template-columns: minmax(0, 1fr);
    }
  }
</style>
