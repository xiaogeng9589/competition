<template>
  <ElDialog
    v-model="dialogVisible"
    title="新增药品档案"
    width="760px"
    align-center
    destroy-on-close
    class="inventory-drug-dialog"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="min(560px, calc(78dvh - 130px))">
      <div class="market-fill-bar">
        <div class="market-fill-head">
          <span class="market-fill-title">
            <ArtSvgIcon icon="ri:sparkling-2-line" />
            市场标准库快捷带入（可选）
          </span>
          <span class="market-fill-tip">输入药名、商品名、国药准字或 69 条码自动填充表单</span>
        </div>
        <ElSelect
          v-model="selectedMarketKey"
          filterable
          remote
          reserve-keyword
          clearable
          :remote-method="handleMarketSearch"
          :loading="marketLoading"
          placeholder="搜索常见药品一键填入（如 阿莫西林、999感冒灵、芬必得）"
          class="market-fill-select"
          @focus="() => { if (!marketOptions.length) handleMarketSearch('') }"
          @change="applyMarketDrug"
        >
          <ElOption
            v-for="drug in marketOptions"
            :key="drug.catalog_key"
            :label="`${drug.display_name} ${drug.spec}`"
            :value="drug.catalog_key"
          >
            <div class="market-opt">
              <span class="market-opt-name">{{ drug.display_name }}</span>
              <span class="market-opt-sub">{{ drug.spec }} · {{ drug.manufacturer }}</span>
            </div>
          </ElOption>
        </ElSelect>
      </div>

      <ElForm ref="formRef" :model="form" :rules="rules" label-position="top" class="drug-form">
        <div class="form-grid-2">
          <ElFormItem label="药品名称" prop="name">
            <ElInput v-model="form.name" placeholder="例如：阿莫西林胶囊" />
          </ElFormItem>
          <ElFormItem label="药品类型" prop="type">
            <ElSelect v-model="form.type" placeholder="请选择类型">
              <ElOption v-for="t in drugTypes" :key="t" :label="t" :value="t" />
            </ElSelect>
          </ElFormItem>
          <ElFormItem label="规格型号">
            <ElInput v-model="form.specification" placeholder="例如：0.25g*24粒" />
          </ElFormItem>
          <ElFormItem label="生产厂家">
            <ElInput v-model="form.manufacturer" placeholder="例如：珠海联邦制药" />
          </ElFormItem>
          <ElFormItem label="最小 / 包装单位" prop="minimum_unit">
            <ElSelect v-model="form.minimum_unit" filterable allow-create default-first-option>
              <ElOption v-for="u in unitOptions" :key="u" :label="u" :value="u" />
            </ElSelect>
          </ElFormItem>
          <ElFormItem label="档案编码（留空自动生成）">
            <ElInput v-model="form.item_code" placeholder="留空自动生成，如 DRUG261212XXXX" />
          </ElFormItem>
          <ElFormItem label="参考进价（元）">
            <ElInputNumber
              v-model="form.reference_cost"
              :min="0"
              :precision="2"
              controls-position="right"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="零售价格（元）">
            <ElInputNumber
              v-model="form.retail_price"
              :min="0"
              :precision="2"
              controls-position="right"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="库存预警值">
            <ElInputNumber
              v-model="form.warning_quantity"
              :min="0"
              :precision="0"
              controls-position="right"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="储藏条件">
            <ElSelect v-model="form.storage_condition" filterable allow-create default-first-option>
              <ElOption label="阴凉（≤20℃）" value="阴凉" />
              <ElOption label="常温（10-30℃）" value="常温" />
              <ElOption label="冷藏（2-8℃）" value="冷藏" />
              <ElOption label="避光密封" value="避光密封" />
            </ElSelect>
          </ElFormItem>
        </div>

        <div class="section-divider">默认用法用量（开方时自动带出，可选）</div>
        <div class="form-grid-3">
          <ElFormItem label="给药途径">
            <ElInput v-model="form.usage" placeholder="如：口服 / 外用" />
          </ElFormItem>
          <ElFormItem label="单次剂量">
            <ElInput v-model="form.dosage" placeholder="如：0.5g 或 2粒" />
          </ElFormItem>
          <ElFormItem label="用药频次">
            <ElInput v-model="form.frequency" placeholder="如：一日3次" />
          </ElFormItem>
        </div>
      </ElForm>
    </ElScrollbar>

    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton type="primary" :loading="submitting" @click="handleSubmit">保存并加入库存</ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { computed, reactive, ref, watch } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { createClinicDrugItem, searchMarketDrugs } from '@/api/inventory'
  import type { InventoryItem, MarketDrugMatch } from '../types'

  const props = defineProps<{
    visible: boolean
  }>()

  const emit = defineEmits<{
    'update:visible': [value: boolean]
    created: [item: InventoryItem]
  }>()

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  const drugTypes = ['西药', '中成药', '中药饮片', '中药颗粒']
  const unitOptions = ['盒', '瓶', '支', '袋', '板', '片', '粒', '克']

  const formRef = ref<FormInstance>()
  const submitting = ref(false)
  const selectedMarketKey = ref<string>()
  const marketOptions = ref<MarketDrugMatch[]>([])
  const marketLoading = ref(false)
  let searchSeq = 0

  const defaultForm = () => ({
    item_code: '',
    name: '',
    generic_name: '',
    type: '西药',
    specification: '',
    manufacturer: '',
    minimum_unit: '盒',
    reference_cost: 0,
    retail_price: 0,
    warning_quantity: 10,
    storage_condition: '阴凉',
    usage: '',
    dosage: '',
    dosage_unit: '',
    frequency: '',
    default_days: 3
  })

  const form = reactive(defaultForm())

  const rules: FormRules = {
    name: [{ required: true, message: '请输入药品名称', trigger: 'blur' }],
    type: [{ required: true, message: '请选择药品类型', trigger: 'change' }],
    minimum_unit: [{ required: true, message: '请输入或选择单位', trigger: 'change' }]
  }

  watch(
    () => props.visible,
    (open) => {
      if (!open) return
      Object.assign(form, defaultForm())
      selectedMarketKey.value = undefined
      requestAnimationFrame(() => formRef.value?.clearValidate())
    }
  )

  const handleMarketSearch = async (query: string) => {
    const seq = ++searchSeq
    marketLoading.value = true
    try {
      const list = await searchMarketDrugs({ keyword: query.trim(), limit: 20 })
      if (seq === searchSeq) marketOptions.value = list || []
    } catch {
      if (seq === searchSeq) marketOptions.value = []
    } finally {
      if (seq === searchSeq) marketLoading.value = false
    }
  }

  const applyMarketDrug = (catalogKey: string) => {
    if (!catalogKey) return
    const match = marketOptions.value.find((item) => item.catalog_key === catalogKey)
    if (!match) return
    form.name = match.generic_name || match.display_name
    form.generic_name = match.generic_name
    form.type = drugTypes.includes(match.type) ? match.type : '西药'
    form.specification = match.spec || ''
    form.manufacturer = match.manufacturer || ''
    form.minimum_unit = match.pack_unit || '盒'
    form.reference_cost = Number(match.reference_purchase_price || 0)
    form.retail_price = Number(match.reference_sell_price || 0)
    form.storage_condition = match.storage_condition || '阴凉'
    form.usage = match.default_usage || ''
    form.dosage = match.default_dosage || ''
    form.dosage_unit = match.default_dosage_unit || ''
    form.frequency = match.default_frequency || ''
    form.default_days = match.default_days || 3
    ElMessage.success(`已带入「${match.display_name}」标准信息，可按需微调后保存`)
  }

  const handleSubmit = async () => {
    const valid = await formRef.value?.validate().catch(() => false)
    if (!valid) return
    submitting.value = true
    try {
      const created = await createClinicDrugItem({
        item_code: form.item_code.trim() || undefined,
        name: form.name.trim(),
        generic_name: form.generic_name.trim() || form.name.trim(),
        type: form.type,
        specification: form.specification.trim() || undefined,
        manufacturer: form.manufacturer.trim() || undefined,
        minimum_unit: form.minimum_unit.trim(),
        reference_cost: Number(form.reference_cost || 0),
        retail_price: Number(form.retail_price || 0),
        warning_quantity: Number(form.warning_quantity || 0),
        storage_condition: form.storage_condition || '阴凉',
        usage: form.usage.trim() || undefined,
        dosage: form.dosage.trim() || undefined,
        dosage_unit: form.dosage_unit.trim() || undefined,
        frequency: form.frequency.trim() || undefined,
        default_days: form.default_days
      })
      ElMessage.success(`药品「${created.name}」已创建并加入库存档案`)
      emit('created', created)
      dialogVisible.value = false
    } catch (error) {
      ElMessage.error(error instanceof Error ? error.message : '药品创建失败，请重试')
    } finally {
      submitting.value = false
    }
  }
</script>

<style scoped lang="scss">
  .market-fill-bar {
    padding: 12px 14px;
    margin-bottom: 14px;
    background: color-mix(in srgb, var(--el-color-primary) 7%, transparent);
    border: 1px dashed color-mix(in srgb, var(--el-color-primary) 35%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .market-fill-head {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
  }

  .market-fill-title {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    font-size: 13px;
    font-weight: 600;
    color: var(--el-color-primary);
  }

  .market-fill-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .market-fill-select {
    width: 100%;
  }

  .market-opt {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
  }

  .market-opt-name {
    font-weight: 500;
  }

  .market-opt-sub {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .form-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 14px;
  }

  .form-grid-3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0 12px;
  }

  .section-divider {
    margin: 4px 0 10px;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-secondary);
  }

  .drug-form {
    padding-right: 4px;

    :deep(.el-form-item) {
      margin-bottom: 12px;
    }

    :deep(.el-select) {
      width: 100%;
    }
  }

  @media (width <= 680px) {
    .form-grid-2,
    .form-grid-3 {
      grid-template-columns: 1fr;
    }
  }
</style>
