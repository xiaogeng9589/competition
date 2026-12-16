<!-- 门诊管理页面 -->
<template>
  <div class="outpatient-page" :class="{ 'is-vertical-page': isVertical }"
    ><ElScrollbar
      :height="isVertical ? undefined : '100%'"
      :view-style="isVertical ? 'height: auto' : 'height: 100%'"
      class="outpatient-outer-scroll"
    >
      <ElContainer class="page-container" :direction="containerDirection">
        <!-- 左侧/顶部患者列表 -->
        <ElAside :width="leftPanelWidth" class="aside-left">
          <PatientList
            ref="patientListRef"
            @select-patient="handleSelectPatient"
            @preload-patient="handlePreloadPatient"
            @patient-presence-change="handlePatientPresenceChange"
            @quick-register="handleQuickRegister"
          />
        </ElAside>

        <!-- 中间病历区域 - 可滚动 -->
        <ElMain class="main-content" :class="{ 'main-content--empty': !showMedicalRecordPanel }">
          <div
            class="main-scroll-wrapper"
            :class="{ 'main-scroll-wrapper--empty': !showMedicalRecordPanel }"
          >
            <MedicalRecord
              v-if="showMedicalRecordPanel"
              ref="medicalRecordRef"
              :patient="selectedPatient"
              :copied-record="copiedRecord"
              @record-saved="handleRecordSaved"
              @visit-completed="handleVisitCompleted"
              @quick-registered="handleQuickRegistered"
              @draft-patient-selected="handleDraftPatientSelected"
              @patient-template-cleared="handlePatientTemplateCleared"
            />
            <div v-else class="empty-medical-panel art-card-xs">
              <ElEmpty description="暂无患者" :image-size="96" />
            </div>
          </div>
        </ElMain>

        <!-- 右侧/底部病历记录 -->
        <ElAside :width="sidePanelWidth" class="aside-right">
          <HistoryRecord
            ref="historyRecordRef"
            :patient="selectedPatient"
            :preloaded-data="preloadedHistoryData"
            :visit-record-id="currentVisitRecordId"
            :medical-record="currentMedicalRecord"
            :medical-template="currentMedicalTemplate"
            @copy-record="handleCopyRecord"
            @fill-diagnosis="handleFillDiagnosis"
            @fill-ai-field="handleFillAiField"
            @fill-prescription-fields="handlePrescriptionFields"
            @add-prescription="handleAddPrescription"
            @fill-advice="handleFillAdvice"
            @fill-syndrome="handleFillSyndrome"
            @fill-treatment="handleFillTreatment"
            @add-tcm-prescription="handleAddTcmPrescription"
          />
        </ElAside>
      </ElContainer> </ElScrollbar
  ></div>
</template>

<script setup lang="ts">
  import PatientList from './components/PatientList.vue'
  import MedicalRecord from './components/MedicalRecord.vue'
  import HistoryRecord from './components/HistoryRecord.vue'
  import { useWindowSize } from '@vueuse/core'
  import { fetchGetPatientVisitRecords } from '@/api/patient'
  import { useI18n } from 'vue-i18n'

  defineOptions({ name: 'Outpatient' })

  const { t } = useI18n()

  const selectedPatient = ref<any>(null)
  const hasPatientsInQueue = ref(false)
  const showMedicalRecordPanel = computed(() => hasPatientsInQueue.value)
  const copiedRecord = ref<any>(null)
  const historyRecordRef = ref<any>(null)
  const patientListRef = ref<any>(null)
  const medicalRecordRef = ref<any>(null)

  // 预加载缓存
  const historyCache = ref<Map<number, any[]>>(new Map())
  const preloadingPatients = ref<Set<number>>(new Set())

  // 当前选中患者的预加载数据
  const preloadedHistoryData = computed(() => {
    const patientId = selectedPatient.value?.id || selectedPatient.value?.patient_id
    if (patientId && historyCache.value.has(patientId)) {
      return historyCache.value.get(patientId)
    }
    return null
  })

  // 当前就诊记录ID
  const currentVisitRecordId = computed(() => {
    return (
      medicalRecordRef.value?.currentVisitId ||
      selectedPatient.value?.visitRecordId ||
      selectedPatient.value?.visit_record_id
    )
  })

  // 当前病历数据（用于 AI 辅助诊疗）- 使用 ref 实现实时更新
  const currentMedicalRecord = ref<any>({})

  // 当前病历模板（用于 AI 面板中医/西医模式切换）
  const currentMedicalTemplate = ref<'western' | 'chinese'>('western')

  // 定时更新病历数据（每秒检查一次）
  let medicalRecordTimer: ReturnType<typeof setInterval> | null = null

  const updateMedicalRecord = () => {
    if (medicalRecordRef.value?.getMedicalRecordData) {
      const newData = medicalRecordRef.value.getMedicalRecordData()
      // 只有数据变化时才更新
      if (JSON.stringify(newData) !== JSON.stringify(currentMedicalRecord.value)) {
        currentMedicalRecord.value = newData
        console.log('[AI Debug] Medical record updated:', newData)
      }
    }
    // 同步更新病历模板
    const tplRaw: any = medicalRecordRef.value?.currentTemplate
    const tpl: 'western' | 'chinese' =
      (typeof tplRaw === 'string' ? tplRaw : tplRaw?.value) === 'chinese' ? 'chinese' : 'western'
    if (tpl !== currentMedicalTemplate.value) {
      currentMedicalTemplate.value = tpl
      console.log('[AI Debug] Medical template updated:', tpl)
    }
  }

  onMounted(() => {
    // 启动定时器
    medicalRecordTimer = setInterval(updateMedicalRecord, 500)
  })

  onUnmounted(() => {
    // 清理定时器
    if (medicalRecordTimer) {
      clearInterval(medicalRecordTimer)
    }
  })

  // 响应式窗口尺寸
  const { width } = useWindowSize()

  // 判断是否为垂直布局（平板或手机）
  const isVertical = computed(() => width.value < 1024)

  // 左栏与预约工作台统一，窄屏时切换为整行布局
  const leftPanelWidth = computed(() =>
    isVertical.value ? '100%' : 'var(--art-business-sidebar-width)'
  )
  const sidePanelWidth = computed(() => (isVertical.value ? '100%' : 'clamp(280px, 18vw, 320px)'))

  // 容器方向
  const containerDirection = computed(() => (isVertical.value ? 'vertical' : 'horizontal'))

  const handleSelectPatient = (patient: any) => {
    selectedPatient.value = patient
    // 切换患者时清空复制的记录
    copiedRecord.value = null
  }

  const handlePatientPresenceChange = (hasPatients: boolean) => {
    hasPatientsInQueue.value = hasPatients
    if (!hasPatients) {
      selectedPatient.value = null
      copiedRecord.value = null
    }
  }

  // 预加载患者就诊历史
  const handlePreloadPatient = async (patient: any) => {
    if (patient?.isDraft) return
    const patientId = patient?.id || patient?.patient_id
    if (!patientId) return

    // 已缓存或正在加载中，跳过
    if (historyCache.value.has(patientId) || preloadingPatients.value.has(patientId)) {
      return
    }

    preloadingPatients.value.add(patientId)

    try {
      // 一次性获取就诊记录（后端已 eager-load 诊断、处方、药品等关联数据）
      const visitData = (await fetchGetPatientVisitRecords(patientId, { scope: 'current' })) as any
      const records = visitData?.list || visitData || []

      if (!Array.isArray(records) || records.length === 0) {
        historyCache.value.set(patientId, [])
        return
      }

      // 直接从 eager-loaded 数据中提取，无需额外 API 调用
      const processedRecords = records.map((record: any) => {
        const dept = record.department || {}
        const user = record.doctor || {}
        const clinic = record.clinic || {}

        // 从 eager-loaded 诊断数据中获取（优先使用就诊记录中的诊断字段）
        const diagnoses = record.diagnosis_orders || []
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
        const prescriptionItems: any[] = []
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
              .map((i: any) => `${i.name} ${i.spec} ${i.quantity}${i.unit}`)
              .join(', ')
          }
        }

        return {
          id: record.id,
          visitDate: record.visit_time || record.created_at,
          visitType:
            record.register_type ||
            record.visit_type ||
            t('menus.outpatient.history.visitTypeOutpatient'),
          diagnosis: mainDiagnosis,
          diagnosisPlan,
          complaint:
            record.chief_complaint || record.complaint || t('menus.outpatient.history.noComplaint'),
          presentIllness: record.present_illness || '',
          pastHistory: record.past_history || '',
          allergyHistory: record.allergy_history || '',
          physicalExam: record.physical_exam || '',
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
          status: record.status,
          vitalSigns: record.vital_signs || '',
          nursingRecord: record.nursing_record || '',
          clinicName: clinic.name || record.clinic_name || ''
        }
      })

      historyCache.value.set(patientId, processedRecords)
    } catch (error) {
      console.error('预加载就诊历史失败:', error)
    } finally {
      preloadingPatients.value.delete(patientId)
    }
  }

  // 处理复制历史记录
  const handleCopyRecord = (record: any) => {
    copiedRecord.value = { ...record, _timestamp: Date.now() }
  }

  // 处理病历保存成功，刷新右侧历史记录
  const handleRecordSaved = () => {
    // 清除当前患者的缓存
    const patientId = selectedPatient.value?.id || selectedPatient.value?.patient_id
    if (patientId) {
      historyCache.value.delete(patientId)
    }
    historyRecordRef.value?.refreshHistory()
  }

  // 处理就诊完成，刷新左侧患者列表和右侧历史
  const handleVisitCompleted = () => {
    // 清除当前患者的缓存
    const patientId = selectedPatient.value?.id || selectedPatient.value?.patient_id
    if (patientId) {
      historyCache.value.delete(patientId)
    }
    patientListRef.value?.refreshList()
    historyRecordRef.value?.refreshHistory()
  }

  // AI 填充诊断
  const handlePrescriptionFields = (
    data: import('./utils/aiPrescriptionFields').AiPrescriptionDraft
  ) => {
    medicalRecordRef.value?.fillStructuredPrescription(data)
  }
  const handleFillAiField = (field: string, value: string) => {
    medicalRecordRef.value?.fillAiField(field, value)
    updateMedicalRecord()
  }

  const handleFillDiagnosis = (diagnosis: string) => {
    medicalRecordRef.value?.fillDiagnosis(diagnosis)
  }

  // AI 添加处方
  const handleAddPrescription = (items: any[]) => {
    medicalRecordRef.value?.addPrescriptionItems(items)
  }

  // AI 填充医嘱
  const handleFillAdvice = (advice: any) => {
    medicalRecordRef.value?.fillAdvice(advice)
  }

  // AI 填充辨证（中医）
  const handleFillSyndrome = (value: string) => {
    medicalRecordRef.value?.fillSyndrome(value)
  }

  // AI 填充治法（中医）
  const handleFillTreatment = (value: string) => {
    medicalRecordRef.value?.fillTreatment(value)
  }

  // AI 添加中药处方（中医）
  const handleAddTcmPrescription = (data: any) => {
    medicalRecordRef.value?.addTcmPrescriptionItems(data)
  }

  // 快速接诊 - 在左侧显示唯一"匿名患者"草稿，点击多次只保留一个
  const handleQuickRegister = async () => {
    selectedPatient.value = null
    copiedRecord.value = null
    await patientListRef.value?.showAnonymousDraft()
    nextTick(() => {
      medicalRecordRef.value?.enterQuickMode()
    })
  }

  // 快速接诊完成 - 升级草稿为已注册的真实患者
  const handleQuickRegistered = (patient: any) => {
    patientListRef.value?.upgradeAnonymousDraft(patient)
  }

  // 从档案选中患者后，更新左侧草稿卡片显示
  const handleDraftPatientSelected = (patient: any) => {
    patientListRef.value?.updateDraft(patient)
  }

  const handlePatientTemplateCleared = () => {
    selectedPatient.value = null
    copiedRecord.value = null
    patientListRef.value?.removeAnonymousDraft()
    patientListRef.value?.clearSelection()
  }
</script>

<style scoped lang="scss">
  .outpatient-page {
    width: 100%;
    min-width: 0;
    // 预留内容区底部间距及外层 art-card 的上下边框，避免 #app-main 产生 2px 整页滚动
    height: calc(100dvh - var(--app-navigation-size, 60px) - 12px - 2px);
    min-height: 0;
    overflow: hidden;
    background-color: transparent;

    .page-container {
      gap: clamp(8px, 0.7vw, 12px);
      height: 100%;
      padding: 0;

      // 水平布局（桌面）
      &:not(.is-vertical) {
        .aside-left,
        .aside-right {
          flex-shrink: 0;
          min-width: 0;
          height: 100%;
          padding: 0;
          overflow: hidden;
        }

        .main-content {
          flex: 1;
          min-width: 360px;
          height: 100%;
          padding: 0;
          overflow: hidden;

          .main-scroll-wrapper {
            height: 100%;
            overflow: hidden;

            // 轻量滚动条，避免门诊三栏布局中间出现突兀的黑色滚动条
          }

          .empty-medical-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            background: var(--el-bg-color);
          }
        }
      }

      // 垂直布局（平板/手机）
      &.is-vertical {
        gap: 12px;
        height: auto;
        overflow: visible;

        .aside-left {
          min-width: 0;
          height: auto;
          min-height: 240px;
          max-height: 360px;
          overflow: hidden;
        }

        .main-content {
          min-width: 0;
          height: auto;
          min-height: 0;
          padding: 0;
          overflow: visible;

          .main-scroll-wrapper {
            height: auto;
            overflow: visible;
          }

          .empty-medical-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 260px;
            background: var(--el-bg-color);
          }
        }

        .aside-right {
          min-width: 0;
          height: auto;
          min-height: 320px;
          overflow: visible;
        }
      }

      :deep(.el-main) {
        padding: 0;

        --el-main-padding: 0;
      }
    }

    .main-content--empty {
      display: flex;
      min-height: 0;

      .main-scroll-wrapper--empty {
        display: flex;
        flex: 1;
        width: 100%;
        min-height: 100%;
      }

      .empty-medical-panel {
        display: flex;
        flex: 1;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: auto;
        min-height: 100%;
        background: var(--el-bg-color);
      }
    }
  }

  // 响应式断点
  .outpatient-page.is-vertical-page {
    min-width: auto;
    height: auto;
    min-height: 0;
    overflow: visible;

    .outpatient-outer-scroll {
      height: auto;
      overflow: visible;

      :deep(> .el-scrollbar__wrap) {
        height: auto;
        overflow: visible;
      }

      :deep(> .el-scrollbar__bar) {
        display: none;
      }
    }
  }

  @media (width <= 1024px) {
    .outpatient-page {
      min-width: auto;
      height: auto;
      min-height: 0;
      overflow: visible;
    }
  }

  @media (width <= 768px) {
    .outpatient-page {
      padding: 0;

      .page-container {
        gap: 12px;
        padding: 0;

        &.is-vertical {
          .aside-left,
          .aside-right {
            padding: 0;
          }

          .main-content {
            padding: 0 !important;
            margin: 0;

            :deep(.el-main) {
              padding: 0 !important;
            }
          }
        }

        &:not(.is-vertical) {
          .main-content {
            padding: 0 !important;
            margin: 0;

            :deep(.el-main) {
              padding: 0 !important;
            }
          }
        }
      }
    }
  }
</style>
