<template>
  <div class="patient-fee-list">
    <div class="search-bar">
      <ElInput
        v-model="searchName"
        placeholder="搜索患者姓名"
        clearable
        aria-label="搜索收费单"
        @input="queueSearch"
      >
        <template #prefix
          ><ElIcon><Search /></ElIcon
        ></template>
      </ElInput>
      <ElButton type="primary" :icon="Plus" @click="emit('create')">收费</ElButton>
    </div>
    <div class="queue-tabs">
      <button
        v-for="tab in tabs"
        :key="tab.key"
        :class="{ active: activeTab === tab.key }"
        @click="switchTab(tab.key)"
        >{{ tab.label }}<sup>{{ counts[tab.key] || 0 }}</sup></button
      >
      <ElPopover trigger="click" width="240" placement="bottom-end">
        <template #reference
          ><ElButton link class="filter-button"
            >{{ filterDate === today() ? '今天' : filterDate || '全部' }} ▾</ElButton
          ></template
        >
        <div class="filter-form"
          ><span>按日期筛选</span
          ><ElDatePicker
            v-model="filterDate"
            type="date"
            value-format="YYYY-MM-DD"
            placeholder="选择日期"
            clearable
            @change="refresh"
          />
          <div class="filter-quick-actions">
            <ElButton link type="primary" @click="filterAll">全部</ElButton>
            <ElButton link type="primary" @click="filterToday">今天</ElButton>
          </div>
        </div>
      </ElPopover>
    </div>
    <ElScrollbar class="patient-items" v-loading="loading">
      <div v-if="failed" class="list-error"
        ><span>收费单加载失败</span
        ><ElButton link type="primary" @click="refresh">重新加载</ElButton></div
      >
      <ElEmpty v-else-if="!loading && !list.length" :description="emptyText" :image-size="52" />
      <div v-else class="patient-card-list">
        <button
          v-for="item in list"
          :key="item.patient_id"
          type="button"
          class="patient-card"
          :class="{ active: selectedId === item.patient_id }"
          @click="selectPatient(item)"
        >
          <span class="patient-card-head">
            <span class="patient-title">
              <strong class="patient-name">{{ item.patient_name }}</strong>
              <span class="patient-gender">{{ item.gender === 2 ? '女' : '男' }}</span>
            </span>
            <ElTag size="small" effect="light" :type="statusType(item)">
              {{ statusLabel(item) }}
            </ElTag>
          </span>
          <span v-if="cardMeta(item)" class="patient-card-meta">{{ cardMeta(item) }}</span>
          <span class="patient-card-foot">
            <span class="patient-amount" :class="{ 'is-paid': activeTab === 'history' }"
              >¥{{ money(item.total_amount) }}</span
            >
            <time class="patient-time">{{ formatCardTime(item.latest_time) }}</time>
          </span>
        </button>
      </div>
    </ElScrollbar>
    <div v-if="workspaceStore.permissions.includes('REPORT_REVENUE')" class="queue-tools">
      <button class="charge-dashboard" @click="emit('dashboard')"
        ><ElIcon><Tickets /></ElIcon>营收与收费看板<ElIcon><ArrowRight /></ElIcon
      ></button>
    </div>
  </div>
</template>
<script setup lang="ts">
  import { computed, ref, onMounted, onUnmounted, onActivated, onDeactivated } from 'vue'
  import { Search, Plus, Tickets, ArrowRight } from '@element-plus/icons-vue'
  import { fetchGetPatientFeeList, type PatientFeeSummary } from '@/api/finance'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import echo from '@/utils/echo'
  const props = defineProps<{ pauseRefresh?: boolean }>()
  const emit = defineEmits<{
    select: [patient: PatientFeeSummary | null, historyMode: boolean]
    create: []
    dashboard: []
  }>()
  const workspaceStore = useWorkspaceStore()
  const list = ref<PatientFeeSummary[]>([])
  const selectedId = ref<number | null>(null)
  const loading = ref(false)
  const failed = ref(false)
  const searchName = ref('')
  const activeTab = ref('pending')
  const counts = ref<Record<string, number>>({})
  const tabs = [
    { key: 'pending', label: '待收' },
    { key: 'held', label: '挂单' },
    { key: 'repay', label: '欠费' },
    { key: 'history', label: '已收' }
  ]
  const today = () => {
    const now = new Date()
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
  }
  const filterDate = ref<string | null>(null)
  const emptyText = computed(
    () =>
      ({
        pending: '当前没有待收费患者',
        held: '暂无挂单记录',
        repay: '暂无欠费患者',
        history: '暂无已收费记录'
      })[activeTab.value] || '暂无收费单'
  )
  const formatCardTime = (value: string) => {
    if (!value) return '--:--'
    const normalized = value.replace('T', ' ')
    return normalized.startsWith(today()) ? normalized.slice(11, 16) : normalized.slice(5, 16)
  }
  const cardMeta = (item: PatientFeeSummary) => {
    const parts: string[] = []
    if (item.doctor_name) parts.push(item.doctor_name)
    if (activeTab.value === 'history' && item.latest_pay_type) {
      parts.push(item.latest_pay_type)
    } else if (item.fee_types?.length) {
      parts.push(item.fee_types.join('/'))
    }
    if (item.item_count && item.item_count > 0) parts.push(`${item.item_count}项`)
    return parts.join(' · ')
  }
  const money = (value: number | string) => Number(value || 0).toFixed(2)
  const statusLabel = (item: PatientFeeSummary) =>
    activeTab.value === 'history'
      ? '已结'
      : item.has_arrears
        ? '欠费'
        : item.has_held
          ? '挂单'
          : '待收'
  const statusType = (item: PatientFeeSummary): 'success' | 'danger' | 'warning' | 'primary' =>
    activeTab.value === 'history'
      ? 'success'
      : item.has_arrears
        ? 'danger'
        : item.has_held
          ? 'warning'
          : 'primary'
  let requestId = 0
  let timer: ReturnType<typeof setInterval> | undefined
  let searchTimer: ReturnType<typeof setTimeout> | undefined
  let active = true
  let channel = ''
  const selectPatient = (item: PatientFeeSummary | null) => {
    selectedId.value = item?.patient_id ?? null
    emit('select', item, activeTab.value === 'history')
  }
  const loadList = async (silent = false) => {
    if (silent && (loading.value || failed.value || props.pauseRefresh || !active)) return
    const id = ++requestId
    if (!silent) loading.value = true
    try {
      const result = await fetchGetPatientFeeList(
        {
          tab: activeTab.value,
          date: filterDate.value || undefined,
          patient_name: searchName.value.trim() || undefined
        },
        { showErrorMessage: !silent }
      )
      if (id !== requestId) return
      list.value = result.list || []
      counts.value = result.tabs || {}
      failed.value = false
      selectPatient(
        list.value.find((item) => item.patient_id === selectedId.value) || list.value[0] || null
      )
    } catch {
      if (id === requestId && !silent) {
        list.value = []
        failed.value = true
        selectPatient(null)
      }
    } finally {
      if (id === requestId) loading.value = false
    }
  }
  const refresh = () => loadList()
  const filterToday = () => {
    filterDate.value = today()
    refresh()
  }
  const filterAll = () => {
    filterDate.value = null
    refresh()
  }
  const focusPatient = (id: number, history = false) => {
    activeTab.value = history ? 'history' : 'pending'
    filterDate.value = null
    searchName.value = ''
    selectedId.value = id
    return refresh()
  }
  const switchTab = (key: string) => {
    activeTab.value = key
    selectPatient(null)
    refresh()
  }
  const queueSearch = () => {
    if (searchTimer) clearTimeout(searchTimer)
    searchTimer = setTimeout(refresh, 300)
  }
  const registerUpdated = (data: { action?: string; register?: { status?: number } }) => {
    if (data.action === 'completed' || data.register?.status === 3) loadList(true)
  }
  onMounted(() => {
    refresh()
    timer = setInterval(() => loadList(true), 10000)
    const clinicId = workspaceStore.current?.clinic_id
    if (clinicId) {
      channel = `workspace.clinic.${clinicId}.registers`
      echo.private(channel).listen('.register.updated', registerUpdated)
    }
  })
  onActivated(() => {
    active = true
  })
  onDeactivated(() => {
    active = false
  })
  onUnmounted(() => {
    ++requestId
    if (timer) clearInterval(timer)
    if (searchTimer) clearTimeout(searchTimer)
    if (channel) echo.private(channel).stopListening('.register.updated', registerUpdated)
  })
  defineExpose({ refresh, focusPatient })
</script>
<style scoped lang="scss">
  .patient-fee-list {
    display: flex;
    flex-direction: column;
    height: 100%;
    min-height: 0;
    background: var(--el-bg-color);
  }

  .search-bar {
    display: flex;
    gap: 8px;
    align-items: center;
    min-height: 56px;
    padding: 12px;
  }

  .search-bar .el-input {
    min-width: 0;
  }

  .search-bar .el-button {
    padding: 0 12px;
    margin: 0;
  }

  .queue-tabs {
    display: flex;
    gap: 8px;
    align-items: center;
    padding: 0 12px 6px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .queue-tabs > button {
    position: relative;
    padding: 4px 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    white-space: nowrap;
    cursor: pointer;
    background: transparent;
    border: 0;
    outline: none;
  }

  .queue-tabs > button.active {
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .queue-tabs sup {
    margin-left: 1px;
    font-size: 10px;
  }

  .filter-button {
    max-width: 80px;
    margin-left: auto;
    overflow: hidden;
    font-size: 11px;
  }

  .filter-form {
    display: flex;
    flex-direction: column;
    gap: 10px;
    align-items: flex-start;
  }

  .filter-quick-actions {
    display: flex;
    gap: 12px;
    align-items: center;
  }

  .filter-form :deep(.el-date-editor) {
    width: 100%;
  }

  .patient-items {
    flex: 1;
    min-height: 0;
  }

  .patient-card-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 8px 10px 12px;
  }

  .patient-card {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 8px;
    width: 100%;
    padding: 12px 12px 11px;
    overflow: hidden;
    font-size: 13px;
    color: var(--el-text-color-primary);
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
        animation: fee-water-a 8.3s ease-in-out infinite alternate;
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
        animation: fee-water-b 11.7s ease-in-out infinite alternate-reverse;
      }

      .patient-name,
      .patient-amount {
        color: #fff;
      }

      .patient-gender,
      .patient-time {
        color: rgb(255 255 255 / 86%);
      }

      :deep(.el-tag) {
        color: #fff;
        background: rgb(255 255 255 / 18%);
        border-color: rgb(255 255 255 / 40%);
      }
    }
  }

  @keyframes fee-water-a {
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

  @keyframes fee-water-b {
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
    .patient-card.active::before,
    .patient-card.active::after {
      animation: none;
    }
  }

  .patient-card-head,
  .patient-card-foot {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
  }

  .patient-title {
    display: flex;
    gap: 6px;
    align-items: baseline;
    min-width: 0;
  }

  .patient-name {
    min-width: 0;
    overflow: hidden;
    font-size: 14px;
    font-weight: 600;
    color: var(--el-text-color-primary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .patient-gender {
    flex-shrink: 0;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .patient-card-meta {
    overflow: hidden;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .patient-amount {
    font-size: 13px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-color-warning);
  }

  .patient-amount.is-paid {
    color: var(--el-color-success);
  }

  .patient-time {
    font-size: 11px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  .queue-tools button:focus-visible {
    outline: 2px solid var(--el-color-primary);
    outline-offset: -2px;
  }

  .queue-tools {
    padding: 10px 12px 12px;
  }

  .queue-tools > button {
    display: flex;
    gap: 8px;
    align-items: center;
    width: 100%;
    padding: 11px 12px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 6px;
  }

  .queue-tools > button .el-icon:last-child {
    margin-left: auto;
  }

  .queue-tools > button.active {
    color: var(--el-color-primary);
  }

  .queue-tools > button.charge-dashboard {
    color: var(--el-color-warning-dark-2);
    background: var(--el-color-warning-light-9);
  }

  .list-error {
    display: flex;
    flex-direction: column;
    gap: 12px;
    align-items: center;
    padding: 40px 12px;
    color: var(--el-text-color-secondary);
  }
</style>
