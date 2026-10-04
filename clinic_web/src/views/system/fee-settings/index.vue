<template>
  <div v-loading="loading" class="fee-settings-page">
    <ElResult v-if="loadError" icon="error" title="收费设置加载失败"
      ><template #extra><ElButton @click="load">重新加载</ElButton></template></ElResult
    >
    <ElForm
      v-else
      label-width="140px"
      label-position="left"
      :disabled="!canEdit || loading || saving"
      class="fee-rules-form"
    >
      <section>
        <h3>处方议价</h3>
        <ElFormItem v-for="item in priceOptions" :key="item.key" :label="item.label">
          <ElRadioGroup v-model="form[item.key]"
            ><ElRadio :value="true">允许修改</ElRadio
            ><ElRadio :value="false">禁止修改</ElRadio></ElRadioGroup
          >
          <p class="field-note">{{ item.note }}</p>
        </ElFormItem>
      </section>
      <ElDivider />
      <section>
        <h3>零头处理 <small>（总金额）</small></h3>
        <ElFormItem label="总金额零头"
          ><ElRadioGroup v-model="form.fee_rounding" class="rounding-options">
            <ElRadio value="none" class="rounding-none">保持不变</ElRadio>
            <ElRadio v-for="item in roundingOptions" :key="item.value" :value="item.value">{{
              item.label
            }}</ElRadio>
          </ElRadioGroup></ElFormItem
        >
      </section>
      <ElDivider />
      <section>
        <h3>收费单</h3>
        <ElFormItem label="自动关闭"
          ><div class="inline-fields"
            ><ElSwitch v-model="form.unpaid_auto_close" aria-label="自动关闭收费单" /><span>{{
              form.unpaid_auto_close ? '已开启' : '未开启'
            }}</span
            ><span class="close-rule">未收费的收费单将在</span
            ><ElSelect
              v-model="form.unpaid_close_hours"
              :disabled="!form.unpaid_auto_close"
              aria-label="自动关闭小时数"
              class="hours-select"
              ><ElOption
                v-for="hour in [12, 24, 48, 72, 168]"
                :key="hour"
                :value="hour"
                :label="String(hour)" /></ElSelect
            ><span>小时后自动关闭</span></div
          ></ElFormItem
        >
      </section>
      <ElDivider />
      <section>
        <h3>欠费设置</h3>
        <ElFormItem label="欠费收费"
          ><ElCheckbox v-model="form.arrears_enabled">开启</ElCheckbox
          ><p class="field-note"
            >开启后，收费时将允许欠费。欠费后可以正常发药出库，后续可以进行还款。</p
          ></ElFormItem
        >
      </section>
      <ElDivider />
      <section>
        <h3>退费退药</h3>
        <ElFormItem label="权限设置"
          ><ElRadioGroup v-model="form.refund_return_drugs"
            ><ElRadio :value="false">仅退费</ElRadio
            ><ElRadio :value="true">退费同时退药</ElRadio></ElRadioGroup
          ></ElFormItem
        >
      </section>
      <ElDivider />
      <ElButton v-if="canEdit" type="primary" :loading="saving" @click="save">保存</ElButton>
    </ElForm>
  </div>
</template>
<script setup lang="ts">
  import { onMounted, reactive, ref } from 'vue'
  import { ElMessage } from 'element-plus'
  import { fetchClinicSettings, updateFeeSettings, type FeeSettings } from '@/api/clinic-settings'
  defineOptions({ name: 'FeeSettings' })
  const loading = ref(false),
    loadError = ref(false),
    saving = ref(false),
    canEdit = ref(false)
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
      note: '允许后，医生在接诊时可手动编辑每个处方的金额。'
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
  const roundingOptions = [
    { value: 'ceil_tenth', label: '凑整到角' },
    { value: 'ceil_yuan', label: '凑整到元' },
    { value: 'floor_tenth', label: '抹零到角' },
    { value: 'floor_yuan', label: '抹零到元' },
    { value: 'round_tenth', label: '四舍五入到角' },
    { value: 'round_yuan', label: '四舍五入到元' }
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
    padding: 24px 20px;
    min-height: 100%;
    background: var(--el-bg-color);
  }
  .fee-rules-form {
    max-width: 860px;
  }
  h3 {
    margin: 0 0 16px;
    font-size: 14px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }
  h3 small {
    color: var(--el-text-color-secondary);
    font-size: 13px;
    font-weight: 400;
  }
  .fee-rules-form :deep(.el-form-item) {
    margin-bottom: 12px;
  }
  .fee-rules-form :deep(.el-form-item__label) {
    justify-content: flex-start;
    color: var(--el-text-color-secondary);
  }
  .field-note {
    width: 100%;
    margin: 0;
    font-size: 13px;
    line-height: 1.7;
    color: var(--el-text-color-secondary);
  }
  .rounding-options {
    display: grid;
    grid-template-columns: repeat(2, 140px);
  }
  .rounding-none {
    grid-column: 1 / -1;
  }
  .inline-fields {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .close-rule {
    border-left: 1px solid var(--el-border-color-lighter);
    padding-left: 16px;
    margin-left: 8px;
  }
  .hours-select {
    width: 76px;
  }
  @media (width <= 600px) {
    .fee-settings-page {
      padding: 20px 12px;
    }
    .fee-rules-form :deep(.el-form-item) {
      display: block;
    }
    .fee-rules-form :deep(.el-form-item__label) {
      width: auto !important;
      margin-bottom: 8px;
    }
    .fee-rules-form :deep(.el-form-item__content) {
      margin-left: 0 !important;
    }
    .rounding-options {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .close-rule {
      border-left: 0;
      padding-left: 0;
      margin-left: 0;
    }
  }
</style>
