<!-- 个人中心页面 -->
<template>
  <div
    :class="
      embedded
        ? 'w-full bg-transparent border-none shadow-none'
        : 'w-full min-h-full p-0 bg-transparent border-none shadow-none overflow-y-auto'
    "
  >
    <div class="relative flex flex-wrap gap-5 mt-2.5 lg:flex-nowrap lg:justify-between">
      <div class="w-full lg:w-112 lg:flex-shrink-0">
        <div class="art-card-sm relative p-9 pb-6 overflow-hidden text-center">
          <img class="absolute top-0 left-0 w-full h-50 object-cover" src="@imgs/user/bg.webp" />
          <img
            class="relative z-10 w-20 h-20 mt-30 mx-auto object-cover border-2 border-white rounded-full"
            src="@imgs/user/avatar.webp"
          />
          <h2 class="mt-5 text-xl font-normal">{{ userInfo.real_name || userInfo.username }}</h2>
          <p class="mt-5 text-sm">{{ roleLabel }}</p>
          <div class="w-75 mx-auto mt-7.5 text-left">
            <div class="mt-2.5">
              <ArtSvgIcon icon="ri:user-3-line" class="text-g-700" />
              <span class="ml-2 text-sm">{{ userInfo.username }}</span>
            </div>
            <div class="mt-2.5" v-if="userInfo.phone">
              <ArtSvgIcon icon="ri:phone-line" class="text-g-700" />
              <span class="ml-2 text-sm">{{ userInfo.phone }}</span>
            </div>
            <div class="mt-2.5" v-if="userInfo.clinic?.name">
              <ArtSvgIcon icon="ri:hospital-line" class="text-g-700" />
              <span class="ml-2 text-sm">{{ userInfo.clinic.name }}</span>
            </div>
            <div class="mt-2.5" v-if="userInfo.department?.name">
              <ArtSvgIcon icon="ri:map-pin-line" class="text-g-700" />
              <span class="ml-2 text-sm">{{ userInfo.department.name }}</span>
            </div>
            <div class="mt-2.5" v-if="userInfo.last_login_time">
              <ArtSvgIcon icon="ri:time-line" class="text-g-700" />
              <span class="ml-2 text-sm">上次登录: {{ userInfo.last_login_time }}</span>
            </div>
          </div>
        </div>
      </div>
      <div class="w-full lg:flex-1 min-w-0">
        <div class="art-card-sm">
          <h1 class="p-4 text-xl font-normal border-b border-g-300">基本设置</h1>
          <ElForm
            :model="form"
            class="box-border p-5 [&>.el-row_.el-form-item]:w-[calc(50%-10px)] [&>.el-row_.el-input]:w-full [&>.el-row_.el-select]:w-full"
            ref="profileFormRef"
            :rules="rules"
            label-width="86px"
            label-position="top"
          >
            <ElRow>
              <ElFormItem label="姓名" prop="real_name">
                <ElInput v-model="form.real_name" :disabled="!isEdit" />
              </ElFormItem>
              <ElFormItem label="性别" prop="gender" class="ml-5">
                <ElSelect v-model="form.gender" placeholder="请选择" :disabled="!isEdit">
                  <ElOption
                    v-for="item in genderOptions"
                    :key="item.value"
                    :label="item.label"
                    :value="item.value"
                  />
                </ElSelect>
              </ElFormItem>
            </ElRow>
            <ElRow>
              <ElFormItem label="手机" prop="phone">
                <ElInput v-model="form.phone" :disabled="!isEdit" />
              </ElFormItem>
              <ElFormItem label="账号" class="ml-5">
                <ElInput :model-value="userInfo.username" disabled />
              </ElFormItem>
            </ElRow>
            <div class="flex-c justify-end [&_.el-button]:!w-27.5">
              <ElButton
                type="primary"
                class="w-22.5"
                v-ripple
                :loading="profileSaving"
                @click="handleEditProfile"
                >{{ isEdit ? '保存' : '编辑' }}</ElButton
              >
              <ElButton v-if="isEdit" class="w-22.5" @click="cancelEdit">取消</ElButton>
            </div>
          </ElForm>
        </div>
        <div class="art-card-sm my-5">
          <h1 class="p-4 text-xl font-normal border-b border-g-300">更改密码</h1>
          <ElForm
            :model="pwdForm"
            :rules="pwdRules"
            ref="pwdFormRef"
            class="box-border p-5"
            label-width="86px"
            label-position="top"
          >
            <ElFormItem label="当前密码" prop="old_password">
              <ElInput v-model="pwdForm.old_password" type="password" show-password />
            </ElFormItem>
            <ElFormItem label="新密码" prop="new_password">
              <ElInput v-model="pwdForm.new_password" type="password" show-password />
            </ElFormItem>
            <ElFormItem label="确认新密码" prop="confirm_password">
              <ElInput v-model="pwdForm.confirm_password" type="password" show-password />
            </ElFormItem>
            <div class="flex-c justify-end [&_.el-button]:!w-27.5">
              <ElButton
                type="primary"
                class="w-22.5"
                v-ripple
                :loading="pwdSaving"
                @click="handleSavePassword"
                >修改密码</ElButton
              >
            </div>
          </ElForm>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
  import { ref, reactive, computed, onMounted } from 'vue'
  import { useRoute, useRouter } from 'vue-router'
  import { ElMessage } from 'element-plus'
  import type { FormInstance, FormRules } from 'element-plus'
  import { useUserStore } from '@/store/modules/user'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetUserInfo, fetchUpdateProfile, fetchChangePassword } from '@/api/user'

  defineOptions({ name: 'UserCenter' })
  defineProps<{ embedded?: boolean }>()

  const userStore = useUserStore()
  const workspaceStore = useWorkspaceStore()
  const route = useRoute()
  const router = useRouter()
  const userInfo = ref<any>({})

  const roleCodeMap: Record<string, string> = {
    SUPER: '超级管理员',
    OWNER: '诊所老板/经营者',
    ADMIN: '诊所管理员',
    DOCTOR: '医生',
    DOCTOR_TCM: '中医医生',
    NURSE: '护士/治疗师',
    RECEPTIONIST: '前台/导诊',
    FINANCE: '收银/财务',
    PHARMACIST: '药剂师/药房管理员',
    STOCK_MANAGER: '库管/采购',
    EXAM_TECH: '检验/检查人员',
    OPERATOR: '运营/客服',
    CHAIN_ADMIN: '连锁总部管理员',
    COMPLIANCE: '审计/合规员',
    DOCTOR_DRUG: '医生'
  }

  const roleLabel = computed(() => {
    const code = userInfo.value.role?.code
    if (!code) return '未分配角色'
    return roleCodeMap[code] || userInfo.value.role?.name || '未分配角色'
  })

  const isEdit = ref(false)
  const profileSaving = ref(false)
  const profileFormRef = ref<FormInstance>()

  const form = reactive({
    real_name: '',
    phone: '',
    gender: 1 as number
  })

  const rules = reactive<FormRules>({
    real_name: [
      { required: true, message: '请输入姓名', trigger: 'blur' },
      { min: 2, max: 50, message: '长度在 2 到 50 个字符', trigger: 'blur' }
    ],
    phone: [{ pattern: /^1[3-9]\d{9}$/, message: '请输入正确的手机号', trigger: 'blur' }]
  })

  const genderOptions = [
    { value: 1, label: '男' },
    { value: 2, label: '女' }
  ]

  const pwdSaving = ref(false)
  const pwdFormRef = ref<FormInstance>()

  const pwdForm = reactive({
    old_password: '',
    new_password: '',
    confirm_password: ''
  })

  const pwdRules = reactive<FormRules>({
    old_password: [{ required: true, message: '请输入当前密码', trigger: 'blur' }],
    new_password: [
      { required: true, message: '请输入新密码', trigger: 'blur' },
      { min: 6, message: '密码至少 6 位', trigger: 'blur' }
    ],
    confirm_password: [
      { required: true, message: '请确认新密码', trigger: 'blur' },
      {
        validator: (_rule: any, value: string, callback: any) => {
          if (value !== pwdForm.new_password) {
            callback(new Error('两次输入的密码不一致'))
          } else {
            callback()
          }
        },
        trigger: 'blur'
      }
    ]
  })

  const loadUserInfo = async () => {
    try {
      const res = await fetchGetUserInfo()
      userInfo.value = res as any
      syncForm()
    } catch {
      userInfo.value = userStore.getUserInfo
      syncForm()
    }
  }

  const syncForm = () => {
    form.real_name = userInfo.value.real_name || ''
    form.phone = userInfo.value.phone || ''
    form.gender = userInfo.value.gender ?? 1
  }

  const handleEditProfile = async () => {
    if (!isEdit.value) {
      isEdit.value = true
      return
    }
    if (!profileFormRef.value) return
    await profileFormRef.value.validate(async (valid) => {
      if (!valid) return
      profileSaving.value = true
      try {
        await fetchUpdateProfile({ ...form })
        ElMessage.success('个人信息更新成功')
        isEdit.value = false
        await loadUserInfo()
      } catch (e: any) {
        ElMessage.error(e.message || '更新失败')
      } finally {
        profileSaving.value = false
      }
    })
  }

  const cancelEdit = () => {
    isEdit.value = false
    syncForm()
    profileFormRef.value?.clearValidate()
  }

  const handleSavePassword = async () => {
    if (!pwdFormRef.value) return
    await pwdFormRef.value.validate(async (valid) => {
      if (!valid) return
      pwdSaving.value = true
      try {
        await fetchChangePassword({ ...pwdForm })
        ElMessage.success('密码修改成功，请重新登录')
        setTimeout(() => userStore.logOut(), 1500)
      } catch (e: any) {
        ElMessage.error(e.message || '密码修改失败')
      } finally {
        pwdSaving.value = false
      }
    })
  }

  onMounted(() => {
    if (workspaceStore.type === 'clinic' && route.path === '/system/user-center') {
      void router.replace({ path: '/system/clinic-settings', query: { section: 'profile' } })
      return
    }
    void loadUserInfo()
  })
</script>
