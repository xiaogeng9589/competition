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
  reviewed_at?: string | null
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
  original_amount_cents?: number
  discount_amount_cents?: number
  payable_amount_cents: number
  service_starts_at: string
  service_expires_at: string
  payment_expires_at: string
  paid_at?: string | null
  created_at?: string
  organization?: { id: number; name: string }
  plan?: { id: number; name: string; code: string }
  payment?: {
    id: number
    status: string
    channel?: string
    provider_transaction_id?: string | null
    code_url?: string | null
  }
  invoice?: { id: number; status: string } | null
}

export interface SupportMessage {
  id: number
  ticket_id: number
  user_id: number
  content: string
  created_at: string
  user?: { id: number; real_name: string } | null
}

export interface SupportTicket {
  id: number
  ticket_no: string
  subject: string
  category: string
  priority: 'low' | 'normal' | 'high' | 'urgent' | string
  status: 'open' | 'processing' | 'resolved' | 'closed' | string
  created_at: string
  updated_at?: string
  resolved_at?: string | null
  organization?: { id: number; name: string }
  creator?: { id: number; real_name: string; phone?: string }
  messages?: SupportMessage[]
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
  created_at?: string
  notified_at?: string | null
  requester?: { id: number; real_name: string } | null
  order?: CommercialOrder
}

export interface PlatformInvoice {
  id: number
  status: string
  amount_cents: number
  provider?: string
  provider_invoice_id?: string | null
  error_message?: string | null
  issued_at?: string | null
  created_at?: string
  profile_snapshot?: { title?: string; tax_no?: string; email?: string } | null
  organization?: { id: number; name: string }
  order?: { id: number; order_no: string }
}

export interface PlatformCoupon {
  id: number
  code: string
  name: string
  discount_type: 'fixed' | 'percent'
  discount_value: number
  usage_limit: number | null
  used_count: number
  starts_at: string | null
  expires_at: string | null
  status: number
  created_at: string
}

export interface PlatformAnnouncement {
  id: number
  title: string
  content: string
  audience_type: 'all' | 'edition' | 'organization'
  audience_id?: number | null
  status: 'draft' | 'published' | 'withdrawn' | string
  published_at: string | null
  created_at: string
}

export interface PlatformCustomerNote {
  id: number
  organization_id: number
  created_by: number
  creator_name?: string | null
  stage: string
  content: string
  next_contact_at: string | null
  created_at: string
}

export interface PlatformOperationLog {
  id: number
  user_id?: number | null
  username?: string | null
  real_name?: string | null
  context_role_code?: string | null
  type?: number | string | null
  perm_code?: string | null
  description?: string | null
  ip?: string | null
  operation_time?: string | null
  created_at?: string | null
}

export function fetchPlatformDashboard() {
  return request.get<PlatformDashboard>({ url: '/api/platform/dashboard' })
}

export function fetchPlatformPlans() {
  return request.get<{ list: CommercialPlan[] }>({ url: '/api/platform/plans' })
}

export function fetchUpdatePlatformPlan(
  id: number,
  data: { name: string; annual_price_cents: number; status: number; reason: string }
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
  return request.get<{ list: PlatformCoupon[] }>({ url: '/api/platform/coupons' })
}

export function fetchCreatePlatformCoupon(data: {
  code: string
  name: string
  discount_type: 'fixed' | 'percent'
  discount_value: number
  usage_limit?: number | null
  starts_at?: string | null
  expires_at?: string | null
  status: 0 | 1
}) {
  return request.post({ url: '/api/platform/coupons', data })
}

export function fetchPlatformCustomerNotes(organizationId: number) {
  return request.get<{ list: PlatformCustomerNote[] }>({
    url: `/api/platform/organizations/${organizationId}/notes`
  })
}

export function fetchCreatePlatformCustomerNote(
  organizationId: number,
  data: { stage: string; content: string; next_contact_at?: string | null }
) {
  return request.post({
    url: `/api/platform/organizations/${organizationId}/notes`,
    data
  })
}

export function fetchPlatformTickets(params?: { status?: string; page?: number; size?: number }) {
  return request.get<Api.Common.PaginatedResponse<SupportTicket>>({
    url: '/api/platform/tickets',
    params
  })
}

export function fetchPlatformTicketDetail(id: number) {
  return request.get<{ ticket: SupportTicket }>({
    url: `/api/platform/tickets/${id}`
  })
}

export function fetchReplyPlatformTicket(id: number, content: string, status?: string) {
  return request.post({ url: `/api/platform/tickets/${id}/reply`, data: { content, status } })
}

export function fetchPlatformAnnouncements() {
  return request.get<{ list: PlatformAnnouncement[] }>({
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

export function fetchPlatformAuditLogs(params?: { page?: number; size?: number }) {
  return request.get<Api.Common.PaginatedResponse<PlatformOperationLog>>({
    url: '/api/platform/audit',
    params
  })
}

export function fetchPlatformHealth() {
  return request.get<PlatformHealth>({ url: '/api/platform/health' })
}
