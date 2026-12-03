/**
 * 路由工具函数
 *
 * 提供路由相关的工具函数
 *
 * @module utils/router
 */
import type { RouteLocationNormalized, RouteRecordRaw } from 'vue-router'
import type { AppRouteRecord } from '@/types/router'
import AppConfig from '@/config'
import NProgress from 'nprogress'
import 'nprogress/nprogress.css'
import i18n, { $t } from '@/locales'

/** 扩展的路由配置类型 */
export type AppRouteRecordRaw = RouteRecordRaw & {
  hidden?: boolean
}

/** 顶部进度条配置 */
export const configureNProgress = () => {
  NProgress.configure({
    easing: 'ease',
    speed: 600,
    showSpinner: false,
    parent: 'body'
  })
}

/** 查找当前路由对应的可见一级菜单。 */
export const findActiveSidebarMenu = (
  route: RouteLocationNormalized,
  menuList: AppRouteRecord[]
): AppRouteRecord | undefined => {
  const activePath = route.meta.activePath || route.matched.at(-1)?.path || route.path
  const matchesPath = (item: AppRouteRecord): boolean =>
    item.path === activePath || (item.children?.some(matchesPath) ?? false)

  return menuList.find((item) => !item.meta.isHide && matchesPath(item))
}

/** 浏览器标题使用当前一级菜单的名称，独立页面使用路由标题。 */
export const setPageTitle = (to: RouteLocationNormalized, menuList: AppRouteRecord[]): void => {
  const title = findActiveSidebarMenu(to, menuList)?.meta.title || to.meta.title
  const systemName = AppConfig.systemInfo.name
  const pageName = typeof title === 'string' ? formatMenuTitle(title) : ''

  document.title = pageName ? `${pageName} - ${systemName}` : systemName
}

/**
 * 格式化菜单标题
 * @param title 菜单标题，可以是 i18n 的 key，也可以是字符串
 * @returns 格式化后的菜单标题
 */
export const formatMenuTitle = (title: string): string => {
  if (title) {
    if (title.startsWith('menus.')) {
      // 使用 te() 方法检查翻译键值是否存在，避免控制台警告
      if (i18n.global.te(title)) {
        return $t(title)
      } else {
        // 如果翻译不存在，返回键值的最后部分作为fallback
        return title.split('.').pop() || title
      }
    }
    return title
  }
  return ''
}
