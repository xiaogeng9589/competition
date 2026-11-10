<template>
  <div class="ai-consultation-panel">
    <header v-if="messages.length" class="consultation-heading">
      <div class="assistant-identity">
        <span class="assistant-mark"><ArtSvgIcon icon="ri:sparkling-2-fill" /></span>
        <div><strong>AI 诊疗助手</strong></div>
      </div>
      <span class="assistant-status" :class="{ busy: sending }">{{
        sending ? '思考中' : '在线'
      }}</span>
    </header>
    <div v-if="messages.length" class="consultation-toolbar">
      <span class="consultation-mode"
        ><ArtSvgIcon icon="ri:stethoscope-line" />{{
          medicalTemplate === 'chinese' ? '中医辅助诊疗' : '西医辅助诊疗'
        }}</span
      >
      <ElButton
        v-if="medicalTemplate === 'chinese'"
        text
        size="small"
        :aria-expanded="settingsOpen"
        aria-controls="ai-analysis-settings"
        @click="toggleSettings"
      >
        <ArtSvgIcon icon="ri:equalizer-line" />分析设置
      </ElButton>
    </div>
    <div class="chat-view">
      <ElScrollbar ref="chatScroll" class="chat-messages" view-class="chat-message-list">
        <section v-if="!messages.length" class="launch-card art-card-xs" aria-label="生成诊疗方案">
          <h3><ArtSvgIcon icon="ri:sparkling-2-fill" />AI 诊疗助手</h3>
          <p class="launch-description">基于病历，生成诊疗参考</p>
          <div class="launch-options">
            <span>诊疗类型</span>
            <strong>{{ medicalTemplate === 'chinese' ? '中医' : '西医' }}</strong>
          </div>
          <template v-if="medicalTemplate === 'chinese'">
            <AiTcmSettings
              v-model:school="school"
              v-model:treatments="treatments"
              v-model:herb-count="herbCount"
              :schools="schools"
              :methods="methods"
              :disabled="sending"
            />
          </template>
          <ElButton
            class="generate-button"
            type="primary"
            :disabled="!canAnalyze || sending"
            @click="runAnalysis"
            >生成方案</ElButton
          >
          <p v-if="!canAnalyze" class="launch-missing" role="status"
            >请完善{{ missingInputs.join('、') }}</p
          >
          <AiUsageDisclaimer />
        </section>
        <div
          v-if="messages.length && settingsOpen && medicalTemplate === 'chinese'"
          id="ai-analysis-settings"
          class="expanded-settings"
        >
          <AiTcmSettings
            v-model:school="school"
            v-model:treatments="treatments"
            v-model:herb-count="herbCount"
            :schools="schools"
            :methods="methods"
            :disabled="sending"
          />
        </div>
        <details v-if="messages.length" class="record-context">
          <summary>
            <ArtSvgIcon icon="ri:file-list-3-line" />
            <span class="record-context-title">{{ patientSummary }}</span>
            <span class="record-context-state">{{ canAnalyze ? '病历已关联' : '待完善' }}</span>
            <ArtSvgIcon icon="ri:arrow-down-s-line" class="context-chevron" />
          </summary>
          <div class="record-preview">
            <p v-for="field in recordPreview" :key="field.label"
              ><span>{{ field.label }}</span
              >{{ field.value }}</p
            >
            <p v-if="!recordPreview.length">填写左侧病历后，这里会同步显示。</p>
            <p class="record-preview-hint">{{
              historyRecords?.length
                ? `同时参考最近 ${Math.min(historyRecords.length, 5)} 次就诊记录`
                : '分析时读取本次病历资料'
            }}</p>
          </div>
        </details>
        <div v-if="messages.length && staleAnalysis" class="analysis-context warning" role="status">
          <span class="context-dot" :class="{ ready: canAnalyze && !staleAnalysis }"></span
          >{{ contextNote }}
        </div>
        <article
          v-for="(message, index) in messages"
          :key="index"
          class="chat-message"
          :class="message.role"
        >
          <div v-if="message.kind !== 'analysis'" class="message-label">
            <span v-if="message.role === 'assistant'" class="message-avatar"
              ><ArtSvgIcon icon="ri:sparkling-2-fill"
            /></span>
            {{ message.role === 'user' ? '我' : '诊疗助手' }}
            <span v-if="message.kind === 'analysis'" class="analysis-label">病历分析</span>
          </div>
          <details
            v-if="message.role === 'assistant'"
            class="thinking-panel"
            :open="message.status === 'pending'"
          >
            <summary>
              <ArtSvgIcon
                :icon="
                  message.status === 'pending'
                    ? 'ri:loader-4-line'
                    : message.status === 'complete'
                      ? 'ri:check-line'
                      : 'ri:error-warning-line'
                "
                :class="{ spinning: message.status === 'pending' }"
              />
              <span role="status">{{ thinkingLabel(message) }}</span>
              <ArtSvgIcon icon="ri:arrow-down-s-line" />
            </summary>
            <p v-if="message.thinkingSummary" class="thinking-source">模型返回的分析摘要</p>
            <p class="thinking-copy">{{
              message.thinkingSummary ||
              (message.status === 'pending'
                ? '请求已发送，等待模型返回分析摘要或诊疗建议。'
                : '本次未返回分析摘要。')
            }}</p>
          </details>
          <AiAnalysisResult
            v-if="
              message.kind === 'analysis' &&
              analysisSections(message.content, message.evidence).length
            "
            :sections="analysisSections(message.content, message.evidence)"
            :disabled="message.status !== 'complete' || sending"
            :target="(title) => adoptionTarget(title)?.label"
            @adopt="adoptSection"
          />
          <div
            v-else-if="message.content"
            class="message-body"
            :class="{ 'is-pending': message.status === 'pending' && !message.content }"
            >{{ message.content || (message.status === 'pending' ? '正在结合病历思考…' : '') }}</div
          >
          <p v-if="message.note" class="message-note" role="status">{{ message.note }}</p>
          <details v-if="message.evidence?.length" class="chat-evidence">
            <summary>参考资料 · {{ message.evidence.length }} 条</summary>
            <div v-for="item in message.evidence" :key="`${item.ref_num}-${item.id}`">
              <a
                v-if="safeUrl(item.url)"
                :href="safeUrl(item.url)"
                target="_blank"
                rel="noopener noreferrer"
                >[{{ item.ref_num }}] {{ item.title_zh || item.title || '参考资料' }}</a
              >
              <span v-else
                >[{{ item.ref_num }}] {{ item.title_zh || item.title || '参考资料' }}</span
              >
            </div>
          </details>
          <ElButton
            v-if="message.status === 'failed' && index === messages.length - 1 && !sending"
            size="small"
            link
            type="primary"
            @click="message.kind === 'analysis' ? runAnalysis() : sendChat(true)"
            >重新发送</ElButton
          >
        </article>
        <div v-if="canChat && !sending" class="suggested-questions">
          <span>继续追问</span>
          <button
            v-for="question in suggestedQuestions"
            :key="question.label"
            type="button"
            @click="askSuggested(question.prompt)"
            >{{ question.label }}<ArtSvgIcon icon="ri:arrow-right-s-line"
          /></button>
        </div>
      </ElScrollbar>
      <div v-if="messages.length" class="chat-composer">
        <div v-if="!canChat && !sending" class="analysis-launch">
          <ElButton type="primary" :disabled="!canAnalyze" @click="runAnalysis"
            ><ArtSvgIcon icon="ri:sparkling-line" />{{
              analysisId ? '重新分析' : '分析病历'
            }}</ElButton
          >
        </div>
        <ElButton v-if="sending && !canChat" size="small" @click="chatController?.abort()"
          >停止分析</ElButton
        >
        <div v-if="canChat" class="composer-input" :class="{ locked: !canChat }">
          <ElInput
            v-model="draft"
            :disabled="!canChat || sending"
            type="textarea"
            :autosize="{ minRows: 2, maxRows: 5 }"
            :maxlength="6000"
            resize="none"
            :placeholder="canChat ? '补充病情，或提出你的问题…' : '病历分析完成后，可继续对话'"
            aria-label="诊疗对话内容"
            @keydown.enter="onEnter"
          />
          <div class="composer-actions">
            <ElButton
              v-if="canChat"
              size="small"
              text
              :disabled="sending || !canAnalyze"
              @click="runAnalysis"
              ><ArtSvgIcon icon="ri:refresh-line" />重新分析</ElButton
            >
            <span v-else class="composer-lock"
              ><ArtSvgIcon icon="ri:lock-2-line" />先分析，后对话</span
            >
            <ElButton v-if="sending" size="small" @click="chatController?.abort()"
              >停止回复</ElButton
            >
            <ElButton
              v-else
              class="send-button"
              type="primary"
              size="small"
              :disabled="!draft.trim() || !canChat"
              aria-label="发送"
              title="Enter 发送，Shift + Enter 换行"
              @click="sendChat()"
              ><ArtSvgIcon icon="ri:arrow-up-line"
            /></ElButton>
          </div>
        </div>
        <AiUsageDisclaimer />
      </div>
    </div>
    <ElDialog
      v-model="adoptionOpen"
      title="选择填入内容"
      width="min(420px, 92vw)"
      append-to-body
      destroy-on-close
    >
      <p class="adoption-hint">{{
        adoptionOptions.length
          ? '存在候选内容，请选择要填入的一项。'
          : '未识别到明确的核心内容，请核对原文后填写。'
      }}</p>
      <ElRadioGroup
        v-if="adoptionOptions.length"
        v-model="adoptionChoice"
        class="adoption-options"
        @change="adoptionDraft = String($event)"
      >
        <ElRadio v-for="option in adoptionOptions" :key="option" :value="option">{{
          option
        }}</ElRadio>
      </ElRadioGroup>
      <ElInput
        v-model="adoptionDraft"
        type="textarea"
        :rows="3"
        placeholder="仅填写需要写入病历的核心内容"
        aria-label="待填入的核心内容"
      />
      <template #footer
        ><ElButton @click="adoptionOpen = false">取消</ElButton
        ><ElButton type="primary" :disabled="!adoptionDraft.trim()" @click="confirmAdoption"
          >确认填入</ElButton
        ></template
      >
    </ElDialog>
  </div>
</template>
<script setup lang="ts">
  import { ElMessage } from 'element-plus'
  import { parseAiHerbalPrescription } from '../utils/aiHerbalPrescription'
  import { parseAiPrescriptionDraft } from '../utils/aiPrescriptionFields'
  import { extractAiAdoption } from '../utils/aiAdoption'
  import { cleanAiText } from '../utils/aiResultText'
  import AiTcmSettings from './AiTcmSettings.vue'
  import AiUsageDisclaimer from './AiUsageDisclaimer.vue'
  import AiAnalysisResult from './AiAnalysisResult.vue'
  import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
  import type { ScrollbarInstance } from 'element-plus'
  import {
    streamAiDiagnosis,
    type AiChatMessage,
    type AiEvidence,
    type AiDiagnosisRequest
  } from '@/api/ai'
  import { useUserStore } from '@/store/modules/user'
  import ArtSvgIcon from '@/components/core/base/art-svg-icon/index.vue'
  import { analysisMissingInputs, type AiAssistContext } from '../utils/aiClinicalContext'

  const props = defineProps<AiAssistContext>()
  const emit = defineEmits<{ adopt: [field: string, value: string] }>()
  const settingsOpen = ref(false)
  function toggleSettings() {
    settingsOpen.value = !settingsOpen.value
    if (settingsOpen.value) nextTick(() => chatScroll.value?.setScrollTop(0))
  }
  const patientSummary = computed(() => {
    const record = props.medicalRecord || {}
    const age = props.patientAge ?? record.patient_age
    return [
      record.patient_name?.trim() || (props.patientId ? '当前患者' : '本次就诊'),
      record.patient_gender === 1 ? '男' : record.patient_gender === 2 ? '女' : '',
      age !== undefined && age !== null ? `${age}岁` : ''
    ]
      .filter(Boolean)
      .join(' · ')
  })
  const recordPreview = computed(() => {
    const record = props.medicalRecord || {}
    return [
      { label: '主诉', value: record.chief_complaint },
      { label: '现病史', value: record.present_illness },
      { label: '既往史', value: record.past_history },
      { label: '过敏史', value: record.allergy_history },
      { label: '体格检查', value: record.physical_exam },
      { label: '辅助检查', value: record.auxiliary_exam }
    ].filter((field) => field.value?.trim())
  })
  const suggestedQuestions = [
    {
      label: '还需补充哪些问诊？',
      prompt: '结合这位患者的病历和前面的对话，还需要补充哪些问诊信息？'
    },
    {
      label: '有哪些鉴别要点？',
      prompt: '结合当前患者的病历分析和已补充的信息，请说明需要关注的鉴别要点。'
    },
    {
      label: '用药需要注意什么？',
      prompt: '结合当前患者的情况及前面的诊疗讨论，用药有哪些需要核对和注意的事项？'
    }
  ]
  function askSuggested(prompt: string) {
    if (!canChat.value || sending.value) return
    draft.value = prompt
    void sendChat()
  }
  const analysisId = ref<number>()
  const analyzedSnapshot = ref('')
  const school = ref('shanghan')
  const treatments = ref(['herbs'])
  const herbCount = ref('10-15')
  const schools = [
    { value: 'shanghan', label: '伤寒派' },
    { value: 'wenbing', label: '温病派' },
    { value: 'jingfang', label: '经方派' },
    { value: 'shifang', label: '时方派' },
    { value: 'huozhenpai', label: '火神派' },
    { value: 'butuopai', label: '补土派' }
  ]
  const methods = [
    { value: 'herbs', label: '中药' },
    { value: 'acupuncture', label: '针灸' },
    { value: 'moxibustion', label: '艾灸' },
    { value: 'cupping', label: '拔罐' },
    { value: 'scraping', label: '刮痧' },
    { value: 'plaster', label: '贴敷' }
  ]
  const snapshot = computed(() =>
    JSON.stringify([props, school.value, treatments.value, herbCount.value])
  )
  const missingInputs = computed(() => analysisMissingInputs(props))
  const canAnalyze = computed(() => missingInputs.value.length === 0)
  const staleAnalysis = computed(
    () => !!analysisId.value && analyzedSnapshot.value !== snapshot.value
  )
  const canChat = computed(() => !!analysisId.value && !staleAnalysis.value)
  const contextNote = computed(() =>
    staleAnalysis.value
      ? '病历或分析设置已变化，请重新分析后继续对话'
      : !canAnalyze.value
        ? `请先填写${missingInputs.value.join('、')}`
        : analysisId.value
          ? '病历分析已完成，可以继续对话'
          : '资料已就绪，点击“分析病历”开始'
  )
  interface ChatMessage extends AiChatMessage {
    kind?: 'analysis'
    status?: 'pending' | 'complete' | 'failed' | 'stopped'
    note?: string
    evidence?: AiEvidence[]
    thinkingSummary?: string
    thinkingSeen?: boolean
  }
  function thinkingLabel(message: ChatMessage): string {
    if (message.status === 'failed') return '分析未完成'
    if (message.status === 'stopped') return '分析已停止'
    if (message.status === 'complete') return '分析完成'
    if (message.content) return '正在生成诊疗建议'
    return message.thinkingSeen ? '正在分析病历' : '等待模型响应'
  }
  function analysisSections(
    content: string,
    evidence?: AiEvidence[]
  ): Array<{ title: string; content: string }> {
    content = cleanAiText(
      content,
      evidence?.map((item) => item.ref_num)
    )
    const heading = /(?:^|\n)[ \t]*【([^】\n]{1,30})】[：:]?[ \t]*/g
    const sections: Array<{ title: string; content: string }> = []
    let match: RegExpExecArray | null
    let start = 0
    while ((match = heading.exec(content))) {
      if (sections.length)
        sections[sections.length - 1].content = content.slice(start, match.index).trim()
      else if (content.slice(0, match.index).trim())
        sections.push({ title: '', content: content.slice(0, match.index).trim() })
      sections.push({ title: match[1], content: '' })
      start = heading.lastIndex
    }
    if (sections.length) sections[sections.length - 1].content = content.slice(start).trim()
    return sections
  }
  function adoptionTarget(title: string): { field: string; label: string } | undefined {
    const targets: Record<string, { field: string; label: string }> = {
      诊断分析: { field: 'diagnosis', label: '诊断' },
      辨证分析: { field: 'syndrome', label: '辨证' },
      治疗方法:
        props.medicalTemplate === 'chinese'
          ? { field: 'treatment', label: '治法' }
          : { field: 'disposition', label: '处置' },
      中药建议: { field: 'formula', label: '方药' },
      处方明细: { field: 'structured_prescription', label: '全部处方字段' },
      中药处方: { field: 'tcm_prescription', label: '开方（核对库存）' },
      药品建议: { field: 'disposition', label: '处置（用药建议）' },
      诊疗建议: { field: 'disposition', label: '处置' },
      医嘱: { field: 'advice', label: '医嘱' },
      风险与随访: { field: 'advice', label: '医嘱（随访）' }
    }
    return targets[title]
  }
  function adoptSection(section: { title: string; content: string }) {
    const target = adoptionTarget(section.title)
    if (!target || sending.value || !section.content.trim()) return
    if (target.field === 'structured_prescription') {
      const draft = parseAiPrescriptionDraft(section.content)
      if (!draft || (!draft.items.length && !draft.services.length))
        return ElMessage.warning('暂无可填入的处方明细')
      emit('adopt', 'structured_prescription', JSON.stringify(draft))
      return
    }
    if (target.field === 'tcm_prescription') {
      const analysis = messages.value.find(
        (message) => message.kind === 'analysis' && message.status === 'complete'
      )
      const details =
        analysis &&
        analysisSections(analysis.content, analysis.evidence).find(
          (item) => item.title === '处方明细'
        )
      const plan = details && parseAiPrescriptionDraft(details.content)
      const herbs = plan && plan.items.filter((item) => item.prescription_kind === 'herbal')
      if (herbs && herbs.length) {
        emit(
          'adopt',
          'structured_prescription',
          JSON.stringify({
            items: herbs,
            services: [],
            herbal_regimen: plan && plan.herbal_regimen
          })
        )
        return
      }
      const prescription = parseAiHerbalPrescription(section.content)
      if (!prescription)
        return ElMessage.warning('需明确饮片方名、每味单剂克数、总剂数和煎服法后，才能填入开方')
      emit('adopt', 'tcm_prescription', JSON.stringify(prescription))
      return
    }
    const extracted = extractAiAdoption(target.field, section.content)
    if (extracted.needsChoice || !extracted.values.length) {
      adoptionField.value = target.field
      adoptionOptions.value = extracted.values
      adoptionDraft.value = ''
      adoptionChoice.value = ''
      adoptionSnapshot = snapshot.value
      adoptionOpen.value = true
      return
    }
    emit('adopt', `record:${target.field}`, extracted.values.join('\n'))
  }
  const adoptionOpen = ref(false)
  const adoptionField = ref('')
  const adoptionOptions = ref<string[]>([])
  const adoptionChoice = ref('')
  const adoptionDraft = ref('')
  let adoptionSnapshot = ''
  function confirmAdoption() {
    if (adoptionSnapshot !== snapshot.value) {
      adoptionOpen.value = false
      ElMessage.warning('病历已变化，请重新选择填入内容')
      return
    }
    if (!adoptionDraft.value.trim()) return
    emit('adopt', `record:${adoptionField.value}`, adoptionDraft.value.trim())
    adoptionOpen.value = false
  }
  const messages = ref<ChatMessage[]>([])
  const draft = ref('')
  const sending = ref(false)
  const chatScroll = ref<ScrollbarInstance>()
  const userStore = useUserStore()
  let chatController: AbortController | null = null
  async function runAnalysis() {
    if (sending.value || !canAnalyze.value) return
    clearChat()
    settingsOpen.value = false
    const requestSnapshot = snapshot.value
    const { patient_name, patient_age, patient_gender, ...record } = props.medicalRecord || {}
    const data: AiDiagnosisRequest = {
      interaction: 'analysis',
      response_style: 'structured',
      patient_id: props.patientId || undefined,
      patient_name,
      patient_age: props.patientAge ?? patient_age,
      patient_gender,
      visit_record_id: props.patientId ? props.visitRecordId : undefined,
      medical_record: record,
      history_records: props.patientId ? props.historyRecords?.slice(0, 5) || [] : [],
      ...(props.medicalTemplate === 'chinese'
        ? {
            mode: 'tcm',
            tcm_school: school.value,
            treatment_methods: [...treatments.value],
            herb_count_range: herbCount.value
          }
        : {})
    }
    messages.value.push({ role: 'assistant', content: '', kind: 'analysis', status: 'pending' })
    const reply = messages.value[0]
    const controller = new AbortController()
    chatController = controller
    sending.value = true
    let timedOut = false
    const timer = window.setTimeout(() => {
      timedOut = true
      controller.abort()
    }, 270000)
    try {
      for await (const chunk of streamAiDiagnosis(
        data,
        userStore.accessToken || '',
        controller.signal
      )) {
        if (chatController !== controller) return
        if (chunk.error) throw new Error(chunk.error)
        if (chunk.reasoning || chunk.thinking) reply.thinkingSeen = true
        if (chunk.thinking?.summary) {
          reply.thinkingSummary = chunk.thinking.summary
          scrollToEnd()
        }
        if (chunk.content) {
          reply.content += chunk.content
          scrollToEnd()
        }
        if (chunk.evidence) reply.evidence = [...(reply.evidence || []), ...chunk.evidence]
        if (chunk.done) {
          if (!reply.content.trim() || !chunk.analysis_id) throw new Error('分析未完成，请重新分析')
          reply.status = 'complete'
          analyzedSnapshot.value = requestSnapshot
          analysisId.value = chunk.analysis_id
          break
        }
      }
      if (reply.status === 'pending') throw new Error('分析中断，请重新分析')
    } catch (error) {
      if (chatController !== controller) return
      reply.status = controller.signal.aborted && !timedOut ? 'stopped' : 'failed'
      reply.note = timedOut
        ? '分析超时，请重试'
        : controller.signal.aborted
          ? '分析已停止，请重新分析后继续对话'
          : error instanceof Error
            ? error.message
            : '分析失败，请重试'
    } finally {
      window.clearTimeout(timer)
      if (chatController === controller) {
        chatController = null
        sending.value = false
        scrollToEnd()
      }
    }
  }
  const safeUrl = (value?: string) => {
    try {
      const url = new URL(value || '')
      return ['http:', 'https:'].includes(url.protocol) ? url.href : undefined
    } catch {
      return undefined
    }
  }
  const scrollToEnd = () =>
    nextTick(() => chatScroll.value?.setScrollTop(chatScroll.value.wrapRef?.scrollHeight || 0))
  function clearChat() {
    chatController?.abort()
    chatController = null
    sending.value = false
    messages.value = []
    draft.value = ''
    analysisId.value = undefined
    analyzedSnapshot.value = ''
  }
  const patientScope = computed(() =>
    JSON.stringify([
      props.patientId,
      props.visitRecordId,
      props.medicalTemplate,
      props.patientId ? '' : props.medicalRecord?.patient_name || ''
    ])
  )
  watch(patientScope, clearChat)
  watch(
    snapshot,
    () => {
      if (chatController) {
        chatController.abort()
        chatController = null
        sending.value = false
        const reply = messages.value.at(-1)
        if (reply?.status === 'pending') {
          reply.status = 'stopped'
          reply.note = '病历已变化，请重新分析'
        }
      }
    },
    { flush: 'sync' }
  )
  onBeforeUnmount(clearChat)
  function onEnter(event: Event | KeyboardEvent) {
    if (!(event instanceof KeyboardEvent)) return
    if (event.isComposing || event.shiftKey) return
    event.preventDefault()
    void sendChat()
  }
  async function sendChat(retry = false) {
    if (sending.value || !canChat.value) return
    const text = (retry ? messages.value.at(-2)?.content : draft.value)?.trim()
    if (!text) return
    if (retry) messages.value.splice(-2)
    const history: AiChatMessage[] = []
    const conversation = messages.value.filter((message) => message.kind !== 'analysis')
    for (let index = 0; index < conversation.length - 1; index += 2) {
      const user = conversation[index]
      const assistant = conversation[index + 1]
      if (
        user.role === 'user' &&
        assistant.role === 'assistant' &&
        assistant.status === 'complete'
      ) {
        history.push(
          { role: 'user', content: user.content },
          { role: 'assistant', content: assistant.content.slice(0, 6000) }
        )
      }
    }
    const controller = new AbortController()
    chatController = controller
    const requestMessages: AiChatMessage[] = [
      ...history.slice(-20),
      { role: 'user', content: text }
    ]
    messages.value.push(
      { role: 'user', content: text },
      { role: 'assistant', content: '', status: 'pending', evidence: [] }
    )
    const reply = messages.value[messages.value.length - 1]
    draft.value = ''
    sending.value = true
    scrollToEnd()
    let timedOut = false
    const timer = window.setTimeout(() => {
      timedOut = true
      controller.abort()
    }, 270000)
    try {
      for await (const chunk of streamAiDiagnosis(
        { interaction: 'chat', analysis_id: analysisId.value!, messages: requestMessages },
        userStore.accessToken || '',
        controller.signal
      )) {
        if (chatController !== controller) return
        if (chunk.error) throw new Error(chunk.error)
        if (chunk.reasoning || chunk.thinking) reply.thinkingSeen = true
        if (chunk.thinking?.summary) {
          reply.thinkingSummary = chunk.thinking.summary
          scrollToEnd()
        }
        if (chunk.content) {
          reply.content += chunk.content
          scrollToEnd()
        }
        if (chunk.evidence) {
          const refs = new Map(
            (reply.evidence || []).map((item) => [`${item.ref_num}-${item.id}`, item])
          )
          chunk.evidence.forEach((item) => refs.set(`${item.ref_num}-${item.id}`, item))
          reply.evidence = [...refs.values()]
        }
        if (chunk.done) {
          if (!reply.content.trim()) throw new Error('未收到回复，请重试')
          reply.status = 'complete'
          break
        }
      }
      if (reply.status === 'pending') throw new Error('回复中断，请重新发送')
    } catch (error) {
      if (chatController !== controller) return
      reply.status = controller.signal.aborted && !timedOut ? 'stopped' : 'failed'
      reply.note = timedOut
        ? '回复超时，请重试'
        : controller.signal.aborted
          ? '已停止，回复未完成'
          : error instanceof Error
            ? error.message
            : '回复失败，请重试'
    } finally {
      window.clearTimeout(timer)
      if (chatController === controller) {
        chatController = null
        sending.value = false
        scrollToEnd()
      }
    }
  }
</script>

<style scoped lang="scss">
  .adoption-hint {
    margin: 0 0 10px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    line-height: 1.7;
  }
  .adoption-options {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    margin-bottom: 10px;
  }
  .adoption-options :deep(.el-radio__label) {
    white-space: normal;
  }
  .ai-consultation-panel {
    --assistant-tint: color-mix(in srgb, var(--el-color-primary) 10%, var(--el-bg-color));
    display: flex;
    flex-direction: column;
    height: 100%;
    min-height: 0;
    min-width: 0;
    color: var(--el-text-color-primary);
    background: var(--el-bg-color);
    font-size: 12px;
  }
  .launch-card {
    padding: 16px;
    background: var(--el-bg-color);
  }
  .launch-card h3 {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    color: var(--el-color-primary);
  }
  .launch-card h3 .art-svg-icon {
    font-size: 18px;
  }
  .launch-description {
    margin: 10px 0 16px;
    font-size: 12px;
    line-height: 1.7;
    color: var(--el-text-color-regular);
  }
  .launch-options {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
    border-top: 1px solid var(--el-border-color-extra-light);
    font-size: 12px;
  }
  .launch-options > span {
    color: var(--el-text-color-secondary);
  }
  .launch-options strong {
    flex: 1;
    font-weight: 500;
  }
  .launch-options .el-button {
    font-size: 11px;
  }
  .generate-button {
    width: 100%;
    height: 36px;
    margin-top: 4px;
  }
  .launch-missing {
    margin: 8px 0 0;
    font-size: 11px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }
  .consultation-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 12px;
  }
  .assistant-identity {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 0;
  }
  .assistant-identity strong {
    font-size: 15px;
    font-weight: 600;
  }
  .assistant-mark,
  .message-avatar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: var(--el-color-primary);
    background: var(--assistant-tint);
  }
  .assistant-mark {
    width: 32px;
    height: 36px;
    border-radius: 10px;
    font-size: 24px;
  }
  .assistant-status {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-shrink: 0;
    font-size: 10px;
    color: var(--el-text-color-secondary);
  }
  .assistant-status::before {
    content: '';
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: var(--el-color-success);
  }
  .assistant-status.busy::before {
    background: var(--el-color-primary);
  }
  .consultation-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 4px;
    padding: 8px 12px;
    border-bottom: 1px solid var(--el-border-color-lighter);
    .el-button {
      padding: 4px;
      color: var(--el-text-color-secondary);
    }
    .art-svg-icon {
      margin-right: 4px;
    }
  }
  .consultation-mode {
    display: inline-flex;
    align-items: center;
    color: var(--el-text-color-regular);
    font-size: 11px;
  }
  .chat-view {
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
  }
  .chat-messages {
    flex: 1;
    min-height: 0;
  }
  :deep(.chat-message-list) {
    padding: 14px 12px 18px;
  }
  .record-context {
    background: var(--el-fill-color-light);
    border-radius: 6px;
  }
  .record-context summary {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 10px 8px;
    cursor: pointer;
    list-style: none;
    > .art-svg-icon {
      flex-shrink: 0;
      color: var(--el-color-primary);
    }
  }
  .record-context-title {
    flex: 1;
    min-width: 0;
    white-space: nowrap;
    text-overflow: ellipsis;
    overflow: hidden;
    font-size: 11px;
  }
  .record-context-state {
    flex-shrink: 0;
    font-size: 10px;
    color: var(--el-text-color-secondary);
  }
  .record-context[open] .context-chevron {
    transform: rotate(180deg);
  }
  .record-preview {
    padding: 0 10px 10px;
    overflow-wrap: anywhere;
  }
  .record-preview p {
    margin: 0 0 6px;
    line-height: 1.7;
    white-space: pre-wrap;
  }
  .record-preview p > span {
    margin-right: 8px;
    color: var(--el-text-color-secondary);
  }
  .record-preview-hint {
    font-size: 10px;
    color: var(--el-text-color-secondary);
  }
  .analysis-context {
    display: flex;
    align-items: baseline;
    gap: 5px;
    margin: 8px 2px 0;
    font-size: 11px;
    line-height: 1.7;
    color: var(--el-text-color-secondary);
  }
  .analysis-context.warning {
    color: var(--el-color-warning);
  }
  .context-dot {
    flex-shrink: 0;
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: var(--el-text-color-placeholder);
  }
  .context-dot.ready {
    background: var(--el-color-primary);
  }
  .expanded-settings {
    padding: 8px 12px;
    margin-bottom: 10px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .thinking-panel {
    margin-bottom: 10px;
    padding: 9px 10px;
    border-radius: 6px;
    background: var(--el-fill-color-light);
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }
  .thinking-panel summary {
    display: flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    list-style: none;
  }
  .thinking-panel summary span {
    flex: 1;
  }
  .thinking-panel[open] summary > .art-svg-icon:last-child {
    transform: rotate(180deg);
  }
  .thinking-source {
    margin: 8px 0 0;
    font-size: 10px;
    color: var(--el-text-color-placeholder);
  }
  .thinking-copy {
    margin: 6px 0 0;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    line-height: 1.7;
  }
  .spinning {
    animation: analysis-spin 1.2s linear infinite;
  }
  @keyframes analysis-spin {
    to {
      transform: rotate(360deg);
    }
  }
  @media (prefers-reduced-motion: reduce) {
    .spinning {
      animation: none;
    }
  }
  .chat-message {
    margin-top: 20px;
    font-size: 13px;
    line-height: 1.85;
  }
  .message-label {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 8px;
    font-size: 11px;
    font-weight: 500;
    color: var(--el-text-color-regular);
  }
  .message-avatar {
    width: 22px;
    height: 22px;
    border-radius: 7px;
    font-size: 15px;
  }
  .analysis-label {
    margin-left: auto;
    font-size: 10px;
    font-weight: 400;
    color: var(--el-text-color-placeholder);
  }
  .message-body {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
  }
  .message-body.is-pending {
    color: var(--el-text-color-secondary);
  }
  .user .message-label {
    justify-content: flex-end;
  }
  .user .message-body {
    padding: 10px 12px;
    background: var(--assistant-tint);
    border-radius: 10px 2px 10px 10px;
  }
  .message-note {
    font-size: 12px;
    color: var(--el-color-warning);
  }
  .chat-evidence {
    margin-top: 8px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }
  .chat-evidence summary {
    cursor: pointer;
  }
  .chat-evidence a {
    color: var(--el-color-primary);
    overflow-wrap: anywhere;
  }
  .suggested-questions {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 7px;
    margin-top: 22px;
  }
  .suggested-questions > span {
    margin-bottom: 2px;
    color: var(--el-text-color-placeholder);
    font-size: 10px;
  }
  .suggested-questions button {
    display: flex;
    align-items: center;
    gap: 12px;
    max-width: 100%;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 5px;
    padding: 6px 9px;
    background: var(--el-bg-color);
    color: var(--el-text-color-regular);
    font: inherit;
    font-size: 11px;
    cursor: pointer;
  }
  .suggested-questions button:hover {
    color: var(--el-color-primary);
    border-color: var(--el-color-primary-light-5);
    background: var(--assistant-tint);
  }
  .chat-composer {
    flex: 0 0 auto;
    padding: 10px 12px 8px;
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .analysis-launch {
    margin-bottom: 10px;
  }
  .analysis-launch .el-button {
    width: 100%;
    height: 34px;
    border-radius: 6px;
    font-size: 12px;
  }
  .analysis-launch .art-svg-icon {
    margin-right: 6px;
    font-size: 16px;
  }
  .composer-input {
    padding: 4px;
    border: 1px solid var(--el-border-color);
    border-radius: 8px;
    transition: border-color 0.2s;
  }
  .composer-input:focus-within {
    border-color: var(--el-color-primary);
  }
  .composer-input.locked {
    background: var(--el-fill-color-light);
    border-color: var(--el-border-color-lighter);
  }
  .composer-input :deep(.el-textarea__inner) {
    padding: 6px;
    font-size: 12px;
    line-height: 1.7;
    background: transparent;
    box-shadow: none;
  }
  .composer-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 4px;
    margin-top: 4px;
    padding: 0 2px 2px;
  }
  .composer-actions .el-button {
    font-size: 11px;
  }
  .composer-actions .el-button.is-text {
    padding: 4px;
    color: var(--el-text-color-secondary);
  }
  .composer-actions .el-button.is-text .art-svg-icon {
    margin-right: 4px;
  }
  .composer-lock {
    display: flex;
    align-items: center;
    gap: 4px;
    color: var(--el-text-color-placeholder);
    font-size: 10px;
  }
  .send-button {
    width: 28px;
    height: 26px;
    padding: 0;
    border-radius: 6px;
    font-size: 16px !important;
  }
</style>
