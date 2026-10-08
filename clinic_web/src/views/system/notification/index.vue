<template>
  <ElScrollbar class="notification-page art-full-height app-scrollbar" view-style="display: grid">
    <section class="notification-editor art-card">
      <div class="panel-heading">
        <div
          ><h2><ArtSvgIcon icon="ri:send-plane-line" /> 发布通知</h2
          ><p>选择接收对象，向诊所人员发送系统通知</p></div
        >
        <ElTag effect="plain">超级管理员</ElTag>
      </div>
      <ElAlert v-if="targetsError" title="接收选项加载失败，请重试" type="error" :closable="false">
        <ElButton text @click="loadTargets">重新加载</ElButton>
      </ElAlert>
      <ElForm
        ref="formRef"
        :model="form"
        :rules="rules"
        label-position="top"
        v-loading="targetsLoading"
      >
        <ElFormItem label="通知级别" prop="level">
          <ElRadioGroup v-model="form.level">
            <ElRadioButton v-for="(item, key) in levels" :key="key" :value="key">{{
              item.label
            }}</ElRadioButton>
          </ElRadioGroup>
        </ElFormItem>
        <ElFormItem label="接收范围" prop="target_type">
          <ElRadioGroup v-model="form.target_type" @change="resetTargets">
            <ElRadioButton value="clinic">按诊所</ElRadioButton>
            <ElRadioButton value="role">按角色</ElRadioButton>
            <ElRadioButton value="user">指定人员</ElRadioButton>
          </ElRadioGroup>
        </ElFormItem>
        <ElFormItem v-if="form.target_type === 'clinic'" label="选择诊所" prop="clinic_id">
          <ElSelect
            v-model="form.clinic_id"
            filterable
            placeholder="请选择接收通知的诊所"
            class="w-full"
          >
            <ElOption
              v-for="clinic in targets.clinics"
              :key="clinic.id"
              :label="clinic.name"
              :value="clinic.id"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem v-if="form.target_type === 'role'" label="选择角色" prop="roles">
          <ElSelect
            v-model="form.roles"
            multiple
            filterable
            collapse-tags
            collapse-tags-tooltip
            placeholder="请选择角色，可多选"
            class="w-full"
          >
            <ElOption
              v-for="role in targets.roles"
              :key="role.code"
              :label="role.name"
              :value="role.code"
            />
          </ElSelect>
          <p class="field-hint">通知将发送给各诊所中具有所选角色的在职人员</p>
        </ElFormItem>
        <ElFormItem v-if="form.target_type === 'user'" label="选择人员" prop="user_ids">
          <ElSelect
            v-model="form.user_ids"
            multiple
            filterable
            collapse-tags
            collapse-tags-tooltip
            :max-collapse-tags="2"
            placeholder="搜索姓名、诊所或角色，可多选"
            class="w-full"
          >
            <ElOption
              v-for="user in userOptions"
              :key="user.id"
              :label="user.label"
              :value="user.id"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="通知标题" prop="title">
          <ElInput
            v-model="form.title"
            maxlength="100"
            show-word-limit
            placeholder="请输入通知标题"
          />
        </ElFormItem>
        <ElFormItem label="通知内容" prop="content">
          <ElInput
            v-model="form.content"
            type="textarea"
            :rows="6"
            maxlength="1000"
            show-word-limit
            placeholder="请输入通知内容"
          />
        </ElFormItem>
        <div class="notification-preview">
          <div class="preview-label">通知预览</div>
          <div class="preview-content">
            <ArtSvgIcon :icon="levels[form.level].icon" class="text-theme" />
            <div
              ><h3>{{ form.title || '通知标题' }}</h3
              ><p>{{ form.content || '通知内容将在这里展示' }}</p></div
            >
          </div>
          <p class="field-hint">接收对象：{{ targetDescription || '尚未选择' }}</p>
        </div>
        <div class="form-actions">
          <ElButton
            type="primary"
            :loading="sending"
            :disabled="targetsLoading || targetsError"
            @click="handleSend"
            ><ArtSvgIcon icon="ri:send-plane-line" class="mr-1" />立即发送</ElButton
          >
          <ElButton :disabled="sending" @click="handleReset">重置</ElButton>
        </div>
      </ElForm>
    </section>
    <section class="notification-history art-card">
      <div class="panel-heading">
        <div
          ><h2
            ><ArtSvgIcon icon="ri:history-line" /> 发送记录
            <ElTag type="info" size="small">{{ pagination.total }}</ElTag></h2
          ><p>查看通知内容、接收范围和发送结果</p></div
        >
        <ElButton text :loading="historyLoading" @click="loadHistory"
          ><ArtSvgIcon icon="ri:refresh-line" class="mr-1" />刷新</ElButton
        >
      </div>
      <ElAlert
        v-if="historyError"
        title="发送记录加载失败，请点击刷新重试"
        type="error"
        :closable="false"
      />
      <div class="history-list" v-loading="historyLoading">
        <ElEmpty
          v-if="!historyLoading && !historyError && !historyData.length"
          description="暂无发送记录"
        />
        <article v-for="item in historyData" :key="item.id" class="history-item">
          <div class="history-title"
            ><h3>{{ item.title }}</h3
            ><ElTag :type="levels[item.level].type" size="small">{{
              levels[item.level].label
            }}</ElTag></div
          >
          <p class="history-content">{{ item.content }}</p>
          <div class="history-target"
            ><ArtSvgIcon icon="ri:group-line" /><span>{{ item.target_label || '历史通知' }}</span
            ><ElTag size="small" effect="plain"
              >{{ item.recipient_count ?? item.user_notifications_count }} 人</ElTag
            ></div
          >
          <div class="history-meta"
            ><span>{{ item.sender?.real_name || '系统' }}</span
            ><time>{{ item.created_at }}</time></div
          >
        </article>
      </div>
      <ElPagination
        v-if="pagination.total"
        v-model:current-page="pagination.page"
        :page-size="pagination.size"
        :total="pagination.total"
        layout="prev, pager, next"
        small
        @current-change="loadHistory"
      />
    </section>
  </ElScrollbar>
</template>

<script setup lang="ts">
  import { computed, onMounted, reactive, ref } from 'vue'
  import { ElMessage, ElMessageBox, type FormInstance, type FormRules } from 'element-plus'
  import {
    fetchNotificationHistory,
    fetchNotificationTargets,
    sendNotification,
    type NotificationHistory,
    type NotificationTargets,
    type NotificationPayload,
    type NotificationLevel,
    type NotificationTarget
  } from '@/api/notification'

  defineOptions({ name: 'NotificationManage' })
  const levels: Record<
    NotificationLevel,
    { label: string; icon: string; type: 'info' | 'success' | 'warning' | 'danger' }
  > = {
    info: { label: '普通', icon: 'ri:notification-3-line', type: 'info' },
    success: { label: '成功', icon: 'ri:checkbox-circle-line', type: 'success' },
    warning: { label: '警告', icon: 'ri:alert-line', type: 'warning' },
    error: { label: '紧急', icon: 'ri:error-warning-line', type: 'danger' }
  }
  const defaultForm = () => ({
    level: 'info' as NotificationLevel,
    target_type: 'clinic' as NotificationTarget,
    clinic_id: undefined as number | undefined,
    roles: [] as string[],
    user_ids: [] as number[],
    title: '',
    content: ''
  })
  const form = reactive(defaultForm())
  const formRef = ref<FormInstance>()
  const sending = ref(false)
  const targets = reactive<NotificationTargets>({ clinics: [], roles: [], users: [] })
  const targetsLoading = ref(false)
  const targetsError = ref(false)
  const userOptions = computed(() => {
    const users = new Map<number, { id: number; label: string }>()
    for (const user of targets.users) {
      const detail = `${user.clinic_name} · ${user.role_name}`
      const existing = users.get(user.id)
      users.set(user.id, {
        id: user.id,
        label: existing
          ? `${existing.label}、${detail}`
          : `${user.real_name || user.username}（${detail}）`
      })
    }
    return [...users.values()]
  })
  const targetDescription = computed(() =>
    form.target_type === 'clinic'
      ? targets.clinics.find((c) => c.id === form.clinic_id)?.name
      : form.target_type === 'role'
        ? targets.roles
            .filter((r) => form.roles.includes(r.code))
            .map((r) => r.name)
            .join('、')
        : userOptions.value
            .filter((u) => form.user_ids.includes(u.id))
            .map((u) => u.label)
            .join('、')
  )
  const rules: FormRules = {
    title: [{ required: true, whitespace: true, message: '请输入通知标题', trigger: 'blur' }],
    content: [{ required: true, whitespace: true, message: '请输入通知内容', trigger: 'blur' }],
    clinic_id: [{ required: true, message: '请选择诊所', trigger: 'change' }],
    roles: [
      { type: 'array', required: true, min: 1, message: '请至少选择一个角色', trigger: 'change' }
    ],
    user_ids: [
      { type: 'array', required: true, min: 1, message: '请至少选择一名人员', trigger: 'change' }
    ]
  }
  const resetTargets = () => {
    form.clinic_id = undefined
    form.roles = []
    form.user_ids = []
    formRef.value?.clearValidate()
  }
  const handleReset = () => {
    Object.assign(form, defaultForm())
    formRef.value?.clearValidate()
  }
  const loadTargets = async () => {
    targetsLoading.value = true
    targetsError.value = false
    try {
      Object.assign(targets, await fetchNotificationTargets())
    } catch {
      targetsError.value = true
    } finally {
      targetsLoading.value = false
    }
  }
  const handleSend = async () => {
    if (sending.value || !(await formRef.value?.validate().catch(() => false))) return
    try {
      await ElMessageBox.confirm(`确认向 ${targetDescription.value} 发送通知？`, '确认发送', {
        type: 'warning',
        confirmButtonText: '确认发送',
        cancelButtonText: '取消'
      })
    } catch {
      return
    }
    sending.value = true
    try {
      const payload: NotificationPayload = {
        title: form.title.trim(),
        content: form.content.trim(),
        level: form.level,
        target_type: form.target_type
      }
      if (form.target_type === 'clinic') payload.clinic_id = form.clinic_id
      else if (form.target_type === 'role') payload.roles = [...form.roles]
      else payload.user_ids = [...form.user_ids]
      const result = await sendNotification(payload)
      ElMessage.success(`通知已发送，共 ${result.recipient_count} 人`)
      handleReset()
      pagination.page = 1
      await loadHistory()
    } catch {
      /* 请求层展示错误，保留表单便于重试 */
    } finally {
      sending.value = false
    }
  }
  const historyData = ref<NotificationHistory[]>([])
  const historyLoading = ref(false)
  const historyError = ref(false)
  const pagination = reactive({ page: 1, size: 8, total: 0 })
  const loadHistory = async () => {
    historyLoading.value = true
    historyError.value = false
    try {
      const result = await fetchNotificationHistory({
        page: pagination.page,
        size: pagination.size
      })
      historyData.value = result.list
      pagination.total = result.total
    } catch {
      historyError.value = true
    } finally {
      historyLoading.value = false
    }
  }
  onMounted(() => {
    loadTargets()
    loadHistory()
  })
</script>

<style scoped>
  .notification-page {
    display: grid;
    grid-template-columns: minmax(380px, 0.95fr) minmax(420px, 1.25fr);
    gap: 20px;
    overflow: hidden;
    align-items: start;
    padding-bottom: 12px;
  }
  .notification-editor,
  .notification-history {
    min-width: 0;
    padding: 24px;
    background: var(--el-bg-color);
  }
  .panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 24px;
  }
  .panel-heading h2 {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 17px;
    font-weight: 600;
    margin: 0;
  }
  .panel-heading p,
  .field-hint {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin: 8px 0 0;
    line-height: 1.6;
  }
  .notification-preview {
    padding: 16px;
    border-radius: 10px;
    background: var(--el-fill-color-light);
  }
  .preview-label {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-bottom: 12px;
  }
  .preview-content {
    display: flex;
    gap: 12px;
    align-items: start;
  }
  .preview-content > div {
    min-width: 0;
  }
  .preview-content h3,
  .history-title h3 {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    overflow-wrap: anywhere;
  }
  .preview-content p {
    margin: 6px 0 0;
    font-size: 13px;
    color: var(--el-text-color-secondary);
    white-space: pre-wrap;
    overflow-wrap: anywhere;
  }
  .form-actions {
    margin-top: 24px;
    display: flex;
    gap: 10px;
  }
  .history-list {
    min-height: 260px;
  }
  .history-item {
    padding: 18px 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .history-item:first-child {
    padding-top: 0;
  }
  .history-title {
    display: flex;
    align-items: start;
    justify-content: space-between;
    gap: 12px;
  }
  .history-content {
    margin: 10px 0 14px;
    font-size: 13px;
    line-height: 1.7;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    color: var(--el-text-color-regular);
  }
  .history-target {
    display: flex;
    align-items: start;
    gap: 8px;
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }
  .history-target > span {
    flex: 1;
    overflow-wrap: anywhere;
  }
  .history-meta {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    margin-top: 12px;
    font-size: 12px;
    color: var(--el-text-color-placeholder);
  }
  .notification-history :deep(.el-pagination) {
    margin-top: 20px;
    justify-content: flex-end;
  }
  @media (max-width: 1100px) {
    .notification-page {
      grid-template-columns: minmax(0, 1fr);
    }
  }
  @media (max-width: 600px) {
    .notification-editor,
    .notification-history {
      padding: 16px;
    }
    .panel-heading {
      align-items: start;
    }
  }
</style>
