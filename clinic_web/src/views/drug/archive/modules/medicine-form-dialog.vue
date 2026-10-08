<!-- 药品档案表单弹窗 - 新增/编辑复用 -->
<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogType === 'add' ? '新建档案' : '编辑档案'"
    width="1100px"
    align-center
    :close-on-click-modal="false"
    destroy-on-close
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElForm
        ref="formRef"
        :model="formData"
        :rules="rules"
        label-width="auto"
        label-position="top"
        size="default"
      >
        <ElRow :gutter="24">
          <!-- 左侧：基础信息 -->
          <ElCol :span="14">
            <div class="section-title">基础</div>
            <ElRow :gutter="12">
              <ElCol :span="8">
                <ElFormItem label="通用名" prop="generic_name">
                  <ElInput v-model="formData.generic_name" placeholder="请输入通用名" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="类型 | 自定义二级类型">
                  <ElRow :gutter="8" style="width: 100%">
                    <ElCol :span="12">
                      <ElFormItem prop="type" style="margin-bottom: 0">
                        <ElSelect
                          v-model="formData.type"
                          placeholder="请选择"
                          filterable
                          allow-create
                          default-first-option
                        >
                          <ElOption v-for="t in typeOptions" :key="t" :label="t" :value="t" />
                        </ElSelect>
                      </ElFormItem>
                    </ElCol>
                    <ElCol :span="12">
                      <ElFormItem prop="sub_type" style="margin-bottom: 0">
                        <ElSelect
                          v-model="formData.sub_type"
                          placeholder="二级类型"
                          filterable
                          allow-create
                          default-first-option
                          clearable
                        >
                          <ElOption v-for="s in subTypeOptions" :key="s" :label="s" :value="s" />
                        </ElSelect>
                      </ElFormItem>
                    </ElCol>
                  </ElRow>
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="科室分类" prop="department_id">
                  <ElSelect
                    v-model="formData.department_id"
                    placeholder="请选择科室"
                    filterable
                    clearable
                  >
                    <ElOption
                      v-for="d in departmentOptions"
                      :key="d.id"
                      :label="d.name"
                      :value="d.id"
                    />
                  </ElSelect>
                </ElFormItem>
              </ElCol>
            </ElRow>

            <ElRow :gutter="12">
              <ElCol :span="8">
                <ElFormItem label="商品名" prop="trade_name">
                  <ElInput v-model="formData.trade_name" placeholder="请输入商品名" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="剂型" prop="dosage_form">
                  <ElSelect
                    v-model="formData.dosage_form"
                    placeholder="请选择剂型"
                    filterable
                    allow-create
                    default-first-option
                  >
                    <ElOption v-for="d in dosageFormOptions" :key="d" :label="d" :value="d" />
                  </ElSelect>
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="生产厂家" prop="manufacturer">
                  <ElInput v-model="formData.manufacturer" placeholder="请输入生产厂家" />
                </ElFormItem>
              </ElCol>
            </ElRow>

            <ElRow :gutter="12">
              <ElCol :span="8">
                <ElFormItem label="批准文号" prop="approval_number">
                  <ElInput v-model="formData.approval_number" placeholder="如：国药准字Z20064017" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="条码" prop="barcode">
                  <ElInput v-model="formData.barcode" placeholder="EAN-13码" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="商品编码" prop="drug_code">
                  <ElInput v-model="formData.drug_code" placeholder="系统生成或自定义" />
                </ElFormItem>
              </ElCol>
            </ElRow>

            <ElRow :gutter="12">
              <ElCol :span="8">
                <ElFormItem label="剂量(成分含量) | 单位">
                  <ElRow :gutter="8" style="width: 100%">
                    <ElCol :span="14">
                      <ElInputNumber
                        v-model="formData.dosage"
                        :min="0"
                        :precision="2"
                        :controls="false"
                        placeholder="如：0.3"
                        style="width: 100%"
                      />
                    </ElCol>
                    <ElCol :span="10">
                      <ElInput v-model="formData.dosage_unit" placeholder="g、mg" />
                    </ElCol>
                  </ElRow>
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="最小包装数量 | 单位">
                  <ElRow :gutter="8" style="width: 100%">
                    <ElCol :span="14">
                      <ElFormItem prop="min_pack_qty" style="margin-bottom: 0">
                        <ElInputNumber
                          v-model="formData.min_pack_qty"
                          :min="1"
                          :controls="false"
                          placeholder="如：48"
                          style="width: 100%"
                        />
                      </ElFormItem>
                    </ElCol>
                    <ElCol :span="10">
                      <ElFormItem prop="min_pack_unit" style="margin-bottom: 0">
                        <ElInput v-model="formData.min_pack_unit" placeholder="片" />
                      </ElFormItem>
                    </ElCol>
                  </ElRow>
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="包装单位" prop="pack_unit">
                  <ElInput v-model="formData.pack_unit" placeholder="如：盒" />
                </ElFormItem>
              </ElCol>
            </ElRow>

            <ElRow :gutter="12">
              <ElCol :span="8">
                <ElFormItem label="药品标识码(追溯码前7位)" prop="trace_code_flag">
                  <ElRow :gutter="8" style="width: 100%">
                    <ElCol :span="10">
                      <ElSelect v-model="formData.trace_code_flag" placeholder="请选择">
                        <ElOption label="有码" :value="1" />
                        <ElOption label="无码" :value="0" />
                      </ElSelect>
                    </ElCol>
                    <ElCol :span="14">
                      <ElInput
                        v-model="formData.trace_code_prefix"
                        placeholder="追溯码前7位"
                        :disabled="formData.trace_code_flag === 0"
                      />
                    </ElCol>
                  </ElRow>
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="标签" prop="label">
                  <ElInput v-model="formData.label" placeholder="标签" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="备注" prop="remarks">
                  <ElInput v-model="formData.remarks" placeholder="开单搜索时可展示" />
                </ElFormItem>
              </ElCol>
            </ElRow>

            <!-- 扩展区域 -->
            <div class="section-title">扩展</div>
            <ElRow :gutter="12">
              <ElCol :span="6">
                <ElFormItem label="处方药/OTC" prop="prescription_type">
                  <ElSelect v-model="formData.prescription_type" placeholder="请选择">
                    <ElOption v-for="p in prescriptionTypeOptions" :key="p" :label="p" :value="p" />
                  </ElSelect>
                </ElFormItem>
              </ElCol>
              <ElCol :span="6">
                <ElFormItem label="精麻毒放 | 麻黄碱" prop="controlled_drug">
                  <ElInput v-model="formData.controlled_drug" placeholder="选填" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="6">
                <ElFormItem label="抗菌药物 | DDD值">
                  <ElRow :gutter="8" style="width: 100%">
                    <ElCol :span="10">
                      <ElSelect v-model="formData.antibacterial_drug">
                        <ElOption label="否" :value="0" />
                        <ElOption label="是" :value="1" />
                      </ElSelect>
                    </ElCol>
                    <ElCol :span="14">
                      <ElInputNumber
                        v-model="formData.ddd_value"
                        :min="0"
                        :precision="2"
                        :controls="false"
                        placeholder="DDD值"
                        style="width: 100%"
                      />
                    </ElCol>
                  </ElRow>
                </ElFormItem>
              </ElCol>
            </ElRow>

            <!-- GSP管理区域 -->
            <div class="section-title">GSP管理</div>
            <ElRow :gutter="12">
              <ElCol :span="8">
                <ElFormItem label="储存条件" prop="storage_condition">
                  <ElSelect v-model="formData.storage_condition" placeholder="请选择储存条件">
                    <ElOption label="常温(10-30℃)" value="常温" />
                    <ElOption label="阴凉(≤20℃)" value="阴凉" />
                    <ElOption label="冷藏(2-8℃)" value="冷藏" />
                    <ElOption label="冷冻(≤-20℃)" value="冷冻" />
                  </ElSelect>
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="温度范围(℃)">
                  <ElRow :gutter="8" style="width: 100%">
                    <ElCol :span="12">
                      <ElInputNumber
                        v-model="formData.temperature_min"
                        :precision="1"
                        :controls="false"
                        placeholder="最低"
                        style="width: 100%"
                      />
                    </ElCol>
                    <ElCol :span="12">
                      <ElInputNumber
                        v-model="formData.temperature_max"
                        :precision="1"
                        :controls="false"
                        placeholder="最高"
                        style="width: 100%"
                      />
                    </ElCol>
                  </ElRow>
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="湿度范围(%)">
                  <ElRow :gutter="8" style="width: 100%">
                    <ElCol :span="12">
                      <ElInputNumber
                        v-model="formData.humidity_min"
                        :precision="1"
                        :controls="false"
                        placeholder="最低"
                        style="width: 100%"
                      />
                    </ElCol>
                    <ElCol :span="12">
                      <ElInputNumber
                        v-model="formData.humidity_max"
                        :precision="1"
                        :controls="false"
                        placeholder="最高"
                        style="width: 100%"
                      />
                    </ElCol>
                  </ElRow>
                </ElFormItem>
              </ElCol>
            </ElRow>

            <ElRow :gutter="12">
              <ElCol :span="8">
                <ElFormItem>
                  <ElCheckbox
                    v-model="formData.is_light_sensitive"
                    :true-label="1"
                    :false-label="0"
                  >
                    避光保存
                  </ElCheckbox>
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem>
                  <ElCheckbox v-model="formData.is_special_drug" :true-label="1" :false-label="0">
                    特殊药品
                  </ElCheckbox>
                </ElFormItem>
              </ElCol>
              <ElCol :span="8" v-if="formData.is_special_drug === 1">
                <ElFormItem label="特殊药品类型" prop="special_drug_type">
                  <ElSelect v-model="formData.special_drug_type" placeholder="请选择">
                    <ElOption label="麻醉药品" value="麻醉" />
                    <ElOption label="精神药品" value="精神" />
                    <ElOption label="疫苗" value="疫苗" />
                    <ElOption label="血液制品" value="血液制品" />
                  </ElSelect>
                </ElFormItem>
              </ElCol>
            </ElRow>

            <ElRow :gutter="12">
              <ElCol :span="12">
                <ElFormItem label="供应商名称" prop="supplier_name">
                  <ElInput v-model="formData.supplier_name" placeholder="请输入供应商名称" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="供应商联系方式" prop="supplier_contact">
                  <ElInput v-model="formData.supplier_contact" placeholder="请输入联系方式" />
                </ElFormItem>
              </ElCol>
            </ElRow>
          </ElCol>

          <!-- 右侧：定价 + 医保 -->
          <ElCol :span="10">
            <!-- 定价区域 -->
            <div class="section-title">定价</div>
            <ElRow :gutter="12">
              <ElCol :span="12">
                <ElFormItem label="定价模式" prop="pricing_mode">
                  <ElSelect v-model="formData.pricing_mode" placeholder="请选择">
                    <ElOption label="固定售价" value="固定售价" />
                  </ElSelect>
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="零售价格" prop="retail_price">
                  <ElInputNumber
                    v-model="formData.retail_price"
                    :min="0"
                    :precision="2"
                    :controls="false"
                    style="width: 100%"
                    placeholder="元"
                  >
                  </ElInputNumber>
                </ElFormItem>
              </ElCol>
            </ElRow>

            <ElRow :gutter="12">
              <ElCol :span="12">
                <ElFormItem prop="allow_split_sale">
                  <ElCheckbox
                    v-model="splitSaleChecked"
                    @change="(val: any) => handleSplitSaleChange(!!val)"
                    >允许拆零销售</ElCheckbox
                  >
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem>
                  <ElCheckbox :model-value="true" disabled>默认进 | 销项税率</ElCheckbox>
                </ElFormItem>
              </ElCol>
            </ElRow>

            <ElRow :gutter="12" v-if="formData.allow_split_sale === 1">
              <ElCol :span="12">
                <ElFormItem label="拆零单价" prop="split_price">
                  <ElInputNumber
                    v-model="formData.split_price"
                    :min="0"
                    :precision="4"
                    :controls="false"
                    style="width: 100%"
                    placeholder="元/片"
                  />
                </ElFormItem>
              </ElCol>
            </ElRow>

            <ElRow :gutter="12">
              <ElCol :span="12">
                <ElFormItem label="进项税率(%)" prop="input_tax_rate">
                  <ElInputNumber
                    v-model="formData.input_tax_rate"
                    :min="0"
                    :max="100"
                    :precision="2"
                    :controls="false"
                    style="width: 100%"
                  />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="销项税率(%)" prop="output_tax_rate">
                  <ElInputNumber
                    v-model="formData.output_tax_rate"
                    :min="0"
                    :max="100"
                    :precision="2"
                    :controls="false"
                    style="width: 100%"
                  />
                </ElFormItem>
              </ElCol>
            </ElRow>

            <!-- 医保区域 -->
            <div class="section-title">医保</div>
            <ElRow :gutter="12">
              <ElCol :span="8">
                <ElFormItem label="医保类别" prop="insurance_type">
                  <ElSelect v-model="formData.insurance_type" placeholder="请选择" clearable>
                    <ElOption label="甲类" value="甲类" />
                    <ElOption label="乙类" value="乙类" />
                    <ElOption label="丙类" value="丙类" />
                  </ElSelect>
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="目录分类" prop="insurance_category">
                  <ElInput v-model="formData.insurance_category" placeholder="如：西药/中成药" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="8">
                <ElFormItem label="医保备注" prop="insurance_remark">
                  <ElInput v-model="formData.insurance_remark" placeholder="限定支付范围等" />
                </ElFormItem>
              </ElCol>
            </ElRow>
            <ElRow :gutter="12">
              <ElCol :span="24">
                <ElFormItem label="医保对码" prop="medical_insurance_code">
                  <ElInput
                    v-model="formData.medical_insurance_code"
                    placeholder="输入医保编码查询"
                  />
                </ElFormItem>
              </ElCol>
            </ElRow>
            <ElRow :gutter="12">
              <ElCol :span="12">
                <ElFormItem label="医保名称">
                  <ElInput v-model="formData.medical_insurance_name" placeholder="医保名称" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="医保规格">
                  <ElInput v-model="formData.medical_insurance_spec" placeholder="医保规格" />
                </ElFormItem>
              </ElCol>
            </ElRow>
            <ElRow :gutter="12">
              <ElCol :span="12">
                <ElFormItem label="医保厂家">
                  <ElInput
                    v-model="formData.medical_insurance_manufacturer"
                    placeholder="医保厂家"
                  />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="医保批准文号">
                  <ElInput
                    v-model="formData.medical_insurance_approval"
                    placeholder="医保批准文号"
                  />
                </ElFormItem>
              </ElCol>
            </ElRow>
            <ElRow :gutter="12">
              <ElCol :span="12">
                <ElFormItem label="挂网价">
                  <ElInput v-model="formData.medical_insurance_price" placeholder="挂网价" />
                </ElFormItem>
              </ElCol>
              <ElCol :span="12">
                <ElFormItem label="限价">
                  <ElInput v-model="formData.medical_insurance_limit_price" placeholder="限价" />
                </ElFormItem>
              </ElCol>
            </ElRow>
            <ElRow :gutter="12">
              <ElCol :span="24">
                <ElFormItem label="医保结算方式" prop="medical_insurance_settlement">
                  <ElRadioGroup v-model="formData.medical_insurance_settlement">
                    <ElRadio value="优先统筹">优先统筹</ElRadio>
                    <ElRadio value="优先个账">优先个账</ElRadio>
                    <ElRadio value="不过医保">不过医保</ElRadio>
                  </ElRadioGroup>
                </ElFormItem>
              </ElCol>
            </ElRow>
          </ElCol>
        </ElRow>
      </ElForm></ElScrollbar
    >

    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton type="primary" @click="handleSubmit" :loading="submitting">保存</ElButton>
      <ElButton
        v-if="dialogType === 'add'"
        type="primary"
        @click="handleSubmitAndContinue"
        :loading="submitting"
      >
        保存并继续
      </ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { fetchAddMedicine, fetchUpdateMedicine } from '@/api/medicine'

  interface Props {
    visible: boolean
    type: string
    medicineData?: Record<string, any>
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit'): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })
  const dialogType = computed(() => props.type)
  const formRef = ref<FormInstance>()
  const submitting = ref(false)
  const splitSaleChecked = ref(false)

  // 下拉选项
  const typeOptions = ['中成药', '化学药', '抗生素', '生物制品', '中药饮片']
  const subTypeOptions = [
    '解表药',
    '清热药',
    '泻下药',
    '祛风湿药',
    '化湿药',
    '利水渗湿药',
    '温里药',
    '理气药',
    '消食药',
    '止血药',
    '活血化瘀药',
    '化痰止咳平喘药',
    '安神药',
    '平肝息风药',
    '补虚药',
    '收涩药',
    '外用药',
    '感冒药',
    '消炎药',
    '止痛药',
    '心血管药',
    '消化系统药',
    '呼吸系统药',
    '内分泌药',
    '维生素',
    '矿物质'
  ]
  const dosageFormOptions = [
    '片剂',
    '胶囊',
    '注射剂',
    '颗粒剂',
    '口服液',
    '软膏',
    '滴眼液',
    '喷雾剂',
    '丸剂',
    '散剂'
  ]
  const prescriptionTypeOptions = ['甲类非处方', '乙类非处方', '处方药']

  // 科室选项（从接口获取或静态）
  const departmentOptions = ref<{ id: number; name: string }[]>([])

  // 加载科室列表
  const loadDepartments = async () => {
    try {
      const { default: request } = await import('@/utils/http')
      const res: any = await request.get({ url: '/api/departments' })
      departmentOptions.value = res?.list || res || []
    } catch {
      departmentOptions.value = []
    }
  }

  const getDefaultFormData = () => ({
    generic_name: '',
    trade_name: '',
    approval_number: '',
    type: '',
    sub_type: '',
    department_id: undefined as number | undefined,
    dosage_form: '',
    manufacturer: '',
    barcode: '',
    dosage: undefined as number | undefined,
    dosage_unit: '',
    min_pack_qty: undefined as number | undefined,
    min_pack_unit: '',
    pack_unit: '',
    drug_code: '',
    trace_code_flag: 0,
    trace_code_prefix: '',
    label: '',
    prescription_type: '甲类非处方',
    controlled_drug: '',
    antibacterial_drug: 0,
    ddd_value: undefined as number | undefined,
    pricing_mode: '固定售价',
    retail_price: undefined as number | undefined,
    allow_split_sale: 0,
    split_price: undefined as number | undefined,
    input_tax_rate: 1,
    output_tax_rate: 5,
    medical_insurance_code: '',
    medical_insurance_name: '',
    medical_insurance_spec: '',
    medical_insurance_manufacturer: '',
    medical_insurance_approval: '',
    medical_insurance_price: '',
    medical_insurance_limit_price: '',
    medical_insurance_settlement: '优先统筹',
    insurance_type: '',
    insurance_category: '',
    insurance_remark: '',
    remarks: '',
    status: 1,
    // GSP新增字段
    storage_condition: '常温',
    temperature_min: undefined as number | undefined,
    temperature_max: undefined as number | undefined,
    humidity_min: undefined as number | undefined,
    humidity_max: undefined as number | undefined,
    is_light_sensitive: 0,
    is_special_drug: 0,
    special_drug_type: '',
    supplier_name: '',
    supplier_contact: ''
  })

  const formData = reactive(getDefaultFormData())

  const rules: FormRules = {
    generic_name: [{ required: true, message: '请输入通用名', trigger: 'blur' }],
    type: [{ required: true, message: '请选择类型', trigger: 'change' }],
    department_id: [{ required: true, message: '请选择科室分类', trigger: 'change' }],
    dosage_form: [{ required: true, message: '请选择剂型', trigger: 'change' }],
    manufacturer: [{ required: true, message: '请输入生产厂家', trigger: 'blur' }],
    approval_number: [{ required: true, message: '请输入批准文号', trigger: 'blur' }],
    min_pack_qty: [{ required: true, message: '请输入最小包装数量', trigger: 'blur' }],
    min_pack_unit: [{ required: true, message: '请输入最小包装单位', trigger: 'blur' }],
    pack_unit: [{ required: true, message: '请输入包装单位', trigger: 'blur' }],
    trace_code_flag: [{ required: true, message: '请选择', trigger: 'change' }],
    prescription_type: [{ required: true, message: '请选择处方类型', trigger: 'change' }],
    pricing_mode: [{ required: true, message: '请选择定价模式', trigger: 'change' }],
    retail_price: [{ required: true, message: '请输入零售价格', trigger: 'blur' }],
    input_tax_rate: [{ required: true, message: '请输入进项税率', trigger: 'blur' }],
    output_tax_rate: [{ required: true, message: '请输入销项税率', trigger: 'blur' }],
    medical_insurance_settlement: [
      { required: true, message: '请选择医保结算方式', trigger: 'change' }
    ],
    split_price: [{ required: true, message: '允许拆零时拆零单价必填', trigger: 'blur' }]
  }

  const handleSplitSaleChange = (val: boolean) => {
    formData.allow_split_sale = val ? 1 : 0
    if (!val) formData.split_price = undefined
  }

  watch(
    () => [props.visible, props.type, props.medicineData],
    ([visible]) => {
      if (visible) {
        loadDepartments()
        if (props.type === 'edit' && props.medicineData) {
          const d = props.medicineData
          Object.keys(getDefaultFormData()).forEach((key) => {
            ;(formData as any)[key] = d[key] ?? (getDefaultFormData() as any)[key]
          })
          splitSaleChecked.value = formData.allow_split_sale === 1
        } else {
          Object.assign(formData, getDefaultFormData())
          splitSaleChecked.value = false
        }
        nextTick(() => formRef.value?.clearValidate())
      }
    },
    { immediate: true }
  )

  const doSubmit = async (): Promise<boolean> => {
    if (!formRef.value) return false
    try {
      await formRef.value.validate()
    } catch {
      return false
    }

    submitting.value = true
    try {
      if (dialogType.value === 'add') {
        await fetchAddMedicine({ ...formData })
        ElMessage.success('新建成功')
      } else {
        await fetchUpdateMedicine(props.medicineData?.id, { ...formData })
        ElMessage.success('更新成功')
      }
      return true
    } catch (error) {
      console.error('提交失败:', error)
      return false
    } finally {
      submitting.value = false
    }
  }

  const handleSubmit = async () => {
    const ok = await doSubmit()
    if (ok) {
      dialogVisible.value = false
      emit('submit')
    }
  }

  const handleSubmitAndContinue = async () => {
    const ok = await doSubmit()
    if (ok) {
      Object.assign(formData, getDefaultFormData())
      splitSaleChecked.value = false
      nextTick(() => formRef.value?.clearValidate())
      emit('submit')
    }
  }
</script>

<style scoped lang="scss">
  .section-title {
    font-size: 15px;
    font-weight: 600;
    margin-bottom: 12px;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--el-border-color-lighter);
    color: var(--el-text-color-primary);
  }
</style>
