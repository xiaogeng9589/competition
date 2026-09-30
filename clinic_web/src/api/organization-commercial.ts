import request from '@/utils/http'
import type { CommercialOrder, CommercialPlan, SupportTicket } from './platform-commercial'

export interface OrganizationCommercialOverview {
  subscription: {
    id: number
    max_clinics: number
    starts_at: string | null
    expires_at: string | null
    source: string
    edition: { id: number; code: string; name: string }
  }
  plans: CommercialPlan[]
  pending_upgrade?: Record<string, unknown> | null
}

export function fetchOrganizationCommercialOverview() {
  return request.get<OrganizationCommercialOverview>({
    url: '/api/organization/commercial/overview'
  })
}

export function fetchRequestUpgrade() {
  return request.post({ url: '/api/organization/commercial/upgrade-requests' })
}

export function fetchCreateRenewal(planId: number) {
  return request.post<{ order: CommercialOrder }>({
    url: '/api/organization/commercial/renew',
    data: { plan_id: planId }
  })
}

export function fetchOrganizationOrders(params?: { page?: number; size?: number }) {
  return request.get<Api.Common.PaginatedResponse<CommercialOrder>>({
    url: '/api/organization/commercial/orders',
    params
  })
}

export function fetchNativePayment(orderId: number) {
  return request.post<{ order_id: number; status: string; code_url: string; expires_at: string }>({
    url: `/api/organization/commercial/orders/${orderId}/native-pay`
  })
}

export function fetchOrganizationTickets(params?: { page?: number; size?: number }) {
  return request.get<Api.Common.PaginatedResponse<SupportTicket>>({
    url: '/api/organization/commercial/tickets',
    params
  })
}

export function fetchCreateOrganizationTicket(data: {
  subject: string
  content: string
  category?: string
  priority?: string
  diagnostic?: Record<string, string>
}) {
  return request.post({ url: '/api/organization/commercial/tickets', data })
}

export function fetchOrganizationAnnouncements() {
  return request.get<{ list: Array<Record<string, unknown>> }>({
    url: '/api/organization/commercial/announcements'
  })
}

export interface InvoiceProfile {
  title: string
  tax_no: string
  address?: string
  phone?: string
  bank_name?: string
  bank_account?: string
  email: string
}

export function fetchInvoiceProfile() {
  return request.get<{ profile: InvoiceProfile | null }>({
    url: '/api/organization/commercial/invoice-profile'
  })
}

export function fetchSaveInvoiceProfile(data: InvoiceProfile) {
  return request.put({ url: '/api/organization/commercial/invoice-profile', data })
}

export function fetchRequestInvoice(orderId: number) {
  return request.post({ url: `/api/organization/commercial/orders/${orderId}/invoice` })
}
