<template>
  <div v-loading="loading" class="fee-settings-page">
    <ElResult v-if="loadError" icon="error" title="收费设置加载失败">
      <template #extra><ElButton type="primary" @click="load">重新加载</ElButton></template>
    </ElResult>

    <div v-else class="settings-shell" :class="{ 'is-readonly': isFormDisabled }">
      <!-- 1. 处方议价权限 -->
      <section class="setting-card">
        <header class="card-header">
          <span class="card-icon"><ArtSvgIcon icon="ri:price-tag-3-line" /></span>
          <div class="card-heading">
            <h3>处方议价权限</h3>
            <p>控制医生接诊与收费员结算阶段是否允许调整处方单项或整单金额</p>
          </div>
        </header>

        <div class="switch-list">
          <div v-for="item in priceOptions" :key="item.key" class="switch-row">
            <div class="switch-info">
              <strong>{{ item.label }}</strong>
              <p>{{ item.note }}</p>
            </div>
            <div class="switch-control">
              <span class="state-label" :class="{ 'is-on': form[item.key] }">
                {{ form[item.key] ? '允许修改' : '禁止修改' }}
              </span>
              <ElSwitch
                v-model="form[item.key]"
                :disabled="isFormDisabled"
                :aria-label="item.label"
              />
            </div>
          </div>
        </div>
      </section>

      <!-- 2. 总金额零头处理 -->
      <section class="setting-card">
        <header class="card-header">
          <span class="card-icon"><ArtSvgIcon icon="ri:percent-line" /></span>
          <div class="card-heading">
            <h3>零头处理（总金额）</h3>
            <p>设置收费结算时应收总金额的小数位取整方式</p>
          </div>
        </header>

        <div class="rounding-grid" role="radiogroup" aria-label="总金额零头处理方式">
          <button
            v-for="item in roundingOptions"
            :key="item.value"
            type="button"
            role="radio"
            :aria-checked="form.fee_rounding === item.value"
            :disabled="isFormDisabled"
            class="rounding-chip"
            :class="{
              'is-selected': form.fee_rounding === item.value,
              'is-full': item.value === 'none'
            }"
            @click="form.fee_rounding = item.value"
          >
            <ArtSvgIcon
              :icon="
                form.fee_rounding === item.value
                  ? 'ri:checkbox-circle-fill'
                  : 'ri:checkbox-blank-circle-line'
              "
              class="chip-icon"
            />
            <span class="chip-text">
              <strong>{{ item.label }}</strong>
              <small>{{ item.example }}</small>
            </span>
          </button>
        </div>
      </section>

      <!-- 3. 收费单与欠费规则 -->
      <section class="setting-card">
        <header class="card-header">
          <span class="card-icon"><ArtSvgIcon icon="ri:bill-line" /></span>
          <div class="card-heading">
            <h3>收费单与欠费规则</h3>
            <p>管理超时未缴费收费单的自动清理机制与欠费赊账能力</p>
          </div>
        </header>

        <div class="switch-list">
          <div class="switch-row switch-row--stacked">
            <div class="switch-row-top">
              <div class="switch-info">
                <strong>未收费单自动关闭</strong>
                <p>超过设定时长仍未完成支付的待收费单将自动关闭，避免无效单据堆积。</p>
              </div>
              <div class="switch-control">
                <span class="state-label" :class="{ 'is-on': form.unpaid_auto_close }">
                  {{ form.unpaid_auto_close ? '已开启' : '未开启' }}
                </span>
                <ElSwitch
                  v-model="form.unpaid_auto_close"
                  :disabled="isFormDisabled"
                  aria-label="自动关闭收费单"
                />
              </div>
            </div>
            <div class="inline-rule" :class="{ 'is-muted': !form.unpaid_auto_close }">
              <span>未收费的收费单将在</span>
              <ElSelect
                v-model="form.unpaid_close_hours"
                size="small"
                :disabled="isFormDisabled || !form.unpaid_auto_close"
                aria-label="自动关闭小时数"
                class="hours-select"
              >
                <ElOption
                  v-for="hour in [12, 24, 48, 72, 168]"
                  :key="hour"
                  :value="hour"
                  :label="`${hour} 小时`"
                />
              </ElSelect>
              <span>后自动关闭</span>
            </div>
          </div>

          <div class="switch-row">
            <div class="switch-info">
              <strong>允许欠费收费</strong>
              <p>开启后，收费时允许部分或全部欠费；欠费后仍可正常发药出库，后续可进行还款结算。</p>
            </div>
            <div class="switch-control">
              <span class="state-label" :class="{ 'is-on': form.arrears_enabled }">
                {{ form.arrears_enabled ? '已开启' : '未开启' }}
              </span>
              <ElSwitch
                v-model="form.arrears_enabled"
                :disabled="isFormDisabled"
                aria-label="允许欠费收费"
              />
            </div>
          </div>
        </div>
      </section>

      <!-- 4. 退费与退药权限 -->
      <section class="setting-card">
        <header class="card-header">
          <span class="card-icon"><ArtSvgIcon icon="ri:refund-2-line" /></span>
          <div class="card-heading">
            <h3>退费与退药权限</h3>
            <p>设定收费台执行退费操作时是否联动退回已发药品库存</p>
          </div>
        </header>

        <div class="mode-grid" role="radiogroup" aria-label="退费退药权限">
          <button
            type="button"
            role="radio"
            :aria-checked="form.refund_return_drugs === false"
            :disabled="isFormDisabled"
            class="mode-option"
            :class="{ 'is-selected': form.refund_return_drugs === false }"
            @click="form.refund_return_drugs = false"
          >
            <div class="mode-option-top">
              <div class="mode-title">
                <ArtSvgIcon icon="ri:money-cny-circle-line" class="mode-svg" />
                <strong>仅退费</strong>
              </div>
              <span class="mode-radio-dot" aria-hidden="true" />
            </div>
            <p class="mode-desc">仅退还患者费用，不自动回滚药品库存；适合已拆封药品或由药房独立盘点退库。</p>
          </button>

          <button
            type="button"
            role="radio"
            :aria-checked="form.refund_return_drugs === true"
            :disabled="isFormDisabled"
            class="mode-option"
            :class="{ 'is-selected': form.refund_return_drugs === true }"
            @click="form.refund_return_drugs = true"
          >
            <div class="mode-option-top">
              <div class="mode-title">
                <ArtSvgIcon icon="ri:arrow-go-back-line" class="mode-svg" />
                <strong>退费同时退药</strong>
              </div>
              <span class="mode-radio-dot" aria-hidden="true" />
            </div>
            <p class="mode-desc">办理退费时同步将对应药品退回药房库存，保持财务账目与库存台账一致。</p>
          </button>
        </div>
      </section>

      <footer v-if="canEdit" class="save-bar">
        <span class="save-hint">保存后将立即应用于门诊开方议价与收费台结算流程</span>
        <ElButton type="primary" :loading="saving" :disabled="loading" @click="save">
          保存收费设置
        </ElButton>
      </footer>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { computed, onMounted, reactive, ref } from 'vue'
  import { ElMessage } from 'element-plus'
  import { fetchClinicSettings, updateFeeSettings, type FeeSettings } from '@/api/clinic-settings'

  defineOptions({ name: 'FeeSettings' })

  const loading = ref(false)
  const loadError = ref(false)
  const saving = ref(false)
  const canEdit = ref(false)
  const isFormDisabled = computed(() => !canEdit.value || loading.value || saving.value)

  const form = reactive<FeeSettings>({
    doctor_price_edit: true,
    cashier_item_price_edit: true,
    cashier_total_edit: true,
    fee_rounding: 'ceil_yuan',
    unpaid_auto_close: true,
    unpaid_close_hours: 24,
    arrears_enabled: false,
    refund_return_drugs: true
  })

  const priceOptions: Array<{
    key: 'doctor_price_edit' | 'cashier_item_price_edit' | 'cashier_total_edit'
    label: string
    note: string
  }> = [
    {
      key: 'doctor_price_edit',
      label: '处方金额（医生）',
      note: '允许后，医生在接诊时可手动编辑每张处方的金额。'
    },
    {
      key: 'cashier_item_price_edit',
      label: '处方单项（收费员）',
      note: '允许后，收费员可修改单个药品或检查项目的价格。'
    },
    {
      key: 'cashier_total_edit',
      label: '处方整单（收费员）',
      note: '允许后，收费员在结算时可直接修改整张处方的最终支付总额。'
    }
  ]

  const roundingOptions: Array<{
    value: FeeSettings['fee_rounding']
    label: string
    example: string
  }> = [
    { value: 'none', label: '保持不变', example: '按实算金额精确到分，例如 ¥12.34 → ¥12.34' },
    { value: 'ceil_tenth', label: '凑整到角', example: '¥12.34 → ¥12.40' },
    { value: 'ceil_yuan', label: '凑整到元', example: '¥12.34 → ¥13.00' },
    { value: 'floor_tenth', label: '抹零到角', example: '¥12.34 → ¥12.30' },
    { value: 'floor_yuan', label: '抹零到元', example: '¥12.34 → ¥12.00' },
    { value: 'round_tenth', label: '四舍五入到角', example: '¥12.35 → ¥12.40' },
    { value: 'round_yuan', label: '四舍五入到元', example: '¥12.50 → ¥13.00' }
  ]

  const load = async () => {
    loading.value = true
    loadError.value = false
    try {
      const result = await fetchClinicSettings()
      Object.assign(form, result.fee)
      canEdit.value = result.can_edit
    } catch {
      loadError.value = true
    } finally {
      loading.value = false
    }
  }

  const save = async () => {
    saving.value = true
    try {
      Object.assign(form, await updateFeeSettings({ ...form }))
      ElMessage.success('收费设置已保存')
    } finally {
      saving.value = false
    }
  }

  onMounted(load)
</script>

<style scoped lang="scss">
  .fee-settings-page {
    min-height: 100%;
    padding: 26px 28px 32px;
    background: transparent;
  }

  .settings-shell {
    display: flex;
    flex-direction: column;
    gap: 28px;
    min-width: 0;
    max-width: 880px;
  }

  .setting-card {
    padding: 0;
    background: transparent;
    border: 0;
  }

  .card-header {
    display: flex;
    gap: 12px;
    align-items: center;
    margin-bottom: 14px;
  }

  .card-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 32px;
    height: 32px;
    font-size: 16px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .card-heading {
    min-width: 0;

    h3 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      line-height: 1.35;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 2px 0 0;
      font-size: 12px;
      line-height: 1.5;
      color: var(--el-text-color-secondary);
    }
  }

  .switch-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .switch-row {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
    padding: 13px 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);

    &.switch-row--stacked {
      flex-direction: column;
      gap: 12px;
      align-items: stretch;
    }
  }

  .switch-row-top {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
  }

  .switch-info {
    min-width: 0;

    strong {
      display: block;
      font-size: 14px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 3px 0 0;
      font-size: 12px;
      line-height: 1.6;
      color: var(--el-text-color-secondary);
    }
  }

  .switch-control {
    display: flex;
    flex-shrink: 0;
    gap: 10px;
    align-items: center;
  }

  .state-label {
    font-size: 12px;
    color: var(--el-text-color-secondary);

    &.is-on {
      font-weight: 500;
      color: var(--el-color-primary);
    }
  }

  .inline-rule {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    padding-top: 10px;
    font-size: 13px;
    color: var(--el-text-color-regular);
    border-top: 1px dashed var(--el-border-color-lighter);
    transition: opacity 0.2s ease;

    &.is-muted {
      opacity: 0.55;
    }
  }

  .hours-select {
    width: 96px;
  }

  /* 零头处理网格 */
  .rounding-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
  }

  .rounding-chip {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    padding: 12px 14px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border: 1px solid transparent;
    border-radius: calc(var(--custom-radius) / 2 + 2px);
    outline: none;
    transition:
      background-color 0.18s ease,
      border-color 0.18s ease,
      color 0.18s ease;

    &.is-full {
      grid-column: 1 / -1;
      align-items: center;
    }

    &:hover:not(:disabled, .is-selected) {
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    }

    &.is-selected {
      background: color-mix(in srgb, var(--el-color-primary) 15%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 50%, transparent);

      .chip-icon {
        color: var(--el-color-primary);
      }
    }

    &:disabled {
      cursor: not-allowed;
      opacity: 0.6;
    }
  }

  .chip-icon {
    flex-shrink: 0;
    margin-top: 2px;
    font-size: 16px;
    color: var(--el-text-color-placeholder);
  }

  .chip-text {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;

    strong {
      font-size: 13px;
      font-weight: 600;
    }

    small {
      font-size: 11px;
      line-height: 1.45;
      color: var(--el-text-color-secondary);
    }
  }

  /* 退费退药双卡片选择器 */
  .mode-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
  }

  .mode-option {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 16px 18px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border: 1px solid transparent;
    border-radius: calc(var(--custom-radius) / 2 + 4px);
    outline: none;
    transition:
      background-color 0.2s ease,
      border-color 0.2s ease,
      box-shadow 0.2s ease;

    &:hover:not(:disabled) {
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    }

    &.is-selected {
      background: color-mix(in srgb, var(--el-color-primary) 14%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 55%, transparent);
      box-shadow: 0 6px 18px color-mix(in srgb, var(--el-color-primary) 12%, transparent);

      .mode-radio-dot {
        border-color: var(--el-color-primary);

        &::after {
          transform: scale(1);
        }
      }

      .mode-svg {
        color: var(--el-color-primary);
      }
    }

    &:disabled {
      cursor: not-allowed;
      opacity: 0.65;
    }
  }

  .mode-option-top {
    display: flex;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
  }

  .mode-title {
    display: flex;
    gap: 8px;
    align-items: center;

    strong {
      font-size: 14px;
      font-weight: 600;
    }
  }

  .mode-svg {
    font-size: 18px;
    color: var(--el-text-color-secondary);
    transition: color 0.2s ease;
  }

  .mode-radio-dot {
    position: relative;
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 18px;
    height: 18px;
    border: 1.5px solid var(--el-border-color);
    border-radius: 50%;

    &::after {
      width: 9px;
      height: 9px;
      content: '';
      background: var(--el-color-primary);
      border-radius: 50%;
      transition: transform 0.2s cubic-bezier(0.34, 1.4, 0.64, 1);
      transform: scale(0);
    }
  }

  .mode-desc {
    margin: 0;
    font-size: 12px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }

  .save-bar {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
    padding-top: 4px;
  }

  .save-hint {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  @media (width <= 820px) {
    .rounding-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .mode-grid {
      grid-template-columns: 1fr;
    }
  }

  @media (width <= 640px) {
    .fee-settings-page {
      padding: 18px 14px 24px;
    }

    .rounding-grid {
      grid-template-columns: 1fr;
    }

    .switch-row,
    .switch-row-top,
    .save-bar {
      flex-direction: column;
      align-items: flex-start;
    }
  }
</style>
