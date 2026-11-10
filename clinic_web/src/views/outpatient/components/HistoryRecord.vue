<!-- 右侧病历记录组件 -->
<template>
  <div class="history-record-container art-card-xs">
    <div class="history-layout-card">
      <ElTabs v-model="activeView" type="border-card" class="history-tabs">
        <ElTabPane :label="$t('menus.outpatient.history.title')" name="history"
          ><ElScrollbar height="100%" view-style="height: 100%">
            <div v-loading="loading" class="history-list">
              <div v-if="historyRecords.length === 0" class="empty-state">
                <ElEmpty :description="$t('menus.outpatient.history.empty')" />
              </div>

              <!-- 简洁列表 -->
              <div v-for="record in historyRecords" :key="record.id" class="history-item">
                <!-- 折叠行 -->
                <div
                  class="history-row"
                  :class="{ expanded: expandedRecords.includes(record.id) }"
                  @click="toggleRecord(record.id)"
                >
                  <span class="diagnosis-text">{{ record.diagnosis }}</span>
                  <span class="doctor-text">{{ record.doctor }}</span>
                  <span class="date-text">{{ formatShortDate(record.visitDate) }}</span>
                  <ArtSvgIcon
                    :icon="
                      expandedRecords.includes(record.id)
                        ? 'ri:arrow-up-s-line'
                        : 'ri:arrow-down-s-line'
                    "
                    class="arrow-icon"
                  />
                </div>

                <!-- 展开内容 -->
                <div class="item-content" :class="{ expanded: expandedRecords.includes(record.id) }"
                  ><ElScrollbar max-height="1200px">
                    <!-- 操作按钮行 -->
                    <div class="action-row">
                      <button class="action-btn" @click.stop="handleCopyRecord(record)">
                        复制全部医嘱
                      </button>
                      <button class="action-btn" @click.stop="handleCopyMedical(record)">
                        复制病历
                      </button>
                      <button class="action-btn" @click.stop>打印</button>
                    </div>

                    <!-- 病历字段 -->
                    <div class="record-block">
                      <div class="record-block-header">
                        <span>病历</span>
                        <button class="copy-link" @click.stop="handleCopyMedical(record)"
                          >复制</button
                        >
                      </div>
                      <div class="record-fields">
                        <div v-if="record.complaint" class="field-row">
                          <span class="field-label">主诉</span>
                          <span class="field-value">{{ record.complaint }}</span>
                        </div>
                        <div v-if="record.visitDate" class="field-row">
                          <span class="field-label">发病日期</span>
                          <span class="field-value">{{ formatDateOnly(record.visitDate) }}</span>
                        </div>
                        <div v-if="record.presentIllness" class="field-row">
                          <span class="field-label">现病</span>
                          <span class="field-value">{{ record.presentIllness }}</span>
                        </div>
                        <div v-if="record.pastHistory" class="field-row">
                          <span class="field-label">既往</span>
                          <span class="field-value">{{ record.pastHistory }}</span>
                        </div>
                        <div v-if="record.physicalExam" class="field-row">
                          <span class="field-label">体查</span>
                          <span class="field-value highlight">{{ record.physicalExam }}</span>
                        </div>
                        <div v-if="record.allergyHistory" class="field-row">
                          <span class="field-label">过敏</span>
                          <span class="field-value">{{ record.allergyHistory }}</span>
                        </div>
                        <div v-if="record.diagnosis" class="field-row">
                          <span class="field-label">诊断</span>
                          <span class="field-value highlight">{{ record.diagnosis }}</span>
                        </div>
                        <div v-if="record.diagnosisPlan" class="field-row">
                          <span class="field-label">方案</span>
                          <span class="field-value">{{ record.diagnosisPlan }}</span>
                        </div>
                      </div>
                    </div>

                    <!-- 处方提示 -->
                    <div
                      v-if="record.prescriptionItems && record.prescriptionItems.length"
                      class="rx-notice"
                    >
                      处方已开立，共 {{ record.prescriptionItems.length }} 种药品，¥{{
                        record.prescriptionAmount.toFixed(2)
                      }}
                    </div>
                    <div v-else class="rx-notice">处方共享已设置为限制浏览</div>

                    <!-- 时间戳 -->
                    <div class="visit-timestamp">{{
                      formatRelativeDateTime(record.visitDate)
                    }}</div>
                  </ElScrollbar></div
                >
              </div>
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
    </div>
  </div>
</template>

<script setup lang="ts">
  import { fetchGetPatientVisitRecords } from '@/api/patient'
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

  // 格式化简短日期 MM-DD
  const formatShortDate = (dateStr: string) => {
    if (!dateStr) return ''
    const match = dateStr.match(/\d{4}-(\d{2})-(\d{2})/)
    if (match) return `${match[1]}-${match[2]}`
    const date = new Date(dateStr)
    return `${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
  }

  // 格式化日期部分 YYYY-MM-DD
  const formatDateOnly = (dateStr: string) => {
    if (!dateStr) return ''
    const match = dateStr.match(/(\d{4}-\d{2}-\d{2})/)
    return match ? match[1] : dateStr
  }

  // 相对时间戳：今天 HH:MM 或 MM-DD HH:MM
  const formatRelativeDateTime = (dateStr: string) => {
    if (!dateStr) return ''
    const match = dateStr.match(/(\d{4})-(\d{2})-(\d{2})\s+(\d{2}:\d{2})/)
    if (!match) return dateStr
    const now = new Date()
    const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
    if (`${match[1]}-${match[2]}-${match[3]}` === todayStr) return `今天 ${match[4]}`
    return `${match[2]}-${match[3]} ${match[4]}`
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

  // 格式化日期时间
  const formatDateTimeForRecord = (dateStr: string) => {
    if (!dateStr) return ''
    const date = new Date(dateStr)
    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    const hours = String(date.getHours()).padStart(2, '0')
    const minutes = String(date.getMinutes()).padStart(2, '0')
    return `${year}-${month}-${day} ${hours}:${minutes}`
  }

  // 获取就诊历史数据
  const fetchVisitHistory = async (forceApi = false) => {
    if (!patientId.value) {
      historyRecords.value = []
      return
    }

    // 如果有预加载数据，直接使用（除非强制刷新）。预加载数据由后端按当前诊所隔离。
    if (!forceApi && props.preloadedData && props.preloadedData.length > 0) {
      historyRecords.value = props.preloadedData.map((record: any) => ({
        ...record,
        visitDate: formatDateTimeForRecord(record.visitDate),
        status: getVisitStatusText(record.status)
      }))
      return
    }

    try {
      loading.value = true

      // 一次性获取就诊记录（后端已 eager-load 诊断、处方、药品等关联数据）
      const visitData = (await fetchGetPatientVisitRecords(patientId.value)) as any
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
          visitDate: formatDateTime(record.created_at || record.visit_time),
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
      loading.value = false
    }
  }

  // 组件挂载时获取数据
  onMounted(() => {
    if (patientId.value) {
      fetchVisitHistory()
    }
  })

  // 监听患者变化，重新获取数据
  watch(
    () => props.patient,
    (newPatient) => {
      if (newPatient) {
        fetchVisitHistory()
      } else {
        historyRecords.value = []
      }
    },
    { immediate: false }
  )

  // 监听预加载数据变化
  watch(
    () => props.preloadedData,
    (newData) => {
      // 如果有预加载数据，直接使用。预加载数据由后端按当前诊所隔离。
      if (newData && newData.length > 0 && patientId.value) {
        historyRecords.value = newData.map((record: any) => ({
          ...record,
          visitDate: formatDateTimeForRecord(record.visitDate),
          status: getVisitStatusText(record.status)
        }))
      }
    },
    { immediate: true }
  )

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

  // 复制病历文本到剪贴板
  const handleCopyMedical = (record: VisitHistoryItem) => {
    const lines: string[] = []
    if (record.complaint) lines.push(`主诉：${record.complaint}`)
    if (record.visitDate) lines.push(`发病日期：${formatDateOnly(record.visitDate)}`)
    if (record.presentIllness) lines.push(`现病：${record.presentIllness}`)
    if (record.pastHistory) lines.push(`既往：${record.pastHistory}`)
    if (record.physicalExam) lines.push(`体查：${record.physicalExam}`)
    if (record.allergyHistory) lines.push(`过敏：${record.allergyHistory}`)
    if (record.diagnosis) lines.push(`诊断：${record.diagnosis}`)
    navigator.clipboard?.writeText(lines.join('\n')).catch(() => {})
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

    // 就诊记录列表
    .history-list {
      padding: 0;

      .empty-state {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 200px;
      }

      .history-item {
        border-bottom: 1px solid var(--el-border-color-lighter);

        &:last-child {
          border-bottom: none;
        }

        .history-row {
          display: flex;
          align-items: center;
          padding: 12px 16px;
          cursor: pointer;
          transition: background-color 0.15s;
          gap: 8px;

          &:hover {
            background-color: var(--el-fill-color-lighter);
          }

          &.expanded {
            background-color: var(--el-fill-color-lighter);
          }

          .diagnosis-text {
            flex: 1;
            font-size: 14px;
            font-weight: 600;
            color: var(--el-text-color-primary);
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
          }

          .doctor-text {
            font-size: 13px;
            color: var(--el-text-color-secondary);
            white-space: nowrap;
          }

          .date-text {
            font-size: 13px;
            color: var(--el-text-color-secondary);
            white-space: nowrap;
          }

          .arrow-icon {
            width: 16px;
            height: 16px;
            color: var(--el-text-color-placeholder);
            flex-shrink: 0;
          }
        }

        .item-content {
          max-height: 0;
          overflow: hidden;
          transition: max-height 0.3s ease-out;
          background: #fff;

          &.expanded {
            max-height: 1200px;
            overflow: hidden;
          }

          // 操作按钮行
          .action-row {
            display: flex;
            gap: 8px;
            padding: 10px 16px;
            border-bottom: 1px solid var(--el-border-color-lighter);

            .action-btn {
              flex: 1;
              height: 28px;
              border: 1px solid var(--el-border-color);
              border-radius: 4px;
              background: #fff;
              color: var(--el-text-color-regular);
              font-size: 12px;
              cursor: pointer;
              transition: background-color 0.15s;

              &:hover {
                background: var(--el-fill-color-light);
              }
            }
          }

          // 病历内容块
          .record-block {
            padding: 10px 16px;
            border-bottom: 1px dashed var(--el-border-color-lighter);

            .record-block-header {
              display: flex;
              justify-content: space-between;
              align-items: center;
              margin-bottom: 8px;
              font-size: 13px;
              font-weight: 600;
              color: var(--el-text-color-regular);

              .copy-link {
                border: none;
                background: none;
                color: var(--el-color-primary);
                font-size: 13px;
                cursor: pointer;
                padding: 0;
              }
            }

            .record-fields {
              display: flex;
              flex-direction: column;
              gap: 5px;

              .field-row {
                display: flex;
                font-size: 13px;
                line-height: 1.55;
                gap: 4px;

                .field-label {
                  color: var(--el-text-color-secondary);
                  flex-shrink: 0;
                  min-width: 52px;

                  &::after {
                    content: '：';
                  }
                }

                .field-value {
                  color: var(--el-text-color-primary);
                  flex: 1;
                  word-break: break-all;

                  &.highlight {
                    color: #f97316; /* 橙色高亮，对应体查/诊断 */
                  }
                }
              }
            }
          }

          // 处方提示行
          .rx-notice {
            padding: 8px 16px;
            font-size: 12px;
            color: var(--el-text-color-placeholder);
            border-bottom: 1px dashed var(--el-border-color-lighter);
          }

          // 时间戳
          .visit-timestamp {
            padding: 8px 16px 12px;
            font-size: 12px;
            color: var(--el-text-color-placeholder);
          }
        }
      }
    }
  }
</style>
