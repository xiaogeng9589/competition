<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogTitle"
    width="800px"
    align-center
    :close-on-click-modal="false"
    @closed="handleClosed"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElForm v-if="isAddMode" class="mb-4">
        <ElFormItem label="匹配市场药品">
          <ElSelect
            v-model="selectedMarketKey"
            filterable
            remote
            reserve-keyword
            clearable
            placeholder="输入通用名 / 商品名 / 国药准字 / 69条码，自动填入规格、参考价与说明书用法"
            :remote-method="handleMarketSearch"
            :loading="marketLoading"
            style="width: 100%"
            @focus="() => { if (!marketOptions.length) handleMarketSearch('') }"
            @change="handleMarketSelect"
          >
            <ElOption
              v-for="item in marketOptions"
              :key="item.catalog_key"
              :label="`${item.display_name}（${item.spec} · ${item.manufacturer}）`"
              :value="item.catalog_key"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="药品档案">
          <ElSelect
            v-model="selectedMedicineId"
            filterable
            remote
            reserve-keyword
            placeholder="输入通用名/商品名/批准文号搜索"
            :remote-method="handleMedicineSearch"
            :loading="medicineLoading"
            style="width: 100%"
            @change="handleMedicineSelect"
          >
            <ElOption
              v-for="item in medicineOptions"
              :key="item.id"
              :label="item.generic_name + '（' + item.manufacturer + ' ' + item.dosage_form + '）'"
              :value="item.id"
            />
          </ElSelect>
        </ElFormItem>
        <ElAlert v-if="selectedMedicine" type="info" :closable="false" class="mb-2">
          <template #title>
            <span>已选档案：{{ selectedMedicine.generic_name }}</span>
            <span v-if="selectedMedicine.trade_name"> / {{ selectedMedicine.trade_name }}</span>
          </template>
        </ElAlert>
      </ElForm>
      <ElDescriptions :column="2" border>
        <ElDescriptionsItem label="药品编码">
          <span v-if="isViewMode">{{ d.code || '-' }}</span>
          <span v-else class="text-gray-400">{{ d.code || '自动生成' }}</span>
        </ElDescriptionsItem>
        <ElDescriptionsItem>
          <template #label>医保编码</template>
          <span v-if="isViewMode">{{ d.medicare_code || '-' }}</span>
          <ElInput
            v-else
            v-model="formData.medicare_code"
            placeholder="国家医保编码"
            size="small"
          />
        </ElDescriptionsItem>
        <ElDescriptionsItem>
          <template #label>医保类别</template>
          <span v-if="isViewMode">
            <ElTag v-if="d.medicare_type === 'A'" type="success" size="small">甲类</ElTag>
            <ElTag v-else-if="d.medicare_type === 'B'" type="warning" size="small">乙类</ElTag>
            <ElTag v-else-if="d.medicare_type === 'C'" type="info" size="small">丙类</ElTag>
            <span v-else>-</span>
          </span>
          <ElSelect
            v-else
            v-model="formData.medicare_type"
            placeholder="选择类别"
            clearable
            size="small"
            style="width: 100%"
          >
            <ElOption label="甲类" value="A" />
            <ElOption label="乙类" value="B" />
            <ElOption label="丙类" value="C" />
          </ElSelect>
        </ElDescriptionsItem>
        <ElDescriptionsItem>
          <template #label
            >药品名称<span v-if="!isViewMode" class="required-star">*</span></template
          >
          <span v-if="isViewMode">{{ d.name || '-' }}</span>
          <ElInput v-else v-model="formData.name" placeholder="药品名称" size="small" />
        </ElDescriptionsItem>
        <ElDescriptionsItem>
          <template #label>通用名<span v-if="!isViewMode" class="required-star">*</span></template>
          <span v-if="isViewMode">{{ d.generic_name || '-' }}</span>
          <ElInput v-else v-model="formData.generic_name" placeholder="通用名" size="small" />
        </ElDescriptionsItem>
        <ElDescriptionsItem>
          <template #label
            >药品分类<span v-if="!isViewMode" class="required-star">*</span></template
          >
          <span v-if="isViewMode">{{ d.category?.name || '-' }}</span>
          <ElSelect
            v-else
            v-model="formData.category_id"
            placeholder="选择分类"
            clearable
            size="small"
            style="width: 100%"
          >
            <ElOption v-for="cat in categories" :key="cat.id" :label="cat.name" :value="cat.id" />
          </ElSelect>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="规格">
          <span v-if="isViewMode">{{ d.spec || '-' }}</span>
          <ElInput v-else v-model="formData.spec" placeholder="规格" size="small" />
        </ElDescriptionsItem>
        <ElDescriptionsItem>
          <template #label>单位<span v-if="!isViewMode" class="required-star">*</span></template>
          <span v-if="isViewMode">{{ d.unit || '-' }}</span>
          <ElInput v-else v-model="formData.unit" placeholder="单位" size="small" />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="药品类型">
          <span v-if="isViewMode">{{ d.type || '-' }}</span>
          <ElInput v-else v-model="formData.type" placeholder="处方药/非处方药" size="small" />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="生产厂家">
          <span v-if="isViewMode">{{ d.manufacturer || '-' }}</span>
          <ElInput v-else v-model="formData.manufacturer" placeholder="生产厂家" size="small" />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="状态">
          <ElTag
            :type="(props.drugData?.status ?? d.status) === 1 ? 'success' : 'danger'"
            size="small"
            >{{ (props.drugData?.status ?? d.status) === 1 ? '上架' : '下架' }}</ElTag
          >
        </ElDescriptionsItem>
        <ElDescriptionsItem label="追溯码">
          <ElTag
            :type="
              (props.drugData?.medicine?.trace_code_flag ?? d.medicine?.trace_code_flag) === 1
                ? 'success'
                : 'info'
            "
            size="small"
            >{{
              (props.drugData?.medicine?.trace_code_flag ?? d.medicine?.trace_code_flag) === 1
                ? '有码'
                : '无码'
            }}</ElTag
          >
        </ElDescriptionsItem>
      </ElDescriptions>
      <ElDivider content-position="left">经营信息</ElDivider>
      <ElDescriptions :column="2" border>
        <ElDescriptionsItem label="进货价">
          <span v-if="isViewMode">{{ priceText(d.purchase_price) }}</span>
          <ElInputNumber
            v-else
            v-model="formData.purchase_price"
            :min="0"
            :precision="2"
            size="small"
            style="width: 100%"
          />
        </ElDescriptionsItem>
        <ElDescriptionsItem>
          <template #label>销售价<span v-if="!isViewMode" class="required-star">*</span></template>
          <span v-if="isViewMode">{{ priceText(d.sell_price) }}</span>
          <ElInputNumber
            v-else
            v-model="formData.sell_price"
            :min="0"
            :precision="2"
            size="small"
            style="width: 100%"
          />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="是否可拆售">
          <span v-if="isViewMode">
            <ElTag :type="d.allow_split_sale === 1 ? 'success' : 'info'" size="small"> </ElTag>
          </span>
          <ElSwitch
            v-else
            v-model="formData.allow_split_sale"
            :active-value="1"
            :inactive-value="0"
          />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="拆售单价">
          <template v-if="isViewMode">
            <span v-if="d.allow_split_sale === 1">{{ priceText(d.split_price) }}</span>
            <span v-else class="text-gray-400">-</span>
          </template>
          <ElInputNumber
            v-else
            v-model="formData.split_price"
            :min="0"
            :precision="4"
            :disabled="formData.allow_split_sale !== 1"
            size="small"
            style="width: 100%"
            placeholder="拆售单价"
          />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="最小包装数量">
          <template v-if="isViewMode">
            <span v-if="d.allow_split_sale === 1">{{ d.min_pack_qty || '-' }}</span>
            <span v-else class="text-gray-400">-</span>
          </template>
          <ElInputNumber
            v-else
            v-model="formData.min_pack_qty"
            :min="1"
            :disabled="formData.allow_split_sale !== 1"
            size="small"
            style="width: 100%"
            placeholder="如：20"
          />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="拆售单位">
          <template v-if="isViewMode">
            <span v-if="d.allow_split_sale === 1">{{ d.min_pack_unit || '-' }}</span>
            <span v-else class="text-gray-400">-</span>
          </template>
          <ElInput
            v-else
            v-model="formData.min_pack_unit"
            :disabled="formData.allow_split_sale !== 1"
            size="small"
            placeholder="如：片、粒"
          />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="当前库存">
          <span :class="{ 'text-red-500 font-semibold': isLowStock }"
            >{{ props.drugData?.stock || d.stock || 0 }}
            {{ props.drugData?.unit || d.unit || '' }}</span
          >
        </ElDescriptionsItem>
        <ElDescriptionsItem label="预警库存">
          <span v-if="isViewMode">{{ d.warning_stock || 0 }}</span>
          <ElInputNumber
            v-else
            v-model="formData.warning_stock"
            :min="0"
            size="small"
            style="width: 100%"
          />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="最小库存">
          <span v-if="isViewMode">{{ d.min_stock || 0 }}</span>
          <ElInputNumber
            v-else
            v-model="formData.min_stock"
            :min="0"
            size="small"
            style="width: 100%"
          />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="最大库存">
          <span v-if="isViewMode">{{ d.max_stock || 0 }}</span>
          <ElInputNumber
            v-else
            v-model="formData.max_stock"
            :min="0"
            size="small"
            style="width: 100%"
          />
        </ElDescriptionsItem>
      </ElDescriptions>
      <ElDivider content-position="left">储存条件</ElDivider>
      <ElDescriptions :column="2" border>
        <ElDescriptionsItem label="储存条件">
          <span v-if="isViewMode">{{ d.storage_condition || '-' }}</span>
          <ElSelect
            v-else
            v-model="formData.storage_condition"
            placeholder="选择储存条件"
            clearable
            size="small"
            style="width: 100%"
          >
            <ElOption label="常温" value="常温" />
            <ElOption label="阴凉" value="阴凉" />
            <ElOption label="冷藏" value="冷藏" />
            <ElOption label="冷冻" value="冷冻" />
          </ElSelect>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="避光">
          <span v-if="isViewMode">{{ d.is_light_sensitive ? '是' : '否' }}</span>
          <ElSwitch v-else v-model="formData.is_light_sensitive" />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="温度范围">
          <span v-if="isViewMode">{{
            d.temperature_min != null ? d.temperature_min + '℃ ~ ' + d.temperature_max + '℃' : '-'
          }}</span>
          <div v-else class="flex items-center gap-1">
            <ElInputNumber v-model="formData.temperature_min" size="small" style="width: 80px" />
            <span>~</span>
            <ElInputNumber v-model="formData.temperature_max" size="small" style="width: 80px" />
            <span>℃</span>
          </div>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="湿度范围">
          <span v-if="isViewMode">{{
            d.humidity_min != null ? d.humidity_min + '% ~ ' + d.humidity_max + '%' : '-'
          }}</span>
          <div v-else class="flex items-center gap-1">
            <ElInputNumber v-model="formData.humidity_min" size="small" style="width: 80px" />
            <span>~</span>
            <ElInputNumber v-model="formData.humidity_max" size="small" style="width: 80px" />
            <span>%</span>
          </div>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="特殊药品">
          <span v-if="isViewMode">{{
            d.is_special_drug ? '是（' + (d.special_drug_type || '') + '）' : '否'
          }}</span>
          <div v-else class="flex items-center gap-2">
            <ElSwitch v-model="formData.is_special_drug" />
            <ElInput
              v-if="formData.is_special_drug"
              v-model="formData.special_drug_type"
              placeholder="类型"
              size="small"
              style="width: 120px"
            />
          </div>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="供应商">
          <span v-if="isViewMode">{{ d.supplier_name || '-' }}</span>
          <ElInput v-else v-model="formData.supplier_name" placeholder="供应商名称" size="small" />
        </ElDescriptionsItem>
      </ElDescriptions>
      <ElDivider content-position="left">说明书默认用法（门诊开方自动带出）</ElDivider>
      <ElDescriptions :column="2" border>
        <ElDescriptionsItem label="默认用法">
          <span v-if="isViewMode">{{ d.usage || '-' }}</span>
          <ElSelect
            v-else
            v-model="formData.usage"
            filterable
            allow-create
            clearable
            placeholder="口服/冲服/外用等"
            size="small"
            style="width: 100%"
          >
            <ElOption
              v-for="u in ['口服', '冲服', '含服', '舌下含服', '嚼服', '外用', '贴敷', '滴眼', '滴鼻', '静脉滴注', '煎服']"
              :key="u"
              :label="u"
              :value="u"
            />
          </ElSelect>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="默认单次剂量">
          <span v-if="isViewMode">{{
            d.dosage ? `${d.dosage} ${d.dosage_unit || ''}` : '-'
          }}</span>
          <div v-else class="flex items-center gap-1">
            <ElInput v-model="formData.dosage" placeholder="如 1" size="small" style="width: 90px" />
            <ElInput
              v-model="formData.dosage_unit"
              placeholder="片/粒/ml"
              size="small"
              style="width: 90px"
            />
          </div>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="默认频次">
          <span v-if="isViewMode">{{ d.frequency || '-' }}</span>
          <ElSelect
            v-else
            v-model="formData.frequency"
            filterable
            allow-create
            clearable
            placeholder="每日两次/每日三次等"
            size="small"
            style="width: 100%"
          >
            <ElOption
              v-for="f in ['每日一次', '每日两次', '每日三次', '每日四次', '睡前', '必要时', '每天1次', '1日2次']"
              :key="f"
              :label="f"
              :value="f"
            />
          </ElSelect>
        </ElDescriptionsItem>
        <ElDescriptionsItem label="默认疗程（天）">
          <span v-if="isViewMode">{{ d.default_days ? `${d.default_days} 天` : '-' }}</span>
          <ElInputNumber
            v-else
            v-model="formData.default_days"
            :min="1"
            :max="365"
            size="small"
            style="width: 100%"
          />
        </ElDescriptionsItem>
        <ElDescriptionsItem label="默认用药提示" :span="2">
          <span v-if="isViewMode">{{ d.remark || '-' }}</span>
          <ElInput
            v-else
            v-model="formData.remark"
            maxlength="200"
            placeholder="如 随餐服用 / 温开水冲服 / 后下"
            size="small"
          />
        </ElDescriptionsItem>
      </ElDescriptions>
      <template v-if="isViewMode">
        <ElDivider content-position="left">档案信息</ElDivider>
        <ElDescriptions :column="2" border>
          <ElDescriptionsItem label="创建时间">{{ d.created_at || '-' }}</ElDescriptionsItem>
          <ElDescriptionsItem label="更新时间">{{ d.updated_at || '-' }}</ElDescriptionsItem>
          <ElDescriptionsItem label="关联档案ID">{{ d.medicine_id || '-' }}</ElDescriptionsItem>
          <ElDescriptionsItem label="诊所ID">{{ d.clinic_id || '-' }}</ElDescriptionsItem>
        </ElDescriptions>
      </template></ElScrollbar
    >
    <template #footer>
      <span v-if="!isViewMode" class="dialog-footer">
        <ElButton @click="dialogVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="submitLoading" @click="handleSubmit">确定</ElButton>
      </span>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, watch } from 'vue'
  import { ElMessage } from 'element-plus'
  import { fetchAddDrug, fetchUpdateDrug, fetchGetDrugCategories } from '@/api/drug'
  import { fetchSearchMedicine } from '@/api/medicine'
  import { ensureMarketDrug, searchMarketDrugs } from '@/api/inventory'
  import type { MarketDrugMatch } from '@/views/inventory/types'
  import type { DialogType } from '@/types'

  defineOptions({ name: 'DrugViewDialog' })

  const props = defineProps<{
    visible: boolean
    type?: DialogType
    drugData?: Record<string, any>
  }>()

  const emit = defineEmits<{
    'update:visible': [val: boolean]
    submit: []
  }>()

  const dialogVisible = computed({
    get: () => props.visible,
    set: (val) => emit('update:visible', val)
  })

  const dialogType = computed(() => props.type || 'view')
  const isViewMode = computed(() => dialogType.value === 'view')
  const isAddMode = computed(() => dialogType.value === 'add')
  const dialogTitle = computed(() => {
    const map: Record<string, string> = { view: '查看药品', edit: '编辑药品', add: '新增药品' }
    return map[dialogType.value] || '药品详情'
  })

  const d = computed(() => (isViewMode.value ? props.drugData || {} : formData.value))
  const isLowStock = computed(() => {
    const stock = parseFloat(d.value.stock) || 0
    const warning = parseFloat(d.value.warning_stock) || 0
    return warning > 0 && stock <= warning
  })

  const priceText = (val: any) => (val != null ? `¥${parseFloat(val).toFixed(2)}` : '-')

  const formData = ref<Record<string, any>>({})
  const submitLoading = ref(false)

  const categories = ref<any[]>([])
  const loadCategories = async () => {
    try {
      const res = await fetchGetDrugCategories()
      const flatten = (tree: any[], result: any[] = []) => {
        tree.forEach((item: any) => {
          result.push({ id: item.id, name: item.name })
          if (item.children?.length) flatten(item.children, result)
        })
        return result
      }
      categories.value = flatten(res || [])
    } catch (e) {
      console.error('加载分类失败:', e)
    }
  }

  const selectedMedicineId = ref<number>()
  const selectedMedicine = ref<any>(null)
  const medicineOptions = ref<any[]>([])
  const medicineLoading = ref(false)
  const selectedMarketKey = ref<string>()
  const selectedMarketItem = ref<MarketDrugMatch | null>(null)
  const marketOptions = ref<MarketDrugMatch[]>([])
  const marketLoading = ref(false)

  const handleMarketSearch = async (query: string) => {
    marketLoading.value = true
    try {
      marketOptions.value = (await searchMarketDrugs({ keyword: query.trim(), limit: 20 })) || []
    } finally {
      marketLoading.value = false
    }
  }

  const handleMarketSelect = async (catalogKey: string) => {
    const item = marketOptions.value.find((m) => m.catalog_key === catalogKey)
    if (!item) return
    const matchedCategory = categories.value.find(
      (c) => c.name === item.category_name || c.name === item.type
    )
    Object.assign(formData.value, {
      medicine_id: item.medicine_id || formData.value.medicine_id,
      name: item.generic_name,
      generic_name: item.generic_name,
      category_id: matchedCategory?.id ?? formData.value.category_id,
      spec: item.spec,
      unit: item.pack_unit,
      type: item.type,
      manufacturer: item.manufacturer,
      purchase_price: item.reference_purchase_price,
      sell_price: item.reference_sell_price,
      min_pack_qty: item.min_pack_qty,
      min_pack_unit: item.min_pack_unit,
      medicare_type: item.medicare_type || '',
      storage_condition: item.storage_condition || '阴凉',
      usage: item.default_usage || '',
      dosage: item.default_dosage || '',
      dosage_unit: item.default_dosage_unit || '',
      frequency: item.default_frequency || '',
      default_days: item.default_days || 3,
      remark: item.default_remark || ''
    })
    selectedMarketItem.value = item
    if (item.medicine_id) {
      selectedMedicineId.value = item.medicine_id
    }
    ElMessage.success(`已自动匹配并填入「${item.generic_name}」的市场信息与说明书用法`)
  }

  const handleMedicineSearch = async (query: string) => {
    if (!query || query.length < 1) return
    medicineLoading.value = true
    try {
      const res = await fetchSearchMedicine(query)
      medicineOptions.value = res || []
    } finally {
      medicineLoading.value = false
    }
  }

  const handleMedicineSelect = (id: number) => {
    const med = medicineOptions.value.find((m) => m.id === id)
    if (!med) return
    selectedMedicine.value = med
    Object.assign(formData.value, {
      medicine_id: med.id,
      name: med.trade_name || med.generic_name,
      generic_name: med.generic_name,
      spec: med.specification,
      unit: med.unit,
      manufacturer: med.manufacturer,
      type: med.drug_type,
      allow_split_sale: med.allow_split_sale ? 1 : 0,
      split_price: med.split_price != null ? parseFloat(med.split_price) : null,
      min_pack_qty: med.min_pack_qty || null,
      min_pack_unit: med.min_pack_unit || '',
      usage: med.default_usage || '',
      dosage: med.default_dosage || '',
      dosage_unit: med.default_dosage_unit || '',
      frequency: med.default_frequency || '',
      default_days: med.default_days || 3,
      remark: med.default_remark || '',
      medicare_code: med.medical_insurance_code || '',
      medicare_type:
        med.insurance_category === '甲类'
          ? 'A'
          : med.insurance_category === '乙类'
            ? 'B'
            : med.insurance_category === '丙类'
              ? 'C'
              : ''
    })
  }

  const initFormData = (data: Record<string, any>) => {
    formData.value = {
      medicine_id: data.medicine_id || null,
      name: data.name || '',
      generic_name: data.generic_name || '',
      category_id: data.category_id || null,
      spec: data.spec || '',
      unit: data.unit || '',
      type: data.type || '',
      manufacturer: data.manufacturer || '',
      purchase_price: data.purchase_price != null ? parseFloat(data.purchase_price) : null,
      sell_price: data.sell_price != null ? parseFloat(data.sell_price) : null,
      allow_split_sale: data.allow_split_sale ? 1 : 0,
      split_price: data.split_price != null ? parseFloat(data.split_price) : null,
      min_pack_qty: data.min_pack_qty != null ? parseInt(data.min_pack_qty) : null,
      min_pack_unit: data.min_pack_unit || '',
      usage: data.usage || data.medicine?.default_usage || '',
      dosage: data.dosage || data.medicine?.default_dosage || '',
      dosage_unit: data.dosage_unit || data.medicine?.default_dosage_unit || '',
      frequency: data.frequency || data.medicine?.default_frequency || '',
      default_days: data.default_days || data.medicine?.default_days || 3,
      remark: data.remark || data.medicine?.default_remark || '',
      medicare_code: data.medicare_code || '',
      medicare_type: data.medicare_type || '',
      warning_stock: data.warning_stock != null ? parseFloat(data.warning_stock) : 0,
      min_stock: data.min_stock != null ? parseFloat(data.min_stock) : 0,
      max_stock: data.max_stock != null ? parseFloat(data.max_stock) : 0,
      storage_condition: data.storage_condition || null,
      is_light_sensitive: !!data.is_light_sensitive,
      temperature_min: data.temperature_min != null ? parseFloat(data.temperature_min) : null,
      temperature_max: data.temperature_max != null ? parseFloat(data.temperature_max) : null,
      humidity_min: data.humidity_min != null ? parseFloat(data.humidity_min) : null,
      humidity_max: data.humidity_max != null ? parseFloat(data.humidity_max) : null,
      is_special_drug: !!data.is_special_drug,
      special_drug_type: data.special_drug_type || '',
      supplier_name: data.supplier_name || ''
    }
  }

  watch(
    () => props.visible,
    (val) => {
      if (val) {
        if (!isViewMode.value) loadCategories()
        if (isAddMode.value) {
          initFormData({})
          selectedMedicineId.value = undefined
          selectedMedicine.value = null
          medicineOptions.value = []
          selectedMarketKey.value = undefined
          selectedMarketItem.value = null
          marketOptions.value = []
        } else {
          initFormData(props.drugData || {})
        }
      }
    }
  )

  const handleClosed = () => {
    formData.value = {}
    selectedMedicine.value = null
    selectedMedicineId.value = undefined
  }

  const handleSubmit = async () => {
    const required: { key: string; label: string }[] = [
      { key: 'name', label: '药品名称' },
      { key: 'generic_name', label: '通用名' },
      { key: 'category_id', label: '药品分类' },
      { key: 'unit', label: '单位' },
      { key: 'sell_price', label: '销售价' }
    ]
    for (const { key, label } of required) {
      const val = formData.value[key]
      if (val === undefined || val === null || val === '') {
        ElMessage.warning(`请填写${label}`)
        return
      }
    }
    submitLoading.value = true
    try {
      if (isAddMode.value) {
        if (selectedMarketItem.value && !formData.value.medicine_id) {
          const ensured = await ensureMarketDrug({
            catalog_key: selectedMarketItem.value.catalog_key,
            approval_number: selectedMarketItem.value.approval_number,
            generic_name: selectedMarketItem.value.generic_name
          })
          if (ensured?.drug?.id) {
            await fetchUpdateDrug(ensured.drug.id, formData.value)
          }
        } else {
          await fetchAddDrug(formData.value)
        }
        ElMessage.success('新增成功')
      } else {
        await fetchUpdateDrug(props.drugData?.id, formData.value)
        ElMessage.success('更新成功')
      }
      dialogVisible.value = false
      emit('submit')
    } catch (e: any) {
      ElMessage.error(e?.message || '操作失败')
    } finally {
      submitLoading.value = false
    }
  }
</script>

<style scoped>
  .required-star {
    color: var(--el-color-danger);
    margin-left: 2px;
  }
</style>
