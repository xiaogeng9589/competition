<template>
  <section class="inventory-settings-panel">
    <ElTabs v-model="activeTab" class="inventory-settings-tabs">
      <ElTabPane label="预警设置" name="warning">
        <ElForm label-width="138px" label-position="left" :disabled="!canEdit || saving">
          <section class="policy-section">
            <h3>库存预警策略</h3>
            <ElFormItem label="库存预警">
              <ElRadioGroup v-model="settings.stock_warning_enabled" class="vertical-options">
                <ElRadio :value="true">开启库存预警</ElRadio>
                <ElRadio :value="false">关闭库存预警</ElRadio>
              </ElRadioGroup>
            </ElFormItem>
            <ElFormItem label="已停用药品">
              <ElRadioGroup v-model="settings.stock_warning_include_disabled">
                <ElRadio :value="true">参与库存预警</ElRadio>
                <ElRadio :value="false">不参与库存预警</ElRadio>
              </ElRadioGroup>
            </ElFormItem>
            <ElFormItem label="预警模式"
              ><ElRadioGroup v-model="settings.stock_warning_mode" class="vertical-options"
                ><ElRadio value="quantity">按可售库存数量</ElRadio
                ><ElRadio value="turnover">按周转天数</ElRadio></ElRadioGroup
              ></ElFormItem
            >
            <ElFormItem v-for="item in thresholdItems" :key="item.key" :label="item.label">
              <div class="inline-setting">
                <span>{{
                  settings.stock_warning_mode === 'quantity' ? '可售库存不超过' : '库存周转不超过'
                }}</span>
                <ElInputNumber
                  v-model="settings.thresholds[item.key]"
                  :min="0"
                  :max="1000000"
                  :controls="false"
                  :disabled="!settings.stock_warning_enabled"
                  :aria-label="`${item.label}库存预警阈值`"
                />
                <span>{{
                  settings.stock_warning_mode === 'quantity' ? '库存单位时提醒' : '天时提醒'
                }}</span>
              </div>
            </ElFormItem>
          </section>
          <section class="policy-section">
            <h3>有效期预警</h3>
            <ElFormItem label="效期预警">
              <ElRadioGroup v-model="settings.expiry_warning_enabled"
                ><ElRadio :value="true">开启效期预警</ElRadio
                ><ElRadio :value="false">关闭效期预警</ElRadio></ElRadioGroup
              >
            </ElFormItem>
            <ElFormItem label="预警周期">
              <div class="inline-setting"
                ><span>药品有效期不足</span
                ><ElInputNumber
                  v-model="settings.expiry_warning_days"
                  :min="1"
                  :max="365"
                  :controls="false"
                  :disabled="!settings.expiry_warning_enabled"
                  aria-label="效期预警天数"
                /><span>天时自动提醒</span></div
              >
            </ElFormItem>
            <ElFormItem label="过期处理"><span>自动锁定禁售</span></ElFormItem>
            <ElFormItem label="已停用药品"
              ><ElRadioGroup v-model="settings.expiry_warning_include_disabled"
                ><ElRadio :value="true">参与效期预警</ElRadio
                ><ElRadio :value="false">不参与效期预警</ElRadio></ElRadioGroup
              ></ElFormItem
            >
          </section>
        </ElForm>
      </ElTabPane>
      <ElTabPane label="出库设置" name="issue">
        <ElForm label-width="138px" label-position="left" :disabled="!canEdit || saving">
          <section class="policy-section">
            <h3>售卖模式配置</h3>
            <ElFormItem label="药品"
              ><ElRadioGroup v-model="settings.split_sale_enabled"
                ><ElRadio :value="false">仅限整包装售卖</ElRadio
                ><ElRadio :value="true">支持拆零售卖</ElRadio></ElRadioGroup
              ></ElFormItem
            >
            <p class="policy-help">拆零售卖需同时在药品档案中设置拆零单位和价格。</p>
          </section>
          <section class="policy-section"
            ><h3>开出设置</h3
            ><ElFormItem label="库存不足时"
              ><span>允许保存处方，审方时校验库存；库存不足时不能审核发药</span></ElFormItem
            ></section
          >
          <section class="policy-section"
            ><h3>库存锁定</h3
            ><ElFormItem label="库存锁定"
              ><div
                ><span>审方通过后锁定</span
                ><p class="policy-help in-field"
                  >审方通过后预占对应批次库存，发药时扣除。取消或退费后释放未发药的库存。</p
                ></div
              ></ElFormItem
            ></section
          >
          <section class="policy-section"
            ><h3>出库顺序</h3
            ><ElFormItem label="出库优先级"
              ><span>优先出库近效期药品（同效期按批次顺序）</span></ElFormItem
            ></section
          >
        </ElForm>
      </ElTabPane>
    </ElTabs>
    <div v-if="canEdit" class="inventory-save"
      ><ElButton type="primary" :loading="saving" @click="$emit('save')">保存</ElButton></div
    >
  </section>
</template>

<script setup lang="ts">
  import { ref } from 'vue'
  import type { InventorySettings } from '@/api/clinic-settings'

  defineProps<{ settings: InventorySettings; canEdit: boolean; saving: boolean }>()
  defineEmits<{ save: [] }>()
  const activeTab = ref('warning')
  const thresholdItems: Array<{ key: keyof InventorySettings['thresholds']; label: string }> = [
    { key: 'western', label: '成药' },
    { key: 'herbal', label: '中药饮片' },
    { key: 'granule', label: '中药颗粒' },
    { key: 'product', label: '商品' },
    { key: 'consumable', label: '物资 / 医疗耗材' }
  ]
</script>

<style scoped lang="scss">
  .inventory-settings-panel {
    width: 100%;
    color: var(--el-text-color-primary);
  }
  .inventory-settings-tabs :deep(.el-tabs__header) {
    margin: 0;
  }
  .inventory-settings-tabs :deep(.el-tabs__nav-wrap::after) {
    height: 1px;
    background: var(--el-border-color-lighter);
  }
  .inventory-settings-tabs :deep(.el-tabs__item) {
    height: 48px;
  }
  .policy-section {
    padding: 24px 0 8px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .policy-section h3 {
    margin: 0 0 22px;
    font-size: 14px;
    font-weight: 600;
  }
  .policy-section :deep(.el-form-item) {
    margin-bottom: 20px;
  }
  .policy-section :deep(.el-form-item__label) {
    color: var(--el-text-color-secondary);
  }
  .policy-section :deep(.el-radio) {
    margin-right: 28px;
    white-space: normal;
  }
  .vertical-options {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
  }
  .vertical-options :deep(.el-radio) {
    margin-right: 0;
  }
  .inline-setting {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
  }
  .inline-setting .el-input-number {
    width: 72px;
  }
  .policy-help {
    margin: -8px 0 16px 138px;
    font-size: 13px;
    line-height: 1.8;
    color: var(--el-text-color-secondary);
  }
  .policy-help.in-field {
    margin: 6px 0 0;
    max-width: 600px;
  }
  .inventory-save {
    padding: 24px 0;
  }
  @media (width <= 720px) {
    .policy-section :deep(.el-form-item) {
      display: block;
    }
    .policy-section :deep(.el-form-item__content) {
      margin-left: 0 !important;
    }
    .policy-help {
      margin-left: 0;
    }
  }
</style>
