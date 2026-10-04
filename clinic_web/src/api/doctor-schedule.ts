import request from '@/utils/http'

export interface ScheduleRequest {
  id: number
  doctor_id: number
  doctor_name?: string
  doctor_username?: string
  schedule_date: string
  status: number
  am_start: string | null
  am_end: string | null
  pm_start: string | null
  pm_end: string | null
  night_start: string | null
  night_end: string | null
  remark: string | null
  review_status: 'pending' | 'approved' | 'rejected'
  review_note: string | null
  created_at: string
}

export const fetchScheduleApprovals = (status: ScheduleRequest['review_status']) =>
  request.get<{ list: ScheduleRequest[] }>({
    url: '/api/doctor-schedule-requests',
    params: { status }
  })

export const reviewScheduleRequest = (
  id: number,
  decision: 'approved' | 'rejected',
  note?: string
) => request.post({ url: `/api/doctor-schedule-requests/${id}/review`, data: { decision, note } })
