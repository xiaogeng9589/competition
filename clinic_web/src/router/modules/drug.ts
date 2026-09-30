import { AppRouteRecord } from '@/types/router'

export const drugRoutes: AppRouteRecord = {
  path: '/drug',
  name: 'Drug',
  component: '/index/index',
  meta: {
    workspaceTypes: ['clinic'],
    title: 'menus.drug.title',
    icon: 'ri:medicine-bottle-line',
    permission: 'DRUG_MANAGE',
    hideForSuperAdmin: true // 诊所业务，超级管理员不可见
  },
  children: [
    {
      path: '/drug/list',
      name: 'DrugList',
      component: '/drug/list/index',
      meta: {
        title: 'menus.drug.list',
        keepAlive: true,
        permission: 'DRUG_LIST',
        authList: [
          { title: '新增', authMark: 'add' },
          { title: '编辑', authMark: 'edit' },
          { title: '删除', authMark: 'delete' },
          { title: '启用', authMark: 'online' },
          { title: '禁用', authMark: 'offline' }
        ]
      }
    },
    {
      path: '/drug/stock',
      name: 'DrugStock',
      component: '/drug/stock/index',
      meta: {
        title: 'menus.drug.stock',
        keepAlive: true,
        permission: 'STOCK_MANAGE',
        authList: [
          { title: '入库', authMark: 'stock_in' },
          { title: '出库', authMark: 'stock_out' },
          { title: '盘点', authMark: 'stock_check' }
        ]
      }
    },
    {
      path: '/drug/category',
      name: 'DrugCategory',
      component: '/drug/category/index',
      meta: {
        title: 'menus.drug.category',
        keepAlive: true,
        permission: 'DRUG_CATEGORY',
        authList: [
          { title: '新增', authMark: 'add' },
          { title: '编辑', authMark: 'edit' },
          { title: '删除', authMark: 'delete' }
        ]
      }
    },
    {
      path: '/drug/batch',
      name: 'DrugBatch',
      component: '/drug/batch/index',
      meta: {
        title: 'menus.drug.batch',
        keepAlive: true,
        permission: 'DRUG_BATCH',
        authList: [
          { title: '查看', authMark: 'view' },
          { title: '编辑', authMark: 'edit' }
        ]
      }
    },
    {
      path: '/drug/archive',
      name: 'MedicineArchive',
      component: '/drug/archive/index',
      meta: {
        title: 'menus.drug.archive',
        keepAlive: true,
        permission: 'DRUG_ARCHIVE',
        authList: [
          { title: '新增', authMark: 'add' },
          { title: '编辑', authMark: 'edit' },
          { title: '删除', authMark: 'delete' },
          { title: '启用/禁用', authMark: 'toggle_status' }
        ]
      }
    },
    {
      path: '/drug/apply',
      name: 'DrugApply',
      component: '/drug/apply',
      meta: {
        title: 'menus.drug.apply',
        keepAlive: true,
        permission: 'DRUG_APPLY_LIST'
      }
    },
    {
      path: '/drug/gsp',
      name: 'DrugGsp',
      component: '/drug/gsp/index',
      meta: {
        title: 'menus.drug.gsp',
        keepAlive: true,
        permission: 'DRUG_GSP',
        authList: [
          { title: '验收', authMark: 'acceptance' },
          { title: '养护', authMark: 'maintenance' },
          { title: '温湿度', authMark: 'temperature' },
          { title: '追溯', authMark: 'trace' }
        ]
      }
    }
  ]
}
