import request from '@/utils/http'
import type { ClinicServiceItem } from './clinic-service-items'

export interface ExecutionItem {
  id: number
  service_item_id: number
  name: string
  total_times: number
  executed_times: number
  remark: string | null
  frequency: string
  days: number | null
  price: string
}
export interface ExecutionRecord {
  id: number
  items: { id: number; name: string; sequence: number; total_times: number }[]
  operator_name: string
  operator_username: string
  operator_role_name: string | null
  remark: string | null
  created_at: string
}
export interface ExecutionOrder {
  id: number
  no: string
  diagnosis: string | null
  source: string
  creator_name: string
  creator_username: string
  creator_role_name: string | null
  created_at: string
  completed_at: string | null
  patient: {
    id: number
    name: string
    gender: number
    age?: number
    phone?: string
    allergy_history?: string
  }
  items: ExecutionItem[]
  records?: ExecutionRecord[]
}
export interface ExecutionInput {
  patient_id: number
  diagnosis?: string
  items: {
    service_item_id: number
    total_times: number
    frequency?: string
    days?: number
    remark?: string
  }[]
}
export type ExecutionServiceItem = ClinicServiceItem
export const fetchExecutionQueue = (params: {
  page: number
  size: number
  start_date?: string
  end_date?: string
  include_active?: number | boolean
}) => request.get<{ list: ExecutionOrder[]; total: number }>({ url: '/api/executions', params })
export const fetchExecutionOrder = (id: number) =>
  request.get<ExecutionOrder>({ url: `/api/executions/${id}` })
export const fetchExecutionCatalog = () =>
  request.get<{ list: ExecutionServiceItem[] }>({ url: '/api/executions/catalog' })
export const createExecutionOrder = (data: ExecutionInput) =>
  request.post<ExecutionOrder>({ url: '/api/executions', data })
export const performExecution = (
  id: number,
  data: { item_ids: number[]; request_key: string; remark?: string }
) => request.post<ExecutionOrder>({ url: `/api/executions/${id}/perform`, data })
