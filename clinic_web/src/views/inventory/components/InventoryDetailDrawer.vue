<template>
  <ElDrawer
    v-model="visible"
    :title="`编码：${detail?.item.item_code || ''}`"
    size="min(1200px, 96vw)"
    class="inventory-detail-drawer"
    destroy-on-close
  >
    <ElScrollbar height="100%" view-style="height: 100%"
      ><ElTabs v-model="activeTab" class="detail-tabs" @tab-change="loadTab">
        <ElTabPane label="库存详情" name="detail">
          <ElForm
            v-loading="loading"
            :model="form"
            label-position="top"
            :disabled="!canEdit"
            class="detail-form"
          >
            <div class="detail-main">
              <section class="detail-section">
                <h3>基础信息</h3>
                <div class="field-grid">
                  <ElFormItem label="通用名"
                    ><ElInput v-model="form.generic_name" maxlength="100"
                  /></ElFormItem>
                  <ElFormItem label="药品类型"
                    ><ElSelect v-if="isDrug" v-model="form.type"
                      ><ElOption
                        v-for="type in ['西药', '中成药', '中药饮片', '中药颗粒', '其他']"
                        :key="type"
                        :label="type"
                        :value="type" /></ElSelect
                    ><ElInput v-else model-value="医疗耗材" readonly
                  /></ElFormItem>
                  <ElFormItem label="生产厂家"
                    ><ElInput v-model="form.manufacturer" maxlength="100"
                  /></ElFormItem>
                  <ElFormItem label="品牌名"
                    ><ElInput :model-value="medicineText('trade_name')" readonly
                  /></ElFormItem>
                  <ElFormItem label="国药准字"
                    ><ElInput :model-value="medicineText('approval_number')" readonly
                  /></ElFormItem>
                  <ElFormItem label="条形码"
                    ><ElInput :model-value="medicineText('barcode')" readonly
                  /></ElFormItem>
                  <ElFormItem label="商品名" required
                    ><ElInput v-model="form.name" maxlength="100"
                  /></ElFormItem>
                  <ElFormItem label="追溯码标识码"
                    ><ElInput :model-value="medicineText('trace_code_prefix')" readonly
                  /></ElFormItem>
                  <ElFormItem label="档案编码"
                    ><ElInput :model-value="detail?.item.item_code" readonly
                  /></ElFormItem>
                </div>
              </section>
              <section class="detail-section">
                <h3>包装规格</h3>
                <div class="field-grid">
                  <ElFormItem label="规格"
                    ><ElInput v-model="form.specification" maxlength="50"
                  /></ElFormItem>
                  <ElFormItem label="最小包装数量 / 单位"
                    ><div class="paired-fields"
                      ><ElInput :model-value="drugText('min_pack_qty') || '1'" readonly /><ElInput
                        :model-value="drugText('min_pack_unit') || detail?.item.minimum_unit"
                        readonly /></div
                  ></ElFormItem>
                  <ElFormItem label="包装单位"
                    ><ElInput :model-value="drugText('unit') || detail?.item.minimum_unit" readonly
                  /></ElFormItem>
                </div>
              </section>
              <section v-if="isDrug" class="detail-section">
                <h3>拓展信息</h3>
                <div class="field-grid">
                  <ElFormItem label="处方药 / OTC"
                    ><ElInput :model-value="medicineText('prescription_type')" readonly
                  /></ElFormItem>
                  <ElFormItem label="剂型"
                    ><ElInput :model-value="medicineText('dosage_form')" readonly
                  /></ElFormItem>
                  <ElFormItem label="精麻毒放 / 特殊药品"
                    ><ElInput
                      :model-value="
                        medicineText('controlled_drug') || drugText('special_drug_type')
                      "
                      readonly
                  /></ElFormItem>
                  <ElFormItem label="抗菌药物 DDD 值"
                    ><ElInput :model-value="medicineText('ddd_value')" readonly
                  /></ElFormItem>
                  <ElFormItem label="储存条件"
                    ><ElInput v-model="form.storage_condition" maxlength="50"
                  /></ElFormItem>
                </div>
              </section>
            </div>
            <aside class="detail-sales">
              <section v-if="isDrug" class="detail-section">
                <div class="sales-heading"
                  ><h3>销售信息</h3><ElCheckbox v-model="form.allow_split_sale">拆零</ElCheckbox
                  ><span>固定售价</span></div
                >
                <div class="price-grid">
                  <ElFormItem label="零售价" required
                    ><div class="paired-fields"
                      ><ElInputNumber
                        v-model="form.sell_price"
                        :min="0"
                        :precision="2"
                        :controls="false" /><span>/</span
                      ><ElInput :model-value="drugText('unit')" readonly /></div
                  ></ElFormItem>
                  <ElFormItem v-if="form.allow_split_sale" label="拆零售价" required
                    ><div class="paired-fields"
                      ><ElInputNumber
                        v-model="form.split_price"
                        :min="0"
                        :precision="4"
                        :controls="false" /><span>/</span
                      ><ElInput
                        :model-value="drugText('min_pack_unit') || detail?.item.minimum_unit"
                        readonly /></div
                  ></ElFormItem>
                </div>
              </section>
              <section v-if="isDrug" class="detail-section"
                ><h3>医保信息</h3
                ><ElFormItem label="医保对码"
                  ><ElInput v-model="form.medicare_code" maxlength="50" /></ElFormItem
              ></section>
              <section v-if="!isDrug" class="detail-section"
                ><h3>库存信息</h3
                ><ElFormItem label="最小计量单位"
                  ><ElInput :model-value="detail?.item.minimum_unit" readonly /></ElFormItem
              ></section>
            </aside>
          </ElForm>
        </ElTabPane>
        <ElTabPane label="用药信息" name="medication">
          <section class="tab-section"
            ><ElDescriptions v-if="isDrug" :column="2" border>
              <ElDescriptionsItem label="通用名">{{
                form.generic_name || form.name
              }}</ElDescriptionsItem>
              <ElDescriptionsItem label="剂型">{{
                medicineText('dosage_form') || '--'
              }}</ElDescriptionsItem>
              <ElDescriptionsItem label="处方药 / OTC">{{
                medicineText('prescription_type') || '--'
              }}</ElDescriptionsItem>
              <ElDescriptionsItem label="储存条件">{{
                form.storage_condition || '--'
              }}</ElDescriptionsItem>
              <ElDescriptionsItem label="说明" :span="2">{{
                medicineText('remarks') || '--'
              }}</ElDescriptionsItem> </ElDescriptions
            ><ElEmpty v-else description="耗材无用药信息"
          /></section>
        </ElTabPane>
        <ElTabPane label="批次信息" name="batches">
          <section class="tab-section"
            ><ElTable v-loading="tabLoading" :data="batches.list" border empty-text="暂无批次信息">
              <ElTableColumn prop="batch_no" label="批号" min-width="180" /><ElTableColumn
                prop="expiry_date"
                label="有效期"
                width="140"
              />
              <ElTableColumn prop="available_qty" label="账面库存" /><ElTableColumn
                prop="reserved_qty"
                label="预占库存"
              /><ElTableColumn prop="frozen_qty" label="冻结库存" /> </ElTable
            ><ElPagination
              v-model:current-page="batches.page"
              :page-size="batches.size"
              :total="batches.total"
              layout="total, prev, pager, next"
              @current-change="loadTab"
          /></section>
        </ElTabPane>
        <ElTabPane label="变动记录" name="movements">
          <section class="tab-section"
            ><ElTable
              v-loading="tabLoading"
              :data="movements.list"
              border
              empty-text="暂无变动记录"
            >
              <ElTableColumn prop="occurred_at" label="发生时间" width="180" /><ElTableColumn
                label="变动原因"
                width="110"
                ><template #default="{ row }">{{
                  movementLabel(row.movement_type)
                }}</template></ElTableColumn
              >
              <ElTableColumn prop="batch_no" label="批号" min-width="150" /><ElTableColumn
                prop="document_no"
                label="业务单号"
                min-width="180"
              />
              <ElTableColumn prop="quantity_delta" label="库存变化" width="110" /><ElTableColumn
                prop="reserved_delta"
                label="预占变化"
                width="110"
              /> </ElTable
            ><ElPagination
              v-model:current-page="movements.page"
              :page-size="movements.size"
              :total="movements.total"
              layout="total, prev, pager, next"
              @current-change="loadTab"
          /></section>
        </ElTabPane>
        <ElTabPane label="库存预警设置" name="warning">
          <section class="tab-section"
            ><ElForm label-position="top" :disabled="!canEdit" class="warning-form"
              ><ElFormItem label="库存预警数量"
                ><div class="paired-fields"
                  ><ElInputNumber v-model="form.warning_quantity" :min="0" :precision="4" />{{
                    detail?.item.minimum_unit
                  }}</div
                ></ElFormItem
              ></ElForm
            ></section
          >
        </ElTabPane>
      </ElTabs>
      <ElAlert
        v-if="errorMessage"
        :title="errorMessage"
        type="error"
        show-icon
        :closable="false"
        class="detail-error"
    /></ElScrollbar>
    <template #footer
      ><div class="detail-footer">
        <ElButton
          v-if="canEdit && detail"
          :type="detail.item.enabled ? 'danger' : 'success'"
          plain
          :loading="saving"
          @click="toggleEnabled"
          >{{ detail.item.enabled ? '停用' : '启用' }}</ElButton
        >
        <div class="footer-actions"
          ><ElButton @click="visible = false">取消</ElButton
          ><ElButton
            v-if="canEdit"
            type="primary"
            :loading="saving"
            :disabled="loading || !detail"
            @click="save"
            >保存</ElButton
          ></div
        >
      </div></template
    >
  </ElDrawer>
</template>

<script setup lang="ts">
  import { computed, reactive, ref, watch } from 'vue'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import {
    fetchInventoryItemDetail,
    updateInventoryItemDetail,
    fetchInventoryBatchStocks,
    fetchInventoryMovements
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
    sell_price: 0,
    allow_split_sale: false,
    split_price: 0,
    medicare_code: '',
    storage_condition: '',
    warning_quantity: 0
  })
  const page = <T,>(): PageResult<T> => ({ list: [], page: 1, size: 20, total: 0 })
  const batches = reactive(page<InventoryBatchStock>())
  const movements = reactive(page<InventoryMovement>())
  const isDrug = computed(() => detail.value?.item.item_type === 'drug')
  const medicineText = (field: string) => String(detail.value?.medicine?.[field] ?? '')
  const drugText = (field: string) => String(detail.value?.drug?.[field] ?? '')
  const captureError = (error: unknown) => {
    errorMessage.value = error instanceof Error ? error.message : '库存详情加载失败，请重试'
  }
  let requestVersion = 0
  watch(
    () => [visible.value, props.itemId] as const,
    async ([open, id]) => {
      const version = ++requestVersion
      if (!open || !id) return
      activeTab.value = 'detail'
      detail.value = null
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
          type: data.drug?.type || '西药',
          sell_price: Number(data.drug?.sell_price || 0),
          allow_split_sale: Boolean(Number(data.drug?.allow_split_sale || 0)),
          split_price: Number(data.drug?.split_price || 0),
          medicare_code: data.drug?.medicare_code || '',
          storage_condition: data.drug?.storage_condition || '',
          warning_quantity: Number(data.item.warning_quantity)
        })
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
          sell_price: form.sell_price,
          allow_split_sale: form.allow_split_sale,
          split_price: form.allow_split_sale ? form.split_price : null,
          medicare_code: form.medicare_code || null,
          storage_condition: form.storage_condition || null
        })
      await updateInventoryItemDetail(props.itemId, data)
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
  :global(.inventory-detail-drawer .el-drawer__header) {
    padding: 16px 20px;
    margin: 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  :global(.inventory-detail-drawer .el-drawer__title) {
    font-size: 14px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }
  :global(.inventory-detail-drawer .el-drawer__body) {
    padding: 0;
  }
  :global(.inventory-detail-drawer .el-drawer__footer) {
    padding: 12px 16px;
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .detail-tabs :deep(> .el-tabs__header) {
    padding: 0 20px;
    margin: 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .detail-tabs :deep(> .el-tabs__header .el-tabs__nav-wrap::after) {
    display: none;
  }
  .detail-tabs :deep(.el-tabs__item) {
    height: 46px;
    font-size: 14px;
    color: var(--el-text-color-secondary);
  }
  .detail-tabs :deep(.el-tabs__item.is-active) {
    color: var(--el-text-color-primary);
    font-weight: 600;
  }
  .detail-form {
    display: grid;
    grid-template-columns: minmax(0, 1.6fr) minmax(300px, 1fr);
  }
  .detail-main {
    padding: 20px 24px;
  }
  .detail-sales {
    padding: 20px 24px;
    border-left: 1px solid var(--el-border-color-lighter);
  }
  .detail-section + .detail-section {
    padding-top: 20px;
    margin-top: 4px;
    border-top: 1px solid var(--el-border-color-lighter);
  }
  h3 {
    margin: 0 0 16px;
    font-size: 14px;
    font-weight: 600;
  }
  .field-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0 16px;
  }
  .detail-form :deep(.el-form-item__label) {
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }
  .detail-form :deep(.el-select) {
    width: 100%;
  }
  .paired-fields {
    display: flex;
    align-items: center;
    gap: 6px;
    width: 100%;
  }
  .paired-fields > .el-input,
  .paired-fields > .el-input-number {
    flex: 1;
    min-width: 0;
    width: 0;
  }
  .sales-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
  }
  .sales-heading h3 {
    margin: 0;
  }
  .sales-heading > span {
    margin-left: auto;
    font-size: 13px;
  }
  .price-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }
  .tab-section {
    padding: 24px;
  }
  .warning-form {
    max-width: 280px;
  }
  .warning-form .el-input-number {
    flex: none;
    width: 160px;
  }
  .el-pagination {
    justify-content: flex-end;
    margin-top: 16px;
  }
  .detail-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .footer-actions {
    display: flex;
    gap: 8px;
    margin-left: auto;
  }
  .detail-error {
    margin: 16px 20px;
    width: auto;
  }
  @media (width <= 900px) {
    .detail-form {
      grid-template-columns: 1fr;
    }
    .detail-sales {
      border-left: 0;
    }
    .field-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  @media (width <= 550px) {
    .field-grid,
    .price-grid {
      grid-template-columns: 1fr;
    }
    .detail-main,
    .detail-sales,
    .tab-section {
      padding: 16px;
    }
  }
</style>
