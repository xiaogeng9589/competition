<!-- 通知推送管理（超级管理员 / 诊所管理员） -->
<template>
  <div class="art-full-height overflow-y-auto notification-page">
    <ElCard shadow="never" class="notification-form-card">
      <template #header>
        <div class="flex items-center gap-2">
          <ArtSvgIcon icon="ri:notification-3-line" class="text-lg text-theme" />
          <span class="text-base font-medium">推送系统通知</span>
        </div>
      </template>

      <div class="max-w-2xl notification-form-content">
        <ElForm ref="formRef" :model="form" :rules="rules" label-width="90px" label-position="left">
          <!-- 通知级别 -->
          <ElFormItem label="通知级别" prop="level">
            <ElRadioGroup v-model="form.level">
              <ElRadioButton value="info">
                <div class="flex items-center gap-1.5">
                  <ArtSvgIcon icon="ri:notification-3-line" class="text-sm" />
                  <span>普通</span>
                </div>
              </ElRadioButton>
              <ElRadioButton value="success">
                <div class="flex items-center gap-1.5">
                  <ArtSvgIcon icon="ri:checkbox-circle-line" class="text-sm text-success" />
                  <span>成功</span>
                </div>
              </ElRadioButton>
              <ElRadioButton value="warning">
                <div class="flex items-center gap-1.5">
                  <ArtSvgIcon icon="ri:alert-line" class="text-sm text-warning" />
                  <span>警告</span>
                </div>
              </ElRadioButton>
              <ElRadioButton value="error">
                <div class="flex items-center gap-1.5">
                  <ArtSvgIcon icon="ri:error-warning-line" class="text-sm text-danger" />
                  <span>紧急</span>
                </div>
              </ElRadioButton>
            </ElRadioGroup>
          </ElFormItem>

          <!-- 接收范围 -->
          <ElFormItem label="接收范围" prop="targetType">
            <ElRadioGroup v-model="form.targetType" @change="handleTargetTypeChange">
              <ElRadio value="all">{{ isClinicAdmin ? '本诊所全员' : '全部诊所' }}</ElRadio>
              <ElRadio v-if="isSuperAdmin" value="clinic">指定诊所</ElRadio>
              <ElRadio value="role">按角色</ElRadio>
              <ElRadio value="user">指定员工</ElRadio>
            </ElRadioGroup>
          </ElFormItem>

          <!-- 指定诊所下拉 -->
          <ElFormItem v-if="form.targetType === 'clinic'" label="选择诊所" prop="clinic_id">
            <ElSelect
              v-model="form.clinic_id"
              placeholder="请选择诊所"
              class="w-full"
              filterable
              :loading="clinicLoading"
            >
              <ElOption v-for="c in clinicList" :key="c.id" :label="c.name" :value="c.id" />
            </ElSelect>
          </ElFormItem>

          <!-- 按角色多选 -->
          <ElFormItem v-if="form.targetType === 'role'" label="选择角色" prop="roles">
            <ElCheckboxGroup v-model="form.roles">
              <ElCheckbox
                v-for="r in roleOptions"
                :key="r.value"
                :value="r.value"
                :label="r.label"
              />
            </ElCheckboxGroup>
          </ElFormItem>

          <!-- 指定员工多选 -->
          <ElFormItem v-if="form.targetType === 'user'" label="选择员工" prop="user_ids">
            <ElSelect
              v-model="form.user_ids"
              class="w-full"
              filterable
              multiple
              collapse-tags
              collapse-tags-tooltip
              :max-collapse-tags="4"
              :loading="userLoading"
              placeholder="请选择员工"
            >
              <ElOption
                v-for="u in userList"
                :key="u.id"
                :label="`${u.real_name || u.username}（${u.role?.name || '未分配角色'}）`"
                :value="u.id"
              />
            </ElSelect>
          </ElFormItem>

          <!-- 标题 -->
          <ElFormItem label="通知标题" prop="title">
            <ElInput
              v-model="form.title"
              maxlength="100"
              show-word-limit
              placeholder="请输入通知标题（最多100字）"
            />
          </ElFormItem>

          <!-- 内容 -->
          <ElFormItem label="通知内容" prop="content">
            <ElInput
              v-model="form.content"
              type="textarea"
              :rows="5"
              maxlength="1000"
              show-word-limit
              placeholder="请输入通知内容（最多1000字）"
            />
          </ElFormItem>

          <!-- 预览卡片 -->
          <ElFormItem v-if="form.title || form.content" label="预览效果">
            <div class="w-full p-3 rounded-lg border border-g-200 bg-g-50 flex items-start gap-3">
              <div class="size-9 flex-cc rounded-lg shrink-0" :class="levelStyle.iconClass">
                <ArtSvgIcon :icon="levelStyle.icon" class="text-lg !bg-transparent" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-g-900 truncate">{{
                  form.title || '通知标题'
                }}</p>
                <p class="mt-0.5 text-xs text-g-500 line-clamp-2">{{
                  form.content || '通知内容'
                }}</p>
                <p class="mt-1 text-xs text-g-400">刚刚 · 来自系统</p>
              </div>
            </div>
          </ElFormItem>

          <!-- 操作按钮 -->
          <ElFormItem>
            <ElButton type="primary" :loading="sending" @click="handleSend" v-ripple>
              <ArtSvgIcon icon="ri:send-plane-line" class="mr-1" />
              立即发送
            </ElButton>
            <ElButton @click="handleReset" v-ripple>重置</ElButton>
          </ElFormItem>
        </ElForm>
      </div>
    </ElCard>

    <!-- 历史记录（可折叠） -->
    <ElCard shadow="never" class="art-table-card mt-3">
      <template #header>
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2">
            <ArtSvgIcon icon="ri:history-line" class="text-lg text-theme" />
            <span class="text-base font-medium">发送记录</span>
          </div>
          <ElButton text @click="loadHistory" :loading="historyLoading">
            <ArtSvgIcon icon="ri:refresh-line" class="mr-1" />
            刷新
          </ElButton>
        </div>
      </template>

      <ArtTable
        :loading="historyLoading"
        :data="historyData"
        :columns="columns"
        :pagination="pagination"
        @pagination:size-change="handleSizeChange"
        @pagination:current-change="handleCurrentChange"
      />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import { ref, reactive, computed, onMounted, watch } from 'vue'
  import { ElMessage, ElMessageBox, type FormInstance, type FormRules } from 'element-plus'
  import { fetchSendNotification, fetchGetNotificationList } from '@/api/system'
  import { fetchGetClinicList } from '@/api/clinic'
  import { fetchGetUserList } from '@/api/system-manage'
  import { useUserStore } from '@/store/modules/user'

  defineOptions({ name: 'NotificationManage' })

  const userStore = useUserStore()
  const isSuperAdmin = computed(() => !!userStore.info?.is_super_admin)
  const isClinicAdmin = computed(() => !!userStore.info?.is_clinic_admin)

  // ===================== 表单 =====================
  const formRef = ref<FormInstance>()

  const defaultForm = () => ({
    level: 'info' as 'info' | 'success' | 'warning' | 'error',
    targetType: 'all' as 'all' | 'clinic' | 'role' | 'user',
    clinic_id: undefined as number | undefined,
    roles: [] as string[],
    user_ids: [] as number[],
    title: '',
    content: ''
  })

  const form = reactive(defaultForm())
  const sending = ref(false)

  const roleOptions = [
    { value: 'OWNER', label: '诊所老板/经营者' },
    { value: 'ADMIN', label: '诊所管理员' },
    { value: 'DOCTOR', label: '医生' },
    { value: 'DOCTOR_TCM', label: '中医医生' },
    { value: 'NURSE', label: '护士/治疗师' },
    { value: 'RECEPTIONIST', label: '前台/导诊' },
    { value: 'FINANCE', label: '收银/财务' },
    { value: 'PHARMACIST', label: '药剂师/药房管理员' },
    { value: 'STOCK_MANAGER', label: '库管/采购' },
    { value: 'EXAM_TECH', label: '检验/检查人员' },
    { value: 'OPERATOR', label: '运营/客服' },
    { value: 'CHAIN_ADMIN', label: '连锁总部管理员' },
    { value: 'COMPLIANCE', label: '审计/合规员' }
  ]

  const rules: FormRules = {
    level: [{ required: true, message: '请选择通知级别', trigger: 'change' }],
    title: [{ required: true, message: '请输入通知标题', trigger: 'blur' }],
    content: [{ required: true, message: '请输入通知内容', trigger: 'blur' }],
    clinic_id: [
      {
        validator: (_rule, _val, cb) => {
          if (form.targetType === 'clinic' && !form.clinic_id) {
            cb(new Error('请选择目标诊所'))
          } else {
            cb()
          }
        },
        trigger: 'change'
      }
    ],
    roles: [
      {
        validator: (_rule, _val, cb) => {
          if (form.targetType === 'role' && form.roles.length === 0) {
            cb(new Error('请至少选择一个角色'))
          } else {
            cb()
          }
        },
        trigger: 'change'
      }
    ],
    user_ids: [
      {
        validator: (_rule, _val, cb) => {
          if (form.targetType === 'user' && form.user_ids.length === 0) {
            cb(new Error('请至少选择一名员工'))
          } else {
            cb()
          }
        },
        trigger: 'change'
      }
    ]
  }

  // ===================== 级别样式 =====================
  const levelStyleMap = {
    info: { icon: 'ri:notification-3-line', iconClass: 'bg-theme/12 text-theme' },
    success: { icon: 'ri:checkbox-circle-line', iconClass: 'bg-success/12 text-success' },
    warning: { icon: 'ri:alert-line', iconClass: 'bg-warning/12 text-warning' },
    error: { icon: 'ri:error-warning-line', iconClass: 'bg-danger/12 text-danger' }
  }

  const levelStyle = computed(() => levelStyleMap[form.level] || levelStyleMap.info)

  // ===================== 诊所列表 =====================
  const clinicList = ref<{ id: number; name: string }[]>([])
  const clinicLoading = ref(false)
  const userList = ref<any[]>([])
  const userLoading = ref(false)

  const loadClinics = async () => {
    clinicLoading.value = true
    try {
      const res: any = await fetchGetClinicList()
      clinicList.value = res.list ?? res ?? []
    } catch {
      // 静默处理
    } finally {
      clinicLoading.value = false
    }
  }

  const loadUsers = async () => {
    userLoading.value = true
    try {
      const params: any = { page: 1, size: 300, status: 1 }

      if (isSuperAdmin.value && form.targetType === 'user' && form.clinic_id) {
        params.clinic_id = form.clinic_id
      }

      const res: any = await fetchGetUserList(params)
      userList.value = res.list ?? []
    } catch {
      // 静默处理
    } finally {
      userLoading.value = false
    }
  }

  // ===================== 切换接收范围 =====================
  const handleTargetTypeChange = () => {
    if (!isSuperAdmin.value) {
      form.clinic_id = undefined
    } else if (form.targetType !== 'clinic' && form.targetType !== 'user') {
      form.clinic_id = undefined
    }

    form.roles = []
    form.user_ids = []

    if (form.targetType === 'clinic' && clinicList.value.length === 0) {
      loadClinics()
    }

    if (form.targetType === 'user') {
      if (isSuperAdmin.value && clinicList.value.length === 0) {
        loadClinics()
      }
      loadUsers()
    }
  }

  watch(
    () => form.clinic_id,
    () => {
      if (form.targetType === 'user') {
        form.user_ids = []
        loadUsers()
      }
    }
  )

  // ===================== 发送 =====================
  const handleSend = async () => {
    await formRef.value?.validate()

    const targetDesc =
      form.targetType === 'all'
        ? isClinicAdmin.value
          ? '本诊所全部用户'
          : '全部诊所的所有用户'
        : form.targetType === 'clinic'
          ? `诊所 "${clinicList.value.find((c) => c.id === form.clinic_id)?.name ?? form.clinic_id}" 的所有用户`
          : form.targetType === 'role'
            ? `角色：${form.roles.map((r) => roleOptions.find((o) => o.value === r)?.label).join('、')}`
            : `员工：${userList.value
                .filter((u) => form.user_ids.includes(u.id))
                .map((u) => u.real_name || u.username)
                .join('、')}`

    await ElMessageBox.confirm(`确认将通知发送给 ${targetDesc}？`, '确认发送', {
      confirmButtonText: '确认发送',
      cancelButtonText: '取消',
      type: 'warning'
    })

    sending.value = true
    try {
      const payload: Record<string, any> = {
        title: form.title,
        content: form.content,
        level: form.level
      }

      if (form.targetType === 'all') {
        payload.send_to_all = true
      } else if (form.targetType === 'clinic') {
        payload.clinic_id = form.clinic_id
        payload.send_to_all = true
      } else if (form.targetType === 'role') {
        payload.roles = form.roles
      } else {
        payload.user_ids = form.user_ids
      }

      await fetchSendNotification(payload)
      ElMessage.success('通知已发送成功')
      handleReset()
      await loadHistory()
    } catch {
      // HTTP 层已统一处理
    } finally {
      sending.value = false
    }
  }

  const handleReset = () => {
    Object.assign(form, defaultForm())
    formRef.value?.clearValidate()
  }

  // ===================== 发送记录 =====================
  const historyData = ref<any[]>([])
  const historyLoading = ref(false)
  const pagination = reactive({ page: 1, size: 15, total: 0 })

  const columns = [
    { label: '标题', prop: 'title', minWidth: 160 },
    { label: '内容', prop: 'content', minWidth: 220, showOverflowTooltip: true },
    {
      label: '级别',
      prop: 'level',
      width: 90,
      render: (row: any) => {
        const map: Record<string, string> = {
          info: '普通',
          success: '成功',
          warning: '警告',
          error: '紧急'
        }
        return map[row.level] ?? row.level
      }
    },
    { label: '发送人', prop: 'sender.real_name', width: 110 },
    { label: '发送时间', prop: 'created_at', width: 160 }
  ]

  const loadHistory = async () => {
    historyLoading.value = true
    try {
      const res: any = await fetchGetNotificationList({
        page: pagination.page,
        size: pagination.size
      })
      historyData.value = res.list ?? []
      pagination.total = res.meta?.total ?? 0
    } catch {
      // 静默处理
    } finally {
      historyLoading.value = false
    }
  }

  const handleSizeChange = (size: number) => {
    pagination.size = size
    pagination.page = 1
    loadHistory()
  }

  const handleCurrentChange = (page: number) => {
    pagination.page = page
    loadHistory()
  }

  onMounted(() => {
    if (isClinicAdmin.value) {
      form.targetType = 'all'
      loadUsers()
    }
    loadHistory()
  })
</script>

<style scoped>
  .notification-page {
    padding-bottom: 12px;
  }

  .notification-form-card {
    margin-bottom: 12px;
  }

  .notification-form-card :deep(.el-card__body) {
    overflow: visible;
    padding-bottom: 20px;
  }

  .notification-form-content {
    padding-bottom: 6px;
  }
</style>
