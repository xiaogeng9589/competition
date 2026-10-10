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
      <ElButton type="success" :icon="Plus" @click="emit('create')">收费</ElButton>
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
          ><ElButton link type="primary" class="filter-button">筛选</ElButton></template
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
        @click="selectPatient(item, true)"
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
      <div class="tools-title"
        ><span>小工具</span
        ><button :class="{ active: activeTab === 'history' }" @click="switchTab('history')"
          >收费历史</button
        ></div
      >
      <button :disabled="!selectedId" @click="emit('history')"
        ><ElIcon><Clock /></ElIcon>就诊收费历史<ElIcon><ArrowRight /></ElIcon
      ></button>
      <button @click="emit('settlements')"
        ><ElIcon><Tickets /></ElIcon>结算记录<ElIcon><ArrowRight /></ElIcon
      ></button>
      <button @click="refresh"
        ><ElIcon><Refresh /></ElIcon>刷新收费单<ElIcon><ArrowRight /></ElIcon
      ></button>
    </div>
  </div>
</template>
<script setup lang="ts">
  import { ref, onMounted, onUnmounted, onActivated, onDeactivated } from 'vue'
  import {
    Search,
    Plus,
    UserFilled,
    Clock,
    Tickets,
    Refresh,
    ArrowRight
  } from '@element-plus/icons-vue'
  import { fetchGetPatientFeeList, type PatientFeeSummary } from '@/api/finance'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import echo from '@/utils/echo'
  const props = defineProps<{ pauseRefresh?: boolean }>()
  const emit = defineEmits<{
    select: [patient: PatientFeeSummary | null]
    create: []
    history: []
    settlements: []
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
  const selectPatient = (item: PatientFeeSummary | null, openHistory = false) => {
    selectedId.value = item?.patient_id ?? null
    emit('select', item)
    if (openHistory && item && activeTab.value === 'history') emit('history')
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
  const focusPatient = (id: number) => {
    activeTab.value = 'pending'
    filterDate.value = today()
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
  }
  .search-bar {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 12px;
    min-height: 60px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .search-bar .el-input {
    min-width: 0;
  }
  .search-bar .el-button {
    margin: 0;
    padding: 0 12px;
  }
  .queue-tabs {
    display: flex;
    align-items: center;
    padding: 0 12px;
    gap: 18px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .queue-tabs > button {
    position: relative;
    padding: 12px 0;
    border: 0;
    background: transparent;
    cursor: pointer;
    white-space: nowrap;
    color: var(--el-text-color-regular);
  }
  .queue-tabs > button.active {
    color: var(--el-text-color-primary);
    font-weight: 600;
  }
  .queue-tabs > button.active::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: var(--el-color-primary);
  }
  .queue-tabs sup {
    margin-left: 2px;
    color: var(--el-color-danger);
    font-size: 10px;
  }
  .filter-button {
    margin-left: auto;
  }
  .filter-form {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
  }
  .filter-form :deep(.el-date-editor) {
    width: 100%;
  }
  .patient-items {
    flex: 1;
    min-height: 0;
  }
  .patient-card {
    display: flex;
    width: calc(100% - 16px);
    align-items: center;
    gap: 8px;
    margin: 3px 8px;
    min-height: 45px;
    padding: 0 10px;
    border: 0;
    border-radius: 6px;
    background: transparent;
    cursor: pointer;
    color: var(--el-text-color-primary);
    text-align: left;
    font-size: 13px;
  }
  .patient-card:hover {
    background: var(--el-fill-color-light);
  }
  .patient-card.active {
    background: var(--el-color-primary);
    color: var(--el-color-white);
  }
  .patient-avatar {
    padding: 3px;
    width: 20px;
    height: 20px;
    border-radius: 4px;
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
  }
  .patient-avatar.female {
    color: var(--el-color-danger);
    background: var(--el-color-danger-light-9);
  }
  .patient-name {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
  }
  .patient-time {
    font-size: 11px;
  }
  .patient-status {
    font-size: 12px;
    color: var(--el-color-primary);
  }
  .patient-card.active .patient-status {
    color: inherit;
  }
  .queue-tools {
    border-top: 1px solid var(--el-border-color-lighter);
    padding: 0 12px 10px;
  }
  .tools-title {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 12px 0 8px;
    font-size: 13px;
    font-weight: 600;
  }
  .tools-title > button {
    border: 0;
    padding: 0;
    background: transparent;
    cursor: pointer;
    font-size: 12px;
    color: var(--el-text-color-regular);
  }
  .tools-title > button.active {
    color: var(--el-color-primary);
  }
  .queue-tools > button {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    padding: 11px 0;
    border: 0;
    border-top: 1px solid var(--el-border-color-lighter);
    background: transparent;
    color: var(--el-text-color-regular);
    cursor: pointer;
    text-align: left;
  }
  .queue-tools > button .el-icon:last-child {
    margin-left: auto;
  }
  .queue-tools > button:disabled {
    opacity: 0.5;
    cursor: default;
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
