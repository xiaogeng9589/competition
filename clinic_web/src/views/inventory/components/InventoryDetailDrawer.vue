<template>
  <ElDrawer
    v-model="visible"
    size="min(960px, 92%)"
    class="inventory-detail-drawer"
    destroy-on-close
    :before-close="handleBeforeClose"
  >
    <template #header>
      <div class="drawer-header">
        <div class="drawer-header-main">
          <span class="drawer-header-icon">
            <ArtSvgIcon :icon="isDrug ? 'ri:capsule-line' : 'ri:box-3-line'" />
          </span>
          <div class="drawer-header-text">
            <div class="drawer-title-row">
              <strong class="drawer-title">{{ detail?.item.name || '药品详情' }}</strong>
              <ElTag v-if="detail" size="small" effect="plain" type="primary">
                {{ isDrug ? form.type || '药品' : '医疗耗材' }}
              </ElTag>
              <ElTag
                v-if="detail"
                size="small"
                effect="light"
                :type="detail.item.enabled ? 'success' : 'info'"
              >
                {{ detail.item.enabled ? '启用中' : '已停用' }}
              </ElTag>
            </div>
            <span class="drawer-subtitle">编码：{{ detail?.item.item_code || '—' }}</span>
          </div>
        </div>
      </div>
    </template>

    <div class="drawer-shell">
      <ElTabs v-model="activeTab" class="detail-tabs" @tab-change="loadTab">
        <ElTabPane label="库存详情" name="detail" />
        <ElTabPane label="用药信息" name="medication" />
        <ElTabPane label="批次信息" name="batches" />
        <ElTabPane label="变动记录" name="movements" />
        <ElTabPane label="库存预警设置" name="warning" />
      </ElTabs>

      <ElScrollbar class="drawer-scroll app-scrollbar">
        <ElAlert
          v-if="errorMessage"
          :title="errorMessage"
          type="error"
          show-icon
          :closable="false"
          class="detail-error"
        />

        <!-- Tab 1: 库存详情 -->
        <ElForm
          v-if="activeTab === 'detail'"
          v-loading="loading"
          :model="form"
          label-position="top"
          :disabled="!canEdit"
          class="detail-form"
        >
          <div class="detail-main">
            <section class="detail-card">
              <header class="card-heading">
                <ArtSvgIcon icon="ri:information-line" class="card-heading-icon" />
                <h3>基础信息</h3>
                <span class="card-heading-tip">灰底字段为系统档案只读项</span>
              </header>
              <div class="field-grid">
                <ElFormItem label="商品名" required>
                  <ElInput v-model="form.name" maxlength="100" placeholder="请输入商品名" />
                </ElFormItem>
                <ElFormItem label="通用名">
                  <ElInput v-model="form.generic_name" maxlength="100" placeholder="请输入通用名" />
                </ElFormItem>
                <ElFormItem label="药品类型">
                  <ElSelect v-if="isDrug" v-model="form.type">
                    <ElOption
                      v-for="type in drugTypeOptions"
                      :key="type"
                      :label="type"
                      :value="type"
                    />
                  </ElSelect>
                  <ElInput v-else model-value="医疗耗材" readonly class="is-readonly-field" />
                </ElFormItem>
                <ElFormItem label="生产厂家">
                  <ElInput
                    v-model="form.manufacturer"
                    maxlength="100"
                    placeholder="请输入生产厂家"
                  />
                </ElFormItem>
                <ElFormItem label="档案编码">
                  <ElInput
                    :model-value="detail?.item.item_code || '—'"
                    readonly
                    class="is-readonly-field"
                  />
                </ElFormItem>
                <ElFormItem label="国药准字">
                  <ElInput
                    :model-value="medicineText('approval_number') || '—'"
                    readonly
                    class="is-readonly-field"
                  />
                </ElFormItem>
                <ElFormItem label="品牌名">
                  <ElInput
                    :model-value="medicineText('trade_name') || '—'"
                    readonly
                    class="is-readonly-field"
                  />
                </ElFormItem>
                <ElFormItem label="条形码">
                  <ElInput
                    :model-value="medicineText('barcode') || '—'"
                    readonly
                    class="is-readonly-field"
                  />
                </ElFormItem>
                <ElFormItem label="追溯码标识码">
                  <ElInput
                    :model-value="medicineText('trace_code_prefix') || '—'"
                    readonly
                    class="is-readonly-field"
                  />
                </ElFormItem>
              </div>
            </section>

            <section class="detail-card">
              <header class="card-heading">
                <ArtSvgIcon icon="ri:inbox-archive-line" class="card-heading-icon" />
                <h3>包装规格</h3>
              </header>
              <div class="field-grid">
                <ElFormItem label="规格">
                  <ElInput
                    v-model="form.specification"
                    maxlength="50"
                    placeholder="如 0.25g*24粒"
                  />
                </ElFormItem>
                <ElFormItem label="包装单位">
                  <ElSelect
                    v-if="isDrug"
                    v-model="form.unit"
                    filterable
                    allow-create
                    default-first-option
                    placeholder="如 盒/瓶/袋/g"
                  >
                    <ElOption v-for="u in packUnitPresetOptions" :key="u" :label="u" :value="u" />
                  </ElSelect>
                  <ElInput
                    v-else
                    :model-value="detail?.item.minimum_unit || '—'"
                    readonly
                    class="is-readonly-field"
                  />
                </ElFormItem>
                <ElFormItem label="拆零换算数量 / 拆零单位">
                  <div v-if="isDrug" class="paired-fields">
                    <ElInputNumber
                      v-model="form.min_pack_qty"
                      :min="1"
                      :max="100000"
                      :precision="0"
                      :controls="false"
                      placeholder="数量"
                    />
                    <span class="pair-sep">/</span>
                    <ElSelect
                      v-model="form.min_pack_unit"
                      filterable
                      allow-create
                      default-first-option
                      clearable
                      placeholder="如 片/g/袋"
                    >
                      <ElOption
                        v-for="u in splitUnitPresetOptions"
                        :key="u"
                        :label="u"
                        :value="u"
                      />
                    </ElSelect>
                  </div>
                  <div v-else class="paired-fields">
                    <ElInput
                      :model-value="drugText('min_pack_qty') || '1'"
                      readonly
                      class="is-readonly-field"
                    />
                    <span class="pair-sep">/</span>
                    <ElInput
                      :model-value="drugText('min_pack_unit') || detail?.item.minimum_unit || '—'"
                      readonly
                      class="is-readonly-field"
                    />
                  </div>
                </ElFormItem>
              </div>
              <p v-if="isDrug && splitConversionHint" class="pack-conversion-hint">
                <ArtSvgIcon icon="ri:exchange-line" />
                <span>{{ splitConversionHint }}</span>
              </p>
            </section>

            <section v-if="isDrug" class="detail-card">
              <header class="card-heading">
                <ArtSvgIcon icon="ri:shield-check-line" class="card-heading-icon" />
                <h3>拓展信息</h3>
              </header>
              <div class="field-grid">
                <ElFormItem label="储存条件">
                  <ElInput
                    v-model="form.storage_condition"
                    maxlength="50"
                    placeholder="如 阴凉干燥处密封保存"
                  />
                </ElFormItem>
                <ElFormItem label="处方药 / OTC">
                  <ElInput
                    :model-value="medicineText('prescription_type') || '—'"
                    readonly
                    class="is-readonly-field"
                  />
                </ElFormItem>
                <ElFormItem label="剂型">
                  <ElInput
                    :model-value="medicineText('dosage_form') || '—'"
                    readonly
                    class="is-readonly-field"
                  />
                </ElFormItem>
                <ElFormItem label="精麻毒放 / 特殊药品">
                  <ElInput
                    :model-value="
                      medicineText('controlled_drug') || drugText('special_drug_type') || '—'
                    "
                    readonly
                    class="is-readonly-field"
                  />
                </ElFormItem>
                <ElFormItem label="抗菌药物 DDD 值">
                  <ElInput
                    :model-value="medicineText('ddd_value') || '—'"
                    readonly
                    class="is-readonly-field"
                  />
                </ElFormItem>
              </div>
            </section>
          </div>

          <aside class="detail-side">
            <section v-if="isDrug" class="detail-card">
              <header class="card-heading">
                <ArtSvgIcon icon="ri:price-tag-3-line" class="card-heading-icon" />
                <h3>销售与定价</h3>
                <div class="sales-toggle">
                  <ElCheckbox v-model="form.allow_split_sale">允许拆零</ElCheckbox>
                  <span class="price-mode-pill">固定售价</span>
                </div>
              </header>
              <div class="price-grid">
                <ElFormItem label="零售价" required>
                  <div class="circle-stepper" :class="{ 'is-disabled': !canEdit }">
                    <button
                      type="button"
                      class="stepper-btn"
                      :disabled="!canEdit || (form.sell_price || 0) <= 0"
                      aria-label="减少零售价"
                      @click="stepNumber('sell_price', -1, 2)"
                    >
                      <ArtSvgIcon icon="ri:subtract-line" />
                    </button>
                    <ElInputNumber
                      v-model="form.sell_price"
                      :min="0"
                      :precision="2"
                      :controls="false"
                      class="stepper-input"
                    />
                    <button
                      type="button"
                      class="stepper-btn is-plus"
                      :disabled="!canEdit"
                      aria-label="增加零售价"
                      @click="stepNumber('sell_price', 1, 2)"
                    >
                      <ArtSvgIcon icon="ri:add-line" />
                    </button>
                    <span class="stepper-unit">
                      {{ form.unit || drugText('unit') || detail?.item.minimum_unit || '单位' }}
                    </span>
                  </div>
                </ElFormItem>

                <ElFormItem v-if="form.allow_split_sale" required class="split-price-form-item">
                  <template #label>
                    <div class="split-price-label-row">
                      <span>拆零售价</span>
                      <button
                        v-if="canEdit && form.sell_price > 0 && form.min_pack_qty > 1"
                        type="button"
                        class="calc-split-btn"
                        @click="calcSuggestedSplitPrice"
                      >
                        按换算自动算价
                      </button>
                    </div>
                  </template>
                  <div class="circle-stepper" :class="{ 'is-disabled': !canEdit }">
                    <button
                      type="button"
                      class="stepper-btn"
                      :disabled="!canEdit || (form.split_price || 0) <= 0"
                      aria-label="减少拆零售价"
                      @click="stepNumber('split_price', -1, 4)"
                    >
                      <ArtSvgIcon icon="ri:subtract-line" />
                    </button>
                    <ElInputNumber
                      v-model="form.split_price"
                      :min="0"
                      :precision="4"
                      :controls="false"
                      class="stepper-input"
                    />
                    <button
                      type="button"
                      class="stepper-btn is-plus"
                      :disabled="!canEdit"
                      aria-label="增加拆零售价"
                      @click="stepNumber('split_price', 1, 4)"
                    >
                      <ArtSvgIcon icon="ri:add-line" />
                    </button>
                    <span class="stepper-unit">
                      {{
                        form.min_pack_unit ||
                        drugText('min_pack_unit') ||
                        detail?.item.minimum_unit ||
                        '单位'
                      }}
                    </span>
                  </div>
                  <p v-if="splitUnitInvalid" class="split-unit-warning">
                    拆零单位需填写且与包装单位不同，处方才可切换拆零单位
                  </p>
                </ElFormItem>
              </div>
            </section>

            <section v-if="isDrug" class="detail-card">
              <header class="card-heading">
                <ArtSvgIcon icon="ri:hospital-line" class="card-heading-icon" />
                <h3>医保信息</h3>
              </header>
              <ElFormItem label="医保对码" class="mb-0">
                <ElInput v-model="form.medicare_code" maxlength="50" placeholder="请输入医保对码" />
              </ElFormItem>
            </section>

            <section class="detail-card">
              <header class="card-heading">
                <ArtSvgIcon icon="ri:alarm-warning-line" class="card-heading-icon" />
                <h3>库存预警与成本</h3>
              </header>
              <ElFormItem label="低库存预警阈值">
                <div class="circle-stepper" :class="{ 'is-disabled': !canEdit }">
                  <button
                    type="button"
                    class="stepper-btn"
                    :disabled="!canEdit || (form.warning_quantity || 0) <= 0"
                    aria-label="减少预警数量"
                    @click="stepWarning(-1)"
                  >
                    <ArtSvgIcon icon="ri:subtract-line" />
                  </button>
                  <ElInputNumber
                    v-model="form.warning_quantity"
                    :min="0"
                    :precision="2"
                    :controls="false"
                    class="stepper-input"
                  />
                  <button
                    type="button"
                    class="stepper-btn is-plus"
                    :disabled="!canEdit"
                    aria-label="增加预警数量"
                    @click="stepWarning(1)"
                  >
                    <ArtSvgIcon icon="ri:add-line" />
                  </button>
                  <span class="stepper-unit">{{ detail?.item.minimum_unit || '单位' }}</span>
                </div>
              </ElFormItem>
              <div class="meta-summary">
                <div class="meta-summary-item">
                  <span>参考进价</span>
                  <strong>¥{{ Number(detail?.item.reference_cost || 0).toFixed(2) }}</strong>
                </div>
                <div class="meta-summary-item">
                  <span>最小计量单位</span>
                  <strong>{{ detail?.item.minimum_unit || '—' }}</strong>
                </div>
              </div>
            </section>
          </aside>
        </ElForm>

        <!-- Tab 2: 用药信息 -->
        <section v-else-if="activeTab === 'medication'" class="tab-section">
          <template v-if="isDrug">
            <div class="detail-card">
              <header class="card-heading">
                <ArtSvgIcon icon="ri:capsule-line" class="card-heading-icon" />
                <h3>说明书默认用法（门诊开方自动带出）</h3>
                <ElButton
                  v-if="canEdit"
                  size="small"
                  type="primary"
                  plain
                  :loading="matchingRegimen"
                  style="margin-left: auto"
                  @click="autoMatchRegimen"
                >
                  <ArtSvgIcon icon="ri:sparkling-2-line" />
                  自动匹配市场说明书
                </ElButton>
              </header>
              <ElForm label-position="top" :disabled="!canEdit" class="detail-form">
                <div class="field-grid">
                  <ElFormItem label="默认用法">
                    <ElSelect
                      v-model="form.usage"
                      filterable
                      allow-create
                      clearable
                      placeholder="如 口服 / 冲服 / 外用 / 静脉滴注"
                    >
                      <ElOption
                        v-for="opt in usagePresetOptions"
                        :key="opt"
                        :label="opt"
                        :value="opt"
                      />
                    </ElSelect>
                  </ElFormItem>
                  <ElFormItem label="默认单次剂量 / 单位">
                    <div class="paired-fields">
                      <ElInput v-model="form.dosage" maxlength="30" placeholder="如 1 / 10" />
                      <span class="pair-sep">/</span>
                      <ElSelect
                        v-model="form.dosage_unit"
                        filterable
                        allow-create
                        clearable
                        placeholder="单位"
                      >
                        <ElOption
                          v-for="u in dosageUnitPresetOptions"
                          :key="u"
                          :label="u"
                          :value="u"
                        />
                      </ElSelect>
                    </div>
                  </ElFormItem>
                  <ElFormItem label="默认频次">
                    <ElSelect
                      v-model="form.frequency"
                      filterable
                      allow-create
                      clearable
                      placeholder="如 每日三次 / 每日一次"
                    >
                      <ElOption
                        v-for="freq in frequencyPresetOptions"
                        :key="freq"
                        :label="freq"
                        :value="freq"
                      />
                    </ElSelect>
                  </ElFormItem>
                  <ElFormItem label="默认疗程（天）">
                    <ElInputNumber
                      v-model="form.default_days"
                      :min="1"
                      :max="365"
                      :precision="0"
                      style="width: 100%"
                      placeholder="默认天数"
                    />
                  </ElFormItem>
                </div>
                <ElFormItem label="默认用药提示 / 特殊煎法（备注）" class="mb-0">
                  <ElInput
                    v-model="form.remark"
                    maxlength="200"
                    placeholder="如 随餐服用 / 温开水冲服 / 后下"
                  />
                </ElFormItem>
              </ElForm>
            </div>

            <div class="detail-card" style="margin-top: 14px">
              <header class="card-heading">
                <ArtSvgIcon icon="ri:medicine-bottle-line" class="card-heading-icon" />
                <h3>档案参考信息</h3>
              </header>
              <ElDescriptions :column="descriptionColumns" border class="medication-descriptions">
                <ElDescriptionsItem label="通用名">
                  {{ form.generic_name || form.name || '--' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="剂型">
                  {{ medicineText('dosage_form') || '--' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="处方药 / OTC">
                  {{ medicineText('prescription_type') || '--' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="储存条件">
                  {{ form.storage_condition || '--' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="档案说明" :span="descriptionColumns">
                  {{ medicineText('remarks') || '--' }}
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>
          </template>
          <ElEmpty v-else description="耗材无用药信息" />
        </section>

        <!-- Tab 3: 批次信息 -->
        <section v-else-if="activeTab === 'batches'" class="tab-section">
          <div class="detail-card">
            <ElTable v-loading="tabLoading" :data="batches.list" empty-text="暂无批次信息">
              <ElTableColumn prop="batch_no" label="批号" min-width="170" />
              <ElTableColumn prop="expiry_date" label="有效期" width="130" />
              <ElTableColumn prop="available_qty" label="账面库存" align="right" min-width="96" />
              <ElTableColumn prop="reserved_qty" label="预占库存" align="right" min-width="96" />
              <ElTableColumn prop="frozen_qty" label="冻结库存" align="right" min-width="96" />
            </ElTable>
            <ElPagination
              v-model:current-page="batches.page"
              :page-size="batches.size"
              :total="batches.total"
              layout="total, prev, pager, next"
              small
              @current-change="loadTab"
            />
          </div>
        </section>

        <!-- Tab 4: 变动记录 -->
        <section v-else-if="activeTab === 'movements'" class="tab-section">
          <div class="detail-card">
            <ElTable v-loading="tabLoading" :data="movements.list" empty-text="暂无变动记录">
              <ElTableColumn prop="occurred_at" label="发生时间" width="170" />
              <ElTableColumn label="变动原因" width="104">
                <template #default="{ row }">
                  <ElTag size="small" effect="plain">{{ movementLabel(row.movement_type) }}</ElTag>
                </template>
              </ElTableColumn>
              <ElTableColumn prop="batch_no" label="批号" min-width="140" show-overflow-tooltip />
              <ElTableColumn
                prop="document_no"
                label="业务单号"
                min-width="160"
                show-overflow-tooltip
              />
              <ElTableColumn label="库存变化" width="104" align="right">
                <template #default="{ row }">
                  <span
                    class="delta-num"
                    :class="Number(row.quantity_delta) >= 0 ? 'is-positive' : 'is-negative'"
                  >
                    {{ formatDelta(row.quantity_delta) }}
                  </span>
                </template>
              </ElTableColumn>
              <ElTableColumn prop="reserved_delta" label="预占变化" width="96" align="right" />
            </ElTable>
            <ElPagination
              v-model:current-page="movements.page"
              :page-size="movements.size"
              :total="movements.total"
              layout="total, prev, pager, next"
              small
              @current-change="loadTab"
            />
          </div>
        </section>

        <!-- Tab 5: 库存预警设置 -->
        <section v-else-if="activeTab === 'warning'" class="tab-section">
          <div class="detail-card warning-card">
            <header class="card-heading">
              <ArtSvgIcon icon="ri:alarm-warning-line" class="card-heading-icon" />
              <h3>低库存预警阈值设置</h3>
            </header>
            <p class="warning-desc">
              当账面可售库存低于或等于该阈值时，系统将在工作台和库存列表自动标红提醒补货。
            </p>
            <ElForm label-position="top" :disabled="!canEdit" class="warning-form">
              <ElFormItem label="库存预警数量">
                <div class="circle-stepper is-large" :class="{ 'is-disabled': !canEdit }">
                  <button
                    type="button"
                    class="stepper-btn"
                    :disabled="!canEdit || (form.warning_quantity || 0) <= 0"
                    aria-label="减少预警数量"
                    @click="stepWarning(-1)"
                  >
                    <ArtSvgIcon icon="ri:subtract-line" />
                  </button>
                  <ElInputNumber
                    v-model="form.warning_quantity"
                    :min="0"
                    :precision="2"
                    :controls="false"
                    class="stepper-input"
                  />
                  <button
                    type="button"
                    class="stepper-btn is-plus"
                    :disabled="!canEdit"
                    aria-label="增加预警数量"
                    @click="stepWarning(1)"
                  >
                    <ArtSvgIcon icon="ri:add-line" />
                  </button>
                  <span class="stepper-unit">{{ detail?.item.minimum_unit || '单位' }}</span>
                </div>
              </ElFormItem>
              <div v-if="canEdit" class="quick-presets">
                <span class="presets-label">快捷设定：</span>
                <button
                  v-for="preset in [10, 20, 50, 100, 200]"
                  :key="preset"
                  type="button"
                  class="preset-chip"
                  :class="{ active: Number(form.warning_quantity) === preset }"
                  @click="form.warning_quantity = preset"
                >
                  {{ preset }}{{ detail?.item.minimum_unit || '' }}
                </button>
              </div>
            </ElForm>
          </div>
        </section>
      </ElScrollbar>
    </div>

    <template #footer>
      <div class="detail-footer">
        <ElButton
          v-if="canEdit && detail"
          class="footer-btn"
          :type="detail.item.enabled ? 'danger' : 'success'"
          plain
          :loading="saving"
          @click="toggleEnabled"
        >
          <ArtSvgIcon
            :icon="detail.item.enabled ? 'ri:forbid-line' : 'ri:checkbox-circle-line'"
            class="btn-icon"
          />
          {{ detail.item.enabled ? '停用' : '启用' }}
        </ElButton>
        <div class="footer-actions">
          <ElButton class="footer-btn" :disabled="saving" @click="requestClose">取消</ElButton>
          <ElButton
            v-if="canEdit"
            class="footer-btn"
            type="primary"
            :loading="saving"
            :disabled="loading || !detail"
            @click="save"
          >
            <ArtSvgIcon icon="ri:save-line" class="btn-icon" />
            保存
          </ElButton>
        </div>
      </div>
    </template>
  </ElDrawer>
</template>

<script setup lang="ts">
  import { computed, reactive, ref, watch } from 'vue'
  import { useWindowSize } from '@vueuse/core'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import {
    fetchInventoryItemDetail,
    updateInventoryItemDetail,
    fetchInventoryBatchStocks,
    fetchInventoryMovements,
    searchMarketDrugs
  } from '@/api/inventory'
  import type {
    InventoryItemDetail,
    InventoryDetailInput,
    InventoryBatchStock,
    InventoryMovement,
    PageResult
  } from '../types'

  const props = defineProps<{ itemId?: number; canEdit: boolean }>()
  const visible = defineModel<boolean>('visible', { required: true })
  const emit = defineEmits<{ saved: [] }>()
  const { width: viewportWidth } = useWindowSize()
  const descriptionColumns = computed(() => (viewportWidth.value <= 640 ? 1 : 2))
  const activeTab = ref('detail')
  const detail = ref<InventoryItemDetail | null>(null)
  const loading = ref(false)
  const tabLoading = ref(false)
  const saving = ref(false)
  const errorMessage = ref('')
  const form = reactive({
    name: '',
    generic_name: '',
    specification: '',
    manufacturer: '',
    type: '西药',
    unit: '',
    min_pack_qty: 1,
    min_pack_unit: '',
    sell_price: 0,
    allow_split_sale: false,
    split_price: 0,
    medicare_code: '',
    storage_condition: '',
    warning_quantity: 0,
    usage: '',
    dosage: '',
    dosage_unit: '',
    frequency: '',
    default_days: 3 as number | undefined,
    remark: ''
  })
  const packUnitPresetOptions = ['盒', '瓶', '袋', '支', '板', '包', '筒', '罐', 'g', 'ml']
  const splitUnitPresetOptions = ['片', '粒', '袋', '支', '丸', '贴', 'g', 'ml', '包', '瓶', '枚']
  const splitUnitInvalid = computed(() => {
    if (!form.allow_split_sale) return false
    const unit = form.unit.trim()
    const minUnit = form.min_pack_unit.trim()
    return !minUnit || minUnit === unit
  })
  const splitConversionHint = computed(() => {
    const unit = form.unit.trim()
    const minUnit = form.min_pack_unit.trim()
    if (!unit || !minUnit || unit === minUnit) {
      return form.allow_split_sale
        ? '请设置不同的包装单位与拆零单位（如 1 袋 = 10 g 或 1 盒 = 24 片）'
        : ''
    }
    const qty = Math.max(1, Number(form.min_pack_qty || 1))
    return form.allow_split_sale
      ? `换算：1 ${unit} = ${qty} ${minUnit}（处方可直接切换「${unit} / ${minUnit}」）`
      : `换算：1 ${unit} = ${qty} ${minUnit}（勾选右侧「允许拆零」后处方才开放单位切换）`
  })
  const calcSuggestedSplitPrice = () => {
    const qty = Math.max(1, Number(form.min_pack_qty || 1))
    if (form.sell_price > 0 && qty > 1) {
      form.split_price = Number((form.sell_price / qty).toFixed(4))
    }
  }
  watch(
    () => form.allow_split_sale,
    (enabled) => {
      if (enabled && (!form.split_price || form.split_price <= 0)) {
        calcSuggestedSplitPrice()
      }
    }
  )
  const matchingRegimen = ref(false)
  const usagePresetOptions = [
    '口服',
    '冲服',
    '含服',
    '舌下含服',
    '嚼服',
    '外用',
    '贴敷',
    '滴眼',
    '滴鼻',
    '雾化吸入',
    '静脉滴注',
    '静脉注射',
    '肌内注射',
    '皮下注射',
    '煎服'
  ]
  const frequencyPresetOptions = [
    '每日一次',
    '每日两次',
    '每日三次',
    '每日四次',
    '隔日一次',
    '每周一次',
    '睡前',
    '必要时',
    '每天1次',
    '1日2次'
  ]
  const dosageUnitPresetOptions = [
    '片',
    '粒',
    '袋',
    '支',
    '丸',
    '贴',
    'ml',
    'g',
    'mg',
    '滴',
    '喷',
    '瓶'
  ]
  const autoMatchRegimen = async () => {
    const keyword = (form.generic_name || form.name || '').trim()
    if (!keyword) return ElMessage.warning('请先填写通用名或商品名')
    matchingRegimen.value = true
    try {
      const list = await searchMarketDrugs({ keyword, limit: 5 })
      const hit = list?.find((item) => item.default_usage || item.default_dosage)
      if (!hit) {
        ElMessage.info('市场标准库暂无完全匹配项，您可手动填写并保存')
        return
      }
      form.usage = hit.default_usage || form.usage
      form.dosage = hit.default_dosage || form.dosage
      form.dosage_unit = hit.default_dosage_unit || form.dosage_unit
      form.frequency = hit.default_frequency || form.frequency
      form.default_days = hit.default_days || form.default_days || 3
      form.remark = hit.default_remark || form.remark
      ElMessage.success(`已匹配「${hit.generic_name}」说明书默认用法，点击底部保存生效`)
    } catch {
      ElMessage.error('匹配市场说明书失败')
    } finally {
      matchingRegimen.value = false
    }
  }
  const initialFormSnapshot = ref('')
  const snapshotForm = () =>
    JSON.stringify({
      name: form.name,
      generic_name: form.generic_name,
      specification: form.specification,
      manufacturer: form.manufacturer,
      type: form.type,
      unit: form.unit,
      min_pack_qty: Number(form.min_pack_qty || 1),
      min_pack_unit: form.min_pack_unit,
      sell_price: Number(form.sell_price || 0),
      allow_split_sale: Boolean(form.allow_split_sale),
      split_price: Number(form.split_price || 0),
      medicare_code: form.medicare_code,
      storage_condition: form.storage_condition,
      warning_quantity: Number(form.warning_quantity || 0),
      usage: form.usage,
      dosage: form.dosage,
      dosage_unit: form.dosage_unit,
      frequency: form.frequency,
      default_days: Number(form.default_days || 0),
      remark: form.remark
    })
  const isDirty = computed(
    () =>
      Boolean(props.canEdit && detail.value && !loading.value && initialFormSnapshot.value) &&
      snapshotForm() !== initialFormSnapshot.value
  )
  let confirmDialogOpen = false
  const handleBeforeClose = (done: () => void) => {
    if (saving.value || confirmDialogOpen) return
    if (!isDirty.value) {
      done()
      return
    }
    confirmDialogOpen = true
    ElMessageBox.confirm('当前内容已修改但尚未保存，确定要退出吗？', '未保存提醒', {
      type: 'warning',
      confirmButtonText: '放弃修改并退出',
      cancelButtonText: '继续编辑',
      distinguishCancelAndClose: true
    })
      .then(() => {
        done()
      })
      .catch(() => {
        // 留在当前抽屉继续编辑
      })
      .finally(() => {
        confirmDialogOpen = false
      })
  }
  const requestClose = () => {
    handleBeforeClose(() => {
      visible.value = false
    })
  }
  const baseDrugTypes = ['西药', '中成药', '中药', '中药饮片', '中药颗粒', '其他']
  const drugTypeOptions = computed(() =>
    form.type && !baseDrugTypes.includes(form.type) ? [form.type, ...baseDrugTypes] : baseDrugTypes
  )
  const page = <T,>(): PageResult<T> => ({ list: [], page: 1, size: 20, total: 0 })
  const batches = reactive(page<InventoryBatchStock>())
  const movements = reactive(page<InventoryMovement>())
  const isDrug = computed(() => detail.value?.item.item_type === 'drug')
  const medicineText = (field: string) => String(detail.value?.medicine?.[field] ?? '')
  const drugText = (field: string) => String(detail.value?.drug?.[field] ?? '')
  const captureError = (error: unknown) => {
    errorMessage.value = error instanceof Error ? error.message : '库存详情加载失败，请重试'
  }

  const stepNumber = (
    field: 'sell_price' | 'split_price',
    direction: 1 | -1,
    precision: number
  ) => {
    if (!props.canEdit) return
    const current = Number(form[field] || 0)
    const step = direction > 0 ? (current < 1 ? 0.05 : 1) : current <= 1 ? 0.05 : 1
    const next = Math.max(0, Number((current + direction * step).toFixed(precision)))
    form[field] = next
  }

  const stepWarning = (direction: 1 | -1) => {
    if (!props.canEdit) return
    const current = Number(form.warning_quantity || 0)
    const next = Math.max(0, Number((current + direction).toFixed(2)))
    form.warning_quantity = next
  }

  const formatDelta = (value: string | number) => {
    const num = Number(value || 0)
    return num > 0 ? `+${num}` : String(num)
  }

  let requestVersion = 0
  watch(
    () => [visible.value, props.itemId] as const,
    async ([open, id]) => {
      const version = ++requestVersion
      if (!open || !id) return
      activeTab.value = 'detail'
      detail.value = null
      initialFormSnapshot.value = ''
      Object.assign(batches, page<InventoryBatchStock>())
      Object.assign(movements, page<InventoryMovement>())
      loading.value = true
      errorMessage.value = ''
      try {
        const data = await fetchInventoryItemDetail(id)
        if (version !== requestVersion) return
        detail.value = data
        Object.assign(form, {
          name: data.item.name,
          generic_name: data.item.generic_name || '',
          specification: data.item.specification || '',
          manufacturer: data.item.manufacturer || '',
          type: String(data.drug?.type || '西药'),
          unit: String(data.drug?.unit || data.item.minimum_unit || ''),
          min_pack_qty: Math.max(1, Number(data.drug?.min_pack_qty || 1)),
          min_pack_unit: String(data.drug?.min_pack_unit || ''),
          sell_price: Number(data.drug?.sell_price || 0),
          allow_split_sale: Boolean(Number(data.drug?.allow_split_sale || 0)),
          split_price: Number(data.drug?.split_price || 0),
          medicare_code: String(data.drug?.medicare_code || ''),
          storage_condition: String(data.drug?.storage_condition || ''),
          warning_quantity: Number(data.item.warning_quantity),
          usage: String(data.drug?.usage || data.medicine?.default_usage || ''),
          dosage: String(data.drug?.dosage || data.medicine?.default_dosage || ''),
          dosage_unit: String(data.drug?.dosage_unit || data.medicine?.default_dosage_unit || ''),
          frequency: String(data.drug?.frequency || data.medicine?.default_frequency || ''),
          default_days: Number(data.drug?.default_days || data.medicine?.default_days || 3),
          remark: String(data.drug?.remark || data.medicine?.default_remark || '')
        })
        initialFormSnapshot.value = snapshotForm()
      } catch (error) {
        if (version === requestVersion) captureError(error)
      } finally {
        if (version === requestVersion) loading.value = false
      }
    }
  )

  const loadTab = async () => {
    const id = props.itemId
    const tab = activeTab.value
    const version = requestVersion
    if (!id || !['batches', 'movements'].includes(tab)) return
    tabLoading.value = true
    errorMessage.value = ''
    try {
      const data =
        tab === 'batches'
          ? await fetchInventoryBatchStocks({ item_id: id, page: batches.page, size: batches.size })
          : await fetchInventoryMovements({
              item_id: id,
              page: movements.page,
              size: movements.size
            })
      if (version === requestVersion) Object.assign(tab === 'batches' ? batches : movements, data)
    } catch (error) {
      if (version === requestVersion) captureError(error)
    } finally {
      if (version === requestVersion) tabLoading.value = false
    }
  }

  const save = async () => {
    if (!props.itemId || !detail.value) return
    if (!form.name.trim()) return ElMessage.warning('请填写商品名')
    if (isDrug.value) {
      if (!form.unit.trim()) return ElMessage.warning('请填写包装单位')
      if (splitUnitInvalid.value) {
        return ElMessage.warning('开启拆零销售时，请设置与包装单位不同的拆零单位')
      }
    }
    saving.value = true
    errorMessage.value = ''
    try {
      const data: InventoryDetailInput = {
        name: form.name.trim(),
        generic_name: form.generic_name || null,
        specification: form.specification || null,
        manufacturer: form.manufacturer || null,
        warning_quantity: form.warning_quantity
      }
      if (isDrug.value)
        Object.assign(data, {
          type: form.type,
          unit: form.unit.trim(),
          min_pack_qty: Math.max(1, Number(form.min_pack_qty || 1)),
          min_pack_unit: form.min_pack_unit.trim() || null,
          sell_price: form.sell_price,
          allow_split_sale: form.allow_split_sale,
          split_price: form.allow_split_sale ? form.split_price : null,
          medicare_code: form.medicare_code || null,
          storage_condition: form.storage_condition || null,
          usage: form.usage || null,
          dosage: form.dosage || null,
          dosage_unit: form.dosage_unit || null,
          frequency: form.frequency || null,
          default_days: form.default_days || null,
          remark: form.remark || null
        })
      await updateInventoryItemDetail(props.itemId, data)
      initialFormSnapshot.value = snapshotForm()
      ElMessage.success('保存成功')
      emit('saved')
      visible.value = false
    } catch (error) {
      captureError(error)
    } finally {
      saving.value = false
    }
  }

  const toggleEnabled = async () => {
    if (!props.itemId || !detail.value) return
    const enabled = !detail.value.item.enabled
    try {
      await ElMessageBox.confirm(
        `确认${enabled ? '启用' : '停用'}${detail.value.item.name}？`,
        '操作确认'
      )
      saving.value = true
      detail.value = await updateInventoryItemDetail(props.itemId, { enabled })
      ElMessage.success(enabled ? '已启用' : '已停用')
      emit('saved')
    } catch (error) {
      if (error !== 'cancel' && error !== 'close') captureError(error)
    } finally {
      saving.value = false
    }
  }

  const movementLabel = (type: string) =>
    ({
      opening: '期初入库',
      receipt: '采购入库',
      issue: '领用',
      damage: '报损',
      count_gain: '盘盈',
      count_loss: '盘亏',
      reserve: '预占',
      release: '释放',
      dispense: '发药',
      return: '退药'
    })[type] || type
</script>

<style scoped lang="scss">
  :global(.inventory-detail-drawer) {
    background: var(--el-bg-color);
  }

  :global(.inventory-detail-drawer .el-drawer__header) {
    padding: 14px 20px;
    margin: 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  :global(.inventory-detail-drawer .el-drawer__body) {
    display: flex;
    flex-direction: column;
    min-height: 0;
    padding: 0;
    overflow: hidden;
  }

  :global(.inventory-detail-drawer .el-drawer__footer) {
    padding: 12px 20px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .drawer-header {
    display: flex;
    align-items: center;
    min-width: 0;
  }

  .drawer-header-main {
    display: flex;
    gap: 12px;
    align-items: center;
    min-width: 0;
  }

  .drawer-header-icon {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    font-size: 18px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .drawer-header-text {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
  }

  .drawer-title-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
  }

  .drawer-title {
    font-size: 15px;
    font-weight: 600;
    line-height: 1.3;
    color: var(--el-text-color-primary);
  }

  .drawer-subtitle {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .drawer-shell {
    container-name: inventory-drawer;
    container-type: inline-size;
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
  }

  .detail-tabs {
    flex-shrink: 0;
  }

  .detail-tabs :deep(> .el-tabs__header) {
    padding: 0 20px;
    margin: 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .detail-tabs :deep(> .el-tabs__header .el-tabs__nav-wrap::after) {
    display: none;
  }

  .detail-tabs :deep(.el-tabs__content) {
    display: none;
  }

  .detail-tabs :deep(.el-tabs__item) {
    height: 44px;
    font-size: 14px;
    color: var(--el-text-color-secondary);
  }

  .detail-tabs :deep(.el-tabs__item.is-active) {
    font-weight: 600;
    color: var(--el-color-primary);
  }

  .drawer-scroll {
    flex: 1;
    min-height: 0;
  }

  .detail-form {
    display: grid;
    grid-template-columns: minmax(0, 1.55fr) minmax(300px, 0.95fr);
    gap: 16px;
    align-items: start;
    padding: 16px 20px 20px;
  }

  .detail-main,
  .detail-side {
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-width: 0;
  }

  .detail-card {
    padding: 16px;
    background: color-mix(in srgb, var(--el-fill-color-light) 68%, transparent);
    border: 1px solid var(--el-border-color-light);
    border-radius: calc(var(--custom-radius) / 2 + 4px);
    box-shadow: inset 0 1px 0 rgb(255 255 255 / 6%);
  }

  .card-heading {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
    padding-bottom: 12px;
    margin-bottom: 14px;
    border-bottom: 1px solid var(--el-border-color-extra-light);

    h3 {
      margin: 0;
      font-size: 14px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }

  .card-heading-icon {
    font-size: 15px;
    color: var(--el-color-primary);
  }

  .card-heading-tip {
    margin-left: auto;
    font-size: 11px;
    color: var(--el-text-color-placeholder);
  }

  .sales-toggle {
    display: inline-flex;
    gap: 10px;
    align-items: center;
    margin-left: auto;

    :deep(.el-checkbox) {
      height: auto;
    }
  }

  .price-mode-pill {
    padding: 2px 8px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    background: var(--el-fill-color-light);
    border-radius: 999px;
  }

  .field-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 2px 14px;
  }

  .price-grid {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  .detail-form :deep(.el-form-item) {
    margin-bottom: 14px;
  }

  .detail-form :deep(.el-form-item:last-child) {
    margin-bottom: 0;
  }

  .detail-form :deep(.el-form-item__label) {
    padding-bottom: 4px;
    font-size: 12px;
    line-height: 1.4;
    color: var(--el-text-color-secondary);
  }

  .detail-form :deep(.el-select) {
    width: 100%;
  }

  .is-readonly-field :deep(.el-input__wrapper) {
    background: var(--el-fill-color-lighter);
    box-shadow: 0 0 0 1px var(--el-border-color-extra-light) inset;
  }

  .is-readonly-field :deep(.el-input__inner) {
    color: var(--el-text-color-secondary);
  }

  .paired-fields {
    display: flex;
    gap: 6px;
    align-items: center;
    width: 100%;
  }

  .paired-fields > .el-input,
  .paired-fields > .el-input-number,
  .paired-fields > .el-select {
    flex: 1;
    width: 0;
    min-width: 0;
  }

  .pair-sep {
    flex-shrink: 0;
    font-size: 12px;
    color: var(--el-text-color-placeholder);
  }

  .pack-conversion-hint {
    display: flex;
    gap: 6px;
    align-items: center;
    padding: 6px 10px;
    margin: 10px 0 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    background: var(--el-fill-color-lighter);
    border-radius: 6px;
  }

  .split-price-form-item :deep(.el-form-item__label) {
    display: flex !important;
    align-items: center;
    width: 100%;
    padding-right: 0;
  }

  .split-price-label-row {
    display: flex;
    flex: 1;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    min-width: 0;
  }

  .calc-split-btn {
    flex-shrink: 0;
    padding: 0;
    font-size: 11.5px;
    line-height: 1.4;
    color: var(--el-color-primary);
    white-space: nowrap;
    cursor: pointer;
    background: transparent;
    border: 0;

    &:hover {
      text-decoration: underline;
    }
  }

  .split-unit-warning {
    margin: 6px 0 0;
    font-size: 11.5px;
    line-height: 1.4;
    color: var(--el-color-warning);
  }

  /* 圆形加减号步进器 */
  .circle-stepper {
    display: flex;
    gap: 8px;
    align-items: center;
    width: 100%;
    padding: 4px 10px 4px 6px;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color);
    border-radius: 999px;
    transition: border-color 0.18s ease;

    &:focus-within:not(.is-disabled) {
      border-color: var(--el-color-primary);
    }

    &.is-disabled {
      opacity: 0.7;
    }

    &.is-large {
      max-width: 300px;
      padding: 5px 12px 5px 6px;
    }
  }

  .stepper-btn {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    padding: 0;
    font-size: 15px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: var(--el-fill-color-light);
    border: 1px solid var(--el-border-color-light);
    border-radius: 50%;
    outline: none;
    transition:
      background 0.16s ease,
      border-color 0.16s ease,
      color 0.16s ease,
      transform 0.12s ease;

    &.is-plus {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 26%, transparent);
    }

    &:hover:not(:disabled) {
      color: #fff;
      background: var(--el-color-primary);
      border-color: var(--el-color-primary);
    }

    &:active:not(:disabled) {
      transform: scale(0.92);
    }

    &:focus-visible {
      box-shadow: 0 0 0 2px color-mix(in srgb, var(--el-color-primary) 35%, transparent);
    }

    &:disabled {
      cursor: not-allowed;
      opacity: 0.42;
    }
  }

  .stepper-input {
    flex: 1;
    width: 0;
    min-width: 64px;

    :deep(.el-input__wrapper) {
      min-height: 30px !important;
      padding: 0 4px;
      background: transparent;
      box-shadow: none !important;
    }

    :deep(.el-input__inner) {
      font-weight: 600;
      font-variant-numeric: tabular-nums;
      text-align: center;
    }
  }

  .stepper-unit {
    flex-shrink: 0;
    padding-left: 8px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    white-space: nowrap;
    border-left: 1px solid var(--el-border-color-lighter);
  }

  .meta-summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    padding-top: 12px;
    margin-top: 12px;
    border-top: 1px solid var(--el-border-color-extra-light);
  }

  .meta-summary-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 8px 10px;
    background: var(--el-fill-color-lighter);
    border-radius: calc(var(--custom-radius) / 2);

    span {
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }

    strong {
      font-size: 14px;
      font-weight: 600;
      font-variant-numeric: tabular-nums;
      color: var(--el-text-color-primary);
    }
  }

  .tab-section {
    padding: 16px 20px 20px;
  }

  .warning-card {
    max-width: 560px;
  }

  .warning-desc {
    margin: 0 0 16px;
    font-size: 13px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }

  .warning-form {
    max-width: 340px;
  }

  .quick-presets {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    margin-top: 12px;
  }

  .presets-label {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .preset-chip {
    padding: 5px 12px;
    font-size: 12px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color);
    border-radius: 999px;
    transition:
      border-color 0.16s ease,
      color 0.16s ease,
      background 0.16s ease;

    &:hover {
      color: var(--el-color-primary);
      border-color: var(--el-color-primary);
    }

    &.active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
      border-color: var(--el-color-primary);
    }
  }

  .delta-num {
    font-weight: 600;
    font-variant-numeric: tabular-nums;

    &.is-positive {
      color: var(--el-color-success);
    }

    &.is-negative {
      color: var(--el-color-danger);
    }
  }

  .el-pagination {
    justify-content: flex-end;
    margin-top: 14px;
  }

  .detail-footer {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
  }

  .footer-actions {
    display: flex;
    gap: 10px;
    margin-left: auto;
  }

  .footer-btn {
    min-width: 88px;
    height: 36px;
    padding: 0 16px;
    border-radius: 999px;
  }

  .btn-icon {
    margin-right: 4px;
    font-size: 14px;
  }

  .detail-error {
    width: auto;
    margin: 14px 20px 0;
  }

  /* 平板尺寸自适应（基于抽屉容器宽度） */
  @container inventory-drawer (width <= 900px) {
    .detail-form {
      grid-template-columns: 1fr;
      padding: 14px 16px 20px;
    }

    .field-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .price-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }

    .stepper-btn {
      width: 34px;
      height: 34px;
      font-size: 16px;
    }

    .tab-section {
      padding: 14px 16px 20px;
    }
  }

  @container inventory-drawer (width <= 560px) {
    .field-grid,
    .price-grid {
      grid-template-columns: 1fr;
    }

    .card-heading-tip {
      display: none;
    }
  }

  @media (width <= 1024px) {
    :global(.inventory-detail-drawer) {
      width: min(860px, 96%) !important;
    }

    .footer-btn {
      min-width: 96px;
      height: 38px;
    }
  }

  @media (width <= 768px) {
    :global(.inventory-detail-drawer) {
      width: 100% !important;
    }

    .detail-tabs :deep(> .el-tabs__header) {
      padding: 0 12px;
    }
  }
</style>
