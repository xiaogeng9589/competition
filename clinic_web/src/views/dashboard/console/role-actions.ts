import type { SidebarBadgeCounts } from '@/api/dashboard'

interface Action {
  title: string
  icon: string
  path: string
  permission?: string
  count?: keyof SidebarBadgeCounts
  note?: string
}

const actions: Record<string, Action> = {
  outpatient: {
    title: '门诊接诊',
    icon: 'ri:stethoscope-line',
    path: '/outpatient/manage',
    permission: 'OUTPATIENT',
    count: 'outpatient',
    note: '今日候诊与过号复呼'
  },
  execution: {
    title: '治疗执行',
    icon: 'ri:pulse-line',
    path: '/execution/workbench',
    permission: 'EXECUTION_VIEW',
    count: 'execution',
    note: '有效疗程内待执行单'
  },
  register: {
    title: '预约挂号',
    icon: 'ri:calendar-check-line',
    path: '/register/list',
    permission: 'REGISTER_LIST',
    count: 'register',
    note: '今日及未来待就诊'
  },
  patient: {
    title: '患者档案',
    icon: 'ri:contacts-book-line',
    path: '/patient/list',
    permission: 'PATIENT_LIST',
    note: '查询患者与就诊记录'
  },
  finance: {
    title: '收费退费',
    icon: 'ri:bank-card-line',
    path: '/finance/fee',
    permission: 'FEE_LIST',
    count: 'finance',
    note: '待收费项目与退费申请'
  },
  settlement: {
    title: '结算记录',
    icon: 'ri:receipt-line',
    path: '/finance/settlement',
    permission: 'SETTLEMENT_LIST',
    note: '核对收款与结算明细'
  },
  pharmacy: {
    title: '药房发药',
    icon: 'ri:medicine-bottle-line',
    path: '/pharmacy/workbench',
    permission: 'DRUG_MANAGE',
    count: 'pharmacy',
    note: '待审方与待发药处方'
  },
  inventory: {
    title: '库存管理',
    icon: 'ri:archive-line',
    path: '/inventory/workbench',
    permission: 'INVENTORY_OVERVIEW',
    count: 'inventory',
    note: '低库存与近效期预警'
  },
  report: {
    title: '业务报表',
    icon: 'ri:bar-chart-box-line',
    path: '/report/business',
    permission: 'BORDEREAUX'
  },
  revenue: {
    title: '营收报表',
    icon: 'ri:line-chart-line',
    path: '/report/revenue',
    permission: 'REPORT_REVENUE'
  },
  department: {
    title: '科室管理',
    icon: 'ri:building-line',
    path: '/system/department-settings',
    permission: 'DEPARTMENT_MANAGE'
  },
  team: { title: '人员与权限', icon: 'ri:team-line', path: '/system/clinic-settings?section=team' },
  schedule: {
    title: '问诊排班',
    icon: 'ri:calendar-schedule-line',
    path: '/system/appointment-settings?section=schedule'
  },
  clinic: { title: '诊所设置', icon: 'ri:hospital-line', path: '/system/clinic-settings' },
  service: { title: '诊疗项目', icon: 'ri:file-list-3-line', path: '/system/service-items' },
  booking: {
    title: '预约设置',
    icon: 'ri:calendar-schedule-line',
    path: '/system/appointment-settings'
  },
  fee: { title: '收费设置', icon: 'ri:money-cny-circle-line', path: '/system/fee-settings' }
}

const roles: Record<string, string[]> = {
  ADMIN: ['department', 'schedule', 'service', 'revenue', 'report', 'clinic'],
  DOCTOR_ADMIN: ['outpatient', 'register', 'patient', 'finance', 'pharmacy', 'execution'],
  DOCTOR: ['outpatient', 'patient', 'register', 'execution'],
  NURSE: ['execution', 'register', 'patient', 'inventory'],
  RECEPTIONIST: ['register', 'finance', 'patient', 'settlement'],
  PHARMACIST: ['pharmacy', 'inventory', 'patient']
}

export function roleActions(role: string, management: boolean) {
  const keys = !management && ['ADMIN', 'DOCTOR_ADMIN'].includes(role) ? undefined : roles[role]
  return (
    keys ?? ['outpatient', 'register', 'execution', 'finance', 'pharmacy', 'inventory', 'patient']
  ).map((key) => actions[key])
}
