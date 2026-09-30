import request from '@/utils/http'

export function fetchOrganizationDashboard() {
  return request.get<{
    clinic_count: number
    visit_count: number
    prescription_count: number
    revenue_amount: string
    inventory_warning_count: number
    data_scope: 'deidentified_aggregate'
    generated_at: string
  }>({ url: '/api/organization/dashboard/summary' })
}

export interface OrganizationSubscriptionSnapshot {
  organization: {
    id: number
    name: string
    primary_clinic_id: number
    clinics: Array<{ id: number; name: string }>
  }
  edition: {
    code: 'SOLO' | 'MULTI_CLINIC'
    name: string
    configured_code: 'SOLO' | 'MULTI_CLINIC'
    configured_name: string
    max_clinics: number
    starts_at: string | null
    expires_at: string | null
    status: 'active' | 'expired'
  }
  enabled_features: string[]
}

export function fetchOrganizationSubscription() {
  return request.get<OrganizationSubscriptionSnapshot>({ url: '/api/organization/subscription' })
}

export interface OrganizationMemberItem {
  id: number
  user_id: number
  role_code: 'ORG_OWNER' | 'ORG_ADMIN'
  status: number
  user: { id: number; username: string; real_name: string; phone?: string; status: number }
  role?: { id: number; name: string; code: string }
}

export function fetchOrganizationMembers() {
  return request.get<{ list: OrganizationMemberItem[] }>({ url: '/api/organization/members' })
}

export function fetchAddOrganizationMember(userId: number) {
  return request.post<{ member: OrganizationMemberItem }>({
    url: '/api/organization/members',
    data: { user_id: userId }
  })
}

export function fetchUpdateOrganizationMemberStatus(id: number, status: 0 | 1) {
  return request.put<{ member: OrganizationMemberItem }>({
    url: `/api/organization/members/${id}/status`,
    data: { status }
  })
}

export function fetchTransferOrganizationOwner(userId: number) {
  return request.put<{ member: OrganizationMemberItem }>({
    url: '/api/organization/owner',
    data: { user_id: userId }
  })
}
