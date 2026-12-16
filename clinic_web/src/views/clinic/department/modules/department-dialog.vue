<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogType === 'add' ? t('clinic.department.create') : t('clinic.department.edit')"
    width="500px"
    align-center
    :close-on-click-modal="false"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElForm ref="formRef" :model="formData" :rules="rules" label-width="80px">
        <ElFormItem
          v-if="workspace.type !== 'clinic'"
          :label="t('clinic.department.clinic')"
          prop="clinic_id"
        >
          <ElSelect
            v-model="formData.clinic_id"
            :placeholder="t('clinic.department.selectClinic')"
            style="width: 100%"
          >
            <ElOption
              v-for="item in clinicList"
              :key="item.id"
              :label="item.name"
              :value="item.id"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem :label="t('clinic.department.name')" prop="name">
          <ElInput v-model="formData.name" :placeholder="t('clinic.department.enterName')" />
        </ElFormItem>
        <ElFormItem :label="t('clinic.department.departmentDescription')" prop="description">
          <ElInput
            v-model="formData.description"
            type="textarea"
            :placeholder="t('clinic.department.enterDescription')"
            :rows="3"
          />
        </ElFormItem>
        <ElFormItem :label="t('clinic.department.sort')" prop="sort">
          <ElInputNumber v-model="formData.sort" :min="0" />
        </ElFormItem> </ElForm
    ></ElScrollbar>
    <template #footer>
      <ElButton @click="dialogVisible = false">{{ t('common.cancel') }}</ElButton>
      <ElButton type="primary" @click="handleSubmit">{{ t('table.form.submit') }}</ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { ref, computed, reactive, watch, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { fetchAddDepartment, fetchUpdateDepartment, fetchGetClinicList } from '@/api/clinic'
  import { useI18n } from 'vue-i18n'

  interface Props {
    visible: boolean
    type: string
    departmentData?: Record<string, any>
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit'): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()
  const { t } = useI18n()

  const workspace = useWorkspaceStore()
  const clinicList = ref<Array<{ id: number; name: string }>>([])

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  const dialogType = computed(() => props.type)
  const formRef = ref<FormInstance>()

  const formData = reactive({
    clinic_id: undefined as number | undefined,
    name: '',
    description: '',
    sort: 0
  })

  const rules = computed<FormRules>(() => ({
    clinic_id: [
      { required: true, message: t('clinic.department.selectClinic'), trigger: 'change' }
    ],
    name: [{ required: true, message: t('clinic.department.enterName'), trigger: 'blur' }]
  }))

  const getClinicList = async () => {
    try {
      const res = await fetchGetClinicList()
      clinicList.value = res.list || []
    } catch (error) {
      console.error('获取诊所列表失败:', error)
    }
  }

  watch(
    () => [props.visible, props.type, props.departmentData],
    ([visible]) => {
      if (visible) {
        if (workspace.type !== 'clinic') void getClinicList()
        const isEdit = props.type === 'edit' && props.departmentData
        Object.assign(formData, {
          clinic_id:
            workspace.type === 'clinic'
              ? workspace.current?.clinic_id
              : isEdit
                ? props.departmentData?.clinic_id
                : undefined,
          name: isEdit ? props.departmentData?.name || '' : '',
          description: isEdit ? props.departmentData?.description || '' : '',
          sort: isEdit ? props.departmentData?.sort || 0 : 0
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
            await fetchAddDepartment(formData)
            ElMessage.success(t('clinic.department.createSuccess'))
          } else {
            await fetchUpdateDepartment(props.departmentData?.id, formData)
            ElMessage.success(t('clinic.department.updateSuccess'))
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
