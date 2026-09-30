<template>
  <div class="schedule-page art-full-height">
      <div class="heading">
        <div><h2>我的排班设置</h2><span>排班申请经管理员审批后生效</span></div>
        <ElButton type="primary" :icon="Plus" @click="openForm()">申请排班</ElButton>
      </div>
      <ElAlert v-if="loadError" type="error" :closable="false" class="load-error">
        <template #title>排班加载失败 <ElButton type="primary" link @click="load">重试</ElButton></template>
      </ElAlert>
      <ElTabs v-model="activeView">
        <ElTabPane label="月排班" name="calendar">
          <div class="month-toolbar">
            <ElButton :icon="ArrowLeft" circle title="上个月" @click="changeMonth(-1)" />
            <strong>{{ monthLabel }}</strong>
            <ElButton :icon="ArrowRight" circle title="下个月" @click="changeMonth(1)" />
            <ElButton @click="goThisMonth">本月</ElButton>
          </div>
          <div v-loading="loading" class="calendar-scroll">
            <div class="calendar-grid" role="grid" aria-label="我的月排班">
              <div v-for="day in weekLabels" :key="day" class="weekday">{{ day }}</div>
              <button v-for="day in calendarDays" :key="day.date" type="button" class="calendar-day"
                :class="{ muted: !day.inMonth, today: day.date === today, past: day.date < today }"
                :disabled="day.date < today || pendingDates.has(day.date)"
                :title="day.date < today ? '过去日期不可申请' : pendingDates.has(day.date) ? '该日申请待审批' : '申请当日排班'"
                @click="openForm(day.date)">
                <span class="day-number">{{ day.day }}</span>
                <template v-if="scheduleMap[day.date]">
                  <span class="day-status">{{ scheduleMap[day.date].status === 1 ? '出诊' : '休息' }}</span>
                  <small v-if="scheduleMap[day.date].status === 1">{{ shortSlots(scheduleMap[day.date]) }}</small>
                </template>
                <span v-if="pendingDates.has(day.date)" class="pending-mark">待审批</span>
              </button>
            </div>
          </div>
        </ElTabPane>
        <ElTabPane label="申请记录" name="requests">
          <ElTable v-loading="loading" :data="rows" empty-text="暂无排班申请">
            <ElTableColumn prop="schedule_date" label="日期" min-width="120" />
            <ElTableColumn label="安排" min-width="105"><template #default="{ row }">{{ row.status === 1 ? '出诊' : '停诊' }}</template></ElTableColumn>
            <ElTableColumn label="出诊时段" min-width="250"><template #default="{ row }">{{ slots(row) }}</template></ElTableColumn>
            <ElTableColumn prop="remark" label="备注" min-width="140" show-overflow-tooltip />
            <ElTableColumn label="审批状态" min-width="110"><template #default="{ row }"><ElTag :type="tagType(row.review_status)">{{ statusLabel(row.review_status) }}</ElTag></template></ElTableColumn>
            <ElTableColumn prop="review_note" label="审批意见" min-width="150" show-overflow-tooltip />
          </ElTable>
        </ElTabPane>
      </ElTabs>
    <ElDialog v-model="visible" title="申请单日排班" width="min(580px, 94vw)" destroy-on-close>
      <ElForm label-width="96px" :model="form">
        <ElFormItem label="排班日期" required><ElDatePicker v-model="form.schedule_date" type="date" value-format="YYYY-MM-DD" :disabled-date="pastDate" /></ElFormItem>
        <ElFormItem label="安排"><ElSegmented v-model="form.status" :options="[{ label: '出诊', value: 1 }, { label: '停诊', value: 3 }]" /></ElFormItem>
        <template v-if="form.status === 1">
          <ElFormItem v-for="period in periods" :key="period.key" :label="period.label">
            <div class="time-pair"><ElTimePicker v-model="form[`${period.key}_start`]" format="HH:mm" value-format="HH:mm" placeholder="开始" /><span>至</span><ElTimePicker v-model="form[`${period.key}_end`]" format="HH:mm" value-format="HH:mm" placeholder="结束" /></div>
          </ElFormItem>
        </template>
        <ElFormItem label="备注"><ElInput v-model="form.remark" type="textarea" :rows="2" maxlength="255" show-word-limit /></ElFormItem>
      </ElForm>
      <template #footer><ElButton @click="visible = false">取消</ElButton><ElButton type="primary" :loading="saving" @click="submit">提交审批</ElButton></template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { computed, onMounted, reactive, ref } from 'vue'
  import { ArrowLeft, ArrowRight, Plus } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { fetchMyScheduleRequests, submitScheduleRequest, type ScheduleRequest, type ScheduleRequestInput } from '@/api/doctor-schedule'
  import { fetchMySchedule, type MyScheduleDay } from '@/api/employee-schedule'

const periods = [{ key: 'am', label: '上午' }, { key: 'pm', label: '下午' }, { key: 'night', label: '夜间' }] as const
type Form = ScheduleRequestInput & Record<'am_start' | 'am_end' | 'pm_start' | 'pm_end' | 'night_start' | 'night_end', string>
const blank = (): Form => ({ schedule_date: '', status: 1, am_start: '', am_end: '', pm_start: '', pm_end: '', night_start: '', night_end: '', remark: '' })
const form = reactive<Form>(blank())
const rows = ref<ScheduleRequest[]>([])
const scheduleRows = ref<MyScheduleDay[]>([])
const loading = ref(false)
const loadError = ref(false)
const saving = ref(false)
const visible = ref(false)
const activeView = ref<'calendar' | 'requests'>('calendar')
const monthCursor = ref(new Date())
const today = formatDate(new Date())
const weekLabels = ['周一', '周二', '周三', '周四', '周五', '周六', '周日']
const monthLabel = computed(() => `${monthCursor.value.getFullYear()}年${monthCursor.value.getMonth() + 1}月`)
const scheduleMap = computed<Record<string, MyScheduleDay>>(() =>
  Object.fromEntries(scheduleRows.value.map((day) => [day.date, day])))
const pendingDates = computed(() => new Set(rows.value.filter((row) => row.review_status === 'pending').map((row) => row.schedule_date)))
const calendarDays = computed(() => {
  const year = monthCursor.value.getFullYear()
  const month = monthCursor.value.getMonth()
  const first = new Date(year, month, 1)
  const mondayOffset = (first.getDay() + 6) % 7
  const cells = Math.ceil((mondayOffset + new Date(year, month + 1, 0).getDate()) / 7) * 7
  return Array.from({ length: cells }, (_, index) => {
    const date = new Date(year, month, index - mondayOffset + 1)
    return { date: formatDate(date), day: date.getDate(), inMonth: date.getMonth() === month }
  })
})
function formatDate(date: Date) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}
const pastDate = (date: Date) => date.getTime() < new Date().setHours(0, 0, 0, 0)
const statusLabel = (status: string) => ({ pending: '待审批', approved: '已通过', rejected: '已驳回' })[status as ScheduleRequest['review_status']] || status
const tagType = (status: string) => status === 'approved' ? 'success' : status === 'rejected' ? 'danger' : 'warning'
const slots = (row: ScheduleRequest) => row.status === 3 ? '停诊' : periods.filter(p => row[`${p.key}_start`]).map(p => `${p.label} ${row[`${p.key}_start`]?.slice(0, 5)}-${row[`${p.key}_end`]?.slice(0, 5)}`).join(' / ') || '无'
const shortSlots = (row: MyScheduleDay) => periods.filter((period) => row[`${period.key}_start`]).map((period) => period.label).join(' / ')
const load = async () => {
  loading.value = true
  loadError.value = false
  scheduleRows.value = []
  try {
    const [requests, schedule] = await Promise.all([
      fetchMyScheduleRequests(),
      fetchMySchedule({ year: monthCursor.value.getFullYear(), month: monthCursor.value.getMonth() + 1 })
    ])
    rows.value = requests.list || []
    scheduleRows.value = schedule.list || []
  } catch {
    loadError.value = true
  } finally { loading.value = false }
}
const changeMonth = (delta: number) => {
  monthCursor.value = new Date(monthCursor.value.getFullYear(), monthCursor.value.getMonth() + delta, 1)
  void load()
}
const goThisMonth = () => { monthCursor.value = new Date(); void load() }
const openForm = (date = '') => {
  Object.assign(form, blank(), { schedule_date: date })
  const current = scheduleMap.value[date]
  if (current) Object.assign(form, {
    status: current.status === 1 ? 1 : 3,
    am_start: current.am_start?.slice(0, 5) || '', am_end: current.am_end?.slice(0, 5) || '',
    pm_start: current.pm_start?.slice(0, 5) || '', pm_end: current.pm_end?.slice(0, 5) || '',
    night_start: current.night_start?.slice(0, 5) || '', night_end: current.night_end?.slice(0, 5) || ''
  })
  visible.value = true
}
const submit = async () => {
  if (!form.schedule_date) return ElMessage.warning('请选择排班日期')
  if (form.status === 1 && !periods.some(p => form[`${p.key}_start`])) return ElMessage.warning('请至少设置一个出诊时段')
  for (const p of periods) {
    const start = form[`${p.key}_start`], end = form[`${p.key}_end`]
    if ((start || end) && (!start || !end || start >= end)) return ElMessage.warning(`${p.label}时段起止时间不正确`)
  }
  saving.value = true
  try {
    await submitScheduleRequest({ ...form, ...(form.status === 3 ? { am_start: null, am_end: null, pm_start: null, pm_end: null, night_start: null, night_end: null } : {}) })
    ElMessage.success('申请已提交')
    visible.value = false
    await load()
  } finally { saving.value = false }
}
onMounted(load)
</script>

<style scoped>
.schedule-page { padding: 22px; background: var(--el-bg-color); }
.heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
.heading h2 { margin: 0 0 4px; font-size: 18px; font-weight: 600; }
.heading span { color: var(--el-text-color-secondary); font-size: 13px; }
.load-error { margin-bottom: 14px; }
.month-toolbar { display: flex; align-items: center; gap: 10px; margin: 8px 0 16px; }
.month-toolbar strong { font-size: 15px; min-width: 92px; text-align: center; }
.calendar-scroll { overflow-x: auto; min-height: 430px; }
.calendar-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); min-width: 700px; border-top: 1px solid var(--el-border-color-lighter); border-left: 1px solid var(--el-border-color-lighter); }
.weekday { padding: 10px 6px; text-align: center; font-size: 12px; color: var(--el-text-color-secondary); background: var(--el-fill-color-light); border-right: 1px solid var(--el-border-color-lighter); border-bottom: 1px solid var(--el-border-color-lighter); }
.calendar-day { display: flex; flex-direction: column; align-items: flex-start; gap: 5px; min-width: 0; min-height: 86px; padding: 8px; text-align: left; color: var(--el-text-color-primary); background: var(--el-bg-color); border: 0; border-right: 1px solid var(--el-border-color-lighter); border-bottom: 1px solid var(--el-border-color-lighter); cursor: pointer; }
.calendar-day:not(:disabled):hover { background: var(--el-fill-color-light); }
.calendar-day.muted { background: var(--el-fill-color-extra-light); }
.calendar-day.past { color: var(--el-text-color-placeholder); cursor: default; }
.calendar-day.today .day-number { color: var(--el-color-primary); font-weight: 700; }
.day-number { font-size: 13px; }
.day-status { font-size: 12px; font-weight: 600; color: var(--el-color-primary); }
.calendar-day small { color: var(--el-text-color-secondary); white-space: nowrap; }
.pending-mark { font-size: 11px; color: var(--el-color-warning); }
.time-pair { display: flex; align-items: center; gap: 8px; width: 100%; }
.time-pair :deep(.el-date-editor) { width: 150px; max-width: calc((100% - 28px) / 2); }
@media (max-width: 600px) { .heading { align-items: flex-start; flex-direction: column; } .time-pair :deep(.el-date-editor) { width: 120px; } }
</style>
