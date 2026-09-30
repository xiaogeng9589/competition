import request from '@/utils/http'

export interface PlatformDashboard {
  organizations: { total: number; active: number; read_only: number; expiring_30_days: number }
  pending: {
    applications: number
    upgrades: number
    orders: number
    tickets: number
    invoices: number
  }
}

export interface CommercialPlan {
  id: number
  code: string
  name: string
  annual_price_cents: number
  currency: string
  status: number
  edition: { id: number; code: string; name: string; default_max_clinics: number }
}

export interface UpgradeRequest {
  id: number
  status: 'pending' | 'approved' | 'rejected' | 'completed'
  created_at: string
  review_remark?: string | null
  organization: { id: number; name: string }
  requester: { id: number; real_name: string; phone?: string }
  from_edition: { id: number; code: string; name: string }
  to_edition: { id: number; code: string; name: string }
  order?: CommercialOrder | null
}

export interface CommercialOrder {
  id: number
  order_no: string
  order_type: 'renewal' | 'upgrade'
  status: 'pending' | 'paid' | 'closed' | 'refunding' | 'refunded'
  payable_amount_cents: number
  service_starts_at: string
  service_expires_at: string
  payment_expires_at: string
  organization?: { id: number; name: string }
  plan?: { id: number; name: string; code: string }
  payment?: { id: number; status: string; code_url?: string | null }
  invoice?: { id: number; status: string } | null
}

export interface SupportTicket {
  id: number
  ticket_no: string
  subject: string
  category: string
  priority: string
  status: string
  created_at: string
  organization?: { id: number; name: string }
  creator?: { id: number; real_name: string; phone?: string }
}

export interface PlatformHealth {
  application: { status: string; version: string }
  database: { status: string }
  redis: { status: string }
  queue: { failed_jobs: number }
  generated_at: string
}

export interface PlatformRefund {
  id: number
  refund_no: string
  status: string
  amount_cents: number
  reason: string
  order?: CommercialOrder
}

export interface PlatformInvoice {
  id: number
  status: string
  amount_cents: number
  provider_invoice_id?: string | null
  error_message?: string | null
  organization?: { id: number; name: string }
  order?: { id: number; order_no: string }
}

export function fetchPlatformDashboard() {
  return request.get<PlatformDashboard>({ url: '/api/platform/dashboard' })
}

export function fetchPlatformPlans() {
  return request.get<{ list: CommercialPlan[] }>({ url: '/api/platform/plans' })
}

export function fetchUpdatePlatformPlan(
  id: number,
  data: { name: string; annual_price_cents: number; status: number }
) {
  return request.put<{ plan: CommercialPlan }>({ url: `/api/platform/plans/${id}`, data })
}

export function fetchPlatformUpgradeRequests(params?: {
  status?: string
  page?: number
  size?: number
}) {
  return request.get<Api.Common.PaginatedResponse<UpgradeRequest>>({
    url: '/api/platform/upgrade-requests',
    params
  })
}

export function fetchReviewUpgradeRequest(
  id: number,
  action: 'approve' | 'reject',
  remark?: string
) {
  return request.post<{ order?: CommercialOrder; upgrade_request?: UpgradeRequest }>({
    url: `/api/platform/upgrade-requests/${id}/review`,
    data: { action, remark }
  })
}

export function fetchPlatformOrders(params?: { status?: string; page?: number; size?: number }) {
  return request.get<Api.Common.PaginatedResponse<CommercialOrder>>({
    url: '/api/platform/orders',
    params
  })
}

export function fetchPlatformRefunds(params?: { page?: number; size?: number }) {
  return request.get<Api.Common.PaginatedResponse<PlatformRefund>>({
    url: '/api/platform/refunds',
    params
  })
}

export function fetchCreatePlatformRefund(orderId: number, amountCents: number, reason: string) {
  return request.post({
    url: `/api/platform/orders/${orderId}/refund`,
    data: { amount_cents: amountCents, reason }
  })
}

export function fetchPlatformInvoices(params?: { page?: number; size?: number }) {
  return request.get<Api.Common.PaginatedResponse<PlatformInvoice>>({
    url: '/api/platform/invoices',
    params
  })
}

export function fetchIssuePlatformInvoice(id: number) {
  return request.post({ url: `/api/platform/invoices/${id}/issue` })
}

export function fetchPlatformCoupons() {
  return request.get<{ list: Array<Record<string, unknown>> }>({ url: '/api/platform/coupons' })
}

export function fetchCreatePlatformCoupon(data: {
  code: string
  name: string
  discount_type: 'fixed' | 'percent'
  discount_value: number
  status: 0 | 1
}) {
  return request.post({ url: '/api/platform/coupons', data })
}

export function fetchPlatformTickets(params?: { status?: string; page?: number; size?: number }) {
  return request.get<Api.Common.PaginatedResponse<SupportTicket>>({
    url: '/api/platform/tickets',
    params
  })
}

export function fetchReplyPlatformTicket(id: number, content: string, status?: string) {
  return request.post({ url: `/api/platform/tickets/${id}/reply`, data: { content, status } })
}

export function fetchPlatformAnnouncements() {
  return request.get<{ list: Array<Record<string, unknown>> }>({
    url: '/api/platform/announcements'
  })
}

export function fetchCreatePlatformAnnouncement(data: {
  title: string
  content: string
  audience_type: 'all' | 'edition' | 'organization'
  audience_id?: number
  publish?: boolean
}) {
  return request.post({ url: '/api/platform/announcements', data })
}

export function fetchPlatformHealth() {
  return request.get<PlatformHealth>({ url: '/api/platform/health' })
}
