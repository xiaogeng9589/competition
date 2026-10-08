<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogType === 'add' ? '录入费用' : '编辑费用'"
    :width="dialogType === 'add' ? '500px' : '560px'"
    align-center
    :close-on-click-modal="false"
  >
    <!-- 新增模式 -->
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElForm
        v-if="dialogType === 'add'"
        ref="addFormRef"
        :model="addForm"
        :rules="addRules"
        label-width="80px"
      >
        <ElFormItem label="患者" prop="patient_id">
          <ElSelect
            v-model="addForm.patient_id"
            placeholder="请选择患者"
            filterable
            style="width: 100%"
          >
            <ElOption
              v-for="item in patientList"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            >
              <span>{{ item.name }}</span>
              <span style="margin-left: 8px; color: #909399; font-size: 12px">
                {{ formatPatientAge(item) }}
                {{ item.phone ? item.phone.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2') : '' }}
              </span>
            </ElOption>
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="诊疗项目">
          <ElSelect
            v-model="addForm.service_item_id"
            placeholder="可选，带入项目类别和参考价格"
            clearable
            filterable
            style="width: 100%"
            @change="selectService"
          >
            <ElOption
              v-for="item in serviceItems"
              :key="item.id"
              :label="`${item.name} · ¥${Number(item.price).toFixed(2)}`"
              :value="item.id"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="费用类型" prop="type">
          <ElSelect
            v-model="addForm.type"
            placeholder="请选择费用类型"
            style="width: 100%"
            @change="onTypeChange"
          >
            <ElOption label="挂号费" value="挂号费" />
            <ElOption label="诊疗费" value="诊疗费" />
            <ElOption label="检查费" value="检查费" />
            <ElOption label="药品费" value="药品费" />
            <ElOption label="护理费" value="护理费" />
            <ElOption label="其他" value="其他" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="金额" prop="amount">
          <ElInputNumber v-model="addForm.amount" :min="0" :precision="2" style="width: 100%" />
        </ElFormItem>
      </ElForm>

      <!-- 编辑模式 -->
      <template v-else>
        <!-- 费用基本信息（只读） -->
        <ElDescriptions :column="2" border size="small" class="mb-4">
          <ElDescriptionsItem label="患者">{{
            props.feeData?.patient?.name || '-'
          }}</ElDescriptionsItem>
          <ElDescriptionsItem label="费用类型">{{ props.feeData?.type || '-' }}</ElDescriptionsItem>
          <ElDescriptionsItem label="原始金额"
            >¥{{ props.feeData?.amount || '0.00' }}</ElDescriptionsItem
          >
          <ElDescriptionsItem label="当前减免"
            >¥{{ props.feeData?.discount || '0.00' }}</ElDescriptionsItem
          >
        </ElDescriptions>

        <ElTabs v-model="editTab">
          <!-- 金额调整 -->
          <ElTabPane label="金额调整" name="adjust">
            <ElForm ref="adjustFormRef" :model="adjustForm" :rules="adjustRules" label-width="90px">
              <ElFormItem label="调整后金额" prop="amount">
                <ElInputNumber
                  v-model="adjustForm.amount"
                  :min="0"
                  :precision="2"
                  style="width: 100%"
                />
              </ElFormItem>
            </ElForm>
          </ElTabPane>

          <!-- 费用减免 -->
          <ElTabPane label="费用减免" name="discount">
            <ElForm
              ref="discountFormRef"
              :model="discountForm"
              :rules="discountRules"
              label-width="90px"
            >
              <ElFormItem label="减免金额" prop="discount">
                <ElInputNumber
                  v-model="discountForm.discount"
                  :min="0"
                  :max="Number(props.feeData?.amount || 0)"
                  :precision="2"
                  style="width: 100%"
                />
              </ElFormItem>
              <ElFormItem label="减免原因" prop="discount_reason">
                <ElInput
                  v-model="discountForm.discount_reason"
                  type="textarea"
                  placeholder="请输入减免原因"
                  :rows="3"
                />
              </ElFormItem>
              <ElFormItem label="减免后金额">
                <span style="color: #f56c6c; font-weight: 600; font-size: 16px">
                  ¥{{ discountPreview }}
                </span>
              </ElFormItem>
            </ElForm>
          </ElTabPane>
        </ElTabs>
      </template></ElScrollbar
    >

    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton type="primary" @click="handleSubmit" :loading="submitting">提交</ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { fetchAddFee, fetchUpdateFee, fetchDiscountFee } from '@/api/finance'
  import { fetchGetPatientList } from '@/api/patient'
  import { fetchClinicServiceItems, type ClinicServiceItem } from '@/api/clinic-service-items'

  interface Props {
    visible: boolean
    type: string
    feeData?: Api.Finance.FeeItem | Record<string, any>
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit'): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  const patientList = ref<Api.Patient.PatientItem[]>([])
  const serviceItems = ref<ClinicServiceItem[]>([])
  const submitting = ref(false)
  const editTab = ref('adjust')

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  const dialogType = computed(() => props.type)

  // ========== 新增表单 ==========
  const addFormRef = ref<FormInstance>()
  const addForm = reactive({
    patient_id: undefined as number | undefined,
    service_item_id: undefined as number | undefined,
    type: '',
    amount: 0
  })
  const addRules: FormRules = {
    patient_id: [{ required: true, message: '请选择患者', trigger: 'change' }],
    type: [{ required: true, message: '请选择费用类型', trigger: 'change' }],
    amount: [{ required: true, message: '请输入金额', trigger: 'blur' }]
  }

  // ========== 金额调整表单 ==========
  const adjustFormRef = ref<FormInstance>()
  const adjustForm = reactive({ amount: 0 })
  const adjustRules: FormRules = {
    amount: [{ required: true, message: '请输入调整后金额', trigger: 'blur' }]
  }

  // ========== 减免表单 ==========
  const discountFormRef = ref<FormInstance>()
  const discountForm = reactive({
    discount: 0,
    discount_reason: ''
  })
  const discountRules: FormRules = {
    discount: [{ required: true, message: '请输入减免金额', trigger: 'blur' }],
    discount_reason: [{ required: true, message: '请输入减免原因', trigger: 'blur' }]
  }

  const discountPreview = computed(() => {
    const amount = Number(props.feeData?.amount || 0)
    const disc = Number(discountForm.discount || 0)
    return Math.max(amount - disc, 0).toFixed(2)
  })

  const formatPatientAge = (item: any) => {
    const age = item.real_time_age ?? item.age
    return age != null ? String(age).padStart(2, '0') + '岁' : ''
  }

  const loadPatientList = async () => {
    try {
      const res = await fetchGetPatientList({})
      patientList.value = res.list || []
    } catch (error) {
      console.error('获取患者列表失败:', error)
    }
  }
  const loadServiceItems = async () => {
    try {
      serviceItems.value = (await fetchClinicServiceItems(true)).list || []
    } catch {
      serviceItems.value = []
    }
  }
  const selectService = (id?: number) => {
    const item = serviceItems.value.find((service) => service.id === id)
    if (item) {
      addForm.type = item.type
      addForm.amount = Number(item.price)
    }
  }
  const onTypeChange = () => {
    const item = serviceItems.value.find((service) => service.id === addForm.service_item_id)
    if (item && item.type !== addForm.type) addForm.service_item_id = undefined
  }

  watch(
    () => [props.visible, props.type, props.feeData],
    ([visible]) => {
      if (visible) {
        editTab.value = 'adjust'
        if (props.type === 'add') {
          loadPatientList()
          loadServiceItems()
          Object.assign(addForm, {
            patient_id: undefined,
            service_item_id: undefined,
            type: '',
            amount: 0
          })
          nextTick(() => addFormRef.value?.clearValidate())
        } else if (props.feeData) {
          adjustForm.amount = Number(props.feeData.amount || 0)
          discountForm.discount = Number(props.feeData.discount || 0)
          discountForm.discount_reason = props.feeData.discount_reason || ''
          nextTick(() => {
            adjustFormRef.value?.clearValidate()
            discountFormRef.value?.clearValidate()
          })
        }
      }
    },
    { immediate: true }
  )

  const handleSubmit = async () => {
    if (submitting.value) return
    submitting.value = true

    try {
      if (dialogType.value === 'add') {
        await addFormRef.value?.validate()
        await fetchAddFee(addForm)
        ElMessage.success('录入成功')
      } else {
        const feeId = props.feeData?.id
        if (!feeId) {
          ElMessage.error('费用ID不存在')
          return
        }

        if (editTab.value === 'adjust') {
          await adjustFormRef.value?.validate()
          await fetchUpdateFee(feeId, { amount: adjustForm.amount })
          ElMessage.success('金额调整成功')
        } else {
          await discountFormRef.value?.validate()
          await fetchDiscountFee(feeId, {
            discount: discountForm.discount,
            discount_reason: discountForm.discount_reason
          })
          ElMessage.success('费用减免成功')
        }
      }
      dialogVisible.value = false
      emit('submit')
    } catch (error: any) {
      if (error !== false && error?.message) {
        console.error('提交失败:', error)
      }
    } finally {
      submitting.value = false
    }
  }
</script>
