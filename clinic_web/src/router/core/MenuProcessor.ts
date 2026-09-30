/**
 * 菜单处理器
 *
 * 负责菜单数据的获取、过滤和处理
 *
 * @module router/core/MenuProcessor
 * @author Art Design Pro Team
 */

import { AppRouteRecord } from '@/types/router'
import { useUserStore } from '@/store/modules/user'
import { useWorkspaceStore, type WorkspaceType } from '@/store/modules/workspace'
import { useAppMode } from '@/hooks/core/useAppMode'
import { fetchAsyncRoutes } from '../routes/asyncRoutes'
import { RoutesAlias } from '../routesAlias'
import { formatMenuTitle } from '@/utils'

export class MenuProcessor {
  /**
   * 获取菜单数据
   */
  async getMenuList(): Promise<AppRouteRecord[]> {
    const { isFrontendMode } = useAppMode()

    let menuList: AppRouteRecord[]
    if (isFrontendMode.value) {
      menuList = await this.processFrontendMenu()
    } else {
      menuList = await this.processBackendMenu()
    }

    // 在规范化路径之前，验证原始路径配置
    this.validateMenuPaths(menuList)

    // 规范化路径（将相对路径转换为完整路径）
    return this.normalizeMenuPaths(menuList)
  }

  /**
   * 处理前端控制模式的菜单
   */
  private async processFrontendMenu(): Promise<AppRouteRecord[]> {
    const userStore = useUserStore()
    const workspaceStore = useWorkspaceStore()
    const permissions = workspaceStore.permissions
    const isSuperAdmin = userStore.info?.is_super_admin
    const isClinicAdmin = userStore.info?.is_clinic_admin

    // 使用异步函数获取路由数据
    let menuList = await fetchAsyncRoutes()
    const workspaceType = workspaceStore.type
    if (workspaceType) {
      menuList = this.filterMenuByWorkspace(menuList, workspaceType)
    }

    // 递归过滤针对特定角色隐藏的菜单
    const filterHiddenMenus = (list: AppRouteRecord[], roleType: 'super' | 'clinic') => {
      return list.reduce((acc: AppRouteRecord[], item) => {
        let shouldHide = false
        if (roleType === 'super' && item.meta?.hideForSuperAdmin) {
          shouldHide = true
        } else if (roleType === 'clinic' && item.meta?.hideForAdmin) {
          shouldHide = true
        }

        if (!shouldHide) {
          const filteredItem = { ...item }
          if (filteredItem.children?.length) {
            filteredItem.children = filterHiddenMenus(filteredItem.children, roleType)
          }
          acc.push(filteredItem)
        }
        return acc
      }, [])
    }

    // 超级管理员拥有所有菜单权限，不需要按权限码过滤，但需要过滤掉 hideForSuperAdmin 的菜单
    if (isSuperAdmin) {
      menuList = filterHiddenMenus(menuList, 'super')
      return this.filterEmptyMenus(menuList)
    }

    // 非超管：必须确保他们有对应的 permission
    menuList = this.filterMenuByPermissions(menuList, permissions || [])

    // 诊所管理员：额外过滤掉 hideForAdmin 的菜单
    if (isClinicAdmin) {
      menuList = filterHiddenMenus(menuList, 'clinic')
    }

    return this.filterEmptyMenus(menuList)
  }

  /**
   * 处理后端控制模式的菜单（已废弃，当前项目使用前端控制模式）
   */
  private async processBackendMenu(): Promise<AppRouteRecord[]> {
    throw new Error('后端菜单模式已废弃，请使用前端控制模式（VITE_ACCESS_MODE=frontend）')
  }

  /**
   * 根据权限码过滤菜单
   */
  private filterMenuByPermissions(menu: AppRouteRecord[], permissions: string[]): AppRouteRecord[] {
    return menu.reduce((acc: AppRouteRecord[], item) => {
      const permission = item.meta?.permission
      // 如果没有配置 permission，则默认显示；如果配置了，则检查用户是否拥有该权限
      const hasPermission = !permission || permissions.includes(permission)
      const filteredItem = { ...item }
      const hasChildren = !!filteredItem.children?.length

      if (hasChildren) {
        filteredItem.children = this.filterMenuByPermissions(
          filteredItem.children || [],
          permissions
        )
      }

      if (hasChildren) {
        if (filteredItem.children && filteredItem.children.length > 0) {
          acc.push(filteredItem)
        }
        return acc
      }

      if (!hasPermission && (!filteredItem.children || filteredItem.children.length === 0)) {
        return acc
      }

      acc.push(filteredItem)

      return acc
    }, [])
  }

  private filterMenuByWorkspace(
    menu: AppRouteRecord[],
    workspaceType: WorkspaceType
  ): AppRouteRecord[] {
    return menu.reduce((items: AppRouteRecord[], route) => {
      const allowedTypes = route.meta?.workspaceTypes
      if (allowedTypes?.length && !allowedTypes.includes(workspaceType)) {
        return items
      }

      const filteredRoute = { ...route }
      if (filteredRoute.children?.length) {
        filteredRoute.children = this.filterMenuByWorkspace(filteredRoute.children, workspaceType)
        if (filteredRoute.children.length === 0) return items
      }

      items.push(filteredRoute)
      return items
    }, [])
  }

  /**
   * 递归过滤空菜单项
   */
  private filterEmptyMenus(menuList: AppRouteRecord[]): AppRouteRecord[] {
    return menuList
      .map((item) => {
        // 如果有子菜单，先递归过滤子菜单
        if (item.children && item.children.length > 0) {
          const filteredChildren = this.filterEmptyMenus(item.children)
          return {
            ...item,
            children: filteredChildren
          }
        }
        return item
      })
      .filter((item) => {
        // 如果定义了 children 属性（即使是空数组），说明这是一个目录菜单，应该保留
        if ('children' in item) {
          return true
        }

        // 如果有外链或 iframe，保留
        if (item.meta?.isIframe === true || item.meta?.link) {
          return true
        }

        // 如果有有效的 component，保留
        if (item.component && item.component !== '' && item.component !== RoutesAlias.Layout) {
          return true
        }

        // 其他情况过滤掉
        return false
      })
  }

  /**
   * 验证菜单列表是否有效
   */
  validateMenuList(menuList: AppRouteRecord[]): boolean {
    return Array.isArray(menuList) && menuList.length > 0
  }

  /**
   * 规范化菜单路径
   * 二级菜单现在使用绝对路径（以 / 开头），不需要拼接父路径
   */
  private normalizeMenuPaths(
    menuList: AppRouteRecord[],
    parentPath = '',
    level = 1
  ): AppRouteRecord[] {
    return menuList.map((item) => {
      // 构建完整路径
      const fullPath = this.buildFullPath(item.path || '', parentPath, level)

      // 递归处理子菜单（二级菜单已经是绝对路径，不需要传递父路径）
      const children = item.children?.length
        ? this.normalizeMenuPaths(item.children, '', level + 1)
        : item.children

      return {
        ...item,
        path: fullPath,
        children
      }
    })
  }

  /**
   * 验证菜单路径配置
   * 检测子菜单路径配置是否正确
   * 二级菜单现在要求使用绝对路径（以 / 开头）
   */
  private validateMenuPaths(menuList: AppRouteRecord[], level = 1): void {
    menuList.forEach((route) => {
      if (!route.children?.length) return

      route.children.forEach((child) => {
        const childPath = child.path || ''

        // 跳过合法的绝对路径：外部链接和 iframe 路由
        if (this.isValidAbsolutePath(childPath)) return

        // 二级菜单应该使用绝对路径（以 / 开头）
        if (level === 1 && !childPath.startsWith('/') && !this.isValidAbsolutePath(childPath)) {
          console.warn(
            `[路由配置警告] 子菜单 "${formatMenuTitle(child.meta?.title || '')}" (path: ${childPath}) 应该使用绝对路径\n` +
              `  建议使用绝对路径，如 '/parent/list' 而不是 'list'`
          )
        }
      })

      // 递归检查更深层级的子路由
      this.validateMenuPaths(route.children, level + 1)
    })
  }

  /**
   * 判断是否为合法的绝对路径
   */
  private isValidAbsolutePath(path: string): boolean {
    return (
      path.startsWith('http://') ||
      path.startsWith('https://') ||
      path.startsWith('/outside/iframe/')
    )
  }

  /**
   * 输出路径配置错误日志
   */
  private logPathError(
    route: AppRouteRecord,
    path: string,
    parentName: string,
    level: number,
    requiresSlash = false
  ): void {
    const routeName = String(route.name || path || '未知路由')
    const menuTitle = route.meta?.title || routeName
    const suggestedPath = requiresSlash ? `/${path}` : path.split('/').pop() || path.slice(1)

    const errorMessage = requiresSlash
      ? `${level + 1}级菜单的 path 必须以 / 开头`
      : `${level + 1}级菜单的 path 不能以 / 开头`

    console.error(
      `[路由配置错误] 菜单 "${formatMenuTitle(menuTitle)}" (name: ${routeName}, path: ${path}) 配置错误\n` +
        `  位置: ${parentName} > ${routeName}\n` +
        `  问题: ${errorMessage}\n` +
        `  当前配置: path: '${path}'\n` +
        `  应该改为: path: '${suggestedPath}'`
    )
  }

  /**
   * 构建完整路径
   * 二级菜单现在使用绝对路径，直接返回
   */
  private buildFullPath(path: string, parentPath: string, level = 1): string {
    if (!path) return ''

    // 外部链接直接返回
    if (path.startsWith('http://') || path.startsWith('https://')) {
      return path
    }

    // 如果已经是绝对路径，直接返回
    if (path.startsWith('/')) {
      return path
    }

    // 一级菜单：添加前导斜杠
    if (level === 1) {
      return `/${path}`
    }

    // 二级及以下菜单：如果没有前导斜杠，添加前导斜杠
    // （现在二级菜单应该已经配置了绝对路径，这里是兜底处理）
    return `/${path}`
  }
}
