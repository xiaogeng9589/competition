import { AppRouteRecord } from '@/types/router'

export const employeeRoutes: AppRouteRecord = {
  path: '/employee',
  name: 'EmployeeManage',
  component: '/index/index',
  meta: {
    workspaceTypes: ['organization'],
    title: 'menus.employee.title',
    icon: 'ri:team-line',
    permission: 'EMPLOYEE_MANAGE',
    hideForSuperAdmin: true // 诊所业务，超级管理员不可见
  },
  children: [
    {
      path: '/employee/list',
      name: 'EmployeeList',
      component: '/employee/list',
      meta: {
        title: 'menus.employee.list',
        keepAlive: true,
        permission: 'EMPLOYEE_LIST'
      }
    },
    {
      path: '/employee/permission',
      name: 'EmployeePermission',
      component: '/employee/permission',
      meta: {
        title: 'menus.employee.permission',
        keepAlive: true,
        permission: 'EMPLOYEE_PERMISSION'
      }
    },
    {
      path: '/employee/salary',
      name: 'EmployeeSalary',
      component: '/employee/salary',
      meta: {
        title: 'menus.employee.salary',
        keepAlive: true,
        permission: 'EMPLOYEE_SALARY'
      }
    },
    {
      path: '/employee/schedule',
      name: 'EmployeeSchedule',
      component: '/employee/schedule',
      meta: {
        title: 'menus.employee.schedule',
        keepAlive: true,
        permission: 'EMPLOYEE_SCHEDULE'
      }
    },
    {
      path: '/employee/schedule-approval',
      name: 'EmployeeScheduleApproval',
      component: '/employee/schedule-approval',
      meta: {
        title: 'menus.employee.approval',
        keepAlive: true,
        permission: 'EMPLOYEE_SCHEDULE'
      }
    }
  ]
}
