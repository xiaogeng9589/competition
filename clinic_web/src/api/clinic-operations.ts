import request from '@/utils/http'

export interface ClinicOperation {
  id: number
  operator: string | null
  type: string
  description: string
  operation_time: string
}

export function fetchClinicOperations(params: { page: number; date?: string; type?: string }) {
  return request.get<{ list: ClinicOperation[]; total: number; size: number }>({
    url: '/api/clinic-operations',
    params
  })
}
