import request from '@/utils/http'

export interface FollowUpPlan {
  id: number
  title: string
  scheduled_date: string
  method: '电话' | '线上' | '到院'
  content: string
  status: 'pending' | 'completed'
  result: string | null
  completed_at: string | null
}

export type FollowUpInput = Pick<FollowUpPlan, 'title' | 'scheduled_date' | 'method' | 'content'>

export function fetchFollowUps(patientId: number) {
  return request.get<{ list: FollowUpPlan[] }>({ url: `/api/patients/${patientId}/follow-ups` })
}

export function createFollowUp(patientId: number, data: FollowUpInput) {
  return request.post<{ plan: FollowUpPlan }>({
    url: `/api/patients/${patientId}/follow-ups`,
    data,
    showSuccessMessage: false
  })
}

export function completeFollowUp(patientId: number, id: number, result: string) {
  return request.put<{ plan: FollowUpPlan }>({
    url: `/api/patients/${patientId}/follow-ups/${id}/complete`,
    data: { result },
    showSuccessMessage: false
  })
}
