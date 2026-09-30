import { AppRouteRecord } from '@/types/router'

export const inventoryRoutes: AppRouteRecord = {
  path: '/inventory',
  name: 'Inventory',
  component: '/index/index',
  meta: {
    workspaceTypes: ['clinic'],
    title: 'menus.inventory.title',
    icon: 'ri:archive-stack-line',
    permission: 'INVENTORY_OVERVIEW',
    hideForSuperAdmin: true
  },
  children: [
    {
      path: '/inventory/workbench',
      name: 'InventoryWorkbench',
      component: '/inventory/index',
      meta: {
        title: 'menus.inventory.workbench',
        keepAlive: true,
        permission: 'INVENTORY_OVERVIEW',
        authList: [
          { title: '库存总览', authMark: 'INVENTORY_OVERVIEW' },
          { title: '采购入库', authMark: 'INVENTORY_RECEIPT' },
          { title: '领用出库', authMark: 'INVENTORY_ISSUE' },
          { title: '库存报损', authMark: 'INVENTORY_DAMAGE' },
          { title: '报损审核', authMark: 'INVENTORY_DAMAGE_APPROVE' },
          { title: '库存盘点', authMark: 'INVENTORY_COUNT' },
          { title: '盘点审核', authMark: 'INVENTORY_COUNT_APPROVE' },
          { title: '追溯管理', authMark: 'INVENTORY_TRACE' },
          { title: '供应商', authMark: 'INVENTORY_SUPPLIER' },
          { title: '结算对账', authMark: 'INVENTORY_SETTLEMENT' },
          { title: '确认付款', authMark: 'INVENTORY_SETTLEMENT_PAY' },
          { title: '医保目录', authMark: 'INVENTORY_NHSA_CATALOG' }
        ]
      }
    }
  ]
}
