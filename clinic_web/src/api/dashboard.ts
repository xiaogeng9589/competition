import request from '@/utils/http'

export type DashboardRevenueRange = '7d' | '30d' | 'year'

export interface DashboardKpis {
  today_registers: number
  today_waiting: number
  today_visited: number
  register_change_pct: number
  today_revenue: number
  unpaid_fee_count: number
  revenue_change_pct: number
  pending_pharmacy_count: number
  pending_execution_count: number
  low_stock_count: number
  expiry_alert_count: number
}

export interface DashboardVisitChart {
  labels: string[]
  data: number[]
  week_change_pct: number
  summary: {
    total_patients: number
    monthly_new_patients: number
    return_rate: number
    online_booking_rate: number
  }
}

export interface DashboardRevenueChart {
  range: DashboardRevenueRange
  labels: string[]
  data: number[]
  total_revenue: number
  change_pct: number
}

export interface DashboardQueueItem {
  id: number
  patient_id: number
  queue_no: string
  patient_name: string
  gender: number
  age_label: string
  doctor_name: string
  dept_name: string
  register_type: string
  status: number
  status_label: string
  visit_date: string
  time_label: string
}

export interface DashboardActivityItem {
  id: string
  type: 'appointment' | 'register' | 'settlement' | 'pharmacy'
  actor: string
  action: string
  target: string
  time: string
  sort_at: number
}

export interface DashboardTodoItem {
  key: string
  title: string
  count: number
  desc: string
  level: 'primary' | 'warning' | 'danger' | 'success'
  route: string
}

export interface DashboardOverview {
  clinic_name: string
  updated_at: string
  kpis: DashboardKpis
  visit_chart: DashboardVisitChart
  revenue_chart: DashboardRevenueChart
  today_queue: {
    is_today: boolean
    items: DashboardQueueItem[]
  }
  recent_activities: DashboardActivityItem[]
  todos: DashboardTodoItem[]
}

export interface SidebarBadgeCounts {
  patient: number
  register: number
  outpatient: number
  inventory: number
  pharmacy: number
  execution: number
  finance: number
}

export interface SidebarBadges {
  updated_at: string
  counts: SidebarBadgeCounts
  total: number
}

export const fetchDashboardOverview = (range: DashboardRevenueRange = '7d') =>
  request.get<DashboardOverview>({
    url: '/api/dashboard/overview',
    params: { range }
  })

export const fetchSidebarBadges = () =>
  request.get<SidebarBadges>({
    url: '/api/dashboard/sidebar-badges',
    showErrorMessage: false
  })
