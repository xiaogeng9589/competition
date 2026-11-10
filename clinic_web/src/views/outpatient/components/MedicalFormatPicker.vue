<template>
  <ElPopover
    v-model:visible="visible"
    trigger="click"
    placement="bottom-end"
    :width="500"
    :disabled="disabled"
    :hide-after="0"
    popper-class="medical-format-popover"
    :teleported="true"
  >
    <template #reference>
      <ElButton
        size="small"
        class="medical-format-trigger"
        :disabled="disabled"
        aria-label="选择问诊格式"
      >
        {{ medicalModes.find((mode) => mode.value === modelValue)?.label || '普通问诊' }}
        <ArtSvgIcon icon="ri:arrow-down-s-line" />
      </ElButton>
    </template>
    <div class="medical-format-content" @click.stop>
      <div class="format-caption">请选择问诊模式</div>
      <ElRadioGroup
        :model-value="modelValue"
        class="medical-mode-options"
        @update:model-value="changeMode"
      >
        <ElRadio v-for="mode in medicalModes" :key="mode.value" :value="mode.value">{{
          mode.label
        }}</ElRadio>
      </ElRadioGroup>
      <div class="format-caption">请选择需要的格式</div>
      <div class="medical-format-grid">
        <ElCheckbox
          v-for="option in medicalFormatOptions"
          :key="option.key"
          :model-value="checked(option.key)"
          :disabled="disabled || ('required' in option && option.required)"
          @update:model-value="emit('toggle', option.key, Boolean($event))"
          >{{ option.label }}</ElCheckbox
        >
      </div>
    </div>
  </ElPopover>
</template>

<script setup lang="ts">
  import { ref, watch } from 'vue'
  import {
    medicalModes,
    medicalFormatOptions,
    tcmInspectionKeys,
    isMedicalTemplate,
    type MedicalTemplate
  } from '../config/medicalRecordFormat'
  const props = defineProps<{
    modelValue: MedicalTemplate
    fields: Record<string, boolean>
    disabled?: boolean
  }>()
  const emit = defineEmits<{
    'update:modelValue': [value: MedicalTemplate]
    toggle: [key: string, enabled: boolean]
  }>()
  const visible = ref(false)
  watch(
    () => props.disabled,
    (disabled) => {
      if (disabled) visible.value = false
    }
  )
  const checked = (key: string) =>
    key === 'tcmInspection'
      ? tcmInspectionKeys.some((field) => props.fields[field])
      : Boolean(props.fields[key])
  function changeMode(value: string | number | boolean | undefined) {
    if (isMedicalTemplate(value)) emit('update:modelValue', value)
  }
</script>

<style scoped lang="scss">
  .medical-format-trigger {
    --el-button-disabled-border-color: transparent;
    padding: 0 8px;
    font-weight: 400;
    color: var(--el-text-color-regular);
    background: var(--el-bg-color);
    border-color: transparent;

    &:hover:not(:disabled) {
      border-color: var(--el-border-color);
    }

    &:focus:not(:hover) {
      border-color: transparent;
    }
    .art-svg-icon {
      margin-left: 4px;
    }
  }
  .format-caption {
    margin-bottom: 8px;
    font-size: 13px;
    color: var(--el-text-color-placeholder);
  }
  .medical-mode-options {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    margin-bottom: 14px;
    :deep(.el-radio) {
      --el-radio-checked-text-color: var(--el-text-color-primary);
      margin-right: 0;
      height: 28px;
    }
  }
  .medical-format-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0 8px;
    :deep(.el-checkbox) {
      --el-checkbox-checked-text-color: var(--el-text-color-primary);
      height: 30px;
      margin-right: 0;
      min-width: 0;
    }
    :deep(.el-checkbox__label) {
      padding-left: 7px;
      font-size: 13px;
    }
  }
  @media (max-width: 520px) {
    .medical-format-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
</style>

<style lang="scss">
  .medical-format-popover.el-popover {
    max-width: calc(100vw - 24px);
    padding: 16px;
    border-radius: 8px;
    background: var(--el-bg-color);
    border-color: var(--el-border-color);
  }
</style>
