import request from '@/utils/http'

export type SubscriptionState = 'unopened' | 'scheduled' | 'trial' | 'active' | 'expired' | 'paused'

export const stateLabels: Record<SubscriptionState, string> = {
  unopened: '未开通',
  scheduled: '未生效',
  trial: '试用中',
  active: '有效',
  expired: '已到期',
  paused: '已暂停'
}

export const eventLabels: Record<string, string> = {
  open: '开通套餐',
  switch: '更换套餐',
  trial: '设置试用',
  renew: '续期',
  pause: '暂停订阅',
  resume: '恢复订阅',
  adjust: '调整有效期',
  feature_grant: '临时功能授权',
  feature_revoke: '撤销临时授权',
  service_status: '调整服务状态',
  plan_publish: '发布套餐版本',
  reminder_record: '到期跟进',
  manual_grant: '人工授权',
  renewal_paid: '支付续期',
  upgrade_paid: '支付升级',
  trial_granted: '入驻试用授权'
}

export interface SubscriptionRow {
  id: number
  name: string
  customer_code: string
  owner_name: string | null
  contact: string | null
  subscription_state: SubscriptionState
  service_status: 'active' | 'read_only'
  service_lock_reason: string | null
  plan_name: string | null
  plan_version: number | null
  source: string | null
  starts_at: string | null
  expires_at: string | null
  permanent: boolean
  remaining_days: number | null
}

export interface PlanVersion {
  id: number
  plan_id: number
  version: number
  name: string
  description: string | null
  price_cents: number
  duration_months: number
  feature_codes: string[]
  created_at: string
}

export interface ServicePlan {
  id: number
  code: string
  name: string
  status: number
  subscribers_count?: number
  edition: { code: string; name: string }
  versions: PlanVersion[]
}

export interface Feature {
  id: number
  code: string
  name: string
}

export interface FeatureGrant {
  id: number
  code: string
  name: string
  starts_at: string
  expires_at: string
  revoked_at: string | null
  reason: string
}

export interface SubscriptionDetail {
  organization: SubscriptionRow
  base_features: string[]
  enabled_features: string[]
  grants: FeatureGrant[]
  subscription: { plan_version_id: number | null; feature_codes: string[]; status: number } | null
}

export interface SubscriptionEvent {
  id: number
  organization_id: number | null
  organization_name: string | null
  actor_name: string | null
  event_type: string
  reason: string | null
  created_at: string
  before_snapshot: Record<string, unknown>
  after_snapshot: Record<string, unknown>
}

export interface SummaryMonthlyPoint {
  label: string
  short_label: string
  revenue_yuan: number
  events_count: number
}

export interface SummaryRecentEvent {
  id: number
  organization_id: number | null
  organization_name: string | null
  actor_name: string | null
  event_type: string
  reason: string | null
  created_at: string
}

export interface Summary {
  total: number
  active: number
  trial: number
  expired: number
  scheduled?: number
  unopened?: number
  expiring_7: number
  expiring_30: number
  expiring_90?: number
  paused: number
  read_only: number
  pending_applications: number
  active_plans?: number
  revenue?: {
    total_paid_cents: number
    month_paid_cents: number
    paid_orders_count: number
    pending_orders_count: number
  }
  pending?: {
    applications: number
    tickets: number
    upgrades: number
    invoices: number
    orders: number
  }
  plan_distribution?: Array<{ name: string; value: number }>
  monthly_trend?: SummaryMonthlyPoint[]
  recent_events?: SummaryRecentEvent[]
}

export interface SubscriptionFilters {
  page?: number
  size?: number
  keyword?: string
  state?: string
  expiring_days?: number
  service_status?: string
  plan_id?: number
  sort?: 'expires_asc'
}

export interface SubscriptionChange {
  action: string
  reason: string
  plan_id?: number
  months?: number
  starts_at?: string
  expires_at?: string
  permanent?: boolean
}

export interface PlanInput {
  code?: string
  name: string
  description: string
  price_cents: number
  duration_months: number
  status: number
  feature_codes: string[]
  reason: string
}

export const getSubscriptions = (params: SubscriptionFilters) =>
  request.get<Api.Common.PaginatedResponse<SubscriptionRow>>({
    url: '/api/platform/subscriptions',
    params
  })

export const getSubscriptionSummary = () =>
  request.get<Summary>({ url: '/api/platform/subscriptions/summary' })

export const getSubscriptionDetail = (id: number) =>
  request.get<SubscriptionDetail>({ url: `/api/platform/subscriptions/${id}` })

export const changeSubscription = (id: number, data: SubscriptionChange) =>
  request.post<SubscriptionDetail>({ url: `/api/platform/subscriptions/${id}/change`, data })

export const getServicePlans = () =>
  request.get<{ list: ServicePlan[]; features: Feature[]; required_features: string[] }>({
    url: '/api/platform/service-plans'
  })

export const publishPlan = (id: number | null, data: PlanInput) =>
  request.post({
    url: id ? `/api/platform/service-plans/${id}/versions` : '/api/platform/service-plans',
    data
  })

export const grantFeature = (
  id: number,
  data: { feature_code: string; starts_at?: string; expires_at: string; reason: string }
) => request.post<SubscriptionDetail>({ url: `/api/platform/subscriptions/${id}/grants`, data })

export const revokeFeature = (id: number, grantId: number, reason: string) =>
  request.post<SubscriptionDetail>({
    url: `/api/platform/subscriptions/${id}/grants/${grantId}/revoke`,
    data: { reason }
  })

export const recordReminder = (id: number, reason: string) =>
  request.post({ url: `/api/platform/subscriptions/${id}/reminders`, data: { reason } })

export const getSubscriptionEvents = (params: {
  keyword?: string
  page?: number
  size?: number
  organization_id?: number
  event_type?: string
  from?: string
  to?: string
}) =>
  request.get<Api.Common.PaginatedResponse<SubscriptionEvent>>({
    url: '/api/platform/subscription-events',
    params
  })
