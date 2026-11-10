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
  import {
    fetchExecutionQueue,
    fetchExecutionOrder,
    performExecution,
    type ExecutionOrder,
    type ExecutionItem
  } from '@/api/execution'
  import ExecutionOrderDialog from './modules/execution-order-dialog.vue'
  defineOptions({ name: 'ExecutionWorkbench' })
  const user = useUserStore()
  const workspace = useWorkspaceStore()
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
      value: () => presetRange(days, offset).map((date) => date.toDate())
    }))
  ]
  const dateLabel = computed(() => {
    if (!dates.value) return '全部'
    for (const { text, days, offset } of datePresets) {
      const range = presetRange(days, offset).map((date) => date.format('YYYY-MM-DD'))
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
  const pendingCount = computed(() => orders.value.filter((o) => !o.completed_at).length)
  const visibleOrders = computed(() =>
    orders.value.filter((o) => {
      const term = keyword.value.trim().toLowerCase()
      return (
        (status.value !== 'pending' || !o.completed_at) &&
        (!term ||
          [o.patient.name, o.patient.phone, o.no].some((v) =>
            (v || '').toLowerCase().includes(term)
          ))
      )
    })
  )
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
      const all: ExecutionOrder[] = []
      let page = 1
      let total = 0
      do {
        const res = await fetchExecutionQueue({
          page,
          size: 100,
          ...(range ? { start_date: range[0], end_date: range[1] } : {})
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
    } catch {
      /* 保留请求标识，重试不会重复计数。 */
    } finally {
      saving.value = false
    }
  }
  function created(order: ExecutionOrder) {
    dates.value = null
    keyword.value = ''
    status.value = 'all'
    orders.value = [order, ...orders.value]
    selectedId.value = order.id
    void loadQueue()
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
    <aside class="execution-queue art-card-xs">
      <div class="queue-search"
        ><ElInput v-model="keyword" placeholder="搜索患者或执行单号" clearable
          ><template #prefix><ArtSvgIcon icon="ri:search-line" /></template></ElInput
      ></div>
      <div class="queue-tabs app-tab-header" role="tablist" aria-label="执行队列分类"
        ><button
          role="tab"
          :aria-selected="status === 'all'"
          :class="{ active: status === 'all' }"
          @click="status = 'all'"
          >全部</button
        ><button
          role="tab"
          :aria-selected="status === 'pending'"
          :class="{ active: status === 'pending' }"
          @click="status = 'pending'"
          ><ElBadge :value="pendingCount" :hidden="!pendingCount" type="danger"
            >待执行</ElBadge
          ></button
        ></div
      >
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
            ><span>{{ dateLabel }}</span
            ><ArtSvgIcon icon="ri:arrow-down-s-fill"
          /></button>
        </div>
        <ElButton
          v-if="canCreate"
          class="create-order-button"
          type="primary"
          size="small"
          @click="dialogVisible = true"
          >开立执行单</ElButton
        >
      </div>
      <ElScrollbar class="queue-scroll" v-loading="loading">
        <div class="queue-items"
          ><div v-if="failed" class="feedback"
            ><ElEmpty description="执行队列加载失败" :image-size="60" /><ElButton
              type="primary"
              link
              @click="loadQueue"
              >重试</ElButton
            ></div
          ><ElEmpty
            v-else-if="!loading && !visibleOrders.length"
            description="暂无执行单"
            :image-size="60"
          />
          <button
            v-for="order in visibleOrders"
            :key="order.id"
            :disabled="saving"
            :class="['queue-item', { active: selectedId === order.id }]"
            @click="selectedId = order.id"
            ><div class="queue-item-head"
              ><strong>{{ order.patient.name }}</strong
              ><time>{{ dayjs(order.created_at).format('MM-DD HH:mm') }}</time></div
            ><div class="queue-item-foot"
              ><span>{{ order.items.map((i) => i.name).join('、') }}</span
              ><ElTag
                size="small"
                effect="plain"
                :type="order.completed_at ? 'success' : 'warning'"
                >{{ order.completed_at ? '已完成' : '待执行' }}</ElTag
              ></div
            ></button
          >
        </div>
      </ElScrollbar>
    </aside>
    <main class="execution-main" v-loading="detailLoading">
      <section v-if="detail" class="execution-header art-card-xs">
        <section class="patient-summary"
          ><span class="patient-avatar"><ArtSvgIcon icon="ri:user-3-line" /></span
          ><div class="patient-info"
            ><div class="patient-title"
              ><h3>{{ detail.patient.name }}</h3
              ><span>{{
                detail.patient.gender === 1 ? '男' : detail.patient.gender === 2 ? '女' : '未知'
              }}</span
              ><span>{{ detail.patient.age ?? '-' }}岁</span
              ><span>{{
                detail.patient.phone?.replace(/^(\d{3})\d{4}(\d{4})$/, '$1****$2') || '-'
              }}</span></div
            ><dl class="patient-meta"
              ><div
                ><dt>创建时间</dt><dd>{{ date(detail.created_at) }}</dd></div
              ><div
                ><dt>来源</dt><dd>{{ detail.source }}</dd></div
              ><div
                ><dt>开立人</dt><dd>{{ detail.creator_name }}</dd></div
              ><div class="diagnosis"
                ><dt>诊断 / 说明</dt><dd>{{ detail.diagnosis || '未记录' }}</dd></div
              ></dl
            ></div
          ></section
        >
      </section>
      <section class="execution-content art-card-xs">
        <ElScrollbar class="detail-scroll"
          ><div class="detail-body">
            <section v-if="detail" class="items-panel"
              ><div class="items-heading"
                ><h3>诊疗项目</h3><span>选择已完成操作的项目，每次登记一次执行</span></div
              ><ElTable
                ref="tableRef"
                :data="detail.items"
                row-key="id"
                @selection-change="selection = $event"
                ><ElTableColumn
                  type="selection"
                  width="44"
                  :selectable="(row) => canPerform && !saving && remaining(row)"
                /><ElTableColumn prop="name" label="诊疗项目" min-width="150" /><ElTableColumn
                  label="频次 / 疗程"
                  min-width="140"
                  ><template #default="{ row }"
                    >{{ row.frequency || '1日1次'
                    }}{{ row.days ? ` · 共${row.days}天` : '' }}</template
                  ></ElTableColumn
                ><ElTableColumn label="数量" width="80"
                  ><template #default="{ row }">{{ row.total_times }}次</template></ElTableColumn
                ><ElTableColumn label="备注" min-width="150"
                  ><template #default="{ row }">{{ row.remark || '-' }}</template></ElTableColumn
                ><ElTableColumn label="执行次数" width="100"
                  ><template #default="{ row }"
                    ><span :class="['execution-count', { done: !remaining(row) }]"
                      >{{ row.executed_times }}/{{ row.total_times }}</span
                    ></template
                  ></ElTableColumn
                ></ElTable
              ></section
            >
            <div v-else class="feedback"
              ><ElEmpty :description="detailFailed ? '执行单加载失败' : '请选择执行单'" /><ElButton
                v-if="detailFailed"
                type="primary"
                link
                @click="loadDetail"
                >重试</ElButton
              ></div
            >
          </div></ElScrollbar
        >
        <footer v-if="detail" class="execution-footer"
          ><div class="operator"
            ><span>执行人</span><strong>{{ user.info.real_name || user.info.username }}</strong
            ><span>{{ user.info.username }} · {{ workspace.role?.name }}</span></div
          ><ElInput
            v-if="canPerform && !detail.completed_at"
            v-model="remark"
            maxlength="500"
            placeholder="本次执行备注（可选）"
            :disabled="saving"
            class="execution-remark"
          /><div class="footer-buttons"
            ><ElButton :disabled="saving" @click="printOrder">打印</ElButton
            ><ElButton
              v-if="canPerform"
              type="primary"
              :loading="saving"
              :disabled="!selection.length || !!detail.completed_at"
              @click="execute"
              >{{ detail.completed_at ? '已完成' : '执行' }}</ElButton
            ></div
          ></footer
        >
      </section>
    </main>
    <aside class="execution-records art-card-xs"
      ><header class="panel-heading"><h3>执行记录</h3></header
      ><ElScrollbar class="records-scroll" v-loading="detailLoading"
        ><div class="record-list"
          ><template v-if="detail"
            ><article class="record-item"
              ><time>{{ date(detail.created_at) }}</time
              ><p><strong>开立执行单</strong> · {{ detail.creator_name }}</p
              ><span
                >{{ detail.creator_username }} ·
                {{ detail.creator_role_name || '未记录角色' }}</span
              ></article
            ><article
              v-for="record in [...(detail.records || [])].reverse()"
              :key="record.id"
              class="record-item"
              ><time>{{ date(record.created_at) }}</time
              ><p><strong>执行</strong> · {{ record.operator_name }}</p
              ><span
                >{{ record.operator_username }} ·
                {{ record.operator_role_name || '未记录角色' }}</span
              ><ul
                ><li v-for="item in record.items" :key="item.id"
                  >{{ item.name }} <b>{{ item.sequence }}/{{ item.total_times }}</b></li
                ></ul
              ><p v-if="record.remark" class="record-remark">{{ record.remark }}</p></article
            ></template
          ><ElEmpty v-else description="暂无执行记录" :image-size="50" /></div></ElScrollbar
    ></aside>
    <ExecutionOrderDialog v-model="dialogVisible" @created="created" />
  </div>
</template>
<style scoped lang="scss">
  .execution-page {
    display: grid;
    grid-template-columns: var(--art-business-sidebar-width) minmax(0, 1fr) 260px;
    gap: 12px;
    height: calc(100vh - var(--app-navigation-size, 60px) - 32px);
    min-height: 560px;
    color: var(--el-text-color-primary);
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
    background: var(--el-bg-color);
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
  }

  .queue-search {
    padding: 14px;
  }

  .queue-tabs {
    display: flex;
    flex-shrink: 0;
    border-bottom: 1px solid var(--el-border-color-lighter);

    button {
      flex: 1;
      padding: 18px 12px 10px;
      font-size: 13px;
      color: var(--el-text-color-regular);
      cursor: pointer;
      background: transparent;
      border: 0;
      border-bottom: 2px solid transparent;

      &.active {
        color: var(--el-color-primary);
        border-bottom-color: var(--el-color-primary);
      }
    }
  }

  .queue-filters {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    padding: 12px;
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
    gap: 4px;
    align-items: center;
    max-width: 100%;
    min-height: 32px;
    padding: 0 4px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 4px;

    span {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    &:hover,
    &[aria-expanded='true'] {
      color: var(--el-color-primary);
    }

    &:focus-visible {
      outline: 2px solid var(--el-color-primary);
      outline-offset: 2px;
    }

    &:disabled {
      cursor: not-allowed;
    }
  }

  .create-order-button {
    flex-shrink: 0;
    margin-left: auto;
  }

  .queue-scroll,
  .detail-scroll,
  .records-scroll {
    flex: 1;
    min-height: 0;
  }

  .queue-items {
    padding: 0 8px 12px;
  }

  .queue-item {
    display: block;
    width: 100%;
    padding: 16px 12px;
    margin-bottom: 6px;
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 8px;

    &:hover {
      background: var(--el-fill-color-light);
    }

    &.active {
      background: color-mix(in srgb, var(--el-color-primary) 12%, var(--el-bg-color));
    }
  }

  .queue-item-head,
  .queue-item-foot {
    display: flex;
    gap: 10px;
    align-items: center;
    justify-content: space-between;

    strong {
      font-size: 14px;
      color: var(--el-text-color-primary);
    }

    time {
      flex-shrink: 0;
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }

  .queue-item-foot {
    margin-top: 10px;

    > span:first-child {
      min-width: 0;
      overflow: hidden;
      font-size: 12px;
      color: var(--el-text-color-secondary);
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    :deep(.el-tag) {
      flex-shrink: 0;
      border-color: currentcolor;
    }
  }

  .panel-heading {
    display: flex;
    flex: 0 0 auto;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    min-height: 48px;
    padding: 12px 16px;
    border-bottom: 1px solid var(--el-border-color-lighter);

    h2,
    h3 {
      margin: 0;
      font-size: 16px;
      font-weight: 600;
    }

    > span {
      font-size: 11px;
      color: var(--el-text-color-secondary);
      overflow-wrap: anywhere;
    }
  }

  .detail-body {
    padding: 20px;
  }

  .patient-summary {
    display: flex;
    gap: 16px;
    padding: 18px;
  }

  .patient-avatar {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 52px;
    height: 52px;
    font-size: 28px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, var(--el-bg-color));
    border-radius: 10px;
  }

  .patient-info {
    flex: 1;
    min-width: 0;
  }

  .patient-title {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    font-size: 13px;

    h3 {
      margin: 0;
      font-size: 18px;
      font-weight: 600;
    }
  }

  .patient-meta {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin: 16px 0 0;

    div {
      min-width: 0;
    }

    dt {
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }

    dd {
      margin: 5px 0 0;
      font-size: 12px;
      line-height: 1.6;
      overflow-wrap: anywhere;
    }

    .diagnosis {
      grid-column: 1 / -1;
    }
  }

  .items-heading {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;

    h3 {
      margin: 0;
      font-size: 14px;
      font-weight: 600;
    }

    span {
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  .execution-count {
    font-weight: 600;
    color: var(--el-color-primary);

    &.done {
      color: var(--el-color-success);
    }
  }

  .execution-footer {
    display: flex;
    flex: 0 0 auto;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    padding: 14px 16px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .operator {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 8px;
    align-items: center;
    font-size: 12px;
    color: var(--el-text-color-secondary);

    strong {
      color: var(--el-text-color-primary);
    }
  }

  .execution-remark {
    flex: 1;
    min-width: 160px;
  }

  .footer-buttons {
    display: flex;
    gap: 8px;
    margin-left: auto;
  }

  .record-list {
    padding: 16px;
  }

  .record-item {
    padding: 0 0 18px;
    margin-bottom: 18px;
    border-bottom: 1px solid var(--el-border-color-lighter);

    time,
    > span {
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }

    p {
      margin: 8px 0 6px;
      font-size: 13px;
    }

    ul {
      padding-left: 18px;
      margin: 12px 0 0;
      font-size: 12px;
      line-height: 1.8;
    }

    b {
      margin-left: 6px;
      color: var(--el-color-primary);
    }
  }

  .record-remark {
    color: var(--el-text-color-secondary);
    overflow-wrap: anywhere;
  }

  .feedback {
    text-align: center;
  }

  @media (width <= 1200px) {
    .execution-page {
      grid-template-rows: minmax(560px, 1fr) 240px;
      grid-template-columns: 240px minmax(0, 1fr);
      height: auto;
      min-height: 800px;
    }

    .execution-queue {
      grid-row: 1 / span 2;
    }

    .execution-main {
      min-height: 560px;
    }

    .execution-records {
      grid-column: 2;
    }
  }

  @media (width <= 720px) {
    .execution-page {
      grid-template-rows: 320px 650px 300px;
      grid-template-columns: minmax(0, 1fr);
      height: auto;
    }

    .execution-queue {
      grid-row: auto;
    }

    .execution-records {
      grid-column: 1;
    }

    .detail-body {
      padding: 12px;
    }

    .patient-summary {
      padding: 14px;
    }

    .patient-meta {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .panel-heading > span {
      max-width: 65%;
    }
  }
</style>
