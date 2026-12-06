import request from '@/utils/http'

export type AiHandoffStatus = 'ai' | 'handoff_pending' | 'human_active' | 'resolved'

export interface AiHandoffSessionItem {
  id: number
  patient_id: number
  patient_name: string
  patient_phone: string
  patient_gender: number
  patient_age: number | null
  status: AiHandoffStatus
  red_card_flag: boolean
  red_card_reason: string
  assigned_staff_id: number | null
  assigned_staff_name: string
  unread_by_staff: number
  needs_attention: boolean
  last_message: string
  last_message_at: string
}

export interface AiHandoffMessage {
  id: number
  sender_type: 'patient' | 'ai' | 'staff' | 'system'
  sender_name: string
  content: string
  is_red_card: boolean
  source_tag: string
  created_at: string
}

export interface AiDoctorReplySuggestion {
  label: string
  text: string
}

export interface AiHandoffSessionDetail {
  session: {
    id: number
    patient_id: number
    patient_name: string
    patient_phone: string
    patient_gender: number
    patient_age: number | null
    allergy_history: string
    status: AiHandoffStatus
    red_card_flag: boolean
    red_card_reason: string
    assigned_staff_id: number | null
    assigned_staff_name: string
    unread_by_staff: number
    recent_diagnosis?: string
    recent_drugs?: string[]
    visit_count?: number
  }
  ai_suggestions?: AiDoctorReplySuggestion[]
  messages: AiHandoffMessage[]
}

export interface AiHandoffListPayload {
  pending_count: number
  ai_handled_count: number
  human_active_count: number
  has_red_card: boolean
  list: AiHandoffSessionItem[]
}

export function fetchAiHandoffList() {
  return request.get<AiHandoffListPayload>({
    url: '/api/patient-portal-inbox/ai-handoffs',
    showErrorMessage: false
  })
}

export function fetchAiHandoffDetail(sessionId: number) {
  return request.get<AiHandoffSessionDetail>({
    url: `/api/patient-portal-inbox/ai-handoffs/${sessionId}`
  })
}

export function replyAiHandoff(sessionId: number, content: string) {
  return request.post<AiHandoffSessionDetail>({
    url: `/api/patient-portal-inbox/ai-handoffs/${sessionId}/reply`,
    data: { content }
  })
}

export function resolveAiHandoff(sessionId: number) {
  return request.post<AiHandoffSessionDetail>({
    url: `/api/patient-portal-inbox/ai-handoffs/${sessionId}/resolve`
  })
}

export function generateAiHandoffDraft(sessionId: number) {
  return request.post<{ draft: string; model: string; fallback: boolean }>({
    url: `/api/patient-portal-inbox/ai-handoffs/${sessionId}/ai-draft`,
    timeout: 45000
  })
}
