<template>
  <ElDialog
    v-model="dialogVisible"
    :title="title"
    width="960px"
    class="inventory-operation-dialog"
    destroy-on-close
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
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
                  v-for="item in items"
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
  import type {
    InventoryBatchStock,
    InventoryItem,
    InventoryOperation,
    InventoryOperationLine,
    InventoryOperationPayload,
    InventorySupplier
  } from '../types'

  const props = defineProps<{
    visible: boolean
    operation: Extract<InventoryOperation, 'purchase' | 'outbound' | 'damage' | 'check'>
    items: InventoryItem[]
    suppliers: InventorySupplier[]
    batchStocks: InventoryBatchStock[]
    submitting?: boolean
  }>()

  const emit = defineEmits<{
    'update:visible': [value: boolean]
    submit: [payload: InventoryOperationPayload]
  }>()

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
      form.supplierId = undefined
      form.departmentName = ''
      form.remark = ''
      form.lines = [createLine()]
      requestAnimationFrame(() => formRef.value?.clearValidate())
    }
  )

  const addLine = () => form.lines.push(createLine())
  const removeLine = (index: number) => form.lines.splice(index, 1)
  const applyItem = (line: InventoryOperationLine) => {
    const item = props.items.find((entry) => entry.id === line.inventoryItemId)
    if (item) line.unitCost = Number(item.reference_cost)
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
