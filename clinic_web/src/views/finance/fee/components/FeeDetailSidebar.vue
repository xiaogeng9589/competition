<template>
  <aside class="fee-detail-sidebar" aria-label="收费详情侧栏">
    <div class="detail-tabs" role="tablist" aria-label="收费信息">
      <button
        v-for="tab in tabs"
        :key="tab.key"
        type="button"
        role="tab"
        :aria-selected="activeTab === tab.key"
        :class="{ active: activeTab === tab.key }"
        @click="activeTab = tab.key"
        >{{ tab.label }}</button
      >
    </div>
    <ElScrollbar class="detail-scroll">
      <template v-if="activeTab === 'detail'">
        <WorkbenchSkeleton v-if="loading" variant="sidebar-kv" :rows="8" />
        <ElEmpty v-else-if="!detail" description="选择收费单查看详情" :image-size="48" />
        <template v-else>
          <h3>支付信息</h3>
          <dl class="payment-info">
            <div
              ><dt>开单时间</dt><dd>{{ date(groups.at(-1)?.created_at) }}</dd></div
            >
            <div
              ><dt>完成时间</dt><dd>{{ date(activeHistory?.settlement?.pay_time) }}</dd></div
            >
            <div
              ><dt>收费员</dt><dd>{{ activeHistory?.settlement?.operator || '—' }}</dd></div
            >
            <div
              ><dt>原价</dt><dd>{{ money(original) }}</dd></div
            >
            <div
              ><dt>费用减免</dt><dd>{{ money(discount) }}</dd></div
            >
            <div
              ><dt>应收金额</dt><dd>{{ money(payable) }}</dd></div
            >
            <div
              ><dt>实收金额</dt><dd>{{ money(paid) }}</dd></div
            >
            <div
              ><dt>已退金额</dt><dd>{{ money(refunded) }}</dd></div
            >
            <div
              ><dt>待收金额</dt><dd class="amount-emphasis">{{ money(unpaid) }}</dd></div
            >
            <div
              ><dt>收费方式</dt><dd>{{ activeHistory?.settlement?.pay_type || '—' }}</dd></div
            >
            <div
              ><dt>收费状态</dt
              ><dd>{{
                activeHistory?.status_text || (groups.length ? '待收款' : '暂无收费项目')
              }}</dd></div
            >
          </dl>
          <ElCollapse class="operation-log">
            <ElCollapseItem :title="`操作记录（${events.length}）`" name="events">
              <div v-for="(event, index) in events" :key="index" class="operation-item">
                <span>{{ event.label }}</span
                ><small>{{ date(event.time) }}</small>
              </div>
              <p v-if="!events.length" class="empty-hint">暂无操作记录</p>
            </ElCollapseItem>
          </ElCollapse>
        </template>
      </template>
      <template v-else>
        <div class="history-heading"
          ><span>就诊收费记录</span>
          <ElButton v-if="activeHistory" link type="primary" @click="emit('unpaid')"
            >返回待收</ElButton
          >
        </div>
        <WorkbenchSkeleton v-if="loading" variant="queue" :rows="4" />
        <div v-else-if="historyFailed" class="history-error"
          ><span>收费历史加载失败</span>
          <ElButton link type="primary" @click="emit('retry')">重新加载</ElButton>
        </div>
        <ElEmpty v-else-if="!history.length" description="暂无收费历史" :image-size="48" />
        <button
          v-for="item in history"
          :key="item.id"
          type="button"
          class="history-item"
          :class="{ selected: activeHistory?.id === item.id }"
          @click="emit('select', item.id)"
        >
          <span class="history-item-top"
            ><strong>{{ item.type }}</strong
            ><span>{{ item.status_text }}</span></span
          >
          <span class="history-item-time">{{ date(item.created_at) }}</span>
          <span class="history-item-bottom"
            ><span>{{ item.settlement?.pay_type || '—' }}</span>
            <b>¥{{ money(item.actual_amount) }}</b></span
          >
        </button>
      </template>
    </ElScrollbar>
  </aside>
</template>
<script setup lang="ts">
  import { computed } from 'vue'
  import type { FeeGroup, FeeHistoryItem, PatientFeeDetail } from '@/api/finance'
  import WorkbenchSkeleton from '@/components/business/WorkbenchSkeleton.vue'
  const props = defineProps<{
    loading?: boolean
    detail: PatientFeeDetail | null
    groups: FeeGroup[]
    history: FeeHistoryItem[]
    activeHistory: FeeHistoryItem | null
    historyFailed: boolean
  }>()
  const emit = defineEmits<{ select: [id: number]; unpaid: []; retry: [] }>()
  const activeTab = defineModel<string>('activeTab', { default: 'detail' })
  const tabs = [
    { key: 'detail', label: '账单汇总' },
    { key: 'history', label: '历次收费' }
  ]
  const sum = (key: 'amount' | 'discount' | 'actual_amount', statuses?: number[]) =>
    props.groups.reduce(
      (total, group) =>
        total +
        (!statuses || statuses.includes(group.status)
          ? Math.round(Number(group[key] || 0) * 100)
          : 0),
      0
    ) / 100
  const original = computed(() => sum('amount'))
  const discount = computed(() => sum('discount'))
  const payable = computed(() => sum('actual_amount'))
  const paid = computed(() => sum('actual_amount', [2]))
  const refunded = computed(() => sum('actual_amount', [4]))
  const unpaid = computed(() => sum('actual_amount', [1, 3]))
  const money = (value: string | number) => Number(value || 0).toFixed(2)
  const date = (value?: string) => value?.replace('T', ' ').slice(0, 16) || '—'
  const events = computed(() => [
    ...props.groups.map((group) => ({ label: `${group.type}开单`, time: group.created_at })),
    ...(props.activeHistory?.settlement
      ? [{ label: '完成收费', time: props.activeHistory.settlement.pay_time }]
      : [])
  ])
  const showHistory = () => {
    activeTab.value = 'history'
  }
  defineExpose({ showHistory })
</script>
<style scoped lang="scss">
  .fee-detail-sidebar {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    overflow: hidden;
    background: var(--el-bg-color);
  }

  .detail-tabs {
    display: flex;
    flex-shrink: 0;
    height: 48px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .detail-tabs button {
    position: relative;
    flex: 1;
    font-size: 13px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    outline: none;
  }

  .detail-tabs button.active {
    font-weight: 600;
    color: var(--el-color-primary);
  }

  .detail-tabs button.active::after {
    position: absolute;
    bottom: 0;
    left: calc(50% - 12px);
    width: 24px;
    height: 3px;
    content: '';
    background: var(--el-color-primary);
    border-radius: 2px 2px 0 0;
  }

  .detail-tabs button:focus-visible,
  .history-item:focus-visible {
    outline: 2px solid var(--el-color-primary);
    outline-offset: -2px;
  }

  .detail-scroll {
    flex: 1;
    min-height: 0;
  }

  :deep(.el-scrollbar__view) {
    padding: 14px;
  }

  h3 {
    margin: 0 0 12px;
    font-size: 13px;
    font-weight: 600;
  }

  .payment-info {
    margin: 0;
    font-size: 12px;
  }

  .payment-info > div {
    display: flex;
    gap: 8px;
    align-items: baseline;
    justify-content: space-between;
    padding: 8px 0;
  }

  dt {
    flex-shrink: 0;
    color: var(--el-text-color-secondary);
  }

  dd {
    margin: 0;
    color: var(--el-text-color-primary);
    text-align: right;
    overflow-wrap: anywhere;
  }

  .amount-emphasis {
    font-weight: 600;
    color: var(--el-color-warning);
  }

  .operation-log {
    margin-top: 12px;
  }

  .operation-log :deep(.el-collapse-item__header) {
    font-size: 12px;
  }

  .operation-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 8px 0;
  }

  .operation-item small,
  .empty-hint {
    color: var(--el-text-color-secondary);
  }

  .history-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
    font-size: 12px;
  }

  .history-item {
    display: block;
    width: 100%;
    padding: 12px;
    margin-bottom: 10px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 6px;
  }

  .history-item.selected,
  .history-item:hover {
    background: var(--el-color-primary-light-9);
    border-color: var(--el-color-primary-light-5);
  }

  .history-item-top,
  .history-item-bottom {
    display: flex;
    gap: 8px;
    justify-content: space-between;
    font-size: 12px;
  }

  .history-item-top > span {
    color: var(--el-text-color-secondary);
  }

  .history-item-time {
    display: block;
    margin: 8px 0 12px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .history-item-bottom b {
    font-size: 14px;
    font-weight: 500;
  }

  .history-error {
    display: flex;
    flex-direction: column;
    gap: 12px;
    align-items: center;
    padding: 24px 0;
    color: var(--el-text-color-secondary);
  }
</style>
