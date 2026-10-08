<!-- 入库弹窗 -->
<template>
  <ElDialog
    v-model="dialogVisible"
    title="药品入库"
    width="700px"
    :close-on-click-modal="false"
    @closed="handleClosed"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElForm ref="formRef" :model="formData" :rules="formRules" label-width="100px">
        <ElRow :gutter="20">
          <ElCol :span="24">
            <ElFormItem label="药品" prop="drug_id">
              <ElSelect
                v-model="formData.drug_id"
                filterable
                remote
                :remote-method="searchDrugs"
                :loading="drugLoading"
                placeholder="请输入药品名称搜索"
                style="width: 100%"
                @change="handleDrugChange"
              >
                <ElOption
                  v-for="item in drugList"
                  :key="item.id"
                  :label="`${item.name} (${item.spec})`"
                  :value="item.id"
                >
                  <div class="drug-option">
                    <span>{{ item.name }}</span>
                    <span class="drug-spec">{{ item.spec }}</span>
                  </div>
                </ElOption>
              </ElSelect>
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="入库数量" prop="quantity">
              <ElInputNumber
                v-model="formData.quantity"
                :min="0.01"
                :precision="2"
                placeholder="请输入入库数量"
                style="width: 100%"
              />
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="批次号" prop="batch_no">
              <ElInput v-model="formData.batch_no" placeholder="请输入批次号" />
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="采购单价" prop="purchase_price">
              <ElInputNumber
                v-model="formData.purchase_price"
                :min="0"
                :precision="2"
                :step="0.1"
                placeholder="请输入采购单价"
                style="width: 100%"
              />
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="销售单价" prop="sell_price">
              <ElInputNumber
                v-model="formData.sell_price"
                :min="0"
                :precision="2"
                :step="0.1"
                placeholder="请输入销售单价"
                style="width: 100%"
              />
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="生产日期" prop="production_date">
              <ElDatePicker
                v-model="formData.production_date"
                type="date"
                placeholder="请选择生产日期"
                value-format="YYYY-MM-DD"
                :disabled-date="disabledProductionDate"
                style="width: 100%"
              />
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="有效期至" prop="expiry_date">
              <ElDatePicker
                v-model="formData.expiry_date"
                type="date"
                placeholder="请选择有效期"
                value-format="YYYY-MM-DD"
                :disabled-date="disabledExpiryDate"
                style="width: 100%"
              />
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="生产厂家" prop="manufacturer">
              <ElInput
                v-model="formData.manufacturer"
                placeholder="选择药品后自动填充，也可手动修改"
              />
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="供应商" prop="supplier">
              <ElInput v-model="formData.supplier" placeholder="请输入供应商" />
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="医保编码" prop="medicare_code">
              <ElInput v-model="formData.medicare_code" placeholder="如配置医保，请填入编码" />
            </ElFormItem>
          </ElCol>

          <ElCol :span="12">
            <ElFormItem label="医保类别" prop="medicare_type">
              <ElSelect
                v-model="formData.medicare_type"
                placeholder="默认无(不走统筹)"
                clearable
                style="width: 100%"
              >
                <ElOption label="甲类(全额报销)" value="A" />
                <ElOption label="乙类(按比例报销)" value="B" />
                <ElOption label="丙类(全额自费)" value="C" />
              </ElSelect>
            </ElFormItem>
          </ElCol>

          <ElCol :span="24">
            <ElFormItem label="备注" prop="remark">
              <ElInput
                v-model="formData.remark"
                type="textarea"
                :rows="3"
                placeholder="请输入备注"
              />
            </ElFormItem>
          </ElCol>
        </ElRow> </ElForm
    ></ElScrollbar>

    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton type="primary" :loading="submitLoading" @click="handleSubmit"> 确定入库 </ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, watch } from 'vue'
  import { ElMessage, type FormInstance, type FormRules } from 'element-plus'
  import { useUserStore } from '@/store/modules/user'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetDrugList, fetchDrugStockIn } from '@/api/drug'

  defineOptions({ name: 'InDialog' })

  interface Props {
    visible: boolean
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'success'): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  const userStore = useUserStore()
  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? 0)
  const operatorId = computed(() => userStore.info?.id ?? 0)

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  // 药品列表
  const drugList = ref<any[]>([])
  const drugLoading = ref(false)

  // 表单
  const formRef = ref<FormInstance>()
  const submitLoading = ref(false)
  const formData = ref({
    drug_id: undefined as number | undefined,
    quantity: 1,
    purchase_price: undefined as number | undefined,
    sell_price: undefined as number | undefined,
    batch_no: '',
    production_date: '',
    expiry_date: '',
    manufacturer: '',
    supplier: '',
    remark: '',
    medicare_code: '',
    medicare_type: ''
  })

  // 表单校验
  const formRules: FormRules = {
    drug_id: [{ required: true, message: '请选择药品', trigger: 'change' }],
    quantity: [{ required: true, message: '请输入入库数量', trigger: 'blur' }],
    purchase_price: [{ required: true, message: '请输入采购单价', trigger: 'blur' }],
    batch_no: [{ required: true, message: '请输入批次号', trigger: 'blur' }],
    expiry_date: [{ required: true, message: '请选择有效期', trigger: 'change' }],
    manufacturer: [{ required: true, message: '请输入生产厂家', trigger: 'blur' }]
  }

  // 禁用日期
  const disabledProductionDate = (time: Date) => {
    return time.getTime() > Date.now()
  }

  const disabledExpiryDate = (time: Date) => {
    if (!formData.value.production_date) {
      return time.getTime() < Date.now()
    }
    const productionTime = new Date(formData.value.production_date).getTime()
    return time.getTime() < productionTime || time.getTime() < Date.now()
  }

  // 搜索药品
  const searchDrugs = async (query: string) => {
    if (!query) {
      drugList.value = []
      return
    }

    drugLoading.value = true
    try {
      const res: any = await fetchGetDrugList({
        name: query,
        clinic_id: clinicId.value as any,
        status: 1,
        page: 1,
        size: 20
      })
      drugList.value = res.list || []
    } catch (error) {
      console.error('搜索药品失败:', error)
    } finally {
      drugLoading.value = false
    }
  }

  // 药品选择变化
  const handleDrugChange = (drugId: number) => {
    const drug = drugList.value.find((d) => d.id === drugId)
    if (drug) {
      formData.value.manufacturer = drug.manufacturer || ''
      formData.value.purchase_price = drug.purchase_price || undefined
      formData.value.sell_price = drug.sell_price || undefined
      formData.value.medicare_code = drug.medicare_code || ''
      formData.value.medicare_type = drug.medicare_type || ''
    }
  }

  // 提交入库
  const handleSubmit = async () => {
    if (!formRef.value) return

    await formRef.value.validate(async (valid) => {
      if (!valid) return

      submitLoading.value = true
      try {
        await fetchDrugStockIn({
          ...formData.value,
          clinic_id: clinicId.value,
          operator_id: operatorId.value
        })

        ElMessage.success('入库成功')
        dialogVisible.value = false
        emit('success')
      } catch (error: any) {
        console.error('入库失败:', error)
        ElMessage.error(error.response?.data?.msg || '入库失败')
      } finally {
        submitLoading.value = false
      }
    })
  }

  // 重置表单
  const handleClosed = () => {
    formRef.value?.resetFields()
    formData.value = {
      drug_id: undefined,
      quantity: 1,
      purchase_price: undefined,
      sell_price: undefined,
      batch_no: '',
      production_date: '',
      expiry_date: '',
      manufacturer: '',
      supplier: '',
      remark: '',
      medicare_code: '',
      medicare_type: ''
    }
    drugList.value = []
  }

  // 监听弹窗打开
  watch(
    () => props.visible,
    (val) => {
      if (val) {
        formRef.value?.clearValidate()
      }
    }
  )
</script>

<style scoped lang="scss">
  .drug-option {
    display: flex;
    justify-content: space-between;
    align-items: center;

    .drug-spec {
      color: #999;
      font-size: 12px;
      margin-left: 8px;
    }
  }
</style>
