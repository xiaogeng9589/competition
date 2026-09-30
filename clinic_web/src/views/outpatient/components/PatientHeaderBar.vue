<template>
  <div class="patient-info-card art-card-xs">
    <div class="quick-register-bar">
      <!-- 姓名/性别/岁/月/手机号 -->
      <PatientQuickInfoBar
        :editable="editable"
        :patient="patient"
        :form="form"
        :age="age"
        :month="month"
        :name-placeholder="namePlaceholder"
        :fetch-suggestions="fetchSuggestions"
        :format-gender="formatGender"
        @update:form="emit('update:form', $event)"
        @update:age="emit('update:age', $event)"
        @update:month="emit('update:month', $event)"
        @select-patient="emit('select-patient', $event)"
        @show-patient-detail="emit('show-patient-detail')"
      >
        <template #patient-popover>
          <slot name="patient-popover" />
        </template>
      </PatientQuickInfoBar>

      <ElTooltip
        v-if="showPatientActions"
        content="就诊卡"
        placement="top"
        class="quick-desktop-action"
      >
        <ElButton
          class="quick-icon-btn quick-desktop-action-btn"
          type="primary"
          plain
          @click="emit('scan')"
        >
          <ArtSvgIcon icon="ri:id-card-line" />
        </ElButton>
      </ElTooltip>

      <ElTooltip
        v-if="showPatientActions"
        content="新增患者"
        placement="top"
        class="quick-desktop-action"
      >
        <ElButton
          class="quick-icon-btn quick-desktop-action-btn"
          type="primary"
          plain
          @click.stop.prevent="emit('add-patient')"
        >
          <ArtSvgIcon icon="ri:user-add-line" />
        </ElButton>
      </ElTooltip>

      <ElTooltip v-if="editable" content="删除草稿" placement="top" class="quick-desktop-action">
        <ElButton
          class="quick-icon-btn quick-desktop-action-btn quick-delete-btn"
          @click.stop.prevent="emit('delete-draft')"
        >
          <ArtSvgIcon icon="ri:close-line" />
        </ElButton>
      </ElTooltip>

      <div class="quick-bar-spacer"></div>

      <div v-if="editable" class="quick-register-box quick-register-box--desktop">
        <ElSelect
          :model-value="form.doctorId"
          placeholder="医生"
          size="default"
          class="quick-doctor-select"
          :suffix-icon="OutpatientDropdownArrow"
          @update:model-value="updateFormField('doctorId', $event)"
        >
          <ElOption
            v-for="doctor in doctorOptions"
            :key="doctor.id"
            :label="doctor.real_name || doctor.name"
            :value="doctor.id"
          />
        </ElSelect>

        <ElSelect
          :model-value="form.visitType"
          size="default"
          class="quick-visit-select"
          :suffix-icon="OutpatientDropdownArrow"
          @update:model-value="updateFormField('visitType', $event)"
        >
          <ElOption label="初诊" value="初诊" />
          <ElOption label="复诊" value="复诊" />
        </ElSelect>

        <div class="quick-fee-field">
          <span class="quick-currency">¥</span>
          <ElInputNumber
            :model-value="form.fee"
            :min="0"
            :precision="2"
            :controls="false"
            size="default"
            @update:model-value="updateFormField('fee', $event)"
          />
        </div>

        <ElSelect
          :model-value="form.paymentMethod"
          size="default"
          class="quick-pay-select"
          :suffix-icon="OutpatientDropdownArrow"
          @update:model-value="updateFormField('paymentMethod', $event)"
        >
          <ElOption label="自费" value="自费" />
          <ElOption label="医保" value="医保" />
        </ElSelect>
      </div>

      <div v-else class="quick-register-box quick-register-box--desktop readonly-register-box">
        <div class="readonly-field quick-doctor-select readonly-doctor">
          <span>{{ patient?.doctor || '医生' }}</span>
          <OutpatientDropdownArrow class="readonly-arrow" />
        </div>
        <div class="readonly-field quick-visit-select readonly-visit">
          <span>{{ patient?.visitType || form.visitType }}</span>
          <OutpatientDropdownArrow class="readonly-arrow" />
        </div>
        <div class="quick-fee-field">
          <span class="quick-currency">¥</span>
          <ElInputNumber
            :model-value="Number(patient?.fee || form.fee || 0)"
            :min="0"
            :precision="2"
            :controls="false"
            size="default"
            readonly
            class="readonly-fee-input"
          />
        </div>
        <div class="readonly-field quick-pay-select readonly-pay">
          <span>{{ form.paymentMethod }}</span>
          <OutpatientDropdownArrow class="readonly-arrow" />
        </div>
      </div>

      <ElPopover
        v-if="editable"
        v-model:visible="quickMoreVisible"
        trigger="click"
        placement="bottom-end"
        :width="300"
        popper-class="quick-mobile-popover"
      >
        <template #reference>
          <ElButton class="quick-more-btn">
            <ArtSvgIcon icon="ri:more-2-fill" />
          </ElButton>
        </template>

        <div class="quick-mobile-panel">
          <div class="panel-section">
            <div class="panel-title">患者信息</div>
            <ElInput
              :model-value="form.phone"
              placeholder="手机号"
              size="default"
              class="panel-full"
              @update:model-value="updateFormField('phone', $event)"
            />
            <div v-if="showPatientActions" class="panel-action-row">
              <ElButton class="panel-action-btn" @click="emit('scan')">
                <ArtSvgIcon icon="ri:id-card-line" />
                <span>就诊卡</span>
              </ElButton>
              <ElButton type="primary" plain class="panel-action-btn" @click="emit('add-patient')">
                <ArtSvgIcon icon="ri:user-add-line" />
                <span>新增患者</span>
              </ElButton>
            </div>
          </div>

          <div class="panel-section">
            <div class="panel-title">挂号信息</div>
            <div class="panel-grid">
              <ElSelect
                :model-value="form.doctorId"
                placeholder="医生"
                size="default"
                class="panel-full"
                :suffix-icon="OutpatientDropdownArrow"
                @update:model-value="updateFormField('doctorId', $event)"
              >
                <ElOption
                  v-for="doctor in doctorOptions"
                  :key="doctor.id"
                  :label="doctor.real_name || doctor.name"
                  :value="doctor.id"
                />
              </ElSelect>

              <ElSelect
                :model-value="form.visitType"
                size="default"
                :suffix-icon="OutpatientDropdownArrow"
                @update:model-value="updateFormField('visitType', $event)"
              >
                <ElOption label="初诊" value="初诊" />
                <ElOption label="复诊" value="复诊" />
              </ElSelect>

              <div class="panel-fee-field">
                <span>¥</span>
                <ElInputNumber
                  :model-value="form.fee"
                  :min="0"
                  :precision="2"
                  :controls="false"
                  size="default"
                  @update:model-value="updateFormField('fee', $event)"
                />
              </div>

              <ElSelect
                :model-value="form.paymentMethod"
                size="default"
                :suffix-icon="OutpatientDropdownArrow"
                @update:model-value="updateFormField('paymentMethod', $event)"
              >
                <ElOption label="自费" value="自费" />
                <ElOption label="医保" value="医保" />
              </ElSelect>
            </div>
          </div>
        </div>
      </ElPopover>
    </div>
  </div>
</template>

<script setup lang="ts">
  import OutpatientDropdownArrow from './OutpatientDropdownArrow.vue'
  import PatientQuickInfoBar from './PatientQuickInfoBar.vue'

  const props = defineProps<{
    editable: boolean
    patient?: any
    form: any
    age?: number
    month?: number
    doctorOptions: any[]
    namePlaceholder: string
    fetchSuggestions: (query: string, cb: (results: any[]) => void) => void
    formatGender: (gender: number | string) => string
    showPatientActions?: boolean
  }>()

  const emit = defineEmits<{
    (e: 'update:form', value: any): void
    (e: 'update:age', value?: number): void
    (e: 'update:month', value?: number): void
    (e: 'select-patient', patient: any): void
    (e: 'scan'): void
    (e: 'add-patient'): void
    (e: 'delete-draft'): void
    (e: 'show-patient-detail'): void
  }>()

  const quickMoreVisible = ref(false)

  const updateFormField = (field: string, value: unknown) => {
    emit('update:form', {
      ...props.form,
      [field]: value
    })
  }
</script>

<style scoped lang="scss">
  .patient-info-card {
    padding: 0;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    align-items: stretch;
    background: transparent;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
  }

  .quick-register-bar {
    display: flex;
    align-items: stretch;
    gap: 4px;
    width: 100%;
    min-height: 48px;
    container-type: inline-size;
  }

  .quick-patient-box,
  .quick-register-box {
    --quick-field-radius: 6px;

    display: flex;
    align-items: center;
    height: 48px;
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
      border-left: 1px solid var(--el-border-color-lighter);
    }
  }

  .quick-patient-box {
    width: 410px;
    flex-shrink: 0;
  }

  .quick-register-box :deep(.el-input-number) {
    width: auto;
  }

  .quick-name-input,
  .quick-gender-select,
  .quick-age-input,
  .quick-month-input,
  .quick-phone-input,
  .quick-doctor-select,
  .quick-visit-select,
  .quick-fee-field,
  .quick-pay-select {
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

  .quick-phone-input {
    :deep(.el-input__wrapper) {
      border-radius: 0 var(--quick-field-radius) var(--quick-field-radius) 0;
    }
  }

  .quick-patient-box {
    .quick-gender-select :deep(.el-select__wrapper),
    .quick-age-input :deep(.el-input__wrapper),
    .quick-month-input :deep(.el-input__wrapper) {
      border-radius: 0;
    }
  }

  .quick-register-box {
    .quick-doctor-select :deep(.el-select__wrapper) {
      border-radius: var(--quick-field-radius) 0 0 var(--quick-field-radius);
    }

    .quick-pay-select :deep(.el-select__wrapper) {
      border-radius: 0 var(--quick-field-radius) var(--quick-field-radius) 0;
    }
  }

  .quick-gender-select {
    width: 62px;
    flex-shrink: 0;
  }

  .quick-age-input {
    width: 34px;
    flex-shrink: 0;

    :deep(.el-input__wrapper) {
      padding: 0 2px;
    }

    :deep(.el-input__inner) {
      width: 100%;
      padding: 0;
      text-align: center;
    }
  }

  .quick-month-input {
    width: 30px;
    flex-shrink: 0;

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
  }

  .quick-icon-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    min-height: 48px;
    padding: 0;
    margin-left: 0;
    font-size: 16px;
    border-radius: 6px;
    box-sizing: border-box;

    --el-button-size: 48px;

    &.quick-delete-btn {
      color: var(--el-text-color-regular);
      background: var(--el-bg-color);
      border-color: var(--el-border-color);

      &:hover {
        color: var(--el-color-danger);
        border-color: var(--el-color-danger-light-5);
        background: var(--el-color-danger-light-9);
      }
    }
  }

  .quick-bar-spacer {
    flex: 1;
    min-width: 24px;
  }

  .quick-register-box {
    width: 320px;
    flex-shrink: 0;
  }

  .quick-doctor-select {
    width: 120px;
  }

  .quick-visit-select {
    width: 68px;

    :deep(.el-select__wrapper) {
      padding: 0 4px 0 8px;
    }

    :deep(.el-select__selected-item) {
      max-width: none;
    }

    :deep(.el-select__caret) {
      width: 10px;
      font-size: 10px;
    }
  }

  .quick-fee-field {
    display: flex;
    align-items: center;
    width: 76px;
    height: 100%;
    padding-left: 10px;

    .quick-currency {
      color: var(--el-text-color-regular);
      font-size: 13px;
      margin-right: 8px;
    }

    :deep(.el-input-number) {
      flex: 1;
      min-width: 0;
    }

    :deep(.el-input-number.is-without-controls .el-input__wrapper) {
      padding: 0 2px;
    }

    &:hover,
    &:focus-within {
      box-shadow: none;
    }

    &:hover :deep(.el-input__wrapper),
    &:focus-within :deep(.el-input__wrapper),
    :deep(.el-input__wrapper.is-focus) {
      background: transparent;
      box-shadow: none;
    }

    :deep(.el-input-number:hover .el-input__wrapper),
    :deep(.el-input-number:focus-within .el-input__wrapper),
    :deep(.el-input-number .el-input__wrapper.is-focus) {
      background-color: var(--el-bg-color);
      box-shadow:
        0 0 0 1px var(--el-color-primary) inset,
        0 0 0 3px rgba(64, 158, 255, 0.12) inset;
    }

    .readonly-fee-input {
      pointer-events: none;
    }
  }

  .quick-pay-select {
    width: 80px;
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

  .readonly-field {
    display: inline-flex;
    align-items: center;
    height: 100%;
    min-width: 0;
    padding: 0 8px;
    color: var(--el-input-text-color, var(--el-text-color-regular));
    font-size: 14px;
    font-weight: 400;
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
      flex: 1 1 136px;
      min-width: 136px;
      color: var(--el-text-color-secondary);
    }
  }

  .readonly-register-box {
    .readonly-doctor {
      width: 120px;
      justify-content: space-between;
    }

    .readonly-visit {
      width: 68px;
      justify-content: space-between;
    }

    .readonly-pay {
      width: 80px;
      justify-content: space-between;
    }
  }

  .quick-mobile-summary,
  .quick-more-btn {
    display: none;
  }

  @media (max-width: 768px) {
    .quick-register-bar {
      gap: 8px;
      min-height: 48px;

      > .quick-patient-box--desktop,
      > .quick-register-box--desktop,
      > .quick-bar-spacer,
      > .quick-desktop-action,
      .quick-desktop-action-btn {
        display: none;
      }
    }

    .quick-mobile-summary {
      display: flex;
      align-items: center;
      flex: 1;
      min-width: 0;
      height: 48px;
      overflow: hidden;
      background: var(--el-bg-color);
      border: 1px solid var(--el-border-color);
      border-radius: 6px;
      box-sizing: border-box;

      > * + * {
        border-left: 1px solid var(--el-border-color-lighter);
      }

      :deep(.el-input__wrapper),
      :deep(.el-select__wrapper) {
        min-height: 46px;
        border-radius: 0;
        background: transparent;
        box-shadow: none;
      }

      .quick-name-input :deep(.el-input__wrapper) {
        border-radius: 6px 0 0 6px;
      }

      .quick-month-input :deep(.el-input__wrapper) {
        border-radius: 0 6px 6px 0;
      }

      :deep(.el-input__inner) {
        text-align: left;
      }

      .quick-name-input {
        flex: 1;
        min-width: 96px;

        :deep(.el-input) {
          height: 100%;
        }
      }

      .quick-gender-select {
        width: 58px;
        flex-shrink: 0;
      }

      .quick-age-input,
      .quick-month-input {
        width: 40px;
        flex-shrink: 0;
      }

      .quick-unit {
        width: 26px;
        font-size: 13px;
      }
    }

    .quick-more-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 48px;
      height: 48px;
      min-height: 48px;
      padding: 0;
      margin-left: 0;
      border-radius: 6px;
      font-size: 18px;
      flex-shrink: 0;

      --el-button-size: 48px;
    }
  }

  @container (max-width: 620px) {
    .quick-register-bar {
      gap: 8px;
      min-height: 48px;

      > .quick-patient-box--desktop,
      > .quick-register-box--desktop,
      > .quick-bar-spacer,
      > .quick-desktop-action,
      .quick-desktop-action-btn {
        display: none;
      }
    }

    .quick-mobile-summary {
      display: flex;
      align-items: center;
      flex: 1;
      min-width: 0;
      height: 48px;
      overflow: hidden;
      background: var(--el-bg-color);
      border: 1px solid var(--el-border-color);
      border-radius: 6px;
      box-sizing: border-box;

      > * + * {
        border-left: 1px solid var(--el-border-color-lighter);
      }

      :deep(.el-input__wrapper),
      :deep(.el-select__wrapper) {
        min-height: 46px;
        border-radius: 0;
        background: transparent;
        box-shadow: none;
      }

      .quick-name-input {
        flex: 1;
        min-width: 96px;

        :deep(.el-input),
        :deep(.el-input__wrapper) {
          height: 100%;
        }

        :deep(.el-input__wrapper) {
          border-radius: 6px 0 0 6px;
        }
      }

      .quick-gender-select {
        width: 58px;
        flex-shrink: 0;
      }

      .quick-age-input,
      .quick-month-input {
        width: 40px;
        flex-shrink: 0;
      }

      .quick-month-input :deep(.el-input__wrapper) {
        border-radius: 0 6px 6px 0;
      }

      .quick-unit {
        width: 26px;
        font-size: 13px;
      }
    }

    .quick-more-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 48px;
      height: 48px;
      min-height: 48px;
      padding: 0;
      margin-left: 0;
      border-radius: 6px;
      font-size: 18px;
      flex-shrink: 0;

      --el-button-size: 48px;
    }
  }

  :global(.quick-mobile-popover) {
    padding: 12px !important;
    border-radius: 8px !important;
  }

  :global(.quick-mobile-popover .quick-mobile-panel) {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  :global(.quick-mobile-popover .panel-section) {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  :global(.quick-mobile-popover .panel-title) {
    color: var(--el-text-color-secondary);
    font-size: 12px;
    font-weight: 600;
    line-height: 1;
  }

  :global(.quick-mobile-popover .panel-action-row) {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
  }

  :global(.quick-mobile-popover .panel-action-btn) {
    width: 100%;
    margin: 0;
  }

  :global(.quick-mobile-popover .panel-action-btn > span) {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
  }

  :global(.quick-mobile-popover .panel-grid) {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
  }

  :global(.quick-mobile-popover .panel-full) {
    grid-column: 1 / -1;
  }

  :global(.quick-mobile-popover .panel-fee-field) {
    display: flex;
    align-items: center;
    height: 32px;
    padding: 0 10px;
    border: 1px solid var(--el-border-color);
    border-radius: 4px;
    background: var(--el-bg-color);
    box-sizing: border-box;
  }

  :global(.quick-mobile-popover .panel-fee-field > span) {
    margin-right: 8px;
    color: var(--el-text-color-regular);
    font-size: 13px;
  }

  :global(.quick-mobile-popover .panel-fee-field .el-input-number) {
    flex: 1;
    min-width: 0;
  }

  :global(.quick-mobile-popover .panel-fee-field .el-input__wrapper) {
    padding: 0;
    box-shadow: none;
  }

  :global(.patient-info-popover.el-popover) {
    padding: 0 !important;
    max-height: 70vh;
    overflow-y: auto;
  }
</style>
