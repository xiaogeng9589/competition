<!-- 数字滚动选择器 - 可输入 + 下拉选择 -->
<template>
  <div class="scroll-number-picker" ref="pickerRef">
    <input
      ref="inputRef"
      class="picker-input"
      type="text"
      inputmode="decimal"
      :value="inputDisplay"
      :placeholder="placeholder"
      @focus="openDropdown"
      @input="handleInput"
      @blur="handleBlur"
      @keydown.enter="confirmInput"
      @keydown.escape="visible = false"
    />
    <Teleport to="body">
      <Transition name="picker-fade">
        <div v-if="visible" class="picker-dropdown" :style="dropdownStyle" ref="dropdownRef">
          <ElScrollbar
            class="picker-list app-scrollbar"
            ref="listRef"
            view-style="padding: 4px 0"
            max-height="200px"
          >
            <div
              v-for="val in filteredOptions"
              :key="val"
              class="picker-item"
              :class="{ active: val === modelValue }"
              @mousedown.prevent="selectValue(val)"
            >
              {{ formatValue(val) }}
            </div>
            <div v-if="filteredOptions.length === 0" class="picker-empty">无匹配项</div>
          </ElScrollbar>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
  import type { ScrollbarInstance } from 'element-plus'
  defineOptions({ name: 'ScrollNumberPicker' })

  interface Props {
    modelValue?: number
    min?: number
    max?: number
    step?: number
    precision?: number
    placeholder?: string
  }

  const props = withDefaults(defineProps<Props>(), {
    min: 0,
    max: 100,
    step: 1,
    precision: 0,
    placeholder: '--'
  })

  const emit = defineEmits<{
    (e: 'update:modelValue', value: number | undefined): void
  }>()

  const visible = ref(false)
  const pickerRef = ref<HTMLElement>()
  const inputRef = ref<HTMLInputElement>()
  const dropdownRef = ref<HTMLElement>()
  const listRef = ref<ScrollbarInstance>()
  const inputText = ref('')
  const isEditing = ref(false)

  const options = computed(() => {
    const list: number[] = []
    for (let i = props.min; i <= props.max; i = +(i + props.step).toFixed(props.precision)) {
      list.push(i)
    }
    return list
  })

  // 输入时过滤选项
  const filteredOptions = computed(() => {
    if (!isEditing.value || !inputText.value) return options.value
    return options.value.filter((val) => formatValue(val).includes(inputText.value))
  })

  const inputDisplay = computed(() => {
    if (isEditing.value) return inputText.value
    if (props.modelValue == null) return ''
    return formatValue(props.modelValue)
  })

  const formatValue = (val: number) => {
    return props.precision > 0 ? val.toFixed(props.precision) : String(val)
  }

  const dropdownStyle = ref<Record<string, string>>({})

  const updatePosition = () => {
    if (!pickerRef.value) return
    const rect = pickerRef.value.getBoundingClientRect()
    const dropdownHeight = 200
    const spaceBelow = window.innerHeight - rect.bottom
    const showAbove = spaceBelow < dropdownHeight && rect.top > dropdownHeight

    dropdownStyle.value = {
      position: 'fixed',
      left: `${rect.left}px`,
      width: `${Math.max(rect.width, 80)}px`,
      ...(showAbove
        ? { bottom: `${window.innerHeight - rect.top + 4}px` }
        : { top: `${rect.bottom + 4}px` })
    }
  }

  const openDropdown = () => {
    isEditing.value = true
    inputText.value = props.modelValue != null ? formatValue(props.modelValue) : ''
    visible.value = true
    updatePosition()
    nextTick(() => {
      scrollToActive()
      inputRef.value?.select()
    })
  }

  const handleInput = (e: Event) => {
    const val = (e.target as HTMLInputElement).value
    inputText.value = val
    isEditing.value = true
    if (!visible.value) {
      visible.value = true
      updatePosition()
    }
  }

  const confirmInput = () => {
    const num = parseFloat(inputText.value)
    if (!isNaN(num)) {
      const clamped = Math.min(Math.max(num, props.min), props.max)
      const rounded = +(Math.round(clamped / props.step) * props.step).toFixed(props.precision)
      emit('update:modelValue', rounded)
    }
    isEditing.value = false
    visible.value = false
    inputRef.value?.blur()
  }

  const handleBlur = () => {
    // 延迟关闭，让 mousedown 的 selectValue 先执行
    setTimeout(() => {
      if (isEditing.value && inputText.value) {
        const num = parseFloat(inputText.value)
        if (!isNaN(num)) {
          const clamped = Math.min(Math.max(num, props.min), props.max)
          const rounded = +(Math.round(clamped / props.step) * props.step).toFixed(props.precision)
          emit('update:modelValue', rounded)
        }
      }
      isEditing.value = false
      visible.value = false
    }, 150)
  }

  const selectValue = (val: number) => {
    emit('update:modelValue', val)
    isEditing.value = false
    visible.value = false
  }

  const scrollToActive = () => {
    if (!listRef.value || props.modelValue == null) return
    const idx = options.value.indexOf(props.modelValue)
    if (idx >= 0) {
      const itemHeight = 32
      listRef.value.setScrollTop(idx * itemHeight - 80)
    }
  }

  // 点击外部关闭
  const handleClickOutside = (e: MouseEvent) => {
    if (
      pickerRef.value &&
      !pickerRef.value.contains(e.target as Node) &&
      dropdownRef.value &&
      !dropdownRef.value.contains(e.target as Node)
    ) {
      visible.value = false
      isEditing.value = false
    }
  }

  // 页面滚动时关闭下拉菜单（排除下拉菜单自身滚动）
  const handleScroll = (e: Event) => {
    if (!visible.value) return
    const target = e.target as Node
    if (dropdownRef.value && dropdownRef.value.contains(target)) return
    visible.value = false
  }

  onMounted(() => {
    document.addEventListener('click', handleClickOutside)
    window.addEventListener('scroll', handleScroll, true)
  })
  onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside)
    window.removeEventListener('scroll', handleScroll, true)
  })
</script>

<style scoped lang="scss">
  .scroll-number-picker {
    display: inline-block;

    .picker-input {
      width: 100%;
      min-width: 64px;
      height: 28px;
      padding: 2px 6px;
      border-radius: 4px;
      border: 1px solid var(--el-border-color);
      background: var(--el-fill-color-blank);
      font-size: 14px;
      font-weight: 500;
      color: var(--el-text-color-primary);
      text-align: center;
      outline: none;
      transition: border-color 0.2s;
      box-sizing: border-box;

      &::placeholder {
        color: var(--el-text-color-placeholder);
        font-weight: 400;
      }

      &:hover {
        border-color: var(--el-color-primary);
      }

      &:focus {
        border-color: var(--el-color-primary);
        box-shadow: 0 0 0 1px var(--el-color-primary-light-7);
      }
    }
  }

  .picker-dropdown {
    z-index: 2050;
    background: var(--el-bg-color-overlay);
    border: 1px solid var(--el-border-color-light);
    border-radius: 6px;
    box-shadow: var(--el-box-shadow-light);
    overflow: hidden;

    .picker-list {
      max-height: 200px;
      overflow: hidden;
      padding: 0;
      scroll-behavior: smooth;
    }

    .picker-item {
      padding: 4px 12px;
      font-size: 13px;
      text-align: center;
      cursor: pointer;
      height: 32px;
      line-height: 24px;
      color: var(--el-text-color-regular);
      transition: all 0.15s;

      &:hover {
        background-color: var(--el-fill-color-light);
      }

      &.active {
        color: var(--el-color-primary);
        font-weight: 600;
        background-color: var(--el-color-primary-light-9);
      }
    }

    .picker-empty {
      padding: 8px 12px;
      font-size: 13px;
      text-align: center;
      color: var(--el-text-color-placeholder);
    }
  }

  .picker-fade-enter-active,
  .picker-fade-leave-active {
    transition:
      opacity 0.15s,
      transform 0.15s;
  }

  .picker-fade-enter-from,
  .picker-fade-leave-to {
    opacity: 0;
    transform: translateY(-4px);
  }
</style>
