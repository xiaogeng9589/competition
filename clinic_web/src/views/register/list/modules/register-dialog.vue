<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogType === 'view' ? '就诊详情' : '挂号 / 预约'"
    width="1200px"
    align-center
    :close-on-click-modal="dialogType === 'view'"
    class="register-unified-dialog"
  >
    <div class="register-dialog-layout">
      <div class="register-card register-form-card">
        <div class="register-card-toolbar">
          <span class="register-card-title">{{ dialogType === 'view' ? '就诊详情' : '挂号 / 预约' }}</span>
          <div class="toolbar-right">
            <ElButton v-if="dialogType !== 'view'" class="read-card-btn" round disabled>读卡</ElButton>
            <ElButton class="close-btn" circle text @click="dialogVisible = false">
              <el-icon :size="18"><Close /></el-icon>
            </ElButton>
          </div>
        </div>

        <ElForm
          ref="formRef"
          class="register-main-form"
          :model="formData"
          :rules="rules"
          :validate-on-rule-change="false"
          label-width="96px"
          :disabled="dialogType === 'view'"
        >
          <ElFormItem class="patient-selector-item" prop="patient_id">
            <template #label>患者</template>
            <ElSelect
              v-model="formData.patient_id"
              filterable
              remote
              reserve-keyword
              :remote-method="handlePatientSearch"
              :loading="patientLoading"
              placeholder="搜索患者姓名/手机号"
              style="width: 100%"
            >
              <ElOption v-for="item in patientList" :key="item.id" :label="item.name" :value="item.id">
                <div class="patient-option">
                  <span>{{ item.name }}</span>
                  <span class="meta">
                    {{ getPatientAge(item) != null ? `${getPatientAge(item)}岁` : '' }}
                    {{ getGenderText(item.gender) }}
                    {{ item.phone ? maskPhone(item.phone) : '' }}
                  </span>
                </div>
              </ElOption>
            </ElSelect>
          </ElFormItem>

          <ElRow :gutter="12">
            <ElCol :span="24">
              <ElFormItem label="医生" prop="doctor_id">
                <ElSelect
                  v-model="formData.doctor_id"
                  placeholder="请选择或搜索医生（姓名/拼音/手机号/工号）"
                  filterable
                  :filter-method="handleDoctorFilter"
                  :disabled="doctorSelectDisabled"
                  style="width: 100%"
                  clearable
                >
                  <ElOption
                    v-for="item in filteredDoctorList"
                    :key="item.id"
                    :label="item.real_name"
                    :value="item.id"
                  />
                </ElSelect>
              </ElFormItem>
            </ElCol>
          </ElRow>

          <ElRow :gutter="12">
            <ElCol :span="12">
              <ElFormItem label="费用" prop="fee">
                <ElInputNumber
                  v-model="formData.fee"
                  :min="0"
                  :precision="2"
                  :step="1"
                  style="width: 100%"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="就诊类型" prop="visit_kind">
                <ElSelect v-model="formData.visit_kind" style="width: 100%">
                  <ElOption label="初诊" value="初诊" />
                  <ElOption label="复诊" value="复诊" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
          </ElRow>

          <ElFormItem label="时间" prop="time_period" class="time-row-item">
            <div class="time-row">
              <ElDatePicker
                v-model="formData.visit_date"
                type="date"
                value-format="YYYY-MM-DD"
                format="MM-DD"
                :disabled-date="(date: Date) => date < new Date(new Date().setHours(0, 0, 0, 0))"
                @change="handleVisitDateChange"
                class="time-row-date"
                placeholder="日期"
              />
              <ElSelect
                v-model="formData.time_period"
                placeholder="时段"
                :disabled="!slotOptions.length"
                @change="handleTimePeriodChange"
                class="time-row-period"
                :loading="slotsLoading"
              >
                <ElOption
                  v-for="slot in slotOptions"
                  :key="slot.period"
                  :value="slot.period"
                  :label="slot.label"
                  :disabled="slot.remaining <= 0"
                >
                  <span>{{ slot.label }}</span>
                  <span :style="{ color: slot.remaining <= 0 ? '#F56C6C' : '#67C23A', fontSize: '12px', marginLeft: '8px' }">
                    {{ slot.remaining <= 0 ? '满' : `余${slot.remaining}` }}
                  </span>
                </ElOption>
              </ElSelect>
              <ElTimePicker
                v-model="formData.visit_time"
                format="HH:mm"
                value-format="HH:mm"
                :disabled="!formData.time_period"
                :disabled-hours="disabledHours"
                :disabled-minutes="disabledMinutes"
                placeholder="时间"
                class="time-row-time"
              />
              <span class="time-row-range" v-if="currentSlotRange">{{ currentSlotRange }}</span>
              <span class="time-row-hint" v-if="slotsEmptyReason && !slotsLoading">{{ slotsEmptyReason }}</span>
            </div>
          </ElFormItem>

          <ElRow :gutter="12">
            <ElCol :span="12">
              <ElFormItem label="推荐" prop="recommend_source">
                <ElSelect v-model="formData.recommend_source" placeholder="请选择推荐来源" style="width: 100%">
                  <ElOption label="无" value="" />
                  <ElOption label="医生推荐" value="doctor" />
                  <ElOption label="视频号" value="video" />
                  <ElOption label="线下活动" value="offline_activity" />
                  <ElOption label="到店" value="walk_in" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
            <ElCol :span="12" v-if="formData.recommend_source === 'doctor'">
              <ElFormItem label="推荐人" prop="recommend_doctor_id">
                <ElSelect
                  v-model="formData.recommend_doctor_id"
                  placeholder="选择推荐医生"
                  filterable
                  clearable
                  style="width: 100%"
                >
                  <ElOption
                    v-for="item in doctorList"
                    :key="item.id"
                    :label="item.real_name"
                    :value="item.id"
                  />
                </ElSelect>
              </ElFormItem>
            </ElCol>
          </ElRow>

          <ElFormItem label="备注" prop="remark">
            <ElInput v-model="formData.remark" placeholder="选填" />
          </ElFormItem>

          <ElFormItem label="预诊" prop="pre_diagnosis">
            <ElInput
              :model-value="preDiagnosisSummary"
              readonly
              placeholder="点击填写预诊"
              @click="openPreDiagnosisDialog"
            />
          </ElFormItem>

          <div class="form-actions" v-if="dialogType !== 'view'">
            <ElButton type="primary" class="confirm-btn" :loading="submitting" :disabled="submitting" @click="handleSubmit">确定</ElButton>
            <ElButton class="cancel-btn" :disabled="submitting" @click="dialogVisible = false">取消</ElButton>
          </div>
        </ElForm>
      </div>

      <aside class="register-card patient-side-panel">
        <div class="patient-side-header app-tab-header">
          <div class="side-tabs">
            <button
              class="side-tab"
              :class="{ active: sideActiveTab === 'profile' }"
              type="button"
              @click="sideActiveTab = 'profile'"
            >
              患者资料
            </button>
            <button
              class="side-tab"
              :class="{ active: sideActiveTab === 'history' }"
              type="button"
              @click="sideActiveTab = 'history'"
            >
              就诊历史
            </button>
          </div>
          <div class="patient-side-actions" v-if="dialogType !== 'view'">
            <ElButton
              v-if="sideActiveTab === 'profile' && selectedPatientInfo && patientPanelMode === 'view'"
              size="small"
              text
              type="primary"
              @click="startEditPatient"
            >
              编辑
            </ElButton>
            <ElButton v-if="sideActiveTab === 'profile'" size="small" text type="success" @click="startCreatePatient">
              新增
            </ElButton>
          </div>
        </div>

        <ElForm
          v-if="sideActiveTab === 'profile' && patientPanelMode !== 'view'"
          class="patient-profile-form"
          label-position="top"
          :disabled="dialogType === 'view'"
        >
          <ElRow :gutter="10">
            <ElCol :span="12">
              <ElFormItem label="姓名">
                <ElInput v-model="patientProfileForm.name" placeholder="请输入姓名" />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="性别">
                <ElSelect v-model="patientProfileForm.gender" placeholder="请选择性别" style="width: 100%">
                  <ElOption label="未知" :value="0" />
                  <ElOption label="男" :value="1" />
                  <ElOption label="女" :value="2" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
          </ElRow>
          <ElRow :gutter="10">
            <ElCol :span="12">
              <ElFormItem label="年龄">
                <ElInputNumber
                  v-model="patientProfileForm.age"
                  :min="0"
                  :max="150"
                  :precision="0"
                  :step="1"
                  style="width: 100%"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="手机号">
                <ElInput v-model="patientProfileForm.phone" maxlength="20" placeholder="请输入手机号" />
              </ElFormItem>
            </ElCol>
          </ElRow>
          <ElRow :gutter="10">
            <ElCol :span="12">
              <ElFormItem label="出生日期">
                <ElDatePicker
                  v-model="patientProfileForm.birth_date"
                  type="date"
                  value-format="YYYY-MM-DD"
                  style="width: 100%"
                  placeholder="选填"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="身份证号">
                <ElInput v-model="patientProfileForm.id_card" maxlength="20" placeholder="选填" />
              </ElFormItem>
            </ElCol>
          </ElRow>
          <ElFormItem label="医保号">
            <ElInput v-model="patientProfileForm.insurance_no" maxlength="50" placeholder="选填" />
          </ElFormItem>
          <ElFormItem label="地址">
            <ElInput v-model="patientProfileForm.address" type="textarea" :rows="2" placeholder="选填" />
          </ElFormItem>
          <ElFormItem label="过敏史">
            <ElInput v-model="patientProfileForm.allergy_history" type="textarea" :rows="2" placeholder="选填" />
          </ElFormItem>
          <ElFormItem label="既往病史">
            <ElInput v-model="patientProfileForm.past_history" type="textarea" :rows="2" placeholder="选填" />
          </ElFormItem>
          <div class="patient-profile-actions">
            <ElButton @click="cancelPatientProfileEdit">取消</ElButton>
            <ElButton type="primary" :loading="patientSaving" @click="savePatientProfile">
              {{ patientPanelMode === 'create' ? '保存并选中' : '保存资料' }}
            </ElButton>
          </div>
        </ElForm>

        <template v-else-if="sideActiveTab === 'profile' && selectedPatientInfo">
          <div class="patient-profile-card">
            <div class="patient-avatar">{{ selectedPatientInfo.name?.slice(0, 1) || '患' }}</div>
            <div class="patient-profile-main">
              <div class="patient-name-line">
                <span>{{ selectedPatientInfo.name }}</span>
                <ElTag v-if="getGenderText(selectedPatientInfo.gender)" size="small" type="info">
                  {{ getGenderText(selectedPatientInfo.gender) }}
                </ElTag>
              </div>
              <div class="patient-meta-line">
                <span v-if="getPatientAge(selectedPatientInfo) != null">{{ getPatientAge(selectedPatientInfo) }}岁</span>
                <span v-if="selectedPatientInfo.phone">{{ maskPhone(selectedPatientInfo.phone) }}</span>
              </div>
            </div>
          </div>
          <div class="patient-info-grid">
            <div v-for="item in patientDisplayFields" :key="item.label" class="patient-info-item">
              <span class="patient-info-label">{{ item.label }}</span>
              <span class="patient-info-value">{{ item.value }}</span>
            </div>
          </div>
        </template>

        <template v-else-if="sideActiveTab === 'history' && selectedPatientInfo">
          <div class="visit-history-list" v-loading="historyLoading">
            <div v-if="visitHistoryList.length" class="visit-history-count">
              门诊 {{ visitHistoryList.length }} 次，消费 ¥{{ historyTotalFee.toFixed(2) }}
            </div>
            <div v-for="record in visitHistoryList" :key="record.id" class="visit-history-card">
              <div class="visit-history-head">
                <span>{{ formatHistoryDate(record.visit_time || record.created_at) }}</span>
                <ElTag size="small" type="info">{{ record.department?.name || '未分科' }}</ElTag>
              </div>
              <div class="visit-history-meta">
                {{ record.doctor?.real_name || record.doctor?.name || '未知医生' }}
                <span>¥{{ getVisitRecordFee(record).toFixed(2) }}</span>
              </div>
              <div class="visit-history-diagnosis">
                {{ record.diagnosis || record.chief_complaint || record.complaint || '暂无诊疗摘要' }}
              </div>
            </div>
            <ElEmpty v-if="!historyLoading && !visitHistoryList.length" description="暂无就诊历史" :image-size="80" />
          </div>
        </template>

        <ElEmpty v-else :description="sideActiveTab === 'history' ? '选择患者后展示历史' : '选择患者后展示资料'" :image-size="80" />
      </aside>
    </div>

    <ElDialog v-model="preDiagnosisVisible" title="预诊" width="860px" align-center :close-on-click-modal="false">
      <div class="pre-diagnosis-panel">
        <div v-for="row in preDiagnosisRows" :key="row.key" class="pre-diagnosis-row">
          <div class="pre-diagnosis-label">{{ row.label }}</div>
          <div class="pre-diagnosis-content">
            <ElDatePicker
              v-if="row.key === 'onset_date'"
              v-model="preDiagnosisForm.onset_date"
              type="date"
              value-format="YYYY-MM-DD"
              style="width: 100%"
              placeholder="选填"
            />
            <ElInput
              v-else
              v-model="(preDiagnosisForm as any)[row.key]"
              type="textarea"
              :rows="2"
              placeholder=""
            />
          </div>
        </div>
      </div>
      <template #footer>
        <ElButton @click="preDiagnosisVisible = false">取消</ElButton>
        <ElButton type="primary" @click="confirmPreDiagnosis">确定</ElButton>
      </template>
    </ElDialog>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import { Close } from '@element-plus/icons-vue'
  import type { FormInstance, FormRules } from 'element-plus'
  import { fetchAddRegister, fetchGetAvailableSlots } from '@/api/register'
  import { fetchGetPatientList, fetchAddPatient, fetchUpdatePatient, fetchGetPatientVisitRecords } from '@/api/patient'
  import { fetchGetDepartmentList, fetchGetDepartmentDoctors } from '@/api/clinic'
  import { fetchClinicSettings } from '@/api/clinic-settings'
  import { useUserStore } from '@/store/modules/user'
  import { useWorkspaceStore } from '@/store/modules/workspace'

  interface Props {
    visible: boolean
    type: string
    registerData?: Record<string, any>
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit'): void
  }

  type ServiceMode = 'register'  // 统一为挂号
  type PatientPanelMode = 'view' | 'create' | 'edit'
  type SideActiveTab = 'profile' | 'history'
  type PatientOption = {
    id: number
    name: string
    phone?: string
    age?: number
    real_time_age?: number
    gender?: number
    birth_date?: string
    id_card?: string
    address?: string
    allergy_history?: string
    past_history?: string
    insurance_no?: string
    created_at?: string
    updated_at?: string
  }
  type DoctorOption = {
    id: number
    real_name: string
    phone?: string
    mobile?: string
    job_number?: string
    employee_no?: string
    work_no?: string
    pinyin?: string
    real_name_pinyin?: string
    spell?: string
    first_letter?: string
    py?: string
  }

  const props = defineProps<Props>()
  const emit = defineEmits<Emits>()
  const userStore = useUserStore()
  const workspaceStore = useWorkspaceStore()

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })
  const dialogType = computed(() => props.type)
  const serviceMode = ref<ServiceMode>('register')
  let defaultRegistrationFee = 10

  const isAdmin = computed(() => {
    const roleCode = workspaceStore.role?.code || ''
    return ['SUPER_ADMIN', 'CLINIC_ADMIN', 'ADMIN', 'R_SUPER', 'R_ADMIN'].includes(roleCode)
  })
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? null)
  const currentUserId = computed(() => (userStore.info as any)?.id)

  const patientLoading = ref(false)
  const patientList = ref<PatientOption[]>([])
  const patientSearchCache = new Map<string, PatientOption[]>()
  let patientSearchTimer: ReturnType<typeof setTimeout> | null = null
  const departmentList = ref<Array<{ id: number; name: string }>>([])
  const doctorList = ref<DoctorOption[]>([])
  const doctorSearchKeyword = ref('')
  const doctorDeptMap = ref<Record<number, number[]>>({})
  const departmentDoctorCache = new Map<number, DoctorOption[]>()
  const departmentDoctorPromiseCache = new Map<number, Promise<DoctorOption[]>>()
  let departmentLoadPromise: Promise<void> | null = null
  let doctorLoadPromise: Promise<void> | null = null
  let dialogOpenSeq = 0

  const sideActiveTab = ref<SideActiveTab>('profile')
  const historyLoading = ref(false)
  const visitHistoryList = ref<any[]>([])
  const patientPanelMode = ref<PatientPanelMode>('view')
  const patientSaving = ref(false)
  const submitting = ref(false)
  const slotOptions = ref<Array<{ period: string; label: string; time_range: string; max: number; used: number; remaining: number }>>([])
  const slotsLoading = ref(false)

  const preDiagnosisVisible = ref(false)
  const preDiagnosisForm = reactive({
    allergy_history: '',
    auxiliary_exam: '',
    birth_history: '',
    chief_complaint: '',
    onset_date: '',
    infectious_history: '',
    family_history: '',
    past_history: '',
    personal_history: '',
    physical_exam: '',
    present_illness: ''
  })

  const preDiagnosisRows = [
    { key: 'allergy_history', label: '过敏史' },
    { key: 'auxiliary_exam', label: '辅助检查' },
    { key: 'birth_history', label: '出生史' },
    { key: 'chief_complaint', label: '主诉' },
    { key: 'onset_date', label: '发病日期' },
    { key: 'infectious_history', label: '流行病史' },
    { key: 'family_history', label: '家族史' },
    { key: 'past_history', label: '既往史' },
    { key: 'personal_history', label: '个人史' },
    { key: 'physical_exam', label: '体格检查' },
    { key: 'present_illness', label: '现病史' }
  ] as const
  const patientProfileForm = reactive({
    name: '',
    gender: 1,
    age: undefined as number | undefined,
    phone: '',
    birth_date: '',
    id_card: '',
    insurance_no: '',
    address: '',
    allergy_history: '',
    past_history: ''
  })

  const formRef = ref<FormInstance>()
  const formData = reactive({
    patient_id: undefined as number | undefined,
    dept_id: undefined as number | undefined,
    doctor_id: undefined as number | undefined,
    visit_kind: '初诊',
    fee: 10,
    visit_date: '',
    time_period: '' as string,
    visit_time: '' as string,
    recommend_source: '',
    recommend_doctor_id: undefined as number | undefined,
    remark: '',
    pre_diagnosis: ''
  })

  const safeParsePreDiagnosis = (value: string) => {
    try {
      const parsed = JSON.parse(value)
      if (parsed && typeof parsed === 'object') return parsed
    } catch {
      return null
    }
    return null
  }

  const preDiagnosisSummary = computed(() => {
    const value = formData.pre_diagnosis
    if (!value) return ''
    const parsed = safeParsePreDiagnosis(value)
    if (parsed?.chief_complaint) return String(parsed.chief_complaint)
    return '已填写'
  })

  const openPreDiagnosisDialog = () => {
    const parsed = formData.pre_diagnosis ? safeParsePreDiagnosis(formData.pre_diagnosis) : null
    Object.assign(preDiagnosisForm, {
      allergy_history: parsed?.allergy_history ?? '',
      auxiliary_exam: parsed?.auxiliary_exam ?? '',
      birth_history: parsed?.birth_history ?? '',
      chief_complaint: parsed?.chief_complaint ?? '',
      onset_date: parsed?.onset_date ?? '',
      infectious_history: parsed?.infectious_history ?? '',
      family_history: parsed?.family_history ?? '',
      past_history: parsed?.past_history ?? '',
      personal_history: parsed?.personal_history ?? '',
      physical_exam: parsed?.physical_exam ?? '',
      present_illness: parsed?.present_illness ?? ''
    })
    preDiagnosisVisible.value = true
  }

  const confirmPreDiagnosis = () => {
    formData.pre_diagnosis = JSON.stringify({ ...preDiagnosisForm })
    preDiagnosisVisible.value = false
  }

  const rules = computed<FormRules>(() => {
    const baseRules: FormRules = {
      patient_id: [{ required: true, message: '请选择患者', trigger: 'change' }],
      doctor_id: [{ required: true, message: '请选择医生', trigger: 'change' }],
      fee: [{ required: true, message: '请填写费用', trigger: 'blur' }],
      visit_kind: [{ required: true, message: '请选择就诊类型', trigger: 'change' }],
      time_period: [{ required: true, message: '请选择时段', trigger: 'submit' }],
      visit_time: [{ required: true, message: '请选择就诊时间', trigger: 'submit' }]
    }

    return baseRules
  })

  const doctorSelectDisabled = computed(() => {
    return !isAdmin.value && !!currentUserId.value
  })

  const getTodayDate = () => {
    const d = new Date()
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
  }

  const maskPhone = (phone: string) => phone.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2')

  const selectedPatientInfo = computed(() => {
    const selectedId = formData.patient_id
    if (!selectedId) return null
    const hit = patientList.value.find((item) => item.id === selectedId)
    if (hit) return hit
    const fallback = (props.registerData as any)?.patient
    return fallback && fallback.id === selectedId ? fallback : null
  })

  const getVisitRecordFee = (record: any) => {
    return Number(record?.fee || record?.register_fee || record?.register?.fee || 0)
  }

  const historyTotalFee = computed(() => visitHistoryList.value.reduce((sum, record) => sum + getVisitRecordFee(record), 0))

  const getGenderText = (gender?: number) => {
    if (gender === 1) return '男'
    if (gender === 2) return '女'
    if (gender === 0) return '未知'
    return ''
  }

  const getPatientAge = (patient?: PatientOption | null) => {
    if (!patient) return undefined
    return patient.real_time_age ?? patient.age
  }

  const formatHistoryDate = (value?: string) => {
    if (!value) return '--'
    const match = value.match(/(\d{4}-\d{2}-\d{2})(?:[ T](\d{2}:\d{2}))?/)
    if (match) return match[2] ? `${match[1]} ${match[2]}` : match[1]
    return value
  }

  const loadVisitHistory = async () => {
    if (!formData.patient_id) {
      visitHistoryList.value = []
      return
    }

    historyLoading.value = true
    try {
      const res: any = await fetchGetPatientVisitRecords(formData.patient_id, { scope: 'current' })
      visitHistoryList.value = res?.list || res || []
    } catch (error) {
      console.error('加载就诊历史失败:', error)
      visitHistoryList.value = []
    } finally {
      historyLoading.value = false
    }
  }

  const getDisplayText = (value: unknown) => {
    if (value === null || value === undefined) return '-'
    if (typeof value === 'string') {
      const trimmed = value.trim()
      if (!trimmed) return '-'
      if (trimmed === 'undefined' || trimmed === 'null') return '-'
      return trimmed
    }
    return String(value)
  }

  const patientDisplayFields = computed(() => {
    const patient = selectedPatientInfo.value
    if (!patient) return []

    return [
      { label: '手机号', value: patient.phone ? maskPhone(patient.phone) : '' },
      { label: '出生日期', value: patient.birth_date },
      { label: '身份证号', value: patient.id_card },
      { label: '医保号', value: patient.insurance_no },
      { label: '地址', value: patient.address },
      { label: '过敏史', value: patient.allergy_history },
      { label: '既往病史', value: patient.past_history },
      { label: '建档时间', value: patient.created_at }
    ].map((item) => ({ ...item, value: getDisplayText(item.value) }))
  })

  const resetPatientProfileForm = (patient?: PatientOption | null) => {
    Object.assign(patientProfileForm, {
      name: patient?.name || '',
      gender: patient?.gender ?? 1,
      age: getPatientAge(patient),
      phone: patient?.phone || '',
      birth_date: patient?.birth_date || '',
      id_card: patient?.id_card || '',
      insurance_no: patient?.insurance_no || '',
      address: patient?.address || '',
      allergy_history: patient?.allergy_history || '',
      past_history: patient?.past_history || ''
    })
  }

  const startCreatePatient = () => {
    patientPanelMode.value = 'create'
    resetPatientProfileForm(null)
  }

  const startEditPatient = () => {
    if (!selectedPatientInfo.value) return
    patientPanelMode.value = 'edit'
    resetPatientProfileForm(selectedPatientInfo.value)
  }

  const cancelPatientProfileEdit = () => {
    patientPanelMode.value = 'view'
    resetPatientProfileForm(selectedPatientInfo.value)
  }

  const upsertPatient = (patient: PatientOption) => {
    const index = patientList.value.findIndex((item) => item.id === patient.id)
    if (index >= 0) {
      patientList.value[index] = { ...patientList.value[index], ...patient }
    } else {
      patientList.value = [patient, ...patientList.value].slice(0, 20)
    }
  }

  const getOptionalValue = (value: string) => {
    const trimmed = value.trim()
    return trimmed || null
  }

  const savePatientProfile = async () => {
    if (!patientProfileForm.name.trim()) return ElMessage.warning('请填写患者姓名')
    if (patientProfileForm.age == null || Number.isNaN(Number(patientProfileForm.age))) {
      return ElMessage.warning('请填写年龄')
    }
    if (!patientProfileForm.phone.trim()) return ElMessage.warning('请填写手机号')
    if (!clinicId.value && patientPanelMode.value === 'create') return ElMessage.error('当前用户未绑定诊所')

    patientSaving.value = true
    try {
      const isCreate = patientPanelMode.value === 'create'
      const submitData: any = {
        name: patientProfileForm.name.trim(),
        gender: patientProfileForm.gender,
        age: Number(patientProfileForm.age),
        phone: patientProfileForm.phone.trim(),
        birth_date: getOptionalValue(patientProfileForm.birth_date),
        id_card: getOptionalValue(patientProfileForm.id_card),
        insurance_no: getOptionalValue(patientProfileForm.insurance_no),
        address: getOptionalValue(patientProfileForm.address),
        allergy_history: getOptionalValue(patientProfileForm.allergy_history),
        past_history: getOptionalValue(patientProfileForm.past_history)
      }

      let res: any
      if (isCreate) {
        res = await fetchAddPatient({ ...submitData, clinic_id: clinicId.value })
      } else if (selectedPatientInfo.value?.id) {
        res = await fetchUpdatePatient(selectedPatientInfo.value.id, submitData)
      } else {
        return
      }

      const savedPatient = res?.patient
      if (savedPatient?.id) {
        upsertPatient(savedPatient)
        formData.patient_id = savedPatient.id
      }
      patientSearchCache.clear()
      patientPanelMode.value = 'view'
      resetPatientProfileForm(savedPatient || selectedPatientInfo.value)
      ElMessage.success(isCreate ? '患者建档成功并已选中' : '患者资料已更新')
    } catch (error) {
      console.error('保存患者资料失败:', error)
    } finally {
      patientSaving.value = false
    }
  }

  const normalizeKeyword = (keyword = '') => keyword.trim().toLowerCase()

  const getDoctorSearchText = (doctor: Record<string, any>) => {
    const fields = [
      doctor.real_name,
      doctor.phone,
      doctor.mobile,
      doctor.job_number,
      doctor.employee_no,
      doctor.work_no,
      doctor.pinyin,
      doctor.real_name_pinyin,
      doctor.spell,
      doctor.first_letter,
      doctor.py
    ]
    return fields
      .filter((item) => item != null && String(item).trim() !== '')
      .map((item) => String(item).toLowerCase())
      .join(' ')
  }

  const filteredDoctorList = computed(() => {
    const keyword = normalizeKeyword(doctorSearchKeyword.value)
    if (!keyword) return doctorList.value
    return doctorList.value.filter((doctor) => getDoctorSearchText(doctor).includes(keyword))
  })

  const handleDoctorFilter = (keyword: string) => {
    doctorSearchKeyword.value = keyword
  }

  const loadPatients = async (keyword = '', forceRefresh = false) => {
    const cacheKey = normalizeKeyword(keyword)
    if (!forceRefresh && patientSearchCache.has(cacheKey)) {
      patientList.value = patientSearchCache.get(cacheKey) || []
      return
    }

    patientLoading.value = true
    try {
      const params: any = {
        clinic_id: clinicId.value,
        size: 20
      }
      if (keyword) {
        if (/^\d+$/.test(keyword)) {
          params.phone = keyword
        } else {
          params.name = keyword
        }
      }
      const res = await fetchGetPatientList(params)
      const list = (res as any).list || []
      patientList.value = list
      patientSearchCache.set(cacheKey, list)
    } finally {
      patientLoading.value = false
    }
  }

  const getNormalizedDoctorId = () => {
    return formData.doctor_id
  }

  const getDoctorDefaultDeptId = (doctorId?: number) => {
    if (!doctorId) return undefined
    return doctorDeptMap.value[doctorId]?.[0]
  }

  const slotsEmptyReason = ref('')

  const loadAvailableSlots = async () => {
    if (!formData.doctor_id || !formData.visit_date) {
      slotOptions.value = []
      slotsEmptyReason.value = ''
      return
    }
    slotsLoading.value = true
    slotsEmptyReason.value = ''
    try {
      const res: any = await fetchGetAvailableSlots({
        doctor_id: formData.doctor_id,
        visit_date: formData.visit_date
      })
      if (res?.scheduled) {
        slotOptions.value = res.slots || []
        if (!slotOptions.value.length) {
          slotsEmptyReason.value = '该医生当天没有可用时段'
        } else if (slotOptions.value.every(s => s.remaining <= 0)) {
          slotsEmptyReason.value = '该医生当天号源已全部约满'
        }
      } else {
        slotOptions.value = []
        slotsEmptyReason.value = '该医生当天未排班，无法挂号'
        ElMessage.warning('该医生当天未排班，请选择其他日期或医生')
      }
      // 如果当前选中的时段不在可选列表中，清空
      if (formData.time_period && !slotOptions.value.find(s => s.period === formData.time_period && s.remaining > 0)) {
        formData.time_period = ''
      }
    } catch (error) {
      console.error('加载号源失败:', error)
      slotOptions.value = []
      slotsEmptyReason.value = '号源加载失败，请重试'
    } finally {
      slotsLoading.value = false
    }
  }

  const handleVisitDateChange = () => {
    formData.time_period = ''
    formData.visit_time = ''
    // 清除时段字段的验证提示，避免切换日期时触发校验影响体验
    formRef.value?.clearValidate('time_period')
    loadAvailableSlots()
  }

  const handleTimePeriodChange = () => {
    formData.visit_time = ''
  }

  const currentSlotRange = computed(() => {
    if (!formData.time_period) return ''
    const slot = slotOptions.value.find(s => s.period === formData.time_period)
    return slot ? slot.time_range : ''
  })

  /** 解析当前选中时段的起止小时和分钟 */
  const currentSlotTimeRange = computed(() => {
    if (!formData.time_period) return null
    const slot = slotOptions.value.find(s => s.period === formData.time_period)
    if (!slot?.time_range) return null
    // time_range 格式: "08:00-12:00"
    const [startStr, endStr] = slot.time_range.split('-')
    if (!startStr || !endStr) return null
    const [startH, startM] = startStr.split(':').map(Number)
    const [endH, endM] = endStr.split(':').map(Number)
    return { startH, startM, endH, endM }
  })

  /** 禁用不在当前时段范围内的小时 */
  const disabledHours = () => {
    const range = currentSlotTimeRange.value
    if (!range) return []
    const disabled: number[] = []
    for (let h = 0; h < 24; h++) {
      if (h < range.startH || h > range.endH) {
        disabled.push(h)
      }
    }
    return disabled
  }

  /** 禁用边界小时中超出范围的分钟 */
  const disabledMinutes = (hour: number) => {
    const range = currentSlotTimeRange.value
    if (!range) return []
    const disabled: number[] = []
    for (let m = 0; m < 60; m++) {
      if (hour === range.startH && m < range.startM) {
        disabled.push(m)
      }
      if (hour === range.endH && m > range.endM) {
        disabled.push(m)
      }
    }
    return disabled
  }

  const handlePatientSearch = (keyword: string) => {
    if (patientSearchTimer) {
      clearTimeout(patientSearchTimer)
    }

    patientSearchTimer = setTimeout(() => {
      loadPatients(keyword)
    }, 250)
  }

  const loadDepartments = async () => {
    if (departmentList.value.length) return
    if (departmentLoadPromise) return departmentLoadPromise

    departmentLoadPromise = fetchGetDepartmentList({})
      .then((res) => {
        departmentList.value = (res as any).list || []
      })
      .finally(() => {
        departmentLoadPromise = null
      })
    return departmentLoadPromise
  }

  const loadDepartmentDoctorsWithCache = async (deptId: number) => {
    if (departmentDoctorCache.has(deptId)) {
      return departmentDoctorCache.get(deptId) || []
    }
    if (departmentDoctorPromiseCache.has(deptId)) {
      return departmentDoctorPromiseCache.get(deptId) as Promise<DoctorOption[]>
    }

    const requestPromise = fetchGetDepartmentDoctors(deptId)
      .then((res) => {
        const list = (res as any).list || []
        departmentDoctorCache.set(deptId, list)
        return list
      })
      .finally(() => {
        departmentDoctorPromiseCache.delete(deptId)
      })

    departmentDoctorPromiseCache.set(deptId, requestPromise)
    return requestPromise
  }

  const loadAllDoctors = async () => {
    if (doctorList.value.length && Object.keys(doctorDeptMap.value).length) return
    if (doctorLoadPromise) return doctorLoadPromise

    doctorLoadPromise = (async () => {
      const allDoctors: DoctorOption[] = []
      const doctorSet = new Set<number>()
      const nextDoctorDeptMap: Record<number, number[]> = {}

      await Promise.all(
        departmentList.value.map(async (dept) => {
          try {
            const list = await loadDepartmentDoctorsWithCache(dept.id)
            list.forEach((doctor: any) => {
              if (!nextDoctorDeptMap[doctor.id]) {
                nextDoctorDeptMap[doctor.id] = []
              }
              if (!nextDoctorDeptMap[doctor.id].includes(dept.id)) {
                nextDoctorDeptMap[doctor.id].push(dept.id)
              }
              if (!doctorSet.has(doctor.id)) {
                doctorSet.add(doctor.id)
                allDoctors.push(doctor)
              }
            })
          } catch (error) {
            console.error('加载科室医生失败:', error)
          }
        })
      )

      doctorDeptMap.value = nextDoctorDeptMap
      doctorList.value = allDoctors
    })().finally(() => {
      doctorLoadPromise = null
    })

    return doctorLoadPromise
  }

  const applyCurrentDoctorDefault = () => {
    if (!isAdmin.value && currentUserId.value && !formData.doctor_id && !formData.dept_id) {
      formData.doctor_id = currentUserId.value
      formData.dept_id = doctorDeptMap.value[currentUserId.value]?.[0]
    }
  }

  const initFormData = () => {
    const isView = props.type === 'view' && props.registerData
    patientPanelMode.value = 'view'
    doctorSearchKeyword.value = ''

    if (isView) {
      serviceMode.value = 'register'
      Object.assign(formData, {
        patient_id: props.registerData?.patient_id,
        dept_id: props.registerData?.dept_id,
        doctor_id: props.registerData?.doctor_id,
        visit_kind: props.registerData?.visit_kind || '初诊',
        fee: Number(props.registerData?.fee ?? defaultRegistrationFee),
        visit_date: props.registerData?.visit_date || '',
        recommend_source: props.registerData?.recommend_source || '',
        recommend_doctor_id: props.registerData?.recommend_doctor_id,
        remark: props.registerData?.remark || '',
        pre_diagnosis: props.registerData?.pre_diagnosis || ''
      })
      resetPatientProfileForm((props.registerData as any)?.patient || null)
      return
    }

    serviceMode.value = 'register'
    Object.assign(formData, {
      patient_id: undefined,
      dept_id: undefined,
      doctor_id: undefined,
      visit_kind: '初诊',
      fee: defaultRegistrationFee,
      visit_date: getTodayDate(),
      time_period: '',
      visit_time: '',
      recommend_source: '',
      recommend_doctor_id: undefined,
      remark: '',
      pre_diagnosis: ''
    })
    slotOptions.value = []
    slotsEmptyReason.value = ''

    resetPatientProfileForm(null)
  }

  watch(
    () => formData.patient_id,
    () => {
      patientPanelMode.value = 'view'
      resetPatientProfileForm(selectedPatientInfo.value)
      loadVisitHistory()
    }
  )

  watch(
    () => sideActiveTab.value,
    (tab) => {
      if (tab === 'history') {
        loadVisitHistory()
      }
    }
  )

  watch(
    () => formData.doctor_id,
    (doctorId) => {
      const deptId = getDoctorDefaultDeptId(doctorId)
      if (deptId) {
        formData.dept_id = deptId
      } else if (!doctorId) {
        formData.dept_id = undefined
      }
      doctorSearchKeyword.value = ''
      // 医生变更时重新加载号源
      formData.time_period = ''
      formRef.value?.clearValidate('time_period')
      loadAvailableSlots()
    }
  )

  watch(
    () => [props.visible, props.type, props.registerData],
    async ([visible]) => {
      if (!visible) return
      const seq = ++dialogOpenSeq
      initFormData()
      nextTick(() => formRef.value?.clearValidate())
      try {
        const [, , settings] = await Promise.all([
          loadPatients(),
          loadDepartments(),
          fetchClinicSettings().catch(() => null)
        ])
        if (seq !== dialogOpenSeq) return
        if (settings) {
          defaultRegistrationFee = Number(settings.registration.registration_fee)
          if (props.type !== 'view') formData.fee = defaultRegistrationFee
        }
        await loadAllDoctors()
        if (seq !== dialogOpenSeq) return
        applyCurrentDoctorDefault()
      } catch (error) {
        console.error('加载初始化数据失败:', error)
      }
      nextTick(() => formRef.value?.clearValidate())
    },
    { immediate: true }
  )

  const handleSubmit = async () => {
    if (!formRef.value) return

    await formRef.value.validate(async (valid) => {
      if (!valid) return

      // 手动校验 visit_time（因为它和 time_period 共用一个 FormItem）
      if (!formData.time_period) {
        ElMessage.warning('请选择时段')
        return
      }
      if (!formData.visit_time) {
        ElMessage.warning('请选择就诊时间')
        return
      }

      submitting.value = true
      try {
        const doctorId = getNormalizedDoctorId()
        if (!doctorId) {
          ElMessage.warning('请选择医生')
          return
        }

        const submitData = {
          patient_id: formData.patient_id,
          dept_id: formData.dept_id || getDoctorDefaultDeptId(doctorId),
          doctor_id: doctorId,
          type: '普通',
          register_type: 'register',
          visit_kind: formData.visit_kind,
          fee: formData.fee,
          visit_date: formData.visit_date,
          time_period: formData.time_period,
          visit_time: formData.visit_time,
          recommend_source: formData.recommend_source,
          recommend_doctor_id: formData.recommend_doctor_id,
          remark: formData.remark,
          pre_diagnosis: formData.pre_diagnosis
        }
        await fetchAddRegister(submitData)
        ElMessage.success('挂号成功')

        dialogVisible.value = false
        emit('submit')
      } catch (error) {
        console.error('提交失败:', error)
      } finally {
        submitting.value = false
      }
    })
  }
</script>

<style scoped>
  .register-dialog-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.08fr) minmax(360px, 0.92fr);
    gap: 8px;
    min-height: 0;
    max-height: calc(100vh - 110px);
    overflow: hidden;
  }

  .register-card {
    min-height: 0;
    overflow-y: auto;
    overflow-x: hidden;
    background: #fff;
    border: 1px solid #ebeef5;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
    scrollbar-width: thin;
  }

  .register-form-card {
    padding: 24px 24px 18px;
  }

  .register-card-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 24px;
  }

  .register-card-title {
    font-size: 18px;
    font-weight: 600;
    color: #303133;
  }

  .toolbar-right {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .close-btn {
    color: #909399;
  }

  .close-btn:hover {
    color: #303133;
  }

  .read-card-btn {
    width: 100px;
  }

  .register-main-form :deep(.el-form-item) {
    margin-bottom: 16px;
  }

  .register-main-form :deep(.el-form-item__label) {
    white-space: nowrap;
  }

  .form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding-top: 22px;
  }

  .time-row {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
  }

  .time-row-date {
    width: 120px !important;
    flex-shrink: 0;
  }

  .time-row-period {
    width: 100px;
    flex-shrink: 0;
  }

  .time-row-time {
    width: 100px !important;
    flex-shrink: 0;
  }

  .time-row-range {
    color: #909399;
    font-size: 13px;
    white-space: nowrap;
  }

  .time-row-hint {
    color: #E6A23C;
    font-size: 12px;
    white-space: nowrap;
  }

  .confirm-btn,
  .cancel-btn {
    width: 124px;
    height: 40px;
    border-radius: 8px;
  }

  .patient-side-panel {
    padding: 14px 18px 18px;
  }

  .patient-side-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    min-height: 34px;
    padding-bottom: 10px;
    margin-bottom: 14px;
    border-bottom: 1px solid #f0f0f0;
  }

  .side-tabs {
    display: flex;
    align-items: center;
    gap: 24px;
  }

  .side-tab {
    border: 0;
    padding: 0;
    background: transparent;
    color: #909399;
    cursor: pointer;
    font-size: 14px;
  }

  .side-tab.active {
    color: var(--el-color-primary);
    font-weight: 600;
  }

  .patient-side-actions {
    display: flex;
    align-items: center;
    gap: 4px;
  }

  .patient-option {
    display: flex;
    justify-content: space-between;
    gap: 8px;
  }

  .patient-option .meta {
    color: #909399;
    font-size: 12px;
  }

  .patient-profile-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
    margin-bottom: 10px;
  }

  .patient-avatar {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    flex-shrink: 0;
    border-radius: 6px;
    background: var(--el-color-primary);
    color: #fff;
    font-size: 14px;
    font-weight: 600;
  }

  .patient-profile-main {
    min-width: 0;
  }

  .patient-name-line {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #303133;
    font-size: 15px;
    font-weight: 600;
  }

  .patient-meta-line {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 5px;
    color: #606266;
    font-size: 13px;
  }

  .patient-info-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px 28px;
  }

  .patient-info-item {
    display: grid;
    grid-template-columns: 60px minmax(0, 1fr);
    min-width: 0;
  }

  .patient-info-label {
    color: #909399;
    font-size: 14px;
  }

  .patient-info-value {
    color: #303133;
    font-size: 14px;
    line-height: 1.4;
    word-break: break-all;
  }

  .patient-profile-form :deep(.el-form-item) {
    margin-bottom: 12px;
  }

  .patient-profile-actions {
    position: sticky;
    bottom: 0;
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 12px;
    padding-top: 12px;
    background: #fff;
    border-top: 1px solid #f0f0f0;
  }

  .visit-history-count {
    margin-bottom: 12px;
    color: #606266;
    font-size: 14px;
  }

  .visit-history-card {
    padding: 12px;
    margin-bottom: 10px;
    border: 1px solid #ebeef5;
    border-radius: 10px;
    background: #fafafa;
  }

  .visit-history-head,
  .visit-history-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }

  .visit-history-head {
    color: #303133;
    font-size: 14px;
    font-weight: 600;
  }

  .visit-history-meta {
    margin-top: 7px;
    color: #909399;
    font-size: 13px;
  }

  .visit-history-diagnosis {
    margin-top: 8px;
    color: #606266;
    font-size: 13px;
    line-height: 1.5;
  }

  .pre-diagnosis-panel {
    border: 1px solid #ebeef5;
    border-radius: 10px;
    overflow: hidden;
  }

  .pre-diagnosis-row {
    display: grid;
    grid-template-columns: 120px minmax(0, 1fr);
    border-bottom: 1px solid #ebeef5;
  }

  .pre-diagnosis-row:last-child {
    border-bottom: 0;
  }

  .pre-diagnosis-label {
    padding: 12px 14px;
    color: #606266;
    background: #fafafa;
    border-right: 1px solid #ebeef5;
    font-weight: 500;
  }

  .pre-diagnosis-content {
    padding: 10px 12px;
  }

  .pre-diagnosis-content :deep(.el-textarea__inner) {
    background: transparent;
  }

  :global(.register-unified-dialog.el-dialog) {
    display: flex;
    flex-direction: column;
    max-height: calc(100vh - 32px);
    background: transparent;
    box-shadow: none;
  }

  :global(.register-unified-dialog .el-dialog__header) {
    display: none;
  }

  :global(.register-unified-dialog .el-dialog__body) {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
    padding: 0;
    overflow: hidden;
  }
</style>
