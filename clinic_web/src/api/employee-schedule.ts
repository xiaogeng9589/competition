import request from '@/utils/http'

export interface ScheduleDoctor {
  id: number
  real_name: string | null
  username: string
}

export function fetchScheduleDoctors() {
  return request.get<{ list: ScheduleDoctor[] }>({ url: '/api/employee-schedules/doctors' })
}

export function fetchGetWeeklySchedules(params: { doctor_id: number }) {
  return request.get<{ list: any[] }>({
    url: '/api/employee-schedules/weekly',
    params
  })
}

export function fetchSaveWeeklySchedules(data: {
  doctor_id: number
  dept_id?: number
  items: Array<{
    weekday: number
    am_start?: string
    am_end?: string
    pm_start?: string
    pm_end?: string
    night_start?: string
    night_end?: string
    status: number
    remark?: string
  }>
}) {
  return request.post({
    url: '/api/employee-schedules/weekly',
    data
  })
}

export function fetchGetMergedSchedules(params: {
  doctor_id?: number
  dept_id?: number
  start_date: string
  end_date: string
}) {
  return request.get<{ list: any[] }>({
    url: '/api/employee-schedules/merged',
    params
  })
}

export function fetchGetTempSchedules(params?: any) {
  return request.get({
    url: '/api/employee-schedules/temporary',
    params
  })
}

export function fetchSaveTempSchedule(data: any) {
  return request.post({
    url: '/api/employee-schedules/temporary',
    data
  })
}

export function fetchDeleteTempSchedule(id: number) {
  return request.del({
    url: `/api/employee-schedules/temporary/${id}`
  })
}

export function fetchCopyLastWeek(data: { doctor_id: number; week_start: string }) {
  return request.post({
    url: '/api/employee-schedules/copy-last-week',
    data
  })
}

export function fetchBatchSetSchedule(data: any) {
  return request.post({
    url: '/api/employee-schedules/batch-set',
    data
  })
}

export function fetchOneClickRest(data: any) {
  return request.post({
    url: '/api/employee-schedules/one-click-rest',
    data
  })
}

export interface MyScheduleDay {
  date: string
  weekday: number
  am_start: string | null
  am_end: string | null
  pm_start: string | null
  pm_end: string | null
  night_start: string | null
  night_end: string | null
  status: number
  source: 'weekly' | 'temporary'
  remark: string | null
}

export function fetchMySchedule(params?: { year?: number; month?: number }) {
  return request.get<{ list: MyScheduleDay[]; month: string }>({
    url: '/api/my-schedule',
    params
  })
}
