// 权限文档：https://www.artd.pro/docs/zh/guide/in-depth/permission.html
import { AppRouteRecord } from '@/types/router'
import { routeModules } from '../modules'

/**
 * 动态路由（需要权限才能访问的路由）
 * 用于渲染菜单以及根据菜单权限动态加载路由，如果没有权限无法访问
 */
export const fetchAsyncRoutes = async (): Promise<AppRouteRecord[]> => {
  // 获取本地路由模块
  const localRoutes = JSON.parse(JSON.stringify(routeModules))

  // 前端模式：只使用本地路由，不调用后端API
  // 如果需要后端路由，请在 .env 中设置 VITE_ACCESS_MODE = backend

  return localRoutes
}

/**
 * 导出同步路由数据（保持向后兼容）
 */
export const asyncRoutes: AppRouteRecord[] = routeModules
