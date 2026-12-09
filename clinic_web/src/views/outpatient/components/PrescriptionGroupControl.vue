<template>
  <div
    class="rx-group-cell"
    :class="{
      'is-grouped': currentLabel > 0,
      'is-group-first': isGroupFirst,
      'is-group-last': isGroupLast,
      'is-group-continued': isGroupContinued,
      'is-readonly': readonly
    }"
  >
    <ElDropdown
      v-if="!readonly"
      trigger="click"
      placement="bottom-start"
      popper-class="rx-group-dropdown"
      @command="handleCommand"
    >
      <button
        type="button"
        class="rx-group-trigger"
        :class="currentLabel > 0 ? 'is-grouped' : 'is-ungrouped'"
        :aria-label="`${itemName}分组，当前${currentLabel > 0 ? `第${currentLabel}组` : '未分组'}`"
        :title="currentLabel > 0 ? `第${currentLabel}组（点击调整分组）` : '未分组（点击设置分组）'"
      >
        <span class="rx-group-badge">{{ currentLabel > 0 ? currentLabel : '–' }}</span>
      </button>
      <template #dropdown>
        <ElDropdownMenu>
          <ElDropdownItem v-if="allowUngrouped" :command="0" :disabled="currentGroup === 0">
            <span class="rx-group-option">
              <span class="rx-group-option-badge is-ungrouped">–</span>
              <span>未分组</span>
            </span>
          </ElDropdownItem>
          <ElDropdownItem
            v-for="(number, optionIndex) in groupNumbers"
            :key="number"
            :command="number"
            :disabled="number === currentGroup"
          >
            <span class="rx-group-option">
              <span class="rx-group-option-badge">{{ optionIndex + 1 }}</span>
              <span>第{{ optionIndex + 1 }}组</span>
            </span>
          </ElDropdownItem>
          <ElDropdownItem v-if="nextGroup" :command="nextGroup" :disabled="!canCreateNewGroup">
            <span class="rx-group-option">
              <span class="rx-group-option-badge">{{ groupNumbers.length + 1 }}</span>
              <span>第{{ groupNumbers.length + 1 }}组</span>
            </span>
          </ElDropdownItem>
        </ElDropdownMenu>
      </template>
    </ElDropdown>
    <span
      v-else
      class="rx-group-static"
      :class="currentLabel > 0 ? 'is-grouped' : 'is-ungrouped'"
      :title="currentLabel > 0 ? `第${currentLabel}组` : '未分组'"
    >
      <span class="rx-group-badge">{{ currentLabel > 0 ? currentLabel : '–' }}</span>
    </span>
  </div>
</template>

<script setup lang="ts">
  const props = withDefaults(
    defineProps<{
      itemName: string
      currentGroup: number
      currentLabel: number
      groupNumbers: number[]
      nextGroup?: number
      allowUngrouped?: boolean
      canCreateNewGroup?: boolean
      isGroupFirst?: boolean
      isGroupLast?: boolean
      isGroupContinued?: boolean
      readonly?: boolean
    }>(),
    {
      allowUngrouped: false,
      canCreateNewGroup: true,
      isGroupFirst: false,
      isGroupLast: false,
      isGroupContinued: false,
      readonly: false
    }
  )

  const emit = defineEmits<{
    select: [groupNo: number]
  }>()

  function handleCommand(command: string | number) {
    const groupNo = Number(command)
    if (Number.isFinite(groupNo) && groupNo !== props.currentGroup) {
      emit('select', groupNo)
    }
  }
</script>

<style scoped lang="scss">
  .rx-group-cell {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    min-height: 39px;
    transition: background-color 0.15s ease;

    &.is-grouped {
      background: color-mix(in srgb, var(--el-color-primary) 4%, transparent);

      &::before {
        position: absolute;
        top: 0;
        bottom: 0;
        left: 0;
        width: 3px;
        pointer-events: none;
        content: '';
        background: var(--el-color-primary);
      }

      &.is-group-first::before {
        top: 4px;
        border-top-right-radius: 2px;
      }

      &.is-group-last::before {
        bottom: 4px;
        border-bottom-right-radius: 2px;
      }

      &.is-group-continued::before {
        bottom: -1px;
      }
    }

    &:not(.is-readonly):hover,
    &:not(.is-readonly):focus-within {
      background: var(--el-color-primary-light-9);
    }
  }

  .rx-group-cell :deep(.el-dropdown) {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
  }

  .rx-group-trigger,
  .rx-group-static {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    padding: 0;
    background: transparent;
    border: 0;
    outline: none;
  }

  .rx-group-trigger {
    cursor: pointer;
  }

  .rx-group-badge {
    display: inline-grid;
    place-items: center;
    min-width: 22px;
    height: 22px;
    padding: 0 4px;
    font-size: 12px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    line-height: 1;
    border: 1px solid transparent;
    border-radius: 6px;
    transition:
      color 0.15s ease,
      background-color 0.15s ease,
      border-color 0.15s ease;
  }

  .is-grouped .rx-group-badge {
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-color: color-mix(in srgb, var(--el-color-primary) 24%, transparent);
  }

  .is-ungrouped .rx-group-badge {
    font-weight: 500;
    color: var(--el-text-color-placeholder);
    background: transparent;
    border-color: transparent;
    border-style: dashed;
  }

  .rx-group-trigger.is-grouped:hover .rx-group-badge,
  .rx-group-trigger.is-grouped:focus-visible .rx-group-badge,
  .rx-group-cell:focus-within .rx-group-trigger.is-grouped .rx-group-badge {
    background: color-mix(in srgb, var(--el-color-primary) 20%, transparent);
    border-color: color-mix(in srgb, var(--el-color-primary) 46%, transparent);
  }

  .rx-group-trigger.is-ungrouped:hover .rx-group-badge,
  .rx-group-trigger.is-ungrouped:focus-visible .rx-group-badge,
  .rx-group-cell:focus-within .rx-group-trigger.is-ungrouped .rx-group-badge {
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
    border-color: color-mix(in srgb, var(--el-color-primary) 42%, transparent);
  }
</style>

<style lang="scss">
  .rx-group-dropdown .rx-group-option {
    display: inline-flex;
    gap: 8px;
    align-items: center;
    min-width: 72px;
    font-size: 13px;
  }

  .rx-group-dropdown .rx-group-option-badge {
    display: inline-grid;
    flex-shrink: 0;
    place-items: center;
    min-width: 20px;
    height: 20px;
    padding: 0 3px;
    font-size: 11px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    line-height: 1;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-radius: 5px;

    &.is-ungrouped {
      font-weight: 500;
      color: var(--el-text-color-secondary);
      background: var(--el-fill-color);
    }
  }
</style>
