<script setup lang="ts">
  import { computed, onMounted, ref, watch } from 'vue'
  import dayjs from 'dayjs'
  import {
    ElMessage,
    ElMessageBox,
    type DatePickerInstance,
    type TableInstance
  } from 'element-plus'
  import { useUserStore } from '@/store/modules/user'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { useSidebarBadgeStore } from '@/store/modules/sidebarBadge'
  import {
    fetchExecutionQueue,
    fetchExecutionOrder,
    performExecution,
    type ExecutionOrder,
    type ExecutionItem
  } from '@/api/execution'
  import ExecutionOrderDialog from './modules/execution-order-dialog.vue'
  import WorkbenchSkeleton from '@/components/business/WorkbenchSkeleton.vue'

  defineOptions({ name: 'ExecutionWorkbench' })

  const user = useUserStore()
  const workspace = useWorkspaceStore()
  const sidebarBadgeStore = useSidebarBadgeStore()

  const canCreate = computed(() =>
    [...workspace.permissions, ...workspace.buttons].includes('EXECUTION_CREATE')
  )
  const canPerform = computed(() =>
    [...workspace.permissions, ...workspace.buttons].includes('EXECUTION_PERFORM')
  )

  const orders = ref<ExecutionOrder[]>([])
  const selectedId = ref<number>()
  const detail = ref<ExecutionOrder>()
  const keyword = ref('')
  const status = ref('all')
  const today = () => dayjs().format('YYYY-MM-DD')
  const dates = ref<[string, string] | null>([today(), today()])
  const datePickerRef = ref<
    DatePickerInstance & { handleOpen: () => void; handleClose: () => void }
  >()
  const datePickerVisible = ref(false)
  const datePresets = [
    { text: '今天', days: 1 },
    { text: '昨天', days: 1, offset: 1 },
    { text: '近3天', days: 3 },
    { text: '近7天', days: 7 },
    { text: '近30天', days: 30 }
  ]
  const presetRange = (days: number, offset = 0) => {
    const end = dayjs().subtract(offset, 'day')
    return [end.subtract(days - 1, 'day'), end] as const
  }
  const dateShortcuts = [
    {
      text: '全部',
      onClick: () => {
        dates.value = null
        datePickerRef.value?.handleClose()
      }
    },
    ...datePresets.map(({ text, days, offset }) => ({
      text,
      value: () => presetRange(days, offset).map((d) => d.toDate())
    }))
  ]
  const dateLabel = computed(() => {
    if (!dates.value) return '全部'
    for (const { text, days, offset } of datePresets) {
      const range = presetRange(days, offset).map((d) => d.format('YYYY-MM-DD'))
      if (range[0] === dates.value[0] && range[1] === dates.value[1]) return text
    }
    return `${dates.value[0]} 至 ${dates.value[1]}`
  })
  const disableFutureDate = (value: Date) => dayjs(value).isAfter(dayjs(), 'day')

  const loading = ref(false)
  const failed = ref(false)
  const detailLoading = ref(false)
  const detailFailed = ref(false)
  const saving = ref(false)
  const dialogVisible = ref(false)
  const selection = ref<ExecutionItem[]>([])
  const tableRef = ref<TableInstance>()
  const remark = ref('')

  let queueVersion = 0
  let detailVersion = 0
  let pendingRequest: { key: string; orderId: number; ids: number[]; remark: string } | undefined

  const orderCourseDays = (order: ExecutionOrder) => {
    const maxDays = Math.max(0, ...order.items.map((item) => Number(item.days || 0)))
    return maxDays > 0 ? maxDays : 1
  }

  const isOrderExpired = (order: ExecutionOrder) => {
    if (order.completed_at) return false
    const validUntil = dayjs(order.created_at)
      .startOf('day')
      .add(orderCourseDays(order) - 1, 'day')
    return validUntil.isBefore(dayjs().startOf('day'))
  }

  const pendingCount = computed(
    () => orders.value.filter((o) => !o.completed_at && !isOrderExpired(o)).length
  )
  const visibleOrders = computed(() =>
    orders.value.filter((o) => {
      const term = keyword.value.trim().toLowerCase()
      return (
        (status.value !== 'pending' || (!o.completed_at && !isOrderExpired(o))) &&
        (!term ||
          [o.patient.name, o.patient.phone, o.no].some((v) =>
            (v || '').toLowerCase().includes(term)
          ))
      )
    })
  )

  const orderProgress = (order: ExecutionOrder) => {
    const executed = order.items.reduce((sum, item) => sum + item.executed_times, 0)
    const total = order.items.reduce((sum, item) => sum + item.total_times, 0)
    const percent = total > 0 ? Math.min(100, Math.round((executed / total) * 100)) : 0
    return { executed, total, percent }
  }

  const orderStateMeta = (order: ExecutionOrder) => {
    if (order.completed_at) return { label: '已完成', type: 'success' as const }
    if (isOrderExpired(order)) return { label: '已过期', type: 'info' as const }
    const { executed } = orderProgress(order)
    if (executed > 0) return { label: '进行中', type: 'primary' as const }
    return { label: '待执行', type: 'warning' as const }
  }

  const detailProgress = computed(() =>
    detail.value ? orderProgress(detail.value) : { executed: 0, total: 0, percent: 0 }
  )

  const executableItems = computed(() =>
    (detail.value?.items || []).filter((item) => remaining(item))
  )

  const allExecutableSelected = computed(
    () =>
      executableItems.value.length > 0 &&
      executableItems.value.every((item) => selection.value.some((sel) => sel.id === item.id))
  )

  const timelineCount = computed(() => (detail.value ? (detail.value.records?.length || 0) + 1 : 0))

  function toggleSelectAllExecutable() {
    if (!tableRef.value || !executableItems.value.length) return
    if (allExecutableSelected.value) {
      tableRef.value.clearSelection()
    } else {
      executableItems.value.forEach((row) => {
        tableRef.value?.toggleRowSelection(row, true)
      })
    }
  }

  watch(visibleOrders, (list) => {
    if (!list.some((o) => o.id === selectedId.value)) selectedId.value = list[0]?.id
  })
  watch(selectedId, () => {
    void loadDetail()
  })
  onMounted(() => {
    void loadQueue()
  })

  async function loadQueue() {
    const id = ++queueVersion
    loading.value = true
    failed.value = false
    try {
      const range = dates.value ? [...dates.value] : null
      const todayStr = today()
      const isTodayRange = !!range && range[0] === todayStr && range[1] === todayStr
      const all: ExecutionOrder[] = []
      let page = 1
      let total = 0
      do {
        const res = await fetchExecutionQueue({
          page,
          size: 100,
          ...(range ? { start_date: range[0], end_date: range[1] } : {}),
          ...(isTodayRange ? { include_active: 1 } : {})
        })
        if (id !== queueVersion) return
        if (!res.list.length) break
        all.push(...res.list)
        total = res.total
        page++
      } while (all.length < total)
      if (id === queueVersion) orders.value = all
    } catch {
      if (id === queueVersion) failed.value = true
    } finally {
      if (id === queueVersion) loading.value = false
    }
  }

  async function loadDetail() {
    const id = ++detailVersion
    const orderId = selectedId.value
    detail.value = undefined
    selection.value = []
    remark.value = ''
    pendingRequest = undefined
    detailFailed.value = false
    if (!orderId) {
      detailLoading.value = false
      return
    }
    detailLoading.value = true
    try {
      const res = await fetchExecutionOrder(orderId)
      if (id === detailVersion) detail.value = res
    } catch {
      if (id === detailVersion) detailFailed.value = true
    } finally {
      if (id === detailVersion) detailLoading.value = false
    }
  }

  function date(value?: string | null) {
    return value ? dayjs(value).format('YYYY-MM-DD HH:mm') : '-'
  }

  function remaining(item: ExecutionItem) {
    return item.executed_times < item.total_times
  }

  function itemPercent(item: ExecutionItem) {
    return item.total_times > 0
      ? Math.min(100, Math.round((item.executed_times / item.total_times) * 100))
      : 0
  }

  async function execute() {
    const order = detail.value
    if (!order || saving.value || !selection.value.length) return
    const ids = selection.value.map((i) => i.id).sort((a, b) => a - b)
    try {
      await ElMessageBox.confirm(
        `确认已完成所选 ${ids.length} 项诊疗操作？每个项目登记一次执行。`,
        '确认执行',
        { type: 'warning', confirmButtonText: '确认执行' }
      )
    } catch {
      return
    }
    if (selectedId.value !== order.id) return
    if (
      !pendingRequest ||
      pendingRequest.orderId !== order.id ||
      pendingRequest.ids.join(',') !== ids.join(',') ||
      pendingRequest.remark !== remark.value.trim()
    )
      pendingRequest = {
        key: crypto.randomUUID(),
        orderId: order.id,
        ids,
        remark: remark.value.trim()
      }
    const request = pendingRequest
    saving.value = true
    try {
      const result = await performExecution(order.id, {
        item_ids: request.ids,
        request_key: request.key,
        remark: request.remark
      })
      pendingRequest = undefined
      orders.value = orders.value.map((o) => (o.id === result.id ? result : o))
      if (selectedId.value === order.id) {
        detail.value = result
        selection.value = []
        tableRef.value?.clearSelection()
        remark.value = ''
      }
      ElMessage.success('执行已记录')
      void sidebarBadgeStore.refresh(true)
    } catch {
      /* 保留请求标识，重试不会重复计数。 */
    } finally {
      saving.value = false
    }
  }

  function showAllDates() {
    dates.value = null
    status.value = 'all'
    void loadQueue()
  }

  function created(order: ExecutionOrder) {
    dates.value = [today(), today()]
    keyword.value = ''
    status.value = 'all'
    orders.value = [order, ...orders.value]
    selectedId.value = order.id
    void loadQueue()
    void sidebarBadgeStore.refresh(true)
  }

  function escape(value: unknown) {
    return String(value ?? '').replace(
      /[&<>"']/g,
      (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]!
    )
  }

  function printOrder() {
    if (!detail.value) return
    const order = detail.value
    const win = window.open('', '_blank')
    if (!win) return void ElMessage.warning('请允许打开打印窗口')
    win.document.write(
      `<html><head><title>诊疗执行单</title><style>body{font:14px sans-serif;padding:24px}table{width:100%;border-collapse:collapse}td,th{border:1px solid #ccc;padding:10px}h1{font-size:20px}</style></head><body><h1>诊疗执行单</h1><p>患者：${escape(order.patient.name)} · 单号：${escape(order.no)}</p><p>开立人：${escape(order.creator_name)}（${escape(order.creator_username)}）</p><table><tr><th>诊疗项目</th><th>频次 / 疗程</th><th>执行次数</th><th>备注</th></tr>${order.items.map((i) => `<tr><td>${escape(i.name)}</td><td>${escape(i.frequency || '1日1次')}${i.days ? ` · 共${i.days}天` : ''}</td><td>${i.executed_times}/${i.total_times}</td><td>${escape(i.remark)}</td></tr>`).join('')}</table></body></html>`
    )
    win.document.close()
    win.focus()
    win.print()
  }
</script>

<template>
  <div class="execution-page">
    <!-- 左栏：执行队列 -->
    <aside class="execution-queue art-card-xs">
      <div class="queue-search">
        <ElInput v-model="keyword" placeholder="搜索患者或执行单号" clearable>
          <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
        </ElInput>
        <ElButton
          v-if="canCreate"
          type="primary"
          v-ripple
          title="开立执行单"
          aria-label="开立执行单"
          @click="dialogVisible = true"
        >
          <ArtSvgIcon icon="ri:add-line" class="mr-1" />开单
        </ElButton>
      </div>

      <div class="queue-tabs app-tab-header" role="tablist" aria-label="执行队列分类">
        <button
          type="button"
          role="tab"
          :aria-selected="status === 'all'"
          :class="{ active: status === 'all' }"
          @click="status = 'all'"
        >
          <span>全部</span>
          <em v-if="orders.length" class="tab-count">{{ orders.length }}</em>
        </button>
        <button
          type="button"
          role="tab"
          :aria-selected="status === 'pending'"
          :class="{ active: status === 'pending' }"
          @click="status = 'pending'"
        >
          <span>待执行</span>
          <em v-if="pendingCount" class="tab-count is-pending">{{ pendingCount }}</em>
        </button>
      </div>

      <div class="queue-filters">
        <div class="execution-date-filter">
          <ElDatePicker
            ref="datePickerRef"
            class="execution-date-anchor"
            v-model="dates"
            type="daterange"
            value-format="YYYY-MM-DD"
            :shortcuts="dateShortcuts"
            :disabled-date="disableFutureDate"
            :disabled="saving"
            :clearable="false"
            :editable="false"
            :automatic-dropdown="false"
            aria-hidden="true"
            tabindex="-1"
            placement="bottom-start"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            @visible-change="datePickerVisible = $event"
            @change="loadQueue"
          />
          <button
            type="button"
            class="execution-date-trigger"
            :disabled="saving"
            aria-label="选择执行日期范围"
            aria-haspopup="dialog"
            :aria-expanded="datePickerVisible"
            :title="dateLabel"
            @click="datePickerVisible ? datePickerRef?.handleClose() : datePickerRef?.handleOpen()"
          >
            <ArtSvgIcon icon="ri:calendar-line" />
            <span>{{ dateLabel }}</span>
            <ArtSvgIcon icon="ri:arrow-down-s-fill" />
          </button>
        </div>
        <span class="queue-count">共 {{ visibleOrders.length }} 条</span>
      </div>

      <ElScrollbar class="queue-scroll" view-style="min-height: 100%">
        <WorkbenchSkeleton v-if="loading" variant="queue" :rows="6" show-progress />
        <div v-else-if="failed" class="empty-state">
          <ElEmpty description="执行队列加载失败" :image-size="60" />
          <ElButton type="primary" link @click="loadQueue">重新加载</ElButton>
        </div>
        <div v-else-if="!visibleOrders.length" class="empty-state">
          <ElEmpty :description="dates ? '当前日期范围内暂无执行单' : '暂无执行单'" :image-size="64" />
          <ElButton v-if="dates" type="primary" link @click="showAllDates">查看全部历史记录</ElButton>
        </div>
        <div v-else class="queue-items">
          <button
            v-for="order in visibleOrders"
            :key="order.id"
            type="button"
            :disabled="saving"
            :class="['queue-item', { active: selectedId === order.id }]"
            @click="selectedId = order.id"
          >
            <div class="queue-item-head">
              <div class="queue-patient">
                <strong>{{ order.patient.name }}</strong>
                <span class="queue-age">
                  {{
                    order.patient.gender === 1 ? '男' : order.patient.gender === 2 ? '女' : '未知'
                  }}
                  · {{ order.patient.age ?? '-' }}岁
                </span>
              </div>
              <ElTag size="small" effect="light" :type="orderStateMeta(order).type">
                {{ orderStateMeta(order).label }}
              </ElTag>
            </div>

            <p class="queue-item-services">{{ order.items.map((i) => i.name).join('、') }}</p>

            <div class="queue-item-progress">
              <div class="mini-progress-track">
                <div
                  class="mini-progress-fill"
                  :class="{ 'is-done': !!order.completed_at }"
                  :style="{ width: `${orderProgress(order).percent}%` }"
                />
              </div>
              <span class="progress-text">
                {{ orderProgress(order).executed }}/{{ orderProgress(order).total }} 次
              </span>
              <time>{{ dayjs(order.created_at).format('MM-DD HH:mm') }}</time>
            </div>
          </button>
        </div>
      </ElScrollbar>
    </aside>

    <!-- 中栏：执行单详情与临床操作 -->
    <main class="execution-main">
      <WorkbenchSkeleton
        v-if="detailLoading || (loading && !detail)"
        variant="execution-detail"
      />
      <template v-else>
        <section v-if="detail" class="execution-header art-card-xs">
        <div class="patient-summary">
          <span class="patient-avatar"><ArtSvgIcon icon="ri:user-3-line" /></span>
          <div class="patient-info">
            <div class="patient-header-row">
              <div class="patient-title">
                <h3>{{ detail.patient.name }}</h3>
                <span class="meta-chip">{{
                  detail.patient.gender === 1 ? '男' : detail.patient.gender === 2 ? '女' : '未知'
                }}</span>
                <span class="meta-chip">{{ detail.patient.age ?? '-' }}岁</span>
                <span class="patient-phone">{{
                  detail.patient.phone?.replace(/^(\d{3})\d{4}(\d{4})$/, '$1****$2') || '-'
                }}</span>
              </div>

              <div class="order-progress-summary">
                <span class="order-no-text">{{ detail.no }}</span>
                <ElTag size="small" effect="light" :type="orderStateMeta(detail).type">
                  {{ orderStateMeta(detail).label }} · {{ detailProgress.executed }}/{{
                    detailProgress.total
                  }}
                  次
                </ElTag>
              </div>
            </div>

            <div class="patient-meta-strip">
              <span
                ><ArtSvgIcon icon="ri:time-line" />开立时间：{{ date(detail.created_at) }}</span
              >
              <span><ArtSvgIcon icon="ri:hospital-line" />来源：{{ detail.source }}</span>
              <span
                ><ArtSvgIcon icon="ri:stethoscope-line" />开立医生：{{ detail.creator_name }}</span
              >
            </div>

            <div class="diagnosis-banner">
              <span class="diagnosis-label">诊断 / 说明</span>
              <p>{{ detail.diagnosis || '未填写诊断或特殊执行说明' }}</p>
            </div>
          </div>
        </div>
      </section>

      <section class="execution-content">
        <ElScrollbar v-if="detail" class="detail-scroll" view-style="min-height: 100%">
          <div class="detail-body">
            <section class="items-panel art-card-xs">
              <div class="items-heading">
                <div class="items-heading-left">
                  <h3>{{ detail.completed_at ? '已执行诊疗项目' : '待执行诊疗项目' }}</h3>
                  <span>{{
                    detail.completed_at
                      ? '该执行单所有诊疗项目均已完成执行'
                      : '勾选已完成操作的项目，每次点击「确认执行」登记 1 次'
                  }}</span>
                </div>
                <div
                  v-if="canPerform && executableItems.length && !detail.completed_at"
                  class="items-heading-actions"
                >
                  <span v-if="selection.length" class="selected-pill">
                    已选 {{ selection.length }} 项
                  </span>
                  <ElButton
                    size="small"
                    plain
                    :disabled="saving"
                    @click="toggleSelectAllExecutable"
                  >
                    {{ allExecutableSelected ? '取消全选' : '全选未完成' }}
                  </ElButton>
                </div>
              </div>

              <ElTable
                ref="tableRef"
                :data="detail.items"
                row-key="id"
                @selection-change="selection = $event"
              >
                <ElTableColumn
                  v-if="canPerform && executableItems.length && !detail.completed_at"
                  type="selection"
                  width="44"
                  :selectable="(row) => canPerform && !saving && remaining(row)"
                />
                <ElTableColumn prop="name" label="诊疗项目" min-width="136">
                  <template #default="{ row }">
                    <strong class="item-name-text">{{ row.name }}</strong>
                  </template>
                </ElTableColumn>
                <ElTableColumn label="频次 / 疗程" min-width="130">
                  <template #default="{ row }">
                    <span class="freq-text">
                      {{ row.frequency || '1日1次' }}{{ row.days ? ` · 共${row.days}天` : '' }}
                    </span>
                  </template>
                </ElTableColumn>
                <ElTableColumn label="备注" min-width="160">
                  <template #default="{ row }">
                    <span class="item-remark-text">{{ row.remark || '—' }}</span>
                  </template>
                </ElTableColumn>
                <ElTableColumn label="执行进度" width="142" align="right">
                  <template #default="{ row }">
                    <div class="row-progress-cell">
                      <span :class="['execution-count', { done: !remaining(row) }]">
                        {{
                          remaining(row)
                            ? `${row.executed_times} / ${row.total_times} 次`
                            : '已完成'
                        }}
                      </span>
                      <div class="row-progress-bar">
                        <div
                          class="row-progress-fill"
                          :class="{ 'is-done': !remaining(row) }"
                          :style="{ width: `${itemPercent(row)}%` }"
                        />
                      </div>
                    </div>
                  </template>
                </ElTableColumn>
              </ElTable>
            </section>
          </div>
        </ElScrollbar>
        <div v-else class="empty-state art-card-xs">
          <ElEmpty :description="detailFailed ? '执行单加载失败' : '请选择左侧执行单'" />
          <ElButton v-if="detailFailed" type="primary" link @click="loadDetail">重新加载</ElButton>
        </div>
      </section>

      <footer v-if="detail" class="execution-footer art-card-xs">
        <div class="operator">
          <span class="operator-badge"><ArtSvgIcon icon="ri:nurse-line" /></span>
          <div class="operator-text">
            <strong>{{ user.info.real_name || user.info.username }}</strong>
            <span>{{ workspace.role?.name || user.info.username }}</span>
          </div>
        </div>
        <ElInput
          v-if="canPerform && !detail.completed_at"
          v-model="remark"
          maxlength="500"
          placeholder="填写本次护理执行观察与备注（可选）"
          :disabled="saving"
          class="execution-remark"
        />
        <div class="footer-buttons">
          <ElButton :disabled="saving" @click="printOrder">打印执行单</ElButton>
          <ElButton
            v-if="canPerform"
            type="primary"
            :loading="saving"
            :disabled="!selection.length || !!detail.completed_at"
            @click="execute"
          >
            {{
              detail.completed_at
                ? '已全部完成'
                : selection.length
                  ? `确认执行 (${selection.length})`
                  : '确认执行'
            }}
          </ElButton>
        </div>
      </footer>
      </template>
    </main>

    <!-- 右栏：执行记录时间轴（与左栏严格等宽） -->
    <aside class="execution-records art-card-xs">
      <header class="panel-heading">
        <h3>执行记录</h3>
        <span v-if="detail" class="record-count-pill">共 {{ timelineCount }} 条</span>
      </header>
      <ElScrollbar class="records-scroll" view-style="min-height: 100%">
        <WorkbenchSkeleton v-if="detailLoading || (loading && !detail)" variant="timeline" :rows="4" />
        <div v-else-if="detail" class="record-timeline">
          <article class="timeline-node is-created">
            <span class="timeline-dot" aria-hidden="true" />
            <div class="timeline-card">
              <div class="timeline-head">
                <span class="node-badge is-create">开立执行单</span>
                <time>{{ date(detail.created_at) }}</time>
              </div>
              <p class="timeline-actor">
                <strong>{{ detail.creator_name }}</strong>
                <span>{{ detail.creator_role_name || detail.creator_username }}</span>
              </p>
            </div>
          </article>

          <article
            v-for="record in [...(detail.records || [])].reverse()"
            :key="record.id"
            class="timeline-node is-executed"
          >
            <span class="timeline-dot" aria-hidden="true" />
            <div class="timeline-card">
              <div class="timeline-head">
                <span class="node-badge is-done">护理执行</span>
                <time>{{ date(record.created_at) }}</time>
              </div>
              <p class="timeline-actor">
                <strong>{{ record.operator_name }}</strong>
                <span>{{ record.operator_role_name || record.operator_username }}</span>
              </p>
              <div class="timeline-items">
                <span v-for="item in record.items" :key="item.id" class="timeline-item-chip">
                  {{ item.name }}
                  <b>{{ item.sequence }}/{{ item.total_times }}</b>
                </span>
              </div>
              <p v-if="record.remark" class="record-remark">{{ record.remark }}</p>
            </div>
          </article>
        </div>
        <div v-else class="empty-state">
          <ElEmpty description="暂无执行记录" :image-size="56" />
        </div>
      </ElScrollbar>
    </aside>

    <ExecutionOrderDialog v-model="dialogVisible" @created="created" />
  </div>
</template>

<style scoped lang="scss">
  .execution-page {
    display: grid;
    grid-template-columns:
      var(--art-business-sidebar-width) minmax(0, 1fr) var(--art-business-sidebar-width);
    gap: 12px;
    height: calc(100dvh - var(--app-navigation-size, 60px) - 36px);
    min-height: 560px;
    color: var(--el-text-color-primary);
    background: transparent;
  }

  .execution-queue,
  .execution-header,
  .execution-content,
  .execution-records {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    overflow: hidden;
  }

  .execution-main {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-width: 0;
    min-height: 0;
  }

  .execution-header {
    flex-shrink: 0;
  }

  .execution-content {
    flex: 1;
    background: transparent;
  }

  /* 左栏：搜索、标签与筛选 */
  .queue-search {
    display: flex;
    gap: 8px;
    align-items: center;
    padding: 14px 12px 8px;

    :deep(.el-input) {
      min-width: 0;
    }

    .el-button {
      flex-shrink: 0;
      padding: 0 12px;
      margin: 0;
    }
  }

  .queue-tabs {
    display: flex;
    flex-shrink: 0;
    border-bottom: 1px solid var(--el-border-color-lighter);

    button {
      display: inline-flex;
      flex: 1;
      gap: 6px;
      align-items: center;
      justify-content: center;
      padding: 10px 12px;
      font-size: 13px;
      font-weight: 500;
      color: var(--el-text-color-secondary);
      cursor: pointer;
      background: transparent;
      border: 0;
      border-bottom: 2px solid transparent;
      transition:
        color 0.18s ease,
        border-color 0.18s ease;

      &.active {
        font-weight: 600;
        color: var(--el-color-primary);
        border-bottom-color: var(--el-color-primary);
      }
    }
  }

  .tab-count {
    min-width: 18px;
    padding: 0 5px;
    font-size: 11px;
    font-style: normal;
    font-weight: 600;
    line-height: 16px;
    color: var(--el-text-color-secondary);
    text-align: center;
    background: color-mix(in srgb, var(--el-border-color) 32%, transparent);
    border-radius: 999px;

    &.is-pending {
      color: var(--el-color-warning);
      background: color-mix(in srgb, var(--el-color-warning) 16%, transparent);
    }
  }

  .queue-filters {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    padding: 8px 12px 4px;
  }

  .queue-count {
    flex-shrink: 0;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  .execution-date-filter {
    position: relative;
    flex: 1;
    min-width: 0;
  }

  .execution-date-filter :deep(.execution-date-anchor) {
    position: absolute;
    inset: 0;
    width: 100%;
    pointer-events: none;
    opacity: 0;
  }

  .execution-date-trigger {
    display: inline-flex;
    gap: 5px;
    align-items: center;
    max-width: 100%;
    min-height: 30px;
    padding: 0 8px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
    border: 0;
    border-radius: 6px;
    transition:
      color 0.18s ease,
      background-color 0.18s ease;

    span {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    &:hover,
    &[aria-expanded='true'] {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    }

    &:disabled {
      cursor: not-allowed;
      opacity: 0.6;
    }
  }

  .queue-scroll,
  .detail-scroll,
  .records-scroll {
    flex: 1;
    min-height: 0;
  }

  .empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 100%;
    padding: 24px 16px;
  }

  .queue-items {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 2px 10px 12px;
  }

  .queue-item {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 8px;
    width: 100%;
    padding: 12px 12px 11px;
    overflow: hidden;
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: calc(var(--custom-radius) / 2 + 2px);
    outline: none;
    transition:
      background-color 0.2s ease,
      box-shadow 0.2s ease;

    &:hover:not(.active) {
      background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
    }

    &.active {
      color: #fff;
      background: var(--el-color-primary);
      box-shadow:
        inset 0 1px 0 rgb(255 255 255 / 22%),
        0 6px 16px -4px color-mix(in srgb, var(--el-color-primary) 34%, transparent);

      > * {
        position: relative;
        z-index: 1;
      }

      &::before,
      &::after {
        position: absolute;
        pointer-events: none;
        content: '';
        filter: blur(16px);
        border-radius: 44% 56% 52% 48% / 46% 42% 58% 54%;
      }

      &::before {
        inset: -55% -35%;
        background:
          radial-gradient(
            circle at 28% 35%,
            var(--el-color-primary-light-5) 0%,
            transparent 56%
          ),
          radial-gradient(
            circle at 76% 68%,
            rgb(255 255 255 / 28%) 0%,
            transparent 52%
          );
        animation: queue-water-a 8.3s ease-in-out infinite alternate;
      }

      &::after {
        inset: -60% -40%;
        background:
          radial-gradient(
            circle at 72% 28%,
            var(--el-color-primary-light-3) 0%,
            transparent 58%
          ),
          radial-gradient(
            circle at 24% 74%,
            color-mix(in srgb, var(--el-color-primary-dark-2) 72%, transparent) 0%,
            transparent 56%
          );
        animation: queue-water-b 11.7s ease-in-out infinite alternate-reverse;
      }

      .queue-patient strong {
        color: #fff;
      }

      .queue-age,
      .queue-item-services,
      .progress-text,
      .queue-item-progress time {
        color: rgb(255 255 255 / 86%);
      }

      .mini-progress-track {
        background: rgb(255 255 255 / 26%);
      }

      .mini-progress-fill {
        background: #fff;

        &.is-done {
          background: #6ee7b7;
        }
      }
    }
  }

  @keyframes queue-water-a {
    0% {
      transform: translate(-12%, -8%) scale(1) rotate(0deg);
    }

    33% {
      transform: translate(10%, -14%) scale(1.12, 0.94) rotate(22deg);
    }

    68% {
      transform: translate(-6%, 12%) scale(0.95, 1.1) rotate(-18deg);
    }

    100% {
      transform: translate(14%, 6%) scale(1.08, 1.02) rotate(32deg);
    }
  }

  @keyframes queue-water-b {
    0% {
      transform: translate(10%, 10%) scale(1.06, 0.96) rotate(0deg);
    }

    38% {
      transform: translate(-14%, 6%) scale(0.94, 1.12) rotate(-26deg);
    }

    72% {
      transform: translate(8%, -12%) scale(1.1, 0.95) rotate(19deg);
    }

    100% {
      transform: translate(-8%, -6%) scale(1, 1.08) rotate(-14deg);
    }
  }

  @media (prefers-reduced-motion: reduce) {
    .queue-item.active::before,
    .queue-item.active::after {
      animation: none;
    }
  }

  .queue-item-head {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
  }

  .queue-patient {
    display: flex;
    gap: 6px;
    align-items: baseline;
    min-width: 0;

    strong {
      overflow: hidden;
      font-size: 14px;
      font-weight: 600;
      color: var(--el-text-color-primary);
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .queue-age {
    flex-shrink: 0;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .queue-item-services {
    margin: 0;
    overflow: hidden;
    font-size: 12px;
    color: var(--el-text-color-regular);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .queue-item-progress {
    display: flex;
    gap: 8px;
    align-items: center;

    time {
      flex-shrink: 0;
      margin-left: auto;
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }

  .mini-progress-track {
    flex: 1;
    height: 4px;
    overflow: hidden;
    background: color-mix(in srgb, var(--el-border-color) 42%, transparent);
    border-radius: 999px;
  }

  .mini-progress-fill {
    height: 100%;
    background: var(--el-color-primary);
    border-radius: 999px;
    transition: width 0.25s ease;

    &.is-done {
      background: var(--el-color-success);
    }
  }

  .progress-text {
    flex-shrink: 0;
    font-size: 11px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  /* 中栏：患者摘要与诊疗项目 */
  .patient-summary {
    display: flex;
    gap: 14px;
    padding: 16px 18px;
  }

  .patient-avatar {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 46px;
    height: 46px;
    font-size: 22px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .patient-info {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 10px;
    min-width: 0;
  }

  .patient-header-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
  }

  .patient-title {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;

    h3 {
      margin: 0;
      font-size: 17px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }

  .meta-chip {
    padding: 1px 7px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    background: color-mix(in srgb, var(--el-border-color) 28%, transparent);
    border-radius: 999px;
  }

  .patient-phone {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .order-progress-summary {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
  }

  .order-no-text {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .patient-meta-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 18px;
    font-size: 12px;
    color: var(--el-text-color-secondary);

    span {
      display: inline-flex;
      gap: 4px;
      align-items: center;
    }
  }

  .diagnosis-banner {
    display: flex;
    gap: 10px;
    align-items: baseline;
    padding: 8px 12px;
    background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
    border-radius: calc(var(--custom-radius) / 2);

    p {
      margin: 0;
      font-size: 12px;
      line-height: 1.55;
      color: var(--el-text-color-regular);
      overflow-wrap: anywhere;
    }
  }

  .diagnosis-label {
    flex-shrink: 0;
    font-size: 11px;
    font-weight: 600;
    color: var(--el-color-primary);
  }

  .detail-body {
    padding: 0;
  }

  .items-panel {
    padding: 16px 18px 18px;

    :deep(.el-table) {
      --el-table-header-bg-color: transparent;
      --el-table-border-color: var(--el-border-color-extra-light);

      border: 0;
      border-radius: 0;

      .el-table__inner-wrapper::before,
      .el-table__inner-wrapper::after {
        display: none;
      }

      .el-table__header-wrapper th.el-table__cell {
        font-size: 12px;
        font-weight: 500;
        color: var(--el-text-color-secondary);
        background-color: transparent !important;
        border-bottom: 1px solid var(--el-border-color-extra-light);
      }

      .el-table__body td.el-table__cell {
        border-bottom: 1px solid var(--el-border-color-extra-light);
        transition: background-color 0.16s ease;
      }

      .el-table__body tr:last-child td.el-table__cell {
        border-bottom: 0;
      }

      .el-table__body td.el-table__cell:first-child {
        border-radius: calc(var(--custom-radius) / 2) 0 0 calc(var(--custom-radius) / 2);
      }

      .el-table__body td.el-table__cell:last-child {
        border-radius: 0 calc(var(--custom-radius) / 2) calc(var(--custom-radius) / 2) 0;
      }
    }
  }

  .items-heading {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
  }

  .items-heading-left {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 10px;
    align-items: baseline;

    h3 {
      margin: 0;
      font-size: 14px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    span {
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  .items-heading-actions {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .selected-pill {
    padding: 2px 9px;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
    border-radius: 999px;
  }

  .item-name-text {
    font-weight: 500;
    color: var(--el-text-color-primary);
  }

  .freq-text,
  .item-remark-text {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .row-progress-cell {
    display: flex;
    flex-direction: column;
    gap: 5px;
    align-items: flex-end;
  }

  .execution-count {
    font-size: 12px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-color-primary);

    &.done {
      color: var(--el-color-success);
    }
  }

  .row-progress-bar {
    width: 78px;
    height: 4px;
    overflow: hidden;
    background: color-mix(in srgb, var(--el-border-color) 42%, transparent);
    border-radius: 999px;
  }

  .row-progress-fill {
    height: 100%;
    background: var(--el-color-primary);
    border-radius: 999px;
    transition: width 0.25s ease;

    &.is-done {
      background: var(--el-color-success);
    }
  }

  .execution-footer {
    display: flex;
    flex: 0 0 auto;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    padding: 12px 16px;
  }

  .operator {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .operator-badge {
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    font-size: 15px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-radius: 8px;
  }

  .operator-text {
    display: flex;
    flex-direction: column;
    line-height: 1.25;

    strong {
      font-size: 12px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    span {
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }

  .execution-remark {
    flex: 1;
    min-width: 180px;
  }

  .footer-buttons {
    display: flex;
    gap: 8px;
    margin-left: auto;
  }

  /* 右栏：执行记录时间轴 */
  .panel-heading {
    display: flex;
    flex: 0 0 auto;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    min-height: 48px;
    padding: 12px 16px;
    border-bottom: 1px solid var(--el-border-color-lighter);

    h3 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
    }
  }

  .record-count-pill {
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    background: color-mix(in srgb, var(--el-border-color) 28%, transparent);
    border-radius: 999px;
  }

  .record-timeline {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 14px 14px 18px;
  }

  .timeline-node {
    position: relative;
    padding-left: 18px;

    &::before {
      position: absolute;
      top: 14px;
      bottom: -14px;
      left: 4px;
      width: 1.5px;
      content: '';
      background: var(--el-border-color-lighter);
    }

    &:last-child::before {
      display: none;
    }
  }

  .timeline-dot {
    position: absolute;
    top: 12px;
    left: 0;
    width: 9px;
    height: 9px;
    background: var(--el-color-primary);
    border-radius: 50%;
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--el-color-primary) 18%, transparent);
  }

  .timeline-node.is-executed .timeline-dot {
    background: var(--el-color-success);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--el-color-success) 18%, transparent);
  }

  .timeline-card {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 11px 12px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .timeline-head {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;

    time {
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }

  .node-badge {
    padding: 1px 7px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 999px;

    &.is-create {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 14%, transparent);
    }

    &.is-done {
      color: var(--el-color-success);
      background: color-mix(in srgb, var(--el-color-success) 15%, transparent);
    }
  }

  .timeline-actor {
    display: flex;
    gap: 6px;
    align-items: baseline;
    margin: 0;
    font-size: 12px;

    strong {
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    span {
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }

  .timeline-items {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  .timeline-item-chip {
    display: inline-flex;
    gap: 4px;
    align-items: center;
    padding: 3px 8px;
    font-size: 11px;
    color: var(--el-text-color-regular);
    background: color-mix(in srgb, var(--el-bg-color) 75%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 6px;

    b {
      font-weight: 700;
      color: var(--el-color-primary);
    }
  }

  .record-remark {
    padding: 6px 8px;
    margin: 0;
    font-size: 12px;
    line-height: 1.5;
    color: var(--el-text-color-secondary);
    overflow-wrap: anywhere;
    background: color-mix(in srgb, var(--el-border-color) 20%, transparent);
    border-radius: 6px;
  }

  @media (width <= 1280px) {
    .execution-page {
      grid-template-rows: minmax(520px, 1fr) 280px;
      grid-template-columns: var(--art-business-sidebar-width) minmax(0, 1fr);
      height: auto;
      min-height: 800px;
    }

    .execution-queue {
      grid-row: 1 / span 2;
    }

    .execution-main {
      min-height: 520px;
    }

    .execution-records {
      grid-column: 2;
    }
  }

  @media (width <= 760px) {
    .execution-page {
      grid-template-rows: 340px auto auto;
      grid-template-columns: minmax(0, 1fr);
      height: auto;
      min-height: 0;
    }

    .execution-queue {
      grid-row: auto;
    }

    .execution-main {
      min-height: 0;
    }

    .execution-records {
      grid-column: 1;
      max-height: 420px;
    }

    .items-panel,
    .patient-summary {
      padding: 14px;
    }
  }
</style>
