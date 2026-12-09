import request from '@/utils/http'

export interface PlatformEdition {
  id: number
  code: 'SOLO' | 'MULTI_CLINIC'
  name: string
  default_max_clinics: number
}

export interface PlatformClinic {
  id: number
  name: string
}

export interface PlatformOrganization {
  id: number
  name: string
  clinics_count: number
  owner?: { id: number; real_name: string; phone?: string }
  service_status?: 'active' | 'read_only'
  service_lock_reason?: string | null
  primary_clinic?: PlatformClinic
  subscription?: {
    max_clinics: number
    starts_at: string | null
    expires_at: string | null
    edition?: PlatformEdition
  }
}

export interface PlatformSubscriptionDetail {
  organization: PlatformOrganization & { clinics: PlatformClinic[] }
  edition: Api.User.UserInfo['edition']
  enabled_features: string[]
  editions: PlatformEdition[]
}

export interface ClinicApplication {
  id: number
  clinic_name: string
  clinic_phone: string
  clinic_address: string
  status: 0 | 1 | 2
  review_remark?: string | null
  reviewed_at?: string | null
  created_at: string
  user: { id: number; username: string; real_name: string; phone: string; status: number }
  reviewer?: { id: number; real_name: string } | null
}

export function fetchPlatformOrganizations(params: {
  page?: number
  size?: number
  keyword?: string
}) {
  return request.get<Api.Common.PaginatedResponse<PlatformOrganization>>({
    url: '/api/platform/organizations',
    params
  })
}

export function fetchPlatformSubscription(id: number) {
  return request.get<PlatformSubscriptionDetail>({
    url: `/api/platform/organizations/${id}/subscription`
  })
}

export function fetchUpdatePlatformSubscription(
  id: number,
  data: {
    edition_code: 'SOLO' | 'MULTI_CLINIC'
    max_clinics: number
    starts_at?: string | null
    expires_at?: string | null
    primary_clinic_id: number
    reason: string
  }
) {
  return request.put<PlatformSubscriptionDetail>({
    url: `/api/platform/organizations/${id}/subscription`,
    data
  })
}

export function fetchClinicApplications(params: {
  page?: number
  size?: number
  status?: number
  keyword?: string
}) {
  return request.get<Api.Common.PaginatedResponse<ClinicApplication>>({
    url: '/api/platform/clinic-applications',
    params
  })
}

export function fetchReviewClinicApplication(
  id: number,
  action: 'approve' | 'reject',
  remark?: string,
  trialMonths?: 1 | 2 | 3
) {
  return request.post({
    url: `/api/platform/clinic-applications/${id}/${action}`,
    data: { remark, trial_months: action === 'approve' ? trialMonths : undefined }
  })
}

export function fetchUpdateOrganizationStatus(
  id: number,
  data: { service_status: 'active' | 'read_only'; reason: string }
) {
  return request.put({ url: `/api/platform/organizations/${id}/status`, data })
}
