import { AppRouteRecord } from '@/types/router'
import { dashboardRoutes } from './dashboard'
import { systemRoutes } from './system'
import { resultRoutes } from './result'
import { exceptionRoutes } from './exception'
import { clinicRoutes } from './clinic'
import { employeeRoutes } from './employee'
import { patientRoutes } from './patient'
import { registerRoutes } from './register'
import { outpatientRoutes } from './outpatient'
import { inventoryRoutes } from './inventory'
import { pharmacyRoutes } from './pharmacy'
import { executionRoutes } from './execution'
import { financeRoutes } from './finance'
import { reportRoutes } from './report'
import { notificationRoutes } from './notification'
import { platformRoutes } from './platform'

/**
 * 导出所有模块化路由
 */
export const routeModules: AppRouteRecord[] = [
  ...platformRoutes,
  dashboardRoutes,
  clinicRoutes,
  employeeRoutes,
  patientRoutes,
  registerRoutes,
  outpatientRoutes,
  inventoryRoutes,
  pharmacyRoutes,
  executionRoutes,
  financeRoutes,
  reportRoutes,
  notificationRoutes,
  systemRoutes,
  resultRoutes,
  exceptionRoutes
]
