<template>
  <ElDialog
    v-model="dialogVisible"
    :title="dialogType === 'view' ? '就诊详情' : serviceLabel"
    width="920px"
    align-center
    :close-on-click-modal="dialogType === 'view'"
    :show-close="false"
    class="register-unified-dialog"
  >
    <ElScrollbar class="app-dialog-scroll register-body-scroll" max-height="calc(100dvh - 32px)">
      <div class="register-dialog-layout">
        <section class="registration-half patient-info-half art-card-sm">
          <div class="half-header">
            <div class="side-tabs">
              <button
                type="button"
                class="side-tab"
                :class="{ active: sideActiveTab === 'profile' }"
                @click="sideActiveTab = 'profile'"
                >患者信息</button
              >
              <button
                type="button"
                class="side-tab"
                :class="{ active: sideActiveTab === 'history' }"
                @click="sideActiveTab = 'history'"
                >就诊历史</button
              >
            </div>
            <div v-if="dialogType !== 'view'" class="patient-side-actions">
              <ElButton
                v-if="selectedPatientInfo && patientPanelMode === 'view'"
                text
                size="small"
                type="primary"
                :disabled="submitting || patientSaving"
                @click="startEditPatient"
                >编辑</ElButton
              >
              <ElButton
                text
                size="small"
                type="primary"
                :disabled="submitting || patientSaving"
                @click="startCreatePatient"
                >新增</ElButton
              >
            </div>
          </div>
          <ElScrollbar class="registration-panel-scroll" height="100%">
            <ElForm
              v-if="sideActiveTab === 'profile'"
              class="patient-name-form"
              :model="patientProfileForm"
              label-width="82px"
              :disabled="dialogType === 'view' || submitting || patientSaving"
            >
              <ElFormItem label="姓名" required>
                <ElInput
                  v-if="patientPanelMode === 'edit' || dialogType === 'view'"
                  v-model="patientProfileForm.name"
                  aria-label="患者姓名"
                  placeholder="请输入姓名"
                />
                <ElAutocomplete
                  v-else
                  v-model="patientProfileForm.name"
                  :fetch-suggestions="fetchPatientNameSuggestions"
                  :trigger-on-focus="false"
                  :debounce="250"
                  aria-label="患者姓名"
                  placeholder="输入姓名搜索或新增患者"
                  @input="handlePatientNameInput"
                  @select="selectPatientName"
                >
                  <template #default="{ item }">
                    <div class="patient-option">
                      <span>{{ item.name }}</span>
                      <span class="meta"
                        >{{
                          getPatientAge(item as PatientOption) != null
                            ? `${getPatientAge(item as PatientOption)}岁`
                            : ''
                        }}
                        {{ getGenderText(item.gender) }}
                        {{ item.phone ? maskPhone(item.phone) : '' }}</span
                      >
                    </div>
                  </template>
                </ElAutocomplete>
              </ElFormItem>
            </ElForm>
            <ElForm
              v-if="sideActiveTab === 'profile'"
              class="patient-profile-form"
              label-width="82px"
              :model="patientProfileForm"
              :disabled="
                dialogType === 'view' || patientPanelMode === 'view' || submitting || patientSaving
              "
            >
              <ElFormItem label="性别" required
                ><ElSelect v-model="patientProfileForm.gender" aria-label="患者性别"
                  ><ElOption label="未知" :value="0" /><ElOption label="男" :value="1" /><ElOption
                    label="女"
                    :value="2" /></ElSelect
              ></ElFormItem>
              <ElFormItem label="年龄" required
                ><div class="age-input"
                  ><ElInputNumber
                    v-model="patientProfileForm.age"
                    :min="0"
                    :max="150"
                    :precision="0"
                    :controls="false"
                    aria-label="患者年龄"
                    @change="clearPatientBirthday"
                  /><span>岁</span
                  ><ElInputNumber
                    v-model="patientProfileForm.age_months"
                    :min="0"
                    :max="11"
                    :precision="0"
                    :controls="false"
                    aria-label="患者年龄月"
                    @change="clearPatientBirthday"
                  /><span>月</span></div
                ></ElFormItem
              >
              <ElFormItem label="生日"
                ><ElDatePicker
                  v-model="patientProfileForm.birth_date"
                  type="date"
                  value-format="YYYY-MM-DD"
                  :disabled-date="(date: Date) => date.getTime() > Date.now()"
                  aria-label="患者生日"
                  placeholder="请选择日期"
                  @change="syncPatientAgeFromBirthday"
              /></ElFormItem>
              <ElFormItem label="手机号码" required
                ><ElInput
                  v-model="patientProfileForm.phone"
                  maxlength="20"
                  aria-label="患者手机号"
                  placeholder="请输入手机号，以区分同名患者"
              /></ElFormItem>
              <ElFormItem label="家庭住址"
                ><ElInput
                  v-model="patientProfileForm.address"
                  aria-label="患者地址"
                  placeholder="请输入地址"
              /></ElFormItem>
              <ElCollapse v-model="expandedDetails" class="patient-extra-details">
                <ElCollapseItem name="details">
                  <template #title>{{
                    expandedDetails.includes('details') ? '收起' : '展开'
                  }}</template>
                  <ElFormItem label="身份证号"
                    ><ElInput
                      v-model="patientProfileForm.id_card"
                      maxlength="20"
                      placeholder="选填"
                  /></ElFormItem>
                  <ElFormItem label="医保号"
                    ><ElInput
                      v-model="patientProfileForm.insurance_no"
                      maxlength="50"
                      placeholder="选填"
                  /></ElFormItem>
                  <ElFormItem label="过敏史"
                    ><ElInput
                      v-model="patientProfileForm.allergy_history"
                      type="textarea"
                      :autosize="{ minRows: 1, maxRows: 3 }"
                      placeholder="选填"
                  /></ElFormItem>
                  <ElFormItem label="既往病史"
                    ><ElInput
                      v-model="patientProfileForm.past_history"
                      type="textarea"
                      :autosize="{ minRows: 1, maxRows: 3 }"
                      placeholder="选填"
                  /></ElFormItem>
                </ElCollapseItem>
              </ElCollapse>
            </ElForm>
            <div
              v-if="
                sideActiveTab === 'profile' && patientPanelMode !== 'view' && dialogType !== 'view'
              "
              class="patient-profile-actions"
            >
              <ElButton
                v-if="selectedPatientInfo"
                text
                :disabled="submitting || patientSaving"
                @click="cancelPatientProfileEdit"
                >取消修改</ElButton
              >
              <ElButton
                text
                type="primary"
                :loading="patientSaving"
                :disabled="submitting"
                @click="savePatientProfile"
                >{{ patientPanelMode === 'create' ? '保存并选中' : '保存资料' }}</ElButton
              >
            </div>
            <template v-if="sideActiveTab === 'history' && selectedPatientInfo">
              <div class="visit-history-list" v-loading="historyLoading">
                <div v-if="visitHistoryList.length" class="visit-history-count">
                  门诊 {{ visitHistoryList.length }} 次，消费 ¥{{ historyTotalFee.toFixed(2) }}
                </div>
                <div v-for="record in visitHistoryList" :key="record.id" class="visit-history-card">
                  <div class="visit-history-head">
                    <span>{{ formatHistoryDate(record.visit_time || record.created_at) }}</span>
                    <ElTag size="small" type="info">{{
                      record.department?.name || '未分科'
                    }}</ElTag>
                  </div>
                  <div class="visit-history-meta">
                    {{ record.doctor?.real_name || record.doctor?.name || '未知医生' }}
                    <span>¥{{ getVisitRecordFee(record).toFixed(2) }}</span>
                  </div>
                  <div class="visit-history-diagnosis">
                    {{
                      record.diagnosis ||
                      record.chief_complaint ||
                      record.complaint ||
                      '暂无诊疗摘要'
                    }}
                  </div>
                </div>
                <ElEmpty
                  v-if="!historyLoading && !visitHistoryList.length"
                  description="暂无就诊历史"
                  :image-size="80"
                />
              </div>
            </template>
            <ElEmpty
              v-else-if="sideActiveTab === 'history'"
              description="选择患者后展示历史"
              :image-size="60"
            />
          </ElScrollbar>
        </section>
        <section class="registration-half registration-info-half art-card-sm">
          <div class="register-dialog-toolbar">
            <span v-if="dialogType === 'view'" class="register-dialog-title">就诊详情</span>
            <ArtPillTabs
              v-else
              v-model="serviceMode"
              :items="serviceTabs"
              size="small"
              class="registration-mode-tabs"
              aria-label="挂号或预约"
            />
            <ElButton
              text
              circle
              aria-label="关闭挂号弹窗"
              :disabled="submitting || patientSaving"
              @click="dialogVisible = false"
              ><ElIcon :size="18"><Close /></ElIcon
            ></ElButton>
          </div>
          <ElScrollbar class="registration-panel-scroll" height="100%">
            <ElForm
              ref="formRef"
              class="register-main-form"
              :model="formData"
              :rules="rules"
              :validate-on-rule-change="false"
              label-width="82px"
              :disabled="dialogType === 'view' || submitting || patientSaving"
            >
              <div class="doctor-visit-row">
                <ElFormItem label="选择医生" prop="doctor_id">
                  <ElSelect
                    v-model="formData.doctor_id"
                    placeholder="请选择医生"
                    filterable
                    :filter-method="handleDoctorFilter"
                    clearable
                    aria-label="选择医生"
                  >
                    <ElOption
                      v-for="item in filteredDoctorList"
                      :key="item.id"
                      :label="item.real_name"
                      :value="item.id"
                    />
                  </ElSelect>
                </ElFormItem>
                <ElFormItem class="visit-kind-item" prop="visit_kind"
                  ><ElSelect v-model="formData.visit_kind" aria-label="初诊或复诊"
                    ><ElOption label="初诊" value="初诊" /><ElOption
                      label="复诊"
                      value="复诊" /></ElSelect
                ></ElFormItem>
              </div>
              <ElFormItem
                :label="serviceMode === 'appointment' ? '预约日期' : '就诊日期'"
                prop="visit_date"
                ><ElDatePicker
                  v-model="formData.visit_date"
                  type="date"
                  value-format="YYYY-MM-DD"
                  :clearable="false"
                  :disabled-date="(date: Date) => date < new Date(new Date().setHours(0, 0, 0, 0))"
                  @change="handleVisitDateChange"
                  :aria-label="serviceMode === 'appointment' ? '预约日期' : '就诊日期'"
                  placeholder="请选择日期"
              /></ElFormItem>
              <ElFormItem
                :label="serviceMode === 'appointment' ? '预约时间' : '就诊时间'"
                prop="time_period"
              >
                <ElSelect
                  v-if="serviceMode === 'register'"
                  v-model="registrationTimeChoice"
                  aria-label="就诊时段"
                  placeholder="请选择就诊时段"
                >
                  <template #label>{{
                    directRegistration ? directTimeLabel : '指定时间，占用号源'
                  }}</template>
                  <ElOption
                    v-for="period in directPeriods"
                    :key="period.key"
                    :value="period.key"
                    :label="`${period.label} ${period.start}-${period.end}`"
                    :disabled="isDirectPeriodExpired(period.key)"
                  />
                  <ElOption
                    class="specified-time-option"
                    value="specified"
                    label="指定时间，占用号源"
                  />
                </ElSelect>
                <ElSelect
                  v-if="!directRegistration"
                  :class="{ 'specified-slot-picker': serviceMode === 'register' }"
                  v-model="selectedBookingSlot"
                  :placeholder="bookingMode === 'period' ? '请选择就诊班次' : '请选择时间'"
                  :disabled="!bookingSlotOptions.length"
                  :loading="slotsLoading"
                  aria-label="就诊时间"
                >
                  <ElOption
                    v-for="slot in bookingSlotOptions"
                    :key="slot.key"
                    :value="slot.key"
                    :label="slot.label"
                    :disabled="slot.remaining <= 0 || isBookingSlotExpired(slot)"
                    ><span>{{ slot.label }}</span
                    ><span class="slot-remaining">{{
                      slot.remaining > 0 ? `余${slot.remaining}` : '已满'
                    }}</span></ElOption
                  >
                </ElSelect>
                <span
                  v-if="!slotsLoading && !directRegistration && (slotsEmptyReason || !hasSchedule)"
                  class="slots-hint"
                  >{{ slotsEmptyReason || '该医生当天暂无可用号源' }}</span
                >
              </ElFormItem>
              <ElFormItem label="诊查费" prop="fee"
                ><div class="fee-input"
                  ><ElInputNumber
                    v-model="formData.fee"
                    :min="0"
                    :precision="2"
                    :step="1"
                    :controls="false"
                    aria-label="诊查费"
                  /><span>元</span></div
                ></ElFormItem
              >
              <ElFormItem label="预诊"
                ><ElButton class="pre-diagnosis-btn" plain @click="openPreDiagnosisDialog">{{
                  preDiagnosisSummary ? '查看预诊信息（已填写）' : '查看预诊信息'
                }}</ElButton></ElFormItem
              >
              <ElFormItem label="备注信息" prop="remark"
                ><ElInput
                  v-model="formData.remark"
                  type="textarea"
                  :rows="3"
                  maxlength="100"
                  show-word-limit
                  aria-label="挂号备注"
                  placeholder="请输入备注信息"
              /></ElFormItem>
              <ElAlert
                v-if="serviceMode === 'appointment' && settingsReady && !bookingEnabled"
                title="诊所暂未开放预约"
                type="info"
                :closable="false"
              />
            </ElForm>
          </ElScrollbar>
          <div class="registration-panel-footer">
            <ElButton :disabled="submitting || patientSaving" @click="dialogVisible = false">{{
              dialogType === 'view' ? '关闭' : '取消'
            }}</ElButton>
            <ElButton
              v-if="dialogType !== 'view'"
              type="primary"
              :loading="submitting"
              :disabled="
                patientSaving ||
                !settingsReady ||
                slotsLoading ||
                historyLoading ||
                (serviceMode === 'appointment' && !bookingEnabled)
              "
              @click="handleSubmit"
              >{{ serviceMode === 'appointment' ? '完成预约' : '完成挂号' }}</ElButton
            >
          </div>
        </section>
      </div>
    </ElScrollbar>
    <ElDialog
      v-model="preDiagnosisVisible"
      title="预诊"
      width="520px"
      class="pre-diagnosis-dialog"
      append-to-body
      align-center
      :close-on-click-modal="false"
    >
      <ElScrollbar class="app-dialog-scroll" max-height="min(420px, calc(75dvh - 140px))"
        ><div class="pre-diagnosis-panel">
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
                :autosize="{ minRows: 1, maxRows: 3 }"
                placeholder=""
              />
            </div>
          </div> </div
      ></ElScrollbar>
      <template #footer>
        <ElButton @click="preDiagnosisVisible = false">取消</ElButton>
        <ElButton type="primary" @click="confirmPreDiagnosis">确定</ElButton>
      </template>
    </ElDialog>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, reactive, watch, nextTick, onUnmounted } from 'vue'
  import { ElMessage } from 'element-plus'
  import { Close } from '@element-plus/icons-vue'
  import type { FormInstance, FormRules } from 'element-plus'
  import { fetchAddRegister, fetchGetAvailableSlots } from '@/api/register'
  import {
    fetchGetPatientList,
    fetchAddPatient,
    fetchUpdatePatient,
    fetchGetPatientVisitRecords
  } from '@/api/patient'
  import { fetchGetDepartmentList, fetchGetDepartmentDoctors } from '@/api/clinic'
  import { fetchClinicSettings } from '@/api/clinic-settings'
  import { useUserStore } from '@/store/modules/user'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import ArtPillTabs from '@/components/core/forms/art-pill-tabs/index.vue'

  type ServiceMode = 'register' | 'appointment'

  interface Props {
    visible: boolean
    type: string
    registerData?: Record<string, any>
    defaultServiceMode?: ServiceMode
    defaultVisitDate?: string
    defaultDoctorId?: number
    availableDoctors?: Array<{ id: number; real_name: string; departmentId?: number }>
  }

  interface Emits {
    (e: 'update:visible', value: boolean): void
    (e: 'submit', data: { register_type: ServiceMode; visit_date: string }): void
  }

  type PatientPanelMode = 'view' | 'create' | 'edit'
  type SideActiveTab = 'profile' | 'history'
  type PatientOption = {
    id: number
    name: string
    phone?: string
    age?: number
    age_months?: number | null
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
  const serviceLabel = computed(() => (serviceMode.value === 'appointment' ? '预约' : '挂号'))
  const serviceTabs = computed(() => [
    {
      label: '挂号',
      value: 'register',
      icon: 'ri:calendar-check-line',
      disabled: submitting.value || patientSaving.value
    },
    {
      label: '预约',
      value: 'appointment',
      icon: 'ri:calendar-schedule-line',
      disabled: submitting.value || patientSaving.value
    }
  ])
  const bookingEnabled = ref(true)
  const bookingMode = ref<'period' | 'interval'>('period')
  const bookingInterval = ref(30)
  const settingsReady = ref(false)
  const expandedDetails = ref<string[]>([])
  let defaultRegistrationFee = 10

  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? null)
  const currentUserId = computed(() => (userStore.info as any)?.id)

  const patientLoading = ref(false)
  const patientList = ref<PatientOption[]>([])
  const patientSearchCache = new Map<string, PatientOption[]>()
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
  const slotOptions = ref<
    Array<{
      period: string
      label: string
      time_range: string
      max: number
      used: number
      remaining: number
    }>
  >([])
  const slotsLoading = ref(false)
  const hasSchedule = ref(true)
  const occupiesSlot = ref(false)
  const directRegistration = computed(() => serviceMode.value === 'register' && !occupiesSlot.value)
  const currentTime = ref(new Date())
  const clockTimer = setInterval(() => {
    currentTime.value = new Date()
  }, 30000)
  onUnmounted(() => clearInterval(clockTimer))
  const directPeriods = [
    { key: 'am', label: '上午', start: '06:00', end: '12:00' },
    { key: 'pm', label: '下午', start: '12:00', end: '18:00' },
    { key: 'night', label: '晚上', start: '18:00', end: '23:59' }
  ]
  const isDirectPeriodExpired = (key: string) => {
    const period = directPeriods.find((item) => item.key === key)
    return (
      !!period &&
      !!formData.visit_date &&
      new Date(`${formData.visit_date}T${period.end}:00`) <= currentTime.value
    )
  }
  const syncDirectVisitTime = () => {
    const period = directPeriods.find((item) => item.key === formData.time_period)
    if (!period) return
    const today = getTodayDate()
    const now = new Date()
    const clock = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
    formData.visit_time =
      formData.visit_date === today && clock >= period.start ? clock : period.start
  }
  const setDefaultDirectTime = () => {
    if (!formData.time_period || isDirectPeriodExpired(formData.time_period)) {
      formData.time_period =
        directPeriods.find((item) => !isDirectPeriodExpired(item.key))?.key || ''
    }
    syncDirectVisitTime()
  }
  const registrationTimeChoice = computed({
    get: () => (occupiesSlot.value ? 'specified' : formData.time_period),
    set: (value: string) => {
      occupiesSlot.value = value === 'specified'
      formData.time_period = occupiesSlot.value ? '' : value
      formData.visit_time = ''
      if (!occupiesSlot.value) syncDirectVisitTime()
      formRef.value?.clearValidate('time_period')
    }
  })
  const directTimeLabel = computed(() => {
    const period = directPeriods.find((item) => item.key === formData.time_period)
    if (!period) return ''
    const now = currentTime.value
    const clock = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
    const start =
      formData.visit_date === getTodayDate() && clock >= period.start ? clock : period.start
    return `${start}-${period.end}`
  })
  const isBookingSlotExpired = (slot: { time: string; period: string }) => {
    const source = slotOptions.value.find((item) => item.period === slot.period)
    const end = slot.time || source?.time_range.split('-')[1]?.trim()
    return (
      !!end &&
      !!formData.visit_date &&
      new Date(`${formData.visit_date}T${end}:00`) <= currentTime.value
    )
  }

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
    age_months: undefined as number | undefined,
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
      visit_date: [{ required: true, message: '请选择就诊日期', trigger: 'change' }],
      time_period: [
        {
          required: true,
          message: bookingMode.value === 'period' ? '请选择班次' : '请选择预约时间',
          trigger: 'submit'
        }
      ]
    }

    return baseRules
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

  const historyTotalFee = computed(() =>
    visitHistoryList.value.reduce((sum, record) => sum + getVisitRecordFee(record), 0)
  )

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
      historyLoading.value = false
      return
    }

    const patientId = formData.patient_id
    historyLoading.value = true
    try {
      const res: any = await fetchGetPatientVisitRecords(patientId, { scope: 'current' })
      if (patientId !== formData.patient_id) return
      visitHistoryList.value = res?.list || res || []
      if (dialogType.value !== 'view') {
        formData.visit_kind = visitHistoryList.value.length ? '复诊' : '初诊'
      }
    } catch (error) {
      if (patientId !== formData.patient_id) return
      console.error('加载就诊历史失败:', error)
      visitHistoryList.value = []
    } finally {
      if (patientId === formData.patient_id) historyLoading.value = false
    }
  }

  const getAgeFromBirthday = (value: string) => {
    const match = value.match(/^(\d{4})-(\d{2})-(\d{2})/)
    if (!match) return null
    const birth = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
    const today = new Date()
    today.setHours(0, 0, 0, 0)
    if (birth > today || Number.isNaN(birth.getTime())) return null
    const anniversary = (months: number) => {
      const target = new Date(birth.getFullYear(), birth.getMonth() + months, 1)
      const lastDay = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate()
      target.setDate(Math.min(birth.getDate(), lastDay))
      return target
    }
    let months =
      (today.getFullYear() - birth.getFullYear()) * 12 + today.getMonth() - birth.getMonth()
    if (anniversary(months) > today) months--
    return { age: Math.floor(months / 12), age_months: months % 12 }
  }

  const clearPatientBirthday = () => {
    patientProfileForm.birth_date = ''
  }

  const syncPatientAgeFromBirthday = () => {
    const age = getAgeFromBirthday(patientProfileForm.birth_date || '')
    if (age) Object.assign(patientProfileForm, age)
  }

  const resetPatientProfileForm = (patient?: PatientOption | null) => {
    Object.assign(patientProfileForm, {
      name: patient?.name || '',
      gender: patient?.gender ?? 1,
      age: getPatientAge(patient),
      age_months: patient?.age_months ?? undefined,
      phone: patient?.phone || '',
      birth_date: patient?.birth_date || '',
      id_card: patient?.id_card || '',
      insurance_no: patient?.insurance_no || '',
      address: patient?.address || '',
      allergy_history: patient?.allergy_history || '',
      past_history: patient?.past_history || ''
    })
    syncPatientAgeFromBirthday()
  }

  const startCreatePatient = () => {
    sideActiveTab.value = 'profile'
    formData.patient_id = undefined
    patientPanelMode.value = 'create'
    resetPatientProfileForm(null)
  }

  const startEditPatient = () => {
    if (!selectedPatientInfo.value) return
    sideActiveTab.value = 'profile'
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
    if (patientSaving.value) return false
    if (!patientProfileForm.name.trim()) {
      ElMessage.warning('请填写患者姓名')
      return false
    }
    if (patientProfileForm.age == null && patientProfileForm.age_months == null) {
      ElMessage.warning('请填写年龄')
      return false
    }
    if (!patientProfileForm.phone.trim()) {
      ElMessage.warning('请填写手机号')
      return false
    }
    if (!clinicId.value && patientPanelMode.value === 'create') {
      ElMessage.error('当前用户未绑定诊所')
      return false
    }

    patientSaving.value = true
    try {
      const isCreate = patientPanelMode.value === 'create'
      const submitData: any = {
        name: patientProfileForm.name.trim(),
        gender: patientProfileForm.gender,
        age: patientProfileForm.age ?? 0,
        age_months: patientProfileForm.age_months ?? null,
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
        return false
      }

      const savedPatient = res?.patient
      if (!savedPatient?.id) {
        ElMessage.error('患者资料保存失败，请重试')
        return false
      }
      upsertPatient(savedPatient)
      formData.patient_id = savedPatient.id
      patientSearchCache.clear()
      patientPanelMode.value = 'view'
      resetPatientProfileForm(savedPatient || selectedPatientInfo.value)
      ElMessage.success(isCreate ? '患者建档成功并已选中' : '患者资料已更新')
      return true
    } catch (error) {
      console.error('保存患者资料失败:', error)
      return false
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
        params.name = keyword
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
  let slotsRequestSeq = 0

  const loadAvailableSlots = async () => {
    const seq = ++slotsRequestSeq
    if (!formData.doctor_id || !formData.visit_date) {
      slotOptions.value = []
      slotsEmptyReason.value = ''
      slotsLoading.value = false
      return
    }
    slotsLoading.value = true
    hasSchedule.value = true
    slotsEmptyReason.value = ''
    try {
      const res: any = await fetchGetAvailableSlots({
        doctor_id: formData.doctor_id,
        visit_date: formData.visit_date
      })
      if (seq !== slotsRequestSeq) return
      if (directRegistration.value && dialogType.value !== 'view') setDefaultDirectTime()
      if (res?.scheduled && res.slots?.length) {
        hasSchedule.value = true
        slotOptions.value = res.slots || []
        if (!slotOptions.value.length) {
          slotsEmptyReason.value = '该医生当天没有可用时段'
        } else if (slotOptions.value.every((s) => s.remaining <= 0)) {
          slotsEmptyReason.value = '该医生当天号源已全部约满'
        }
      } else {
        hasSchedule.value = false
        slotOptions.value = []
        slotsEmptyReason.value = ''
        if (directRegistration.value && dialogType.value !== 'view') {
          setDefaultDirectTime()
        }
      }
      // 如果当前选中的时段不在可选列表中，清空
      if (
        dialogType.value !== 'view' &&
        !directRegistration.value &&
        formData.time_period &&
        !slotOptions.value.find((s) => s.period === formData.time_period && s.remaining > 0)
      ) {
        formData.time_period = ''
        formData.visit_time = ''
      }
    } catch (error) {
      if (seq !== slotsRequestSeq) return
      console.error('加载号源失败:', error)
      slotOptions.value = []
      slotsEmptyReason.value = '号源加载失败，请重试'
    } finally {
      if (seq === slotsRequestSeq) slotsLoading.value = false
    }
  }

  const handleVisitDateChange = () => {
    formData.time_period = ''
    formData.visit_time = ''
    // 清除时段字段的验证提示，避免切换日期时触发校验影响体验
    formRef.value?.clearValidate('time_period')
    if (directRegistration.value) setDefaultDirectTime()
    loadAvailableSlots()
  }

  const bookingSlotOptions = computed(() => {
    return slotOptions.value.flatMap((slot) => {
      if (bookingMode.value === 'period') {
        return [
          {
            key: slot.period,
            period: slot.period,
            time: '',
            label: `${slot.label} ${slot.time_range}`,
            remaining: slot.remaining
          }
        ]
      }
      const [start, end] = slot.time_range.split('-').map((value) => {
        const [hour, minute] = value.trim().split(':').map(Number)
        return hour * 60 + minute
      })
      if (!Number.isFinite(start) || !Number.isFinite(end) || end <= start) return []
      const options = []
      for (let minute = start; minute < end; minute += bookingInterval.value) {
        const time = `${String(Math.floor(minute / 60)).padStart(2, '0')}:${String(minute % 60).padStart(2, '0')}`
        options.push({
          key: `${slot.period}:${time}`,
          period: slot.period,
          time,
          label: `${slot.label} ${time}`,
          remaining: slot.remaining
        })
      }
      return options
    })
  })

  const selectedBookingSlot = computed({
    get: () =>
      formData.time_period
        ? bookingMode.value === 'period'
          ? formData.time_period
          : `${formData.time_period}:${formData.visit_time}`
        : '',
    set: (key: string) => {
      const slot = bookingSlotOptions.value.find((item) => item.key === key)
      formData.time_period = slot?.period || ''
      formData.visit_time = slot?.time || ''
    }
  })

  let patientNameSearchSeq = 0
  const fetchPatientNameSuggestions = (
    keyword: string,
    callback: (items: Array<PatientOption & { value: string }>) => void
  ) => {
    const seq = ++patientNameSearchSeq
    const name = keyword.trim()
    if (!name) return callback([])
    const cacheKey = normalizeKeyword(name)
    const cached = patientSearchCache.get(cacheKey)
    if (cached) return callback(cached.map((item) => ({ ...item, value: item.name })))
    void fetchGetPatientList({ clinic_id: clinicId.value, size: 20, name })
      .then((response) => {
        const patients: PatientOption[] = (response as any).list || []
        patientSearchCache.set(cacheKey, patients)
        if (seq === patientNameSearchSeq) {
          callback(patients.map((item) => ({ ...item, value: item.name })))
        }
      })
      .catch((error) => {
        if (seq === patientNameSearchSeq) callback([])
        console.error('搜索患者姓名失败:', error)
      })
  }

  const handlePatientNameInput = (name: string | number) => {
    if (patientPanelMode.value !== 'view' || !formData.patient_id) return
    formData.patient_id = undefined
    patientPanelMode.value = 'create'
    resetPatientProfileForm(null)
    patientProfileForm.name = String(name)
  }

  const selectPatientName = (patient: Record<string, any>) => {
    upsertPatient(patient as PatientOption)
    formData.patient_id = patient.id
    patientPanelMode.value = 'view'
    resetPatientProfileForm(patient as PatientOption)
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
    if (!formData.doctor_id) {
      const currentDoctor = [props.defaultDoctorId, Number(currentUserId.value)].find((id) =>
        doctorList.value.some((doctor) => doctor.id === id)
      )
      const doctorId =
        currentDoctor ?? (doctorList.value.length === 1 ? doctorList.value[0].id : undefined)
      if (doctorId) {
        formData.doctor_id = doctorId
      }
    }
    if (formData.doctor_id && !formData.dept_id) {
      formData.dept_id = doctorDeptMap.value[formData.doctor_id]?.[0]
    }
  }

  const preloadCurrentDoctors = () => {
    if (!props.availableDoctors?.length) return
    doctorList.value = props.availableDoctors.map((doctor) => ({ ...doctor }))
    props.availableDoctors.forEach((doctor) => {
      if (doctor.departmentId && !doctorDeptMap.value[doctor.id]?.length) {
        doctorDeptMap.value[doctor.id] = [doctor.departmentId]
      }
    })
  }

  const initFormData = () => {
    const isView = props.type === 'view' && props.registerData
    sideActiveTab.value = 'profile'
    patientPanelMode.value = isView ? 'view' : 'create'
    doctorSearchKeyword.value = ''
    expandedDetails.value = []
    settingsReady.value = false
    hasSchedule.value = true
    occupiesSlot.value = isView ? props.registerData?.occupies_slot !== false : false
    currentTime.value = new Date()
    serviceMode.value = isView
      ? props.registerData?.register_type === 'appointment'
        ? 'appointment'
        : 'register'
      : props.defaultServiceMode || 'register'

    if (isView) {
      Object.assign(formData, {
        patient_id: props.registerData?.patient_id,
        dept_id: props.registerData?.dept_id,
        doctor_id: props.registerData?.doctor_id,
        visit_kind: props.registerData?.visit_kind || '初诊',
        fee: Number(props.registerData?.fee ?? defaultRegistrationFee),
        visit_date: props.registerData?.visit_date || '',
        time_period: props.registerData?.time_period || '',
        visit_time: props.registerData?.visit_time || '',
        remark: props.registerData?.remark || '',
        pre_diagnosis: props.registerData?.pre_diagnosis || ''
      })
      resetPatientProfileForm((props.registerData as any)?.patient || null)
      return
    }

    Object.assign(formData, {
      patient_id: undefined,
      dept_id: undefined,
      doctor_id: undefined,
      visit_kind: '初诊',
      fee: defaultRegistrationFee,
      visit_date:
        props.defaultVisitDate && props.defaultVisitDate >= getTodayDate()
          ? props.defaultVisitDate
          : getTodayDate(),
      time_period: '',
      visit_time: '',
      remark: '',
      pre_diagnosis: ''
    })
    slotOptions.value = []
    slotsEmptyReason.value = ''
    if (directRegistration.value) setDefaultDirectTime()

    resetPatientProfileForm(null)
  }

  watch(
    () => serviceMode.value,
    () => {
      // 切换板块时保留患者、医生和日期，重新选择该板块的号源。
      if (dialogType.value !== 'view') {
        formData.time_period = ''
        formData.visit_time = ''
        if (directRegistration.value) setDefaultDirectTime()
        nextTick(() => formRef.value?.clearValidate())
      }
    }
  )

  watch(
    () => formData.patient_id,
    (patientId) => {
      patientPanelMode.value = patientId || dialogType.value === 'view' ? 'view' : 'create'
      if (patientId) resetPatientProfileForm(selectedPatientInfo.value)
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
      if (dialogType.value !== 'view') {
        formData.time_period = ''
        formData.visit_time = ''
      }
      formRef.value?.clearValidate('time_period')
      loadAvailableSlots()
    }
  )

  watch(
    () => [props.visible, props.type, props.registerData],
    async ([visible]) => {
      if (!visible) return
      const seq = ++dialogOpenSeq
      preloadCurrentDoctors()
      initFormData()
      if (props.type !== 'view') applyCurrentDoctorDefault()
      nextTick(() => formRef.value?.clearValidate())
      try {
        const [, , settings] = await Promise.all([
          loadPatients(),
          loadDepartments(),
          fetchClinicSettings()
        ])
        if (seq !== dialogOpenSeq) return
        if (settings) {
          bookingEnabled.value = settings.registration.booking_enabled
          bookingMode.value = settings.registration.booking_mode
          bookingInterval.value = Number(settings.registration.booking_interval)
          defaultRegistrationFee = Number(settings.registration.registration_fee)
          if (props.type !== 'view') formData.fee = defaultRegistrationFee
          settingsReady.value = true
        }
        await loadAllDoctors()
        if (seq !== dialogOpenSeq) return
        applyCurrentDoctorDefault()
        // 重新打开时默认医生可能未变，仍需恢复初始化时清空的号源。
        await nextTick()
        if (seq !== dialogOpenSeq) return
        await loadAvailableSlots()
      } catch (error) {
        console.error('加载初始化数据失败:', error)
        ElMessage.error('挂号设置加载失败，请关闭弹窗后重试')
      }
      nextTick(() => formRef.value?.clearValidate())
    },
    { immediate: true }
  )

  const handleSubmit = async () => {
    if (!formRef.value || submitting.value || patientSaving.value) return
    if (serviceMode.value === 'appointment' && !bookingEnabled.value) return

    currentTime.value = new Date()
    if (directRegistration.value && isDirectPeriodExpired(formData.time_period)) {
      ElMessage.warning('该就诊时段已结束，请重新选择')
      return
    }
    if (directRegistration.value) syncDirectVisitTime()
    if (!directRegistration.value) {
      const selected = bookingSlotOptions.value.find(
        (slot) => slot.key === selectedBookingSlot.value
      )
      if (selected && isBookingSlotExpired(selected)) {
        ElMessage.warning('该就诊时间已结束，请重新选择')
        return
      }
    }
    await formRef.value.validate(async (valid) => {
      if (!valid) return

      // 具体时间仅在按间隔预约时必选；按班次模式不要求手填时间。
      if (!formData.time_period) {
        ElMessage.warning('请选择时段')
        return
      }
      if ((directRegistration.value || bookingMode.value === 'interval') && !formData.visit_time) {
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
        if (patientPanelMode.value !== 'view' && !(await savePatientProfile())) return
        if (!formData.patient_id) {
          ElMessage.warning('请选择患者或填写患者信息')
          return
        }

        const submitData = {
          patient_id: formData.patient_id,
          dept_id: formData.dept_id || getDoctorDefaultDeptId(doctorId),
          doctor_id: doctorId,
          type: '普通',
          register_type: serviceMode.value,
          visit_kind: formData.visit_kind,
          fee: formData.fee,
          visit_date: formData.visit_date,
          time_period: formData.time_period,
          visit_time: formData.visit_time || null,
          occupies_slot: serviceMode.value === 'appointment' || occupiesSlot.value,
          remark: formData.remark,
          pre_diagnosis: formData.pre_diagnosis
        }
        await fetchAddRegister(submitData)
        ElMessage.success(`${serviceLabel.value}成功`)

        dialogVisible.value = false
        emit('submit', { register_type: serviceMode.value, visit_date: formData.visit_date })
      } catch (error) {
        console.error('提交失败:', error)
      } finally {
        submitting.value = false
      }
    })
  }
</script>

<style scoped lang="scss">
  .register-dialog-toolbar {
    display: flex;
    align-items: center;
    gap: 8px;
    justify-content: space-between;
    height: 32px;
    margin-bottom: 14px;
    flex-shrink: 0;
  }
  .registration-mode-tabs {
    flex-shrink: 0;
  }
  .registration-mode-tabs :deep(.pill-track) {
    background: var(--el-fill-color-light);
  }
  .register-dialog-title {
    flex: 1;
    font-weight: 600;
  }
  .register-dialog-layout {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
  }
  .registration-half {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    height: min(520px, calc(90dvh - 32px));
    padding: 16px;
  }
  .registration-panel-scroll {
    flex: 1;
    min-height: 0;
    min-width: 0;
  }
  .registration-panel-footer {
    display: flex;
    justify-content: flex-end;
    flex-shrink: 0;
    gap: 12px;
    padding-top: 12px;
    margin-top: 12px;
    border-top: 1px solid var(--el-border-color-lighter);
    .el-button + .el-button {
      margin-left: 0;
    }
  }
  .half-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    height: 32px;
    margin-bottom: 14px;
    flex-shrink: 0;
  }
  .half-title {
    font-size: 14px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }
  .side-tabs {
    display: flex;
    align-items: center;
    gap: 16px;
  }
  .side-tab {
    padding: 0;
    border: 0;
    font-size: 14px;
    color: var(--el-text-color-secondary);
    background: transparent;
    cursor: pointer;
  }
  .side-tab.active {
    font-weight: 600;
    color: var(--el-text-color-primary);
  }
  .patient-side-actions {
    display: flex;
    gap: 4px;
    .el-button + .el-button {
      margin-left: 0;
    }
  }
  .registration-half :deep(.el-form-item) {
    margin-bottom: 14px;
  }
  .registration-half :deep(.el-form-item__label) {
    padding-right: 12px;
    white-space: nowrap;
    color: var(--el-text-color-secondary);
  }
  .registration-half :deep(.el-autocomplete),
  .registration-half :deep(.el-input),
  .registration-half :deep(.el-select),
  .registration-half :deep(.el-date-editor.el-input),
  .registration-half :deep(.el-input-number) {
    width: 100%;
    min-width: 0;
  }
  .registration-half :deep(.el-input__wrapper),
  .registration-half :deep(.el-select__wrapper) {
    min-height: 32px;
  }
  .doctor-visit-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 100px;
    gap: 12px;
  }
  .doctor-visit-row .visit-kind-item :deep(.el-form-item__content) {
    margin-left: 0 !important;
  }
  .fee-input {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    color: var(--el-text-color-secondary);
    .el-input-number {
      flex: 1;
    }
  }
  .age-input {
    display: flex;
    align-items: center;
    width: 100%;
    min-width: 0;
    padding-right: 12px;
    border-radius: var(--el-border-radius-base);
    box-shadow: 0 0 0 1px var(--el-border-color) inset;
    background: var(--el-fill-color-blank);
    color: var(--el-text-color-regular);
    transition: box-shadow var(--el-transition-duration-fast);
    &:hover {
      box-shadow: 0 0 0 1px var(--el-border-color-hover) inset;
    }
    &:focus-within {
      box-shadow: 0 0 0 1px var(--el-color-primary) inset;
    }
    .el-input-number {
      flex: 1;
      min-width: 0;
    }
    :deep(.el-input__wrapper) {
      padding-left: 6px;
      padding-right: 6px;
      background: transparent;
      box-shadow: none;
    }
    :deep(.el-input.is-disabled .el-input__wrapper) {
      background: transparent;
      box-shadow: none;
    }
    &:has(.el-input.is-disabled) {
      background: var(--el-disabled-bg-color);
      color: var(--el-disabled-text-color);
      box-shadow: 0 0 0 1px var(--el-disabled-border-color) inset;
    }
  }
  .pre-diagnosis-btn {
    width: 100%;
    height: 36px;
    font-weight: 400;
    color: var(--el-color-primary);
  }
  .specified-time-option {
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .specified-slot-picker {
    margin-top: 8px;
  }
  .slots-hint {
    margin-top: 4px;
    color: var(--el-color-warning);
    font-size: 12px;
    line-height: 18px;
  }
  .slot-remaining {
    float: right;
    margin-left: 16px;
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }
  .patient-option {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    .meta {
      color: var(--el-text-color-secondary);
      font-size: 12px;
    }
  }
  .patient-extra-details {
    --el-collapse-border-color: transparent;
    --el-collapse-header-bg-color: transparent;
    --el-collapse-content-bg-color: transparent;
  }
  .patient-extra-details :deep(.el-collapse-item__header) {
    height: 28px;
    justify-content: flex-end;
    color: var(--el-color-primary);
  }
  .patient-extra-details :deep(.el-collapse-item__title) {
    flex: initial;
  }
  .patient-extra-details :deep(.el-collapse-item__arrow) {
    margin-left: 4px;
    margin-right: 0;
  }
  .patient-extra-details :deep(.el-collapse-item__content) {
    padding-top: 12px;
    padding-bottom: 0;
  }
  .patient-profile-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 4px;
  }
  .visit-history-count {
    margin-bottom: 12px;
    color: var(--el-text-color-regular);
    font-size: 13px;
  }
  .visit-history-card {
    padding: 12px;
    margin-bottom: 10px;
    border: 1px solid var(--el-border-color-light);
    border-radius: 6px;
    background: var(--el-fill-color-extra-light);
  }
  .visit-history-head,
  .visit-history-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-size: 13px;
    color: var(--el-text-color-regular);
  }
  .visit-history-meta {
    margin-top: 6px;
    color: var(--el-text-color-secondary);
  }
  .visit-history-diagnosis {
    margin-top: 8px;
    font-size: 13px;
    line-height: 1.5;
    color: var(--el-text-color-regular);
  }
  .pre-diagnosis-panel {
    border: 1px solid var(--el-border-color-light);
    border-radius: 8px;
    overflow: hidden;
  }
  .pre-diagnosis-row {
    display: grid;
    grid-template-columns: 88px minmax(0, 1fr);
    border-bottom: 1px solid var(--el-border-color-light);
    &:last-child {
      border-bottom: 0;
    }
  }
  .pre-diagnosis-label {
    padding: 8px 10px;
    color: var(--el-text-color-regular);
    background: var(--el-fill-color-extra-light);
    border-right: 1px solid var(--el-border-color-light);
    font-size: 13px;
    line-height: 30px;
    font-weight: 500;
  }
  .pre-diagnosis-content {
    display: flex;
    align-items: stretch;
    min-width: 0;
    padding: 0;
  }
  .pre-diagnosis-content :deep(.el-textarea),
  .pre-diagnosis-content :deep(.el-date-editor) {
    flex: 1;
    width: 100%;
    min-width: 0;
  }
  .pre-diagnosis-content :deep(.el-textarea__inner),
  .pre-diagnosis-content :deep(.el-input__wrapper) {
    border-radius: 0;
    padding: 8px 10px;
    background: transparent;
    box-shadow: none;
  }
  .pre-diagnosis-content :deep(.el-textarea__inner) {
    min-height: 46px !important;
    resize: none;
  }
  .pre-diagnosis-content :deep(.el-input__wrapper) {
    min-height: 46px;
  }
  .pre-diagnosis-content :deep(.el-textarea__inner:hover),
  .pre-diagnosis-content :deep(.el-textarea__inner:focus),
  .pre-diagnosis-content :deep(.el-input__wrapper:hover),
  .pre-diagnosis-content :deep(.el-input__wrapper.is-focus) {
    box-shadow: inset 0 0 0 1px var(--el-color-primary);
  }
  :global(.pre-diagnosis-dialog.el-dialog) {
    max-width: calc(100vw - 32px);
  }
  :global(.register-unified-dialog.el-dialog) {
    display: flex;
    flex-direction: column;
    max-height: calc(100dvh - 32px);
    max-width: calc(100vw - 32px);
    padding: 0;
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
    overflow: hidden;
  }
  @media (max-width: 700px) {
    .register-dialog-layout {
      grid-template-columns: minmax(0, 1fr);
    }
  }
</style>
