<template>
  <ElDrawer
    v-model="dialogVisible"
    :title="dialogType === 'add' ? '新增就诊记录' : '就诊详情'"
    size="50%"
  >
    <ElScrollbar height="100%" view-style="height: 100%"
      ><ElForm
        ref="formRef"
        :model="formData"
        :rules="rules"
        label-width="100px"
        :disabled="dialogType === 'view'"
      >
        <ElFormItem label="患者" prop="patient_id">
          <ElSelect
            v-model="formData.patient_id"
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
                {{
                  (item.real_time_age ?? item.age) != null
                    ? String(item.real_time_age ?? item.age).padStart(2, '0') + '岁'
                    : ''
                }}
                {{ item.phone ? item.phone.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2') : '' }}
              </span>
            </ElOption>
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="主诉" prop="chief_complaint">
          <ElInput
            v-model="formData.chief_complaint"
            type="textarea"
            placeholder="请输入主诉"
            :rows="3"
          />
        </ElFormItem>
        <ElFormItem label="现病史" prop="present_illness">
          <ElInput
            v-model="formData.present_illness"
            type="textarea"
            placeholder="请输入现病史"
            :rows="3"
          />
        </ElFormItem>
        <ElFormItem label="诊断结果" prop="diagnosis">
          <ElInput
            v-model="formData.diagnosis"
            type="textarea"
            placeholder="请输入诊断结果"
            :rows="3"
          />
        </ElFormItem>
        <ElFormItem label="治疗方案" prop="treatment">
          <ElInput
            v-model="formData.treatment"
            type="textarea"
            placeholder="请输入治疗方案"
            :rows="3"
          />
        </ElFormItem>
        <ElFormItem label="护理记录" prop="nursing_record" v-if="dialogType === 'view'">
          <ElInput v-model="formData.nursing_record" type="textarea" :rows="3" disabled />
        </ElFormItem> </ElForm
    ></ElScrollbar>
    <template #footer v-if="dialogType !== 'view'">
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton type="primary" @click="handleSubmit">提交</ElButton>
    </template>
  </ElDrawer>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { fetchAddVisitRecord, fetchUpdateVisitRecord } from '@/api/patient'
  import { fetchGetPatientList } from '@/api/patient'

  interface Props {
    visible: boolean
    type: string
    visitData?: Record<string, any>
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit'): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()

  const patientList = ref<
    Array<{ id: number; name: string; phone?: string; age?: number; real_time_age?: number }>
  >([])

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  const dialogType = computed(() => props.type)
  const formRef = ref<FormInstance>()

  const formData = reactive({
    patient_id: undefined as number | undefined,
    chief_complaint: '',
    present_illness: '',
    diagnosis: '',
    treatment: '',
    nursing_record: ''
  })

  const rules: FormRules = {
    patient_id: [{ required: true, message: '请选择患者', trigger: 'change' }],
    chief_complaint: [{ required: true, message: '请输入主诉', trigger: 'blur' }]
  }

  const getPatientList = async () => {
    try {
      const res = await fetchGetPatientList({})
      patientList.value = res.list || []
    } catch (error) {
      console.error('获取患者列表失败:', error)
    }
  }

  watch(
    () => [props.visible, props.type, props.visitData],
    ([visible]) => {
      if (visible) {
        getPatientList()
        const isEdit = props.type !== 'add' && props.visitData
        Object.assign(formData, {
          patient_id: isEdit ? props.visitData?.patient_id : undefined,
          chief_complaint: isEdit ? props.visitData?.chief_complaint || '' : '',
          present_illness: isEdit ? props.visitData?.present_illness || '' : '',
          diagnosis: isEdit ? props.visitData?.diagnosis || '' : '',
          treatment: isEdit ? props.visitData?.treatment || '' : '',
          nursing_record: isEdit ? props.visitData?.nursing_record || '' : ''
        })
        nextTick(() => formRef.value?.clearValidate())
      }
    },
    { immediate: true }
  )

  const handleSubmit = async () => {
    if (!formRef.value) return
    await formRef.value.validate(async (valid) => {
      if (valid) {
        try {
          if (dialogType.value === 'add') {
            await fetchAddVisitRecord(formData)
            ElMessage.success('新增成功')
          } else {
            await fetchUpdateVisitRecord(props.visitData?.id, formData)
            ElMessage.success('更新成功')
          }
          dialogVisible.value = false
          emit('submit')
        } catch (error) {
          console.error('提交失败:', error)
        }
      }
    })
  }
</script>
