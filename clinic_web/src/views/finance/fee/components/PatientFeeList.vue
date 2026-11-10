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
      <ElPopover trigger="click" width="230" placement="bottom-end">
        <template #reference
          ><ElButton link class="filter-button"
            >{{ filterDate === today() ? '今天' : filterDate || '全部' }} ▾</ElButton
          ></template
        >
        <div class="filter-form"
          ><span>收费日期</span
          ><ElDatePicker
            v-model="filterDate"
            type="date"
            value-format="YYYY-MM-DD"
            placeholder="全部日期"
            clearable
            @change="refresh"
          /><ElButton link type="primary" @click="filterToday">今天</ElButton></div
        >
      </ElPopover>
    </div>
    <ElScrollbar class="patient-items" v-loading="loading">
      <div v-if="failed" class="list-error"
        ><span>收费单加载失败</span
        ><ElButton link type="primary" @click="refresh">重新加载</ElButton></div
      >
      <ElEmpty v-else-if="!loading && !list.length" description="暂无收费单" :image-size="52" />
      <button
        v-for="item in list"
        :key="item.patient_id"
        class="patient-card"
        :class="{ active: selectedId === item.patient_id }"
        @click="selectPatient(item)"
      >
        <ElIcon class="patient-avatar" :class="{ female: item.gender === 2 }"><UserFilled /></ElIcon
        ><span class="patient-name">{{ item.patient_name }}</span
        ><span class="patient-time">{{ time(item.latest_time) }}</span
        ><span class="patient-status">{{
          activeTab === 'history'
            ? '历史'
            : item.has_arrears
              ? '欠费'
              : item.has_held
                ? '挂单'
                : '待收'
        }}</span>
      </button>
    </ElScrollbar>
    <div class="queue-tools">
      <button
        :class="{ active: activeTab === 'history' }"
        @click="switchTab(activeTab === 'history' ? 'pending' : 'history')"
      >
        <ElIcon><Clock /></ElIcon>{{ activeTab === 'history' ? '返回待收' : '收费历史'
        }}<ElIcon><ArrowRight /></ElIcon>
      </button>
      <button
        v-if="workspaceStore.permissions.includes('REPORT_REVENUE')"
        class="charge-dashboard"
        @click="emit('dashboard')"
        ><ElIcon><Tickets /></ElIcon>收费看板<ElIcon><ArrowRight /></ElIcon
      ></button>
    </div>
  </div>
</template>
<script setup lang="ts">
  import { ref, onMounted, onUnmounted, onActivated, onDeactivated } from 'vue'
  import { Search, Plus, UserFilled, Clock, Tickets, ArrowRight } from '@element-plus/icons-vue'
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
    { key: 'repay', label: '欠费' }
  ]
  const today = () => {
    const now = new Date()
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
  }
  const filterDate = ref<string | null>(today())
  const time = (value: string) => value?.replace('T', ' ').slice(11, 16) || '--:--'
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
  const focusPatient = (id: number, history = false) => {
    activeTab.value = history ? 'history' : 'pending'
    filterDate.value = history ? null : today()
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
    gap: 12px;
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

  .filter-form :deep(.el-date-editor) {
    width: 100%;
  }

  .patient-items {
    flex: 1;
    min-height: 0;
  }

  .patient-card {
    display: grid;
    grid-template-columns: 22px minmax(0, 1fr) auto;
    gap: 8px;
    align-items: center;
    width: 100%;
    min-height: 80px;
    padding: 16px 14px;
    font-size: 13px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-left: 3px solid transparent;
  }

  .patient-card:hover {
    background: var(--el-fill-color-light);
  }

  .patient-card.active {
    background: var(--el-color-primary-light-9);
    border-left-color: var(--el-color-primary);
  }

  .patient-card:focus-visible,
  .queue-tools button:focus-visible {
    outline: 2px solid var(--el-color-primary);
    outline-offset: -2px;
  }

  .patient-avatar {
    width: 21px;
    height: 21px;
    padding: 3px;
    color: var(--el-color-primary-light-3);
    background: var(--el-color-primary-light-9);
    border-radius: 4px;
  }

  .patient-avatar.female {
    color: var(--el-color-danger);
    background: var(--el-color-danger-light-9);
  }

  .patient-name {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .patient-card.active .patient-name {
    font-weight: 600;
  }

  .patient-time {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .patient-status {
    grid-column: 2 / 4;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    text-align: right;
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
