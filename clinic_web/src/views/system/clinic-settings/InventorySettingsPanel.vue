<template>
  <section class="inventory-settings-panel">
    <ElTabs v-model="activeTab" class="inventory-settings-tabs">
      <ElTabPane label="预警设置" name="warning">
        <div class="tab-panel-body">
          <div class="settings-shell" :class="{ 'is-readonly': isDisabled }">
            <!-- 1. 库存预警策略 -->
            <section class="setting-card">
              <header class="card-header">
                <span class="card-icon"><ArtSvgIcon icon="ri:alarm-warning-line" /></span>
                <div class="card-heading">
                  <h3>库存预警策略</h3>
                  <p>按可售库存数量或库存周转天数自动触发低库存提醒，避免临床缺药</p>
                </div>
              </header>

              <div class="switch-row">
                <div class="switch-info">
                  <strong>开启库存预警</strong>
                  <p>开启后，系统将在库存工作台与首页工作台高亮提示低于阈值的药品和物资。</p>
                </div>
                <ElSwitch
                  v-model="settings.stock_warning_enabled"
                  :disabled="isDisabled"
                  aria-label="开启库存预警"
                />
              </div>

              <div class="rule-grid" :class="{ 'is-muted': !settings.stock_warning_enabled }">
                <div class="rule-box">
                  <span class="rule-label">预警模式</span>
                  <div class="pill-group" role="radiogroup" aria-label="库存预警模式">
                    <button
                      type="button"
                      role="radio"
                      :aria-checked="settings.stock_warning_mode === 'quantity'"
                      class="pill-btn"
                      :class="{ 'is-active': settings.stock_warning_mode === 'quantity' }"
                      :disabled="isDisabled || !settings.stock_warning_enabled"
                      @click="settings.stock_warning_mode = 'quantity'"
                    >
                      按可售库存数量
                    </button>
                    <button
                      type="button"
                      role="radio"
                      :aria-checked="settings.stock_warning_mode === 'turnover'"
                      class="pill-btn"
                      :class="{ 'is-active': settings.stock_warning_mode === 'turnover' }"
                      :disabled="isDisabled || !settings.stock_warning_enabled"
                      @click="settings.stock_warning_mode = 'turnover'"
                    >
                      按周转天数
                    </button>
                  </div>
                </div>

                <div class="rule-box">
                  <span class="rule-label">已停用药品</span>
                  <div class="pill-group" role="radiogroup" aria-label="已停用药品库存预警">
                    <button
                      type="button"
                      role="radio"
                      :aria-checked="settings.stock_warning_include_disabled === true"
                      class="pill-btn"
                      :class="{ 'is-active': settings.stock_warning_include_disabled === true }"
                      :disabled="isDisabled || !settings.stock_warning_enabled"
                      @click="settings.stock_warning_include_disabled = true"
                    >
                      参与库存预警
                    </button>
                    <button
                      type="button"
                      role="radio"
                      :aria-checked="settings.stock_warning_include_disabled === false"
                      class="pill-btn"
                      :class="{ 'is-active': settings.stock_warning_include_disabled === false }"
                      :disabled="isDisabled || !settings.stock_warning_enabled"
                      @click="settings.stock_warning_include_disabled = false"
                    >
                      不参与预警
                    </button>
                  </div>
                </div>
              </div>

              <div
                class="threshold-section"
                :class="{ 'is-muted': !settings.stock_warning_enabled }"
              >
                <div class="threshold-head">
                  <span class="rule-label">分类预警阈值</span>
                  <span class="threshold-tip">
                    {{
                      settings.stock_warning_mode === 'quantity'
                        ? '当某品类可售库存不超过设定数量时提醒'
                        : '当某品类预估库存周转不超过设定天数时提醒'
                    }}
                  </span>
                </div>
                <div class="threshold-grid">
                  <div v-for="item in thresholdItems" :key="item.key" class="threshold-card">
                    <div class="threshold-name">
                      <ArtSvgIcon :icon="item.icon" class="threshold-icon" />
                      <span>{{ item.label }}</span>
                    </div>
                    <div class="threshold-input-row">
                      <span>不超过</span>
                      <ElInputNumber
                        v-model="settings.thresholds[item.key]"
                        :min="0"
                        :max="1000000"
                        :controls="false"
                        :disabled="isDisabled || !settings.stock_warning_enabled"
                        :aria-label="`${item.label}库存预警阈值`"
                      />
                      <span>{{
                        settings.stock_warning_mode === 'quantity' ? '库存单位' : '天'
                      }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </section>

            <!-- 2. 有效期预警 -->
            <section class="setting-card">
              <header class="card-header">
                <span class="card-icon"><ArtSvgIcon icon="ri:calendar-event-line" /></span>
                <div class="card-heading">
                  <h3>有效期预警</h3>
                  <p>提前识别临近效期的药品批次，及时安排优先出库或盘点处理</p>
                </div>
              </header>

              <div class="switch-row">
                <div class="switch-info">
                  <strong>开启效期预警</strong>
                  <p>开启后，临近有效期的药品批次将自动进入近效期预警清单。</p>
                </div>
                <ElSwitch
                  v-model="settings.expiry_warning_enabled"
                  :disabled="isDisabled"
                  aria-label="开启效期预警"
                />
              </div>

              <div class="rule-grid" :class="{ 'is-muted': !settings.expiry_warning_enabled }">
                <div class="rule-box">
                  <span class="rule-label">预警周期</span>
                  <div class="inline-setting">
                    <span>药品有效期不足</span>
                    <ElInputNumber
                      v-model="settings.expiry_warning_days"
                      :min="1"
                      :max="365"
                      :controls="false"
                      :disabled="isDisabled || !settings.expiry_warning_enabled"
                      aria-label="效期预警天数"
                    />
                    <span>天时自动提醒</span>
                  </div>
                </div>

                <div class="rule-box">
                  <span class="rule-label">已停用药品</span>
                  <div class="pill-group" role="radiogroup" aria-label="已停用药品效期预警">
                    <button
                      type="button"
                      role="radio"
                      :aria-checked="settings.expiry_warning_include_disabled === true"
                      class="pill-btn"
                      :class="{ 'is-active': settings.expiry_warning_include_disabled === true }"
                      :disabled="isDisabled || !settings.expiry_warning_enabled"
                      @click="settings.expiry_warning_include_disabled = true"
                    >
                      参与效期预警
                    </button>
                    <button
                      type="button"
                      role="radio"
                      :aria-checked="settings.expiry_warning_include_disabled === false"
                      class="pill-btn"
                      :class="{ 'is-active': settings.expiry_warning_include_disabled === false }"
                      :disabled="isDisabled || !settings.expiry_warning_enabled"
                      @click="settings.expiry_warning_include_disabled = false"
                    >
                      不参与预警
                    </button>
                  </div>
                </div>
              </div>

              <div class="locked-policy-row">
                <span class="locked-badge">
                  <ArtSvgIcon icon="ri:lock-line" />过期处理
                </span>
                <span class="locked-text">已过有效期批次自动锁定禁售，防止误发过期药品</span>
              </div>
            </section>

            <footer v-if="canEdit" class="save-bar">
              <span class="save-hint">保存后将立即生效于库存预警检测与效期提醒</span>
              <ElButton type="primary" :loading="saving" @click="$emit('save')">
                保存库存设置
              </ElButton>
            </footer>
          </div>
        </div>
      </ElTabPane>

      <ElTabPane label="出库设置" name="issue">
        <div class="tab-panel-body">
          <div class="settings-shell" :class="{ 'is-readonly': isDisabled }">
            <!-- 1. 售卖模式配置 -->
            <section class="setting-card">
              <header class="card-header">
                <span class="card-icon"><ArtSvgIcon icon="ri:shopping-bag-3-line" /></span>
                <div class="card-heading">
                  <h3>售卖模式配置</h3>
                  <p>控制药品开方与收费发药时是否允许按拆零单位计量扣减</p>
                </div>
              </header>

              <div class="mode-grid" role="radiogroup" aria-label="药品售卖模式">
                <button
                  type="button"
                  role="radio"
                  :aria-checked="settings.split_sale_enabled === false"
                  :disabled="isDisabled"
                  class="mode-option"
                  :class="{ 'is-selected': settings.split_sale_enabled === false }"
                  @click="settings.split_sale_enabled = false"
                >
                  <div class="mode-option-top">
                    <div class="mode-title">
                      <ArtSvgIcon icon="ri:box-3-line" class="mode-svg" />
                      <strong>仅限整包装售卖</strong>
                    </div>
                    <span class="mode-radio-dot" aria-hidden="true" />
                  </div>
                  <p class="mode-desc">所有药品统一按盒、瓶等整包装单位开方和出库，库存核算清晰简便。</p>
                </button>

                <button
                  type="button"
                  role="radio"
                  :aria-checked="settings.split_sale_enabled === true"
                  :disabled="isDisabled"
                  class="mode-option"
                  :class="{ 'is-selected': settings.split_sale_enabled === true }"
                  @click="settings.split_sale_enabled = true"
                >
                  <div class="mode-option-top">
                    <div class="mode-title">
                      <ArtSvgIcon icon="ri:capsule-line" class="mode-svg" />
                      <strong>支持拆零售卖</strong>
                    </div>
                    <span class="mode-radio-dot" aria-hidden="true" />
                  </div>
                  <p class="mode-desc">
                    支持按片、粒、支等最小单位拆零开方；需同时在药品档案中设置拆零单位和价格。
                  </p>
                </button>
              </div>
            </section>

            <!-- 2. 系统出库与库存流转规则 -->
            <section class="setting-card">
              <header class="card-header">
                <span class="card-icon"><ArtSvgIcon icon="ri:flow-chart" /></span>
                <div class="card-heading">
                  <h3>出库与库存流转规则</h3>
                  <p>系统内置的处方开出、库存预占锁定及近效期出库策略</p>
                </div>
              </header>

              <div class="policy-info-list">
                <div class="policy-info-item">
                  <span class="policy-item-icon"><ArtSvgIcon icon="ri:file-warning-line" /></span>
                  <div class="policy-item-body">
                    <div class="policy-item-head">
                      <strong>库存不足时开出策略</strong>
                      <span class="system-tag">系统默认</span>
                    </div>
                    <p>允许医生先保存处方，审方阶段统一校验批次库存；库存不足时不允许审核发药。</p>
                  </div>
                </div>

                <div class="policy-info-item">
                  <span class="policy-item-icon"><ArtSvgIcon icon="ri:lock-2-line" /></span>
                  <div class="policy-item-body">
                    <div class="policy-item-head">
                      <strong>库存锁定节点</strong>
                      <span class="system-tag">审方通过后锁定</span>
                    </div>
                    <p>审方通过后预占对应批次库存，实际发药时正式扣除；取消处方或退费后自动释放未发药库存。</p>
                  </div>
                </div>

                <div class="policy-info-item">
                  <span class="policy-item-icon"><ArtSvgIcon icon="ri:sort-asc" /></span>
                  <div class="policy-item-body">
                    <div class="policy-item-head">
                      <strong>出库优先级顺序</strong>
                      <span class="system-tag">近效期先出</span>
                    </div>
                    <p>发药与出库优先扣减临近有效期的批次；相同有效期则按入库批次先后顺序出库。</p>
                  </div>
                </div>
              </div>
            </section>

            <footer v-if="canEdit" class="save-bar">
              <span class="save-hint">保存后将立即同步至门诊开方与药房发药流程</span>
              <ElButton type="primary" :loading="saving" @click="$emit('save')">
                保存库存设置
              </ElButton>
            </footer>
          </div>
        </div>
      </ElTabPane>
    </ElTabs>
  </section>
</template>

<script setup lang="ts">
  import { computed, ref } from 'vue'
  import type { InventorySettings } from '@/api/clinic-settings'

  const props = defineProps<{ settings: InventorySettings; canEdit: boolean; saving: boolean }>()
  defineEmits<{ save: [] }>()

  const activeTab = ref('warning')
  const isDisabled = computed(() => !props.canEdit || props.saving)

  const thresholdItems: Array<{
    key: keyof InventorySettings['thresholds']
    label: string
    icon: string
  }> = [
    { key: 'western', label: '成药', icon: 'ri:capsule-line' },
    { key: 'herbal', label: '中药饮片', icon: 'ri:leaf-line' },
    { key: 'granule', label: '中药颗粒', icon: 'ri:seedling-line' },
    { key: 'product', label: '商品', icon: 'ri:shopping-bag-line' },
    { key: 'consumable', label: '物资 / 医疗耗材', icon: 'ri:first-aid-kit-line' }
  ]
</script>

<style scoped lang="scss">
  .inventory-settings-panel {
    width: 100%;
    min-height: 100%;
    color: var(--el-text-color-primary);
    background: transparent;
  }

  .inventory-settings-tabs {
    min-width: 0;
  }

  .inventory-settings-tabs :deep(> .el-tabs__header) {
    position: sticky;
    top: 0;
    z-index: 2;
    padding: 0 24px;
    margin: 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .inventory-settings-tabs :deep(> .el-tabs__header .el-tabs__nav) {
    display: flex;
    gap: 24px;
  }

  .inventory-settings-tabs :deep(> .el-tabs__header .el-tabs__nav-wrap::after) {
    display: none;
  }

  .inventory-settings-tabs :deep(> .el-tabs__header .el-tabs__item) {
    height: 47px;
    padding: 14px 0 12px;
    font-size: 14px;
    font-weight: 400;
    color: var(--el-text-color-secondary);
  }

  .inventory-settings-tabs :deep(> .el-tabs__header .el-tabs__item.is-active) {
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .inventory-settings-tabs :deep(> .el-tabs__header .el-tabs__active-bar) {
    height: 3px;
    border-radius: 2px;
  }

  .tab-panel-body {
    padding: 26px 28px 32px;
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

  .switch-row {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
    padding: 13px 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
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

  .rule-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-top: 10px;
    transition: opacity 0.2s ease;

    &.is-muted {
      opacity: 0.56;
    }
  }

  .rule-box {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 14px 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .rule-label {
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-secondary);
  }

  .pill-group {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  .pill-btn {
    padding: 6px 13px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
    border: 1px solid transparent;
    border-radius: 999px;
    outline: none;
    transition:
      background-color 0.18s ease,
      border-color 0.18s ease,
      color 0.18s ease;

    &:hover:not(:disabled, .is-active) {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 15%, transparent);
    }

    &.is-active {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 17%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 45%, transparent);
    }

    &:disabled {
      cursor: not-allowed;
      opacity: 0.6;
    }
  }

  .threshold-section {
    margin-top: 12px;
    transition: opacity 0.2s ease;

    &.is-muted {
      opacity: 0.56;
    }
  }

  .threshold-head {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
  }

  .threshold-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .threshold-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }

  .threshold-card {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding: 12px 14px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .threshold-name {
    display: flex;
    gap: 8px;
    align-items: center;
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-primary);
  }

  .threshold-icon {
    font-size: 15px;
    color: var(--el-color-primary);
  }

  .threshold-input-row,
  .inline-setting {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .threshold-input-row :deep(.el-input-number),
  .inline-setting :deep(.el-input-number) {
    width: 74px;
  }

  .locked-policy-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    padding: 11px 16px;
    margin-top: 10px;
    background: color-mix(in srgb, var(--el-border-color) 18%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .locked-badge {
    display: inline-flex;
    gap: 5px;
    align-items: center;
    padding: 3px 10px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    background: color-mix(in srgb, var(--el-border-color) 24%, transparent);
    border-radius: 999px;
  }

  .locked-text {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  /* 出库模式双卡片选择器 */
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

  /* 系统默认出库规则列表 */
  .policy-info-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .policy-info-item {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    padding: 14px 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .policy-item-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 30px;
    height: 30px;
    margin-top: 1px;
    font-size: 15px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 11%, transparent);
    border-radius: calc(var(--custom-radius) / 2);
  }

  .policy-item-body {
    flex: 1;
    min-width: 0;

    p {
      margin: 4px 0 0;
      font-size: 12px;
      line-height: 1.6;
      color: var(--el-text-color-secondary);
    }
  }

  .policy-item-head {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;

    strong {
      font-size: 13px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }

  .system-tag {
    padding: 2px 8px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    background: color-mix(in srgb, var(--el-border-color) 28%, transparent);
    border-radius: 999px;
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
    .rule-grid,
    .threshold-grid,
    .mode-grid {
      grid-template-columns: 1fr;
    }
  }

  @media (width <= 700px) {
    .inventory-settings-tabs :deep(> .el-tabs__header) {
      padding: 0 12px;
    }

    .inventory-settings-tabs :deep(> .el-tabs__header .el-tabs__nav) {
      gap: 16px;
    }

    .tab-panel-body {
      padding: 18px 14px 24px;
    }

    .threshold-card,
    .save-bar {
      flex-direction: column;
      align-items: flex-start;
    }
  }
</style>
