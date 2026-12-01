<!-- 自定义侧边栏（极简无框悬浮导航，圆角联动全局 --custom-radius） -->
<template>
  <div class="art-sidebar" :class="{ 'is-dark-shell': isDark }">
    <!-- 主导航 -->
    <ElScrollbar
      class="sidebar-nav-block app-scrollbar"
      view-style="display: flex; position: relative; padding: 2px 0 12px;"
    >
      <!-- 选中背景（由 transform 驱动，圆角同步全局主题变量） -->
      <div class="active-indicator" :style="indicatorStyle" />
      <div
        v-for="item in navItems"
        :key="item.path"
        class="nav-item"
        :class="{ 'is-active': isMenuActive(item) }"
        @click="handleNav(item)"
        @mouseenter="showTip($event, formatMenuTitle(item.meta.title))"
        @mouseleave="hideTip"
      >
        <ArtSvgIcon :icon="item.meta.icon" class="nav-icon" />
        <span class="nav-label">{{ formatMenuTitle(item.meta.title) }}</span>
      </div>
    </ElScrollbar>
  </div>

  <!-- Tooltip（传送到 body，避免被父容器裁剪） -->
  <Teleport to="body">
    <div
      class="art-sidebar-tooltip"
      :class="{ 'is-visible': tipState.show }"
      :style="{ top: tipState.top + 'px', left: tipState.left + 'px' }"
    >
      <span class="tip-arrow" />
      {{ tipState.text }}
    </div>
  </Teleport>
</template>

<script setup lang="ts">
  import { computed, reactive, ref, onMounted, nextTick } from 'vue'
  import { useRoute } from 'vue-router'
  import { storeToRefs } from 'pinia'
  import { useMenuStore } from '@/store/modules/menu'
  import { useSettingStore } from '@/store/modules/setting'
  import { handleMenuJump } from '@/utils/navigation'
  import { formatMenuTitle } from '@/utils/router'
  import type { AppRouteRecord } from '@/types/router'

  defineOptions({ name: 'ArtCustomSidebar' })

  const route = useRoute()
  const menuStore = useMenuStore()
  const { isDark } = storeToRefs(useSettingStore())

  const navItems = computed(() => menuStore.menuList.filter((menu) => !menu.meta.isHide))

  // 当前激活菜单的下标
  const activeIndex = computed(() => navItems.value.findIndex((item) => isMenuActive(item)))

  // 首次挂载后才启用过渡，避免初次渲染从顶部滑入
  const isMounted = ref(false)
  onMounted(() => nextTick(() => (isMounted.value = true)))

  // 选中块与导航项同起点，顶部齐平内容主容器
  const indicatorStyle = computed(() => {
    const idx = activeIndex.value
    if (idx === -1) return { opacity: '0' }
    return {
      transform: `translateX(-50%) translateY(calc(${idx} * (var(--sidebar-item-height) + var(--sidebar-item-gap))))`,
      transition: isMounted.value ? 'transform 0.28s cubic-bezier(0.32, 0.72, 0, 1)' : 'none',
      opacity: '1'
    }
  })

  const tipState = reactive({ show: false, text: '', top: 0, left: 0 })

  const showTip = (event: MouseEvent, text: string) => {
    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect()
    tipState.top = rect.top + rect.height / 2
    tipState.left = rect.right + 12
    tipState.text = text
    tipState.show = true
  }

  const hideTip = () => {
    tipState.show = false
  }

  const isMenuActive = (item: AppRouteRecord): boolean => {
    const activePath = String(route.meta.activePath || route.path)
    return item.path === activePath || (item.children?.some(isMenuActive) ?? false)
  }

  const handleNav = (item: AppRouteRecord) => handleMenuJump(item, true)
</script>

<style lang="scss" scoped>
  .art-sidebar {
    --sidebar-item-width: 58px;
    --sidebar-item-height: 56px;
    --sidebar-item-radius: clamp(4px, var(--custom-radius), 14px);
    --sidebar-item-gap: 6px;
    --sidebar-item-fg: rgb(51 65 85 / 80%);
    --sidebar-item-hover-fg: #1e293b;
    --sidebar-hover-bg: rgb(255 255 255 / 48%);
    --sidebar-hover-border: rgb(255 255 255 / 72%);
    --sidebar-active-bg: linear-gradient(
      155deg,
      rgb(255 255 255 / 86%) 0%,
      color-mix(in srgb, var(--main-color) 16%, rgb(255 255 255 / 76%)) 100%
    );
    --sidebar-active-border: rgb(255 255 255 / 92%);
    --sidebar-active-shadow:
      inset 0 1px 0 rgb(255 255 255 / 96%),
      0 8px 18px -4px color-mix(in srgb, var(--main-color) 28%, rgb(30 64 175 / 16%)),
      0 2px 6px -1px rgb(30 64 175 / 10%);
    --sidebar-active-fg: color-mix(in srgb, var(--main-color) 78%, #0f172a);
    --sidebar-active-sheen: linear-gradient(
      180deg,
      rgb(255 255 255 / 54%) 0%,
      rgb(255 255 255 / 0%) 52%
    );

    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 100%;
    height: 100%;
    background: transparent;

    /* 无框透明主导航区 */
    .sidebar-nav-block {
      position: relative;
      display: flex;
      flex-direction: column;
      gap: var(--sidebar-item-gap);
      align-items: center;
      width: 100%;
      height: 100%;
      background: transparent;
      border: none !important;
      box-shadow: none;

      .active-indicator {
        position: absolute;
        top: 2px;
        left: 50%;
        z-index: 0;
        box-sizing: border-box;
        width: var(--sidebar-item-width);
        height: var(--sidebar-item-height);
        pointer-events: none;
        background: var(--sidebar-active-bg);
        backdrop-filter: blur(20px) saturate(180%);
        border: 1px solid var(--sidebar-active-border);
        border-radius: var(--sidebar-item-radius);
        box-shadow: var(--sidebar-active-shadow);

        /* 顶部高光，增加玻璃的通透层次 */
        &::after {
          position: absolute;
          inset: 0;
          pointer-events: none;
          content: '';
          background: var(--sidebar-active-sheen);
          border-radius: inherit;
        }
      }
    }

    /* 共用导航项 */
    .nav-item {
      position: relative;
      z-index: 1;
      box-sizing: border-box;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
      align-items: center;
      justify-content: center;
      width: var(--sidebar-item-width);
      height: var(--sidebar-item-height);
      color: var(--sidebar-item-fg);
      cursor: pointer;
      border: 1px solid transparent;
      border-radius: var(--sidebar-item-radius);
      transition:
        color 0.2s ease,
        background 0.2s ease,
        border-color 0.2s ease,
        box-shadow 0.2s ease;

      .nav-icon {
        flex-shrink: 0;
        font-size: 20px;
        transition: transform 0.22s cubic-bezier(0.34, 1.25, 0.64, 1);
      }

      .nav-label {
        width: 100%;
        margin-top: 3px;
        overflow: hidden;
        font-size: 11px;
        font-weight: 500;
        line-height: 1.2;
        text-align: center;
        text-overflow: ellipsis;
        white-space: nowrap;
      }

      &:hover:not(.is-active) {
        color: var(--sidebar-item-hover-fg);
        background: var(--sidebar-hover-bg);
        backdrop-filter: blur(12px) saturate(150%);
        border-color: var(--sidebar-hover-border);

        .nav-icon {
          transform: translateY(-1px) scale(1.04);
        }
      }

      &.is-active {
        color: var(--sidebar-active-fg);

        .nav-icon {
          transform: scale(1.04);
        }

        .nav-label {
          font-weight: 600;
        }

        :deep(.art-svg-icon) {
          color: inherit !important;
        }
      }
    }

    &.is-dark-shell {
      --sidebar-item-fg: rgb(203 218 242 / 70%);
      --sidebar-item-hover-fg: #f1f6ff;
      --sidebar-hover-bg: rgb(255 255 255 / 10%);
      --sidebar-hover-border: rgb(182 212 255 / 18%);
      --sidebar-active-bg: linear-gradient(
        155deg,
        color-mix(in srgb, var(--main-color) 36%, rgb(255 255 255 / 14%)) 0%,
        color-mix(in srgb, var(--main-color) 20%, rgb(15 23 42 / 64%)) 100%
      );
      --sidebar-active-border: color-mix(in srgb, var(--main-color) 42%, rgb(255 255 255 / 26%));
      --sidebar-active-shadow:
        inset 0 1px 0 rgb(255 255 255 / 24%),
        0 8px 20px -4px rgb(2 6 23 / 52%),
        0 0 14px -2px color-mix(in srgb, var(--main-color) 34%, transparent);
      --sidebar-active-fg: #f4f8ff;
      --sidebar-active-sheen: linear-gradient(
        180deg,
        rgb(255 255 255 / 22%) 0%,
        rgb(255 255 255 / 0%) 52%
      );
    }
  }
</style>

<style lang="scss">
  // Tooltip 全局样式（不使用 scoped，因为它被 Teleport 到 body）
  .art-sidebar-tooltip {
    --tooltip-bg: rgb(26 32 52 / 86%);
    --tooltip-color: #fff;
    --tooltip-border: rgb(255 255 255 / 18%);

    position: fixed;
    z-index: 9999;
    padding: 6px 12px;
    font-size: 12px;
    line-height: 1.4;
    color: var(--tooltip-color);
    white-space: nowrap;
    pointer-events: none;
    background: var(--tooltip-bg);
    backdrop-filter: blur(16px) saturate(160%);
    border: 1px solid var(--tooltip-border);
    border-radius: calc(var(--custom-radius) - 2px);
    box-shadow: 0 6px 18px rgb(0 0 0 / 20%);
    opacity: 0;
    transition:
      opacity 0.16s,
      transform 0.16s;
    transform: translateY(-50%) translateX(-4px);

    &.is-visible {
      opacity: 1;
      transform: translateY(-50%) translateX(0);
    }

    .tip-arrow {
      position: absolute;
      top: 50%;
      left: -5px;
      width: 0;
      height: 0;
      border-color: transparent var(--tooltip-bg) transparent transparent;
      border-style: solid;
      border-width: 5px 5px 5px 0;
      transform: translateY(-50%);
    }
  }

  .dark .art-sidebar-tooltip {
    --tooltip-bg: rgb(24 30 48 / 86%);
    --tooltip-color: #fff;
    --tooltip-border: rgb(182 212 255 / 24%);
  }
</style>
