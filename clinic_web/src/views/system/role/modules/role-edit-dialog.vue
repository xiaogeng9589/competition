<template>
  <ElDialog
    v-model="visible"
    :title="dialogType === 'add' ? t('identity.add') : t('identity.edit')"
    width="480px"
    align-center
    :close-on-click-modal="false"
    @close="handleClose"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElAlert
        :title="t('identity.codeHint')"
        type="info"
        :closable="false"
        show-icon
        class="identity-hint" />
      <ElForm ref="formRef" :model="form" :rules="rules" label-width="100px">
        <ElFormItem :label="t('identity.clinic')" prop="clinic_id">
          <ElSelect v-model="form.clinic_id" :placeholder="t('identity.selectClinic')" filterable>
            <ElOption
              v-for="clinic in clinicOptions"
              :key="clinic.id"
              :label="clinic.name"
              :value="clinic.id"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem :label="t('identity.name')" prop="name">
          <ElInput v-model.trim="form.name" :placeholder="t('identity.namePlaceholder')" />
        </ElFormItem>
        <ElFormItem :label="t('identity.description')" prop="description">
          <ElInput
            v-model.trim="form.description"
            type="textarea"
            :rows="3"
            :placeholder="t('identity.descriptionPlaceholder')"
          />
        </ElFormItem> </ElForm
    ></ElScrollbar>
    <template #footer>
      <ElButton @click="handleClose">{{ t('identity.cancel') }}</ElButton>
      <ElButton type="primary" @click="handleSubmit">{{ t('identity.save') }}</ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import type { FormInstance, FormRules } from 'element-plus'
  import { useI18n } from 'vue-i18n'
  import { fetchAddRole, fetchUpdateRole } from '@/api/role'
  import { useWorkspaceStore } from '@/store/modules/workspace'

  type RoleListItem = Api.SystemManage.RoleListItem

  interface Props {
    modelValue: boolean
    dialogType: 'add' | 'edit'
    roleData?: RoleListItem
  }

  interface Emits {
    (e: 'update:modelValue', value: boolean): void
    (e: 'success'): void
  }

  const props = withDefaults(defineProps<Props>(), {
    modelValue: false,
    dialogType: 'add',
    roleData: undefined
  })
  const emit = defineEmits<Emits>()
  const { t } = useI18n()
  const workspaceStore = useWorkspaceStore()
  const formRef = ref<FormInstance>()
  const clinicOptions = computed(() =>
    workspaceStore.workspaces
      .filter((workspace) => workspace.type === 'clinic' && workspace.clinic_id)
      .map((workspace) => ({ id: Number(workspace.clinic_id), name: workspace.name }))
  )

  const visible = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value)
  })

  const rules = reactive<FormRules>({
    clinic_id: [{ required: true, message: t('identity.selectClinic'), trigger: 'change' }],
    name: [
      { required: true, message: t('identity.namePlaceholder'), trigger: 'blur' },
      { min: 2, max: 20, message: t('identity.nameLength'), trigger: 'blur' }
    ]
  })

  const form = reactive({
    id: 0,
    clinic_id: undefined as number | undefined,
    name: '',
    description: ''
  })

  const initForm = () => {
    const role = props.dialogType === 'edit' ? props.roleData : undefined
    Object.assign(form, {
      id: role?.id || 0,
      clinic_id: role?.clinic_id || clinicOptions.value[0]?.id,
      name: role?.name || '',
      description: role?.description || ''
    })
  }

  watch(
    () => props.modelValue,
    (opened) => opened && initForm()
  )

  const handleClose = () => {
    visible.value = false
    formRef.value?.resetFields()
  }

  const handleSubmit = async () => {
    if (!formRef.value || !form.clinic_id) return
    await formRef.value.validate()
    const payload = {
      clinic_id: form.clinic_id,
      name: form.name,
      description: form.description
    }
    if (props.dialogType === 'add') {
      await fetchAddRole(payload)
    } else {
      await fetchUpdateRole(form.id, payload)
    }
    ElMessage.success(t('identity.saveSuccess'))
    emit('success')
    handleClose()
  }
</script>

<style scoped>
  .identity-hint {
    margin-bottom: 18px;
  }
</style>
