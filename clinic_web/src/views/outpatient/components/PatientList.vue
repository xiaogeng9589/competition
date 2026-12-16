<!-- 左侧患者列表组件 -->
<template>
  <div class="patient-list-container art-card-xs">
    <!-- 顶部搜索和快速接诊 -->
    <div class="header-section">
      <div class="header-row">
        <ElInput
          ref="searchInputRef"
          v-model="searchKeyword"
          :placeholder="searchPlaceholder"
          :aria-label="searchPlaceholder"
          :title="searchKeyword ? undefined : searchPlaceholder"
          size="default"
          clearable
          class="search-input"
          :class="{ 'has-scrolling-placeholder': !searchKeyword && placeholderOverflow > 0 }"
        >
          <template #prefix>
            <span
              class="search-placeholder"
              aria-hidden="true"
              :style="{
                width: `${searchInputWidth}px`,
                '--placeholder-shift': `-${placeholderOverflow}px`
              }"
            >
              <span ref="searchPlaceholderRef" class="search-placeholder-text">
                {{ searchPlaceholder }}
              </span>
            </span>
            <ElIcon><Search /></ElIcon>
          </template>
        </ElInput>
        <ElButton type="primary" class="quick-btn" @click="emit('quick-register')">
          {{ $t('menus.outpatient.quickRegister') }}
        </ElButton>
      </div>

      <div class="date-filter-row">
        <div
          class="scope-switch"
          role="tablist"
          :aria-label="$t('menus.outpatient.dateRange.label')"
        >
          <button
            type="button"
            role="tab"
            :aria-selected="isTodayFilter"
            class="scope-tab"
            :class="{ active: isTodayFilter }"
            @click="selectTodayFilter"
          >
            {{ $t('menus.outpatient.dateRange.today') }}
          </button>
          <button
            type="button"
            role="tab"
            :aria-selected="dateFilterMode === 'all'"
            class="scope-tab"
            :class="{ active: dateFilterMode === 'all' }"
            @click="selectAllFilter"
          >
            {{ $t('menus.outpatient.dateRange.all') }}
          </button>
        </div>

        <ElDatePicker
          v-model="selectedVisitDate"
          type="date"
          value-format="YYYY-MM-DD"
          format="MM-DD"
          :placeholder="$t('menus.outpatient.dateRange.pickDate')"
          :clearable="false"
          :editable="false"
          :disabled-date="disabledVisitDate"
          teleported
          popper-class="outpatient-date-picker-popper"
          class="date-filter-picker"
          :class="{ 'is-custom-date': isCustomDateFilter }"
          @change="handleFilterDateChange"
        />
      </div>
    </div>

    <!-- 患者列表 -->
    <ElScrollbar
      class="patient-items app-scrollbar"
      v-loading="loading && !selectedPatient?.isDraft"
      view-style="display: block"
    >
      <ElEmpty
        v-if="filteredPatients.length === 0"
        :description="$t('menus.outpatient.empty')"
        :image-size="60"
      />

      <div
        v-for="patient in filteredPatients"
        :key="patient.registerId"
        :class="[
          'patient-card',
          {
            active: isSamePatientSelection(selectedPatient, patient),
            draft: patient.isDraft
          }
        ]"
        @click="selectPatient(patient)"
        @mouseenter="handlePatientHover(patient)"
      >
        <div class="patient-icon">
          <ElIcon :size="20"><User /></ElIcon>
        </div>
        <div class="card-main">
          <span class="patient-name">{{ patient.name }}</span>
        </div>
        <div class="card-meta">
          <span v-if="!patient.isDraft" class="visit-label">
            {{ getPatientVisitLabel(patient) }}
          </span>
          <span :class="['status-text', patient.isDraft ? '' : getStatusClass(patient.rawStatus)]">
            {{ patient.isDraft ? '草稿' : getStatusText(patient.rawStatus) }}
          </span>
        </div>
      </div>

      <div v-if="filteredPatients.length > 0" class="list-footer">
        {{ $t('menus.outpatient.noMore') }}
      </div>
    </ElScrollbar>

    <!-- 小工具组 -->
    <div class="widget-section" @click.stop>
      <div class="widget-header">小工具</div>
      <div class="widget-list">
        <div class="widget-item" @click="callBoardRef?.open()">
          <ArtSvgIcon
            icon="ri:megaphone-line"
            class="widget-icon"
            style="color: var(--el-color-primary)"
          />
          <div class="widget-info">
            <span class="widget-title">叫号助手</span>
            <span class="widget-desc">排队叫号管理</span>
          </div>
          <ElIcon class="widget-arrow"><ArrowRight /></ElIcon>
        </div>
      </div>
    </div>

    <!-- 叫号看板弹窗 -->
    <CallBoard ref="callBoardRef" @call-success="refreshList" />
  </div>
</template>

<script setup lang="ts">
  import { Search, User, ArrowRight } from '@element-plus/icons-vue'
  import { ElMessage, type InputInstance } from 'element-plus'
  import { useElementSize } from '@vueuse/core'
  import { fetchSearchRegisters } from '@/api/register'
  import echo from '@/utils/echo'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { useI18n } from 'vue-i18n'
  import CallBoard from './CallBoard.vue'

  const emit = defineEmits([
    'select-patient',
    'preload-patient',
    'patient-presence-change',
    'quick-register'
  ])
  const workspaceStore = useWorkspaceStore()

  const { t } = useI18n()

  const searchKeyword = ref('')
  const searchInputRef = ref<InputInstance>()
  const searchPlaceholderRef = ref<HTMLElement>()
  const searchPlaceholder = computed(() => t('menus.outpatient.search.placeholder'))
  const { width: searchInputWidth } = useElementSize(computed(() => searchInputRef.value?.input))
  const { width: searchPlaceholderWidth } = useElementSize(searchPlaceholderRef)
  const placeholderOverflow = computed(() =>
    searchInputWidth.value > 0
      ? Math.max(0, searchPlaceholderWidth.value - searchInputWidth.value)
      : 0
  )
  const selectedPatient = ref<any>(null)
  const loading = ref(false)
  const patientList = ref<any[]>([])
  const dateFilterMode = ref<'date' | 'all'>('date')
  const selectedVisitDate = ref(formatDate(new Date()))
  const wsConnected = ref(false)
  const callBoardRef = ref<InstanceType<typeof CallBoard> | null>(null)
  let fetchSeq = 0

  const anonymousDraftRegisterId = 'anonymous-draft'

  // 格式化日期为 YYYY-MM-DD
  function formatDate(date: Date): string {
    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    return `${year}-${month}-${day}`
  }

  const todayDateKey = computed(() => formatDate(new Date()))
  const isTodayFilter = computed(
    () => dateFilterMode.value === 'date' && selectedVisitDate.value === todayDateKey.value
  )
  const isCustomDateFilter = computed(
    () =>
      dateFilterMode.value === 'date' &&
      Boolean(selectedVisitDate.value) &&
      selectedVisitDate.value !== todayDateKey.value
  )

  const disabledVisitDate = (date: Date) => {
    const target = new Date(date)
    target.setHours(0, 0, 0, 0)

    const today = new Date()
    today.setHours(0, 0, 0, 0)

    return target.getTime() > today.getTime()
  }

  // 获取筛选日期范围（全部模式返回 null）
  const getSelectedDateRange = () => {
    if (dateFilterMode.value === 'all') return null
    const date = selectedVisitDate.value || todayDateKey.value
    return { startDate: date, endDate: date }
  }

  const getDateKey = (value?: string) => {
    if (!value) return ''

    const textDate = String(value).slice(0, 10).replace(/\//g, '-')
    if (/^\d{4}-\d{2}-\d{2}$/.test(textDate)) return textDate

    const date = new Date(value)
    return Number.isNaN(date.getTime()) ? '' : formatDate(date)
  }

  const isSelectedDateRegister = (register: any) => {
    const range = getSelectedDateRange()
    if (!range) return true
    return getDateKey(register.visit_date || register.register_time) === range.startDate
  }

  const getPatientSelectionKey = (patient: any) => {
    if (!patient) return ''
    if (patient.registerId !== undefined && patient.registerId !== null) {
      return `register:${String(patient.registerId)}`
    }
    if (patient.id !== undefined && patient.id !== null) {
      return `patient:${String(patient.id)}`
    }
    return ''
  }

  const isSamePatientSelection = (first: any, second: any) => {
    const firstKey = getPatientSelectionKey(first)
    const secondKey = getPatientSelectionKey(second)
    return Boolean(firstKey && secondKey && firstKey === secondKey)
  }

  const selectFirstVisiblePatient = () => {
    const firstPatient = filteredPatients.value[0]
    if (firstPatient) {
      selectPatient(firstPatient)
      return true
    }

    selectedPatient.value = null
    emit('select-patient', null)
    return false
  }

  // 获取患者列表
  const createAnonymousDraft = () => ({
    id: null,
    registerId: anonymousDraftRegisterId,
    name: '匿名患者',
    gender: 0,
    age: '--',
    phone: '',
    queueNo: '',
    fee: 0,
    registerTime: new Date().toISOString(),
    visitDate: formatDate(new Date()),
    department: '',
    doctor: '',
    deptId: null,
    doctorId: null,
    diagnosisOrderNos: [],
    rawStatus: 1,
    rawData: null,
    isDraft: true
  })

  // 接诊草稿独立于挂号数据，列表刷新和筛选不会移除它。
  const anonymousDraft = ref(createAnonymousDraft())

  const getDiagnosisOrderNos = (register: any) => {
    const visitRecords = register.visit_records || register.visitRecords || []
    const visits = Array.isArray(visitRecords) ? visitRecords : [visitRecords]

    return visits
      .flatMap((visit: any) => visit?.diagnosis_orders || visit?.diagnosisOrders || [])
      .map((order: any) => String(order.id || ''))
      .filter(Boolean)
  }

  const fetchTodayPatients = async (options: { force?: boolean } = {}) => {
    if (loading.value && !options.force) return

    const currentSeq = ++fetchSeq
    loading.value = true
    try {
      const range = getSelectedDateRange()
      const params: any = {
        size: 100
      }
      if (range) {
        params.start_date = range.startDate
        params.end_date = range.endDate
      }

      const response: any = await fetchSearchRegisters(params)
      if (currentSeq !== fetchSeq) return
      const registerList = response?.list || []

      patientList.value = registerList.map((register: any) => ({
        id: register.patient.id,
        registerId: register.id,
        name: register.patient.name,
        gender: register.patient.gender,
        age: register.patient.real_time_age ?? register.patient.age ?? '--',
        phone: register.patient.phone,
        queueNo: register.queue_no,
        fee: register.fee,
        registerTime: register.register_time,
        visitTime: register.visit_time,
        timePeriod: register.time_period,
        visitDate: register.visit_date,
        department: register.department?.name || '',
        doctor: register.doctor?.real_name || '',
        deptId: register.dept_id,
        doctorId: register.doctor_id,
        diagnosisOrderNos: getDiagnosisOrderNos(register),
        rawStatus: register.status,
        rawData: register
      }))

      const visiblePatients = filteredPatients.value
      const selectedStillVisible = visiblePatients.some((patient) =>
        isSamePatientSelection(patient, selectedPatient.value)
      )

      if (visiblePatients.length > 0 && !selectedStillVisible) {
        selectPatient(visiblePatients[0])
      } else if (visiblePatients.length === 0 && selectedPatient.value) {
        selectedPatient.value = null
        emit('select-patient', null)
      }
    } catch (error: any) {
      if (currentSeq !== fetchSeq) return
      console.error('获取患者列表失败:', error)
      if (!patientList.value.length) {
        ElMessage.error(error.message || t('menus.outpatient.fetchFailed'))
      }
    } finally {
      if (currentSeq === fetchSeq) {
        loading.value = false
      }
    }
  }

  // 过滤患者列表
  const filteredPatients = computed(() => {
    let list = patientList.value.filter((p) => p.rawStatus !== 4)

    // Only search by patient name, phone and diagnosis order number
    const keyword = searchKeyword.value.trim()
    if (keyword) {
      list = list.filter(
        (p) =>
          p.name.includes(keyword) ||
          p.phone?.includes(keyword) ||
          p.diagnosisOrderNos?.some((no: string) => no.includes(keyword))
      )
    }

    return [anonymousDraft.value, ...list]
  })

  const selectPatient = (patient: any) => {
    selectedPatient.value = patient
    emit('select-patient', patient?.isDraft ? null : patient)
  }

  watch(
    filteredPatients,
    (patients) => {
      const hasVisiblePatients = patients.length > 0
      emit('patient-presence-change', hasVisiblePatients)

      if (!hasVisiblePatients) {
        if (selectedPatient.value) {
          selectedPatient.value = null
          emit('select-patient', null)
        }
        return
      }

      const selectedStillVisible = patients.some((patient) =>
        isSamePatientSelection(patient, selectedPatient.value)
      )
      if (!selectedStillVisible) {
        selectPatient(patients[0])
      }
    },
    { immediate: true }
  )

  // 鼠标悬停预加载
  let hoverTimer: ReturnType<typeof setTimeout> | null = null
  const handlePatientHover = (patient: any) => {
    if (patient?.isDraft) return

    // 清除之前的定时器
    if (hoverTimer) {
      clearTimeout(hoverTimer)
    }
    // 延迟 150ms 触发预加载，避免快速滑过时触发
    hoverTimer = setTimeout(() => {
      emit('preload-patient', patient)
    }, 150)
  }

  // 格式化就诊时间
  const formatVisitTime = (dateStr: string) => {
    if (!dateStr) return ''
    const date = new Date(dateStr)
    if (Number.isNaN(date.getTime())) return ''
    const today = new Date()
    const isToday = date.toDateString() === today.toDateString()

    const hours = String(date.getHours()).padStart(2, '0')
    const minutes = String(date.getMinutes()).padStart(2, '0')
    const time = `${hours}:${minutes}`

    if (isToday) return `${t('menus.outpatient.dateRange.today')} ${time}`
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    return `${month}-${day} ${time}`
  }

  const getPatientVisitLabel = (patient: any) => {
    if (dateFilterMode.value === 'all') {
      const visitDateKey = getDateKey(patient.visitDate || patient.registerTime)
      if (visitDateKey && visitDateKey !== todayDateKey.value) {
        const currentYear = todayDateKey.value.slice(0, 4)
        return visitDateKey.startsWith(`${currentYear}-`) ? visitDateKey.slice(5) : visitDateKey
      }
    }

    const period = {
      am: t('registerWorkbench.period.am'),
      pm: t('registerWorkbench.period.pm'),
      night: t('registerWorkbench.period.night')
    }[patient.timePeriod as 'am' | 'pm' | 'night']
    const visitTime = String(patient.visitTime || '').match(/^\d{1,2}:\d{2}/)?.[0]
    if (visitTime) {
      return [period, visitTime].filter(Boolean).join(' ')
    }
    return period || formatVisitTime(patient.registerTime) || '--'
  }

  const getStatusText = (status: number) => {
    const map: Record<number, string> = {
      1: t('menus.outpatient.status.waiting'),
      2: t('menus.outpatient.status.inProgress'),
      3: t('menus.outpatient.status.completed'),
      4: t('menus.outpatient.status.cancelled'),
      5: t('menus.outpatient.status.pendingExam')
    }
    return map[status] || t('menus.outpatient.status.waiting')
  }

  const getStatusClass = (status: number) => {
    const map: Record<number, string> = {
      1: 'waiting',
      2: 'in-progress',
      3: 'completed',
      4: 'cancelled',
      5: 'pending-exam'
    }
    return map[status] || ''
  }

  // WebSocket
  const handleRegisterUpdate = (data: any) => {
    const { action, register } = data

    if (!isSelectedDateRegister(register)) {
      const index = patientList.value.findIndex((p) =>
        isSamePatientSelection(p, { registerId: register.id })
      )
      if (index !== -1) {
        const wasSelected = isSamePatientSelection(selectedPatient.value, {
          registerId: register.id
        })
        patientList.value.splice(index, 1)

        if (wasSelected) {
          selectFirstVisiblePatient()
        }
      }
      return
    }

    const newPatient = {
      id: register.patient.id,
      registerId: register.id,
      name: register.patient.name,
      gender: register.patient.gender,
      age: register.patient.real_time_age ?? register.patient.age ?? '--',
      phone: register.patient.phone,
      queueNo: register.queue_no,
      registerTime: register.register_time,
      visitTime: register.visit_time,
      timePeriod: register.time_period,
      visitDate: register.visit_date,
      department: register.department?.name || '',
      doctor: register.doctor?.real_name || '',
      deptId: register.dept_id,
      doctorId: register.doctor_id,
      diagnosisOrderNos: getDiagnosisOrderNos(register),
      rawStatus: register.status,
      rawData: register
    }

    if (action === 'created') {
      // 去重：检查是否已存在相同挂号记录
      const exists = patientList.value.some((p) => isSamePatientSelection(p, newPatient))
      if (!exists) {
        patientList.value.unshift(newPatient)
        if (!selectedPatient.value) {
          selectFirstVisiblePatient()
        }
        ElMessage.success(t('menus.outpatient.newRegister', { name: newPatient.name }))
      }
    } else {
      const index = patientList.value.findIndex((p) => isSamePatientSelection(p, newPatient))
      if (index !== -1) {
        patientList.value[index] = newPatient

        // 如果取消的是当前选中的患者，自动切换到列表中第一个可见患者
        if (isSamePatientSelection(selectedPatient.value, newPatient)) {
          if (newPatient.rawStatus === 4) {
            // 已取消，切换选中到下一个可见患者
            const nextPatient = filteredPatients.value.find(
              (p) => !isSamePatientSelection(p, newPatient)
            )
            if (nextPatient) {
              selectPatient(nextPatient)
            } else {
              selectedPatient.value = null
              emit('select-patient', null)
            }
            ElMessage.info(t('menus.outpatient.registerCancelled', { name: newPatient.name }))
          } else {
            selectPatient(newPatient)
          }
        }
      }
    }
  }

  const initWebSocket = () => {
    const clinicId = workspaceStore.current?.clinic_id
    if (!clinicId) return
    echo
      .private(`workspace.clinic.${clinicId}.registers`)
      .listen('.register.updated', handleRegisterUpdate)
    echo.connector.pusher.connection.bind('connected', () => {
      wsConnected.value = true
    })
  }

  const cleanupWebSocket = () => {
    const clinicId = workspaceStore.current?.clinic_id
    if (clinicId) echo.leave(`workspace.clinic.${clinicId}.registers`)
  }

  const selectTodayFilter = () => {
    if (isTodayFilter.value) return
    dateFilterMode.value = 'date'
    selectedVisitDate.value = todayDateKey.value
    void fetchTodayPatients({ force: true })
  }

  const selectAllFilter = () => {
    if (dateFilterMode.value === 'all') return
    dateFilterMode.value = 'all'
    selectedVisitDate.value = ''
    void fetchTodayPatients({ force: true })
  }

  const handleFilterDateChange = (val: string | null) => {
    if (!val) {
      selectAllFilter()
      return
    }
    dateFilterMode.value = 'date'
    selectedVisitDate.value = val
    void fetchTodayPatients({ force: true })
  }

  const showAnonymousDraft = () => {
    searchKeyword.value = ''
    dateFilterMode.value = 'date'
    selectedVisitDate.value = todayDateKey.value
    selectPatient(anonymousDraft.value)
    // 立即打开空白接诊表单，挂号查询在后台完成。
    void fetchTodayPatients({ force: true })
  }

  const updateDraft = (patient: any) => {
    const draft = anonymousDraft.value

    Object.assign(draft, {
      name: patient?.name || draft.name,
      gender: patient?.gender ?? draft.gender,
      age: patient?.age ?? draft.age,
      phone: patient?.phone || draft.phone
    })
    selectedPatient.value = draft
  }

  const upgradeAnonymousDraft = (patient: any) => {
    const realPatient = {
      ...patient,
      id: patient.id || patient.patient_id || patient.patientId,
      registerId: patient.registerId || patient.register_id,
      diagnosisOrderNos: patient.diagnosisOrderNos || [],
      rawStatus: patient.rawStatus ?? 2,
      isDraft: false
    }

    const existingIndex = patientList.value.findIndex((item) =>
      isSamePatientSelection(item, realPatient)
    )
    if (existingIndex === -1) {
      patientList.value.unshift(realPatient)
    } else {
      patientList.value[existingIndex] = realPatient
    }
    anonymousDraft.value = createAnonymousDraft()

    selectPatient(realPatient)
    refreshList(realPatient)
  }

  onMounted(() => {
    fetchTodayPatients()
    initWebSocket()
  })

  onUnmounted(() => {
    cleanupWebSocket()
  })

  const refreshList = (selectAfterRefresh?: any) => {
    fetchTodayPatients().then(() => {
      if (selectAfterRefresh) {
        const match = patientList.value.find((p) => isSamePatientSelection(p, selectAfterRefresh))
        if (match) {
          selectPatient(match)
          return
        }
      }

      if (filteredPatients.value.length > 0 && !selectedPatient.value) {
        selectFirstVisiblePatient()
      }
    })
  }

  const clearSelection = () => {
    selectFirstVisiblePatient()
  }

  const removeAnonymousDraft = () => {
    // 删除当前草稿内容后，仍保留一个新的空白接诊入口。
    anonymousDraft.value = createAnonymousDraft()
    selectPatient(anonymousDraft.value)
  }

  defineExpose({
    refreshList,
    showAnonymousDraft,
    updateDraft,
    upgradeAnonymousDraft,
    clearSelection,
    removeAnonymousDraft
  })
</script>

<style scoped lang="scss">
  .patient-list-container {
    height: 100%;
    display: flex;
    flex-direction: column;
    overflow: hidden;

    .header-section {
      position: relative;
      z-index: 2;
      padding: 16px;
      // border-bottom: 1px solid var(--el-border-color-light);

      .header-row {
        display: flex;
        gap: 8px;

        .search-input {
          flex: 1;
          min-width: 0;

          :deep(.el-input__wrapper) {
            border-radius: 5px;
            background-color: var(--el-fill-color-blank);
            box-shadow: 0 0 0 1px var(--el-border-color) inset;
            transition:
              background-color 0.2s ease,
              box-shadow 0.2s ease;
          }

          :deep(.el-input__wrapper:hover) {
            box-shadow: 0 0 0 1px var(--el-border-color-hover) inset;
          }

          :deep(.el-input__wrapper.is-focus) {
            background-color: var(--el-fill-color-blank);
            box-shadow: 0 0 0 1px var(--el-color-primary) inset;
          }

          :deep(.el-input__inner) {
            color: var(--el-text-color-primary);
          }

          :deep(.el-input__inner::placeholder),
          :deep(.el-input__prefix) {
            color: var(--el-text-color-placeholder);
          }

          :deep(.el-input__prefix-inner) {
            position: relative;
          }

          .search-placeholder {
            position: absolute;
            inset-inline-start: 100%;
            top: 50%;
            overflow: hidden;
            text-align: start;
            pointer-events: none;
            visibility: hidden;
            transform: translateY(-50%);
          }

          .search-placeholder-text {
            display: block;
            width: max-content;
            white-space: nowrap;
          }

          @media (prefers-reduced-motion: no-preference) {
            &.has-scrolling-placeholder:not(:focus-within) {
              :deep(.el-input__inner::placeholder) {
                color: transparent;
              }

              .search-placeholder {
                visibility: visible;
              }

              .search-placeholder-text {
                animation: patient-search-placeholder-scroll 5s ease-in-out infinite;
              }
            }
          }
        }

        .quick-btn {
          border-radius: 5px;
          padding: 0 16px;
        }
      }

      .date-filter-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-top: 10px;

        .scope-switch {
          display: inline-flex;
          align-items: center;
          gap: 2px;
          padding: 2px;
          background: var(--el-fill-color-light);
          border-radius: 6px;
        }

        .scope-tab {
          height: 26px;
          padding: 0 10px;
          font-size: 12px;
          font-weight: 500;
          line-height: 26px;
          color: var(--el-text-color-secondary);
          cursor: pointer;
          background: transparent;
          border: 0;
          border-radius: 4px;
          transition:
            background-color 0.16s ease,
            color 0.16s ease,
            box-shadow 0.16s ease;

          &:hover {
            color: var(--el-text-color-primary);
          }

          &.active {
            color: var(--el-color-primary);
            background: var(--el-bg-color);
            box-shadow: 0 1px 2px rgb(15 23 42 / 8%);
          }
        }

        :deep(.date-filter-picker.el-date-editor.el-input) {
          width: fit-content !important;
          min-width: 0;
          flex: 0 0 auto;
        }

        :deep(.date-filter-picker .el-input__wrapper) {
          width: fit-content;
          min-width: 0;
          height: 30px;
          padding: 1px 8px;
          box-shadow: 0 0 0 1px transparent inset;
          transition:
            background-color 0.2s ease,
            box-shadow 0.2s ease;
        }

        :deep(.date-filter-picker:hover .el-input__wrapper),
        :deep(.date-filter-picker.is-active .el-input__wrapper),
        :deep(.date-filter-picker .el-input__wrapper.is-focus) {
          box-shadow: 0 0 0 1px var(--el-border-color) inset;
        }

        :deep(.date-filter-picker.is-custom-date .el-input__wrapper) {
          background-color: var(--el-color-primary-light-9);
          box-shadow: 0 0 0 1px var(--el-color-primary-light-5) inset;
        }

        :deep(.date-filter-picker.is-custom-date .el-input__inner),
        :deep(.date-filter-picker.is-custom-date .el-input__prefix) {
          color: var(--el-color-primary);
          font-weight: 500;
        }

        :deep(.date-filter-picker .el-input__inner) {
          width: 5.5ch;
          flex: 0 0 5.5ch;
          font-size: 12px;
          cursor: pointer;
        }
      }
    }

    .patient-items {
      flex: 1;
      min-height: 0;
      overflow: hidden;
      padding: 0 12px;
      .patient-card {
        display: flex;
        align-items: center;
        gap: 12px;
        height: 56px;
        padding: 0 12px;
        margin-bottom: 4px;
        border-radius: 6px;
        cursor: pointer;
        color: var(--el-text-color-primary);
        transition:
          background-color 0.18s ease,
          color 0.18s ease;

        &:hover {
          background-color: var(--el-fill-color-light);
        }

        &.active {
          background: linear-gradient(
            90deg,
            var(--el-color-primary),
            var(--el-color-primary-light-4)
          );
          color: #fff;

          &:hover {
            background: linear-gradient(
              90deg,
              var(--el-color-primary),
              var(--el-color-primary-light-4)
            );
          }

          .patient-icon {
            background: #fff;
            color: var(--el-color-primary);
          }

          .card-meta,
          .patient-name,
          .visit-label {
            color: #fff;
          }
        }

        &.draft {
          .card-meta .status-text {
            color: var(--el-color-success);
            background: var(--el-color-success-light-9);
            font-weight: 500;
          }
        }

        .patient-icon {
          width: 36px;
          height: 36px;
          display: flex;
          align-items: center;
          justify-content: center;
          flex-shrink: 0;
          border-radius: 50%;
          background: var(--el-color-primary-light-9);
          color: var(--el-color-primary);
        }

        .card-main {
          flex: 1;
          min-width: 0;

          .patient-name {
            display: block;
            overflow: hidden;
            color: inherit;
            font-size: 14px;
            font-weight: bold;
            line-height: 20px;
            text-overflow: ellipsis;
            white-space: nowrap;
          }
        }

        .card-meta {
          display: flex;
          flex-shrink: 0;
          align-items: center;
          gap: 12px;
          color: var(--el-text-color-secondary);
          font-size: 13px;
          font-weight: 500;
          line-height: 20px;

          .visit-label {
            color: inherit;
            text-align: right;
          }

          .status-text {
            display: inline-flex;
            align-items: center;
            padding: 1px 6px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            background: var(--el-fill-color);
            color: var(--el-text-color-secondary);

            &.waiting {
              color: var(--el-color-warning);
              background: var(--el-color-warning-light-9);
            }

            &.in-progress {
              color: var(--el-color-warning);
              background: var(--el-color-warning-light-9);
            }

            &.completed {
              color: var(--el-color-primary);
              background: var(--el-color-primary-light-9);
            }

            &.cancelled {
              color: var(--el-text-color-placeholder);
              background: var(--el-fill-color);
            }

            &.pending-exam {
              color: var(--el-color-warning);
              background: var(--el-color-warning-light-9);
            }
          }
        }
      }

      .list-footer {
        text-align: center;
        padding: 16px;
        color: var(--el-text-color-placeholder);
        font-size: 13px;
      }
    }

    .widget-section {
      padding: 12px 16px;
      border-top: 1px solid var(--el-border-color-light);
      background-color: var(--el-bg-color);
      flex-shrink: 0;

      .widget-header {
        font-size: 13px;
        color: var(--el-text-color-secondary);
        font-weight: 600;
        margin-bottom: 8px;
        padding-left: 2px;
      }

      .widget-list {
        display: flex;
        flex-direction: column;
        gap: 4px;

        .widget-item {
          display: flex;
          align-items: center;
          padding: 10px 8px;
          border-radius: 8px;
          cursor: pointer;
          transition: background-color 0.2s;

          &:hover {
            background-color: var(--el-fill-color-light);
          }

          .widget-icon {
            font-size: 18px;
            margin-right: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
          }

          .widget-info {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: space-between;

            .widget-title {
              font-size: 14px;
              color: var(--el-text-color-regular);
              font-weight: 500;
            }

            .widget-desc {
              font-size: 12px;
              color: var(--el-text-color-secondary);
            }
          }

          .widget-arrow {
            margin-left: 8px;
            font-size: 14px;
            color: var(--el-text-color-placeholder);
          }
        }
      }
    }
  }

  @keyframes patient-search-placeholder-scroll {
    0%,
    20%,
    100% {
      transform: translateX(0);
    }

    55%,
    75% {
      transform: translateX(var(--placeholder-shift));
    }
  }

  :global(.outpatient-date-picker-popper.el-picker__popper) {
    z-index: 5000 !important;
    border-radius: 8px;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.16);

    .el-date-table td.disabled .el-date-table-cell {
      color: var(--el-text-color-disabled);
      cursor: not-allowed;
    }
  }
</style>
