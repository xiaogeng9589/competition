<!-- 费用管理 - 左侧患者费用列表 -->
<template>
  <div class="patient-fee-list">
    <!-- 顶部搜索栏 -->
    <div class="search-bar">
      <ElInput
        v-model="searchName"
        placeholder="搜索患者"
        clearable
        style="flex: 1"
        @clear="handleManualRefresh"
        @keyup.enter="handleManualRefresh"
      >
        <template #prefix
          ><ElIcon><Search /></ElIcon
        ></template>
      </ElInput>
      <ElButton type="primary" @click="handleManualRefresh">搜索</ElButton>
    </div>
    <div class="search-bar">
      <ElSelect
        v-model="statusFilter"
        placeholder="状态"
        style="width: 100px"
        @change="handleManualRefresh"
      >
        <ElOption :label="statusOptionLabels.all" value="all" />
        <ElOption :label="statusOptionLabels.paid" value="paid" />
        <ElOption :label="statusOptionLabels.unpaid" value="unpaid" />
      </ElSelect>
      <ElDatePicker
        v-model="filterDate"
        type="date"
        placeholder="选择日期"
        value-format="YYYY-MM-DD"
        style="flex: 1"
        clearable
        @change="handleDateChange"
      />
    </div>
    <!-- 标签页 -->
    <div class="tab-bar app-tab-header">
      <div
        v-for="tab in tabItems"
        :key="tab.key"
        :class="['tab-item', { active: activeTab === tab.key }]"
        @click="switchTab(tab.key)"
      >
        {{ tab.label }}({{ tab.count }})
      </div>
    </div>
    <!-- 患者列表 -->
    <div class="patient-items" v-loading="loading">
      <ElEmpty v-if="!loading && list.length === 0" description="暂无费用记录" :image-size="60" />
      <div
        v-for="item in list"
        :key="item.patient_id"
        :class="['patient-card', { active: selectedId === item.patient_id }]"
        @click="selectPatient(item)"
      >
        <div class="patient-avatar">
          <ElAvatar :size="40" :icon="User" />
        </div>
        <div class="patient-info">
          <div class="info-top">
            <span class="patient-name">{{ item.patient_name }}</span>
            <ElTag :type="getStatusType(item)" size="small" effect="plain" class="status-tag">
              {{ getStatusText(item) }}
            </ElTag>
          </div>
          <div class="info-bottom">
            <span class="patient-time">{{ formatTime(item.latest_time) }}</span>
            <span class="patient-amount">¥{{ item.total_amount }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, onMounted, onUnmounted } from 'vue'
  import { Search, User } from '@element-plus/icons-vue'
  import { fetchGetPatientFeeList } from '@/api/finance'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import echo from '@/utils/echo'

  const props = defineProps<{
    pauseRefresh?: boolean
  }>()

  const emit = defineEmits<{ (e: 'select', patient: any): void }>()
  const workspaceStore = useWorkspaceStore()

  const loading = ref(false)
  const list = ref<any[]>([])
  const selectedId = ref<number | null>(null)
  const searchName = ref('')
  const activeTab = ref('charge')
  let listRequesting = false

  interface LoadListOptions {
    silent?: boolean
  }

  // 获取本地日期字符串（避免时区问题）
  const getTodayStr = () => {
    const now = new Date()
    const year = now.getFullYear()
    const month = String(now.getMonth() + 1).padStart(2, '0')
    const day = String(now.getDate()).padStart(2, '0')
    return `${year}-${month}-${day}`
  }
  const filterDate = ref<string | null>(getTodayStr()) // 默认今天
  const statusFilter = ref('all')
  const statusCounts = ref({ all: 0, paid: 0, unpaid: 0 })

  const statusOptionLabels = computed(() => {
    return {
      all: `全部(${statusCounts.value.all})`,
      paid: `已付款(${statusCounts.value.paid})`,
      unpaid: `待付款(${statusCounts.value.unpaid})`
    }
  })

  const tabCounts = ref({ retail: 0, charge: 0, refund: 0, repay: 0 })

  const tabItems = computed(() => [
    { key: 'retail', label: '零售', count: tabCounts.value.retail },
    { key: 'charge', label: '收费', count: tabCounts.value.charge },
    { key: 'refund', label: '退费', count: tabCounts.value.refund },
    { key: 'repay', label: '还款', count: tabCounts.value.repay }
  ])

  const handleDateChange = () => {
    loadList()
  }

  const handleManualRefresh = () => {
    loadList()
  }

  const switchTab = (key: string) => {
    activeTab.value = key
    selectedId.value = null
    loadList()
  }

  // 获取状态类型
  const getStatusType = (item: any): 'warning' | 'success' | 'danger' => {
    if (item.has_arrears) return 'danger'
    if (item.has_unpaid) return 'warning'
    return 'success'
  }

  // 获取状态文本
  const getStatusText = (item: any): string => {
    if (item.has_arrears) return '欠费'
    if (item.has_unpaid) return '待付款'
    return '已付款'
  }

  const padTime = (value: unknown) => String(value ?? 0).padStart(2, '0')

  const normalizeTime = (time: unknown): string => {
    if (!time) return ''
    if (typeof time === 'string') return time

    if (typeof time === 'number' || time instanceof Date) {
      const date = new Date(time)
      if (Number.isNaN(date.getTime())) return ''
      const year = date.getFullYear()
      const month = padTime(date.getMonth() + 1)
      const day = padTime(date.getDate())
      const hour = padTime(date.getHours())
      const minute = padTime(date.getMinutes())
      return `${year}-${month}-${day} ${hour}:${minute}`
    }

    if (typeof time === 'object') {
      const raw = time as Record<string, any>
      const candidate = raw.date ?? raw.formatted ?? raw.datetime ?? raw.value
      if (candidate) return normalizeTime(candidate)
      if (raw.year && raw.month && raw.day) {
        return `${raw.year}-${padTime(raw.month)}-${padTime(raw.day)} ${padTime(raw.hour)}:${padTime(raw.minute)}`
      }
    }

    return ''
  }

  // 格式化时间
  const formatTime = (time: unknown) => {
    return normalizeTime(time).replace('T', ' ').substring(5, 16)
  }

  const loadList = async (options: LoadListOptions = {}) => {
    if (listRequesting) return

    const silent = options.silent === true
    listRequesting = true
    if (!silent) loading.value = true
    try {
      const params: Record<string, any> = { tab: activeTab.value }

      // 日期筛选
      if (filterDate.value) {
        params.date = filterDate.value
      }

      // 状态筛选
      if (statusFilter.value !== 'all') {
        params.status_filter = statusFilter.value
      }

      if (searchName.value) params.patient_name = searchName.value
      const res: any = await fetchGetPatientFeeList(params, { showErrorMessage: !silent })
      if (res?.list !== undefined) {
        list.value = Array.isArray(res.list) ? res.list : []
        if (res.tabs) tabCounts.value = { ...tabCounts.value, ...res.tabs }
        if (res.status_counts) statusCounts.value = { ...statusCounts.value, ...res.status_counts }
      } else {
        list.value = Array.isArray(res) ? res : []
      }
      if (list.value.length > 0 && !selectedId.value) {
        selectPatient(list.value[0])
      }
    } catch (e) {
      if (silent) console.warn('静默刷新患者费用列表失败:', e)
      else console.error('获取患者费用列表失败:', e)
    } finally {
      listRequesting = false
      if (!silent) loading.value = false
    }
  }

  const selectPatient = (item: any) => {
    selectedId.value = item.patient_id
    emit('select', item)
  }

  const refresh = () => loadList()
  defineExpose({ refresh })

  // 实时更新定时器
  let refreshTimer: ReturnType<typeof setInterval> | null = null
  let registerRefreshTimer: ReturnType<typeof setTimeout> | null = null

  const queueSilentRefresh = () => {
    if (registerRefreshTimer) clearTimeout(registerRefreshTimer)
    registerRefreshTimer = setTimeout(() => {
      loadList({ silent: true })
      registerRefreshTimer = null
    }, 800)
  }

  const handleRegisterUpdate = (data: any) => {
    if (data?.action === 'completed' || data?.register?.status === 3) {
      queueSilentRefresh()
    }
  }

  const initWebSocket = () => {
    const clinicId = workspaceStore.current?.clinic_id
    if (!clinicId) return

    echo
      .private(`workspace.clinic.${clinicId}.registers`)
      .listen('.register.updated', handleRegisterUpdate)
  }

  const cleanupWebSocket = () => {
    const clinicId = workspaceStore.current?.clinic_id
    if (clinicId) echo.leave(`workspace.clinic.${clinicId}.registers`)
    if (registerRefreshTimer) {
      clearTimeout(registerRefreshTimer)
      registerRefreshTimer = null
    }
  }

  onMounted(() => {
    loadList()
    initWebSocket()
    // 每10秒自动刷新
    refreshTimer = setInterval(() => {
      if (!props.pauseRefresh) {
        loadList({ silent: true })
      }
    }, 10000)
  })

  onUnmounted(() => {
    cleanupWebSocket()
    if (refreshTimer) {
      clearInterval(refreshTimer)
      refreshTimer = null
    }
  })
</script>

<style scoped lang="scss">
  .patient-fee-list {
    height: 100%;
    display: flex;
    flex-direction: column;
    background: transparent;
    border-radius: var(--finance-card-radius, calc(var(--custom-radius) / 2 + 2px));
    overflow: hidden;

    .search-bar {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 12px;
      border-bottom: 1px solid var(--el-border-color-lighter);

      .btn-today {
        min-width: 56px;
        font-weight: 500;
      }
    }

    .tab-bar {
      display: flex;
      align-items: center;
      border-bottom: 1px solid var(--el-border-color-lighter);

      .tab-item {
        flex: 1;
        text-align: center;
        padding: 9px 0;
        font-size: 13px;
        cursor: pointer;
        color: var(--el-text-color-regular);
        border-bottom: 2px solid transparent;
        transition: all 0.2s;
        white-space: nowrap;

        &:hover {
          color: var(--el-color-primary);
        }
        &.active {
          color: var(--el-color-primary);
          border-bottom-color: var(--el-color-primary);
          font-weight: 500;
        }
      }
    }

    .patient-items {
      flex: 1;
      overflow-y: auto;
      padding: 4px 0;

      .patient-card {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 16px;
        cursor: pointer;
        transition: background 0.15s;
        border-left: 3px solid transparent;

        &:hover {
          background: var(--el-fill-color-light);
        }
        &.active {
          background: var(--el-color-primary-light-9);
          border-left-color: var(--el-color-primary);
        }

        .patient-avatar {
          flex-shrink: 0;

          :deep(.el-avatar) {
            background: var(--el-color-primary-light-7);
            color: var(--el-color-primary);
          }
        }

        .patient-info {
          flex: 1;
          min-width: 0;
          display: flex;
          flex-direction: column;
          gap: 4px;

          .info-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;

            .patient-name {
              font-size: 14px;
              font-weight: 500;
              color: var(--el-text-color-primary);
              overflow: hidden;
              text-overflow: ellipsis;
              white-space: nowrap;
            }

            .status-tag {
              flex-shrink: 0;
            }
          }

          .info-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;

            .patient-time {
              font-size: 12px;
              color: var(--el-text-color-secondary);
            }

            .patient-amount {
              font-size: 14px;
              font-weight: 600;
              color: var(--el-color-danger);
            }
          }
        }
      }
    }
  }
</style>
