<!-- 挂号预约一体化工作台 -->
<template>
  <div class="register-page art-full-height">
    <div class="register-workbench">
      <aside class="schedule-sidebar art-card-xs">
        <div class="sidebar-tabs app-tab-header">
          <button
            v-for="tab in serviceTabs"
            :key="tab.value"
            class="sidebar-tab"
            :class="{ 'is-active': serviceType === tab.value }"
            type="button"
            @click="changeServiceType(tab.value)"
          >
            <span>{{ tab.label }}</span>
            <span
              v-if="tab.value === 'appointment' && upcomingAppointmentTotal > 0"
              class="sidebar-tab-badge"
            >
              {{ upcomingAppointmentTotal > 99 ? '99+' : upcomingAppointmentTotal }}
            </span>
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
              :title="day.tooltip"
              :aria-label="day.tooltip"
              :aria-pressed="day.date === selectedDate"
              @click="selectDate(day.date)"
            >
              <span>{{ day.day }}</span>
              <span v-if="day.hasRecords" class="calendar-record-dot" aria-hidden="true" />
            </button>
          </div>

          <div v-if="upcomingAppointments.length" class="appointment-notice">
            <div class="appointment-notice-head">
              <span class="notice-dot" />
              <strong>近期预约</strong>
              <small>点击日期查看</small>
            </div>
            <div class="appointment-date-chips">
              <button
                v-for="item in upcomingAppointments"
                :key="item.date"
                type="button"
                class="appointment-date-chip"
                :class="{ 'is-active': item.date === selectedDate }"
                @click="jumpToAppointmentDate(item.date)"
              >
                <span>{{ formatShortDate(item.date) }}</span>
                <em>{{ item.count }}人</em>
              </button>
            </div>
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
              v-ripple
              @click="showDialog('add')"
            >
              <ArtSvgIcon icon="ri:add-line" class="mr-1" />
              {{ t('registerWorkbench.register') }}
            </ElButton>
          </div>

          <ElScrollbar
            class="doctor-list app-scrollbar"
            v-loading="doctorLoading"
            view-style="display: block"
          >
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
          </ElScrollbar>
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

        <section class="register-content art-table-card">
          <div class="status-toolbar app-tab-header">
            <ElScrollbar class="status-tabs app-scrollbar" view-style="display: flex">
              <button
                v-for="item in statusTabs"
                :key="String(item.value)"
                type="button"
                :class="{ 'is-active': selectedStatus === item.value }"
                @click="selectStatus(item.value)"
              >
                {{ item.label }}<span>{{ item.count }}</span>
              </button>
            </ElScrollbar>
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
          </div>

          <ElTable
            v-if="viewMode === 'list'"
            v-loading="loading"
            :data="registerRows"
            row-key="id"
            height="100%"
            highlight-current-row
            :current-row-key="selectedRegisterId"
            class="registration-table"
            @row-click="(row) => (selectedRegisterId = row.id)"
          >
            <ElTableColumn :label="t('registerWorkbench.patientName')" min-width="150" fixed="left">
              <template #default="{ row }">
                <ElButton
                  link
                  type="primary"
                  class="registration-patient-link"
                  :title="t('registerWorkbench.details')"
                  @click.stop="showDialog('view', row)"
                >
                  <ArtSvgIcon icon="ri:user-3-fill" />
                  <span>{{ row.patient?.name || '--' }}</span>
                </ElButton>
              </template>
            </ElTableColumn>
            <ElTableColumn :label="t('registerWorkbench.gender')" width="64">
              <template #default="{ row }">{{ formatGender(row.patient?.gender) }}</template>
            </ElTableColumn>
            <ElTableColumn :label="t('registerWorkbench.phone')" min-width="125">
              <template #default="{ row }">{{ formatPhone(row.patient?.phone) }}</template>
            </ElTableColumn>
            <ElTableColumn :label="t('registerWorkbench.statusLabel')" width="90">
              <template #default="{ row }">
                <span class="registration-status" :class="`status-${row.status}`">
                  <i />{{
                    row.status === 3 ? t('registerWorkbench.seen') : statusConfig(row.status).text
                  }}
                </span>
              </template>
            </ElTableColumn>
            <ElTableColumn :label="t('registerWorkbench.channel')" width="75">
              <template #default="{ row }">{{
                row.register_type === 'appointment'
                  ? t('registerWorkbench.appointment')
                  : t('registerWorkbench.walkIn')
              }}</template>
            </ElTableColumn>
            <ElTableColumn
              :label="t('registerWorkbench.doctor')"
              min-width="90"
              show-overflow-tooltip
            >
              <template #default="{ row }">{{ row.doctor?.real_name || '--' }}</template>
            </ElTableColumn>
            <ElTableColumn
              :label="t('registerWorkbench.department')"
              min-width="85"
              show-overflow-tooltip
            >
              <template #default="{ row }">{{ row.department?.name || '--' }}</template>
            </ElTableColumn>
            <ElTableColumn :label="t('registerWorkbench.queueNumber')" min-width="85">
              <template #default="{ row }">{{ formatQueueNumber(row) }}</template>
            </ElTableColumn>
            <ElTableColumn :label="t('registerWorkbench.consultationFee')" min-width="80">
              <template #default="{ row }">{{ Number(row.fee || 0).toFixed(2) }}</template>
            </ElTableColumn>
            <ElTableColumn :label="t('registerWorkbench.visitType')" width="75">
              <template #default="{ row }">{{ row.visit_kind || '--' }}</template>
            </ElTableColumn>
            <ElTableColumn :label="t('registerWorkbench.visitTime')" min-width="180">
              <template #default="{ row }">{{ formatVisitTime(row) }}</template>
            </ElTableColumn>
            <ElTableColumn
              :label="t('registerWorkbench.actions')"
              :width="registerActionColumnWidth"
              align="center"
              fixed="right"
            >
              <template #default="{ row }">
                <div class="registration-row-actions" @click.stop>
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
              </template>
            </ElTableColumn>
            <template #empty
              ><ElEmpty :description="t('registerWorkbench.noRecords')" :image-size="64"
            /></template>
          </ElTable>

          <ElScrollbar
            v-else
            class="queue-board app-scrollbar"
            v-loading="loading"
            view-class="queue-board-grid"
          >
            <article
              v-for="(row, cardIndex) in registerRows"
              :key="row.id"
              class="queue-card"
              :class="`status-${statusConfig(row.status).type}`"
              :style="{ '--card-delay': `${Math.min(cardIndex, 10) * 35}ms` }"
              @click="showDialog('view', row)"
            >
              <div class="queue-card-head">
                <span class="queue-number">{{ row.queue_no || '--' }}</span>
                <span class="queue-status-pill" :class="`is-${statusConfig(row.status).type}`">
                  <span class="queue-status-dot" aria-hidden="true" />
                  <span>{{ statusConfig(row.status).text }}</span>
                </span>
              </div>

              <div class="queue-patient">
                <span class="queue-avatar">{{ row.patient?.name?.slice(0, 1) || '?' }}</span>
                <div class="queue-patient-info">
                  <strong>{{ row.patient?.name || '--' }}</strong>
                  <small>{{ row.patient?.phone || t('registerWorkbench.noPhone') }}</small>
                </div>
              </div>

              <div class="queue-meta">
                <div class="queue-meta-row">
                  <span class="queue-meta-label">
                    <ArtSvgIcon icon="ri:stethoscope-line" />
                    {{ t('registerWorkbench.doctor') }}
                  </span>
                  <span class="queue-meta-value">
                    {{ row.doctor?.real_name || '--' }}
                    <em v-if="row.department?.name"> · {{ row.department.name }}</em>
                  </span>
                </div>
                <div class="queue-meta-row">
                  <span class="queue-meta-label">
                    <ArtSvgIcon icon="ri:time-line" />
                    {{ t('registerWorkbench.expectedTime') }}
                  </span>
                  <span class="queue-meta-value is-tabular">{{ formatVisitTime(row) }}</span>
                </div>
              </div>

              <div class="queue-card-actions">
                <button
                  type="button"
                  class="queue-detail-link"
                  @click.stop="showDialog('view', row)"
                >
                  <span>{{ t('registerWorkbench.details') }}</span>
                  <ArtSvgIcon icon="ri:arrow-right-s-line" class="detail-arrow" />
                </button>
                <ElButton
                  v-if="row.status === 1 && hasAuth('REGISTER_CALL')"
                  type="primary"
                  size="small"
                  class="queue-call-btn"
                  :loading="callingIds.has(row.id)"
                  @click.stop="handleCall(row)"
                >
                  {{ t('registerWorkbench.call') }}
                </ElButton>
              </div>
            </article>
            <ElEmpty
              v-if="!loading && !registerRows.length"
              class="queue-board-empty"
              :description="t('registerWorkbench.noRecords')"
            />
          </ElScrollbar>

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
      :default-service-mode="serviceType"
      :default-visit-date="selectedDate"
      :default-doctor-id="selectedDoctorId"
      :available-doctors="doctors"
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
  import {
    fetchCancelRegister,
    fetchCallRegister,
    fetchRegisterCalendarSummary,
    fetchSearchRegisters,
    type RegisterCalendarDaySummary,
    type RegisterUpcomingAppointment
  } from '@/api/register'
  import { useSidebarBadgeStore } from '@/store/modules/sidebarBadge'
  import { fetchGetDepartmentDoctors, fetchGetDepartmentList } from '@/api/clinic'
  import RegisterDialog from './modules/register-dialog.vue'

  defineOptions({ name: 'RegisterList' })

  type ViewType = 'add' | 'edit' | 'view'
  type ServiceType = 'register' | 'appointment'
  type ViewMode = 'list' | 'board'
  type StatusValue = number | undefined
  type Department = { id: number; name: string }
  type Doctor = { id: number; real_name: string; departmentName?: string; departmentId?: number }
  type CalendarDay = {
    date: string
    day: number
    currentMonth: boolean
    isToday: boolean
    hasRecords: boolean
    tooltip: string
  }

  const { t, locale } = useI18n()
  const { hasAuth } = useAuth()
  const sidebarBadgeStore = useSidebarBadgeStore()
  const calendarSummaryDays = ref<Record<string, RegisterCalendarDaySummary>>({})
  const upcomingAppointments = ref<RegisterUpcomingAppointment[]>([])
  const upcomingAppointmentTotal = ref(0)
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
  const registerActionColumnWidth = computed(() => {
    const hasTwoActions =
      hasAuth('REGISTER_CALL') &&
      hasAuth('REGISTER_CANCEL') &&
      registerRows.value.some((row) => row.status === 1)
    return hasTwoActions ? 126 : 72
  })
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
    ...(statusCounts.value[5] || selectedStatus.value === 5
      ? [
          {
            label: t('registerWorkbench.status.followUp'),
            value: 5,
            count: statusCounts.value[5] || 0
          }
        ]
      : []),
    { label: t('registerWorkbench.status.completed'), value: 3, count: statusCounts.value[3] || 0 },
    { label: t('registerWorkbench.status.cancelled'), value: 4, count: statusCounts.value[4] || 0 }
  ])
  const calendarDays = computed<CalendarDay[]>(() => {
    const year = calendarCursor.value.getFullYear()
    const month = calendarCursor.value.getMonth()
    const first = new Date(year, month, 1)
    const cursor = new Date(year, month, 1 - first.getDay())
    return Array.from({ length: 42 }, (_, index) => {
      const date = new Date(cursor)
      date.setDate(cursor.getDate() + index)
      const dateString = formatDate(date)
      const summary = calendarSummaryDays.value[dateString]
      const appointmentCount = summary?.appointment_count || 0
      const totalCount = summary?.total || 0
      const isAppointment = serviceType.value === 'appointment'
      const count = isAppointment ? appointmentCount : Math.max(0, totalCount - appointmentCount)
      const hasRecords = count > 0
      const tooltip = hasRecords
        ? `${dateString}：${count} 条${isAppointment ? '预约' : '现场挂号'}`
        : dateString
      return {
        date: dateString,
        day: date.getDate(),
        currentMonth: date.getMonth() === month,
        isToday: dateString === today,
        hasRecords,
        tooltip
      }
    })
  })

  const formatShortDate = (dateString: string) => {
    if (dateString === today) return '今天'
    return dateString.slice(5).replace('-', '/')
  }

  let calendarRequest = 0
  async function loadCalendarSummary() {
    const request = ++calendarRequest
    const days = calendarDays.value
    if (!days.length) return
    try {
      const res = await fetchRegisterCalendarSummary({
        start_date: days[0].date,
        end_date: days[days.length - 1].date,
        doctor_id: selectedDoctorId.value
      })
      if (request !== calendarRequest) return
      calendarSummaryDays.value = res?.days || {}
      upcomingAppointments.value = res?.upcoming_appointments || []
      upcomingAppointmentTotal.value = Number(res?.upcoming_appointment_total || 0)
    } catch {
      if (request !== calendarRequest) return
      calendarSummaryDays.value = {}
      upcomingAppointments.value = []
      upcomingAppointmentTotal.value = 0
    }
  }

  const jumpToAppointmentDate = (date: string) => {
    serviceType.value = 'appointment'
    selectDate(date)
  }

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

  const periodLabel = (period: string) =>
    ['am', 'pm', 'night'].includes(period) ? t(`registerWorkbench.period.${period}`) : ''

  const formatQueueNumber = (row: any) =>
    row.queue_no ? `${periodLabel(row.time_period)}${row.queue_no}` : '--'

  const formatVisitTime = (row: any) => {
    const date = String(row.visit_date || row.register_time || '').slice(0, 10)
    const time = row.visit_time ? String(row.visit_time).slice(0, 5) : ''
    const ranges: Record<string, [string, string]> = {
      am: ['06:00', '12:00'],
      pm: ['12:00', '18:00'],
      night: ['18:00', '23:59']
    }
    const range = ranges[row.time_period]
    const display =
      row.occupies_slot === false && range
        ? `${time || range[0]}-${range[1]}`
        : time || periodLabel(row.time_period)
    return [date, display].filter(Boolean).join(' ') || '--'
  }

  const formatPhone = (phone?: string) =>
    phone ? String(phone).replace(/^(\d{3})(\d{4})(\d{4})$/, '$1 $2 $3') : '--'

  const formatGender = (gender?: number) =>
    gender === 1
      ? t('registerWorkbench.male')
      : gender === 2
        ? t('registerWorkbench.female')
        : t('registerWorkbench.genderUnknown')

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
                doctorMap.set(doctor.id, {
                  ...doctor,
                  departmentName: department.name,
                  departmentId: department.id
                })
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
      void loadCalendarSummary()
      void sidebarBadgeStore.refresh(true)
    })
  }
  const handleDialogSubmit = (record: { register_type: ServiceType; visit_date: string }) => {
    dialogVisible.value = false
    currentData.value = {}
    serviceType.value = record.register_type
    selectedDate.value = record.visit_date
    calendarCursor.value = new Date(`${record.visit_date}T00:00:00`)
    applyFilters()
    void loadCalendarSummary()
    void sidebarBadgeStore.refresh(true)
  }
  const exportCurrentPage = () => {
    if (!data.value.length) {
      ElMessage.info(t('registerWorkbench.noExportData'))
      return
    }
    const header = [
      'patientName',
      'gender',
      'phone',
      'statusLabel',
      'channel',
      'doctor',
      'department',
      'queueNumber',
      'consultationFee',
      'visitType',
      'visitTime'
    ].map((key) => t(`registerWorkbench.${key}`))
    const rows = data.value.map((row: any) => [
      row.patient?.name || '',
      formatGender(row.patient?.gender),
      formatPhone(row.patient?.phone),
      row.status === 3 ? t('registerWorkbench.seen') : statusConfig(row.status).text,
      row.register_type === 'appointment'
        ? t('registerWorkbench.appointment')
        : t('registerWorkbench.walkIn'),
      row.doctor?.real_name || '',
      row.department?.name || '',
      formatQueueNumber(row),
      Number(row.fee || 0).toFixed(2),
      row.visit_kind || '',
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
  watch(
    () => [calendarCursor.value.getFullYear(), calendarCursor.value.getMonth(), selectedDoctorId.value],
    () => {
      void loadCalendarSummary()
    }
  )
  onMounted(() => {
    void loadDoctors()
    void loadCalendarSummary()
  })
</script>

<style scoped lang="scss">
  .register-page {
    min-height: 0;
    color: var(--el-text-color-primary);
    background: transparent;
  }

  .register-workbench {
    display: grid;
    grid-template-columns: var(--art-business-sidebar-width) minmax(0, 1fr);
    height: 100%;
    min-height: 0;
    overflow: visible;
    background: transparent;
  }

  .schedule-sidebar {
    display: flex;
    flex-direction: column;
    height: 100%;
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
      background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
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

    .calendar-record-dot {
      position: absolute;
      bottom: 2px;
      left: 50%;
      width: 4px;
      height: 4px;
      border-radius: 50%;
      background: currentColor;
      transform: translateX(-50%);
    }
  }

  .sidebar-tab-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 16px;
    height: 16px;
    padding: 0 4px;
    margin-left: 5px;
    font-size: 10px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    line-height: 1;
    color: #fff;
    background: linear-gradient(135deg, #ff6370 0%, #ef4444 100%);
    border-radius: 999px;
  }

  .appointment-notice {
    padding: 8px 10px;
    margin-top: 10px;
    background: color-mix(in srgb, var(--el-color-danger) 7%, transparent);
    border: 1px solid color-mix(in srgb, var(--el-color-danger) 18%, transparent);
    border-radius: 10px;
  }

  .appointment-notice-head {
    display: flex;
    gap: 6px;
    align-items: center;
    margin-bottom: 6px;
    font-size: 11px;

    strong {
      font-weight: 600;
      color: var(--el-color-danger);
    }

    small {
      margin-left: auto;
      font-size: 10px;
      color: var(--el-text-color-secondary);
    }
  }

  .notice-dot {
    width: 6px;
    height: 6px;
    background: #ef4444;
    border-radius: 50%;
    box-shadow: 0 0 0 2px rgb(239 68 68 / 22%);
  }

  .appointment-date-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
  }

  .appointment-date-chip {
    display: inline-flex;
    gap: 4px;
    align-items: center;
    padding: 3px 7px;
    font-size: 11px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);
    cursor: pointer;
    background: color-mix(in srgb, var(--el-bg-color) 86%, transparent);
    border: 1px solid color-mix(in srgb, var(--el-color-danger) 24%, transparent);
    border-radius: 7px;
    transition: all 0.16s ease;

    em {
      font-style: normal;
      font-weight: 600;
      color: var(--el-color-danger);
    }

    &:hover {
      border-color: var(--el-color-danger);
    }

    &.is-active {
      color: #fff;
      background: var(--el-color-danger);
      border-color: var(--el-color-danger);

      em {
        color: #fff;
      }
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

    > div > strong {
      font-size: 14px;
    }

    > div > span {
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }

  .doctor-list {
    flex: 1;
    min-height: 120px;
    padding: 8px 12px;
    overflow: hidden;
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
      background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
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
    min-width: 120px;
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
    background: var(--el-fill-color);
    border: 1px solid var(--el-border-color-lighter);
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
      transition:
        color 0.18s ease,
        background-color 0.18s ease,
        box-shadow 0.18s ease;

      &:hover:not(.is-active) {
        color: var(--el-text-color-primary);
      }
    }

    button.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: var(--el-bg-color);
      box-shadow: 0 1px 3px rgb(15 23 42 / 8%);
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
    margin: 0;
    overflow: hidden;
    background: var(--default-box-color);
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
    overflow: hidden;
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

  .registration-table {
    flex: 1;
    width: 100%;
    min-height: 0;
    border: 0 !important;
    border-radius: 0 !important;
  }

  .registration-table :deep(.el-table__inner-wrapper::before),
  .registration-table :deep(.el-table__inner-wrapper::after) {
    display: none;
  }

  .registration-table :deep(.el-table__cell) {
    padding: 9px 0;
    font-size: 12px;
  }

  .registration-table :deep(.el-table__header .cell) {
    font-size: 13px;
    font-weight: 400;
    color: var(--el-text-color-secondary);
  }

  .registration-patient-link {
    display: inline-flex;
    gap: 6px;
    font-size: 13px;
    font-weight: 400;

    .art-svg-icon {
      font-size: 16px;
    }
  }

  .registration-status {
    display: inline-flex;
    gap: 5px;
    align-items: center;
    justify-content: center;
    padding: 3px 7px;
    font-size: 11px;
    font-weight: 600;
    color: var(--el-text-color-secondary);
    background: var(--el-fill-color);
    border-radius: 5px;

    i {
      width: 5px;
      height: 5px;
      background: currentcolor;
      border-radius: 50%;
    }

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
    flex: 1;
    min-height: 0;
    overflow: hidden;
    background: transparent;

    :deep(.queue-board-grid) {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(264px, 1fr));
      gap: 14px;
      align-content: start;
      padding: 16px;
    }
  }

  .queue-board-empty {
    grid-column: 1 / -1;
  }

  .queue-card {
    --card-ease: cubic-bezier(0.22, 1, 0.36, 1);
    --card-spring: cubic-bezier(0.34, 1.56, 0.64, 1);

    position: relative;
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 16px;
    overflow: hidden;
    cursor: pointer;
    background: color-mix(in srgb, var(--el-bg-color) 90%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) + 2px);
    box-shadow: 0 1px 2px rgb(15 23 42 / 4%);
    transition:
      transform 0.32s var(--card-ease),
      border-color 0.28s var(--card-ease),
      box-shadow 0.32s var(--card-ease),
      opacity 0.28s var(--card-ease);
    animation: queue-card-enter 0.42s var(--card-ease) var(--card-delay, 0ms) both;

    &::before {
      position: absolute;
      inset: 0 16px auto;
      height: 2px;
      pointer-events: none;
      content: '';
      background: linear-gradient(
        90deg,
        transparent,
        var(--el-color-primary),
        transparent
      );
      opacity: 0;
      transform: scaleX(0.35);
      transition:
        transform 0.36s var(--card-ease),
        opacity 0.28s var(--card-ease);
    }

    &:hover {
      border-color: color-mix(in srgb, var(--el-color-primary) 34%, var(--el-border-color-lighter));
      box-shadow:
        0 10px 24px -10px color-mix(in srgb, var(--el-color-primary) 22%, rgb(15 23 42 / 14%)),
        0 2px 6px rgb(15 23 42 / 4%);
      transform: translateY(-3px);

      &::before {
        opacity: 0.9;
        transform: scaleX(1);
      }

      .queue-avatar {
        transform: scale(1.05);
      }

      .queue-detail-link {
        color: var(--el-color-primary);
      }

      .detail-arrow {
        transform: translateX(3px);
      }
    }

    &:active {
      transform: translateY(-1px) scale(0.992);
      transition-duration: 0.12s;
      transition-timing-function: cubic-bezier(0.2, 0, 0, 1);
    }

    &.status-info {
      opacity: 0.84;

      &:hover {
        opacity: 1;
      }

      .queue-number {
        color: var(--el-text-color-secondary);
      }

      .queue-avatar {
        color: var(--el-text-color-secondary);
        background: var(--el-fill-color);
      }
    }
  }

  @keyframes queue-card-enter {
    from {
      opacity: 0;
      transform: translateY(10px) scale(0.985);
    }

    to {
      opacity: 1;
      transform: translateY(0) scale(1);
    }
  }

  .queue-card-head,
  .queue-patient,
  .queue-card-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .queue-number {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 20px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    line-height: 1;
    letter-spacing: -0.02em;
    color: var(--el-color-primary);
  }

  .queue-status-pill {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 500;
    line-height: 1;
    border-radius: 999px;

    .queue-status-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
    }

    &.is-warning {
      color: var(--el-color-warning);
      background: color-mix(in srgb, var(--el-color-warning) 12%, transparent);

      .queue-status-dot {
        background: var(--el-color-warning);
      }
    }

    &.is-primary {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);

      .queue-status-dot {
        background: var(--el-color-primary);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--el-color-primary) 22%, transparent);
      }
    }

    &.is-success {
      color: var(--el-color-success);
      background: color-mix(in srgb, var(--el-color-success) 12%, transparent);

      .queue-status-dot {
        background: var(--el-color-success);
      }
    }

    &.is-info,
    &.is-danger {
      color: var(--el-text-color-secondary);
      background: var(--el-fill-color-light);

      .queue-status-dot {
        background: var(--el-text-color-placeholder);
      }
    }
  }

  .queue-patient {
    gap: 12px;
    justify-content: flex-start;
  }

  .queue-avatar {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 40px;
    height: 40px;
    font-size: 15px;
    font-weight: 600;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 11%, transparent);
    border-radius: 12px;
    transition: transform 0.34s var(--card-spring);
  }

  .queue-patient-info {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 3px;
    min-width: 0;

    strong {
      overflow: hidden;
      font-size: 15px;
      font-weight: 600;
      line-height: 1.3;
      color: var(--el-text-color-primary);
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    small {
      font-size: 12px;
      font-variant-numeric: tabular-nums;
      color: var(--el-text-color-secondary);
    }
  }

  .queue-meta {
    display: flex;
    flex-direction: column;
    gap: 7px;
    padding: 10px 12px;
    background: color-mix(in srgb, var(--el-fill-color-light) 72%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .queue-meta-row {
    display: flex;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
    line-height: 1.4;
  }

  .queue-meta-label {
    display: inline-flex;
    flex-shrink: 0;
    gap: 5px;
    align-items: center;
    color: var(--el-text-color-secondary);
  }

  .queue-meta-value {
    overflow: hidden;
    font-weight: 500;
    color: var(--el-text-color-primary);
    text-align: right;
    text-overflow: ellipsis;
    white-space: nowrap;

    em {
      font-style: normal;
      font-weight: 400;
      color: var(--el-text-color-secondary);
    }

    &.is-tabular {
      font-variant-numeric: tabular-nums;
    }
  }

  .queue-card-actions {
    gap: 8px;
    padding-top: 2px;
    margin-top: auto;
  }

  .queue-detail-link {
    display: inline-flex;
    gap: 2px;
    align-items: center;
    padding: 4px 0;
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: transparent;
    border: 0;
    transition: color 0.24s var(--card-ease);

    .detail-arrow {
      font-size: 16px;
      transition: transform 0.3s var(--card-spring);
    }
  }

  .queue-call-btn {
    border-radius: 8px;
    transition: transform 0.18s var(--card-ease);

    &:active {
      transform: scale(0.95);
    }
  }

  @media (prefers-reduced-motion: reduce) {
    .queue-card,
    .queue-card::before,
    .queue-avatar,
    .queue-detail-link,
    .detail-arrow {
      animation: none;
      transition: none;
    }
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
