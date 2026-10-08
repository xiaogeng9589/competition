<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogType === 'add' ? '新增患者' : dialogType === 'edit' ? '编辑患者' : '患者详情'"
    width="600px"
    align-center
    :close-on-click-modal="false"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElForm
        ref="formRef"
        :model="formData"
        :rules="rules"
        label-width="80px"
        :disabled="dialogType === 'view'"
      >
        <ElRow :gutter="20">
          <ElCol :span="12">
            <ElFormItem label="姓名" prop="name">
              <ElInput v-model="formData.name" placeholder="请输入姓名" />
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="性别" prop="gender">
              <ElRadioGroup v-model="formData.gender">
                <ElRadio :value="1">男</ElRadio>
                <ElRadio :value="2">女</ElRadio>
              </ElRadioGroup>
            </ElFormItem>
          </ElCol>
        </ElRow>
        <ElRow :gutter="20">
          <ElCol :span="12">
            <ElFormItem label="出生日期" prop="birthDate">
              <div style="display: flex; align-items: center; gap: 8px; width: 100%">
                <DateScrollPicker v-model="formData.birthDate" :disabled="dialogType === 'view'" />
                <span
                  v-if="calculatedAge !== null"
                  style="white-space: nowrap; color: #606266; font-size: 13px"
                >
                  {{ calculatedAge }}岁
                </span>
              </div>
            </ElFormItem>
          </ElCol>
          <ElCol :span="12">
            <ElFormItem label="手机号" prop="phone">
              <ElInput v-model="formData.phone" placeholder="请输入手机号" maxlength="11" />
            </ElFormItem>
          </ElCol>
        </ElRow>
        <ElFormItem label="身份证号" prop="id_card">
          <ElInput v-model="formData.id_card" placeholder="请输入身份证号" />
        </ElFormItem>
        <ElFormItem label="地址" prop="address">
          <div style="display: flex; gap: 8px; width: 100%">
            <ElCascader
              ref="regionCascaderRef"
              v-model="formData.regionCode"
              :options="regionOptions"
              :props="{ expandTrigger: 'hover' }"
              placeholder="省/市/区"
              clearable
              style="flex: 1"
              @change="handleRegionChange"
            />
            <ElInput
              v-model="formData.addressDetail"
              placeholder="详细地址（街道/门牌号）"
              style="flex: 1"
            />
          </div>
        </ElFormItem>
        <ElFormItem label="过敏史" prop="allergy_history">
          <ElInput
            v-model="formData.allergy_history"
            type="textarea"
            placeholder="请输入过敏史"
            :rows="2"
          />
        </ElFormItem>
        <ElFormItem label="病史" prop="past_history">
          <ElInput
            v-model="formData.past_history"
            type="textarea"
            placeholder="请输入病史"
            :rows="2"
          />
        </ElFormItem> </ElForm
    ></ElScrollbar>
    <template #footer v-if="dialogType !== 'view'">
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton type="primary" @click="handleSubmit">提交</ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { fetchAddPatient, fetchUpdatePatient } from '@/api/patient'
  import DateScrollPicker from '@/components/core/forms/DateScrollPicker.vue'
  import { regionData, codeToText } from 'element-china-area-data'
  import { useWorkspaceStore } from '@/store/modules/workspace'

  interface Props {
    visible: boolean
    type: string
    patientData?: Record<string, any>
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
  const regionCascaderRef = ref<any>(null)

  const formData = reactive({
    name: '',
    gender: 1,
    birthDate: null as string | null,
    phone: '',
    id_card: '',
    regionCode: [] as string[],
    addressDetail: '',
    allergy_history: '',
    past_history: ''
  })

  // 根据出生日期计算年龄
  const calculatedAge = computed(() => {
    if (!formData.birthDate) return null
    const birth = new Date(formData.birthDate)
    const today = new Date()
    let age = today.getFullYear() - birth.getFullYear()
    const monthDiff = today.getMonth() - birth.getMonth()
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
      age--
    }
    return age >= 0 ? age : null
  })

  const regionOptions = regionData

  // 地区选择变化 - 选完自动收起
  const handleRegionChange = () => {
    nextTick(() => {
      regionCascaderRef.value?.togglePopperVisible(false)
    })
  }

  // 拼接完整地址
  const getFullAddress = () => {
    const parts = formData.regionCode.map((code) => (codeToText as any)[code] || '')
    const region = parts.filter(Boolean).join('')
    return region + (formData.addressDetail || '')
  }

  // 从完整地址解析（编辑时回显用）
  const parseAddress = (address: string) => {
    // 简单处理：编辑时地址放到详细地址中
    formData.regionCode = []
    formData.addressDetail = address || ''
  }

  const rules: FormRules = {
    name: [{ required: true, message: '请输入姓名', trigger: 'blur' }],
    gender: [{ required: true, message: '请选择性别', trigger: 'change' }],
    birthDate: [{ required: true, message: '请选择出生日期', trigger: 'change' }],
    phone: [
      { required: true, message: '请输入手机号', trigger: 'blur' },
      { pattern: /^1[3-9]\d{9}$/, message: '请输入正确的手机号', trigger: 'blur' }
    ]
  }

  watch(
    () => [props.visible, props.type, props.patientData],
    ([visible]) => {
      if (visible) {
        const isEdit = props.type !== 'add' && props.patientData
        Object.assign(formData, {
          name: isEdit ? props.patientData?.name || '' : '',
          gender: isEdit ? props.patientData?.gender || 1 : 1,
          birthDate: isEdit ? props.patientData?.birth_date || null : null,
          phone: isEdit ? props.patientData?.phone || '' : '',
          id_card: isEdit ? props.patientData?.id_card || '' : '',
          regionCode: [],
          addressDetail: '',
          allergy_history: isEdit ? props.patientData?.allergy_history || '' : '',
          past_history: isEdit ? props.patientData?.past_history || '' : ''
        })
        if (isEdit && props.patientData?.address) {
          parseAddress(props.patientData.address)
        }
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
          const workspaceStore = useWorkspaceStore()
          const clinicId = workspaceStore.current?.clinic_id

          const submitData: any = {
            name: formData.name,
            gender: formData.gender,
            age: calculatedAge.value ?? 0,
            birth_date: formData.birthDate || undefined,
            phone: formData.phone,
            id_card: formData.id_card || undefined,
            address: getFullAddress() || undefined,
            allergy_history: formData.allergy_history || undefined,
            past_history: formData.past_history || undefined,
            clinic_id: clinicId
          }

          if (dialogType.value === 'add') {
            await fetchAddPatient(submitData)
            ElMessage.success('新增成功')
          } else {
            await fetchUpdatePatient(props.patientData?.id, submitData)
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
