<template>
  <div class="notify-page">
    <!-- 简洁顶部切换栏 -->
    <header class="top-bar">
      <div class="mode-switch" role="tablist">
        <button
          type="button"
          class="mode-btn"
          :class="{ 'is-active': activeTab === 'push' }"
          @click="activeTab = 'push'"
        >
          发通知
        </button>
        <button
          type="button"
          class="mode-btn"
          :class="{ 'is-active': activeTab === 'announcements' }"
          @click="activeTab = 'announcements'"
        >
          平台公告
          <span v-if="announcements.length" class="mode-dot">{{ announcements.length }}</span>
        </button>
      </div>

      <p class="top-hint">
        {{
          activeTab === 'push'
            ? '给指定诊所或员工发站内消息，对方登录后立即收到提醒'
            : '面向所有入驻诊所公开展示的系统通知与更新说明'
        }}
      </p>

      <div class="top-right">
        <ElButton v-if="activeTab === 'announcements'" type="primary" @click="openAnnouncementDialog">
          <ArtSvgIcon icon="ri:add-line" class="mr-1" />
          发布公告
        </ElButton>
      </div>
    </header>

    <!-- 模式一：发通知（左：3步填写，右：已发记录） -->
    <div v-if="activeTab === 'push'" class="push-grid">
      <!-- 左侧：清晰 3 步表单 -->
      <section class="composer-card art-card">
        <ElScrollbar class="card-scroll">
          <div class="composer-inner" v-loading="targetsLoading">
            <ElAlert
              v-if="targetsError"
              title="接收对象加载失败"
              type="error"
              :closable="false"
              show-icon
              class="mb-4"
            >
              <ElButton link type="primary" @click="loadTargets">重新加载</ElButton>
            </ElAlert>

            <ElForm ref="formRef" :model="form" :rules="rules" label-position="top">
              <!-- 第 1 步：发给谁 -->
              <div class="step-block">
                <div class="step-head">
                  <span class="step-num">1</span>
                  <span class="step-title">发给谁</span>
                  <span v-if="estimatedRecipients > 0" class="reach-tag">
                    将发送给 {{ estimatedRecipients }} 人
                  </span>
                </div>

                <div class="scope-tabs">
                  <button
                    v-for="opt in targetOptions"
                    :key="opt.value"
                    type="button"
                    class="scope-btn"
                    :class="{ 'is-active': form.target_type === opt.value }"
                    @click="switchTargetType(opt.value)"
                  >
                    {{ opt.label }}
                  </button>
                </div>

                <ElFormItem v-if="form.target_type === 'clinic'" prop="clinic_id" class="mt-3 mb-0">
                  <ElSelect
                    v-model="form.clinic_id"
                    filterable
                    placeholder="请选择要通知的诊所"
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

                <ElFormItem v-if="form.target_type === 'role'" prop="roles" class="mt-3 mb-0">
                  <ElSelect
                    v-model="form.roles"
                    multiple
                    filterable
                    collapse-tags
                    collapse-tags-tooltip
                    placeholder="请选择要通知的岗位（可多选）"
                    class="w-full"
                  >
                    <ElOption
                      v-for="role in targets.roles"
                      :key="role.code"
                      :label="role.name"
                      :value="role.code"
                    />
                  </ElSelect>
                </ElFormItem>

                <ElFormItem v-if="form.target_type === 'user'" prop="user_ids" class="mt-3 mb-0">
                  <ElSelect
                    v-model="form.user_ids"
                    multiple
                    filterable
                    collapse-tags
                    collapse-tags-tooltip
                    :max-collapse-tags="2"
                    placeholder="搜索姓名或诊所选择接收人（可多选）"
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
              </div>

              <!-- 第 2 步：写什么 -->
              <div class="step-block">
                <div class="step-head">
                  <span class="step-num">2</span>
                  <span class="step-title">写内容</span>
                  <ElDropdown trigger="click" @command="applyTemplateByKey">
                    <ElButton link type="primary" size="small" class="tpl-trigger">
                      套用常用模板
                      <ArtSvgIcon icon="ri:arrow-down-s-line" class="ml-0.5" />
                    </ElButton>
                    <template #dropdown>
                      <ElDropdownMenu>
                        <ElDropdownItem
                          v-for="tpl in quickTemplates"
                          :key="tpl.key"
                          :command="tpl.key"
                        >
                          {{ tpl.label }}
                        </ElDropdownItem>
                      </ElDropdownMenu>
                    </template>
                  </ElDropdown>
                </div>

                <ElFormItem prop="title" class="mb-3">
                  <ElInput
                    v-model="form.title"
                    maxlength="100"
                    show-word-limit
                    placeholder="输入通知标题，例如：订阅即将到期提醒"
                  />
                </ElFormItem>

                <ElFormItem prop="content" class="mb-0">
                  <ElInput
                    v-model="form.content"
                    type="textarea"
                    :rows="5"
                    maxlength="1000"
                    show-word-limit
                    placeholder="输入通知正文内容..."
                  />
                </ElFormItem>
              </div>

              <!-- 第 3 步：紧急程度 -->
              <div class="step-block mb-0">
                <div class="step-head">
                  <span class="step-num">3</span>
                  <span class="step-title">提醒级别</span>
                </div>

                <div class="level-row">
                  <button
                    v-for="lv in levelOptions"
                    :key="lv.value"
                    type="button"
                    class="level-btn"
                    :class="[`is-${lv.value}`, { 'is-active': form.level === lv.value }]"
                    @click="form.level = lv.value"
                  >
                    <span class="lv-dot" />
                    {{ lv.label }}
                  </button>
                </div>
              </div>
            </ElForm>
          </div>
        </ElScrollbar>

        <div class="composer-foot">
          <ElButton text :disabled="sending" @click="handleReset">清空</ElButton>
          <ElButton
            type="primary"
            :loading="sending"
            :disabled="targetsLoading || targetsError"
            @click="handleSend"
          >
            <ArtSvgIcon icon="ri:send-plane-fill" class="mr-1" />
            发送通知
          </ElButton>
        </div>
      </section>

      <!-- 右侧：清爽已发记录 -->
      <section class="history-card art-card">
        <div class="history-head">
          <div class="history-title">
            <h3>已发记录</h3>
            <span class="count-pill">{{ pagination.total }}</span>
          </div>
          <div class="history-controls">
            <ElInput
              v-model="historyKeyword"
              placeholder="搜索记录"
              clearable
              size="small"
              class="w-170"
              @keyup.enter="searchHistory"
              @clear="searchHistory"
            >
              <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
            </ElInput>
            <ElSelect
              v-model="historyLevel"
              placeholder="全部级别"
              clearable
              size="small"
              class="w-105"
              @change="searchHistory"
            >
              <ElOption label="普通" value="info" />
              <ElOption label="通知成功" value="success" />
              <ElOption label="提醒" value="warning" />
              <ElOption label="紧急" value="error" />
            </ElSelect>
          </div>
        </div>

        <ElScrollbar class="card-scroll" v-loading="historyLoading">
          <div class="history-list">
            <ElAlert
              v-if="historyError"
              title="记录加载失败"
              type="error"
              :closable="false"
              show-icon
              class="mb-3"
            >
              <ElButton link type="primary" @click="loadHistory">重试</ElButton>
            </ElAlert>
            <div v-else-if="!historyLoading && !historyData.length" class="empty-box">
              <ElEmpty :image-size="68" description="还没有发送过通知" />
            </div>

            <article v-for="item in historyData" :key="item.id" class="record-item">
              <div class="record-top">
                <div class="record-title-row">
                  <ElTag
                    v-if="item.level !== 'info'"
                    :type="levelTagType(item.level)"
                    size="small"
                    effect="light"
                  >
                    {{ levelLabel(item.level) }}
                  </ElTag>
                  <h4>{{ item.title }}</h4>
                </div>
                <time class="record-time">{{ formatShortTime(item.created_at) }}</time>
              </div>

              <p class="record-body">{{ item.content }}</p>

              <div class="record-foot">
                <div class="record-meta">
                  <span>{{ item.target_label || '定向通知' }}</span>
                  <span>·</span>
                  <span>已读 {{ item.read_count ?? 0 }}/{{ totalRecipientsOf(item) }} 人</span>
                </div>
                <ElButton link type="primary" size="small" @click="reuseNotification(item)">
                  再用一次
                </ElButton>
              </div>
            </article>
          </div>
        </ElScrollbar>

        <div v-if="pagination.total > pagination.size" class="history-foot">
          <ElPagination
            v-model:current-page="pagination.page"
            :page-size="pagination.size"
            :total="pagination.total"
            layout="prev, pager, next"
            small
            @current-change="loadHistory"
          />
        </div>
      </section>
    </div>

    <!-- 模式二：平台公告 -->
    <div v-else class="ann-panel art-card">
      <div class="ann-head">
        <div class="history-title">
          <h3>已发布公告</h3>
          <span class="count-pill">{{ filteredAnnouncements.length }}</span>
        </div>
        <ElInput
          v-model="annKeyword"
          placeholder="搜索公告标题或内容"
          clearable
          size="small"
          class="w-220"
        >
          <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
        </ElInput>
      </div>

      <ElScrollbar class="card-scroll" v-loading="annLoading">
        <div v-if="!filteredAnnouncements.length" class="empty-box">
          <ElEmpty description="暂无平台公告，点击右上角发布" />
        </div>
        <div v-else class="ann-list">
          <article v-for="ann in filteredAnnouncements" :key="ann.id" class="ann-item">
            <div class="ann-item-top">
              <div class="ann-title-wrap">
                <h4>{{ ann.title }}</h4>
                <ElTag size="small" effect="plain">{{ audienceLabel(ann.audience_type) }}</ElTag>
              </div>
              <time class="record-time">{{ formatShortTime(ann.published_at || ann.created_at) }}</time>
            </div>
            <p class="record-body">{{ ann.content }}</p>
            <div class="ann-item-foot">
              <span class="muted">
                {{ ann.status === 'published' ? '已公开展示' : '草稿' }}
              </span>
              <ElButton link type="primary" size="small" @click="copyAnnouncementToPush(ann)">
                发成定向通知
              </ElButton>
            </div>
          </article>
        </div>
      </ElScrollbar>
    </div>

    <!-- 发布公告弹窗 -->
    <ElDialog v-model="annVisible" title="发布平台公告" width="520px">
      <ElForm label-position="top">
        <ElFormItem label="公告标题" required>
          <ElInput v-model="annForm.title" maxlength="200" placeholder="请输入公告标题" />
        </ElFormItem>
        <ElFormItem label="可见范围">
          <ElRadioGroup v-model="annForm.audience_type">
            <ElRadioButton value="all">所有诊所</ElRadioButton>
            <ElRadioButton value="edition">指定套餐版本</ElRadioButton>
          </ElRadioGroup>
        </ElFormItem>
        <ElFormItem label="公告内容" required>
          <ElInput
            v-model="annForm.content"
            type="textarea"
            :rows="5"
            maxlength="5000"
            show-word-limit
            placeholder="请输入要向诊所展示的公告内容..."
          />
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="annVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="annSaving" @click="submitAnnouncement">立即发布</ElButton>
      </template>
    </ElDialog>
  </div>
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
  import {
    fetchPlatformAnnouncements,
    fetchCreatePlatformAnnouncement,
    type PlatformAnnouncement
  } from '@/api/platform-commercial'

  defineOptions({ name: 'NotificationManage' })

  const activeTab = ref<'push' | 'announcements'>('push')

  const targetOptions: Array<{ value: NotificationTarget; label: string }> = [
    { value: 'clinic', label: '发给诊所' },
    { value: 'role', label: '按岗位发' },
    { value: 'user', label: '选具体人' }
  ]

  const levelOptions: Array<{ value: NotificationLevel; label: string }> = [
    { value: 'info', label: '普通通知' },
    { value: 'warning', label: '重要提醒' },
    { value: 'error', label: '紧急通知' }
  ]

  const quickTemplates: Array<{
    key: string
    label: string
    level: NotificationLevel
    title: string
    content: string
  }> = [
    {
      key: 'renew',
      label: '订阅到期续费提醒',
      level: 'warning',
      title: '诊所软件订阅即将到期提醒',
      content:
        '您好，贵诊所当前套餐即将到期。为避免到期后转为只读影响日常接诊，请提前安排续期。'
    },
    {
      key: 'upgrade',
      label: '系统功能升级通知',
      level: 'info',
      title: '桂诊云诊所管家系统例行升级通知',
      content:
        '平台将于今晚 23:00-23:30 进行版本平滑升级，无需停诊，完成后刷新页面即可使用新功能。'
    },
    {
      key: 'license',
      label: '营业执照年检复核',
      level: 'warning',
      title: '营业执照年度复核提醒',
      content:
        '请核对诊所营业执照有效期，如有换发或年检更新，请在工单中上传最新扫描件以便复核。'
    },
    {
      key: 'urgent',
      label: '紧急核验与异常处理',
      level: 'error',
      title: '紧急：诊所资质资料待补充说明',
      content:
        '检测到贵诊所有待处理的资质核验事项，请负责人尽快查看工单并补充资料，以免影响正常使用。'
    }
  ]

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

  const historyData = ref<NotificationHistory[]>([])
  const historyLoading = ref(false)
  const historyError = ref(false)
  const historyLevel = ref<NotificationLevel | ''>('')
  const historyKeyword = ref('')
  const pagination = reactive({ page: 1, size: 10, total: 0 })

  const announcements = ref<PlatformAnnouncement[]>([])
  const annLoading = ref(false)
  const annVisible = ref(false)
  const annSaving = ref(false)
  const annKeyword = ref('')
  const annForm = reactive({
    title: '',
    content: '',
    audience_type: 'all' as 'all' | 'edition' | 'organization'
  })

  const levelLabel = (lv: NotificationLevel) =>
    ({ info: '普通', success: '完成', warning: '提醒', error: '紧急' }[lv] || lv)

  const levelTagType = (lv: NotificationLevel): 'info' | 'success' | 'warning' | 'danger' =>
    lv === 'error' ? 'danger' : lv === 'warning' ? 'warning' : lv === 'success' ? 'success' : 'info'

  const audienceLabel = (t: string) =>
    ({ all: '所有诊所', edition: '按版本可见', organization: '定向组织' }[t] || t)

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

  const estimatedRecipients = computed(() => {
    if (form.target_type === 'clinic') {
      if (!form.clinic_id) return 0
      const clinicName = targets.clinics.find((c) => c.id === form.clinic_id)?.name
      if (!clinicName) return 0
      return new Set(targets.users.filter((u) => u.clinic_name === clinicName).map((u) => u.id)).size
    }
    if (form.target_type === 'role') {
      if (!form.roles.length) return 0
      const roleNames = new Set(
        targets.roles.filter((r) => form.roles.includes(r.code)).map((r) => r.name)
      )
      return new Set(targets.users.filter((u) => roleNames.has(u.role_name)).map((u) => u.id)).size
    }
    return form.user_ids.length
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

  const totalRecipientsOf = (item: NotificationHistory) =>
    Math.max(1, item.recipient_count ?? item.user_notifications_count ?? 0)

  const filteredAnnouncements = computed(() => {
    const kw = annKeyword.value.trim().toLowerCase()
    if (!kw) return announcements.value
    return announcements.value.filter(
      (a) => a.title.toLowerCase().includes(kw) || a.content.toLowerCase().includes(kw)
    )
  })

  const rules: FormRules = {
    title: [{ required: true, whitespace: true, message: '请输入通知标题', trigger: 'blur' }],
    content: [{ required: true, whitespace: true, message: '请输入通知内容', trigger: 'blur' }],
    clinic_id: [{ required: true, message: '请选择诊所', trigger: 'change' }],
    roles: [
      { type: 'array', required: true, min: 1, message: '请至少选择一个岗位', trigger: 'change' }
    ],
    user_ids: [
      { type: 'array', required: true, min: 1, message: '请至少选择一名接收人', trigger: 'change' }
    ]
  }

  const formatShortTime = (val?: string | null) => (val ? val.slice(5, 16) : '—')

  function switchTargetType(val: NotificationTarget) {
    if (form.target_type === val) return
    form.target_type = val
    form.clinic_id = undefined
    form.roles = []
    form.user_ids = []
    formRef.value?.clearValidate()
  }

  function applyTemplateByKey(key: string) {
    const tpl = quickTemplates.find((t) => t.key === key)
    if (!tpl) return
    form.level = tpl.level
    form.title = tpl.title
    form.content = tpl.content
  }

  function reuseNotification(item: NotificationHistory) {
    form.level = item.level === 'success' ? 'info' : item.level
    form.title = item.title
    form.content = item.content
    ElMessage.success('已填入左侧，选好接收对象即可发送')
  }

  function copyAnnouncementToPush(ann: PlatformAnnouncement) {
    form.level = 'info'
    form.title = ann.title
    form.content = ann.content
    activeTab.value = 'push'
    ElMessage.success('已填入通知表单')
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
      await ElMessageBox.confirm(`确定向「${targetDescription.value}」发送这条通知吗？`, '确认发送', {
        type: 'info',
        confirmButtonText: '确定发送',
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
      ElMessage.success(`发送成功，已通知 ${result.recipient_count} 人`)
      handleReset()
      pagination.page = 1
      await loadHistory()
    } finally {
      sending.value = false
    }
  }

  const loadHistory = async () => {
    historyLoading.value = true
    historyError.value = false
    try {
      const result = await fetchNotificationHistory({
        page: pagination.page,
        size: pagination.size,
        level: historyLevel.value || undefined,
        keyword: historyKeyword.value.trim() || undefined
      })
      historyData.value = result.list
      pagination.total = result.total
    } catch {
      historyError.value = true
    } finally {
      historyLoading.value = false
    }
  }

  function searchHistory() {
    pagination.page = 1
    void loadHistory()
  }

  const loadAnnouncements = async () => {
    annLoading.value = true
    try {
      announcements.value = (await fetchPlatformAnnouncements()).list
    } catch {
      announcements.value = []
    } finally {
      annLoading.value = false
    }
  }

  const openAnnouncementDialog = () => {
    Object.assign(annForm, { title: '', content: '', audience_type: 'all' })
    annVisible.value = true
  }

  const submitAnnouncement = async () => {
    if (annSaving.value) return
    if (!annForm.title.trim() || !annForm.content.trim()) {
      ElMessage.warning('请填写公告标题和内容')
      return
    }
    annSaving.value = true
    try {
      await fetchCreatePlatformAnnouncement({
        title: annForm.title.trim(),
        content: annForm.content.trim(),
        audience_type: annForm.audience_type,
        publish: true
      })
      ElMessage.success('公告已发布')
      annVisible.value = false
      await loadAnnouncements()
    } finally {
      annSaving.value = false
    }
  }

  onMounted(() => {
    void loadTargets()
    void loadHistory()
    void loadAnnouncements()
  })
</script>

<style scoped lang="scss">
  .notify-page {
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    gap: 14px;
    height: 100%;
    min-height: 0;
    overflow: hidden;
    background: transparent;
  }

  .top-bar {
    display: flex;
    flex-wrap: wrap;
    flex-shrink: 0;
    gap: 12px 16px;
    align-items: center;
  }

  .mode-switch {
    display: inline-flex;
    gap: 3px;
    padding: 3px;
    background: color-mix(in srgb, var(--el-text-color-primary) 5%, transparent);
    border-radius: 999px;
  }

  .mode-btn {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    padding: 6px 16px;
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 999px;
    transition: all 0.16s ease;

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, var(--el-bg-color));
      box-shadow: 0 1px 4px color-mix(in srgb, var(--el-color-primary) 14%, transparent);
    }
  }

  .mode-dot {
    padding: 0 6px;
    font-size: 11px;
    font-weight: 600;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 14%, transparent);
    border-radius: 999px;
  }

  .top-hint {
    margin: 0;
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }

  .top-right {
    margin-left: auto;
  }

  /* 双栏发通知 */
  .push-grid {
    display: grid;
    grid-template-columns: minmax(380px, 0.92fr) minmax(420px, 1.15fr);
    gap: 16px;
    flex: 1;
    min-height: 0;
    overflow: hidden;
  }

  .composer-card,
  .history-card,
  .ann-panel {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    overflow: hidden;
  }

  .card-scroll {
    flex: 1;
    min-height: 0;
  }

  .composer-inner {
    padding: 22px 24px 16px;
  }

  .step-block {
    margin-bottom: 22px;
  }

  .step-head {
    display: flex;
    gap: 8px;
    align-items: center;
    margin-bottom: 10px;
  }

  .step-num {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    font-size: 11px;
    font-weight: 700;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
    border-radius: 50%;
  }

  .step-title {
    font-size: 14px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .reach-tag {
    margin-left: auto;
    padding: 2px 9px;
    font-size: 12px;
    font-weight: 500;
    color: #059669;
    background: rgb(16 185 129 / 11%);
    border-radius: 999px;
  }

  .tpl-trigger {
    margin-left: auto;
    font-size: 12px;
  }

  .scope-tabs {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
  }

  .scope-btn {
    padding: 8px 10px;
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-regular);
    white-space: nowrap;
    cursor: pointer;
    background: color-mix(in srgb, var(--el-text-color-primary) 3%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) - 2px);
    transition: all 0.15s ease;

    &:hover {
      border-color: color-mix(in srgb, var(--el-color-primary) 36%, transparent);
    }

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 45%, transparent);
    }
  }

  .level-row {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
  }

  .level-btn {
    --lv-color: #3b82f6;

    display: inline-flex;
    gap: 7px;
    align-items: center;
    justify-content: center;
    padding: 8px 10px;
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-regular);
    white-space: nowrap;
    cursor: pointer;
    background: color-mix(in srgb, var(--el-text-color-primary) 3%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) - 2px);
    transition: all 0.15s ease;

    &.is-warning {
      --lv-color: #f59e0b;
    }

    &.is-error {
      --lv-color: #ef4444;
    }

    .lv-dot {
      width: 7px;
      height: 7px;
      background: var(--lv-color);
      border-radius: 50%;
    }

    &.is-active {
      font-weight: 600;
      color: var(--lv-color);
      background: color-mix(in srgb, var(--lv-color) 10%, transparent);
      border-color: color-mix(in srgb, var(--lv-color) 45%, transparent);
    }
  }

  .composer-foot {
    display: flex;
    flex-shrink: 0;
    gap: 10px;
    align-items: center;
    justify-content: flex-end;
    padding: 14px 24px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  /* 右侧已发记录 */
  .history-head,
  .ann-head {
    display: flex;
    flex-wrap: wrap;
    flex-shrink: 0;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    padding: 16px 22px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .history-title {
    display: flex;
    gap: 8px;
    align-items: center;

    h3 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }

  .count-pill {
    padding: 1px 8px;
    font-size: 12px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
    background: color-mix(in srgb, var(--el-text-color-primary) 6%, transparent);
    border-radius: 999px;
  }

  .history-controls {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .w-170 {
    width: 170px;
  }

  .w-105 {
    width: 105px;
  }

  .w-220 {
    width: 220px;
  }

  .history-list {
    padding: 8px 22px 16px;
  }

  .empty-box {
    padding: 56px 0;
  }

  .record-item {
    padding: 16px 0;
    border-bottom: 1px solid var(--el-border-color-lighter);

    &:last-child {
      border-bottom: 0;
    }
  }

  .record-top {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    justify-content: space-between;
  }

  .record-title-row {
    display: flex;
    gap: 8px;
    align-items: center;
    min-width: 0;

    h4 {
      margin: 0;
      font-size: 14px;
      font-weight: 600;
      line-height: 1.45;
      color: var(--el-text-color-primary);
    }
  }

  .record-time {
    flex-shrink: 0;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  .record-body {
    margin: 7px 0 10px;
    font-size: 13px;
    line-height: 1.65;
    color: var(--el-text-color-regular);
    white-space: pre-wrap;
  }

  .record-foot {
    display: flex;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
  }

  .record-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .history-foot {
    display: flex;
    flex-shrink: 0;
    justify-content: flex-end;
    padding: 10px 22px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  /* 平台公告列表 */
  .ann-panel {
    flex: 1;
  }

  .ann-list {
    padding: 8px 22px 16px;
  }

  .ann-item {
    padding: 18px 0;
    border-bottom: 1px solid var(--el-border-color-lighter);

    &:last-child {
      border-bottom: 0;
    }
  }

  .ann-item-top {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
  }

  .ann-title-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;

    h4 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }

  .ann-item-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .muted {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  @media (width <= 1040px) {
    .notify-page {
      height: auto;
      overflow: visible;
    }

    .push-grid {
      grid-template-columns: minmax(0, 1fr);
      overflow: visible;
    }
  }
</style>
