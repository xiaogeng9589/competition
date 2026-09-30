<!-- 挂号预约一体化工作台 -->
<template>
  <div class="register-page art-full-height">
    <div class="register-workbench">
      <aside class="schedule-sidebar art-card-xs">
        <div class="sidebar-tabs">
          <button
            v-for="tab in serviceTabs"
            :key="tab.value"
            class="sidebar-tab"
            :class="{ 'is-active': serviceType === tab.value }"
            type="button"
            @click="changeServiceType(tab.value)"
          >
            {{ tab.label }}
          </button>
        </div>

        <section class="mini-calendar">
          <div class="calendar-header">
            <ElButton text circle @click="changeMonth(-1)">
              <ArtSvgIcon icon="ri:arrow-left-s-line" />
            </ElButton>
            <strong>{{ calendarTitle }}</strong>
            <ElButton text circle @click="changeMonth(1)">
              <ArtSvgIcon icon="ri:arrow-right-s-line" />
            </ElButton>
          </div>
          <div class="calendar-weekdays">
            <span v-for="weekday in weekdayLabels" :key="weekday">{{ weekday }}</span>
          </div>
          <div class="calendar-grid">
            <button
              v-for="day in calendarDays"
              :key="day.date"
              type="button"
              class="calendar-day"
              :class="{
                'is-muted': !day.currentMonth,
                'is-today': day.isToday,
                'is-selected': day.date === selectedDate
              }"
              @click="selectDate(day.date)"
            >
              {{ day.day }}
              <i v-if="day.hasRecords" />
            </button>
          </div>
        </section>

        <section class="doctor-section">
          <div class="doctor-summary">
            <div>
              <strong>{{ t('registerWorkbench.allDoctors') }}</strong>
              <span>{{ t('registerWorkbench.doctorCount', { count: doctors.length }) }}</span>
            </div>
            <ElButton
              v-auth="'REGISTER_CREATE'"
              type="primary"
              size="small"
              @click="showDialog('add')"
            >
              <ArtSvgIcon icon="ri:add-line" />
              {{ t('registerWorkbench.register') }}
            </ElButton>
          </div>

          <div class="doctor-list" v-loading="doctorLoading">
            <button
              type="button"
              class="doctor-item"
              :class="{ 'is-active': selectedDoctorId === undefined }"
              @click="selectDoctor(undefined)"
            >
              <span class="doctor-avatar all"><ArtSvgIcon icon="ri:team-line" /></span>
              <span class="doctor-main">
                <strong>{{ t('registerWorkbench.allDoctors') }}</strong>
                <small>{{ t('registerWorkbench.allDepartments') }}</small>
              </span>
              <span class="doctor-queue">{{ data.length }}</span>
            </button>

            <button
              v-for="doctor in doctors"
              :key="doctor.id"
              type="button"
              class="doctor-item"
              :class="{ 'is-active': selectedDoctorId === doctor.id }"
              @click="selectDoctor(doctor.id)"
            >
              <span class="doctor-avatar">{{ doctor.real_name.slice(0, 1) }}</span>
              <span class="doctor-main">
                <strong>{{ doctor.real_name }}</strong>
                <small>{{
                  doctor.departmentName || t('registerWorkbench.outpatientDoctor')
                }}</small>
              </span>
              <span class="doctor-queue">{{ doctorRecordCount(doctor.id) }}</span>
            </button>

            <ElEmpty
              v-if="!doctorLoading && !doctors.length"
              :description="t('registerWorkbench.noDoctors')"
              :image-size="48"
            />
          </div>
        </section>

        <section class="quick-tools">
          <h4>{{ t('registerWorkbench.quickTools') }}</h4>
          <button type="button" @click="focusWaitingQueue">
            <ArtSvgIcon icon="ri:volume-up-line" />
            <span>{{ t('registerWorkbench.callQueue') }}</span>
            <small>{{
              t('registerWorkbench.waitingCount', { count: statusCounts[1] || 0 })
            }}</small>
          </button>
          <button type="button" @click="viewMode = 'board'">
            <ArtSvgIcon icon="ri:layout-grid-line" />
            <span>{{ t('registerWorkbench.queueBoard') }}</span>
            <small>{{ t('registerWorkbench.boardOverview') }}</small>
          </button>
        </section>
      </aside>

      <main class="workbench-main">
        <header class="workbench-toolbar art-card-xs">
          <div class="date-navigation">
            <ElButton text circle @click="shiftDate(-1)">
              <ArtSvgIcon icon="ri:arrow-left-s-line" />
            </ElButton>
            <button type="button" class="date-display" @click="selectToday">
              <strong>{{ selectedDateLabel }}</strong>
              <small>{{ selectedDateWeekday }} · {{ t('registerWorkbench.clickForToday') }}</small>
            </button>
            <ElButton text circle @click="shiftDate(1)">
              <ArtSvgIcon icon="ri:arrow-right-s-line" />
            </ElButton>
          </div>

          <div class="toolbar-actions">
            <ElInput
              v-model="keyword"
              clearable
              :placeholder="t('registerWorkbench.searchPlaceholder')"
              @keyup.enter="applyFilters"
              @clear="applyFilters"
            >
              <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
            </ElInput>
            <div class="view-switch">
              <button
                type="button"
                :class="{ 'is-active': viewMode === 'list' }"
                @click="viewMode = 'list'"
              >
                <ArtSvgIcon icon="ri:list-check-2" />{{ t('registerWorkbench.list') }}
              </button>
              <button
                type="button"
                :class="{ 'is-active': viewMode === 'board' }"
                @click="viewMode = 'board'"
              >
                <ArtSvgIcon icon="ri:layout-grid-line" />{{ t('registerWorkbench.board') }}
              </button>
            </div>
            <ElButton @click="exportCurrentPage">
              <ArtSvgIcon icon="ri:download-2-line" />
              {{ t('registerWorkbench.export') }}
            </ElButton>
          </div>
        </header>

        <section class="workflow-strip art-card-xs">
          <div class="workflow-title">
            <span><ArtSvgIcon icon="ri:route-line" /></span>
            <div>
              <strong>{{ t('registerWorkbench.workflowTitle') }}</strong>
              <small>{{ t('registerWorkbench.workflowSubtitle') }}</small>
            </div>
          </div>
          <div class="workflow-steps">
            <template v-for="(step, index) in workflowSteps" :key="step">
              <span>{{ index + 1 }}</span
              ><b>{{ step }}</b>
              <i v-if="index < workflowSteps.length - 1" />
            </template>
          </div>
        </section>

        <section class="register-content art-table-card">
          <div class="status-toolbar">
            <div class="status-tabs">
              <button
                v-for="item in statusTabs"
                :key="String(item.value)"
                type="button"
                :class="{ 'is-active': selectedStatus === item.value }"
                @click="selectStatus(item.value)"
              >
                {{ item.label }}<span>{{ item.count }}</span>
              </button>
            </div>
            <ElSelect
              v-model="selectedDepartmentId"
              clearable
              :placeholder="t('registerWorkbench.allDepartments')"
              @change="applyFilters"
            >
              <ElOption
                v-for="department in departments"
                :key="department.id"
                :label="department.name"
                :value="department.id"
              />
            </ElSelect>
            <ElButton v-auth="'REGISTER_CREATE'" type="primary" @click="showDialog('add')">
              <ArtSvgIcon icon="ri:add-line" />
              {{ t('registerWorkbench.newRegistration') }}
            </ElButton>
          </div>

          <div v-if="viewMode === 'list'" class="patient-list-view" v-loading="loading">
            <div class="registration-list-header">
              <span>{{ t('registerWorkbench.patient') }}</span>
              <div class="registration-visit-info">
                <span>{{ t('registerWorkbench.queueNumber') }}</span>
                <span>{{ t('registerWorkbench.department') }}</span>
                <span>{{ t('registerWorkbench.doctor') }}</span>
                <span>{{ t('registerWorkbench.expectedTime') }}</span>
              </div>
              <span>{{ t('registerWorkbench.statusLabel') }}</span>
              <span class="registration-actions-heading">{{ t('registerWorkbench.actions') }}</span>
            </div>
            <article
              v-for="row in registerRows"
              :key="row.id"
              class="registration-patient-card"
              :class="{
                active: selectedRegisterId === row.id,
                female: row.patient?.gender === 2
              }"
              @click="selectedRegisterId = row.id"
            >
              <div class="registration-patient-identity">
                <div class="registration-patient-icon">
                  <ArtSvgIcon icon="ri:user-3-line" />
                </div>
                <div class="registration-patient-main">
                  <strong>{{ row.patient?.name || '--' }}</strong>
                  <small>{{ formatPatientMeta(row.patient) }}</small>
                </div>
              </div>

              <div class="registration-visit-info">
                <span class="registration-queue-no">{{ row.queue_no || '--' }}</span>
                <span>{{ row.department?.name || '--' }}</span>
                <span>{{ row.doctor?.real_name || '--' }}</span>
                <span>{{ formatVisitTime(row) }}</span>
              </div>

              <span class="registration-status" :class="`status-${row.status}`">
                {{ statusConfig(row.status).text }}
              </span>

              <div class="registration-row-actions" @click.stop>
                <ElButton text @click="showDialog('view', row)">
                  {{ t('registerWorkbench.details') }}
                </ElButton>
                <ElButton
                  v-if="row.status === 1 && hasAuth('REGISTER_CALL')"
                  type="primary"
                  size="small"
                  :loading="callingIds.has(row.id)"
                  @click="handleCall(row)"
                >
                  {{ t('registerWorkbench.call') }}
                </ElButton>
                <ElButton
                  v-if="[1, 2].includes(row.status) && hasAuth('REGISTER_CANCEL')"
                  type="danger"
                  plain
                  size="small"
                  @click="handleCancel(row)"
                >
                  {{ t('common.cancel') }}
                </ElButton>
              </div>
            </article>

            <ElEmpty
              v-if="!loading && !registerRows.length"
              :description="t('registerWorkbench.noRecords')"
            />
          </div>

          <div v-else class="queue-board" v-loading="loading">
            <article v-for="row in registerRows" :key="row.id" class="queue-card">
              <div class="queue-card-head">
                <span class="queue-number">{{ row.queue_no || '--' }}</span>
                <ElTag :type="statusConfig(row.status).type" effect="light">
                  {{ statusConfig(row.status).text }}
                </ElTag>
              </div>
              <div class="queue-patient">
                <span>{{ row.patient?.name?.slice(0, 1) || '?' }}</span>
                <div>
                  <strong>{{ row.patient?.name || '--' }}</strong>
                  <small>{{ row.patient?.phone || t('registerWorkbench.noPhone') }}</small>
                </div>
              </div>
              <dl>
                <div
                  ><dt>{{ t('registerWorkbench.doctor') }}</dt
                  ><dd>{{ row.doctor?.real_name || '--' }}</dd></div
                >
                <div
                  ><dt>{{ t('registerWorkbench.department') }}</dt
                  ><dd>{{ row.department?.name || '--' }}</dd></div
                >
                <div
                  ><dt>{{ t('registerWorkbench.expectedTime') }}</dt
                  ><dd>{{ formatVisitTime(row) }}</dd></div
                >
              </dl>
              <div class="queue-card-actions">
                <ElButton text @click="showDialog('view', row)">{{
                  t('registerWorkbench.details')
                }}</ElButton>
                <ElButton
                  v-if="row.status === 1 && hasAuth('REGISTER_CALL')"
                  type="primary"
                  size="small"
                  :loading="callingIds.has(row.id)"
                  @click="handleCall(row)"
                >
                  {{ t('registerWorkbench.call') }}
                </ElButton>
              </div>
            </article>
            <ElEmpty
              v-if="!loading && !registerRows.length"
              :description="t('registerWorkbench.noRecords')"
            />
          </div>

          <footer class="content-footer">
            <ElPagination
              v-if="pagination.total > pagination.size"
              small
              background
              layout="prev, pager, next"
              :current-page="pagination.page"
              :page-size="pagination.size"
              :total="pagination.total"
              @current-change="handleCurrentChange"
            />
            <div class="content-summary">
              <span>{{ t('registerWorkbench.summary', { count: pagination.total || 0 }) }}</span>
              <strong>¥ {{ currentPageFee.toFixed(2) }}</strong>
            </div>
          </footer>
        </section>
      </main>
    </div>

    <RegisterDialog
      v-model:visible="dialogVisible"
      :type="dialogType"
      :register-data="currentData"
      @submit="handleDialogSubmit"
    />
  </div>
</template>

<script setup lang="ts">
  import { computed, nextTick, onMounted, ref, watch } from 'vue'
  import { useI18n } from 'vue-i18n'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { useTable } from '@/hooks/core/useTable'
  import { useAuth } from '@/hooks/core/useAuth'
  import { fetchCancelRegister, fetchCallRegister, fetchSearchRegisters } from '@/api/register'
  import { fetchGetDepartmentDoctors, fetchGetDepartmentList } from '@/api/clinic'
  import RegisterDialog from './modules/register-dialog.vue'

  defineOptions({ name: 'RegisterList' })

  type ViewType = 'add' | 'edit' | 'view'
  type ServiceType = 'register' | 'appointment'
  type ViewMode = 'list' | 'board'
  type StatusValue = number | undefined
  type Department = { id: number; name: string }
  type Doctor = { id: number; real_name: string; departmentName?: string }
  type CalendarDay = {
    date: string
    day: number
    currentMonth: boolean
    isToday: boolean
    hasRecords: boolean
  }

  const { t, locale } = useI18n()
  const { hasAuth } = useAuth()
  const today = formatDate(new Date())
  const selectedDate = ref(today)
  const calendarCursor = ref(new Date(`${today}T00:00:00`))
  const serviceType = ref<ServiceType>('register')
  const viewMode = ref<ViewMode>('list')
  const selectedStatus = ref<StatusValue>(undefined)
  const selectedDoctorId = ref<number | undefined>(undefined)
  const selectedDepartmentId = ref<number | undefined>(undefined)
  const keyword = ref('')
  const departments = ref<Department[]>([])
  const doctors = ref<Doctor[]>([])
  const doctorLoading = ref(false)
  const dialogType = ref<ViewType>('add')
  const dialogVisible = ref(false)
  const currentData = ref<Record<string, any>>({})
  const callingIds = ref<Set<number>>(new Set())
  const selectedRegisterId = ref<number | undefined>(undefined)

  function formatDate(date: Date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
  }

  const serviceTabs = computed(() => [
    { label: t('registerWorkbench.registrationDesk'), value: 'register' as const },
    { label: t('registerWorkbench.appointmentManagement'), value: 'appointment' as const }
  ])
  const weekdayLabels = computed(() => [
    t('registerWorkbench.weekdays.sun'),
    t('registerWorkbench.weekdays.mon'),
    t('registerWorkbench.weekdays.tue'),
    t('registerWorkbench.weekdays.wed'),
    t('registerWorkbench.weekdays.thu'),
    t('registerWorkbench.weekdays.fri'),
    t('registerWorkbench.weekdays.sat')
  ])
  const workflowSteps = computed(() => [
    t('registerWorkbench.workflow.appointment'),
    t('registerWorkbench.workflow.confirm'),
    t('registerWorkbench.workflow.checkin'),
    t('registerWorkbench.workflow.triage'),
    t('registerWorkbench.workflow.call')
  ])
  const calendarTitle = computed(() =>
    new Intl.DateTimeFormat(locale.value.startsWith('zh') ? 'zh-CN' : 'en-US', {
      year: 'numeric',
      month: 'long'
    }).format(calendarCursor.value)
  )
  const selectedDateLabel = computed(() => {
    const date = new Date(`${selectedDate.value}T00:00:00`)
    return new Intl.DateTimeFormat(locale.value.startsWith('zh') ? 'zh-CN' : 'en-US', {
      year: 'numeric',
      month: '2-digit',
      day: '2-digit'
    }).format(date)
  })
  const selectedDateWeekday = computed(() =>
    new Intl.DateTimeFormat(locale.value.startsWith('zh') ? 'zh-CN' : 'en-US', {
      weekday: 'long'
    }).format(new Date(`${selectedDate.value}T00:00:00`))
  )
  const currentPageFee = computed(() =>
    data.value.reduce((sum: number, row: any) => sum + Number(row.fee || 0), 0)
  )
  const registerRows = computed<any[]>(() => data.value as any[])
  const statusCounts = computed<Record<number, number>>(() =>
    data.value.reduce((counts: Record<number, number>, row: any) => {
      counts[row.status] = (counts[row.status] || 0) + 1
      return counts
    }, {})
  )
  const statusTabs = computed(() => [
    { label: t('registerWorkbench.status.all'), value: undefined, count: data.value.length },
    { label: t('registerWorkbench.status.waiting'), value: 1, count: statusCounts.value[1] || 0 },
    {
      label: t('registerWorkbench.status.inProgress'),
      value: 2,
      count: statusCounts.value[2] || 0
    },
    { label: t('registerWorkbench.status.followUp'), value: 5, count: statusCounts.value[5] || 0 },
    { label: t('registerWorkbench.status.completed'), value: 3, count: statusCounts.value[3] || 0 },
    { label: t('registerWorkbench.status.cancelled'), value: 4, count: statusCounts.value[4] || 0 }
  ])
  const calendarDays = computed<CalendarDay[]>(() => {
    const year = calendarCursor.value.getFullYear()
    const month = calendarCursor.value.getMonth()
    const first = new Date(year, month, 1)
    const cursor = new Date(year, month, 1 - first.getDay())
    const recordDates = new Set(
      data.value.map((row: any) => String(row.visit_date || '').slice(0, 10))
    )
    return Array.from({ length: 42 }, (_, index) => {
      const date = new Date(cursor)
      date.setDate(cursor.getDate() + index)
      const dateString = formatDate(date)
      return {
        date: dateString,
        day: date.getDate(),
        currentMonth: date.getMonth() === month,
        isToday: dateString === today,
        hasRecords: recordDates.has(dateString)
      }
    })
  })

  const statusConfig = (status: number) => {
    const map: Record<number, { text: string; type: 'warning' | 'primary' | 'success' | 'info' }> =
      {
        1: { text: t('registerWorkbench.status.waiting'), type: 'warning' },
        2: { text: t('registerWorkbench.status.inProgress'), type: 'primary' },
        3: { text: t('registerWorkbench.status.completed'), type: 'success' },
        4: { text: t('registerWorkbench.status.cancelled'), type: 'info' },
        5: { text: t('registerWorkbench.status.followUp'), type: 'warning' }
      }
    return map[status] || { text: t('registerWorkbench.status.unknown'), type: 'info' as const }
  }

  const formatVisitTime = (row: any) => {
    const period = {
      am: t('registerWorkbench.period.am'),
      pm: t('registerWorkbench.period.pm'),
      night: t('registerWorkbench.period.night')
    }[row.time_period as 'am' | 'pm' | 'night']
    const time = row.visit_time ? String(row.visit_time).slice(0, 5) : ''
    return [period, time].filter(Boolean).join(' ') || '--'
  }

  const maskPhone = (phone?: string) => {
    if (!phone) return t('registerWorkbench.noPhone')
    return String(phone).replace(/(\d{3})\d+(\d{4})/, '$1****$2')
  }

  const formatPatientMeta = (patient?: Record<string, any>) => {
    if (!patient) return '--'
    const gender =
      patient.gender === 1
        ? t('registerWorkbench.male')
        : patient.gender === 2
          ? t('registerWorkbench.female')
          : t('registerWorkbench.genderUnknown')
    const age = patient.real_time_age ?? patient.age
    const ageLabel =
      age === undefined || age === null || age === ''
        ? t('registerWorkbench.ageUnknown')
        : t('registerWorkbench.ageYears', { age })
    return [gender, ageLabel, maskPhone(patient.phone)].join(' · ')
  }

  const { data, loading, pagination, getData, searchParams, handleCurrentChange, refreshData } =
    useTable<typeof fetchSearchRegisters>({
      core: {
        apiFn: fetchSearchRegisters,
        apiParams: {
          page: 1,
          size: 20,
          visit_date: selectedDate.value,
          register_type: serviceType.value
        }
      }
    })

  const applyFilters = () => {
    Object.assign(searchParams, {
      search: keyword.value || undefined,
      status: selectedStatus.value,
      visit_date: selectedDate.value,
      doctor_id: selectedDoctorId.value,
      dept_id: selectedDepartmentId.value,
      register_type: serviceType.value,
      exclude_completed: undefined
    })
    getData()
  }

  const loadDoctors = async () => {
    doctorLoading.value = true
    try {
      const departmentResponse = await fetchGetDepartmentList({ size: 100 })
      departments.value = (departmentResponse as any).list || []
      const doctorMap = new Map<number, Doctor>()
      await Promise.all(
        departments.value.map(async (department) => {
          try {
            const response = await fetchGetDepartmentDoctors(department.id)
            ;((response as any).list || []).forEach((doctor: Doctor) => {
              if (!doctorMap.has(doctor.id)) {
                doctorMap.set(doctor.id, { ...doctor, departmentName: department.name })
              }
            })
          } catch {
            // 单个科室失败不影响其他科室展示
          }
        })
      )
      doctors.value = [...doctorMap.values()]
    } finally {
      doctorLoading.value = false
    }
  }

  const doctorRecordCount = (doctorId: number) =>
    data.value.filter((row: any) => Number(row.doctor_id) === doctorId).length
  const selectDoctor = (doctorId?: number) => {
    selectedDoctorId.value = doctorId
    applyFilters()
  }
  const selectStatus = (status?: number) => {
    selectedStatus.value = status
    applyFilters()
  }
  const focusWaitingQueue = () => {
    selectedStatus.value = 1
    viewMode.value = 'board'
    applyFilters()
  }
  const changeServiceType = (type: ServiceType) => {
    serviceType.value = type
    applyFilters()
  }
  const changeMonth = (offset: number) => {
    calendarCursor.value = new Date(
      calendarCursor.value.getFullYear(),
      calendarCursor.value.getMonth() + offset,
      1
    )
  }
  const selectDate = (date: string) => {
    selectedDate.value = date
    calendarCursor.value = new Date(`${date}T00:00:00`)
    applyFilters()
  }
  const selectToday = () => selectDate(today)
  const shiftDate = (offset: number) => {
    const date = new Date(`${selectedDate.value}T00:00:00`)
    date.setDate(date.getDate() + offset)
    selectDate(formatDate(date))
  }
  const showDialog = (type: ViewType, row?: Record<string, any>) => {
    dialogType.value = type
    currentData.value = row || {}
    nextTick(() => (dialogVisible.value = true))
  }
  const handleCall = async (row: Record<string, any>) => {
    if (callingIds.value.has(row.id)) return
    callingIds.value.add(row.id)
    try {
      await fetchCallRegister(row.id)
      ElMessage.success(t('registerWorkbench.callSuccess'))
      refreshData()
    } catch (error: any) {
      ElMessage.error(error.message || t('registerWorkbench.callFailed'))
    } finally {
      callingIds.value.delete(row.id)
    }
  }
  const handleCancel = (row: Record<string, any>) => {
    ElMessageBox.prompt(
      t('registerWorkbench.cancelReasonPrompt'),
      t('registerWorkbench.cancelTitle'),
      {
        confirmButtonText: t('common.confirm'),
        cancelButtonText: t('common.cancel'),
        inputType: 'textarea',
        inputPlaceholder: t('registerWorkbench.cancelReasonPlaceholder')
      }
    ).then(async ({ value }) => {
      await fetchCancelRegister(row.id, { cancel_reason: value?.trim() || '' })
      ElMessage.success(t('registerWorkbench.cancelSuccess'))
      refreshData()
    })
  }
  const handleDialogSubmit = () => {
    dialogVisible.value = false
    currentData.value = {}
    refreshData()
  }
  const exportCurrentPage = () => {
    if (!data.value.length) {
      ElMessage.info(t('registerWorkbench.noExportData'))
      return
    }
    const header = [
      t('registerWorkbench.patient'),
      t('registerWorkbench.queueNumber'),
      t('registerWorkbench.department'),
      t('registerWorkbench.doctor'),
      t('registerWorkbench.statusLabel'),
      t('registerWorkbench.expectedTime')
    ]
    const rows = data.value.map((row: any) => [
      row.patient?.name || '',
      row.queue_no || '',
      row.department?.name || '',
      row.doctor?.real_name || '',
      statusConfig(row.status).text,
      formatVisitTime(row)
    ])
    const csv = [header, ...rows]
      .map((row) => row.map((cell) => `"${String(cell).replaceAll('"', '""')}"`).join(','))
      .join('\n')
    const link = document.createElement('a')
    link.href = URL.createObjectURL(new Blob([`\uFEFF${csv}`], { type: 'text/csv;charset=utf-8' }))
    link.download = `${t('registerWorkbench.exportFileName')}-${selectedDate.value}.csv`
    link.click()
    URL.revokeObjectURL(link.href)
  }

  watch(
    registerRows,
    (rows) => {
      if (!rows.some((row) => row.id === selectedRegisterId.value)) {
        selectedRegisterId.value = rows[0]?.id
      }
    },
    { immediate: true }
  )
  onMounted(loadDoctors)
</script>

<style scoped lang="scss">
  .register-page {
    min-height: 0;
    color: var(--el-text-color-primary);
    background: var(--el-bg-color);
  }

  .register-workbench {
    display: grid;
    grid-template-columns: 292px minmax(0, 1fr);
    height: 100%;
    min-height: 720px;
    overflow: visible;
    background: var(--el-bg-color);
  }

  .schedule-sidebar {
    display: flex;
    flex-direction: column;
    min-height: 0;
    overflow: hidden;
    background: var(--default-box-color);
    border-radius: 0;
  }

  .sidebar-tabs {
    display: grid;
    grid-template-columns: 1fr 1fr;
    height: 54px;
    padding: 0 18px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .sidebar-tab {
    position: relative;
    font-size: 15px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;

    &.is-active {
      font-weight: 700;
      color: var(--el-color-primary);
    }

    &.is-active::after {
      position: absolute;
      right: 22px;
      bottom: 0;
      left: 22px;
      height: 3px;
      content: '';
      background: var(--el-color-primary);
      border-radius: 3px 3px 0 0;
    }
  }

  .mini-calendar {
    padding: 14px 16px 16px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .calendar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;

    strong {
      font-size: 14px;
    }
  }

  .calendar-weekdays,
  .calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    text-align: center;
  }

  .calendar-weekdays {
    margin-bottom: 5px;
    font-size: 12px;
    color: var(--el-text-color-placeholder);
  }

  .calendar-day {
    position: relative;
    width: 28px;
    height: 28px;
    margin: 1px auto;
    font-size: 12px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 9px;

    &:hover {
      background: var(--el-fill-color-light);
    }

    &.is-muted {
      color: var(--el-text-color-disabled);
    }

    &.is-today {
      font-weight: 700;
      color: var(--el-color-primary);
    }

    &.is-selected {
      color: var(--el-color-white);
      background: var(--el-color-primary);
      box-shadow: 0 4px 10px color-mix(in srgb, var(--el-color-primary) 28%, transparent);
    }

    i {
      position: absolute;
      bottom: 2px;
      left: 50%;
      width: 3px;
      height: 3px;
      background: var(--el-color-success);
      border-radius: 50%;
      transform: translateX(-50%);
    }

    &.is-selected i {
      background: var(--el-color-white);
    }
  }

  .doctor-section {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
  }

  .doctor-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 14px;
    background: color-mix(in srgb, var(--el-color-primary) 8%, var(--el-bg-color));

    > div {
      display: flex;
      flex-direction: column;
      gap: 2px;
    }

    strong {
      font-size: 14px;
    }

    span {
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }

  .doctor-list {
    flex: 1;
    min-height: 120px;
    padding: 8px 12px;
    overflow-y: auto;
    scrollbar-color: color-mix(in srgb, var(--el-text-color-placeholder) 35%, transparent)
      transparent;
    scrollbar-width: thin;
  }

  .doctor-item {
    display: flex;
    gap: 12px;
    align-items: center;
    width: 100%;
    height: 56px;
    padding: 0 12px;
    margin-bottom: 4px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 6px;
    transition:
      color 0.18s ease,
      background-color 0.18s ease;

    &:hover {
      background: var(--el-fill-color-light);
    }

    &.is-active {
      color: var(--el-color-white);
      background: linear-gradient(90deg, var(--el-color-primary), var(--el-color-primary-light-4));

      &:hover {
        background: linear-gradient(
          90deg,
          var(--el-color-primary),
          var(--el-color-primary-light-4)
        );
      }

      .doctor-avatar,
      .doctor-avatar.all {
        color: var(--el-color-primary);
        background: var(--el-color-white);
      }

      .doctor-main strong,
      .doctor-main small {
        color: var(--el-color-white);
      }

      .doctor-queue {
        color: var(--el-color-white);
        background: color-mix(in srgb, var(--el-color-white) 18%, transparent);
      }
    }
  }

  .doctor-avatar {
    display: grid;
    flex: 0 0 36px;
    place-items: center;
    width: 36px;
    height: 36px;
    font-size: 14px;
    font-weight: 700;
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
    border-radius: 50%;

    &.all {
      color: var(--el-color-success);
      background: var(--el-color-success-light-9);
    }
  }

  .doctor-main {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
  }

  .doctor-main strong {
    overflow: hidden;
    font-size: 14px;
    font-weight: 700;
    line-height: 20px;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .doctor-main small {
    overflow: hidden;
    font-size: 12px;
    line-height: 18px;
    color: var(--el-text-color-secondary);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .doctor-queue {
    min-width: 28px;
    padding: 4px 8px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    text-align: center;
    background: var(--el-fill-color-light);
    border-radius: 999px;
  }

  .quick-tools {
    padding: 10px 14px 14px;
    border-top: 1px solid var(--el-border-color-lighter);

    h4 {
      margin: 0 0 7px;
      font-size: 11px;
      font-weight: 600;
      color: var(--el-text-color-secondary);
    }

    button {
      display: grid;
      grid-template-columns: 22px 1fr auto;
      align-items: center;
      width: 100%;
      padding: 8px 4px;
      color: var(--el-text-color-primary);
      text-align: left;
      cursor: pointer;
      background: transparent;
      border: 0;
    }

    button:hover span {
      color: var(--el-color-primary);
    }

    button > :first-child {
      font-size: 16px;
      color: var(--el-color-primary);
    }

    span {
      font-size: 12px;
    }

    small {
      font-size: 11px;
      color: var(--el-text-color-placeholder);
    }
  }

  .workbench-main {
    display: flex;
    flex-direction: column;
    gap: 10px;
    min-width: 0;
    min-height: 0;
    padding: 0 0 0 10px;
    overflow: hidden;
  }

  .workbench-toolbar {
    display: flex;
    gap: 18px;
    align-items: center;
    justify-content: space-between;
    min-height: 62px;
    padding: 8px 14px;
    background: var(--default-box-color);
    border-radius: 0;
  }

  .date-navigation {
    display: flex;
    align-items: center;
  }

  .date-display {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 190px;
    color: var(--el-text-color-primary);
    cursor: pointer;
    background: transparent;
    border: 0;
  }

  .date-display strong {
    font-size: 17px;
  }

  .date-display small {
    margin-top: 2px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .toolbar-actions {
    display: flex;
    gap: 9px;
    align-items: center;
  }

  .toolbar-actions :deep(.el-input) {
    width: 250px;
  }

  .view-switch {
    display: flex;
    padding: 3px;
    background: var(--el-fill-color-light);
    border-radius: 9px;

    button {
      display: flex;
      gap: 4px;
      align-items: center;
      padding: 6px 9px;
      font-size: 12px;
      color: var(--el-text-color-secondary);
      cursor: pointer;
      background: transparent;
      border: 0;
      border-radius: 7px;
    }

    button.is-active {
      color: var(--el-color-primary);
      background: var(--el-bg-color);
      box-shadow: 0 1px 3px rgb(0 0 0 / 8%);
    }
  }

  .workflow-strip {
    display: flex;
    gap: 28px;
    align-items: center;
    padding: 12px 16px;
    background: var(--default-box-color);
    border-radius: 0;
  }

  .workflow-title {
    display: flex;
    gap: 10px;
    align-items: center;
    min-width: 190px;
  }

  .workflow-title > span {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    font-size: 18px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, var(--el-bg-color));
    border-radius: 10px;
  }

  .workflow-title div {
    display: flex;
    flex-direction: column;
  }

  .workflow-title strong {
    font-size: 13px;
  }

  .workflow-title small {
    font-size: 10px;
    color: var(--el-text-color-secondary);
  }

  .workflow-steps {
    display: flex;
    flex: 1;
    align-items: center;
    justify-content: center;
    min-width: 0;
  }

  .workflow-steps span {
    display: grid;
    flex: 0 0 22px;
    place-items: center;
    width: 22px;
    height: 22px;
    font-size: 11px;
    font-weight: 700;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, var(--el-bg-color));
    border-radius: 50%;
  }

  .workflow-steps b {
    margin-left: 6px;
    font-size: 11px;
    white-space: nowrap;
  }

  .workflow-steps i {
    width: clamp(10px, 2.5vw, 48px);
    height: 1px;
    margin: 0 9px;
    background: var(--el-border-color);
  }

  .register-content {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
    overflow: hidden;
    background: var(--default-box-color);
    border-radius: 0;
  }

  .status-toolbar {
    display: flex;
    gap: 10px;
    align-items: center;
    padding: 10px 12px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .status-tabs {
    display: flex;
    flex: 1;
    min-width: 0;
    overflow-x: auto;
  }

  .status-tabs button {
    padding: 8px 12px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    white-space: nowrap;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-bottom: 2px solid transparent;
  }

  .status-tabs button.is-active {
    font-weight: 700;
    color: var(--el-color-primary);
    border-bottom-color: var(--el-color-primary);
  }

  .status-tabs span {
    margin-left: 4px;
    font-size: 10px;
    color: var(--el-text-color-placeholder);
  }

  .status-toolbar :deep(.el-select) {
    width: 145px;
  }

  .patient-list-view {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
    overflow: auto;
    scrollbar-color: color-mix(in srgb, var(--el-text-color-placeholder) 35%, transparent)
      transparent;
    scrollbar-width: thin;
  }

  .registration-list-header,
  .registration-patient-card {
    display: grid;
    grid-template-columns: minmax(190px, 1.2fr) minmax(330px, 2.5fr) 74px 180px;
    column-gap: 12px;
    align-items: center;
    min-width: 834px;
    padding: 0 12px;
  }

  .registration-list-header {
    position: sticky;
    top: 0;
    z-index: 1;
    flex: 0 0 38px;
    font-size: 11px;
    font-weight: 600;
    color: var(--el-text-color-placeholder);
    background: var(--el-bg-color);
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .registration-actions-heading {
    text-align: right;
  }

  .registration-patient-card {
    flex: 0 0 66px;
    color: var(--el-text-color-primary);
    cursor: pointer;
    border-bottom: 1px solid var(--el-border-color-extra-light);

    &:hover:not(.active) {
      background: var(--el-fill-color-light);
    }

    &.active {
      background: var(--el-color-primary-light-9);
      box-shadow: inset 3px 0 var(--el-color-primary);
    }
  }

  .registration-patient-identity {
    display: flex;
    gap: 12px;
    align-items: center;
    min-width: 0;
  }

  .registration-patient-icon {
    display: grid;
    flex: 0 0 38px;
    place-items: center;
    width: 38px;
    height: 38px;
    font-size: 19px;
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
    border-radius: 50%;
  }

  .registration-patient-card.female .registration-patient-icon {
    color: var(--el-color-danger);
    background: var(--el-color-danger-light-9);
  }

  .registration-patient-main {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;

    strong,
    small {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    strong {
      font-size: 14px;
      line-height: 20px;
    }

    small {
      font-size: 12px;
      line-height: 18px;
      color: var(--el-text-color-secondary);
    }
  }

  .registration-visit-info {
    display: grid;
    grid-template-columns: 52px minmax(80px, 1fr) minmax(72px, 1fr) minmax(86px, 1fr);
    gap: 12px;
    align-items: center;
    min-width: 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);

    span {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .registration-list-header .registration-visit-info {
    font-size: inherit;
    color: inherit;
  }

  .registration-queue-no {
    font-weight: 700;
    color: var(--el-color-primary);
  }

  .registration-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 3px 7px;
    font-size: 11px;
    font-weight: 600;
    color: var(--el-text-color-secondary);
    background: var(--el-fill-color);
    border-radius: 5px;

    &.status-1,
    &.status-5 {
      color: var(--el-color-warning);
      background: var(--el-color-warning-light-9);
    }

    &.status-2 {
      color: var(--el-color-primary);
      background: var(--el-color-primary-light-9);
    }

    &.status-3 {
      color: var(--el-color-success);
      background: var(--el-color-success-light-9);
    }
  }

  .registration-row-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
  }

  .registration-row-actions :deep(.el-button + .el-button) {
    margin-left: 6px;
  }

  .queue-board {
    display: grid;
    flex: 1;
    grid-template-columns: repeat(auto-fill, minmax(245px, 1fr));
    gap: 12px;
    align-content: start;
    min-height: 0;
    padding: 14px;
    overflow-y: auto;
    background: var(--el-fill-color-extra-light);
  }

  .queue-card {
    padding: 14px;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 12px;
  }

  .queue-card-head,
  .queue-patient,
  .queue-card-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .queue-number {
    font-size: 20px;
    font-weight: 800;
    color: var(--el-color-primary);
  }

  .queue-patient {
    gap: 10px;
    justify-content: flex-start;
    margin: 14px 0;
  }

  .queue-patient > span {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    font-weight: 700;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, var(--el-bg-color));
    border-radius: 11px;
  }

  .queue-patient div {
    display: flex;
    flex-direction: column;
    gap: 2px;
  }

  .queue-patient small {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .queue-card dl {
    padding: 9px 0;
    margin: 0;
    border-top: 1px solid var(--el-border-color-lighter);
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .queue-card dl div {
    display: flex;
    justify-content: space-between;
    padding: 3px 0;
    font-size: 11px;
  }

  .queue-card dt {
    color: var(--el-text-color-secondary);
  }

  .queue-card dd {
    margin: 0;
  }

  .queue-card-actions {
    margin-top: 10px;
  }

  .content-footer {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    min-height: 38px;
    padding: 0 14px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .content-summary {
    display: flex;
    gap: 8px;
    align-items: center;
    margin-left: auto;
  }

  .content-footer strong {
    font-size: 13px;
    color: var(--el-text-color-primary);
  }

  @media (width <= 1180px) {
    .register-workbench {
      grid-template-columns: 250px minmax(0, 1fr);
    }

    .workflow-strip {
      display: none;
    }

    .toolbar-actions :deep(.el-input) {
      width: 190px;
    }

    .workflow-steps b {
      display: none;
    }
  }

  @media (width <= 900px) {
    .register-workbench {
      display: block;
      height: auto;
      overflow: visible;
    }

    .schedule-sidebar {
      display: none;
    }

    .workbench-main {
      padding-left: 0;
      overflow: visible;
    }

    .workbench-toolbar {
      flex-direction: column;
      align-items: stretch;
    }

    .toolbar-actions {
      flex-wrap: wrap;
    }

    .toolbar-actions :deep(.el-input) {
      width: 100%;
    }

    .register-content {
      min-height: 620px;
    }
  }
</style>
