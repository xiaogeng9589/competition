<template>
  <ElDialog
    v-model="dialogVisible"
    :title="title"
    width="960px"
    align-center
    class="inventory-operation-dialog"
    destroy-on-close
  >
    <ElScrollbar class="app-dialog-scroll" max-height="min(620px, calc(80dvh - 130px))"
      ><ElAlert :title="description" type="info" :closable="false" show-icon />

      <ElForm
        ref="formRef"
        :model="form"
        :rules="rules"
        label-position="top"
        class="operation-form"
      >
        <div class="form-grid">
          <ElFormItem v-if="operation === 'purchase'" label="供应商" prop="supplierId">
            <ElSelect v-model="form.supplierId" filterable placeholder="请选择已启用供应商">
              <ElOption
                v-for="supplier in suppliers"
                :key="supplier.id"
                :label="supplier.supplier_name"
                :value="supplier.id"
              />
            </ElSelect>
          </ElFormItem>
          <ElFormItem v-if="operation === 'outbound'" label="领用科室" prop="departmentName">
            <ElInput v-model="form.departmentName" placeholder="例如：注射室" />
          </ElFormItem>
          <ElFormItem v-if="operation === 'damage'" label="报损原因" prop="remark">
            <ElInput v-model="form.remark" placeholder="请说明报损原因" />
          </ElFormItem>
          <ElFormItem v-if="operation === 'check'" label="盘点说明">
            <ElInput v-model="form.remark" placeholder="可填写盘点范围或说明" />
          </ElFormItem>
        </div>

        <div v-if="operation === 'purchase'" class="market-matcher-bar">
          <div class="market-matcher-head">
            <span class="market-matcher-title">
              <ArtSvgIcon icon="ri:sparkling-2-line" />
              市场药品自动匹配入库
            </span>
            <span class="market-matcher-tip">
              输入通用名、商品名（如 999、芬必得、拜新同）、国药准字或 69 条码，自动带出厂家/规格/进价与说明书用法
            </span>
          </div>
          <ElSelect
            v-model="selectedMarketKey"
            filterable
            remote
            reserve-keyword
            clearable
            :remote-method="handleMarketSearch"
            :loading="marketLoading || marketEnsuring"
            placeholder="搜索市场常见药品，一键自动建档并填入入库明细…"
            popper-class="market-drug-popper"
            class="market-matcher-select"
            @focus="() => { if (!marketOptions.length) handleMarketSearch('') }"
            @change="handleMarketSelect"
          >
            <ElOption
              v-for="drug in marketOptions"
              :key="drug.catalog_key"
              :label="`${drug.display_name} ${drug.spec}`"
              :value="drug.catalog_key"
            >
              <div class="market-option-row">
                <div class="market-option-main">
                  <span class="market-option-name">{{ drug.display_name }}</span>
                  <span class="market-option-spec">{{ drug.spec }}</span>
                  <ElTag
                    size="small"
                    effect="light"
                    :type="drug.source === 'clinic' ? 'success' : 'primary'"
                  >
                    {{ drug.source === 'clinic' ? '本院已有' : '市场库·自动建档' }}
                  </ElTag>
                </div>
                <div class="market-option-sub">
                  <span>{{ drug.manufacturer }}</span>
                  <span>·</span>
                  <span>{{ drug.approval_number }}</span>
                  <span v-if="drug.default_usage">
                    · 说明书：{{ drug.default_usage }} {{ drug.default_dosage }}{{ drug.default_dosage_unit }} {{ drug.default_frequency }}
                  </span>
                  <span>· 参考进价 ¥{{ Number(drug.reference_purchase_price || 0).toFixed(2) }}</span>
                </div>
              </div>
            </ElOption>
          </ElSelect>
        </div>

        <div class="line-header">
          <div>
            <h3>单据明细</h3>
            <p>{{ lineHint }}</p>
          </div>
          <ElButton @click="addLine"><ArtSvgIcon icon="ri:add-line" />添加明细</ElButton>
        </div>

        <ElTable :data="form.lines" border class="line-table">
          <ElTableColumn :label="operation === 'check' ? '库存批次' : '库存档案'" min-width="210">
            <template #default="{ row }">
              <ElSelect
                v-if="operation === 'check'"
                v-model="row.batchId"
                filterable
                placeholder="选择待盘点批次"
                @change="applyBatch(row)"
              >
                <ElOption
                  v-for="batch in batchStocks"
                  :key="batch.batch_id"
                  :label="`${batch.item_name} / ${batch.batch_no}（账面 ${batch.available_qty}${batch.minimum_unit}）`"
                  :value="batch.batch_id"
                />
              </ElSelect>
              <ElSelect
                v-else
                v-model="row.inventoryItemId"
                filterable
                placeholder="选择药品或耗材"
                @change="applyItem(row)"
              >
                <ElOption
                  v-for="item in mergedItems"
                  :key="item.id"
                  :label="`${item.name} ${item.specification || ''}（${item.minimum_unit}）`"
                  :value="item.id"
                />
              </ElSelect>
            </template>
          </ElTableColumn>
          <ElTableColumn v-if="operation === 'purchase'" label="生产批号" width="145">
            <template #default="{ row }"><ElInput v-model="row.batchNo" /></template>
          </ElTableColumn>
          <ElTableColumn v-if="operation === 'purchase'" label="有效期至" width="155">
            <template #default="{ row }">
              <ElDatePicker v-model="row.expiryDate" type="date" value-format="YYYY-MM-DD" />
            </template>
          </ElTableColumn>
          <ElTableColumn :label="operation === 'check' ? '实盘数量' : '数量'" width="120">
            <template #default="{ row }">
              <ElInputNumber
                v-if="operation !== 'check'"
                v-model="row.quantity"
                :min="0.0001"
                :precision="4"
                :step="1"
                controls-position="right"
                @change="syncQualified(row)"
              />
              <ElInputNumber
                v-else
                v-model="row.actualQuantity"
                :min="0"
                :precision="4"
                :step="1"
                controls-position="right"
              />
            </template>
          </ElTableColumn>
          <ElTableColumn v-if="operation === 'purchase'" label="合格" width="105">
            <template #default="{ row }"
              ><ElInputNumber
                v-model="row.qualifiedQuantity"
                :min="0"
                :precision="4"
                controls-position="right"
            /></template>
          </ElTableColumn>
          <ElTableColumn v-if="operation === 'purchase'" label="冻结待处理" width="115">
            <template #default="{ row }"
              ><ElInputNumber
                v-model="row.pendingQuantity"
                :min="0"
                :precision="4"
                controls-position="right"
            /></template>
          </ElTableColumn>
          <ElTableColumn v-if="operation === 'purchase'" label="不合格" width="105">
            <template #default="{ row }"
              ><ElInputNumber
                v-model="row.unqualifiedQuantity"
                :min="0"
                :precision="4"
                controls-position="right"
            /></template>
          </ElTableColumn>
          <ElTableColumn v-if="operation === 'purchase'" label="成本/最小单位" width="130">
            <template #default="{ row }"
              ><ElInputNumber
                v-model="row.unitCost"
                :min="0"
                :precision="4"
                controls-position="right"
            /></template>
          </ElTableColumn>
          <ElTableColumn label="操作" width="70" align="center" fixed="right">
            <template #default="{ $index }">
              <ElButton
                link
                type="danger"
                :disabled="form.lines.length === 1"
                @click="removeLine($index)"
                >删除</ElButton
              >
            </template>
          </ElTableColumn>
        </ElTable>

        <ElFormItem
          v-if="!['damage', 'check'].includes(operation)"
          label="备注"
          class="remark-item"
        >
          <ElInput v-model="form.remark" type="textarea" :rows="2" placeholder="可填写补充说明" />
        </ElFormItem> </ElForm
    ></ElScrollbar>

    <template #footer>
      <ElButton :disabled="submitting" @click="dialogVisible = false">取消</ElButton>
      <ElButton :loading="submitting" @click="submit('draft')">保存草稿</ElButton>
      <ElButton type="primary" :loading="submitting" @click="submit('submitted')"
        >提交并执行</ElButton
      >
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { computed, reactive, ref, watch } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { ensureMarketDrug, searchMarketDrugs } from '@/api/inventory'
  import type {
    InventoryBatchStock,
    InventoryItem,
    InventoryOperation,
    InventoryOperationLine,
    InventoryOperationPayload,
    InventorySupplier,
    MarketDrugMatch,
    PurchasePrefillDraft
  } from '../types'

  const props = defineProps<{
    visible: boolean
    operation: Extract<InventoryOperation, 'purchase' | 'outbound' | 'damage' | 'check'>
    items: InventoryItem[]
    suppliers: InventorySupplier[]
    batchStocks: InventoryBatchStock[]
    prefill?: PurchasePrefillDraft | null
    submitting?: boolean
  }>()

  const emit = defineEmits<{
    'update:visible': [value: boolean]
    submit: [payload: InventoryOperationPayload]
    'item-created': [item: InventoryItem]
  }>()

  const extraItems = ref<InventoryItem[]>([])
  const mergedItems = computed(() => {
    const map = new Map<number, InventoryItem>()
    for (const item of props.items) map.set(item.id, item)
    for (const item of extraItems.value) map.set(item.id, item)
    return [...map.values()]
  })

  const selectedMarketKey = ref<string>()
  const marketOptions = ref<MarketDrugMatch[]>([])
  const marketLoading = ref(false)
  const marketEnsuring = ref(false)
  let marketSearchSeq = 0

  const handleMarketSearch = async (query: string) => {
    const seq = ++marketSearchSeq
    marketLoading.value = true
    try {
      const list = await searchMarketDrugs({ keyword: query.trim(), limit: 25 })
      if (seq === marketSearchSeq) marketOptions.value = list || []
    } catch {
      if (seq === marketSearchSeq) marketOptions.value = []
    } finally {
      if (seq === marketSearchSeq) marketLoading.value = false
    }
  }

  const defaultExpiryDate = () => {
    const d = new Date()
    d.setFullYear(d.getFullYear() + 2)
    return d.toISOString().slice(0, 10)
  }

  const defaultBatchNo = (itemId: number) => {
    const d = new Date()
    const ym = `${d.getFullYear()}${String(d.getMonth() + 1).padStart(2, '0')}`
    return `${ym}${String(itemId % 100).padStart(2, '0')}`
  }

  const handleMarketSelect = async (catalogKey: string) => {
    if (!catalogKey) return
    const match = marketOptions.value.find((item) => item.catalog_key === catalogKey)
    if (!match) return
    marketEnsuring.value = true
    try {
      const ensured = await ensureMarketDrug({
        catalog_key: match.catalog_key,
        medicine_id: match.medicine_id,
        approval_number: match.approval_number,
        generic_name: match.generic_name
      })
      const invItem = ensured.inventory_item
      if (!mergedItems.value.some((i) => i.id === invItem.id)) {
        extraItems.value = [...extraItems.value, invItem]
        emit('item-created', invItem)
      }
      // 优先填充首个空行，否则追加新行
      const emptyLine = form.lines.find((line) => !line.inventoryItemId)
      const target = emptyLine || createLine()
      if (!emptyLine) form.lines.push(target)
      target.inventoryItemId = invItem.id
      target.unitCost = Number(ensured.suggested_unit_cost ?? invItem.reference_cost ?? 0)
      target.batchNo = ensured.suggested_batch_no || defaultBatchNo(invItem.id)
      target.expiryDate = ensured.suggested_expiry_date || defaultExpiryDate()
      target.quantity = 10
      target.qualifiedQuantity = 10
      target.pendingQuantity = 0
      target.unqualifiedQuantity = 0
      const regimenSummary = match.default_usage
        ? `（已同步说明书用法：${match.default_usage} ${match.default_dosage}${match.default_dosage_unit} ${match.default_frequency}）`
        : ''
      ElMessage.success(
        `${ensured.created ? '已自动建档并填入' : '已匹配填入'}「${invItem.name}」${regimenSummary}`
      )
    } catch (error: any) {
      ElMessage.error(error?.message || '自动匹配建档失败，请重试')
    } finally {
      selectedMarketKey.value = undefined
      marketEnsuring.value = false
    }
  }

  const formRef = ref<FormInstance>()
  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  const createLine = (): InventoryOperationLine => ({
    inventoryItemId: undefined,
    batchId: undefined,
    batchNo: '',
    expiryDate: '',
    quantity: 1,
    qualifiedQuantity: 1,
    pendingQuantity: 0,
    unqualifiedQuantity: 0,
    actualQuantity: 0,
    unitCost: 0
  })

  const form = reactive<InventoryOperationPayload>({
    operation: 'purchase',
    status: 'draft',
    supplierId: undefined,
    departmentName: '',
    remark: '',
    lines: [createLine()]
  })

  const rules = computed<FormRules>(() => ({
    supplierId:
      props.operation === 'purchase'
        ? [{ required: true, message: '请选择供应商', trigger: 'change' }]
        : [],
    departmentName:
      props.operation === 'outbound'
        ? [{ required: true, message: '请输入领用科室', trigger: 'blur' }]
        : [],
    remark:
      props.operation === 'damage'
        ? [{ required: true, message: '请输入报损原因', trigger: 'blur' }]
        : []
  }))

  const titles = {
    purchase: '采购入库',
    outbound: '领用出库',
    damage: '库存报损',
    check: '库存盘点'
  }
  const title = computed(() => `新建${titles[props.operation]}`)
  const description = computed(
    () =>
      ({
        purchase: '直接到货验收：合格数量进入可用库存，待处理数量进入冻结库存，不合格数量不入账。',
        outbound: '提交后按近效期优先（FEFO）自动分配合格、未冻结且未过期批次。',
        damage: '金额达到 500 元或涉及特殊/追溯药品时，将进入不同人员审核。',
        check: '盘点差异必须由其他人员审核后才生成调整流水。'
      })[props.operation]
  )
  const lineHint = computed(() =>
    props.operation === 'check' ? '按批次录入实盘数量。' : '所有数量均按库存档案的最小单位填写。'
  )

  watch(
    () => props.visible,
    (visible) => {
      if (!visible) return
      form.operation = props.operation
      form.status = 'draft'
      const draft = props.operation === 'purchase' ? props.prefill : null
      form.supplierId = draft?.supplierId ?? undefined
      form.departmentName = ''
      form.remark = draft?.remark || ''
      form.lines = draft?.lines?.length
        ? draft.lines.map((line) => ({ ...line }))
        : [createLine()]
      extraItems.value = draft?.extraItems ? [...draft.extraItems] : []
      selectedMarketKey.value = undefined
      marketOptions.value = []
      requestAnimationFrame(() => formRef.value?.clearValidate())
    }
  )

  const addLine = () => form.lines.push(createLine())
  const removeLine = (index: number) => form.lines.splice(index, 1)
  const syncQualified = (line: InventoryOperationLine) => {
    if (
      props.operation === 'purchase' &&
      Number(line.pendingQuantity || 0) === 0 &&
      Number(line.unqualifiedQuantity || 0) === 0
    ) {
      line.qualifiedQuantity = Number(line.quantity || 0)
    }
  }
  const applyItem = (line: InventoryOperationLine) => {
    const item = mergedItems.value.find((entry) => entry.id === line.inventoryItemId)
    if (!item) return
    line.unitCost = Number(item.reference_cost)
    if (props.operation === 'purchase') {
      if (!line.batchNo) line.batchNo = defaultBatchNo(item.id)
      if (!line.expiryDate) line.expiryDate = defaultExpiryDate()
    }
  }
  const applyBatch = (line: InventoryOperationLine) => {
    const batch = props.batchStocks.find((entry) => entry.batch_id === line.batchId)
    if (!batch) return
    line.inventoryItemId = batch.inventory_item_id
    line.actualQuantity = Number(batch.available_qty)
  }

  const validateLines = () => {
    for (const [index, line] of form.lines.entries()) {
      if (!line.inventoryItemId || (props.operation === 'check' && !line.batchId)) {
        ElMessage.warning(`第 ${index + 1} 行尚未选择库存档案或批次`)
        return false
      }
      if (props.operation === 'purchase') {
        if (!line.batchNo || !line.expiryDate) {
          ElMessage.warning(`第 ${index + 1} 行必须填写批号和有效期`)
          return false
        }
        const accepted = line.qualifiedQuantity + line.pendingQuantity + line.unqualifiedQuantity
        if (Math.abs(accepted - line.quantity) > 0.0001) {
          ElMessage.warning(`第 ${index + 1} 行验收数量之和必须等于到货数量`)
          return false
        }
      }
    }
    return true
  }

  const submit = async (status: 'draft' | 'submitted') => {
    const valid = await formRef.value?.validate().catch(() => false)
    if (!valid || !validateLines()) return
    emit('submit', {
      ...form,
      status,
      lines: form.lines.map((line) => ({ ...line }))
    })
  }
</script>

<style scoped lang="scss">
  .operation-form {
    margin-top: 16px;
  }
  .form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 16px;
  }
  .form-grid :deep(.el-select) {
    width: 100%;
  }
  .line-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin: 6px 0 10px;
  }
  .line-header h3,
  .line-header p {
    margin: 0;
  }
  .line-header h3 {
    font-size: 15px;
  }
  .line-header p {
    margin-top: 4px;
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }
  .line-table {
    border-radius: 8px;
    overflow: hidden;
  }
  .line-table :deep(.el-table__body-wrapper .el-scrollbar__view) {
    padding-bottom: 14px;
  }
  .line-table :deep(.el-scrollbar__bar.is-horizontal) {
    bottom: 3px;
  }
  .line-table :deep(.el-select),
  .line-table :deep(.el-date-editor) {
    width: 100%;
  }
  .line-table :deep(.el-input-number) {
    width: 92px;
  }
  .remark-item {
    margin-top: 16px;
  }
  .market-matcher-bar {
    margin: 6px 0 14px;
    padding: 12px 14px;
    border-radius: 10px;
    border: 1px solid var(--el-color-primary-light-7);
    background: var(--el-color-primary-light-9);
  }
  .market-matcher-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
  }
  .market-matcher-title {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 13px;
    font-weight: 600;
    color: var(--el-color-primary);
  }
  .market-matcher-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
  .market-matcher-select {
    width: 100%;
  }
  :global(.market-drug-popper .el-select-dropdown__item) {
    height: auto;
    line-height: 1.45;
    padding: 8px 12px;
  }
  .market-option-row {
    display: flex;
    flex-direction: column;
    gap: 3px;
  }
  .market-option-main {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .market-option-name {
    font-weight: 600;
    color: var(--el-text-color-primary);
  }
  .market-option-spec {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
  .market-option-sub {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
  @media (max-width: 720px) {
    .form-grid {
      grid-template-columns: 1fr;
    }
    .line-header {
      align-items: stretch;
      flex-direction: column;
    }
  }
</style>
