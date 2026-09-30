<!-- 胶囊状态切换组件（Segmented / Pill Tabs） -->
<template>
  <div class="art-pill-tabs" :class="[`size-${size}`, { 'is-block': block }]">
    <div
      ref="trackRef"
      class="pill-track"
    >
      <!-- 滑动指示器（绝对定位 + transform 驱动，无闪烁） -->
      <div class="pill-indicator" :style="indicatorStyle" />

      <!-- 各个 Tab -->
      <button
        v-for="(item, index) in items"
        :key="item.value"
        :ref="(el) => setItemRef(el as HTMLElement | null, index)"
        type="button"
        class="pill-item"
        :class="{ 'is-active': item.value === modelValue, 'is-disabled': item.disabled }"
        :disabled="item.disabled"
        @click="handleSelect(item, index)"
      >
        <ArtSvgIcon v-if="item.icon" :icon="item.icon" class="pill-icon" />
        <span class="pill-label">{{ item.label }}</span>
        <ElBadge
          v-if="item.badge !== undefined && item.badge !== null"
          :value="item.badge"
          :type="item.badgeType || 'danger'"
          :max="99"
          class="pill-badge"
        />
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { computed, nextTick, onMounted, ref, watch } from 'vue'
  import { ElBadge } from 'element-plus'
  import { useResizeObserver } from '@vueuse/core'

  defineOptions({ name: 'ArtPillTabs' })

  export interface PillTabItem {
    label: string
    value: string | number
    icon?: string
    badge?: string | number | null
    badgeType?: 'primary' | 'success' | 'warning' | 'danger' | 'info'
    disabled?: boolean
  }

  interface Props {
    modelValue: string | number
    items: PillTabItem[]
    /** 尺寸 */
    size?: 'small' | 'default' | 'large'
    /** 是否撑满父容器宽度（自适应平均分配每个 Tab 宽度） */
    block?: boolean
  }

  const props = withDefaults(defineProps<Props>(), {
    size: 'default',
    block: false
  })

  const emit = defineEmits<{
    (e: 'update:modelValue', value: string | number): void
    (e: 'change', value: string | number, item: PillTabItem): void
  }>()

  const trackRef = ref<HTMLElement | null>(null)
  const itemRefs = ref<Array<HTMLElement | null>>([])

  // 函数 ref：保证数组顺序与 items 索引严格对应
  const setItemRef = (el: HTMLElement | null, index: number) => {
    itemRefs.value[index] = el
  }

  const isMounted = ref(false)
  const indicatorRect = ref({ left: 0, width: 0 })

  const indicatorStyle = computed(() => {
    if (!isMounted.value || indicatorRect.value.width === 0) {
      return { opacity: '0' }
    }
    return {
      transform: `translateX(${indicatorRect.value.left}px)`,
      width: `${indicatorRect.value.width}px`,
      opacity: '1',
      transition: 'transform 0.32s cubic-bezier(0.4, 0, 0.2, 1), width 0.32s cubic-bezier(0.4, 0, 0.2, 1)'
    }
  })

  /** 计算指示器位置 */
  const updateIndicator = () => {
    if (!trackRef.value) return

    const activeIndex = props.items.findIndex((item) => item.value === props.modelValue)
    if (activeIndex === -1) {
      indicatorRect.value = { left: 0, width: 0 }
      return
    }

    const activeEl = itemRefs.value[activeIndex]
    if (!activeEl) return

    indicatorRect.value = {
      left: activeEl.offsetLeft,
      width: activeEl.offsetWidth
    }
  }

  const handleSelect = (item: PillTabItem, _index: number) => {
    if (item.disabled || item.value === props.modelValue) return
    emit('update:modelValue', item.value)
    emit('change', item.value, item)
  }

  // 初始化 + 监听变化
  onMounted(() => {
    nextTick(() => {
      updateIndicator()
      // 首次渲染后才启用过渡，避免初次从 0 滑过来
      requestAnimationFrame(() => (isMounted.value = true))
    })
  })

  watch(
    () => [props.modelValue, props.items.length],
    () => nextTick(updateIndicator)
  )

  // items 数组本身变化（顺序 / 内容）时重新定位
  watch(
    () => props.items,
    () => {
      // 等 DOM 重新渲染 + 函数 ref 重新填入后再计算
      nextTick(() => nextTick(updateIndicator))
    },
    { deep: true }
  )

  // 监听容器尺寸变化（响应式重定位）
  useResizeObserver(trackRef, () => updateIndicator())
</script>

<style lang="scss" scoped>
  .art-pill-tabs {
    display: inline-flex;

    &.is-block {
      display: flex;
      width: 100%;

      .pill-track {
        flex: 1;
      }

      .pill-item {
        flex: 1;
        justify-content: center;
      }
    }

    .pill-track {
      position: relative;
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 4px;
      background: var(--art-gray-200);
      border-radius: 999px;
      transition:
        background 0.2s,
        box-shadow 0.2s;
    }

    .pill-indicator {
      position: absolute;
      top: 4px;
      bottom: 4px;
      left: 0;
      background: var(--default-box-color);
      border-radius: 999px;
      box-shadow:
        0 1px 2px rgba(0, 0, 0, 0.06),
        0 2px 8px rgba(0, 0, 0, 0.04);
      pointer-events: none;
      z-index: 0;
    }

    .pill-item {
      position: relative;
      z-index: 1;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      height: 32px;
      padding: 0 16px;
      font-size: 14px;
      font-weight: 500;
      color: var(--art-gray-700);
      cursor: pointer;
      background: transparent;
      border: none;
      border-radius: 999px;
      outline: none;
      transition:
        color 0.2s,
        background 0.2s;
      white-space: nowrap;

      &:hover:not(.is-active):not(.is-disabled) {
        color: var(--art-gray-900);
        background: rgba(0, 0, 0, 0.03);
      }

      &.is-active {
        color: var(--main-color);
        font-weight: 600;
      }

      &.is-disabled {
        color: var(--art-gray-500);
        cursor: not-allowed;
        opacity: 0.6;
      }

      .pill-icon {
        font-size: 16px;
      }

      .pill-label {
        line-height: 1;
      }

      .pill-badge {
        :deep(.el-badge__content) {
          height: 16px;
          padding: 0 5px;
          font-size: 11px;
          line-height: 16px;
          border: none;
        }
      }
    }

    /* 尺寸变体 */
    &.size-small {
      .pill-track {
        gap: 2px;
        padding: 3px;
      }

      .pill-indicator {
        top: 3px;
        bottom: 3px;
      }

      .pill-item {
        height: 26px;
        padding: 0 12px;
        font-size: 12px;

        .pill-icon {
          font-size: 14px;
        }
      }
    }

    &.size-large {
      .pill-track {
        gap: 6px;
        padding: 5px;
      }

      .pill-indicator {
        top: 5px;
        bottom: 5px;
      }

      .pill-item {
        height: 38px;
        padding: 0 22px;
        font-size: 15px;

        .pill-icon {
          font-size: 18px;
        }
      }
    }
  }

  /* 暗色模式适配 */
  :global(.dark) .art-pill-tabs {
    .pill-track {
      background: var(--art-gray-200);
    }

    .pill-indicator {
      background: var(--art-gray-400);
      box-shadow:
        0 1px 2px rgba(0, 0, 0, 0.4),
        0 2px 8px rgba(0, 0, 0, 0.3);
    }

    .pill-item {
      color: var(--art-gray-700);

      &:hover:not(.is-active):not(.is-disabled) {
        background: rgba(255, 255, 255, 0.04);
      }

      &.is-active {
        color: #fff;
      }
    }
  }
</style>
