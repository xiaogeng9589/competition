<!-- 自定义侧边栏（纯原生，无 Element Plus 菜单组件） -->
<template>
  <div class="art-sidebar">
    <!-- 主导航 -->
    <ElScrollbar
      class="sidebar-nav-block app-scrollbar"
      view-style="display: flex; position: relative"
    >
      <!-- 方形选中背景（由 transform 驱动） -->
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
  import { useMenuStore } from '@/store/modules/menu'
  import { handleMenuJump } from '@/utils/navigation'
  import { formatMenuTitle } from '@/utils/router'
  import type { AppRouteRecord } from '@/types/router'

  defineOptions({ name: 'ArtCustomSidebar' })

  const route = useRoute()
  const menuStore = useMenuStore()

  const navItems = computed(() => menuStore.menuList.filter((menu) => !menu.meta.isHide))

  // 当前激活菜单的下标
  const activeIndex = computed(() => navItems.value.findIndex((item) => isMenuActive(item)))

  // 首次挂载后才启用过渡，避免初次渲染从顶部滑入
  const isMounted = ref(false)
  onMounted(() => nextTick(() => (isMounted.value = true)))

  // 选中背景与导航项同起点，顶部贴齐侧栏
  const indicatorStyle = computed(() => {
    const idx = activeIndex.value
    if (idx === -1) return { opacity: '0' }
    return {
      transform: `translateX(-50%) translateY(calc(${idx} * (var(--sidebar-item-size) + var(--sidebar-item-gap))))`,
      transition: isMounted.value ? 'transform 0.38s cubic-bezier(0.4, 0, 0.2, 1)' : 'none',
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
    --sidebar-item-size: 60px;
    --sidebar-item-gap: 8px;

    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 100%;
    height: 100%;

    // 主导航区（背景跟随主题：亮色白底，暗色深色底）
    .sidebar-nav-block {
      height: 100%;
      position: relative;
      display: flex;
      flex-direction: column;
      gap: var(--sidebar-item-gap);
      align-items: center;
      width: 100%;
      padding: 0 0 6px;
      overflow: hidden;
      border: none !important;
      border-radius: 20px;
      box-shadow: none;
      transition:
        background 0.2s,
        box-shadow 0.2s;

      // 滑动指示器（黑白主题：亮色用深灰黑，暗色用浅灰白）
      .active-indicator {
        position: absolute;
        top: 0;
        left: 50%;
        z-index: 0;
        width: var(--sidebar-item-size);
        height: var(--sidebar-item-size);
        pointer-events: none;
        background: var(--art-gray-900);
        border-radius: 12px;
        box-shadow: 0 4px 10px color-mix(in srgb, var(--art-gray-900) 30%, transparent);
      }
    }

    // 共用导航项
    .nav-item {
      position: relative;
      z-index: 1;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
      align-items: center;
      justify-content: center;
      width: var(--sidebar-item-size);
      height: var(--sidebar-item-size);
      color: var(--art-gray-600);
      cursor: pointer;
      border-radius: 12px;
      transition:
        color 0.2s,
        background 0.2s;

      .nav-icon {
        flex-shrink: 0;
        font-size: 21px;
      }

      .nav-label {
        width: 100%;
        margin-top: 3px;
        overflow: hidden;
        font-size: 11px;
        line-height: 1.2;
        text-align: center;
        text-overflow: ellipsis;
        white-space: nowrap;
      }

      &:hover:not(.is-active) {
        color: var(--art-gray-900);
        background: var(--art-hover-color);
      }

      // 激活时图标变成与指示器对比的颜色
      &.is-active {
        color: var(--default-box-color);

        :deep(.art-svg-icon) {
          color: var(--default-box-color) !important;
        }
      }
    }
  }
</style>

<style lang="scss">
  // Tooltip 全局样式（不使用 scoped，因为它被 Teleport 到 body）
  // 亮/暗主题分别使用对比反色：亮色用近黑、暗色用近白
  .art-sidebar-tooltip {
    --tooltip-bg: #1f2230;
    --tooltip-color: #fff;

    position: fixed;
    z-index: 9999;
    padding: 6px 12px;
    font-size: 12px;
    line-height: 1.4;
    color: var(--tooltip-color);
    white-space: nowrap;
    pointer-events: none;
    background: var(--tooltip-bg);
    border-radius: 8px;
    box-shadow: 0 4px 14px rgb(0 0 0 / 18%);
    opacity: 0;
    transition:
      opacity 0.15s,
      transform 0.15s;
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
    --tooltip-bg: #2c2d35;
    --tooltip-color: #fff;
  }
</style>
