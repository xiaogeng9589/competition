import request from '@/utils/http'
export interface PortalItem {
  id: number
  patient_id: number
  name: string
  kind: string
  title: string
  content: string
  status: string
  reply: string | null
  visit_date: string | null
  period: string | null
  created_at: string
}
export function fetchPortalItems(patientId: number, page = 1) {
  return request.get<{ list: PortalItem[] }>({
    url: '/api/patient-portal-inbox',
    params: { patient_id: patientId, page }
  })
}
export function replyPortalItem(id: number, reply: string) {
  return request.post({ url: `/api/patient-portal-inbox/${id}/reply`, data: { reply } })
}
export function publishPortalItem(data: {
  patient_id: number
  kind: string
  title: string
  content: string
}) {
  return request.post({ url: '/api/patient-portal-inbox', data })
}
