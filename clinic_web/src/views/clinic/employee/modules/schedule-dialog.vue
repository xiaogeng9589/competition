<template>
  <ElDialog
    v-model="dialogVisible"
    :title="`员工排班 - ${employeeData.real_name || employeeData.username}`"
    width="800px"
    destroy-on-close
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><div class="schedule-calendar" v-loading="loading">
        <div class="schedule-header">
          <h3 class="text-lg font-medium">本月排班</h3>
          <div class="month-nav">
            <ElButton text size="small" @click="changeMonth(-1)">
              <ArtSvgIcon icon="ri:arrow-left-s-line" />
            </ElButton>
            <span class="month-label">{{ currentMonthLabel }}</span>
            <ElButton text size="small" @click="changeMonth(1)">
              <ArtSvgIcon icon="ri:arrow-right-s-line" />
            </ElButton>
          </div>
        </div>

        <div class="calendar-grid">
          <div class="weekday-row">
            <span v-for="d in weekdays" :key="d" class="weekday-cell">{{ d }}</span>
          </div>
          <div class="date-grid">
            <div
              v-for="(cell, idx) in calendarCells"
              :key="idx"
              class="date-cell"
              :class="[
                !cell.currentMonth ? 'other-month' : '',
                cell.isToday ? 'is-today' : '',
                cell.shift ? 'shift-bg-' + cell.shift.type : ''
              ]"
              @click="cell.currentMonth && toggleShift(cell)"
            >
              <span class="date-num">{{ cell.day }}</span>
              <span class="shift-name" v-if="cell.shift">{{ cell.shift.label }}</span>
              <span
                v-if="cell.holiday"
                class="holiday-tag"
                :class="cell.holiday.isOffDay ? 'is-holiday' : 'is-workday'"
                >{{ cell.holiday.isOffDay ? '休' : '班' }}</span
              >
            </div>
          </div>
        </div>

        <div class="schedule-legend mt-4 text-center">
          点击单元格切换排班：
          <span class="legend-dot bg-full"></span>全天 ->
          <span class="legend-dot bg-morning"></span>上午 ->
          <span class="legend-dot bg-afternoon"></span>下午 ->
          <span class="legend-dot bg-off"></span>休息
        </div>
      </div></ElScrollbar
    >

    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton type="primary" @click="handleSave">保存排班</ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, watch, onMounted } from 'vue'
  import { ElMessage } from 'element-plus'

  interface Props {
    visible: boolean
    employeeData: Record<string, any>
  }
  const props = defineProps<Props>()
  const emit = defineEmits(['update:visible', 'success'])

  const dialogVisible = computed({
    get: () => props.visible,
    set: (val) => emit('update:visible', val)
  })

  interface ShiftInfo {
    type: 'morning' | 'afternoon' | 'full' | 'off'
    label: string
  }

  interface HolidayInfo {
    name: string
    isOffDay: boolean
  }

  interface CalendarCell {
    day: number
    currentMonth: boolean
    isToday: boolean
    date: string
    shift?: ShiftInfo
    holiday?: HolidayInfo
  }

  const shiftOrder: Array<'full' | 'morning' | 'afternoon' | 'off'> = [
    'full',
    'morning',
    'afternoon',
    'off'
  ]
  const shiftLabels = {
    full: '全天',
    morning: '上午',
    afternoon: '下午',
    off: '休息'
  }

  const loading = ref(false)
  const currentYear = ref(new Date().getFullYear())
  const currentMonth = ref(new Date().getMonth())
  const weekdays = ['日', '一', '二', '三', '四', '五', '六']

  const currentMonthLabel = computed(() => `${currentYear.value}年${currentMonth.value + 1}月`)

  const changeMonth = (delta: number) => {
    let m = currentMonth.value + delta
    let y = currentYear.value
    if (m < 0) {
      m = 11
      y--
    } else if (m > 11) {
      m = 0
      y++
    }
    currentMonth.value = m
    currentYear.value = y
    generateSchedule()
  }

  const scheduleMap = ref<Record<string, ShiftInfo>>({})
  const holidayCache = ref<Record<string, HolidayInfo>>({})
  const fetchedYears = ref<Set<number>>(new Set())

  const fetchHolidays = async (year: number) => {
    if (fetchedYears.value.has(year)) return
    try {
      const res = await fetch(`https://natescarlet.github.io/holiday-cn/${year}.json`)
      const data = await res.json()
      if (data && data.days) {
        data.days.forEach((d: any) => {
          holidayCache.value[d.date] = {
            name: d.name,
            isOffDay: d.isOffDay
          }
        })
      }
      fetchedYears.value.add(year)
    } catch (error) {
      console.error('获取节假日失败:', error)
    }
  }

  const generateSchedule = async () => {
    loading.value = true
    const y = currentYear.value
    const m = currentMonth.value

    await fetchHolidays(y)
    if (m === 0) await fetchHolidays(y - 1)
    if (m === 11) await fetchHolidays(y + 1)

    const map: Record<string, ShiftInfo> = {}
    const daysInMonth = new Date(y, m + 1, 0).getDate()

    for (let d = 1; d <= daysInMonth; d++) {
      const dow = new Date(y, m, d).getDay()
      const key = formatDate(y, m + 1, d)
      const holiday = holidayCache.value[key]

      if (holiday && holiday.isOffDay) {
        map[key] = { type: 'off', label: '休息' }
      } else if (holiday && !holiday.isOffDay) {
        map[key] = { type: 'full', label: '全天' }
      } else if (dow === 0 || dow === 6) {
        map[key] = { type: 'off', label: '休息' }
      } else {
        map[key] = { type: 'full', label: '全天' }
      }
    }
    scheduleMap.value = map
    loading.value = false
  }

  const formatDate = (y: number, m: number, d: number) =>
    `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`

  const calendarCells = computed<CalendarCell[]>(() => {
    const y = currentYear.value
    const m = currentMonth.value
    const firstDay = new Date(y, m, 1).getDay()
    const daysInMonth = new Date(y, m + 1, 0).getDate()
    const prevDays = new Date(y, m, 0).getDate()
    const today = new Date()
    const todayStr = formatDate(today.getFullYear(), today.getMonth() + 1, today.getDate())
    const cells: CalendarCell[] = []

    for (let i = firstDay - 1; i >= 0; i--) {
      const d = prevDays - i
      const pm = m === 0 ? 12 : m
      const py = m === 0 ? y - 1 : y
      const key = formatDate(py, pm, d)
      cells.push({
        day: d,
        currentMonth: false,
        isToday: false,
        date: key,
        holiday: holidayCache.value[key]
      })
    }
    for (let d = 1; d <= daysInMonth; d++) {
      const key = formatDate(y, m + 1, d)
      cells.push({
        day: d,
        currentMonth: true,
        isToday: key === todayStr,
        date: key,
        shift: scheduleMap.value[key],
        holiday: holidayCache.value[key]
      })
    }
    const remaining = 42 - cells.length
    for (let d = 1; d <= remaining; d++) {
      const nm = m + 2 > 12 ? 1 : m + 2
      const ny = m + 2 > 12 ? y + 1 : y
      const key = formatDate(ny, nm, d)
      cells.push({
        day: d,
        currentMonth: false,
        isToday: false,
        date: key,
        holiday: holidayCache.value[key]
      })
    }
    return cells
  })

  const toggleShift = (cell: CalendarCell) => {
    if (!cell.shift) return
    const currentType = cell.shift.type
    const idx = shiftOrder.indexOf(currentType)
    const nextType = shiftOrder[(idx + 1) % shiftOrder.length]
    scheduleMap.value[cell.date] = {
      type: nextType,
      label: shiftLabels[nextType]
    }
  }

  const handleSave = () => {
    // 模拟保存请求
    ElMessage.success('排班保存成功')
    dialogVisible.value = false
    emit('success')
  }

  watch(
    () => props.visible,
    (val) => {
      if (val) {
        currentYear.value = new Date().getFullYear()
        currentMonth.value = new Date().getMonth()
        generateSchedule()
      }
    }
  )
</script>

<style lang="scss" scoped>
  .schedule-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;

    .month-nav {
      display: flex;
      align-items: center;
      gap: 10px;
      .month-label {
        font-size: 16px;
        font-weight: 500;
        min-width: 100px;
        text-align: center;
      }
    }
  }

  .calendar-grid {
    border: 1px solid var(--el-border-color-light);
    border-radius: 8px;
    overflow: hidden;
  }

  .weekday-row {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    text-align: center;
    background: var(--el-fill-color-light);
    border-bottom: 1px solid var(--el-border-color-light);

    .weekday-cell {
      font-size: 14px;
      color: var(--el-text-color-primary);
      padding: 10px 0;
      font-weight: bold;
    }
  }

  .date-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    grid-auto-rows: 80px;
  }

  .date-cell {
    position: relative;
    padding: 8px;
    border-right: 1px solid var(--el-border-color-light);
    border-bottom: 1px solid var(--el-border-color-light);
    cursor: pointer;
    transition: all 0.2s;
    user-select: none;

    &:nth-child(7n) {
      border-right: none;
    }

    &:hover {
      background: var(--el-color-primary-light-9) !important;
    }

    .date-num {
      font-size: 14px;
      font-weight: 500;
      color: var(--el-text-color-primary);
    }

    .shift-name {
      display: block;
      margin-top: 12px;
      font-size: 13px;
      text-align: center;
    }

    &.other-month {
      opacity: 0.3;
      cursor: not-allowed;
      background: var(--el-fill-color-blank) !important;
    }

    &.shift-bg-full {
      background: var(--el-color-primary-light-8);
      .shift-name {
        color: var(--el-color-primary);
        font-weight: bold;
      }
    }
    &.shift-bg-morning {
      background: var(--el-color-success-light-8);
      .shift-name {
        color: var(--el-color-success-dark-2);
        font-weight: bold;
      }
    }
    &.shift-bg-afternoon {
      background: var(--el-color-warning-light-8);
      .shift-name {
        color: var(--el-color-warning-dark-2);
        font-weight: bold;
      }
    }
    &.shift-bg-off {
      background: var(--el-fill-color-light);
      .shift-name {
        color: var(--el-text-color-placeholder);
      }
    }

    &.is-today {
      box-shadow: inset 0 0 0 2px var(--el-color-primary);
    }

    .holiday-tag {
      position: absolute;
      top: 4px;
      right: 4px;
      font-size: 11px;
      transform: scale(0.9);
      border-radius: 2px;
      padding: 1px 3px;

      &.is-holiday {
        color: var(--el-color-danger);
        background: var(--el-color-danger-light-9);
      }
      &.is-workday {
        color: var(--el-color-primary);
        background: var(--el-color-primary-light-9);
      }
    }
  }

  .schedule-legend {
    font-size: 13px;
    color: var(--el-text-color-secondary);

    .legend-dot {
      display: inline-block;
      width: 12px;
      height: 12px;
      border-radius: 3px;
      margin: 0 4px 0 8px;
      vertical-align: -2px;

      &.bg-full {
        background: var(--el-color-primary-light-5);
      }
      &.bg-morning {
        background: var(--el-color-success-light-5);
      }
      &.bg-afternoon {
        background: var(--el-color-warning-light-5);
      }
      &.bg-off {
        background: var(--el-fill-color);
      }
    }
  }
</style>
