<template>
  <ElDialog
    v-model="dialogVisible"
    :title="title"
    width="30%"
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
        <ElFormItem label="用户名" prop="username">
          <ElInput v-model="formData.username" placeholder="请输入用户名" />
        </ElFormItem>
        <ElFormItem label="真实姓名" prop="real_name">
          <ElInput v-model="formData.real_name" placeholder="请输入真实姓名" />
        </ElFormItem>
        <ElFormItem label="手机号" prop="phone">
          <ElInput v-model="formData.phone" placeholder="请输入手机号" />
        </ElFormItem>
        <ElFormItem label="性别" prop="gender">
          <ElSelect v-model="formData.gender">
            <ElOption label="未知" :value="0" />
            <ElOption label="男" :value="1" />
            <ElOption label="女" :value="2" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="诊所" prop="clinic_id">
          <ElSelect v-model="formData.clinic_id" placeholder="请选择诊所" clearable>
            <ElOption :value="0" label="无" />
            <ElOption
              v-for="clinic in clinicList"
              :key="clinic.id"
              :value="clinic.id"
              :label="clinic.name"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="角色" prop="role_id">
          <ElSelect v-model="formData.role_id" placeholder="请选择角色" clearable>
            <ElOption v-for="role in roleList" :key="role.id" :value="role.id" :label="role.name" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem
          v-if="dialogType !== 'view'"
          label="密码"
          :prop="dialogType === 'add' ? 'password' : ''"
        >
          <ElInput
            v-model="formData.password"
            type="password"
            :placeholder="dialogType === 'add' ? '请输入密码' : '请输入新密码（留空则不修改）'"
          />
        </ElFormItem> </ElForm
    ></ElScrollbar>
    <template #footer>
      <div class="dialog-footer">
        <ElButton @click="dialogVisible = false">{{
          dialogType === 'view' ? '关闭' : '取消'
        }}</ElButton>
        <ElButton v-if="dialogType !== 'view'" type="primary" @click="handleSubmit">提交</ElButton>
      </div>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import {
    fetchGetClinicList,
    fetchGetRoleList,
    fetchAddUser,
    fetchUpdateUser
  } from '@/api/system-manage'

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

  // 诊所列表数据
  const clinicList = ref<Array<{ id: number; name: string }>>([])
  // 角色列表数据
  const roleList = ref<Array<{ id: number; name: string }>>([])

  // 对话框显示控制
  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  const dialogType = computed(() => props.type)

  const title = computed(() => {
    switch (props.type) {
      case 'add':
        return '添加用户'
      case 'edit':
        return '编辑用户'
      case 'view':
        return '用户详情'
      default:
        return '用户'
    }
  })

  // 表单实例
  const formRef = ref<FormInstance>()

  // 表单数据
  const formData = reactive({
    username: '',
    real_name: '',
    phone: '',
    gender: 0, // 0-未知，1-男，2-女
    clinic_id: null as number | null,
    role_id: null as number | null,
    password: ''
  })

  // 表单验证规则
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
    gender: [{ required: true, message: '请选择性别', trigger: 'blur' }],
    clinic_id: [{ required: true, message: '请选择诊所', trigger: 'blur' }],
    role_id: [{ required: true, message: '请选择角色', trigger: 'blur' }],
    password: [
      { required: true, message: '请输入密码', trigger: 'blur' },
      { min: 6, message: '密码长度至少为 6 个字符', trigger: 'blur' }
    ]
  }

  /**
   * 获取诊所列表
   */
  const getClinicList = async () => {
    try {
      const response = await fetchGetClinicList()
      // API 直接返回数组
      clinicList.value = (response as any)?.list || []
    } catch (error) {
      console.error('获取诊所列表失败:', error)
    }
  }

  /**
   * 获取角色列表
   */
  const getRoleList = async () => {
    try {
      const response = await fetchGetRoleList()
      // API 直接返回数组
      roleList.value = (response as any)?.list || []
    } catch (error) {
      console.error('获取角色列表失败:', error)
    }
  }

  /**
   * 初始化表单数据
   * 根据对话框类型（新增/编辑）填充表单
   */
  const initFormData = () => {
    // edit 或 view 都需要填充数据
    const hasData = (props.type === 'edit' || props.type === 'view') && props.userData
    const row = props.userData

    // 处理性别值，确保为整数类型
    let genderValue = 0 // 默认未知
    if (hasData && row && row.gender !== undefined) {
      genderValue = Number(row.gender) || 0
    }

    Object.assign(formData, {
      username: hasData && row ? row.username || '' : '',
      real_name: hasData && row ? row.real_name || '' : '',
      phone: hasData && row ? row.phone || '' : '',
      // 设置性别值（整数类型）
      gender: genderValue,
      // 处理诊所ID
      clinic_id: hasData && row && typeof row.clinic === 'object' ? row.clinic.id : null,
      // 处理角色ID
      role_id: hasData && row && typeof row.role === 'object' ? row.role.id : null,
      // 密码字段：编辑时清空，添加时留空
      password: ''
    })
  }

  /**
   * 监听对话框状态变化
   * 当对话框打开时初始化表单数据并清除验证状态
   */
  watch(
    () => [props.visible, props.type, props.userData],
    ([visible]) => {
      if (visible) {
        // 获取诊所和角色数据
        getClinicList()
        getRoleList()
        // 初始化表单数据
        initFormData()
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

    await formRef.value.validate(async (valid) => {
      if (valid) {
        console.log('提交的表单数据:', formData)
        try {
          // 构建提交数据，确保性别为整数类型
          const submitData = {
            ...formData,
            gender: Number(formData.gender) // 转换为整数
          }

          if (dialogType.value === 'add') {
            // 添加用户
            await fetchAddUser(submitData)
            ElMessage.success('添加成功')
          } else {
            // 更新用户：如果密码为空，则不包含在提交数据中
            const userId = props.userData?.id
            if (!userId) {
              ElMessage.error('用户ID不存在')
              return
            }
            // 如果密码为空，创建新对象排除密码字段
            const updateData = submitData.password
              ? submitData
              : { ...submitData, password: undefined }
            await fetchUpdateUser(userId, updateData)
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
