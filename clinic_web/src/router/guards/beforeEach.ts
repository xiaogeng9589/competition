/**
 * 路由全局前置守卫模块
 *
 * 提供完整的路由导航守卫功能
 *
 * ## 主要功能
 *
 * - 登录状态验证和重定向
 * - 动态路由注册和权限控制
 * - 菜单数据获取和处理（前端/后端模式）
 * - 用户信息获取和缓存
 * - 页面标题设置
 * - 工作标签页管理
 * - 进度条和加载动画控制
 * - 静态路由识别和处理
 * - 错误处理和异常跳转
 *
 * ## 使用场景
 *
 * - 路由跳转前的权限验证
 * - 动态菜单加载和路由注册
 * - 用户登录状态管理
 * - 页面访问控制
 * - 路由级别的加载状态管理
 *
 * ## 工作流程
 *
 * 1. 检查登录状态，未登录跳转到登录页
 * 2. 首次访问时获取用户信息和菜单数据
 * 3. 根据权限动态注册路由
 * 4. 设置页面标题和工作标签页
 * 5. 处理根路径重定向到首页
 * 6. 未匹配路由跳转到 404 页面
 *
 * @module router/guards/beforeEach
 * @author Art Design Pro Team
 */
import type { Router, RouteLocationNormalized, NavigationGuardNext } from 'vue-router'
import { nextTick } from 'vue'
import NProgress from 'nprogress'
import { useSettingStore } from '@/store/modules/setting'
import { useUserStore } from '@/store/modules/user'
import { useMenuStore } from '@/store/modules/menu'
import { setWorktab } from '@/utils/navigation'
import { setPageTitle } from '@/utils/router'
import { RoutesAlias } from '../routesAlias'
import { staticRoutes } from '../routes/staticRoutes'
import { loadingService } from '@/utils/ui'
import { useCommon } from '@/hooks/core/useCommon'
import { useWorktabStore } from '@/store/modules/worktab'
import { useWorkspaceStore } from '@/store/modules/workspace'
import { fetchGetUserInfo } from '@/api/user'
import { ApiStatus } from '@/utils/http/status'
import { isHttpError } from '@/utils/http/error'
import { updateEchoAuthContext } from '@/utils/echo'
import {
  RouteRegistry,
  MenuProcessor,
  IframeRouteManager,
  RoutePermissionValidator,
  preloadRouteComponents
} from '../core'

// 路由注册器实例
let routeRegistry: RouteRegistry | null = null

// 菜单处理器实例
const menuProcessor = new MenuProcessor()

// 跟踪是否需要关闭 loading
let pendingLoading = false

// 路由初始化失败标记，防止死循环
// 一旦设置为 true，只有刷新页面或重新登录才能重置
let routeInitFailed = false

// 路由初始化进行中标记，防止并发请求
let routeInitInProgress = false

/**
 * 获取 pendingLoading 状态
 */
export function getPendingLoading(): boolean {
  return pendingLoading
}

/**
 * 重置 pendingLoading 状态
 */
export function resetPendingLoading(): void {
  pendingLoading = false
}

/**
 * 获取路由初始化失败状态
 */
export function getRouteInitFailed(): boolean {
  return routeInitFailed
}

/**
 * 重置路由初始化状态（用于重新登录场景）
 */
export function resetRouteInitState(): void {
  routeInitFailed = false
  routeInitInProgress = false
}

/**
 * 设置路由全局前置守卫
 */
export function setupBeforeEachGuard(router: Router): void {
  // 初始化路由注册器
  routeRegistry = new RouteRegistry(router)

  router.beforeEach(
    async (
      to: RouteLocationNormalized,
      from: RouteLocationNormalized,
      next: NavigationGuardNext
    ) => {
      try {
        await handleRouteGuard(to, from, next, router)
      } catch (error) {
        console.error('[RouteGuard] 路由守卫处理失败:', error)
        closeLoading()
        // 如果是 401 错误，跳转到登录页
        if (isUnauthorizedError(error)) {
          next({ name: 'Login', replace: true })
        } else {
          next({ name: 'Exception500', replace: true })
        }
      }
    }
  )
}

/**
 * 关闭 loading 效果
 */
function closeLoading(): void {
  if (pendingLoading) {
    nextTick(() => {
      loadingService.hideLoading()
      pendingLoading = false
    })
  }
}

/**
 * 处理路由守卫逻辑
 */
async function handleRouteGuard(
  to: RouteLocationNormalized,
  from: RouteLocationNormalized,
  next: NavigationGuardNext,
  router: Router
): Promise<void> {
  const settingStore = useSettingStore()
  const userStore = useUserStore()

  // 启动进度条
  if (settingStore.showNprogress) {
    NProgress.start()
  }

  // 不再显示全局 loading，改为在内容区域显示
  // pendingLoading = true
  // loadingService.showLoading()

  // 1. 检查登录状态
  if (!handleLoginStatus(to, userStore, next)) {
    return
  }

  // 2. 检查路由初始化是否已失败（防止死循环）
  if (routeInitFailed) {
    // 已经失败过，直接放行到错误页面，不再重试
    if (to.matched.length > 0) {
      next()
    } else {
      // 未匹配到路由，跳转到 500 页面
      next({ name: 'Exception500', replace: true })
    }
    return
  }

  // 3. 处理动态路由注册
  if (!routeRegistry?.isRegistered() && userStore.isLogin) {
    // 防止并发请求（快速连续导航场景）
    if (routeInitInProgress) {
      // 正在初始化中，等待完成后重新导航
      next(false)
      return
    }
    await handleDynamicRoutes(to, next, router)
    return
  }

  // 4. 处理根路径重定向
  if (handleRootPathRedirect(to, next)) {
    return
  }

  // 5. 处理已匹配的路由
  if (to.matched.length > 0) {
    setWorktab(to)
    setPageTitle(to)
    next()
    return
  }

  // 6. 未匹配到路由，跳转到 404
  next({ name: 'Exception404' })
}

/**
 * 处理登录状态
 * @returns true 表示可以继续，false 表示已处理跳转
 */
function handleLoginStatus(
  to: RouteLocationNormalized,
  userStore: ReturnType<typeof useUserStore>,
  next: NavigationGuardNext
): boolean {
  // 已登录或访问登录页或静态路由，直接放行
  if (
    userStore.isLogin ||
    to.path === RoutesAlias.Login ||
    (to.path !== '/' && isStaticRoute(to.path))
  ) {
    return true
  }

  // 未登录且访问需要权限的页面，跳转到登录页并携带 redirect 参数
  userStore.logOut()
  // 关闭 loading
  closeLoading()
  next({
    name: 'Login',
    query: { redirect: to.fullPath }
  })
  return false
}

/**
 * 检查路由是否为静态路由
 */
function isStaticRoute(path: string): boolean {
  const checkRoute = (routes: any[], targetPath: string): boolean => {
    return routes.some((route) => {
      // 处理动态路由参数匹配
      const routePath = route.path
      const pattern = routePath.replace(/:[^/]+/g, '[^/]+').replace(/\*/g, '.*')
      const regex = new RegExp(`^${pattern}$`)

      if (regex.test(targetPath)) {
        return true
      }
      if (route.children && route.children.length > 0) {
        return checkRoute(route.children, targetPath)
      }
      return false
    })
  }

  return checkRoute(staticRoutes, path)
}

/**
 * 处理动态路由注册
 */
async function handleDynamicRoutes(
  to: RouteLocationNormalized,
  next: NavigationGuardNext,
  router: Router
): Promise<void> {
  // 标记初始化进行中
  routeInitInProgress = true

  // 不再显示全局 loading
  // pendingLoading = true
  // loadingService.showLoading()

  try {
    // 1. 获取用户信息
    const switchedUser = await fetchUserInfo()

    // 2. 获取菜单数据
    let menuList = await menuProcessor.getMenuList()

    // 3. 验证菜单数据 - 如果后端没有返回菜单，使用默认仪表盘菜单
    if (!menuProcessor.validateMenuList(menuList)) {
      console.warn('[RouteGuard] 后端未返回菜单数据，使用默认仪表盘菜单')
      // 使用空数组，后续会添加默认仪表盘菜单
      menuList = []
    }

    // 4. 确保至少有仪表盘菜单（如果不存在才添加）
    const hasDashboard = menuList.some(
      (menu) => menu.path === '/dashboard' || menu.name === 'Dashboard'
    )

    if (!hasDashboard && useWorkspaceStore().type === 'clinic') {
      menuList.unshift({
        id: 1,
        pid: 0,
        path: '/dashboard',
        name: 'Dashboard',
        component: '/index/index',
        meta: {
          title: 'menus.dashboard.title',
          icon: 'ri:pie-chart-line',
          permission: 'DASHBOARD',
          keepAlive: false,
          authList: [],
          isHide: false
        },
        type: 1,
        role_id: null,
        permission: 'DASHBOARD',
        sort: 1,
        status: 1,
        icon: 'ri:pie-chart-line',
        is_show: 1,
        created_at: '2026-01-24 23:12:51',
        updated_at: '2026-01-24 23:12:51',
        deleted_at: null,
        children: [
          {
            id: 2,
            pid: 1,
            path: '/dashboard/console',
            name: 'Console',
            component: '/dashboard/console',
            meta: {
              title: 'menus.dashboard.console',
              keepAlive: false,
              fixedTab: true,
              permission: 'DASHBOARD',
              authList: [],
              isHide: false,
              icon: ''
            },
            type: 1,
            role_id: null,
            permission: 'DASHBOARD',
            sort: 1,
            status: 1,
            icon: null,
            is_show: 1,
            created_at: '2026-01-24 23:12:51',
            updated_at: '2026-01-24 23:12:51',
            deleted_at: null
          }
        ]
      })
    }

    // 4.5 确保个人中心路由始终可用（所有登录用户都能访问）
    const hasUserCenter = menuList.some((menu) =>
      menu.children?.some((child) => child.name === 'UserCenter')
    )
    if (!hasUserCenter) {
      // 查找是否已有 System 菜单
      const systemMenu = menuList.find((menu) => menu.path === '/system' || menu.name === 'System')
      const userCenterRoute = {
        path: '/system/user-center',
        name: 'UserCenter',
        component: '/system/user-center',
        meta: {
          title: 'menus.system.userCenter',
          isHide: true,
          keepAlive: true,
          isHideTab: true
        }
      }
      if (systemMenu) {
        if (!systemMenu.children) systemMenu.children = []
        systemMenu.children.push(userCenterRoute)
      } else {
        // 没有 System 菜单，创建一个隐藏的父路由
        menuList.push({
          path: '/system',
          name: 'System',
          component: '/index/index',
          meta: {
            title: 'menus.system.title',
            icon: 'ri:user-3-line',
            isHide: true
          },
          children: [userCenterRoute]
        })
      }
    }

    // 5. 注册动态路由
    routeRegistry?.register(menuList)
    preloadRouteComponents(router)

    // 6. 保存菜单数据到 store
    const menuStore = useMenuStore()
    menuStore.setMenuList(menuList)
    menuStore.addRemoveRouteFns(routeRegistry?.getRemoveRouteFns() || [])

    // 7. 保存 iframe 路由
    IframeRouteManager.getInstance().save()

    // 8. 验证工作标签页
    useWorktabStore().validateWorktabs(router)

    // 9. 验证目标路径权限
    const { homePath } = useCommon()

    // 菜单已注册，后续跳转均可正常进入守卫（包括切换账号）。
    routeInitInProgress = false

    // 切换账号后，统一重定向到首页，避免停留在上一个账号页面
    if (switchedUser) {
      closeLoading()
      next({
        path: homePath.value || '/',
        replace: true
      })
      return
    }

    const { path: validatedPath, hasPermission } = RoutePermissionValidator.validatePath(
      to.path,
      menuList,
      homePath.value || '/'
    )

    // 10. 重新导航到目标路由
    if (!hasPermission) {
      // 无权限访问，跳转到首页
      closeLoading()

      // 输出警告信息
      console.warn(`[RouteGuard] 用户无权限访问路径: ${to.path}，已跳转到首页`)

      // 直接跳转到首页
      next({
        path: validatedPath,
        replace: true
      })
    } else {
      // 有权限，正常导航
      next({
        path: to.path,
        query: to.query,
        hash: to.hash,
        replace: true
      })
    }
  } catch (error) {
    console.error('[RouteGuard] 动态路由注册失败:', error)

    // 关闭 loading
    closeLoading()

    // 401 错误：axios 拦截器已处理退出登录，取消当前导航
    if (isUnauthorizedError(error)) {
      // 重置状态，允许重新登录后再次初始化
      routeInitInProgress = false
      next(false)
      return
    }

    // 标记初始化失败，防止死循环
    routeInitFailed = true
    routeInitInProgress = false

    // 输出详细错误信息，便于排查
    if (isHttpError(error)) {
      console.error(`[RouteGuard] 错误码: ${error.code}, 消息: ${error.message}`)
    }

    // 路由初始化失败时展示错误页，避免跳到其他工作空间的页面。
    next({ name: 'Exception500', replace: true })
  }
}

/**
 * 获取用户信息
 */
async function fetchUserInfo(): Promise<boolean> {
  const userStore = useUserStore()
  const workspaceStore = useWorkspaceStore()
  const data = await fetchGetUserInfo()
  workspaceStore.hydrate(data)
  updateEchoAuthContext(data.current_workspace)
  userStore.setUserInfo(data)
  // 检查并清理工作台标签页（如果是不同用户登录）
  return userStore.checkAndClearWorktabs()
}

/**
 * 重置路由相关状态
 */
export function resetRouterState(delay: number): void {
  setTimeout(() => {
    resetRouterStateNow()
  }, delay)
}

export function resetRouterStateNow(): void {
  routeRegistry?.unregister()
  IframeRouteManager.getInstance().clear()

  const menuStore = useMenuStore()
  menuStore.removeAllDynamicRoutes()
  menuStore.setMenuList([])

  resetRouteInitState()
}

/**
 * 处理根路径重定向到首页
 * @returns true 表示已处理跳转，false 表示无需跳转
 */
function handleRootPathRedirect(to: RouteLocationNormalized, next: NavigationGuardNext): boolean {
  if (to.path !== '/') {
    return false
  }

  const { homePath } = useCommon()
  if (homePath.value && homePath.value !== '/') {
    next({ path: homePath.value, replace: true })
    return true
  }

  return false
}

/**
 * 判断是否为未授权错误（401）
 */
function isUnauthorizedError(error: unknown): boolean {
  return isHttpError(error) && error.code === ApiStatus.unauthorized
}
