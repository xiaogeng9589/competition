<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogType === 'add' ? '新增药品' : '编辑药品'"
    width="50%"
    align-center
    :close-on-click-modal="false"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElForm ref="formRef" :model="formData" :rules="rules" label-width="100px">
        <ElRow :gutter="20">
          <ElCol :span="12">
            <ElFormItem label="药品名称" prop="name">
              <ElInput v-model="formData.name" placeholder="请输入药品名称" />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="规格" prop="spec">
              <ElInput v-model="formData.spec" placeholder="请输入规格" />
            </ElFormItem>
          </ElCol>
        </ElRow>
        <ElRow :gutter="20">
          <ElCol :span="12">
            <ElFormItem label="生产厂家" prop="manufacturer">
              <ElInput v-model="formData.manufacturer" placeholder="请输入生产厂家" />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="批号" prop="batch_no">
              <ElInput v-model="formData.batch_no" placeholder="请输入批号" />
            </ElFormItem>
          </ElCol>
        </ElRow>
        <ElRow :gutter="20">
          <ElCol :span="12">
            <ElFormItem label="有效期" prop="expiry_date">
              <ElDatePicker v-model="formData.expiry_date" type="date" placeholder="请选择有效期" />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="药品类型" prop="type">
              <ElInput v-model="formData.type" placeholder="请输入药品类型" />
            </ElFormItem>
          </ElCol>
        </ElRow>
        <ElRow :gutter="20">
          <ElCol :span="12">
            <ElFormItem label="所属诊所" prop="clinic_id">
              <ElSelect v-model="formData.clinic_id" placeholder="请选择诊所">
                <ElOption
                  v-for="clinic in clinicList"
                  :key="clinic.id"
                  :value="clinic.id"
                  :label="clinic.name"
                />
              </ElSelect>
            </ElFormItem>
          </ElCol>
        </ElRow>
        <ElRow :gutter="20">
          <ElCol :span="12">
            <ElFormItem label="进价" prop="purchase_price">
              <ElInput
                v-model.number="formData.purchase_price"
                type="number"
                placeholder="请输入进价"
                min="0"
                step="0.01"
              />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="售价" prop="sell_price">
              <ElInput
                v-model.number="formData.sell_price"
                type="number"
                placeholder="请输入售价"
                min="0"
                step="0.01"
              />
            </ElFormItem>
          </ElCol>
        </ElRow>
        <ElRow :gutter="20">
          <ElCol :span="12">
            <ElFormItem label="库存" prop="stock">
              <ElInput
                v-model.number="formData.stock"
                type="number"
                placeholder="请输入库存"
                min="0"
                step="1"
              />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="预警库存" prop="warning_stock">
              <ElInput
                v-model.number="formData.warning_stock"
                type="number"
                placeholder="请输入预警库存"
                min="0"
                step="1"
              />
            </ElFormItem>
          </ElCol>
        </ElRow> </ElForm
    ></ElScrollbar>
    <template #footer>
      <div class="dialog-footer">
        <ElButton @click="dialogVisible = false">取消</ElButton>
        <ElButton type="primary" @click="handleSubmit">提交</ElButton>
      </div>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { fetchAddDrug, fetchUpdateDrug } from '@/api/drug'
  import { fetchGetClinicList } from '@/api/system-manage'

  interface DrugData {
    id?: number
    name: string
    spec: string
    manufacturer: string
    batch_no: string
    expiry_date: string
    purchase_price: number
    sell_price: number
    stock: number
    type: string
    warning_stock: number
    clinic_id?: number
    status?: number
  }

  interface Props {
    visible: boolean
    type: string
    drugData?: Partial<DrugData>
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit'): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  // 对话框显示控制
  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  const dialogType = computed(() => props.type)
  // 诊所列表数据
  const clinicList = ref<Array<{ id: number; name: string }>>([])

  // 表单实例
  const formRef = ref<FormInstance>()

  // 表单数据
  const formData = reactive<DrugData>({
    name: '',
    spec: '',
    manufacturer: '',
    batch_no: '',
    expiry_date: '',
    purchase_price: 0,
    sell_price: 0,
    stock: 0,
    type: '',
    warning_stock: 0,
    clinic_id: undefined
  })

  // 表单验证规则
  const rules: FormRules = {
    name: [{ required: true, message: '请输入药品名称', trigger: 'blur' }],
    spec: [{ required: true, message: '请输入规格', trigger: 'blur' }],
    purchase_price: [
      { required: true, message: '请输入进价', trigger: 'blur' },
      { type: 'number', min: 0, message: '进价必须大于等于 0', trigger: 'blur' }
    ],
    sell_price: [
      { required: true, message: '请输入售价', trigger: 'blur' },
      { type: 'number', min: 0, message: '售价必须大于等于 0', trigger: 'blur' }
    ],
    stock: [
      { required: true, message: '请输入库存', trigger: 'blur' },
      { type: 'number', min: 0, message: '库存必须大于等于 0', trigger: 'blur' }
    ],
    warning_stock: [
      { required: true, message: '请输入预警库存', trigger: 'blur' },
      { type: 'number', min: 0, message: '预警库存必须大于等于 0', trigger: 'blur' }
    ],
    clinic_id: [{ required: true, message: '请选择诊所', trigger: 'blur' }]
  }

  /**
   * 初始化表单数据
   * 根据对话框类型（新增/编辑）填充表单
   */
  const initFormData = () => {
    const isEdit = props.type === 'edit' && props.drugData
    const row = props.drugData

    Object.assign(formData, {
      name: isEdit && row ? row.name || '' : '',
      spec: isEdit && row ? row.spec || '' : '',
      manufacturer: isEdit && row ? row.manufacturer || '' : '',
      batch_no: isEdit && row ? row.batch_no || '' : '',
      expiry_date: isEdit && row ? row.expiry_date || '' : '',
      purchase_price: isEdit && row && row.purchase_price !== undefined ? row.purchase_price : 0,
      sell_price: isEdit && row && row.sell_price !== undefined ? row.sell_price : 0,
      stock: isEdit && row && row.stock !== undefined ? row.stock : 0,
      type: isEdit && row ? row.type || '' : '',
      warning_stock: isEdit && row && row.warning_stock !== undefined ? row.warning_stock : 0,
      clinic_id: isEdit && row && row.clinic_id !== undefined ? row.clinic_id : undefined
    })
  }

  const getClinicList = async () => {
    try {
      const response: any = await fetchGetClinicList()
      console.log('获取诊所列表成功:', response)
      // 处理响应格式
      clinicList.value = response.list || response || []
    } catch (error) {
      console.error('获取诊所列表失败:', error)
    }
  }
  /**
   * 监听对话框状态变化
   * 当对话框打开时初始化表单数据并清除验证状态
   */
  watch(
    () => [props.visible, props.type, props.drugData],
    ([visible]) => {
      if (visible) {
        // 初始化表单数据
        initFormData()
        // 获取诊所列表
        getClinicList()
        nextTick(() => {
          formRef.value?.clearValidate()
        })
      }
    },
    { immediate: true }
  )

  /**
   * 提交表单
   * 验证通过后触发提交事件
   */
  const handleSubmit = async () => {
    if (!formRef.value) return

    // 确保数字字段的值正确
    formData.purchase_price = Number(formData.purchase_price) || 0
    formData.sell_price = Number(formData.sell_price) || 0
    formData.stock = Number(formData.stock) || 0
    formData.warning_stock = Number(formData.warning_stock) || 0

    await formRef.value.validate(async (valid) => {
      if (valid) {
        console.log('提交的表单数据:', formData)
        try {
          if (dialogType.value === 'add') {
            // 调用添加药品 API
            await fetchAddDrug(formData)
            ElMessage.success('添加成功')
          } else {
            // 调用更新药品 API
            const drugId = props.drugData?.id
            if (!drugId) {
              ElMessage.error('药品ID不存在')
              return
            }
            await fetchUpdateDrug(drugId, formData)
            ElMessage.success('更新成功')
          }
          dialogVisible.value = false
          emit('submit')
        } catch (error) {
          console.error('提交失败:', error)
          ElMessage.error(dialogType.value === 'add' ? '添加失败' : '更新失败')
        }
      }
    })
  }
</script>

<style scoped>
  .dialog-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
  }
</style>
