<template>
  <ElDialog
    v-model="visible"
    :title="`${patientName || '当前患者'} · 推送患者端小程序`"
    width="min(680px, 94vw)"
    append-to-body
    :close-on-click-modal="false"
  >
    <div class="portal-dialog-tabs" role="tablist">
      <button
        type="button"
        role="tab"
        :aria-selected="activeTab === 'publish'"
        class="portal-tab-btn"
        :class="{ 'is-active': activeTab === 'publish' }"
        @click="activeTab = 'publish'"
      >
        生成并推送
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="activeTab === 'history'"
        class="portal-tab-btn"
        :class="{ 'is-active': activeTab === 'history' }"
        @click="activeTab = 'history'"
      >
        小程序记录与回复
        <span v-if="overview.pendingReplies.length" class="tab-count">
          {{ overview.pendingReplies.length }}
        </span>
      </button>
    </div>

    <div v-if="activeTab === 'publish'" class="publish-pane">
      <div class="publish-tip">
        <ArtSvgIcon icon="ri:shield-check-line" />
        <span>仅向患者本人小程序展示您核实并编辑后的内容，不会直接暴露诊所内部病历原文。</span>
      </div>

      <div class="publish-type-bar">
        <div class="kind-pills" role="radiogroup" aria-label="推送类型">
          <button
            v-for="opt in kindOptions"
            :key="opt.value"
            type="button"
            class="kind-pill"
            :class="{ 'is-active': form.kind === opt.value }"
            @click="switchKind(opt.value)"
          >
            {{ opt.label }}
          </button>
        </div>
        <ElButton
          v-if="form.kind !== 'message'"
          size="small"
          plain
          type="primary"
          @click="regenerateDraft"
        >
          按当前病历/处方生成
        </ElButton>
      </div>

      <div v-if="form.kind === 'care'" class="template-row">
        <span class="template-label">快捷宣教模板：</span>
        <button
          v-for="tpl in PORTAL_CARE_TEMPLATES"
          :key="tpl.key"
          type="button"
          class="template-chip"
          @click="appendTemplate(tpl.text)"
        >
          + {{ tpl.label }}
        </button>
      </div>

      <ElForm label-position="top" class="publish-form">
        <ElFormItem label="标题">
          <ElInput v-model="form.title" maxlength="120" placeholder="请输入推送标题" />
        </ElFormItem>
        <ElFormItem label="经核实、展示给患者的内容">
          <ElInput
            v-model="form.content"
            type="textarea"
            :rows="7"
            maxlength="2000"
            show-word-limit
            placeholder="请核对或补充面向患者的就诊摘要、用药与注意事项"
          />
        </ElFormItem>
      </ElForm>

      <div class="publish-footer">
        <ElCheckbox v-if="form.kind === 'visit'" v-model="alsoPublishCare">
          同时生成并推送「诊后注意事项」（患者可在小程序点“已理解 / 需要解释”）
        </ElCheckbox>
        <span v-else class="footer-hint">
          {{
            form.kind === 'care'
              ? '推送至小程序「诊后」页，患者可反馈“已理解”或“需要解释”。'
              : '推送至小程序「消息通知」。'
          }}
        </span>
        <div class="footer-btns">
          <ElButton @click="visible = false">取消</ElButton>
          <ElButton
            type="primary"
            :loading="saving"
            :disabled="!canEdit || !patientId"
            @click="submitPublish"
          >
            确认推送到小程序
          </ElButton>
        </div>
      </div>
    </div>

    <div v-else class="history-pane">
      <div class="history-toolbar">
        <div class="history-stats">
          <span>诊前补充 {{ overview.prechecks.length }}</span>
          <span>待处理/需解释 {{ overview.pendingReplies.length }}</span>
          <span>已推送 {{ overview.publishedCount }}</span>
        </div>
        <ElButton size="small" :loading="loading" @click="emit('refresh')">刷新</ElButton>
      </div>

      <ElScrollbar max-height="50vh" v-loading="loading">
        <ElEmpty v-if="!loading && !items.length" description="该患者暂无小程序服务记录" />
        <div v-else class="history-list">
          <article v-for="item in items" :key="item.id" class="history-item">
            <div class="item-head">
              <div class="item-title-wrap">
                <ElTag size="small" effect="plain" :type="kindTagType(item.kind)">
                  {{ kindLabels[item.kind] || item.kind }}
                </ElTag>
                <strong>{{ item.title }}</strong>
              </div>
              <ElTag size="small" :type="statusTagType(item.status)">
                {{ statusLabels[item.status] || item.status }}
              </ElTag>
            </div>

            <div class="item-meta">
              <span>{{ item.created_at }}</span>
              <span v-if="item.visit_date">
                · 期望 {{ item.visit_date }} {{ item.period === 'am' ? '上午' : '下午' }}
              </span>
            </div>

            <p class="item-body">{{ item.content }}</p>

            <div v-if="item.kind === 'precheck' && !readonly" class="item-quick-actions">
              <ElButton
                size="small"
                plain
                type="primary"
                @click="emit('apply-chief', item.content)"
              >
                带入主诉
              </ElButton>
              <ElButton size="small" plain @click="emit('apply-present', item.content)">
                带入现病史
              </ElButton>
            </div>

            <p v-if="item.reply" class="item-reply">
              <strong>诊所回复：</strong>{{ item.reply }}
            </p>

            <div
              v-if="canEdit && ['pending', 'needs_help'].includes(item.status)"
              class="reply-box"
            >
              <ElInput
                v-model="drafts[item.id]"
                type="textarea"
                :rows="2"
                maxlength="2000"
                placeholder="输入核实后的回复，患者可在小程序详情查看"
              />
              <ElButton
                size="small"
                type="primary"
                :loading="replyingId === item.id"
                :disabled="!drafts[item.id]?.trim()"
                @click="submitReply(item)"
              >
                回复患者
              </ElButton>
            </div>
          </article>
        </div>
      </ElScrollbar>
    </div>
  </ElDialog>
</template>

<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import { ElMessage } from 'element-plus'
  import { publishPortalItem, replyPortalItem, type PortalItem } from '@/api/patient-portal'
  import {
    buildPostCareDraft,
    buildVisitSummaryDraft,
    PORTAL_CARE_TEMPLATES,
    summarizePortalItems,
    type OutpatientPortalDraftInput
  } from '../utils/patientPortalSummary'

  type PublishKind = 'visit' | 'care' | 'message'

  const props = defineProps<{
    patientId: number
    patientName: string
    canEdit: boolean
    readonly: boolean
    items: PortalItem[]
    loading: boolean
    initialTab?: 'publish' | 'history'
    draftInput: OutpatientPortalDraftInput
  }>()

  const emit = defineEmits<{
    refresh: []
    'apply-chief': [text: string]
    'apply-present': [text: string]
  }>()

  const visible = defineModel<boolean>('visible', { default: false })
  const activeTab = ref<'publish' | 'history'>('publish')
  const saving = ref(false)
  const replyingId = ref<number | null>(null)
  const alsoPublishCare = ref(true)
  const drafts = ref<Record<number, string>>({})
  const form = ref<{ kind: PublishKind; title: string; content: string }>({
    kind: 'visit',
    title: '',
    content: ''
  })

  const kindOptions: Array<{ value: PublishKind; label: string }> = [
    { value: 'visit', label: '就诊摘要' },
    { value: 'care', label: '诊后事项' },
    { value: 'message', label: '站内消息' }
  ]

  const kindLabels: Record<string, string> = {
    precheck: '诊前补充',
    appointment: '预约申请',
    question: '诊后提问',
    visit: '就诊摘要',
    care: '诊后事项',
    message: '站内消息'
  }

  const statusLabels: Record<string, string> = {
    pending: '待处理',
    cancelled: '已取消',
    published: '已发布',
    understood: '患者已理解',
    needs_help: '需要解释',
    replied: '已回复'
  }

  const overview = computed(() => summarizePortalItems(props.items))

  const kindTagType = (kind: string) => {
    if (kind === 'precheck') return 'primary'
    if (kind === 'care') return 'success'
    if (kind === 'question') return 'warning'
    return 'info'
  }

  const statusTagType = (status: string) => {
    if (status === 'needs_help') return 'warning'
    if (status === 'pending') return 'danger'
    if (status === 'understood' || status === 'replied') return 'success'
    return 'info'
  }

  function applyGeneratedDraft(kind: PublishKind) {
    if (kind === 'visit') {
      const draft = buildVisitSummaryDraft(props.draftInput)
      form.value = { kind, title: draft.title, content: draft.content }
      return
    }
    if (kind === 'care') {
      const draft = buildPostCareDraft(props.draftInput)
      form.value = { kind, title: draft.title, content: draft.content }
      return
    }
    form.value = { kind, title: '', content: '' }
  }

  function switchKind(kind: PublishKind) {
    if (form.value.kind === kind) return
    applyGeneratedDraft(kind)
  }

  function regenerateDraft() {
    applyGeneratedDraft(form.value.kind)
    ElMessage.success('已按当前病历与处方更新草稿')
  }

  function appendTemplate(text: string) {
    const current = form.value.content.trim()
    form.value.content = current ? `${current}\n\n${text}` : text
    if (!form.value.title.trim()) {
      form.value.title = '诊后用药与居家注意事项'
    }
  }

  async function submitPublish() {
    if (!props.patientId) {
      ElMessage.warning('请先选定患者或保存快速接诊档案后再推送')
      return
    }
    if (!form.value.title.trim() || !form.value.content.trim()) {
      ElMessage.warning('请填写标题与内容')
      return
    }
    if (saving.value) return
    saving.value = true
    try {
      await publishPortalItem({
        patient_id: props.patientId,
        kind: form.value.kind,
        title: form.value.title.trim(),
        content: form.value.content.trim()
      })
      if (form.value.kind === 'visit' && alsoPublishCare.value) {
        const careDraft = buildPostCareDraft(props.draftInput)
        await publishPortalItem({
          patient_id: props.patientId,
          kind: 'care',
          title: careDraft.title,
          content: careDraft.content
        })
        ElMessage.success('已同步推送「就诊摘要」与「诊后注意事项」到患者小程序')
      } else {
        ElMessage.success('已推送到患者小程序')
      }
      emit('refresh')
      activeTab.value = 'history'
    } catch {
      /* HTTP 层已提示 */
    } finally {
      saving.value = false
    }
  }

  async function submitReply(item: PortalItem) {
    const text = drafts.value[item.id]?.trim()
    if (!text || replyingId.value !== null) return
    replyingId.value = item.id
    try {
      await replyPortalItem(item.id, text)
      delete drafts.value[item.id]
      ElMessage.success('已回复患者')
      emit('refresh')
    } catch {
      /* HTTP 层已提示，保留草稿 */
    } finally {
      replyingId.value = null
    }
  }

  watch(
    () => visible.value,
    (open) => {
      if (!open) return
      activeTab.value = props.initialTab || 'publish'
      drafts.value = {}
      alsoPublishCare.value = true
      applyGeneratedDraft('visit')
      emit('refresh')
    }
  )
</script>

<style scoped lang="scss">
  .portal-dialog-tabs {
    display: inline-flex;
    gap: 4px;
    padding: 3px;
    margin-bottom: 12px;
    background: var(--el-fill-color);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 9px;
  }

  .portal-tab-btn {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    padding: 5px 12px;
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 7px;
    transition:
      color 0.16s ease,
      background-color 0.16s ease;

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: var(--el-bg-color);
      box-shadow: 0 1px 3px rgb(15 23 42 / 8%);
    }
  }

  .tab-count {
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    font-size: 11px;
    font-weight: 600;
    line-height: 18px;
    color: #fff;
    text-align: center;
    background: var(--el-color-danger);
    border-radius: 999px;
  }

  .publish-tip {
    display: flex;
    gap: 6px;
    align-items: center;
    padding: 8px 10px;
    margin-bottom: 10px;
    font-size: 12px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
    border-radius: 8px;
  }

  .publish-type-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
  }

  .kind-pills {
    display: inline-flex;
    gap: 6px;
  }

  .kind-pill {
    padding: 4px 12px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: var(--el-fill-color-light);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 999px;
    transition: all 0.16s ease;

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 35%, transparent);
    }
  }

  .template-row {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
    margin-bottom: 10px;
  }

  .template-label {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .template-chip {
    padding: 2px 9px;
    font-size: 12px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: var(--el-fill-color-light);
    border: 1px dashed var(--el-border-color);
    border-radius: 999px;
    transition: all 0.15s ease;

    &:hover {
      color: var(--el-color-primary);
      border-color: var(--el-color-primary);
    }
  }

  .publish-form {
    :deep(.el-form-item) {
      margin-bottom: 10px;
    }
  }

  .publish-footer {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding-top: 8px;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .footer-hint {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .footer-btns {
    display: flex;
    gap: 8px;
    justify-content: flex-end;
  }

  .history-toolbar {
    display: flex;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
  }

  .history-stats {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .history-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding-right: 4px;
  }

  .history-item {
    padding: 12px;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 10px;
  }

  .item-head {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
  }

  .item-title-wrap {
    display: flex;
    gap: 6px;
    align-items: center;
    min-width: 0;

    strong {
      overflow: hidden;
      font-size: 13px;
      color: var(--el-text-color-primary);
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  .item-meta {
    margin-top: 4px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .item-body {
    margin: 8px 0 0;
    font-size: 13px;
    line-height: 1.6;
    color: var(--el-text-color-primary);
    white-space: pre-wrap;
    overflow-wrap: anywhere;
  }

  .item-quick-actions {
    display: flex;
    gap: 6px;
    margin-top: 8px;
  }

  .item-reply {
    padding: 8px 10px;
    margin: 8px 0 0;
    font-size: 12px;
    line-height: 1.6;
    color: var(--el-text-color-regular);
    white-space: pre-wrap;
    background: color-mix(in srgb, var(--el-color-primary) 7%, transparent);
    border-radius: 6px;
  }

  .reply-box {
    display: flex;
    flex-direction: column;
    gap: 8px;
    align-items: flex-end;
    margin-top: 10px;
  }
</style>
