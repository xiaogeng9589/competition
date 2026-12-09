<!-- 顶部栏 -->
<template>
  <div
    class="app-header-bar w-full"
    :class="[
      { 'is-dark-shell': isDark },
      tabStyle === 'tab-card' || tabStyle === 'tab-google' ? 'mb-5 max-sm:mb-3 !bg-box' : ''
    ]"
  >
    <div
      class="app-header-main relative box-border flex-b select-none"
      :class="[
        tabStyle === 'tab-card' || tabStyle === 'tab-google'
          ? 'border-b border-[var(--art-card-border)]'
          : ''
      ]"
    >
      <div class="header-left-area">
        <RouterLink class="header-brand" :to="homePath" :aria-label="AppConfig.systemInfo.name">
          <ArtLogo class="header-brand-logo" :size="36" />
          <span class="header-brand-name">{{ AppConfig.systemInfo.name }}</span>
          <span v-if="isPlatformWorkspace" class="platform-mode-pill">
            <span class="pulse-dot" />
            平台中台
          </span>
        </RouterLink>
        <ArtIconButton
          v-if="shouldShowMenuToggle"
          class="header-menu-toggle mr-2"
          icon="ri:menu-line"
          @click="toggleSidebar"
        />
        <ArtTopSubMenu v-if="shouldShowTopSubMenu" :list="currentSubMenuList" />
      </div>

      <div class="flex-c gap-2.5">
        <!-- 平台运营待办速览（仅平台超管工作空间） -->
        <ElPopover
          v-if="isPlatformWorkspace"
          placement="bottom-end"
          :width="300"
          trigger="click"
          popper-class="platform-inbox-popover"
        >
          <template #reference>
            <ArtIconButton icon="ri:inbox-archive-line" class="notice-button relative">
              <div
                v-if="sidebarBadgeStore.total > 0"
                class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-danger text-white text-[10px] flex items-center justify-center rounded-full border-2 border-background font-bold"
              >
                {{ sidebarBadgeStore.total > 99 ? '99+' : sidebarBadgeStore.total }}
              </div>
            </ArtIconButton>
          </template>
          <div class="platform-inbox">
            <div class="platform-inbox-head">
              <div>
                <strong>平台待办中心</strong>
                <span>实时汇总审批、工单与到期预警</span>
              </div>
              <ElButton link type="primary" size="small" @click="sidebarBadgeStore.refresh(true)"
                >刷新</ElButton
              >
            </div>
            <div class="platform-inbox-list">
              <button
                v-for="item in platformInboxItems"
                :key="item.path"
                type="button"
                class="platform-inbox-item"
                @click="router.push(item.path)"
              >
                <span class="inbox-icon" :class="`tone-${item.tone}`">
                  <ArtSvgIcon :icon="item.icon" />
                </span>
                <span class="inbox-text">
                  <strong>{{ item.title }}</strong>
                  <small>{{ item.desc }}</small>
                </span>
                <span v-if="item.count > 0" class="inbox-badge" :class="`tone-${item.tone}`">
                  {{ item.count }}
                </span>
                <ArtSvgIcon v-else icon="ri:check-line" class="inbox-ok" />
              </button>
            </div>
          </div>
        </ElPopover>

        <!-- 全屏按钮 -->
        <ArtIconButton
          v-if="shouldShowFullscreen"
          :icon="isFullscreen ? 'ri:fullscreen-exit-line' : 'ri:fullscreen-fill'"
          :class="[!isFullscreen ? 'full-screen-btn' : 'exit-full-screen-btn', 'ml-3']"
          class="max-md:!hidden"
          @click="toggleFullScreen"
        />

        <!-- 国际化按钮 -->
        <ElDropdown
          @command="changeLanguage"
          popper-class="langDropDownStyle"
          v-if="shouldShowLanguage"
        >
          <ArtIconButton icon="ri:translate-2" class="language-btn text-[19px]" />
          <template #dropdown>
            <ElDropdownMenu>
              <div v-for="item in languageOptions" :key="item.value" class="lang-btn-item">
                <ElDropdownItem
                  :command="item.value"
                  :class="{ 'is-selected': locale === item.value }"
                >
                  <span class="menu-txt">{{ item.label }}</span>
                  <ArtSvgIcon icon="ri:check-fill" v-if="locale === item.value" />
                </ElDropdownItem>
              </div>
            </ElDropdownMenu>
          </template>
        </ElDropdown>

        <!-- 通知按钮 -->
        <ArtIconButton
          v-if="shouldShowNotification && isClinicWorkspace"
          icon="ri:notification-2-line"
          class="notice-button relative"
          @click="visibleNotice"
        >
          <div
            v-if="notificationStore.unreadCount > 0"
            class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-danger text-white text-[10px] flex items-center justify-center rounded-full border-2 border-background font-bold"
          >
            {{ notificationStore.unreadCount > 99 ? '99+' : notificationStore.unreadCount }}
          </div>
        </ArtIconButton>

        <!-- AI 身边医生 · 患者咨询接管按钮 -->
        <ElTooltip
          v-if="shouldShowChat && isClinicWorkspace"
          :content="
            patientHandoffStore.pendingCount > 0
              ? patientHandoffStore.hasRedCard
                ? `AI 身边医生红牌预警：有 ${patientHandoffStore.pendingCount} 条患者咨询待人工接管`
                : `AI 身边医生：有 ${patientHandoffStore.pendingCount} 条患者咨询待人工接管`
              : 'AI 身边医生 · 患者咨询接管'
          "
          placement="bottom"
        >
          <ArtIconButton
            icon="ri:message-3-line"
            class="chat-button relative"
            :class="{
              'is-urgent-handoff': patientHandoffStore.pendingCount > 0,
              'is-red-card': patientHandoffStore.hasRedCard
            }"
            @click="openChat"
          >
            <div
              v-if="patientHandoffStore.pendingCount > 0"
              class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-danger text-white text-[10px] flex items-center justify-center rounded-full border-2 border-background font-bold"
            >
              {{ patientHandoffStore.pendingCount > 99 ? '99+' : patientHandoffStore.pendingCount }}
            </div>
          </ArtIconButton>
        </ElTooltip>

        <!-- 设置按钮 -->
        <div v-if="shouldShowSettings" class="flex-cc">
          <ArtIconButton icon="ri:settings-line" class="setting-btn" @click="openSetting" />
        </div>

        <!-- 主题切换按钮 -->
        <ArtIconButton
          v-if="shouldShowThemeToggle"
          @click="themeAnimation"
          :icon="isDark ? 'ri:sun-fill' : 'ri:moon-line'"
        />

        <!-- 用户头像、菜单 -->
        <ArtUserMenu />
      </div>
    </div>

    <!-- 标签页 -->
    <ArtWorkTab />

    <!-- 通知 -->
    <ArtNotification v-model:value="showNotice" ref="notice" />
  </div>
</template>

<script setup lang="ts">
  import { useI18n } from 'vue-i18n'
  import AppConfig from '@/config'
  import { useRouter } from 'vue-router'
  import { useFullscreen, useWindowSize } from '@vueuse/core'
  import { LanguageEnum } from '@/enums/appEnum'
  import { useSettingStore } from '@/store/modules/setting'
  import { useUserStore } from '@/store/modules/user'
  import { useMenuStore } from '@/store/modules/menu'
  import { usePatientHandoffStore } from '@/store/modules/patientHandoff'
  import { useNotificationStore } from '@/store/modules/notification'
  import { useSidebarBadgeStore } from '@/store/modules/sidebarBadge'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { languageOptions } from '@/locales'
  import { mittBus } from '@/utils/sys'
  import { findActiveSidebarMenu } from '@/utils/router'
  import { themeAnimation } from '@/utils/ui/animation'
  import { useCommon } from '@/hooks/core/useCommon'
  import { useHeaderBar } from '@/hooks/core/useHeaderBar'
  import type { AppRouteRecord } from '@/types/router'
  import ArtUserMenu from './widget/ArtUserMenu.vue'
  import ArtTopSubMenu from '../art-menus/art-top-sub-menu/index.vue'

  defineOptions({ name: 'ArtHeaderBar' })

  const MOBILE_SIDEBAR_BREAKPOINT = 1180

  const router = useRouter()
  const { locale } = useI18n()

  const settingStore = useSettingStore()
  const userStore = useUserStore()
  const menuStore = useMenuStore()
  const patientHandoffStore = usePatientHandoffStore()
  const notificationStore = useNotificationStore()
  const sidebarBadgeStore = useSidebarBadgeStore()
  const workspaceStore = useWorkspaceStore()
  const isClinicWorkspace = computed(() => workspaceStore.type === 'clinic')
  const isPlatformWorkspace = computed(() => workspaceStore.type === 'platform')

  const platformInboxItems = computed(() => {
    const p = sidebarBadgeStore.platformCounts
    return [
      {
        title: '入驻审核申请',
        desc: p.applications > 0 ? `${p.applications} 家新诊所待核验` : '暂无待审核申请',
        count: p.applications,
        tone: 'danger',
        icon: 'ri:file-user-line',
        path: '/platform/organizations'
      },
      {
        title: '客户工单待响应',
        desc: p.tickets > 0 ? `${p.tickets} 条工单处理中` : '工单均已响应',
        count: p.tickets,
        tone: 'danger',
        icon: 'ri:customer-service-2-line',
        path: '/platform/tickets'
      },
      {
        title: '7 天内临期订阅',
        desc: p.expiring7 > 0 ? `${p.expiring7} 家诊所急需续期跟进` : '近期无紧急到期',
        count: p.expiring7,
        tone: 'warning',
        icon: 'ri:alarm-warning-line',
        path: '/platform/expiry'
      },
      {
        title: '待开具电子发票',
        desc: p.invoices > 0 ? `${p.invoices} 张发票待提交开票` : '无待开具发票',
        count: p.invoices,
        tone: 'primary',
        icon: 'ri:bill-line',
        path: '/platform/commercial/orders'
      },
      {
        title: '系统运行健康度',
        desc: '查看数据库、Redis 与隔离边界',
        count: 0,
        tone: 'success',
        icon: 'ri:heart-pulse-line',
        path: '/platform/health'
      }
    ]
  })

  // 顶部栏功能配置
  const {
    shouldShowFullscreen,
    shouldShowNotification,
    shouldShowChat,
    shouldShowLanguage,
    shouldShowSettings,
    shouldShowThemeToggle
  } = useHeaderBar()

  const { isDark, tabStyle, showMenuButton, menuOpen } = storeToRefs(settingStore)

  const { language } = storeToRefs(userStore)
  const { menuList } = storeToRefs(menuStore)

  const showNotice = ref(false)
  const notice = ref(null)

  const { width } = useWindowSize()
  const shouldShowMenuToggle = computed(
    () => showMenuButton.value && width.value <= MOBILE_SIDEBAR_BREAKPOINT
  )

  const filterMenuItems = (items: AppRouteRecord[]): AppRouteRecord[] => {
    return items
      .filter((item) => {
        if (item.meta.isHide) {
          return false
        }

        if (item.children?.length) {
          return filterMenuItems(item.children).length > 0
        }

        return true
      })
      .map((item) => ({
        ...item,
        children: item.children ? filterMenuItems(item.children) : undefined
      }))
  }

  const currentRootMenu = computed(() =>
    findActiveSidebarMenu(router.currentRoute.value, menuList.value)
  )

  const shouldHideCurrentTopSubMenu = computed(() => !!currentRootMenu.value?.meta?.hideTopSubMenu)

  const currentSubMenuList = computed(() => {
    const children = currentRootMenu.value?.children ?? []
    return filterMenuItems(children)
  })

  const shouldShowTopSubMenu = computed(
    () => !shouldHideCurrentTopSubMenu.value && currentSubMenuList.value.length > 1
  )

  const { isFullscreen, toggle: toggleFullscreen } = useFullscreen()

  onMounted(() => {
    initLanguage()
    document.addEventListener('click', bodyCloseNotice)
    patientHandoffStore.startPolling()
  })

  onUnmounted(() => {
    document.removeEventListener('click', bodyCloseNotice)
    patientHandoffStore.stopPolling()
  })

  /**
   * 切换全屏状态
   */
  const toggleFullScreen = (): void => {
    toggleFullscreen()
  }

  const toggleSidebar = (): void => {
    settingStore.setMenuOpen(!menuOpen.value)
  }

  const { refresh, homePath } = useCommon()

  /**
   * 刷新页面
   * @param {number} time - 延迟时间，默认为0毫秒
   */
  const reload = (time: number = 0): void => {
    setTimeout(() => {
      refresh()
    }, time)
  }

  /**
   * 初始化语言设置
   */
  const initLanguage = (): void => {
    locale.value = language.value
  }

  /**
   * 切换系统语言
   * @param {LanguageEnum} lang - 目标语言类型
   */
  const changeLanguage = (lang: LanguageEnum): void => {
    if (locale.value === lang) return
    locale.value = lang
    userStore.setLanguage(lang)
    reload(50)
  }

  /**
   * 打开设置面板
   */
  const openSetting = (): void => {
    mittBus.emit('openSetting')
  }

  /**
   * 点击页面其他区域关闭通知面板
   * @param {Event} e - 点击事件对象
   */
  const bodyCloseNotice = (e: any): void => {
    if (!showNotice.value) return

    const target = e.target as HTMLElement

    // 检查是否点击了通知按钮或通知面板内部
    const isNoticeButton = target.closest('.notice-button')
    const isNoticePanel = target.closest('.art-notification-panel')

    if (!isNoticeButton && !isNoticePanel) {
      showNotice.value = false
    }
  }

  /**
   * 切换通知面板显示状态
   */
  const visibleNotice = (): void => {
    showNotice.value = !showNotice.value
  }

  /**
   * 打开聊天窗口
   */
  const openChat = (): void => {
    mittBus.emit('openChat')
  }
</script>

<style lang="scss" scoped>
  .app-header-bar {
    background: transparent;

    &:not(.is-dark-shell) {
      &.\!bg-box {
        background: rgb(255 255 255 / 56%) !important;
        backdrop-filter: blur(18px) saturate(135%);
      }

      :deep(.hover\:bg-hover-color:hover) {
        background-color: rgb(255 255 255 / 60%) !important;
        backdrop-filter: blur(10px);
      }

      :deep(.art-pill-tabs .pill-track) {
        background: rgb(255 255 255 / 56%);
        backdrop-filter: blur(14px);
        border: 1px solid rgb(255 255 255 / 76%);
      }
    }

    &.is-dark-shell {
      background: transparent;

      &.\!bg-box {
        background: rgb(14 19 34 / 38%) !important;
        backdrop-filter: blur(20px) saturate(145%);
      }

      .header-brand {
        color: #f1f6ff;
        text-shadow: 0 1px 10px rgb(66 133 244 / 24%);
      }

      :deep(.hover\:bg-hover-color:hover) {
        background-color: rgb(255 255 255 / 12%) !important;
        backdrop-filter: blur(10px);
      }

      :deep(.art-pill-tabs .pill-track) {
        background: rgb(14 20 38 / 42%);
        backdrop-filter: blur(14px);
        border: 1px solid rgb(162 196 255 / 16%);
      }
    }
  }

  .app-header-main {
    height: var(--app-navigation-size, 60px);
  }

  .header-left-area {
    display: flex;
    flex: 1;
    align-items: center;
    min-width: 0;
    height: var(--app-navigation-size, 60px);
    line-height: normal;
  }

  .header-brand {
    display: flex;
    flex-shrink: 0;
    gap: 10px;
    align-items: center;
    min-width: 0;
    margin: 0 20px 0 12px;
    color: var(--art-gray-900);
    text-decoration: none;
  }

  .header-brand-logo {
    flex-shrink: 0;
  }

  .header-brand-name {
    overflow: hidden;
    font-size: 20px;
    font-weight: 400;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .platform-mode-pill {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    padding: 3px 10px;
    font-size: 11px;
    font-weight: 600;
    color: var(--el-color-primary);
    letter-spacing: 0.02em;
    white-space: nowrap;
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border: 1px solid color-mix(in srgb, var(--el-color-primary) 26%, transparent);
    border-radius: 999px;

    .pulse-dot {
      width: 6px;
      height: 6px;
      background: #10b981;
      border-radius: 50%;
      box-shadow: 0 0 0 3px rgb(16 185 129 / 22%);
    }
  }

  .platform-inbox {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .platform-inbox-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--el-border-color-lighter);

    strong {
      display: block;
      font-size: 14px;
      color: var(--el-text-color-primary);
    }

    span {
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }

  .platform-inbox-list {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  .platform-inbox-item {
    display: flex;
    gap: 10px;
    align-items: center;
    width: 100%;
    padding: 8px 10px;
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 8px;
    transition: background-color 0.16s ease;

    &:hover {
      background: var(--el-fill-color-light);
    }

    .inbox-icon {
      display: inline-flex;
      flex-shrink: 0;
      align-items: center;
      justify-content: center;
      width: 30px;
      height: 30px;
      font-size: 15px;
      border-radius: 8px;

      &.tone-danger {
        color: #ef4444;
        background: rgb(239 68 68 / 12%);
      }

      &.tone-warning {
        color: #f59e0b;
        background: rgb(245 158 11 / 14%);
      }

      &.tone-primary {
        color: var(--el-color-primary);
        background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
      }

      &.tone-success {
        color: #10b981;
        background: rgb(16 185 129 / 12%);
      }
    }

    .inbox-text {
      flex: 1;
      min-width: 0;

      strong {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: var(--el-text-color-primary);
      }

      small {
        display: block;
        margin-top: 2px;
        font-size: 11px;
        color: var(--el-text-color-secondary);
      }
    }

    .inbox-badge {
      padding: 2px 7px;
      font-size: 11px;
      font-weight: 700;
      font-variant-numeric: tabular-nums;
      border-radius: 999px;

      &.tone-danger {
        color: #dc2626;
        background: rgb(239 68 68 / 12%);
      }

      &.tone-warning {
        color: #d97706;
        background: rgb(245 158 11 / 14%);
      }

      &.tone-primary {
        color: var(--el-color-primary);
        background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
      }
    }

    .inbox-ok {
      font-size: 15px;
      color: #10b981;
    }
  }

  @media screen and (width > 1180px) {
    .header-brand {
      margin-left: calc((var(--app-sidebar-width, 80px) - 36px) / 2);
    }
  }

  .header-menu-toggle {
    display: none;
    flex-shrink: 0;
  }

  /* Custom animations */
  @keyframes rotate180 {
    0% {
      transform: rotate(0);
    }

    100% {
      transform: rotate(180deg);
    }
  }

  @keyframes shake {
    0% {
      transform: rotate(0);
    }

    25% {
      transform: rotate(-5deg);
    }

    50% {
      transform: rotate(5deg);
    }

    75% {
      transform: rotate(-5deg);
    }

    100% {
      transform: rotate(0);
    }
  }

  @keyframes expand {
    0% {
      transform: scale(1);
    }

    50% {
      transform: scale(1.1);
    }

    100% {
      transform: scale(1);
    }
  }

  @keyframes shrink {
    0% {
      transform: scale(1);
    }

    50% {
      transform: scale(0.9);
    }

    100% {
      transform: scale(1);
    }
  }

  @keyframes moveUp {
    0% {
      transform: translateY(0);
    }

    50% {
      transform: translateY(-3px);
    }

    100% {
      transform: translateY(0);
    }
  }

  @keyframes breathing {
    0% {
      opacity: 0.4;
      transform: scale(0.9);
    }

    50% {
      opacity: 1;
      transform: scale(1.1);
    }

    100% {
      opacity: 0.4;
      transform: scale(0.9);
    }
  }

  /* Hover animation classes */
  .refresh-btn:hover :deep(.art-svg-icon) {
    animation: rotate180 0.5s;
  }

  .language-btn:hover :deep(.art-svg-icon) {
    animation: moveUp 0.4s;
  }

  .setting-btn:hover :deep(.art-svg-icon) {
    animation: rotate180 0.5s;
  }

  .full-screen-btn:hover :deep(.art-svg-icon) {
    animation: expand 0.6s forwards;
  }

  .exit-full-screen-btn:hover :deep(.art-svg-icon) {
    animation: shrink 0.6s forwards;
  }

  .notice-button:hover :deep(.art-svg-icon) {
    animation: shake 0.5s ease-in-out;
  }

  .chat-button:hover :deep(.art-svg-icon) {
    animation: shake 0.5s ease-in-out;
  }

  .chat-button.is-urgent-handoff {
    color: var(--el-color-danger);
    background: color-mix(in srgb, var(--el-color-danger) 12%, transparent);
    border-radius: 50%;
    animation: handoff-ring-pulse 1.8s ease-out infinite;

    :deep(.art-svg-icon) {
      color: var(--el-color-danger);
      animation: handoff-urgent-shake 2.2s ease-in-out infinite;
    }
  }

  .chat-button.is-urgent-handoff.is-red-card {
    background: color-mix(in srgb, var(--el-color-danger) 18%, transparent);
  }

  @keyframes handoff-urgent-shake {
    0%,
    55%,
    100% {
      transform: rotate(0deg) scale(1);
    }

    62% {
      transform: rotate(-16deg) scale(1.1);
    }

    70% {
      transform: rotate(15deg) scale(1.12);
    }

    78% {
      transform: rotate(-12deg) scale(1.08);
    }

    86% {
      transform: rotate(9deg) scale(1.04);
    }

    93% {
      transform: rotate(-4deg) scale(1.01);
    }
  }

  @keyframes handoff-ring-pulse {
    0% {
      box-shadow: 0 0 0 0 rgb(239 68 68 / 42%);
    }

    70% {
      box-shadow: 0 0 0 9px rgb(239 68 68 / 0%);
    }

    100% {
      box-shadow: 0 0 0 0 rgb(239 68 68 / 0%);
    }
  }

  /* Breathing animation for chat dot */
  .breathing-dot {
    animation: breathing 1.5s ease-in-out infinite;
  }

  @media screen and (width <= 1180px) {
    .header-menu-toggle {
      display: inline-flex;
    }
  }

  /* iPad breakpoint adjustments */
  @media screen and (width <= 768px) {
    .logo2 {
      display: block !important;
    }

    /* 修复手机端头部溢出问题 */
    .flex-b {
      max-width: 100vw;
      overflow-x: hidden;
    }

    .flex-c {
      flex-shrink: 1;
      min-width: 0;
    }

    /* 右侧按钮组不压缩 */
    .gap-2\.5 {
      flex-shrink: 0;
      gap: 0.5rem;
    }
  }

  @media screen and (width <= 640px) {
    .header-brand {
      flex-shrink: 1;
      gap: 6px;
      margin-right: 8px;
      margin-left: 8px;
    }

    .header-brand-name {
      font-size: 14px;
    }

    .btn-box {
      width: 40px;
    }

    /* 进一步优化小屏幕 */
    .gap-2\.5 {
      gap: 0.25rem;
    }
  }
</style>

<style lang="scss">
  .platform-inbox-popover.el-popover {
    background: var(--el-bg-color-overlay) !important;
    border: 1px solid var(--el-border-color-light) !important;
    border-radius: calc(var(--custom-radius) + 2px) !important;
    box-shadow: 0 14px 36px rgb(15 23 42 / 18%) !important;
    backdrop-filter: none !important;
  }

  .dark .platform-inbox-popover.el-popover {
    background: #18181c !important;
    border-color: #2c2c34 !important;
    box-shadow: 0 18px 42px rgb(0 0 0 / 60%) !important;
  }
</style>
