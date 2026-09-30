<!-- 顶部子菜单（胶囊样式 / Segmented Control） -->
<template>
  <div v-if="processedMenuList.length > 1" class="art-top-sub-menu">
    <ArtPillTabs v-model="activeValue" :items="pillItems" size="default" @change="handleChange" />
  </div>
</template>

<script setup lang="ts">
  import { computed, watch } from 'vue'
  import { useRoute } from 'vue-router'
  import ArtPillTabs, { type PillTabItem } from '@/components/core/forms/art-pill-tabs/index.vue'
  import type { AppRouteRecord } from '@/types/router'
  import { handleMenuJump } from '@/utils/navigation'
  import { formatMenuTitle } from '@/utils/router'

  defineOptions({ name: 'ArtTopSubMenu' })

  interface Props {
    list: AppRouteRecord[]
  }

  const props = withDefaults(defineProps<Props>(), {
    list: () => []
  })

  const route = useRoute()

  const currentActivePath = computed(() => String(route.meta.activePath || route.path))

  /** 判断菜单项是否处于激活状态（自身或子项命中即激活） */
  const isMenuItemActive = (item: AppRouteRecord): boolean => {
    if (item.path === currentActivePath.value) return true
    return item.children?.some((child) => isMenuItemActive(child)) ?? false
  }

  /** 过滤出可在顶部显示的菜单（保留 isHide=false 的项） */
  const filterMenuItems = (items: AppRouteRecord[]): AppRouteRecord[] => {
    return items
      .filter((item) => {
        // 显式隐藏的菜单不展示（如详情页、错误页）
        if (item.meta?.isHide) return false
        // 模块级 hideTopSubMenu 不在此处过滤，由父级判断
        if (item.children?.length) return filterMenuItems(item.children).length > 0
        return true
      })
      .map((item) => ({
        ...item,
        children: item.children ? filterMenuItems(item.children) : undefined
      }))
  }

  /** 经过过滤后的菜单数据（用于查找跳转） */
  const processedMenuList = computed<AppRouteRecord[]>(() => filterMenuItems(props.list))

  /** 转成胶囊条所需的 items */
  const pillItems = computed<PillTabItem[]>(() =>
    processedMenuList.value.map((item) => {
      const meta = item.meta || ({} as AppRouteRecord['meta'])
      return {
        label: formatMenuTitle(meta.title),
        value: item.path,
        icon: meta.icon as string | undefined,
        badge: meta.showTextBadge ?? null,
        badgeType: 'danger'
      }
    })
  )

  /** 当前激活项的 value（默认为命中的菜单 path） */
  const activeValue = computed<string | number>({
    get() {
      const active = processedMenuList.value.find((item) => isMenuItemActive(item))
      return active?.path ?? processedMenuList.value[0]?.path ?? ''
    },
    set() {
      // 由 change 事件统一处理
    }
  })

  const handleChange = (value: string | number) => {
    const target = processedMenuList.value.find((item) => item.path === value)
    if (target) handleMenuJump(target, true)
  }

  // 使外部能观察到激活状态变化（路由切换时由 activeValue computed 自动更新）
  watch(activeValue, () => {})
</script>

<style scoped lang="scss">
  .art-top-sub-menu {
    display: flex;
    flex: 1 1 0;
    align-items: center;
    min-width: 0;
    height: 100%;
    margin-left: 22px;
    overflow-x: auto;
    overflow-y: hidden;
    scrollbar-width: none;

    &::-webkit-scrollbar {
      display: none;
    }
  }

  @media screen and (width <= 768px) {
    .art-top-sub-menu {
      margin-left: 12px;
    }
  }
</style>
