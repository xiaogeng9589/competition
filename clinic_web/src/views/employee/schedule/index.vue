<template>
  <div class="employee-schedule-page">
    <div class="schedule-toolbar">
      <div class="week-navigation">
        <ElButton :icon="ArrowLeft" aria-label="上一周" @click="changeWeek(-1)" />
        <span>{{ weekRange }}</span>
        <ElButton :icon="ArrowRight" aria-label="下一周" @click="changeWeek(1)" />
        <ElButton @click="goThisWeek">本周</ElButton>
      </div>
      <div v-if="canManage" class="schedule-actions">
        <ElButton :icon="CopyDocument" :disabled="loading || !doctors.length" @click="openCopy"
          >复制上周排班</ElButton
        >
        <ElButton :icon="Calendar" :disabled="loading" @click="openShiftManager">班次管理</ElButton>
      </div>
    </div>
    <ElAlert v-if="loadError" type="error" :closable="false" class="schedule-error">
      <template #title
        >排班加载失败 <ElButton link type="primary" @click="initialize">重试</ElButton></template
      >
    </ElAlert>
    <ElScrollbar
      v-loading="loading"
      class="week-table-wrap app-scrollbar"
      view-style="display: block"
    >
      <table class="week-table" aria-label="问诊周排班">
        <thead>
          <tr>
            <th class="doctor-column">
              <ElSelect
                v-model="departmentId"
                placeholder="全部科室"
                clearable
                @change="changeDepartment"
              >
                <ElOption
                  v-for="department in departments"
                  :key="department.id"
                  :label="department.name"
                  :value="department.id"
                />
              </ElSelect>
            </th>
            <th v-for="day in days" :key="day.date" :class="{ today: day.date === today }"
              >周{{ day.label }} {{ day.date.slice(5) }}</th
            >
          </tr>
        </thead>
        <tbody>
          <tr v-if="!doctors.length"
            ><td colspan="8" class="empty-row">{{
              departmentId ? '该科室暂无医生' : '暂无医生'
            }}</td></tr
          >
          <tr v-for="doctor in doctors" :key="doctor.id">
            <td class="doctor-column">{{ doctor.real_name || doctor.username }}</td>
            <td
              v-for="day in days"
              :key="day.date"
              :class="{
                today: day.date === today,
                selected:
                  selectedDoctor?.id === doctor.id && dayForm.date === day.date && cellMenuVisible
              }"
              @click="
                (canManage || scheduleMap[doctor.id]?.[day.date]) &&
                openDay(doctor, day.date, $event)
              "
            >
              <button
                type="button"
                class="schedule-cell"
                :disabled="!canManage && !scheduleMap[doctor.id]?.[day.date]"
              >
                <template v-if="scheduleMap[doctor.id]?.[day.date]">
                  <template v-if="scheduleMap[doctor.id][day.date].status === 1">
                    <span
                      v-for="shift in dayShifts(scheduleMap[doctor.id][day.date])"
                      :key="shift.period"
                      class="day-shift"
                    >
                      {{ shift.name }} <small>号{{ shift.quota }}</small>
                    </span>
                  </template>
                  <span v-else class="rest-label">{{
                    scheduleMap[doctor.id][day.date].status === 2 ? '休息' : ''
                  }}</span>
                </template>
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </ElScrollbar>
    <ElDialog v-model="shiftsVisible" title="班次管理" width="min(600px, 94vw)" align-center>
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElTable :data="shifts" border class="shift-table">
          <ElTableColumn label="班次" min-width="150"
            ><template #default="{ row }"
              >{{ row.name }}
              <ElTag v-if="row.preset" type="info" size="small">预设</ElTag></template
            ></ElTableColumn
          >
          <ElTableColumn label="时间" min-width="140"
            ><template #default="{ row }">{{ row.start }} - {{ row.end }}</template></ElTableColumn
          >
          <ElTableColumn prop="quota" label="默认号源量" min-width="100" />
          <ElTableColumn label="操作" width="100"
            ><template #default="{ row }"
              ><ElButton
                v-if="canManage"
                link
                type="primary"
                :disabled="saving"
                @click="editShift(row)"
                >编辑</ElButton
              ><ElButton
                v-if="canManage && !row.preset"
                link
                type="danger"
                @click="deleteShift(row)"
                >删除</ElButton
              ></template
            ></ElTableColumn
          >
        </ElTable>
        <ElButton
          v-if="canManage"
          class="add-shift"
          type="primary"
          plain
          :disabled="shifts.length >= 23"
          @click="editShift()"
          >新增</ElButton
        ></ElScrollbar
      >
    </ElDialog>
    <ElDialog
      v-model="shiftEditorVisible"
      :title="shiftForm.id ? '编辑班次' : '新增班次'"
      width="min(420px, 94vw)"
    >
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm label-position="top" :disabled="saving">
          <ElFormItem label="班次名称" required
            ><ElInput v-model="shiftForm.name" :disabled="shiftForm.preset" maxlength="30"
          /></ElFormItem>
          <ElFormItem label="所属时段"
            ><ElSegmented
              v-model="shiftForm.period"
              :disabled="shiftForm.preset"
              :options="periodOptions"
          /></ElFormItem>
          <ElFormItem label="时间" required
            ><ElTimePicker
              v-model="shiftForm.range"
              :disabled="shiftForm.preset"
              is-range
              format="HH:mm"
              value-format="HH:mm"
              :clearable="false"
              style="width: 100%"
          /></ElFormItem>
          <ElFormItem label="默认号源量" required
            ><ElInputNumber
              v-model="shiftForm.quota"
              :min="1"
              :max="100"
              controls-position="right"
              aria-label="默认号源量"
          /></ElFormItem> </ElForm
      ></ElScrollbar>
      <template #footer
        ><ElButton @click="shiftEditorVisible = false">取消</ElButton
        ><ElButton type="primary" :loading="saving" @click="saveShift">保存</ElButton></template
      >
    </ElDialog>
    <ElPopover
      :visible="cellMenuVisible"
      :virtual-ref="cellAnchor"
      virtual-triggering
      :width="dayVisible ? 540 : 310"
      :placement="dayVisible ? 'bottom-start' : 'top-start'"
      :show-arrow="false"
      popper-class="schedule-cell-popover"
      :popper-style="{ padding: dayVisible ? '0' : '4px', maxWidth: 'calc(100vw - 24px)' }"
    >
      <div v-if="!dayVisible" class="cell-actions">
        <ElButton :icon="Edit" text :disabled="!canEditDay" @click="dayVisible = true"
          >编辑</ElButton
        >
        <ElButton :icon="CopyDocument" text :disabled="!hasSelectedSchedule" @click="copyCell"
          >复制</ElButton
        >
        <ElButton
          :icon="DocumentCopy"
          text
          :disabled="!canEditDay || !clipboard"
          :loading="saving"
          @click="pasteCell"
          >粘贴</ElButton
        >
        <ElButton
          :icon="Delete"
          text
          :disabled="!canEditDay || !hasSelectedSchedule"
          :loading="saving"
          @click="clearCell"
          >清空</ElButton
        >
      </div>
      <div v-else class="cell-editor">
        <ElScrollbar class="cell-editor-scroll app-scrollbar" view-style="display: block">
          <ElTable :data="dayRows" class="day-shift-table">
            <ElTableColumn label="班次" min-width="135"
              ><template #default="{ row }"
                ><ElCheckbox
                  v-model="row.enabled"
                  :disabled="saving"
                  @change="toggleDayShift(row)"
                  >{{ row.name }}</ElCheckbox
                ></template
              ></ElTableColumn
            >
            <ElTableColumn label="时间" min-width="125"
              ><template #default="{ row }">{{ row.start }}-{{ row.end }}</template></ElTableColumn
            >
            <ElTableColumn min-width="120"
              ><template #header>号源量 <span class="required-mark">*</span></template
              ><template #default="{ row }"
                ><ElInputNumber
                  v-if="row.enabled"
                  v-model="row.quota"
                  :min="1"
                  :max="100"
                  :controls="false"
                  :disabled="saving"
                  aria-label="班次号源量" /></template
            ></ElTableColumn>
            <ElTableColumn label="诊室" min-width="120"
              ><template #default="{ row }"
                ><ElInput
                  v-if="row.enabled"
                  v-model="row.room"
                  :disabled="saving"
                  maxlength="30"
                  placeholder="选填"
                  aria-label="班次诊室" /></template
            ></ElTableColumn>
          </ElTable>
        </ElScrollbar>
        <div class="cell-editor-footer"
          ><ElButton :disabled="saving" @click="closeCell">取消</ElButton
          ><ElButton type="primary" :loading="saving" @click="saveDay">保存</ElButton></div
        >
      </div>
    </ElPopover>
    <ElDialog v-model="copyVisible" title="复制上周排班" width="min(420px, 94vw)">
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm label-position="top"
          ><ElFormItem label="选择医生"
            ><ElSelect v-model="copyDoctorId" style="width: 100%"
              ><ElOption
                v-for="doctor in doctors"
                :key="doctor.id"
                :value="doctor.id"
                :label="doctor.real_name || doctor.username" /></ElSelect></ElFormItem
        ></ElForm>
        <p class="field-note"
          >将上周排班复制到 {{ weekRange }}，覆盖该医生这一周的排班。</p
        ></ElScrollbar
      >
      <template #footer
        ><ElButton @click="copyVisible = false">取消</ElButton
        ><ElButton type="primary" :disabled="!copyDoctorId" :loading="saving" @click="copyWeek"
          >复制</ElButton
        ></template
      >
    </ElDialog>
  </div>
</template>
<script setup lang="ts">
  import { computed, onMounted, onBeforeUnmount, reactive, ref } from 'vue'
  import { ElMessage } from 'element-plus'
  import {
    ArrowLeft,
    ArrowRight,
    Calendar,
    CopyDocument,
    DocumentCopy,
    Edit,
    Delete
  } from '@element-plus/icons-vue'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetDepartmentList, fetchGetDepartmentDoctors } from '@/api/clinic'
  import {
    fetchCopyLastWeek,
    fetchGetMergedSchedules,
    fetchSaveTempSchedule,
    fetchScheduleDoctors,
    fetchScheduleShifts,
    saveScheduleShifts,
    type ScheduleDoctor,
    type ScheduleDay,
    type ScheduleShift,
    type ShiftPeriod
  } from '@/api/employee-schedule'

  defineOptions({ name: 'EmployeeSchedule' })
  const props = defineProps<{
    editable?: boolean
  }>()
  const workspace = useWorkspaceStore()
  const canManage = computed(
    () =>
      props.editable ??
      (['ADMIN', 'DOCTOR_ADMIN'].includes(workspace.role?.code || '') ||
        workspace.permissions.includes('EMPLOYEE_SCHEDULE'))
  )
  const formatDate = (date: Date) =>
    `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
  const monday = () => {
    const date = new Date()
    date.setDate(date.getDate() - ((date.getDay() + 6) % 7))
    date.setHours(0, 0, 0, 0)
    return date
  }
  const weekStart = ref(monday())
  const today = formatDate(new Date())
  const days = computed(() =>
    Array.from({ length: 7 }, (_, i) => {
      const date = new Date(weekStart.value)
      date.setDate(date.getDate() + i)
      return { date: formatDate(date), label: ['一', '二', '三', '四', '五', '六', '日'][i] }
    })
  )
  const weekRange = computed(() => `${days.value[0].date}~${days.value[6].date}`)
  const loading = ref(false)
  const saving = ref(false)
  const loadError = ref(false)
  const departments = ref<Array<{ id: number; name: string }>>([])
  const allDoctors = ref<ScheduleDoctor[]>([])
  const doctors = ref<ScheduleDoctor[]>([])
  const departmentId = ref<number>()
  const records = ref<ScheduleDay[]>([])
  const shifts = ref<ScheduleShift[]>([])
  const periods: ShiftPeriod[] = ['am', 'pm', 'night']
  const periodNames = { am: '上午', pm: '下午', night: '晚上' }
  const periodOptions = periods.map((value) => ({ value, label: periodNames[value] }))
  const scheduleMap = computed(() => {
    const map: Record<number, Record<string, ScheduleDay>> = {}
    for (const row of records.value) {
      ;(map[row.doctor_id] ||= {})[row.date] = row
    }
    return map
  })
  const dayShifts = (row: ScheduleDay) =>
    periods
      .filter((period) => row[`${period}_start`] && row[`${period}_end`])
      .map((period) => {
        const start = row[`${period}_start`]!.slice(0, 5),
          end = row[`${period}_end`]!.slice(0, 5)
        const shift = shifts.value.find(
          (s) => s.period === period && s.start === start && s.end === end
        )
        return {
          period,
          start,
          end,
          name: row.shift_details?.[period]?.name || shift?.name || `${periodNames[period]}班`,
          quota: row.shift_details?.[period]?.quota ?? shift?.quota ?? defaultQuota(period)
        }
      })
  const defaultQuota = (period: ShiftPeriod) =>
    shifts.value.find((s) => s.period === period)?.quota ?? 20
  let loadVersion = 0
  const loadWeek = async () => {
    const version = ++loadVersion
    loading.value = true
    loadError.value = false
    try {
      const result = await fetchGetMergedSchedules({
        dept_id: departmentId.value,
        start_date: days.value[0].date,
        end_date: days.value[6].date
      })
      if (version === loadVersion) records.value = result.list
    } catch {
      if (version === loadVersion) {
        records.value = []
        loadError.value = true
      }
    } finally {
      if (version === loadVersion) loading.value = false
    }
  }
  const initialize = async () => {
    loading.value = true
    loadError.value = false
    try {
      const [departmentResult, doctorResult, shiftResult] = await Promise.all([
        fetchGetDepartmentList({ page: 1, size: 100 }),
        fetchScheduleDoctors(),
        fetchScheduleShifts()
      ])
      departments.value = departmentResult.list || []
      allDoctors.value = doctorResult.list
      shifts.value = shiftResult.list
      await changeDepartment()
    } catch {
      loadError.value = true
    } finally {
      loading.value = false
    }
  }
  let departmentVersion = 0
  const changeDepartment = async () => {
    closeCell()
    const version = ++departmentVersion
    loading.value = true
    try {
      const result = departmentId.value
        ? (await fetchGetDepartmentDoctors(departmentId.value)).list
        : allDoctors.value
      if (version !== departmentVersion) return
      doctors.value = result || []
      await loadWeek()
    } catch {
      loadError.value = true
    } finally {
      if (version === departmentVersion) loading.value = false
    }
  }
  const changeWeek = (delta: number) => {
    closeCell()
    const date = new Date(weekStart.value)
    date.setDate(date.getDate() + 7 * delta)
    weekStart.value = date
    void loadWeek()
  }
  const goThisWeek = () => {
    closeCell()
    weekStart.value = monday()
    void loadWeek()
  }
  const shiftsVisible = ref(false)
  const openShiftManager = async () => {
    loading.value = true
    try {
      shifts.value = (await fetchScheduleShifts()).list
      shiftsVisible.value = true
    } finally {
      loading.value = false
    }
  }
  const shiftEditorVisible = ref(false)
  const shiftForm = reactive({
    id: '',
    name: '',
    period: 'am' as ShiftPeriod,
    range: ['08:00', '12:00'] as [string, string],
    quota: 20,
    preset: false
  })
  const editShift = (shift?: ScheduleShift) => {
    Object.assign(shiftForm, {
      id: shift?.id || '',
      name: shift?.name || '',
      period: shift?.period || 'am',
      range: shift ? [shift.start, shift.end] : ['08:00', '12:00'],
      quota: shift?.quota ?? defaultQuota('am'),
      preset: shift?.preset ?? false
    })
    shiftEditorVisible.value = true
  }
  const storeShifts = async (items: ScheduleShift[]) => {
    const result = await saveScheduleShifts(
      items.map(({ id, name, period, start, end, quota }) => ({
        id,
        name,
        period,
        start,
        end,
        quota
      }))
    )
    shifts.value = result.list
  }
  const saveShift = async () => {
    if (!shiftForm.name.trim() || !shiftForm.range || shiftForm.range[0] >= shiftForm.range[1])
      return ElMessage.warning('请填写班次名称和正确的起止时间')
    if (!Number.isInteger(shiftForm.quota) || shiftForm.quota < 1 || shiftForm.quota > 100)
      return ElMessage.warning('默认号源量应为 1 至 100 的整数')
    saving.value = true
    try {
      const item: ScheduleShift = {
        id: shiftForm.id || crypto.randomUUID(),
        name: shiftForm.name.trim(),
        period: shiftForm.period,
        start: shiftForm.range[0],
        end: shiftForm.range[1],
        preset: shiftForm.preset,
        quota: shiftForm.quota
      }
      await storeShifts(
        shiftForm.id
          ? shifts.value.map((s) => (s.id === item.id ? item : s))
          : [...shifts.value, item]
      )
      shiftEditorVisible.value = false
      ElMessage.success('班次已保存')
    } finally {
      saving.value = false
    }
  }
  const deleteShift = async (shift: ScheduleShift) => {
    if (!canManage.value || shift.preset || saving.value) return
    saving.value = true
    try {
      await storeShifts(shifts.value.filter((s) => s.id !== shift.id))
      ElMessage.success('班次已删除')
    } finally {
      saving.value = false
    }
  }
  interface DayShiftRow {
    id: string
    period: ShiftPeriod
    name: string
    start: string
    end: string
    enabled: boolean
    quota: number
    room: string
  }
  const dayVisible = ref(false)
  const cellMenuVisible = ref(false)
  const cellAnchor = ref<HTMLElement>()
  const selectedDoctor = ref<ScheduleDoctor>()
  const dayForm = reactive({ date: '', remark: '', dept_id: null as number | null })
  const dayRows = ref<DayShiftRow[]>([])
  const clipboard = ref<ScheduleDay | null>(null)
  const canEditDay = computed(() => canManage.value && dayForm.date >= today && !saving.value)
  const hasSelectedSchedule = computed(
    () =>
      !!selectedDoctor.value &&
      scheduleMap.value[selectedDoctor.value.id]?.[dayForm.date]?.status === 1
  )
  const closeCell = () => {
    cellMenuVisible.value = false
    dayVisible.value = false
  }
  const rowsForDay = (record?: ScheduleDay): DayShiftRow[] => {
    const result = shifts.value.map((shift) => ({
      id: shift.id,
      period: shift.period,
      name: shift.name,
      start: shift.start,
      end: shift.end,
      enabled: false,
      quota: shift.quota,
      room: ''
    }))
    if (record?.status === 1)
      for (const period of periods) {
        const start = record[`${period}_start`]?.slice(0, 5),
          end = record[`${period}_end`]?.slice(0, 5)
        if (!start || !end) continue
        let row = result.find(
          (item) => item.period === period && item.start === start && item.end === end
        )
        if (!row) {
          row = {
            id: `current-${period}`,
            period,
            name: record.shift_details?.[period]?.name || `${periodNames[period]}班`,
            start,
            end,
            enabled: false,
            quota: defaultQuota(period),
            room: ''
          }
          result.push(row)
        }
        Object.assign(row, {
          enabled: true,
          name: record.shift_details?.[period]?.name || row.name,
          quota: record.shift_details?.[period]?.quota ?? row.quota,
          room: record.shift_details?.[period]?.room || ''
        })
      }
    return result
  }
  const openDay = (doctor: ScheduleDoctor, date: string, event: MouseEvent) => {
    if (saving.value) return
    selectedDoctor.value = doctor
    cellAnchor.value = event.currentTarget as HTMLElement
    const record = scheduleMap.value[doctor.id]?.[date]
    Object.assign(dayForm, {
      date,
      remark: record?.remark || '',
      dept_id: record?.dept_id ?? departmentId.value ?? null
    })
    dayRows.value = rowsForDay(record)
    dayVisible.value = false
    cellMenuVisible.value = true
  }
  const toggleDayShift = (row: DayShiftRow) => {
    if (row.enabled)
      for (const other of dayRows.value)
        if (other.id !== row.id && other.period === row.period) other.enabled = false
  }
  const submitRows = async (rows: DayShiftRow[], remark = dayForm.remark) => {
    if (!selectedDoctor.value || !canEditDay.value) return
    const enabled = rows.filter((row) => row.enabled)
    if (enabled.some((row) => !Number.isInteger(row.quota) || row.quota < 1 || row.quota > 100))
      return ElMessage.warning('请填写 1 至 100 的号源量')
    saving.value = true
    try {
      await fetchSaveTempSchedule({
        doctor_id: selectedDoctor.value.id,
        dept_id: dayForm.dept_id,
        schedule_date: dayForm.date,
        status: enabled.length ? 1 : 3,
        remark,
        shift_details: Object.fromEntries(
          enabled.map((row) => [
            row.period,
            { name: row.name, quota: row.quota, room: row.room.trim() || null }
          ])
        ),
        ...Object.fromEntries(
          periods.flatMap((period) => {
            const row = enabled.find((item) => item.period === period)
            return [
              [`${period}_start`, row?.start || null],
              [`${period}_end`, row?.end || null]
            ]
          })
        )
      })
      closeCell()
      await loadWeek()
      ElMessage.success(enabled.length ? '排班已保存' : '排班已清空')
    } finally {
      saving.value = false
    }
  }
  const saveDay = () => submitRows(dayRows.value)
  const copyCell = () => {
    const record =
      selectedDoctor.value && scheduleMap.value[selectedDoctor.value.id]?.[dayForm.date]
    if (!record || record.status !== 1) return
    clipboard.value = JSON.parse(JSON.stringify(record)) as ScheduleDay
    ElMessage.success('已复制排班，可选择其他日期粘贴')
    closeCell()
  }
  const pasteCell = () => {
    if (clipboard.value)
      return submitRows(rowsForDay(clipboard.value), clipboard.value.remark || '')
  }
  const clearCell = () => submitRows([], '')
  const handleOutside = (event: PointerEvent) => {
    const target = event.target as HTMLElement
    if (
      !saving.value &&
      !target.closest('.schedule-cell-popover') &&
      !target.closest('.schedule-cell')
    )
      closeCell()
  }
  onMounted(() => document.addEventListener('pointerdown', handleOutside))
  onBeforeUnmount(() => document.removeEventListener('pointerdown', handleOutside))
  const copyVisible = ref(false)
  const copyDoctorId = ref<number>()
  const openCopy = () => {
    copyDoctorId.value = doctors.value.length === 1 ? doctors.value[0].id : undefined
    copyVisible.value = true
  }
  const copyWeek = async () => {
    if (!canManage.value || !copyDoctorId.value) return
    saving.value = true
    try {
      await fetchCopyLastWeek({ doctor_id: copyDoctorId.value, week_start: days.value[0].date })
      copyVisible.value = false
      ElMessage.success('排班已复制')
      await loadWeek()
    } finally {
      saving.value = false
    }
  }
  onMounted(initialize)
</script>
<style scoped lang="scss">
  .employee-schedule-page {
    min-width: 0;
    background: var(--el-bg-color);
  }
  .schedule-toolbar,
  .week-navigation,
  .schedule-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }
  .schedule-toolbar {
    justify-content: space-between;
    padding: 16px 0 12px;
  }
  .week-navigation {
    font-size: 14px;
  }
  .week-navigation .el-button + .el-button,
  .schedule-actions .el-button + .el-button {
    margin-left: 0;
  }
  .week-table-wrap {
    overflow: hidden;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 6px;
  }
  .week-table {
    width: 100%;
    min-width: 960px;
    table-layout: fixed;
    border-spacing: 0;
    color: var(--el-text-color-regular);
    font-size: 13px;
    th,
    td {
      border-right: 1px solid var(--el-border-color-lighter);
      border-bottom: 1px solid var(--el-border-color-lighter);
      text-align: left;
    }
    th {
      height: 46px;
      padding: 0 16px;
      font-weight: 400;
      background: var(--el-fill-color-light);
    }
    td {
      height: 48px;
      padding: 0;
      vertical-align: top;
    }
    th:last-child,
    td:last-child {
      border-right: 0;
    }
    tr:last-child td {
      border-bottom: 0;
    }
    .doctor-column {
      width: 180px;
      padding: 12px 16px;
    }
    th.doctor-column {
      padding: 0 8px;
    }
    .today {
      background: var(--el-fill-color-light);
    }
  }
  .doctor-column :deep(.el-select__wrapper) {
    background: transparent;
    box-shadow: none;
  }
  .schedule-cell {
    width: 100%;
    min-height: 48px;
    padding: 8px 12px;
    text-align: left;
    color: inherit;
    background: transparent;
    border: 0;
    cursor: pointer;
  }
  .schedule-cell:disabled {
    cursor: default;
  }
  .week-table td:has(.schedule-cell:not(:disabled)) {
    cursor: pointer;
  }
  .week-table td:has(.schedule-cell:not(:disabled)):hover:not(.selected) {
    background: var(--el-fill-color);
  }
  .day-shift {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    line-height: 24px;
    color: var(--el-color-primary);
    small {
      display: block;
      color: var(--el-text-color-secondary);
      font-size: 11px;
    }
  }
  .rest-label,
  .field-note {
    color: var(--el-text-color-secondary);
    font-size: 13px;
  }
  .field-note {
    margin: 0;
    line-height: 1.6;
  }
  .empty-row {
    padding: 30px !important;
    text-align: center !important;
    color: var(--el-text-color-secondary);
  }
  .add-shift {
    margin-top: 12px;
  }
  .week-table td.selected {
    background: color-mix(in srgb, var(--el-color-primary) 10%, var(--el-bg-color));
    box-shadow: inset 0 0 0 1px var(--el-color-primary);
  }
  .cell-actions {
    display: flex;
    justify-content: space-between;
  }
  .cell-actions :deep(.el-button) {
    padding: 7px 8px;
    margin-left: 0;
  }
  .cell-editor-scroll {
    overflow: hidden;
  }
  .day-shift-table {
    min-width: 500px;
  }
  .day-shift-table :deep(.el-input-number) {
    width: 92px;
  }
  .day-shift-table :deep(.el-checkbox) {
    margin-right: 0;
  }
  .cell-editor-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 10px 12px;
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .required-mark {
    color: var(--el-color-danger);
  }
  .schedule-error {
    margin-bottom: 12px;
  }
</style>
