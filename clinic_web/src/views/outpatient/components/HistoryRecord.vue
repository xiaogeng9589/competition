<!-- 右侧病历记录组件 -->
<template>
  <div class="history-record-container art-card-xs">
    <div class="history-layout-card">
      <ElTabs v-model="activeView" type="border-card" class="history-tabs">
        <ElTabPane :label="$t('menus.outpatient.history.title')" name="history"
          ><ElScrollbar height="100%">
            <div v-loading="loading" class="history-list">
              <div v-if="historyRecords.length === 0" class="empty-state">
                <ElEmpty :description="$t('menus.outpatient.history.empty')" />
              </div>

              <article
                v-for="record in historyRecords"
                :key="record.id"
                class="history-item"
                :class="{ expanded: expandedRecords.includes(record.id) }"
              >
                <button
                  type="button"
                  class="history-row"
                  :aria-expanded="expandedRecords.includes(record.id)"
                  @click="toggleRecord(record.id)"
                >
                  <span class="visit-heading">
                    <strong>{{ record.diagnosis }}</strong>
                    <span class="visit-meta"
                      ><time>{{ record.visitDate }}</time
                      ><span>{{ record.doctor }}</span></span
                    >
                  </span>
                  <ArtSvgIcon icon="ri:arrow-down-s-line" class="arrow-icon" />
                </button>
                <div v-if="expandedRecords.includes(record.id)" class="item-content">
                  <dl class="record-fields">
                    <template v-for="field in recordFields(record)" :key="field.label">
                      <dt>{{ field.label }}</dt
                      ><dd>{{ field.value }}</dd>
                    </template>
                  </dl>
                  <div class="rx-notice">
                    <template v-if="record.drugCount">
                      <span>处方 · {{ record.drugCount }} 项药品</span>
                      <strong>¥{{ record.prescriptionAmount.toFixed(2) }}</strong>
                    </template>
                    <span v-else>暂无可查看的处方</span>
                  </div>
                  <div class="action-row">
                    <button
                      v-if="patient?.rawStatus !== 3"
                      type="button"
                      title="将历史病历和处方套用到当前编辑区"
                      @click="handleCopyRecord(record)"
                    >
                      <ArtSvgIcon icon="ri:file-transfer-line" />套用
                    </button>
                    <button
                      type="button"
                      title="复制病历文本到剪贴板"
                      @click="handleCopyMedical(record)"
                    >
                      <ArtSvgIcon icon="ri:file-copy-line" />复制
                    </button>
                    <button
                      type="button"
                      title="预览并打印这次就诊的病历摘要"
                      @click="previewRecord(record)"
                    >
                      <ArtSvgIcon icon="ri:printer-line" />打印
                    </button>
                  </div>
                </div>
              </article>
            </div>
          </ElScrollbar></ElTabPane
        >

        <ElTabPane :label="$t('menus.outpatient.history.aiAssist')" name="assist"
          ><ElScrollbar height="100%" view-style="height: 100%">
            <AiAssistPanel
              :patient-id="patientId"
              :patient-age="patientAge"
              :visit-record-id="visitRecordId"
              :medical-record="medicalRecord"
              :medical-template="medicalTemplate"
              :history-records="historyRecords"
              @adopt="handleAdopt"
            /> </ElScrollbar
        ></ElTabPane>
      </ElTabs>
      <MedicalPrintPreview
        v-model="previewOpen"
        :document="previewDocument"
        :draft="previewDraft"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
  import { fetchGetPatientVisitRecords } from '@/api/patient'
  import { ElMessage } from 'element-plus'
  import MedicalPrintPreview from './MedicalPrintPreview.vue'
  import { buildMedicalPrintDocument } from '../utils/medicalPrint'
  import AiAssistPanel from './AiConsultationPanel.vue'
  import type { AiDiagnosisRequest } from '@/api/ai'
  import { useI18n } from 'vue-i18n'

  const { t } = useI18n()

  // 格式化日期时间
  const formatDateTime = (dateStr: string) => {
    if (!dateStr) return ''
    const date = new Date(dateStr)
    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    const hours = String(date.getHours()).padStart(2, '0')
    const minutes = String(date.getMinutes()).padStart(2, '0')
    return `${year}-${month}-${day} ${hours}:${minutes}`
  }

  interface DrugItemDetail {
    name: string
    spec: string
    dosage: string
    unit: string
    frequency: string
    course: number
    quantity: number
    unitPrice: number
    amount: number
  }

  interface VisitHistoryItem {
    id: number
    visitDate: string
    visitType: string
    diagnosis: string
    diagnosisPlan: string
    complaint: string
    presentIllness: string
    suggestion: string
    prescription: string
    prescriptionItems: DrugItemDetail[]
    drugCount: number
    onsetDate?: string
    prescriptionAmount: number
    doctor: string
    department: string
    fee: number
    status: string
    registerNo?: string
    vitalSigns?: string
    pastHistory?: string
    allergyHistory?: string
    physicalExam?: string
    nursingRecord?: string
    clinicName?: string
  }

  // 接收父组件传递的患者信息
  const props = defineProps<{
    patient?: any
    preloadedData?: any[] | null // 预加载的数据
    visitRecordId?: number // 当前就诊记录ID
    medicalTemplate?: 'western' | 'chinese' // 当前病历模板
    medicalRecord?: AiDiagnosisRequest['medical_record']
  }>()

  // 定义事件
  const emit = defineEmits<{
    (e: 'copy-record', record: any): void
    (e: 'fill-ai-field', field: string, value: string): void
    (
      e: 'fill-prescription-fields',
      data: import('../utils/aiPrescriptionFields').AiPrescriptionDraft
    ): void
    (e: 'fill-diagnosis', value: string): void
    (e: 'add-prescription', items: any[]): void
    (e: 'fill-advice', advice: any): void
    (e: 'fill-syndrome', value: string): void
    (e: 'fill-treatment', value: string): void
    (e: 'add-tcm-prescription', data: any): void
  }>()

  const activeView = ref('history')
  const expandedRecords = ref<number[]>([])
  const loading = ref(false)
  const historyRecords = ref<VisitHistoryItem[]>([])

  // 计算当前患者ID
  const patientId = computed(() => {
    if (props.patient?.isDraft) return null
    const id = props.patient?.patient_id || props.patient?.id || null
    return id
  })

  // 计算当前患者年龄（优先使用前端显示的 age 字段）
  const patientAge = computed(() => {
    if (props.medicalRecord?.patient_age !== undefined) return props.medicalRecord.patient_age
    if (
      props.patient?.age !== null &&
      props.patient?.age !== undefined &&
      props.patient?.age !== ''
    ) {
      // 如果 age 是 '--' 或其他非数字字符串，返回 undefined
      if (typeof props.patient.age === 'number') {
        return props.patient.age
      }
      const parsed = parseInt(props.patient.age, 10)
      // 检查是否为有效数字
      return isNaN(parsed) ? undefined : parsed
    }
    return undefined
  })

  // 获取就诊历史数据
  let requestId = 0
  const fetchVisitHistory = async (forceApi = false) => {
    const request = ++requestId
    loading.value = false
    if (!patientId.value) {
      historyRecords.value = []
      return
    }

    // 如果有预加载数据，直接使用（除非强制刷新）。预加载数据由后端按当前诊所隔离。
    if (!forceApi && props.preloadedData && props.preloadedData.length > 0) {
      historyRecords.value = props.preloadedData.map((record: any) => ({
        ...record,
        visitDate: formatDateTime(record.visitDate),
        status: getVisitStatusText(record.status)
      }))
      return
    }

    try {
      loading.value = true

      // 一次性获取就诊记录（后端已 eager-load 诊断、处方、药品等关联数据）
      const visitData = (await fetchGetPatientVisitRecords(patientId.value)) as any
      if (request !== requestId) return
      const records = visitData?.list || visitData || []

      if (!Array.isArray(records) || records.length === 0) {
        historyRecords.value = []
        return
      }

      // 直接从 eager-loaded 数据中提取，无需额外 API 调用
      historyRecords.value = records.map((record: any) => {
        const dept = record.department || {}
        const user = record.doctor || {}
        const clinic = record.clinic || {}

        // 从 eager-loaded 诊断数据中获取
        const diagnoses = record.diagnosis_orders || []
        // 优先使用就诊记录中的诊断字段，如果没有则从诊断单中获取
        const mainDiagnosis =
          record.diagnosis ||
          (diagnoses.length > 0
            ? diagnoses[0].conclusion ||
              diagnoses[0].diagnosis_name ||
              t('menus.outpatient.history.noDiagnosis')
            : t('menus.outpatient.history.noDiagnosis'))
        const diagnosisPlan = diagnoses.length > 0 ? diagnoses[0].plan || '' : ''

        // 从 eager-loaded 处方数据中获取
        const prescriptions = record.prescription_orders || []
        let prescriptionInfo = ''
        const prescriptionItems: DrugItemDetail[] = []
        let prescriptionAmount = 0
        if (prescriptions.length > 0) {
          prescriptionAmount = prescriptions.reduce(
            (sum: number, p: any) => sum + (parseFloat(p.amount) || 0),
            0
          )
          if (prescriptions[0].drug_items) {
            prescriptions[0].drug_items.forEach((item: any) => {
              prescriptionItems.push({
                name: item.drug?.name || item.drug_name || '',
                spec: item.spec || '',
                dosage: item.dosage || '',
                unit: item.unit || '',
                frequency: item.frequency || '',
                course: item.course || 0,
                quantity: item.quantity || 0,
                unitPrice: parseFloat(item.unit_price) || 0,
                amount: parseFloat(item.amount) || 0
              })
            })
            prescriptionInfo = prescriptionItems
              .map((i) => `${i.name} ${i.spec} ${i.quantity}${i.unit}`)
              .join(', ')
          }
        }

        return {
          id: record.id,
          visitDate: formatDateTime(record.visit_time || record.created_at),
          visitType:
            record.register_type ||
            record.visit_type ||
            t('menus.outpatient.history.visitTypeOutpatient'),
          diagnosis: mainDiagnosis,
          diagnosisPlan,
          complaint:
            record.chief_complaint || record.complaint || t('menus.outpatient.history.noComplaint'),
          presentIllness: record.present_illness || '',
          suggestion: record.suggestion || '',
          prescription: prescriptionInfo || t('menus.outpatient.history.noPrescription'),
          prescriptionItems,
          prescriptionAmount,
          drugCount: prescriptions.reduce(
            (sum: number, order: any) => sum + (order.drug_items?.length || 0),
            0
          ),
          onsetDate: record.onset_date?.slice(0, 10),
          doctor: user.real_name || user.name || t('menus.outpatient.history.unknownDoctor'),
          department:
            dept.name || dept.department_name || t('menus.outpatient.history.unknownDepartment'),
          fee: record.register_fee || record.fee || 0,
          status: getVisitStatusText(record.status),
          vitalSigns: record.vital_signs || '',
          pastHistory: record.past_history || '',
          allergyHistory: record.allergy_history || '',
          physicalExam: record.physical_exam || '',
          nursingRecord: record.nursing_record || '',
          clinicName: clinic.name || record.clinic_name || ''
        }
      })
    } catch (error) {
      console.error('获取就诊历史失败:', error)
    } finally {
      if (request === requestId) loading.value = false
    }
  }

  const toggleRecord = (id: number) => {
    const index = expandedRecords.value.indexOf(id)
    if (index > -1) {
      expandedRecords.value.splice(index, 1)
    } else {
      expandedRecords.value.push(id)
    }
  }

  // 将数字状态转换为文字
  const getVisitStatusText = (status: number | string) => {
    // 如果已经是字符串，直接返回
    if (typeof status === 'string') return status
    // 数字状态映射: 1=草稿/就诊中, 2=已完成
    const statusMap: Record<number, string> = {
      1: t('menus.outpatient.history.statusDraft'),
      2: t('menus.outpatient.history.statusCompleted')
    }
    return statusMap[status] || t('menus.outpatient.history.statusUnknown')
  }

  function recordFields(record: VisitHistoryItem) {
    return [
      { label: '主诉', value: record.complaint },
      { label: '发病日期', value: record.onsetDate },
      { label: '现病史', value: record.presentIllness },
      { label: '既往史', value: record.pastHistory },
      { label: '过敏史', value: record.allergyHistory },
      { label: '体查', value: record.physicalExam },
      { label: '方案', value: record.diagnosisPlan || record.suggestion }
    ].filter((field): field is { label: string; value: string } => Boolean(field.value))
  }

  const previewOpen = ref(false)
  const previewDocument = ref('')
  const previewDraft = ref(false)
  watch(
    [patientId, () => props.preloadedData],
    ([id], [previousId]) => {
      if (id !== previousId) {
        historyRecords.value = []
        expandedRecords.value = []
        previewOpen.value = false
        previewDocument.value = ''
      }
      void fetchVisitHistory()
    },
    { immediate: true }
  )

  function previewRecord(record: VisitHistoryItem) {
    const patient = props.patient
    previewDraft.value = record.status === getVisitStatusText(1)
    previewDocument.value = buildMedicalPrintDocument({
      clinicName: record.clinicName || '门诊',
      clinicContact: '',
      patientName: patient?.name || patient?.patient_name || '',
      gender: [1, '1', '男'].includes(patient?.gender)
        ? '男'
        : [2, '2', '女'].includes(patient?.gender)
          ? '女'
          : '',
      age: '',
      department: record.department,
      doctor: record.doctor,
      visitDate: record.visitDate,
      visitType: record.visitType,
      visitNo: record.registerNo || '',
      archiveNo: '',
      draft: previewDraft.value,
      sections: [{ label: '诊断', value: record.diagnosis }, ...recordFields(record)]
    })
    previewOpen.value = true
  }

  async function handleCopyMedical(record: VisitHistoryItem) {
    const fields = [
      { label: '就诊时间', value: record.visitDate },
      { label: '诊断', value: record.diagnosis },
      ...recordFields(record)
    ]
    try {
      await navigator.clipboard.writeText(
        fields.map((field) => field.label + '：' + field.value).join('\n')
      )
      ElMessage.success('病历已复制')
    } catch {
      ElMessage.warning('复制失败，请检查浏览器剪贴板权限')
    }
  }

  // 复制历史记录到病历编辑区
  const handleCopyRecord = (record: VisitHistoryItem) => {
    // 构建要复制的数据
    const copyData = {
      complaint: record.complaint,
      diagnosis: record.diagnosis,
      presentIllness: '', // 可以从详情获取
      pastHistory: '',
      allergyHistory: '',
      prescriptionItems: record.prescriptionItems || [],
      advice: {
        medication: '',
        lifestyle: '',
        followUpDate: '',
        precautions: ''
      },
      // 原始记录信息
      originalRecord: record
    }

    // 触发事件，通知父组件
    emit('copy-record', copyData)
  }

  // AI 采纳建议（统一处理）
  const handleAdopt = (field: string, value: string) => {
    if (field === 'structured_prescription') {
      emit('fill-prescription-fields', JSON.parse(value))
    } else if (field.startsWith('record:')) {
      emit('fill-ai-field', field.slice(7), value)
    } else if (field === 'diagnosis') {
      // 直接使用已解析的诊断名称
      emit('fill-diagnosis', value)
    } else if (field === 'prescription') {
      // 用药建议 - 尝试解析 JSON 格式（带分类），兼容旧的分号分隔格式
      let items: any[] = []
      try {
        items = JSON.parse(value)
      } catch {
        items = value
          .split('；')
          .filter(Boolean)
          .map((item) => {
            const parts = item.trim().split(/\s+/)
            return { name: parts[0] || '', usage: parts.slice(1).join(' ') || '' }
          })
      }
      emit('add-prescription', items)
    } else if (field === 'advice') {
      emit('fill-advice', { raw: value })
    } else if (field === 'syndrome') {
      emit('fill-syndrome', value)
    } else if (field === 'treatment') {
      emit('fill-treatment', value)
    } else if (field === 'tcm_prescription') {
      try {
        const data = JSON.parse(value)
        emit('add-tcm-prescription', data)
      } catch {
        // fallback: ignore parse error
      }
    }
  }

  // 刷新历史记录（供父组件调用，强制走 API）
  const refreshHistory = () => {
    fetchVisitHistory(true)
  }

  // 暴露方法给父组件
  defineExpose({
    refreshHistory
  })
</script>

<style scoped lang="scss">
  .history-record-container {
    height: 100%;
    display: flex;
    flex-direction: column;
    overflow: hidden;

    .history-layout-card {
      height: 100%;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      background: transparent;

      .history-tabs {
        display: flex;
        flex-direction: column;
        flex: 1;
        min-height: 0;
        overflow: hidden;

        // border-card 模式：去掉外框（外层 art-card-xs 已有边框）
        border: none !important;
        box-shadow: none !important;
        background: transparent;

        // 让两个标签等分填满
        :deep(.el-tabs__header) {
          margin: 0;
        }

        :deep(.el-tabs__nav) {
          width: 100%;
          display: flex;
        }

        :deep(.el-tabs__item) {
          flex: 1;
          text-align: center;
        }

        // 内容区填满并允许内部滚动
        :deep(.el-tabs__content) {
          flex: 1;
          min-height: 0;
          overflow: hidden;
          padding: 0;
        }

        :deep(.el-tab-pane) {
          height: 100%;
          overflow: hidden;
        }
      }
    }

    .history-list {
      padding: 10px 13px 16px 10px;
      font-size: 13px;
      line-height: 1.55;
      color: var(--el-text-color-primary);
      overflow-wrap: anywhere;
    }
    .history-item {
      border-radius: 10px;
      border: 1px solid var(--el-border-color-lighter);
      overflow: hidden;
      & + .history-item {
        margin-top: 9px;
      }
      &.expanded {
        border-color: var(--el-color-primary-light-7);
      }
    }
    .history-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 6px;
      width: 100%;
      padding: 11px 12px;
      text-align: left;
      cursor: pointer;
      &:hover,
      .expanded & {
        background: var(--el-color-primary-light-9);
      }
      &:focus-visible {
        outline-offset: -3px;
      }
    }
    .visit-heading {
      min-width: 0;
      flex: 1;
    }
    .visit-heading strong {
      font-weight: 600;
      font-size: 14px;
    }
    .visit-meta {
      display: flex;
      gap: 3px 10px;
      flex-wrap: wrap;
      justify-content: space-between;
      margin-top: 4px;
      font-size: 12px;
      color: var(--el-text-color-regular);
      font-variant-numeric: tabular-nums;
    }
    .arrow-icon {
      flex: none;
      color: var(--el-text-color-secondary);
      font-size: 16px;
    }
    .expanded .arrow-icon {
      transform: rotate(180deg);
      color: var(--el-color-primary);
    }
    .item-content {
      padding: 12px;
    }
    .record-fields {
      display: grid;
      grid-template-columns: 3em minmax(0, 1fr);
      gap: 8px 10px;
      margin: 0;
      dt {
        color: var(--el-text-color-regular);
      }
      dd {
        margin: 0;
        white-space: pre-wrap;
      }
    }
    .rx-notice {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      gap: 4px;
      margin-top: 12px;
      padding: 7px 9px;
      border-radius: 6px;
      background: var(--el-fill-color-light);
      color: var(--el-text-color-regular);
      font-size: 12px;
      strong {
        font-variant-numeric: tabular-nums;
        color: var(--el-text-color-primary);
      }
    }
    .action-row {
      display: flex;
      gap: 6px;
      margin-top: 12px;
      button {
        display: flex;
        flex: 1;
        justify-content: center;
        align-items: center;
        gap: 4px;
        min-height: 30px;
        border: 1px solid var(--el-border-color-light);
        border-radius: 6px;
        cursor: pointer;
        font-size: 12px;
        &:hover,
        &:focus-visible {
          background: var(--el-color-primary-light-9);
          border-color: var(--el-color-primary-light-5);
          color: var(--el-color-primary);
        }
      }
    }
  }
</style>
