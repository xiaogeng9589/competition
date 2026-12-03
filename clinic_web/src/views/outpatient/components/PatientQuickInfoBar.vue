<!-- 患者快速信息栏：姓名/性别/岁/月/手机号 连体输入组件 -->
<!-- 用于门诊管理顶部 PatientHeaderBar -->
<template>
  <!-- 可编辑：桌面 -->
  <div v-if="editable" class="quick-patient-box quick-patient-box--desktop">
    <div class="quick-name-input">
      <ElAutocomplete
        :model-value="form.name"
        :fetch-suggestions="fetchSuggestions"
        :trigger-on-focus="false"
        :placeholder="namePlaceholder"
        maxlength="50"
        aria-label="患者姓名"
        size="default"
        style="width: 100%; height: 100%"
        @update:model-value="updateFormField('name', $event)"
        @select="emit('select-patient', $event)"
      >
        <template #prefix>
          <ArtSvgIcon icon="ri:user-3-fill" class="quick-input-icon" />
        </template>
        <template #default="{ item }">
          <div class="quick-patient-option">
            <span>{{ item.name }}</span>
            <span>{{ item.phone }}</span>
          </div>
        </template>
      </ElAutocomplete>
    </div>

    <ElSelect
      :model-value="form.gender"
      size="default"
      class="quick-gender-select"
      placeholder="性别"
      aria-label="患者性别"
      :suffix-icon="OutpatientDropdownArrow"
      @update:model-value="updateFormField('gender', $event)"
    >
      <ElOption label="男" :value="1" />
      <ElOption label="女" :value="2" />
    </ElSelect>

    <ElInputNumber
      :model-value="age"
      :min="0"
      :max="150"
      :controls="false"
      size="default"
      placeholder="0"
      class="quick-age-input"
      aria-label="患者年龄"
      @update:model-value="emit('update:age', $event)"
    />
    <span class="quick-unit">岁</span>
    <ElInputNumber
      :model-value="month"
      :min="0"
      :max="11"
      :controls="false"
      size="default"
      placeholder="0"
      class="quick-month-input"
      aria-label="患者月龄"
      @update:model-value="emit('update:month', $event)"
    />
    <span class="quick-unit">月</span>

    <ElInput
      :model-value="form.phone"
      placeholder="手机号"
      aria-label="患者手机号"
      size="default"
      maxlength="11"
      class="quick-phone-input"
      @update:model-value="updateFormField('phone', $event)"
    >
      <template v-if="phonePrefixOptions?.length" #prepend>
        <ElSelect
          :model-value="form.phonePrefix"
          class="quick-phone-prefix"
          :suffix-icon="OutpatientDropdownArrow"
          @update:model-value="updateFormField('phonePrefix', $event)"
        >
          <ElOption
            v-for="item in phonePrefixOptions"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </ElSelect>
      </template>
    </ElInput>
  </div>

  <!-- 只读：桌面（带 popover） -->
  <ElPopover
    v-else
    trigger="hover"
    placement="bottom-start"
    :width="400"
    :hide-after="80"
    popper-class="patient-info-popover"
    @show="emit('show-patient-detail')"
  >
    <template #reference>
      <div class="quick-patient-box readonly-patient-box">
        <div class="readonly-field quick-name-input readonly-name">
          <ArtSvgIcon icon="ri:user-3-fill" class="quick-input-icon" />
          <span>{{ patient?.name }}</span>
        </div>
        <div class="readonly-field quick-gender-select readonly-gender">
          <span>{{ formatGender(patient?.gender) }}</span>
        </div>
        <div class="readonly-field quick-age-input readonly-age">
          <span>{{ patientAgeParts?.years ?? '--' }}</span>
        </div>
        <span class="quick-unit">岁</span>
        <div class="readonly-field quick-month-input readonly-month">
          <span>{{ patientAgeParts?.months ?? '--' }}</span>
        </div>
        <span class="quick-unit">月</span>
        <div class="readonly-field quick-phone-input readonly-phone">
          <span>{{ patient?.phone || '手机号' }}</span>
        </div>
      </div>
    </template>

    <slot name="patient-popover" />
  </ElPopover>

  <!-- 可编辑：移动端精简版（不含手机号） -->
  <div v-if="editable" class="quick-mobile-summary">
    <div class="quick-name-input">
      <ElAutocomplete
        :model-value="form.name"
        :fetch-suggestions="fetchSuggestions"
        :trigger-on-focus="false"
        :placeholder="namePlaceholder"
        maxlength="50"
        aria-label="患者姓名"
        size="default"
        style="width: 100%; height: 100%"
        @update:model-value="updateFormField('name', $event)"
        @select="emit('select-patient', $event)"
      >
        <template #prefix>
          <ArtSvgIcon icon="ri:user-3-fill" class="quick-input-icon" />
        </template>
        <template #default="{ item }">
          <div class="quick-patient-option">
            <span>{{ item.name }}</span>
            <span>{{ item.phone }}</span>
          </div>
        </template>
      </ElAutocomplete>
    </div>

    <ElSelect
      :model-value="form.gender"
      size="default"
      class="quick-gender-select"
      placeholder="性别"
      aria-label="患者性别"
      :suffix-icon="OutpatientDropdownArrow"
      @update:model-value="updateFormField('gender', $event)"
    >
      <ElOption label="男" :value="1" />
      <ElOption label="女" :value="2" />
    </ElSelect>

    <ElInputNumber
      :model-value="age"
      :min="0"
      :max="150"
      :controls="false"
      size="default"
      placeholder="0"
      class="quick-age-input"
      aria-label="患者年龄"
      @update:model-value="emit('update:age', $event)"
    />
    <span class="quick-unit">岁</span>
    <ElInputNumber
      :model-value="month"
      :min="0"
      :max="11"
      :controls="false"
      size="default"
      placeholder="0"
      class="quick-month-input"
      aria-label="患者月龄"
      @update:model-value="emit('update:month', $event)"
    />
    <span class="quick-unit">月</span>
  </div>
</template>

<script setup lang="ts">
  import { computed } from 'vue'
  import { getPatientAgeParts } from '../utils/patientAge'
  import OutpatientDropdownArrow from './OutpatientDropdownArrow.vue'

  const props = defineProps<{
    editable: boolean
    patient?: any
    form: any
    age?: number
    month?: number
    namePlaceholder: string
    fetchSuggestions: (query: string, cb: (results: any[]) => void) => void
    formatGender: (gender: number | string) => string
    phonePrefixOptions?: Array<{ label: string; value: string }>
  }>()

  const emit = defineEmits<{
    (e: 'update:form', value: any): void
    (e: 'update:age', value?: number): void
    (e: 'update:month', value?: number): void
    (e: 'select-patient', patient: any): void
    (e: 'show-patient-detail'): void
  }>()

  const patientAgeParts = computed(() => getPatientAgeParts(props.patient))

  const updateFormField = (field: string, value: unknown) => {
    emit('update:form', {
      ...props.form,
      [field]: value
    })
  }
</script>

<style scoped lang="scss">
  .quick-patient-box {
    --quick-divider-color: transparent;
    --quick-field-radius: calc(var(--custom-radius) / 2 + 2px);

    display: flex;
    align-items: center;
    height: 48px;
    width: 410px;
    flex-shrink: 0;
    overflow: hidden;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color);
    border-radius: var(--quick-field-radius);
    box-sizing: border-box;

    :deep(.el-input__wrapper),
    :deep(.el-select__wrapper) {
      min-height: 46px;
      box-shadow: none;
      border-radius: 0;
      background: transparent;
      padding: 0 8px;
    }

    :deep(.el-input__inner) {
      text-align: left;
    }

    > * + * {
      border-left: 1px solid var(--quick-divider-color);
    }

    .quick-gender-select :deep(.el-select__wrapper),
    .quick-age-input :deep(.el-input__wrapper),
    .quick-month-input :deep(.el-input__wrapper) {
      border-radius: 0;
    }
  }

  .quick-name-input,
  .quick-gender-select,
  .quick-age-input,
  .quick-month-input,
  .quick-phone-input {
    position: relative;
    height: 100%;
    transition: z-index 0.18s ease;

    :deep(.el-input__wrapper),
    :deep(.el-select__wrapper) {
      height: 100%;
      transition:
        background-color 0.18s ease,
        box-shadow 0.18s ease;
    }

    &:hover,
    &:focus-within {
      z-index: 2;
    }

    &:hover :deep(.el-input__wrapper),
    &:hover :deep(.el-select__wrapper),
    &:focus-within :deep(.el-input__wrapper),
    &:focus-within :deep(.el-select__wrapper),
    :deep(.el-input__wrapper.is-focus),
    :deep(.el-select__wrapper.is-focused) {
      background-color: var(--el-bg-color);
      box-shadow:
        0 0 0 1px var(--el-color-primary) inset,
        0 0 0 3px rgba(64, 158, 255, 0.12) inset;
    }
  }

  .quick-name-input {
    flex: 0 0 100px;

    :deep(.el-autocomplete),
    :deep(.el-input) {
      width: 100%;
      height: 100%;
    }

    :deep(.el-input__wrapper) {
      height: 100%;
      border-radius: var(--quick-field-radius) 0 0 var(--quick-field-radius);
    }
  }

  .quick-gender-select {
    width: 62px;
    flex-shrink: 0;
  }

  .quick-age-input {
    width: 34px;
    flex-shrink: 0;
  }

  .quick-month-input {
    width: 30px;
    flex-shrink: 0;
  }

  // 覆盖 Element Plus .el-input-number.is-without-controls 的左右 15px 留白。
  // 同时限定组件类，避免异步加载的组件库样式以相同优先级覆盖此规则。
  .quick-age-input.el-input-number,
  .quick-month-input.el-input-number {
    :deep(.el-input) {
      width: 100%;
      min-width: 0;
    }

    :deep(.el-input__wrapper) {
      padding: 0 2px;
    }

    :deep(.el-input__inner) {
      width: 100%;
      padding: 0;
      text-align: center;
    }
  }

  .quick-unit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 100%;
    color: var(--el-text-color-primary);
    font-size: 14px;
    flex-shrink: 0;
  }

  .quick-phone-input {
    flex: 1 1 136px;
    min-width: 136px;

    :deep(.el-input__wrapper) {
      border-radius: 0 var(--quick-field-radius) var(--quick-field-radius) 0;
    }

    // 内嵌区号下拉（slot=prepend）
    :deep(.el-input-group__prepend) {
      padding: 0;
      background: transparent;
      border: none;
      box-shadow: none;
    }

    :deep(.el-input-group__prepend .el-select) {
      width: 64px;
    }

    :deep(.el-input-group__prepend .el-select__wrapper) {
      border-radius: 0;
      background: transparent;
      box-shadow: none;
      min-height: 46px;
      border-right: 1px solid var(--quick-divider-color);
      padding: 0 4px 0 8px;
    }
  }

  .quick-patient-option {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }

  .quick-input-icon {
    color: var(--el-text-color-placeholder);
  }

  // 只读态
  .readonly-field {
    display: inline-flex;
    align-items: center;
    height: 100%;
    min-width: 0;
    padding: 0 8px;
    color: var(--el-input-text-color, var(--el-text-color-regular));
    font-size: 14px;
    white-space: nowrap;

    > span:first-child {
      overflow: hidden;
      min-width: 0;
      text-overflow: ellipsis;
    }

    .quick-input-icon {
      flex-shrink: 0;
      margin-right: 8px;
    }

    .readonly-arrow {
      flex-shrink: 0;
      width: 12px;
      height: 12px;
      margin-left: 8px;
      color: var(--el-text-color-placeholder);
    }
  }

  .readonly-patient-box {
    .readonly-name {
      flex: 0 0 100px;
    }

    .readonly-gender {
      width: 62px;
      flex-shrink: 0;
      justify-content: space-between;
    }

    .readonly-age {
      width: 34px;
      flex-shrink: 0;
      justify-content: center;
      padding: 0 2px;
    }

    .readonly-month {
      width: 30px;
      flex-shrink: 0;
      justify-content: center;
      padding: 0 2px;
    }

    .readonly-phone {
      flex: 1 1 120px;
      min-width: 120px;
      color: var(--el-text-color-secondary);
    }
  }

  // 移动端精简版
  .quick-mobile-summary {
    display: none;
  }

  @mixin compact-patient-layout {
    .readonly-patient-box {
      flex: 1;
      width: auto;
      min-width: 0;

      .readonly-name {
        flex: 1;
        min-width: 64px;
      }

      .readonly-phone {
        flex: 1;
        min-width: 0;
      }
    }

    .quick-patient-box--desktop {
      display: none;
    }

    .quick-mobile-summary {
      display: flex;
      align-items: center;
      flex: 1;
      min-width: 0;
      height: 44px;
      overflow: hidden;
      background: var(--el-bg-color);
      border: 1px solid var(--el-border-color);
      border-radius: calc(var(--custom-radius) / 2 + 2px);
      box-sizing: border-box;

      --quick-divider-color: var(--el-border-color-lighter);

      > * + * {
        border-left: 1px solid var(--quick-divider-color);
      }

      > .quick-unit {
        border-left: 0;
      }

      :deep(.el-input__wrapper),
      :deep(.el-select__wrapper) {
        min-height: 42px;
        border-radius: 0;
        background: transparent;
        box-shadow: none;
      }

      .quick-name-input :deep(.el-input__wrapper) {
        border-radius: calc(var(--custom-radius) / 2 + 2px) 0 0 calc(var(--custom-radius) / 2 + 2px);
      }

      .quick-month-input :deep(.el-input__wrapper) {
        border-radius: 0;
      }

      .quick-name-input {
        flex: 1;
        min-width: 84px;

        :deep(.el-input) {
          height: 100%;
        }
      }

      .quick-gender-select {
        width: 56px;
        flex-shrink: 0;
      }

      .quick-age-input,
      .quick-month-input {
        width: 34px;
        flex-shrink: 0;
      }

      .quick-unit {
        width: 22px;
        padding-right: 4px;
        color: var(--el-text-color-secondary);
        font-size: 12px;
      }
    }
  }

  @media (max-width: 768px) {
    @include compact-patient-layout;
  }

  @container quick-patient-header (max-width: 620px) {
    @include compact-patient-layout;
  }

  :global(.patient-info-popover.el-popover) {
    padding: 0 !important;
    max-height: 70vh;
    overflow: hidden;
  }
</style>
