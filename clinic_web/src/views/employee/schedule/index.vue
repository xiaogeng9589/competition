<template>
  <div class="employee-schedule-page art-full-height" v-loading="loading">
    <section class="schedule-toolbar">
      <div class="toolbar">
        <ElSelect v-model="query.dept_id" placeholder="按科室筛选" clearable style="width: 180px" @change="onDeptChange">
          <ElOption v-for="d in deptList" :key="d.id" :label="d.name" :value="d.id" />
        </ElSelect>
        <ElSelect v-model="query.doctor_id" placeholder="按医生筛选" clearable filterable style="width: 200px" @change="onDoctorChange">
          <ElOption v-for="d in doctorList" :key="d.id" :label="d.real_name || d.username" :value="d.id" />
        </ElSelect>
        <ElDatePicker
          v-if="activeView === 'month'"
          v-model="calendarDate"
          type="month"
          placeholder="跳转月份"
          :clearable="false"
          style="width: 140px"
        />
        <ElButton type="primary" @click="onSearch">查询</ElButton>
        <ElButton v-if="canManage" @click="openWeeklyConfig">班次管理</ElButton>
        <ElButton v-if="canManage" @click="copyLastWeek">复制上周排班</ElButton>
        <ElButton v-if="canManage" @click="openBatchDialog('batch')">批量排班</ElButton>
        <ElButton v-if="canManage" type="warning" @click="openBatchDialog('rest')">一键设为休息</ElButton>
      </div>
    </section>

    <ElAlert v-if="loadError" type="error" :closable="false" class="schedule-error">
      <template #title>排班加载失败 <ElButton type="primary" link @click="initialize">重试</ElButton></template>
    </ElAlert>

    <section class="schedule-board">
      <ElTabs v-model="activeView" @tab-change="onViewChange">
        <!-- 月视图：Element Plus 日历组件展示整个月排班 -->
        <ElTabPane label="月视图" name="month">
          <div class="calendar-wrapper">
            <ElCalendar v-model="calendarDate" class="schedule-calendar">
              <template #header>
                <div class="calendar-custom-header">
                  <div class="header-left">
                    <span class="calendar-title">{{ formatCalendarTitle(calendarDate) }}</span>
                    <span v-if="query.doctor_id" class="calendar-subtitle">（已筛选：{{ currentDoctorName }}）</span>
                    <span v-else class="calendar-subtitle">（全门诊医生排班总览）</span>
                  </div>
                  <div class="header-right">
                    <div class="schedule-legend">
                      <span class="legend-item"><i class="legend-dot work"></i>出诊</span>
                      <span class="legend-item"><i class="legend-dot rest"></i>休息</span>
                      <span class="legend-item"><i class="legend-dot stop"></i>停诊</span>
                      <span class="legend-item"><i class="legend-badge-mini">临</i>临时排班</span>
                    </div>
                    <ElButtonGroup>
                      <ElButton size="small" @click="changeCalendarMonth(-1)">上个月</ElButton>
                      <ElButton size="small" @click="goCalendarToday">本月</ElButton>
                      <ElButton size="small" @click="changeCalendarMonth(1)">下个月</ElButton>
                    </ElButtonGroup>
                  </div>
                </div>
              </template>
              <template #date-cell="{ data }">
                <div
                  class="calendar-cell-content"
                  :class="{
                    'is-today': data.day === todayStr,
                    'is-past': data.day < todayStr,
                    'not-current-month': data.type !== 'current-month',
                    'is-clickable': canManage || (query.doctor_id ? !!getDoctorSchedule(data.day) : getDoctorsOnDate(data.day).length > 0)
                  }"
                  @click="onCalendarCellClick(data.day)"
                >
                  <div class="cell-top-bar">
                    <span class="day-num">{{ Number(data.day.slice(8)) }}</span>
                    <span v-if="data.day === todayStr" class="today-badge">今日</span>
                    <span
                      v-if="query.doctor_id && getDoctorSchedule(data.day)?.source === 'temporary'"
                      class="temp-mark"
                      title="临时排班"
                    >临</span>
                  </div>

                  <div class="cell-body">
                    <!-- 筛选了具体医生时 -->
                    <template v-if="query.doctor_id">
                      <template v-if="getDoctorSchedule(data.day)">
                        <div v-if="getDoctorSchedule(data.day).status === 1" class="shifts-list">
                          <div
                            v-for="s in visibleShifts(getDoctorSchedule(data.day))"
                            :key="s.key"
                            class="shift-pill"
                            :class="s.key"
                          >
                            <span class="shift-name">{{ s.label }}</span>
                            <span class="shift-limit">号 {{ s.limit }}</span>
                          </div>
                          <span v-if="!visibleShifts(getDoctorSchedule(data.day)).length" class="empty-shift-text">未设时段</span>
                        </div>
                        <div v-else-if="getDoctorSchedule(data.day).status === 2" class="status-pill rest">
                          <span>休息</span>
                        </div>
                        <div v-else-if="getDoctorSchedule(data.day).status === 3" class="status-pill stop">
                          <span>停诊</span>
                        </div>
                      </template>
                      <div v-else class="no-schedule-box">
                        <span class="placeholder-text">{{ canManage && data.day >= todayStr ? '+ 设置排班' : '未排班' }}</span>
                      </div>
                    </template>

                    <!-- 未选医生时，展示该天所有医生的排班列表 -->
                    <template v-else>
                      <div v-if="getDoctorsOnDate(data.day).length" class="doc-schedule-list">
                        <div
                          v-for="item in getDoctorsOnDate(data.day).slice(0, 3)"
                          :key="item.doctor_id"
                          class="doc-schedule-item"
                          :class="item.status === 1 ? 'is-work' : 'is-rest'"
                          @click.stop="openWeekCellDialog(findDoctorById(item.doctor_id), data.day)"
                        >
                          <span class="doc-name">{{ item.doctor_name }}</span>
                          <span class="doc-shift">{{ formatDoctorShiftSummary(item) }}</span>
                          <span v-if="item.source === 'temporary'" class="mini-temp">临</span>
                        </div>
                        <div v-if="getDoctorsOnDate(data.day).length > 3" class="more-docs-tag">
                          +{{ getDoctorsOnDate(data.day).length - 3 }} 位医生
                        </div>
                      </div>
                      <div v-else class="no-schedule-box">
                        <span class="placeholder-text">{{ canManage && data.day >= todayStr ? '+ 排班' : '无排班' }}</span>
                      </div>
                    </template>
                  </div>
                </div>
              </template>
            </ElCalendar>
          </div>
        </ElTabPane>

        <!-- 周视图：表格展示 -->
        <ElTabPane label="周视图" name="week">
          <div class="week-nav-bar">
            <ElButton text size="small" @click="changeWeek(-1)">&#8249;</ElButton>
            <span class="week-range-label">{{ weekRangeLabel }}</span>
            <ElButton text size="small" @click="changeWeek(1)">&#8250;</ElButton>
            <ElButton size="small" @click="goThisWeek">本周</ElButton>
          </div>
          <div class="week-table-wrap">
            <table class="week-table">
              <thead>
                <tr>
                  <th class="doctor-col">医生</th>
                  <th v-for="d in weekDates" :key="d.date" :class="{ 'col-today': d.isToday }">
                    <div>周{{ d.weekLabel }}</div>
                    <div class="week-date-sub">{{ d.date.slice(5) }}</div>
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!weekDoctorList.length"><td colspan="8" class="empty-row">暂无医生，请先在诊所中添加医生</td></tr>
                <tr v-for="doc in weekDoctorList" :key="doc.id">
                  <td class="doctor-col">{{ doc.real_name || doc.username }}</td>
                  <td v-for="d in weekDates" :key="d.date" class="schedule-cell"
                    :class="{
                      'col-today': d.isToday,
                      'cell-past': d.date < todayStr,
                      'cell-clickable': canManage || !!weekMap[doc.id]?.[d.date]
                    }"
                    @click="(canManage ? d.date >= todayStr : !!weekMap[doc.id]?.[d.date]) && openWeekCellDialog(doc, d.date)">
                    <template v-if="weekMap[doc.id]?.[d.date]">
                      <template v-if="weekMap[doc.id][d.date].status === 1">
                        <div v-for="shift in visibleShifts(weekMap[doc.id][d.date])" :key="shift.key" class="shift-line">
                          <span>{{ shift.label }}</span><small>号 {{ shift.limit }}</small>
                        </div>
                        <span v-if="!visibleShifts(weekMap[doc.id][d.date]).length" class="unset-shift">未设班次</span>
                      </template>
                      <span v-else class="shift-tag tag-rest">{{ shiftLabel(weekMap[doc.id][d.date]) }}</span>
                      <span v-if="weekMap[doc.id][d.date].source === 'temporary'" class="temp-mark">临</span>
                    </template>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </ElTabPane>
      </ElTabs>
    </section>

    <!-- 选择医生弹窗（未筛选医生点击单元格时） -->
    <ElDialog v-model="selectDoctorVisible" title="选择排班医生" width="420px">
      <ElForm label-width="80px">
        <ElFormItem label="排班日期">
          <ElTag type="info">{{ selectedCellDate }}</ElTag>
        </ElFormItem>
        <ElFormItem label="选择医生" required>
          <ElSelect v-model="selectedDoctorId" placeholder="请选择医生" style="width: 100%">
            <ElOption
              v-for="d in doctorList"
              :key="d.id"
              :label="d.real_name || d.username"
              :value="d.id"
            />
          </ElSelect>
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="selectDoctorVisible = false">取消</ElButton>
        <ElButton type="primary" :disabled="!selectedDoctorId" @click="confirmDoctorForDate">下一步</ElButton>
      </template>
    </ElDialog>

    <ElDialog v-model="weeklyVisible" title="固定周排班设置" width="920px">
      <ElTable :data="weeklyForm" border>
        <ElTableColumn label="星期" width="90">
          <template #default="{ row }">{{ weekLabel(row.weekday) }}</template>
        </ElTableColumn>
        <ElTableColumn label="上午" width="220"><template #default="{ row }">
            <div class="slot-cell">
              <ElTimePicker v-model="row.am_start" value-format="HH:mm" format="HH:mm" /> -
              <ElTimePicker v-model="row.am_end" value-format="HH:mm" format="HH:mm" />
              <ElButton v-for="p in timePresets.am" :key="p.label" link size="small" @click="applyPreset(row, 'am', p)">
                {{ p.label }}</ElButton>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn label="下午" width="220"><template #default="{ row }">
            <div class="slot-cell">
              <ElTimePicker v-model="row.pm_start" value-format="HH:mm" format="HH:mm" /> -
              <ElTimePicker v-model="row.pm_end" value-format="HH:mm" format="HH:mm" />
              <ElButton v-for="p in timePresets.pm" :key="p.label" link size="small" @click="applyPreset(row, 'pm', p)">
                {{ p.label }}</ElButton>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn label="晚上" width="220"><template #default="{ row }">
            <div class="slot-cell">
              <ElTimePicker v-model="row.night_start" value-format="HH:mm" format="HH:mm" /> -
              <ElTimePicker v-model="row.night_end" value-format="HH:mm" format="HH:mm" />
              <ElButton v-for="p in timePresets.night" :key="p.label" link size="small"
                @click="applyPreset(row, 'night', p)">{{ p.label }}</ElButton>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn label="状态" width="140">
          <template #default="{ row }">
            <ElSelect v-model="row.status">
              <ElOption label="正常出诊" :value="1" />
              <ElOption label="休息停诊" :value="2" />
            </ElSelect>
          </template>
        </ElTableColumn>
        <ElTableColumn label="备注" min-width="180"><template #default="{ row }">
            <ElInput v-model="row.remark" />
          </template>
        </ElTableColumn>
      </ElTable>
      <template #footer>
        <ElButton @click="weeklyVisible = false">{{ canManage ? '取消' : '关闭' }}</ElButton>
        <ElButton v-if="canManage" type="primary" @click="saveWeekly">保存固定周排班</ElButton>
      </template>
    </ElDialog>

    <ElDialog
      v-model="tempVisible"
      :title="canManage ? (tempDoctorLabel ? `临时单日排班 - ${tempDoctorLabel}` : '临时单日排班') : (tempDoctorLabel ? `排班详情 - ${tempDoctorLabel}` : '排班详情')"
      width="720px"
    >
      <ElForm :model="tempForm" label-width="95px" :disabled="!canManage">
        <ElFormItem label="日期">
          <ElDatePicker v-model="tempForm.schedule_date" type="date" value-format="YYYY-MM-DD" :disabled="!canManage" />
        </ElFormItem>
        <ElFormItem label="上午时段">
          <ElTimePicker v-model="tempForm.am_start" value-format="HH:mm" format="HH:mm" /> -
          <ElTimePicker v-model="tempForm.am_end" value-format="HH:mm" format="HH:mm" />
          <div v-if="canManage" class="preset-row">
            <ElButton v-for="p in timePresets.am" :key="p.label" link size="small"
              @click="applyPreset(tempForm, 'am', p)">
              {{ p.label }}</ElButton>
          </div>
        </ElFormItem>
        <ElFormItem label="下午时段">
          <ElTimePicker v-model="tempForm.pm_start" value-format="HH:mm" format="HH:mm" /> -
          <ElTimePicker v-model="tempForm.pm_end" value-format="HH:mm" format="HH:mm" />
          <div v-if="canManage" class="preset-row">
            <ElButton v-for="p in timePresets.pm" :key="p.label" link size="small"
              @click="applyPreset(tempForm, 'pm', p)">
              {{ p.label }}</ElButton>
          </div>
        </ElFormItem>
        <ElFormItem label="晚上时段">
          <ElTimePicker v-model="tempForm.night_start" value-format="HH:mm" format="HH:mm" /> -
          <ElTimePicker v-model="tempForm.night_end" value-format="HH:mm" format="HH:mm" />
          <div v-if="canManage" class="preset-row">
            <ElButton v-for="p in timePresets.night" :key="p.label" link size="small"
              @click="applyPreset(tempForm, 'night', p)">{{ p.label }}</ElButton>
          </div>
        </ElFormItem>
        <ElFormItem label="状态">
          <ElSelect v-model="tempForm.status" style="width:100%">
            <ElOption label="正常出诊" :value="1" />
            <ElOption label="临时停诊" :value="3" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="备注">
          <ElInput v-model="tempForm.remark" type="textarea" />
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="tempVisible = false">{{ canManage ? '取消' : '关闭' }}</ElButton>
        <ElButton v-if="canManage" type="primary" @click="saveTemp">保存</ElButton>
      </template>
    </ElDialog>

    <ElDialog v-model="batchVisible" :title="batchMode === 'batch' ? '批量排班' : '一键设为休息'" width="560px">
      <ElForm :model="batchForm" label-width="90px">
        <ElFormItem label="日期范围">
          <ElDatePicker v-model="batchDateRange" type="daterange" value-format="YYYY-MM-DD" />
        </ElFormItem>
        <ElFormItem label="生效星期">
          <ElCheckboxGroup v-model="batchForm.weekdays">
            <ElCheckbox v-for="i in 7" :key="i" :label="i">{{ weekLabel(i) }}</ElCheckbox>
          </ElCheckboxGroup>
        </ElFormItem>
        <template v-if="batchMode === 'batch'">
          <ElFormItem label="上午">
            <ElTimePicker v-model="batchForm.am_start" value-format="HH:mm" format="HH:mm" /> -
            <ElTimePicker v-model="batchForm.am_end" value-format="HH:mm" format="HH:mm" />
            <div class="preset-row">
              <ElButton v-for="p in timePresets.am" :key="p.label" link size="small"
                @click="applyPreset(batchForm, 'am', p)">{{ p.label }}</ElButton>
            </div>
          </ElFormItem>
          <ElFormItem label="下午">
            <ElTimePicker v-model="batchForm.pm_start" value-format="HH:mm" format="HH:mm" /> -
            <ElTimePicker v-model="batchForm.pm_end" value-format="HH:mm" format="HH:mm" />
            <div class="preset-row">
              <ElButton v-for="p in timePresets.pm" :key="p.label" link size="small"
                @click="applyPreset(batchForm, 'pm', p)">{{ p.label }}</ElButton>
            </div>
          </ElFormItem>
          <ElFormItem label="晚上">
            <ElTimePicker v-model="batchForm.night_start" value-format="HH:mm" format="HH:mm" /> -
            <ElTimePicker v-model="batchForm.night_end" value-format="HH:mm" format="HH:mm" />
            <div class="preset-row">
              <ElButton v-for="p in timePresets.night" :key="p.label" link size="small"
                @click="applyPreset(batchForm, 'night', p)">{{ p.label }}</ElButton>
            </div>
          </ElFormItem>
        </template>
        <ElFormItem label="备注">
          <ElInput v-model="batchForm.remark" />
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="batchVisible = false">取消</ElButton>
        <ElButton type="primary" @click="submitBatch">提交</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useWorkspaceStore } from '@/store/modules/workspace'
import { fetchGetDepartmentList, fetchGetDepartmentDoctors } from '@/api/clinic'
import {
  fetchBatchSetSchedule,
  fetchCopyLastWeek,
  fetchDeleteTempSchedule,
  fetchGetMergedSchedules,
  fetchGetWeeklySchedules,
  fetchOneClickRest,
  fetchSaveTempSchedule,
  fetchSaveWeeklySchedules,
  fetchScheduleDoctors,
  type ScheduleDoctor
} from '@/api/employee-schedule'

defineOptions({ name: 'EmployeeSchedule' })

const props = withDefaults(
  defineProps<{
    slotLimits?: { morning_slots: number; afternoon_slots: number; evening_slots: number }
    editable?: boolean
  }>(),
  {
    slotLimits: () => ({ morning_slots: 8, afternoon_slots: 12, evening_slots: 6 }),
    editable: undefined
  }
)

const workspace = useWorkspaceStore()
const canManage = computed(() => {
  if (props.editable !== undefined) {
    return props.editable
  }
  if (workspace.type === 'clinic') {
    return ['ADMIN', 'DOCTOR_ADMIN'].includes(workspace.role?.code || '') || workspace.permissions.includes('EMPLOYEE_SCHEDULE')
  }
  return workspace.permissions.includes('EMPLOYEE_SCHEDULE')
})

const loading = ref(false)
const loadError = ref(false)
const activeView = ref<'month' | 'week'>('month')
const calendarDate = ref<Date>(new Date())
const deptList = ref<any[]>([])
const doctorList = ref<any[]>([])
const allDoctors = ref<ScheduleDoctor[]>([])
const records = ref<any[]>([])
const weekStart = ref<Date>((() => {
  const t = new Date()
  const w = t.getDay() || 7
  t.setDate(t.getDate() - w + 1)
  t.setHours(0, 0, 0, 0)
  return t
})())
const weekRecords = ref<any[]>([])
const tempDoctorId = ref<number | undefined>(undefined)
const tempDoctorLabel = ref('')

const query = reactive({ doctor_id: undefined as number | undefined, dept_id: undefined as number | undefined })

const selectDoctorVisible = ref(false)
const selectedCellDate = ref('')
const selectedDoctorId = ref<number | undefined>(undefined)

const weeklyVisible = ref(false)
const weeklyForm = ref(
  Array.from({ length: 7 }, (_, i) => ({
    weekday: i + 1,
    am_start: '',
    am_end: '',
    pm_start: '',
    pm_end: '',
    night_start: '',
    night_end: '',
    status: 1,
    remark: ''
  }))
)

const tempVisible = ref(false)
const tempForm = reactive<any>({
  id: undefined,
  schedule_date: '',
  am_start: '',
  am_end: '',
  pm_start: '',
  pm_end: '',
  night_start: '',
  night_end: '',
  status: 1,
  remark: ''
})

const batchVisible = ref(false)
const batchMode = ref<'batch' | 'rest'>('batch')
const batchDateRange = ref<[string, string] | []>([])
const batchForm = reactive<any>({
  weekdays: [1, 2, 3, 4, 5],
  am_start: '',
  am_end: '',
  pm_start: '',
  pm_end: '',
  night_start: '',
  night_end: '',
  remark: ''
})

const fmtD = (d: Date) =>
  `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const todayStr = fmtD(new Date())

const recordsByDate = computed(() => {
  const map: Record<string, any[]> = {}
  records.value.forEach((r) => {
    if (!map[r.date]) map[r.date] = []
    map[r.date].push(r)
  })
  return map
})

const findDoctorById = (id: number) => {
  return doctorList.value.find((d) => d.id === id) || { id, real_name: '', username: '' }
}

const currentDoctorName = computed(() => {
  if (!query.doctor_id) return ''
  const doc = findDoctorById(query.doctor_id)
  return doc.real_name || doc.username || ''
})

const getDoctorSchedule = (day: string) => {
  if (!query.doctor_id) return null
  return records.value.find((r) => r.doctor_id === query.doctor_id && r.date === day) || null
}

const getDoctorsOnDate = (day: string) => {
  return recordsByDate.value[day] || []
}

const formatCalendarTitle = (d: Date) => {
  return `${d.getFullYear()} 年 ${d.getMonth() + 1} 月`
}

const changeCalendarMonth = (delta: number) => {
  const d = new Date(calendarDate.value)
  d.setDate(1)
  d.setMonth(d.getMonth() + delta)
  calendarDate.value = d
}

const goCalendarToday = () => {
  calendarDate.value = new Date()
}

const formatDoctorShiftSummary = (row: any) => {
  if (!row) return ''
  if (row.status === 2) return '休息'
  if (row.status === 3) return '停诊'
  const hasAm = !!row.am_start && !!row.am_end
  const hasPm = !!row.pm_start && !!row.pm_end
  const hasNight = !!row.night_start && !!row.night_end
  if (hasAm && hasPm && hasNight) return '全天+夜'
  if (hasAm && hasPm) return '全天'
  if (hasAm) return '上午'
  if (hasPm) return '下午'
  if (hasNight) return '晚上'
  return '出诊'
}

const weekDates = computed(() =>
  Array.from({ length: 7 }, (_, i) => {
    const d = new Date(weekStart.value)
    d.setDate(d.getDate() + i)
    const date = fmtD(d)
    return { date, weekLabel: ['一', '二', '三', '四', '五', '六', '日'][i], isToday: date === todayStr }
  })
)

const weekRangeLabel = computed(() =>
  weekDates.value.length ? `${weekDates.value[0].date} ~ ${weekDates.value[6].date}` : ''
)

const weekDoctorList = computed(() =>
  query.doctor_id ? doctorList.value.filter((d) => d.id === query.doctor_id) : doctorList.value
)

const weekMap = computed(() => {
  const map: Record<number, Record<string, any>> = {}
  weekRecords.value.forEach((r) => {
    if (!map[r.doctor_id]) map[r.doctor_id] = {}
    map[r.doctor_id][r.date] = r
  })
  return map
})

const weekLabel = (n: number) => ['一', '二', '三', '四', '五', '六', '日'][n - 1] || '-'

const timePresets = {
  am: [
    { label: '8:00-12:00', start: '08:00', end: '12:00' },
    { label: '8:30-12:00', start: '08:30', end: '12:00' },
    { label: '9:00-12:00', start: '09:00', end: '12:00' }
  ],
  pm: [
    { label: '14:00-17:30', start: '14:00', end: '17:30' },
    { label: '14:00-18:00', start: '14:00', end: '18:00' },
    { label: '13:30-17:00', start: '13:30', end: '17:00' }
  ],
  night: [
    { label: '18:30-21:00', start: '18:30', end: '21:00' },
    { label: '19:00-21:30', start: '19:00', end: '21:30' },
    { label: '18:00-20:00', start: '18:00', end: '20:00' }
  ]
} as const

const applyPreset = (obj: any, slot: 'am' | 'pm' | 'night', preset: { start: string; end: string }) => {
  obj[`${slot}_start`] = preset.start
  obj[`${slot}_end`] = preset.end
}

const shiftLabel = (r: any) => {
  if (!r) return ''
  if (r.status === 2) return '休息'
  if (r.status === 3) return '停诊'
  const hasAm = !!r.am_start, hasPm = !!r.pm_start, hasNight = !!r.night_start
  if (hasAm && hasPm && hasNight) return '全天+夜'
  if (hasAm && hasPm) return '全天'
  if (hasAm) return '上午班'
  if (hasPm) return '下午班'
  if (hasNight) return '晚上班'
  return '出诊'
}

const visibleShifts = (row: any) =>
  [
    { key: 'am', label: '上午班', limit: props.slotLimits.morning_slots, active: !!row.am_start && !!row.am_end },
    { key: 'pm', label: '下午班', limit: props.slotLimits.afternoon_slots, active: !!row.pm_start && !!row.pm_end },
    { key: 'night', label: '晚上班', limit: props.slotLimits.evening_slots, active: !!row.night_start && !!row.night_end }
  ].filter((shift) => shift.active)

const getCalendarRange = (date: Date) => {
  const y = date.getFullYear()
  const m = date.getMonth()
  const firstDay = new Date(y, m, 1)
  const dayOfWeek = firstDay.getDay() || 7
  const startDate = new Date(firstDay)
  startDate.setDate(startDate.getDate() - (dayOfWeek - 1))

  const lastDay = new Date(y, m + 1, 0)
  const lastDayOfWeek = lastDay.getDay() || 7
  const endDate = new Date(lastDay)
  endDate.setDate(endDate.getDate() + (7 - lastDayOfWeek))

  return [fmtD(startDate), fmtD(endDate)] as [string, string]
}

const loadBase = async () => {
  const [deptRes, doctorRes] = await Promise.all([
    fetchGetDepartmentList({ page: 1, size: 100 }),
    fetchScheduleDoctors()
  ])
  deptList.value = (deptRes as any).list || []
  allDoctors.value = doctorRes.list || []
  doctorList.value = allDoctors.value
}

const onDeptChange = async () => {
  query.doctor_id = undefined
  if (!query.dept_id) {
    doctorList.value = allDoctors.value
  } else {
    const res = await fetchGetDepartmentDoctors(query.dept_id)
    doctorList.value = (res as any).list || []
  }
  if (activeView.value === 'month') loadMerged()
  else loadWeekData()
}

const onDoctorChange = () => {
  if (activeView.value === 'month') loadMerged()
  else loadWeekData()
}

const onSearch = () => {
  if (activeView.value === 'month') loadMerged()
  else loadWeekData()
}

const loadMerged = async () => {
  const range = getCalendarRange(calendarDate.value)
  loading.value = true
  try {
    const res = (await fetchGetMergedSchedules({
      doctor_id: query.doctor_id,
      dept_id: query.dept_id,
      start_date: range[0],
      end_date: range[1]
    })) as any
    records.value = (res.list || []).sort((a: any, b: any) => String(a.date).localeCompare(String(b.date)))
  } finally {
    loading.value = false
  }
}

const openWeeklyConfig = async () => {
  if (!query.doctor_id) return ElMessage.warning('请先选择医生')
  const res = (await fetchGetWeeklySchedules({ doctor_id: query.doctor_id })) as any
  const map = new Map((res.list || []).map((r: any) => [r.weekday, r]))
  weeklyForm.value = Array.from({ length: 7 }, (_, i) => {
    const row: any = map.get(i + 1)
    return {
      weekday: i + 1,
      am_start: row?.am_start?.slice(0, 5) || '',
      am_end: row?.am_end?.slice(0, 5) || '',
      pm_start: row?.pm_start?.slice(0, 5) || '',
      pm_end: row?.pm_end?.slice(0, 5) || '',
      night_start: row?.night_start?.slice(0, 5) || '',
      night_end: row?.night_end?.slice(0, 5) || '',
      status: row?.status || 1,
      remark: row?.remark || ''
    }
  })
  weeklyVisible.value = true
}

const saveWeekly = async () => {
  if (!query.doctor_id) return
  await fetchSaveWeeklySchedules({ doctor_id: query.doctor_id, dept_id: query.dept_id, items: weeklyForm.value })
  ElMessage.success('固定周排班保存成功')
  weeklyVisible.value = false
  if (activeView.value === 'week') loadWeekData()
  else loadMerged()
}

const openTempDialog = (row: any, doctor?: { id: number; name: string }) => {
  tempDoctorId.value = doctor?.id ?? query.doctor_id
  tempDoctorLabel.value = doctor?.name ?? ''
  Object.assign(tempForm, {
    id: row.source === 'temporary' ? row.id : undefined,
    schedule_date: row.date,
    am_start: row.am_start?.slice(0, 5) || '',
    am_end: row.am_end?.slice(0, 5) || '',
    pm_start: row.pm_start?.slice(0, 5) || '',
    pm_end: row.pm_end?.slice(0, 5) || '',
    night_start: row.night_start?.slice(0, 5) || '',
    night_end: row.night_end?.slice(0, 5) || '',
    status: row.source === 'temporary' ? row.status : 1,
    remark: row.remark || ''
  })
  tempVisible.value = true
}

const saveTemp = async () => {
  const docId = tempDoctorId.value ?? query.doctor_id
  if (!docId) return ElMessage.warning('请先选择医生')
  await fetchSaveTempSchedule({ ...tempForm, doctor_id: docId, dept_id: query.dept_id })
  ElMessage.success('临时排班保存成功')
  tempVisible.value = false
  if (activeView.value === 'week') loadWeekData()
  else loadMerged()
}

const mondayOf = (d: Date) => {
  const t = new Date(d)
  const w = t.getDay() || 7
  t.setDate(t.getDate() - w + 1)
  return `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`
}

const copyLastWeek = async () => {
  if (!query.doctor_id) return ElMessage.warning('请先选择医生')
  await ElMessageBox.confirm('将把上周排班复制到本周，已有的本周临时排班会被覆盖，确认继续？', '复制上周排班', {
    type: 'warning'
  })
  await fetchCopyLastWeek({ doctor_id: query.doctor_id, week_start: mondayOf(weekStart.value) })
  ElMessage.success('复制上周排班成功')
  if (activeView.value === 'week') loadWeekData()
  else loadMerged()
}

const openBatchDialog = (mode: 'batch' | 'rest') => {
  if (!query.doctor_id) return ElMessage.warning('请先选择医生')
  batchMode.value = mode
  batchVisible.value = true
}

const submitBatch = async () => {
  if (batchDateRange.value.length !== 2 || !query.doctor_id) return ElMessage.warning('请补全参数')
  const payload = {
    doctor_id: query.doctor_id,
    dept_id: query.dept_id,
    start_date: batchDateRange.value[0],
    end_date: batchDateRange.value[1],
    weekdays: batchForm.weekdays,
    am_start: batchForm.am_start,
    am_end: batchForm.am_end,
    pm_start: batchForm.pm_start,
    pm_end: batchForm.pm_end,
    night_start: batchForm.night_start,
    night_end: batchForm.night_end,
    remark: batchForm.remark
  }
  if (batchMode.value === 'batch') await fetchBatchSetSchedule({ ...payload, status: 1 })
  else await fetchOneClickRest(payload)
  ElMessage.success('操作成功')
  batchVisible.value = false
  if (activeView.value === 'week') loadWeekData()
  else loadMerged()
}

const loadWeekData = async () => {
  loading.value = true
  try {
    const res = (await fetchGetMergedSchedules({
      doctor_id: query.doctor_id,
      dept_id: query.dept_id,
      start_date: weekDates.value[0].date,
      end_date: weekDates.value[6].date
    })) as any
    weekRecords.value = res.list || []
  } finally {
    loading.value = false
  }
}

const changeWeek = (delta: number) => {
  const d = new Date(weekStart.value)
  d.setDate(d.getDate() + delta * 7)
  weekStart.value = d
  loadWeekData()
}

const goThisWeek = () => {
  weekStart.value = new Date(`${mondayOf(new Date())}T00:00:00`)
  loadWeekData()
}

const openWeekCellDialog = (doc: any, date: string) => {
  if (!doc || !doc.id) return
  const row = activeView.value === 'week' ? weekMap.value[doc.id]?.[date] : records.value.find((r) => r.doctor_id === doc.id && r.date === date)
  if (!canManage.value && !row) return
  if (canManage.value && date < todayStr && !row) return
  openTempDialog(
    row ?? {
      date,
      source: 'weekly',
      am_start: '',
      am_end: '',
      pm_start: '',
      pm_end: '',
      night_start: '',
      night_end: '',
      status: 1,
      remark: ''
    },
    { id: doc.id, name: doc.real_name || doc.username }
  )
}

const onCalendarCellClick = (day: string) => {
  if (query.doctor_id) {
    const doc = findDoctorById(query.doctor_id)
    const row = getDoctorSchedule(day)
    if (!canManage.value && !row) return
    if (canManage.value && day < todayStr && !row) return
    openTempDialog(
      row ?? {
        date: day,
        source: 'weekly',
        am_start: '',
        am_end: '',
        pm_start: '',
        pm_end: '',
        night_start: '',
        night_end: '',
        status: 1,
        remark: ''
      },
      { id: doc.id, name: doc.real_name || doc.username }
    )
    return
  }

  // 未选医生模式
  if (!canManage.value) {
    return
  }
  if (day < todayStr) return

  if (doctorList.value.length === 1) {
    const doc = doctorList.value[0]
    const row = records.value.find((r) => r.doctor_id === doc.id && r.date === day)
    openTempDialog(
      row ?? {
        date: day,
        source: 'weekly',
        am_start: '',
        am_end: '',
        pm_start: '',
        pm_end: '',
        night_start: '',
        night_end: '',
        status: 1,
        remark: ''
      },
      { id: doc.id, name: doc.real_name || doc.username }
    )
    return
  }

  // 诊所多位医生时，弹窗先选医生
  selectedCellDate.value = day
  selectedDoctorId.value = doctorList.value[0]?.id
  selectDoctorVisible.value = true
}

const confirmDoctorForDate = () => {
  if (!selectedDoctorId.value || !selectedCellDate.value) return
  selectDoctorVisible.value = false
  const doc = findDoctorById(selectedDoctorId.value)
  const row = records.value.find((r) => r.doctor_id === doc.id && r.date === selectedCellDate.value)
  openTempDialog(
    row ?? {
      date: selectedCellDate.value,
      source: 'weekly',
      am_start: '',
      am_end: '',
      pm_start: '',
      pm_end: '',
      night_start: '',
      night_end: '',
      status: 1,
      remark: ''
    },
    { id: doc.id, name: doc.real_name || doc.username }
  )
}

const onViewChange = (tabName: string | number) => {
  if (tabName === 'month') {
    loadMerged()
  } else if (tabName === 'week') {
    loadWeekData()
  }
}

watch(
  () => `${calendarDate.value.getFullYear()}-${calendarDate.value.getMonth()}`,
  () => {
    if (activeView.value === 'month') {
      loadMerged()
    }
  }
)

const initialize = async () => {
  loading.value = true
  loadError.value = false
  try {
    await loadBase()
    if (activeView.value === 'month') {
      await loadMerged()
    } else {
      await loadWeekData()
    }
  } catch {
    loadError.value = true
  } finally {
    loading.value = false
  }
}

onMounted(initialize)
</script>

<style lang="scss" scoped>
.employee-schedule-page {
  min-width: 0;
  background: var(--el-bg-color);
}
.schedule-toolbar {
  padding: 16px 0;
  border-bottom: 1px solid var(--el-border-color-lighter);
}
.schedule-board {
  min-width: 0;
  padding-top: 4px;
}
.schedule-error {
  margin: 12px 0;
}
.empty-row {
  height: 100px;
  color: var(--el-text-color-secondary);
  text-align: center !important;
}
.unset-shift {
  color: var(--el-text-color-placeholder);
  font-size: 12px;
}
.toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
}

/* ================= 月历视图样式 ================= */
.calendar-wrapper {
  min-width: 0;
}

.schedule-calendar {
  --el-calendar-cell-width: auto;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 6px;
  background: var(--el-bg-color);

  :deep(.el-calendar__header) {
    padding: 12px 16px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  :deep(.el-calendar__body) {
    padding: 12px 16px 16px;
  }

  :deep(.el-calendar-table) {
    thead th {
      color: var(--el-text-color-regular);
      font-weight: 600;
      padding: 10px 0;
      border-bottom: 1px solid var(--el-border-color-lighter);
    }
  }

  :deep(.el-calendar-day) {
    min-height: 100px;
    height: auto;
    padding: 4px;
    transition: background-color 0.15s ease;
    box-sizing: border-box;

    &:hover {
      background-color: var(--el-fill-color-light);
    }
  }
}

.calendar-custom-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
  flex-wrap: wrap;
  gap: 10px;
}

.header-left {
  display: flex;
  align-items: baseline;
  gap: 10px;
}

.calendar-title {
  font-size: 16px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.calendar-subtitle {
  font-size: 13px;
  color: var(--el-text-color-secondary);
}

.header-right {
  display: flex;
  align-items: center;
  gap: 16px;
}

.schedule-legend {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.legend-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.legend-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  display: inline-block;

  &.work {
    background-color: var(--el-color-primary);
  }
  &.rest {
    background-color: var(--el-color-info);
  }
  &.stop {
    background-color: var(--el-color-danger);
  }
}

.legend-badge-mini {
  font-style: normal;
  font-size: 10px;
  font-weight: 700;
  padding: 0 3px;
  border-radius: 2px;
  background-color: var(--el-color-warning-light-9);
  color: var(--el-color-warning);
}

.calendar-cell-content {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-height: 92px;
  cursor: default;
  border-radius: 4px;

  &.is-clickable {
    cursor: pointer;
  }

  &.not-current-month {
    opacity: 0.38;
  }

  &.is-past {
    opacity: 0.55;
    cursor: default;
  }
}

.cell-top-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 2px 4px 4px;
}

.day-num {
  font-size: 13px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.is-today .day-num {
  color: var(--el-color-primary);
}

.today-badge {
  font-size: 10px;
  padding: 1px 6px;
  border-radius: 10px;
  background-color: var(--el-color-primary);
  color: #fff;
  line-height: 1.3;
}

.cell-body {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.shifts-list {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.shift-pill {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 2px 6px;
  border-radius: 4px;
  font-size: 11px;
  line-height: 1.4;

  &.am {
    background: color-mix(in srgb, var(--el-color-success-light-9) 85%, var(--el-bg-color));
    color: var(--el-color-success);
    border-left: 2px solid var(--el-color-success);
  }

  &.pm {
    background: color-mix(in srgb, var(--el-color-warning-light-9) 85%, var(--el-bg-color));
    color: var(--el-color-warning);
    border-left: 2px solid var(--el-color-warning);
  }

  &.night {
    background: color-mix(in srgb, var(--el-color-primary-light-9) 85%, var(--el-bg-color));
    color: var(--el-color-primary);
    border-left: 2px solid var(--el-color-primary);
  }
}

.shift-name {
  font-weight: 500;
}

.shift-limit {
  font-size: 10px;
  opacity: 0.85;
}

.status-pill {
  padding: 3px 6px;
  border-radius: 4px;
  font-size: 11px;
  text-align: center;
  font-weight: 500;

  &.rest {
    background: var(--el-fill-color);
    color: var(--el-text-color-secondary);
  }

  &.stop {
    background: var(--el-color-danger-light-9);
    color: var(--el-color-danger);
  }
}

.no-schedule-box {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 48px;
  color: var(--el-text-color-placeholder);
  font-size: 11px;

  &:hover .placeholder-text {
    color: var(--el-color-primary);
  }
}

.doc-schedule-list {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.doc-schedule-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 2px 6px;
  border-radius: 4px;
  font-size: 11px;
  background: var(--el-fill-color-light);
  color: var(--el-text-color-primary);
  border-left: 2px solid var(--el-color-primary);
  cursor: pointer;

  &:hover {
    background: var(--el-fill-color);
  }

  &.is-rest {
    border-left-color: var(--el-color-info);
    color: var(--el-text-color-secondary);
  }
}

.doc-name {
  font-weight: 500;
  max-width: 58px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.doc-shift {
  font-size: 10px;
  color: var(--el-text-color-secondary);
}

.mini-temp {
  font-size: 10px;
  color: var(--el-color-warning);
  font-weight: 700;
  margin-left: 2px;
}

.more-docs-tag {
  font-size: 10px;
  color: var(--el-text-color-secondary);
  text-align: right;
  padding: 0 4px;
}

.empty-shift-text {
  font-size: 11px;
  color: var(--el-text-color-placeholder);
  padding: 2px 6px;
}

/* ================= 周表格视图样式 ================= */
.slot-cell {
  display: flex;
  align-items: center;
  gap: 4px;
  flex-wrap: wrap;
}

.preset-row {
  display: inline-flex;
  gap: 2px;
  margin-left: 6px;
}

.week-nav-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 0 12px;
}

.week-range-label {
  font-size: 14px;
  font-weight: 500;
  min-width: 200px;
  text-align: center;
}

.week-table-wrap {
  overflow-x: auto;
}

.week-table {
  width: 100%;
  border-collapse: collapse;

  th,
  td {
    border: 1px solid var(--el-border-color-lighter);
    padding: 6px 10px;
    text-align: center;
    font-size: 13px;
    vertical-align: middle;
  }

  th {
    background: var(--el-fill-color-light);
    font-weight: 600;
    white-space: nowrap;

    &.col-today {
      color: var(--el-color-primary);
      background: var(--el-color-primary-light-9);
    }
  }

  .doctor-col {
    text-align: left;
    white-space: nowrap;
    font-weight: 600;
    min-width: 80px;
    background: var(--el-fill-color-extra-light);
  }

  .schedule-cell {
    cursor: default;
    min-width: 128px;
    height: 64px;
    text-align: left;

    &.cell-clickable {
      cursor: pointer;

      &:hover {
        background: var(--el-fill-color);
      }
    }

    &.col-today {
      background: color-mix(in srgb, var(--el-color-primary-light-9) 40%, var(--el-bg-color) 60%);
    }

    &.cell-past {
      opacity: 0.55;
      cursor: default;
    }
  }
}

.shift-line {
  display: flex;
  justify-content: space-between;
  gap: 6px;
  padding: 3px 0;
  white-space: nowrap;

  small {
    color: var(--el-text-color-secondary);
  }
}

.shift-tag {
  display: inline-block;
  font-size: 12px;
  padding: 2px 7px;
  border-radius: 4px;
  font-weight: 500;

  &.tag-full {
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
  }

  &.tag-am {
    color: #058d74;
    background: #e6f9f5;
  }

  &.tag-pm {
    color: #bf6f00;
    background: #fff8e8;
  }

  &.tag-night {
    color: #6d28d9;
    background: #f3f0ff;
  }

  &.tag-rest {
    color: #868e96;
    background: var(--el-fill-color);
  }

  &.tag-work {
    color: var(--el-color-success);
    background: var(--el-color-success-light-9);
  }
}

.temp-mark {
  font-size: 10px;
  color: var(--el-color-warning);
  margin-left: 3px;
  font-weight: 700;
}

.week-date-sub {
  font-size: 11px;
  font-weight: normal;
  color: var(--el-text-color-secondary);
}

.cell-past {
  opacity: 0.45;
  cursor: not-allowed !important;

  &:hover {
    background: transparent !important;
  }
}
</style>
