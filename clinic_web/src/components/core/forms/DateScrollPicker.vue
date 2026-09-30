<!-- 出生日期滚轮选择器 - 年/月/日三列滚动 -->
<template>
  <div class="date-scroll-picker">
    <div class="picker-trigger" :class="{ disabled: disabled }" @click="openPicker">
      <span :class="['trigger-text', { placeholder: !modelValue }]">
        {{ displayText }}
      </span>
      <el-icon class="trigger-icon"><Calendar /></el-icon>
    </div>
    <Teleport to="body">
      <Transition name="picker-mask">
        <div v-if="visible" class="picker-mask" @click="cancel" />
      </Transition>
      <Transition name="picker-slide">
        <div v-if="visible" class="picker-popup">
          <div class="picker-toolbar">
            <button class="toolbar-btn cancel" @click="cancel">取消</button>
            <span class="toolbar-title">选择出生日期</span>
            <button class="toolbar-btn confirm" @click="confirm">确定</button>
          </div>
          <div class="picker-body">
            <div class="picker-column" @wheel.prevent="onWheel($event, 'year')">
              <div class="column-list" :style="{ transform: `translateY(${yearOffset}px)` }">
                <div
                  v-for="y in years"
                  :key="y"
                  class="column-item"
                  :class="{ active: y === tempYear }"
                  @click="selectYear(y)"
                >
                  {{ y }}年
                </div>
              </div>
            </div>
            <div class="picker-column" @wheel.prevent="onWheel($event, 'month')">
              <div class="column-list" :style="{ transform: `translateY(${monthOffset}px)` }">
                <div
                  v-for="m in 12"
                  :key="m"
                  class="column-item"
                  :class="{ active: m === tempMonth }"
                  @click="selectMonth(m)"
                >
                  {{ String(m).padStart(2, '0') }}月
                </div>
              </div>
            </div>
            <div class="picker-column" @wheel.prevent="onWheel($event, 'day')">
              <div class="column-list" :style="{ transform: `translateY(${dayOffset}px)` }">
                <div
                  v-for="d in maxDay"
                  :key="d"
                  class="column-item"
                  :class="{ active: d === tempDay }"
                  @click="selectDay(d)"
                >
                  {{ String(d).padStart(2, '0') }}日
                </div>
              </div>
            </div>
            <div class="picker-highlight" />
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed } from 'vue'
  import { Calendar } from '@element-plus/icons-vue'

  defineOptions({ name: 'DateScrollPicker' })

  interface Props {
    modelValue?: string | null
    minYear?: number
    maxYear?: number
    placeholder?: string
    disabled?: boolean
  }

  const props = withDefaults(defineProps<Props>(), {
    modelValue: null,
    minYear: 1900,
    maxYear: new Date().getFullYear(),
    placeholder: '选择出生日期',
    disabled: false
  })

  const emit = defineEmits<{
    (e: 'update:modelValue', value: string | null): void
  }>()

  const visible = ref(false)
  const ITEM_HEIGHT = 36
  const VISIBLE_COUNT = 5
  const CENTER_INDEX = Math.floor(VISIBLE_COUNT / 2)

  const tempYear = ref(2000)
  const tempMonth = ref(1)
  const tempDay = ref(1)

  const years = computed(() => {
    const list: number[] = []
    for (let i = props.minYear; i <= props.maxYear; i++) list.push(i)
    return list
  })

  const maxDay = computed(() => new Date(tempYear.value, tempMonth.value, 0).getDate())

  const displayText = computed(() => props.modelValue || props.placeholder)

  const yearOffset = computed(
    () => (CENTER_INDEX - years.value.indexOf(tempYear.value)) * ITEM_HEIGHT
  )
  const monthOffset = computed(() => (CENTER_INDEX - (tempMonth.value - 1)) * ITEM_HEIGHT)
  const dayOffset = computed(() => (CENTER_INDEX - (tempDay.value - 1)) * ITEM_HEIGHT)

  const clampDay = () => {
    if (tempDay.value > maxDay.value) tempDay.value = maxDay.value
  }

  const openPicker = () => {
    if (props.disabled) return
    if (props.modelValue) {
      const parts = props.modelValue.split('-')
      tempYear.value = parseInt(parts[0]) || 2000
      tempMonth.value = parseInt(parts[1]) || 1
      tempDay.value = parseInt(parts[2]) || 1
    } else {
      tempYear.value = 2000
      tempMonth.value = 1
      tempDay.value = 1
    }
    visible.value = true
  }

  const selectYear = (y: number) => {
    tempYear.value = y
    clampDay()
  }
  const selectMonth = (m: number) => {
    tempMonth.value = m
    clampDay()
  }
  const selectDay = (d: number) => {
    tempDay.value = d
  }

  const onWheel = (e: WheelEvent, type: 'year' | 'month' | 'day') => {
    const delta = e.deltaY > 0 ? 1 : -1
    if (type === 'year') {
      const idx = years.value.indexOf(tempYear.value)
      const next = Math.max(0, Math.min(years.value.length - 1, idx + delta))
      tempYear.value = years.value[next]
      clampDay()
    } else if (type === 'month') {
      tempMonth.value = Math.max(1, Math.min(12, tempMonth.value + delta))
      clampDay()
    } else {
      tempDay.value = Math.max(1, Math.min(maxDay.value, tempDay.value + delta))
    }
  }

  const confirm = () => {
    const y = String(tempYear.value)
    const m = String(tempMonth.value).padStart(2, '0')
    const d = String(tempDay.value).padStart(2, '0')
    emit('update:modelValue', `${y}-${m}-${d}`)
    visible.value = false
  }

  const cancel = () => {
    visible.value = false
  }
</script>

<style scoped lang="scss">
  .date-scroll-picker {
    display: inline-block;
    width: 100%;
  }

  .picker-trigger {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    height: 32px;
    padding: 0 10px;
    border: 1px solid var(--el-border-color);
    border-radius: 4px;
    background: var(--el-fill-color-blank);
    cursor: pointer;
    transition: border-color 0.2s;
    box-sizing: border-box;

    &:hover {
      border-color: var(--el-color-primary);
    }

    &.disabled {
      background: var(--el-disabled-bg-color);
      cursor: not-allowed;
      color: var(--el-disabled-text-color);

      &:hover {
        border-color: var(--el-border-color);
      }

      .trigger-text {
        color: var(--el-disabled-text-color);
      }

      .trigger-icon {
        color: var(--el-disabled-text-color);
      }
    }

    .trigger-text {
      font-size: 14px;
      color: var(--el-text-color-primary);

      &.placeholder {
        color: var(--el-text-color-placeholder);
      }
    }

    .trigger-icon {
      color: var(--el-text-color-placeholder);
      font-size: 14px;
    }
  }

  .picker-mask {
    position: fixed;
    inset: 0;
    z-index: 10000;
    background: rgba(0, 0, 0, 0.3);
  }

  .picker-popup {
    position: fixed;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
    z-index: 10001;
    width: 340px;
    background: var(--el-bg-color-overlay);
    border-radius: 12px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
    overflow: hidden;
  }

  .picker-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    border-bottom: 1px solid var(--el-border-color-lighter);

    .toolbar-title {
      font-size: 15px;
      font-weight: 500;
      color: var(--el-text-color-primary);
    }

    .toolbar-btn {
      border: none;
      background: none;
      font-size: 14px;
      cursor: pointer;
      padding: 4px 8px;
      border-radius: 4px;

      &.cancel {
        color: var(--el-text-color-regular);
      }

      &.confirm {
        color: var(--el-color-primary);
        font-weight: 500;
      }

      &:hover {
        background: var(--el-fill-color-light);
      }
    }
  }

  .picker-body {
    position: relative;
    display: flex;
    height: 180px;
    overflow: hidden;
  }

  .picker-column {
    flex: 1;
    position: relative;
    overflow: hidden;
    z-index: 1;

    .column-list {
      transition: transform 0.2s ease-out;
    }

    .column-item {
      height: 36px;
      line-height: 36px;
      text-align: center;
      font-size: 15px;
      color: var(--el-text-color-secondary);
      cursor: pointer;
      transition: all 0.15s;
      user-select: none;

      &.active {
        color: var(--el-text-color-primary);
        font-weight: 600;
        font-size: 16px;
      }

      &:hover:not(.active) {
        color: var(--el-text-color-primary);
        background: var(--el-fill-color-lighter);
      }
    }
  }

  .picker-highlight {
    position: absolute;
    left: 8px;
    right: 8px;
    top: 72px;
    height: 36px;
    border-top: 1px solid var(--el-border-color-light);
    border-bottom: 1px solid var(--el-border-color-light);
    pointer-events: none;
    border-radius: 4px;
    background: var(--el-color-primary-light-9);
    z-index: 0;
  }

  .picker-mask-enter-active,
  .picker-mask-leave-active {
    transition: opacity 0.25s;
  }

  .picker-mask-enter-from,
  .picker-mask-leave-to {
    opacity: 0;
  }

  .picker-slide-enter-active,
  .picker-slide-leave-active {
    transition:
      opacity 0.25s,
      transform 0.25s;
  }

  .picker-slide-enter-from,
  .picker-slide-leave-to {
    opacity: 0;
    transform: translate(-50%, -45%);
  }
</style>
