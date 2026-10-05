import request from '@/utils/http'

export interface ClinicCredential {
  id: number
  name: string
  license: string | null
  license_image: string | null
  audit_status: number
  audit_user_name: string | null
  audit_time: string | null
  audit_remark: string | null
}
export const fetchClinicCredential = (id: number) =>
  request.get<ClinicCredential>({ url: `/api/platform/organizations/${id}/credentials` })
export const saveClinicCredential = (
  id: number,
  data: { license: string; license_image: string }
) => request.put<ClinicCredential>({ url: `/api/platform/organizations/${id}/credentials`, data })
export const uploadClinicCredential = (id: number, data: FormData) =>
  request.post<{ url: string }>({
    url: `/api/platform/organizations/${id}/credentials/image`,
    data
  })
export const reviewClinicCredential = (id: number, action: 'approve' | 'reject', remark: string) =>
  request.post<ClinicCredential>({
    url: `/api/platform/organizations/${id}/credentials/review`,
    data: { action, remark }
  })
