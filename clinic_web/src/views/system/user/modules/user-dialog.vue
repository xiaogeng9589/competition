<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogType === 'add' ? '添加人员' : '编辑人员'"
    width="720px"
    align-center
    :close-on-click-modal="false"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><ElForm ref="formRef" :model="formData" :rules="rules" label-width="90px">
        <div class="basic-grid">
          <ElFormItem label="用户名" prop="username">
            <ElInput v-model.trim="formData.username" placeholder="请输入用户名" />
          </ElFormItem>
          <ElFormItem label="真实姓名" prop="real_name">
            <ElInput v-model.trim="formData.real_name" placeholder="请输入真实姓名" />
          </ElFormItem>
          <ElFormItem label="手机号" prop="phone">
            <ElInput v-model.trim="formData.phone" placeholder="请输入手机号" />
          </ElFormItem>
          <ElFormItem label="性别" prop="gender">
            <ElSelect v-model="formData.gender">
              <ElOption label="未知" :value="0" />
              <ElOption label="男" :value="1" />
              <ElOption label="女" :value="2" />
            </ElSelect>
          </ElFormItem>
          <ElFormItem label="密码" :prop="dialogType === 'add' ? 'password' : ''" class="full-row">
            <ElInput
              v-model="formData.password"
              type="password"
              show-password
              :placeholder="dialogType === 'add' ? '请输入密码' : '留空则不修改密码'"
            />
          </ElFormItem>
        </div>

        <ElDivider content-position="left">门店岗位</ElDivider>
        <div
          v-for="(membership, index) in formData.memberships"
          :key="index"
          class="membership-row"
        >
          <ElFormItem
            label="门店"
            :prop="`memberships.${index}.clinic_id`"
            :rules="[{ required: true, message: '请选择门店', trigger: 'change' }]"
          >
            <ElSelect
              v-model="membership.clinic_id"
              placeholder="请选择门店"
              @change="membership.role_id = undefined"
            >
              <ElOption
                v-for="clinic in clinicList"
                :key="clinic.id"
                :value="clinic.id"
                :label="clinic.name"
              />
            </ElSelect>
          </ElFormItem>
          <ElFormItem
            label="岗位"
            :prop="`memberships.${index}.role_id`"
            :rules="[{ required: true, message: '请选择岗位', trigger: 'change' }]"
          >
            <ElSelect
              v-model="membership.role_id"
              placeholder="请选择岗位"
              :disabled="!membership.clinic_id"
            >
              <ElOption
                v-for="role in rolesForClinic(membership.clinic_id)"
                :key="role.id"
                :value="role.id"
                :label="role.name"
              />
            </ElSelect>
          </ElFormItem>
        </div> </ElForm
    ></ElScrollbar>
    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton type="primary" @click="handleSubmit">保存</ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import {
    fetchGetClinicList,
    fetchGetRoleList,
    fetchAddUser,
    fetchUpdateUser
  } from '@/api/system-manage'

  interface MembershipForm {
    clinic_id?: number
    role_id?: number
  }

  interface Props {
    visible: boolean
    type: string
    userData?: Partial<Api.SystemManage.UserListItem>
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit'): void
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()
  const formRef = ref<FormInstance>()
  const clinicList = ref<Array<{ id: number; name: string }>>([])
  const roleList = ref<Api.SystemManage.RoleListItem[]>([])

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })
  const dialogType = computed(() => props.type)

  const formData = reactive({
    username: '',
    real_name: '',
    phone: '',
    gender: 1,
    password: '',
    memberships: [{ clinic_id: undefined, role_id: undefined }] as MembershipForm[]
  })

  const rules: FormRules = {
    username: [
      { required: true, message: '请输入用户名', trigger: 'blur' },
      { min: 2, max: 20, message: '长度在 2 到 20 个字符', trigger: 'blur' }
    ],
    real_name: [{ required: true, message: '请输入真实姓名', trigger: 'blur' }],
    phone: [
      { required: true, message: '请输入手机号', trigger: 'blur' },
      { pattern: /^1[3-9]\d{9}$/, message: '请输入正确的手机号格式', trigger: 'blur' }
    ],
    password: [
      { required: true, message: '请输入密码', trigger: 'blur' },
      { min: 6, message: '密码长度至少为 6 个字符', trigger: 'blur' }
    ]
  }

  const rolesForClinic = (clinicId?: number) =>
    roleList.value.filter(
      (role) => role.is_assignable !== false && (!role.clinic_id || role.clinic_id === clinicId)
    )

  const loadOptions = async () => {
    const [clinicResponse, roleResponse] = await Promise.all([
      fetchGetClinicList({ size: 200 }),
      fetchGetRoleList({ size: 200 })
    ])
    clinicList.value = (clinicResponse as any)?.list || []
    roleList.value = (roleResponse as any)?.list || []
  }

  const initFormData = () => {
    const row = props.type === 'edit' ? props.userData : undefined
    const memberships = (row?.clinics || []).map((clinic: any) => ({
      clinic_id: clinic.id,
      role_id: Number(clinic.pivot?.role_id)
    }))
    const primary = (row?.clinics || []).find((clinic: any) => clinic.pivot?.is_primary)
    const selected =
      memberships.find((membership) => membership.clinic_id === primary?.id) || memberships[0]
    Object.assign(formData, {
      username: row?.username || '',
      real_name: row?.real_name || '',
      phone: row?.phone || '',
      gender: Number(row?.gender ?? 1),
      password: '',
      memberships: [selected || { clinic_id: undefined, role_id: undefined }]
    })
  }

  watch(
    () => [props.visible, props.type, props.userData],
    async ([visible]) => {
      if (!visible) return
      await loadOptions()
      initFormData()
      nextTick(() => formRef.value?.clearValidate())
    },
    { immediate: true }
  )

  const handleSubmit = async () => {
    if (!formRef.value) return
    await formRef.value.validate()
    const submitData = {
      username: formData.username,
      real_name: formData.real_name,
      phone: formData.phone,
      gender: Number(formData.gender),
      memberships: formData.memberships.map((membership) => ({
        clinic_id: membership.clinic_id,
        role_id: membership.role_id,
        is_primary: true
      })),
      ...(formData.password ? { password: formData.password } : {})
    }

    if (dialogType.value === 'add') {
      await fetchAddUser(submitData)
      ElMessage.success('添加成功')
    } else if (props.userData?.id) {
      await fetchUpdateUser(props.userData.id, submitData)
      ElMessage.success('更新成功')
    }
    dialogVisible.value = false
    emit('submit')
  }
</script>

<style scoped lang="scss">
  .basic-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    column-gap: 18px;
  }

  .full-row {
    grid-column: 1 / -1;
  }

  .membership-row {
    display: grid;
    grid-template-columns: minmax(180px, 1fr) minmax(180px, 1fr);
    gap: 10px;
    align-items: start;
    padding: 12px 10px 0;
    margin-bottom: 10px;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 8px;
  }

  .membership-row :deep(.el-form-item__label) {
    width: auto !important;
    padding-right: 8px;
  }
</style>
