/**
 * v-auth 权限指令
 *
 * 基于权限标识控制 DOM 元素的显示和隐藏（前端/后端模式通用）。
 * 如果用户没有对应权限，元素将从 DOM 中移除。
 *
 * ## 主要功能
 *
 * - 权限验证 - 通过 useAuth().hasAuth() 统一验证用户权限
 * - DOM 控制 - 无权限时自动移除元素，而非隐藏
 * - 响应式更新 - 权限变化时自动更新元素状态
 * - 超管绕过 - 超级管理员和诊所管理员自动拥有所有按钮权限
 *
 * ## 使用示例
 *
 * ```vue
 * <!-- 只有拥有 'add' 权限的用户才能看到新增按钮 -->
 * <el-button v-auth="'add'">新增</el-button>
 *
 * <!-- 只有拥有 'edit' 权限的用户才能看到编辑按钮 -->
 * <el-button v-auth="'edit'">编辑</el-button>
 *
 * <!-- 只有拥有 'delete' 权限的用户才能看到删除按钮 -->
 * <el-button v-auth="'delete'">删除</el-button>
 * ```
 *
 * ## 注意事项
 *
 * - 该指令会直接移除 DOM 元素，而不是使用 v-if 隐藏
 * - 前端模式：从当前工作空间读取按钮权限
 * - 后端模式：从路由 meta.authList 读取权限列表
 *
 * @module directives/auth
 * @author Art Design Pro Team
 */

import { useWorkspaceStore } from '@/store/modules/workspace'
import { router } from '@/router'
import { App, Directive, DirectiveBinding } from 'vue'

interface AuthBinding extends DirectiveBinding {
  value: string
}

function checkAuthPermission(el: HTMLElement, binding: AuthBinding): void {
  // 在函数内部调用 store，确保 Pinia 已初始化（不能在模块顶层调用）
  const workspaceStore = useWorkspaceStore()

  // 直接读环境变量，避免在指令 mounted 时序中调用 computed 导致的问题
  const isFrontendMode = import.meta.env.VITE_ACCESS_MODE === 'frontend'

  let hasPermission: boolean
  if (isFrontendMode) {
    // 当前工作空间的按钮权限由后端按上下文下发，不做角色自动放行。
    const frontendAuthList = workspaceStore.buttons
    hasPermission = frontendAuthList.includes(binding.value)
  } else {
    // 后端模式：从路由 meta.authList 读取权限标识
    const authList = (router.currentRoute.value.meta.authList as Array<{ authMark: string }>) || []
    hasPermission = authList.some((item) => item.authMark === binding.value)
  }

  if (!hasPermission) {
    removeElement(el)
  }
}

function removeElement(el: HTMLElement): void {
  if (el.parentNode) {
    el.parentNode.removeChild(el)
  }
}

const authDirective: Directive = {
  mounted: checkAuthPermission,
  updated: checkAuthPermission
}

export function setupAuthDirective(app: App): void {
  app.directive('auth', authDirective)
}
