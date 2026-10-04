import request from '@/utils/http'

export interface ScheduleDoctor {
  id: number
  real_name: string | null
  username: string
}

export type ShiftPeriod = 'am' | 'pm' | 'night'
export interface ScheduleShift {
  id: string
  name: string
  period: ShiftPeriod
  start: string
  end: string
  preset: boolean
  quota: number
}

export interface ScheduleDay {
  shift_details?: Partial<Record<ShiftPeriod, { name: string; quota: number; room: string | null }>>
  id: number
  doctor_id: number
  dept_id: number | null
  date: string
  source: 'weekly' | 'temporary'
  status: number
  remark: string | null
  am_start: string | null
  am_end: string | null
  pm_start: string | null
  pm_end: string | null
  night_start: string | null
  night_end: string | null
}

export const fetchScheduleShifts = () =>
  request.get<{ list: ScheduleShift[] }>({ url: '/api/employee-schedules/shifts' })

export const saveScheduleShifts = (items: Array<Omit<ScheduleShift, 'preset'>>) =>
  request.put<{ list: ScheduleShift[] }>({ url: '/api/employee-schedules/shifts', data: { items } })

export function fetchScheduleDoctors() {
  return request.get<{ list: ScheduleDoctor[] }>({ url: '/api/employee-schedules/doctors' })
}

export function fetchGetMergedSchedules(params: {
  doctor_id?: number
  dept_id?: number
  start_date: string
  end_date: string
}) {
  return request.get<{ list: ScheduleDay[] }>({
    url: '/api/employee-schedules/merged',
    params
  })
}

export function fetchSaveTempSchedule(data: any) {
  return request.post({
    url: '/api/employee-schedules/temporary',
    data
  })
}

export function fetchCopyLastWeek(data: { doctor_id: number; week_start: string }) {
  return request.post({
    url: '/api/employee-schedules/copy-last-week',
    data
  })
}
