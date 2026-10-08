<!-- 患者档案工作台 -->
<script setup lang="ts">
  import { computed, onMounted, onActivated, ref, watch } from 'vue'
  import {
    fetchGetPatientList,
    fetchGetPatientVisitRecords,
    fetchUpdatePatient,
    fetchGetPatientDetail
  } from '@/api/patient'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetPatientFeeHistory } from '@/api/finance'
  import PatientDialog from './modules/patient-dialog.vue'
  import PatientProfileDetails from './modules/patient-profile-details.vue'
  import PatientFollowUps from './modules/patient-follow-ups.vue'

  defineOptions({ name: 'PatientList' })

  interface FamilyMember {
    patient_id: number
    relationship: string
    name: string
    phone?: string
  }
  const workspace = useWorkspaceStore()
  const canEditFamily = computed(() =>
    [...workspace.permissions, ...workspace.buttons].includes('PATIENT_EDIT')
  )
  const familyDialogVisible = ref(false)
  const familySaving = ref(false)
  const familySearchLoading = ref(false)
  const familyOptions = ref<RawPatient[]>([])
  const familyForm = ref<{ patientId?: number; relationship: string }>({ relationship: '配偶' })
  const relationshipOptions = ['父亲', '母亲', '配偶', '儿子', '女儿', '兄弟', '姐妹', '其他']
  let familySearchId = 0
  let familyOwnerId: number | undefined

  async function searchFamilyPatients(keyword = '') {
    const requestId = ++familySearchId
    familySearchLoading.value = true
    try {
      const result = await fetchGetPatientList({
        ...(/^\d+$/.test(keyword) ? { phone: keyword } : { name: keyword }),
        size: 30
      })
      if (requestId !== familySearchId) return
      const linked = selectedPatient.value?.family_members || []
      familyOptions.value = (result.list || []).filter(
        (p) => p.id !== familyOwnerId && !linked.some((m) => m.patient_id === p.id)
      ) as RawPatient[]
    } catch {
      if (requestId === familySearchId) familyOptions.value = []
    } finally {
      if (requestId === familySearchId) familySearchLoading.value = false
    }
  }
  function openFamilyDialog() {
    familyOwnerId = selectedPatient.value?.id
    familyForm.value = { relationship: '配偶' }
    familyOptions.value = []
    familyDialogVisible.value = true
    searchFamilyPatients()
  }
  async function saveFamilyMembers(patient: PatientView, members: FamilyMember[]) {
    if (familySaving.value) return
    familySaving.value = true
    try {
      const result = (await fetchUpdatePatient(patient.id, {
        family_members: members.map(({ patient_id, relationship }) => ({
          patient_id,
          relationship
        }))
      })) as { patient: RawPatient }
      patient.family_members = result.patient.family_members || []
      familyDialogVisible.value = false
      ElMessage.success('家庭成员已更新')
    } catch {
      // HTTP 层展示错误，保留弹窗与原有成员以便重试。
    } finally {
      familySaving.value = false
    }
  }
  async function addFamilyMember() {
    const patient = patients.value.find((p) => p.id === familyOwnerId)
    const member = familyOptions.value.find((p) => p.id === familyForm.value.patientId)
    if (!patient || !member) return void ElMessage.warning('请选择家庭成员')
    await saveFamilyMembers(patient, [
      ...(patient.family_members || []),
      {
        patient_id: member.id,
        name: member.name,
        phone: member.phone,
        relationship: familyForm.value.relationship
      }
    ])
  }
  async function removeFamilyMember(member: FamilyMember) {
    const patient = selectedPatient.value
    if (!patient || familySaving.value) return
    try {
      await ElMessageBox.confirm(`解除与“${member.name}”的家庭关联？`, '解除关联', {
        type: 'warning'
      })
    } catch {
      return
    }
    await saveFamilyMembers(
      patient,
      (patient.family_members || []).filter((m) => m.patient_id !== member.patient_id)
    )
  }

  type ViewType = 'add' | 'edit' | 'view'
  type GenderValue = string | number | undefined

  interface PatientMetric {
    label: string
    value: string
    unit?: string
    icon: string
    tone: 'blue' | 'green' | 'purple' | 'amber'
  }

  interface VisitTimelineItem {
    date: string
    text: string
  }

  interface VisitHistoryRow {
    id: number | string
    visitDate: string
    visitType: string
    diagnosis: string
    complaint: string
    prescription: string
    doctor: string
    department: string
    fee: number
    status: string
  }

  type SidebarTab = 'history' | 'charge' | 'follow' | 'attach'

  interface SidebarRecord {
    id: number | string
    date: string
    title: string
    status: string
    details: { label: string; value: string }[]
  }

  const sidebarTabs: { key: SidebarTab; label: string }[] = [
    { key: 'history', label: '就诊历史' },
    { key: 'charge', label: '收费记录' },
    { key: 'follow', label: '随访计划' },
    { key: 'attach', label: '附件资料' }
  ]

  type RawPatient = Omit<Api.Patient.PatientItem, 'gender'> & {
    gender?: GenderValue
    health_tags?: string[]
    family_members?: FamilyMember[]
    birth_date?: string
    allergy_history?: string
    past_history?: string
    member_no?: string
    doctor?: string
  }

  interface PatientView extends RawPatient {
    memberLevel: string
    memberTone: 'member' | 'normal'
    focusText: string
    doctor: string
    registeredAt: string
    source: string
    tags: string[]
    totalVisits: number
    totalSpend: number
    lastVisitDate: string
    points: number
    allergy_history: string
    bloodType: string
    occupation: string
    maritalStatus: string
    validUntil: string
    note: string
    timeline: VisitTimelineItem[]
  }

  const mockProfiles: Array<
    Omit<
      PatientView,
      | 'id'
      | 'name'
      | 'gender'
      | 'age'
      | 'phone'
      | 'id_card'
      | 'address'
      | 'created_at'
      | 'updated_at'
    >
  > = [
    {
      memberLevel: '会员',
      memberTone: 'member',
      focusText: '重点关注',
      doctor: '李医生',
      registeredAt: '2024-01-15',
      source: '老客推荐',
      tags: ['高血压', '慢病管理', '需复诊', '过敏史：青霉素过敏'],
      totalVisits: 12,
      totalSpend: 26800,
      lastVisitDate: '2026-06-08',
      points: 1380,
      allergy_history: '青霉素过敏',
      bloodType: 'A型',
      occupation: '公司职员',
      maritalStatus: '已婚',
      validUntil: '2026-12-31',
      note: '血压波动较大，建议每月随访一次。',
      timeline: [
        { date: '2026-05-10', text: '新增过敏史：青霉素过敏' },
        { date: '2026-05-22', text: '电话随访，反馈血压偏高' },
        { date: '2026-06-08', text: '完成复诊，就诊状态良好' }
      ]
    },
    {
      memberLevel: '普通',
      memberTone: 'normal',
      focusText: '定期随访',
      doctor: '王医生',
      registeredAt: '2024-03-02',
      source: '线上预约',
      tags: ['胃炎复诊', '饮食管理'],
      totalVisits: 7,
      totalSpend: 6420,
      lastVisitDate: '2026-06-02',
      points: 420,
      allergy_history: '无',
      bloodType: 'O型',
      occupation: '教师',
      maritalStatus: '未婚',
      validUntil: '2026-09-30',
      note: '近期胃部不适改善，继续观察饮食和睡眠。',
      timeline: [
        { date: '2026-04-18', text: '完成幽门螺杆菌复查' },
        { date: '2026-05-09', text: '电话随访，症状减轻' },
        { date: '2026-06-02', text: '复诊，调整用药剂量' }
      ]
    },
    {
      memberLevel: '会员',
      memberTone: 'member',
      focusText: '用药复核',
      doctor: '赵医生',
      registeredAt: '2023-11-20',
      source: '社区活动',
      tags: ['糖尿病', '用药复核', '重点关注'],
      totalVisits: 18,
      totalSpend: 31560,
      lastVisitDate: '2026-06-10',
      points: 2260,
      allergy_history: '磺胺类药物过敏',
      bloodType: 'B型',
      occupation: '个体经营',
      maritalStatus: '已婚',
      validUntil: '2027-03-31',
      note: '血糖控制不稳定，处方前需核对近期检验结果。',
      timeline: [
        { date: '2026-05-13', text: '空腹血糖偏高，加入随访计划' },
        { date: '2026-05-30', text: '完成用药电话回访' },
        { date: '2026-06-10', text: '复查检验，等待医生复核' }
      ]
    }
  ]

  const mockPatients: PatientView[] = [
    createPatient(
      {
        id: 1001,
        name: '小耿',
        gender: 1,
        age: 26,
        phone: '18312343124',
        id_card: '320102200001011234',
        address: '上海市浦东新区世纪大道 88 号',
        created_at: '2026-02-10 10:12:00',
        updated_at: '2026-06-08 09:30:00'
      },
      0
    ),
    createPatient(
      {
        id: 1002,
        name: '李娜',
        gender: 2,
        age: 29,
        phone: '13688667712',
        id_card: '320102199701021102',
        address: '上海市徐汇区漕溪北路 18 号',
        created_at: '2024-03-02 08:40:00',
        updated_at: '2026-06-02 11:15:00'
      },
      1
    ),
    createPatient(
      {
        id: 1003,
        name: '王强',
        gender: 1,
        age: 48,
        phone: '13955558910',
        id_card: '320102197802031230',
        address: '上海市静安区南京西路 66 号',
        created_at: '2023-11-20 14:22:00',
        updated_at: '2026-06-10 15:45:00'
      },
      2
    ),
    createPatient(
      {
        id: 1004,
        name: '赵敏',
        gender: 2,
        age: 33,
        phone: '13745673321',
        id_card: '320102199305061225',
        address: '上海市长宁区虹桥路 118 号',
        created_at: '2024-05-11 13:20:00',
        updated_at: '2026-05-28 10:05:00'
      },
      1
    ),
    createPatient(
      {
        id: 1005,
        name: '陈浩',
        gender: 1,
        age: 27,
        phone: '13512346678',
        id_card: '320102199905181290',
        address: '上海市杨浦区国定路 9 号',
        created_at: '2025-01-07 16:05:00',
        updated_at: '2026-05-21 08:38:00'
      },
      1
    ),
    createPatient(
      {
        id: 1006,
        name: '周婷',
        gender: 2,
        age: 41,
        phone: '15866668801',
        id_card: '320102198505031236',
        address: '上海市黄浦区人民大道 100 号',
        created_at: '2024-09-18 09:50:00',
        updated_at: '2026-06-06 14:15:00'
      },
      0
    )
  ]

  const loading = ref(false)
  const searchKeyword = ref('')
  const activePatientId = ref<number>()
  const patients = ref<PatientView[]>([])
  const patientPage = ref(1)
  const patientTotal = ref(0)
  const patientFinished = ref(false)
  const usingMockData = ref(false)
  const visitHistoryLoading = ref(false)
  const visitHistoryError = ref(false)
  const visitHistoryRecords = ref<VisitHistoryRow[]>([])
  let visitHistoryRequestId = 0
  const activeSidebarTab = ref<SidebarTab>('history')
  const sidebarRecords = ref<SidebarRecord[]>([])
  const sidebarLoading = ref(false)
  const sidebarError = ref(false)
  let sidebarRequestId = 0
  const dialogType = ref<ViewType>('add')
  const dialogVisible = ref(false)
  const currentData = ref<Record<string, any>>({})

  const patientPageSize = 12
  const visiblePatients = computed(() => patients.value)

  const selectedPatient = computed(() => {
    return (
      patients.value.find((patient) => patient.id === activePatientId.value) ||
      visiblePatients.value[0] ||
      patients.value[0]
    )
  })

  const activeSidebarLabel = computed(
    () => sidebarTabs.find((tab) => tab.key === activeSidebarTab.value)?.label || '就诊历史'
  )
  const activeSidebarLoading = computed(() =>
    activeSidebarTab.value === 'history' ? visitHistoryLoading.value : sidebarLoading.value
  )
  const activeSidebarError = computed(() =>
    activeSidebarTab.value === 'history' ? visitHistoryError.value : sidebarError.value
  )
  const activeSidebarCount = computed(() =>
    activeSidebarTab.value === 'history'
      ? visitHistoryRecords.value.length
      : sidebarRecords.value.length
  )

  const profileMetrics = computed<PatientMetric[]>(() => {
    const patient = selectedPatient.value
    if (!patient) return []
    return [
      {
        label: '累计就诊',
        value: String(patient.totalVisits),
        unit: '次',
        icon: 'ri:clipboard-fill',
        tone: 'blue'
      },
      {
        label: '累计消费',
        value: formatMoney(patient.totalSpend),
        icon: 'ri:wallet-3-fill',
        tone: 'green'
      },
      {
        label: '最近到诊',
        value: patient.lastVisitDate,
        icon: 'ri:calendar-event-fill',
        tone: 'purple'
      },
      {
        label: '会员积分',
        value: formatNumber(patient.points),
        unit: '分',
        icon: 'ri:star-smile-fill',
        tone: 'amber'
      }
    ]
  })

  const memberInfoRows = computed(() => {
    const patient = selectedPatient.value
    if (!patient) return []
    return [
      { label: '会员等级', value: formatMemberLabel(patient) },
      { label: '会员有效期', value: patient.validUntil }
    ]
  })
  const healthInfoRows = computed(() => {
    const patient = selectedPatient.value
    if (!patient) return []
    return [
      { label: '既往史', value: patient.past_history || '未记录' },
      {
        label: '过敏史',
        value: patient.allergy_history || '未记录',
        alert: patient.tags.includes('过敏史')
      }
    ]
  })

  const profileInfoRows = computed(() => {
    const patient = selectedPatient.value
    if (!patient) return []
    return [
      { label: '出生日期', value: patient.birth_date || '未记录' },
      { label: '建档日期', value: patient.registeredAt },
      { label: '证件号码', value: patient.id_card || '未记录' },
      { label: '档案号', value: String(patient.id) },
      ...memberInfoRows.value,
      { label: '家庭住址', value: patient.address || '未记录', wide: true },
      ...healthInfoRows.value.map((row) => ({ ...row, wide: true }))
    ].map((row) => ({ wide: false, alert: false, ...row }))
  })

  function editSelectedPatient() {
    if (!selectedPatient.value) return
    currentData.value = { ...selectedPatient.value }
    dialogType.value = 'edit'
    dialogVisible.value = true
  }

  onMounted(() => {
    resetPatientList()
  })

  watch(() => [selectedPatient.value?.id, activeSidebarTab.value], loadSidebarContent)

  function loadSidebarContent() {
    if (activeSidebarTab.value === 'history') {
      loadVisitHistory()
    } else {
      loadSidebarRecords()
    }
  }

  async function loadSidebarRecords() {
    const patient = selectedPatient.value
    const tab = activeSidebarTab.value
    const requestId = ++sidebarRequestId
    sidebarRecords.value = []
    sidebarError.value = false
    if (!patient || tab === 'follow' || tab === 'attach') {
      sidebarLoading.value = false
      return
    }

    sidebarLoading.value = true
    if (usingMockData.value) {
      sidebarLoading.value = false
      return
    }

    try {
      if (tab === 'charge') {
        const res = (await fetchGetPatientFeeHistory(patient.id)) as {
          list?: Record<string, any>[]
        }
        if (requestId === sidebarRequestId) {
          sidebarRecords.value = (res.list || []).map((item, index) => ({
            id: item.id || `charge-${index}`,
            date: formatDateTime(item.created_at),
            title: item.type || '收费项目',
            status: item.status_text || '未知状态',
            details: [
              { label: '金额', value: formatMoney(Number(item.actual_amount || 0)) },
              {
                label: '明细',
                value: (item.detail_items || []).map((detail: any) => detail.name).join('、') || '-'
              }
            ]
          }))
        }
      }
    } catch {
      if (requestId === sidebarRequestId) sidebarError.value = true
    } finally {
      if (requestId === sidebarRequestId) sidebarLoading.value = false
    }
  }

  async function loadPatients(reset = false) {
    if (loading.value || (!reset && patientFinished.value)) return

    if (reset) {
      patientPage.value = 1
      patientTotal.value = 0
      patientFinished.value = false
      patients.value = []
    }

    loading.value = true
    try {
      const res = (await fetchGetPatientList({
        ...buildPatientSearchParams(),
        page: patientPage.value,
        size: patientPageSize
      })) as { list?: RawPatient[]; total?: number }
      const list = res.list || []
      const startIndex = patients.value.length
      const mappedList = list.map((item, index) => createPatient(item, startIndex + index))

      patients.value = reset ? mappedList : [...patients.value, ...mappedList]
      patientTotal.value = Number(res.total || patients.value.length)
      usingMockData.value = false
      patientFinished.value =
        list.length < patientPageSize || patients.value.length >= patientTotal.value

      if (!patientFinished.value) {
        patientPage.value += 1
      }
    } catch {
      loadMockPatientPage()
    } finally {
      if (!patients.value.some((patient) => patient.id === activePatientId.value)) {
        activePatientId.value = patients.value[0]?.id
      }
      loading.value = false
    }
  }

  function resetPatientList() {
    loadPatients(true)
  }

  function loadMorePatients() {
    loadPatients(false)
  }

  function buildPatientSearchParams() {
    const keyword = searchKeyword.value.trim()
    if (!keyword) return {}
    if (/^\d{15,18}$/.test(keyword)) return { id_card: keyword }
    if (/^\d+$/.test(keyword)) return { phone: keyword }
    return { name: keyword }
  }

  function loadMockPatientPage() {
    const list = getMockPatientPool().filter((patient) => {
      const keyword = searchKeyword.value.trim()
      if (!keyword) return true
      return [patient.name, patient.phone, patient.id_card]
        .filter(Boolean)
        .some((value) => String(value).includes(keyword))
    })
    const start = (patientPage.value - 1) * patientPageSize
    const pageList = list.slice(start, start + patientPageSize)

    patients.value = patientPage.value === 1 ? pageList : [...patients.value, ...pageList]
    patientTotal.value = list.length
    usingMockData.value = true
    patientFinished.value = patients.value.length >= list.length

    if (!patientFinished.value) {
      patientPage.value += 1
    }
  }

  function getMockPatientPool() {
    return Array.from({ length: 30 }, (_, index) => {
      const base = mockPatients[index % mockPatients.length]
      const group = Math.floor(index / mockPatients.length)
      if (group === 0) return base

      return createPatient(
        {
          ...base,
          id: base.id + group * 100,
          name: `${base.name}${group + 1}`,
          phone: base.phone?.replace(/\d{2}$/, String(20 + index).slice(-2))
        },
        index
      )
    })
  }

  function createPatient(raw: RawPatient, index: number): PatientView {
    const profile = mockProfiles[index % mockProfiles.length]
    const createdDate = raw.created_at?.slice(0, 10) || profile.registeredAt
    return {
      ...raw,
      ...profile,
      id: raw.id,
      name: raw.name,
      gender: raw.gender,
      age: raw.age,
      phone: raw.phone,
      id_card: raw.id_card,
      address: raw.address,
      birth_date: raw.birth_date || inferBirthDate(raw.id_card),
      created_at: raw.created_at || `${createdDate} 00:00:00`,
      updated_at: raw.updated_at || raw.created_at || `${createdDate} 00:00:00`,
      member_no:
        raw.member_no ||
        `M${createdDate.replaceAll('-', '').slice(0, 6)}${String(raw.id).padStart(3, '0')}`,
      registeredAt: createdDate,
      doctor: raw.doctor || profile.doctor,
      tags: raw.health_tags || [],
      allergy_history: raw.allergy_history || '',
      past_history: raw.past_history || ''
    }
  }

  async function refreshSelectedHealth() {
    const patient = selectedPatient.value
    if (!patient || usingMockData.value) return
    try {
      const result = (await fetchGetPatientDetail(patient.id)) as { patient: RawPatient }
      if (selectedPatient.value?.id !== patient.id) return
      patient.past_history = result.patient.past_history || ''
      patient.allergy_history = result.patient.allergy_history || ''
      patient.tags = result.patient.health_tags || []
    } catch {
      /* HTTP 层负责展示读取失败。 */
    }
  }
  watch(() => selectedPatient.value?.id, refreshSelectedHealth)
  onActivated(refreshSelectedHealth)

  function selectPatient(patient: PatientView) {
    activePatientId.value = patient.id
  }

  function handleSearch() {
    resetPatientList()
  }

  function handleDialogSubmit() {
    dialogVisible.value = false
    currentData.value = {}
    resetPatientList()
  }

  async function loadVisitHistory() {
    const patient = selectedPatient.value
    const requestId = ++visitHistoryRequestId
    if (!patient) {
      visitHistoryRecords.value = []
      visitHistoryLoading.value = false
      visitHistoryError.value = false
      return
    }

    visitHistoryRecords.value = []
    visitHistoryError.value = false
    visitHistoryLoading.value = true
    if (usingMockData.value) {
      visitHistoryRecords.value = createMockVisitHistory(patient)
      visitHistoryLoading.value = false
      return
    }

    try {
      const res = (await fetchGetPatientVisitRecords(patient.id, { scope: 'current' })) as {
        list?: any[]
      }
      const records = Array.isArray(res?.list) ? res.list : Array.isArray(res) ? res : []
      if (requestId === visitHistoryRequestId) {
        visitHistoryRecords.value = records.map((record, index) =>
          normalizeVisitHistory(record, index)
        )
      }
    } catch {
      if (requestId === visitHistoryRequestId) {
        visitHistoryError.value = true
      }
    } finally {
      if (requestId === visitHistoryRequestId) visitHistoryLoading.value = false
    }
  }

  function normalizeVisitHistory(record: any, index: number): VisitHistoryRow {
    const diagnoses = record.diagnosis_orders || []
    const prescriptions = record.prescription_orders || []
    const firstPrescription = prescriptions[0] || {}
    const drugItems = firstPrescription.drug_items || []
    const prescriptionText = drugItems.length
      ? drugItems
          .map((item: any) => {
            const name = item.drug?.name || item.drug_name || '药品'
            const quantity = item.quantity ? `${item.quantity}${item.unit || ''}` : ''
            return `${name}${quantity ? ` ${quantity}` : ''}`
          })
          .join('、')
      : firstPrescription.order_no
        ? `处方单 ${firstPrescription.order_no}`
        : '暂无处方'

    return {
      id: record.id || `history-${index}`,
      visitDate: formatDateTime(record.created_at || record.visit_time || record.register_time),
      visitType: record.register_type || record.visit_type || '门诊',
      diagnosis:
        record.diagnosis ||
        diagnoses[0]?.conclusion ||
        diagnoses[0]?.diagnosis_name ||
        diagnoses[0]?.name ||
        '暂无诊断',
      complaint: record.chief_complaint || record.complaint || '暂无主诉',
      prescription: prescriptionText,
      doctor: record.doctor?.real_name || record.doctor?.name || '未知医生',
      department: record.department?.name || record.department?.department_name || '未知科室',
      fee: Number(record.register_fee || record.fee || firstPrescription.amount || 0),
      status: getVisitStatusText(record.status)
    }
  }

  function createMockVisitHistory(patient: PatientView): VisitHistoryRow[] {
    return patient.timeline.map((item, index) => ({
      id: `${patient.id}-${index}`,
      visitDate: `${item.date} ${index === 0 ? '09:30' : index === 1 ? '14:20' : '10:10'}`,
      visitType: '门诊',
      diagnosis:
        index === 0 ? patient.tags[0] || '常规复诊' : index === 1 ? '随访复查' : '复诊调整',
      complaint: item.text,
      prescription:
        index === 0
          ? '基础用药方案复核'
          : index === 1
            ? '电话随访，暂未开具处方'
            : '根据症状调整用药剂量',
      doctor: patient.doctor,
      department: '全科门诊',
      fee: index === 1 ? 0 : 35,
      status: index === patient.timeline.length - 1 ? '已完成' : '已归档'
    }))
  }

  function getVisitStatusText(status?: number | string) {
    const statusMap: Record<string, string> = {
      '1': '就诊中',
      '2': '已完成',
      '3': '已归档',
      '4': '已取消',
      '5': '待检查'
    }
    return statusMap[String(status || '2')] || '已完成'
  }

  function formatDateTime(value?: string) {
    if (!value) return '-'
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return String(value).slice(0, 16)

    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    const hours = String(date.getHours()).padStart(2, '0')
    const minutes = String(date.getMinutes()).padStart(2, '0')
    return `${year}-${month}-${day} ${hours}:${minutes}`
  }

  function formatMemberLabel(patient: PatientView) {
    return isMember(patient) ? '会员' : '普通'
  }

  function isMember(patient: PatientView) {
    return patient.memberTone === 'member'
  }

  function formatGender(value: GenderValue) {
    if (value === 1 || value === '1' || value === '男') return '男'
    if (value === 2 || value === '2' || value === '女') return '女'
    return '未知'
  }

  function isFemaleGender(value: GenderValue) {
    return formatGender(value) === '女'
  }

  function formatAge(age?: number) {
    return age ? `${age}岁` : '-'
  }

  function maskPhone(phone?: string) {
    if (!phone) return '-'
    return phone.replace(/^(\d{3})\d{4}(\d+)/, '$1****$2')
  }

  function inferBirthDate(idCard?: string) {
    if (!idCard || idCard.length < 14) return ''
    const value = idCard.slice(6, 14)
    return `${value.slice(0, 4)}-${value.slice(4, 6)}-${value.slice(6, 8)}`
  }

  function formatMoney(value: number) {
    return `￥ ${new Intl.NumberFormat('zh-CN', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    }).format(value)}`
  }

  function formatNumber(value: number) {
    return new Intl.NumberFormat('zh-CN').format(value)
  }
</script>

<template>
  <div class="patient-workbench">
    <aside class="patient-list-container art-card-xs">
      <div class="header-section">
        <div class="header-row">
          <ElInput
            v-model="searchKeyword"
            placeholder="搜索患者姓名/手机号"
            size="default"
            clearable
            class="search-input"
            @clear="handleSearch"
            @keyup.enter="handleSearch"
          >
            <template #prefix>
              <ArtSvgIcon icon="ri:search-line" />
            </template>
          </ElInput>
          <ElButton type="primary" class="quick-btn" @click="handleSearch">搜索</ElButton>
        </div>
      </div>

      <ElScrollbar
        v-loading="loading && visiblePatients.length === 0"
        class="patient-items app-scrollbar"
        view-style="display: block"
      >
        <div
          v-infinite-scroll="loadMorePatients"
          :infinite-scroll-disabled="loading || patientFinished"
          :infinite-scroll-distance="24"
        >
          <ElEmpty
            v-if="visiblePatients.length === 0 && !loading"
            description="暂无患者数据"
            :image-size="60"
          />

          <div
            v-for="patient in visiblePatients"
            :key="patient.id"
            :class="['patient-card', { active: patient.id === selectedPatient?.id }]"
            @click="selectPatient(patient)"
          >
            <div class="patient-icon" :class="{ 'is-female': isFemaleGender(patient.gender) }">
              <ArtSvgIcon icon="ri:user-3-line" />
            </div>
            <div class="card-main">
              <span class="patient-name">{{ patient.name }}</span>
              <span class="patient-subline">
                <span>{{ formatGender(patient.gender) }}</span>
                <span>{{ formatAge(patient.age) }}</span>
                <span class="patient-phone">{{ maskPhone(patient.phone) }}</span>
              </span>
            </div>
          </div>

          <div v-if="visiblePatients.length > 0" class="list-footer">
            <span v-if="loading">加载中...</span>
            <span v-else-if="patientFinished">
              {{ usingMockData ? '演示数据已全部加载' : '没有更多了' }}
            </span>
          </div>
        </div>
      </ElScrollbar>
    </aside>

    <main class="patient-main" v-if="selectedPatient">
      <ElScrollbar
        class="patient-profile-scroll app-scrollbar"
        view-class="patient-profile-sections"
      >
        <section class="profile-card art-card-sm" aria-label="患者详细信息">
          <div class="profile-top">
            <div class="profile-summary">
              <h2>{{ selectedPatient.name }}</h2>
              <ElTag size="small" effect="plain">{{ formatMemberLabel(selectedPatient) }}</ElTag>
              <span>{{ formatGender(selectedPatient.gender) }}</span>
              <span>{{ formatAge(selectedPatient.age) }}</span>
              <span>{{ selectedPatient.phone || '未记录手机号' }}</span>
            </div>
            <ElButton
              v-if="canEditFamily && !usingMockData"
              size="small"
              @click="editSelectedPatient"
            >
              <ArtSvgIcon icon="ri:edit-line" /> 修改
            </ElButton>
          </div>
          <div class="metric-strip">
            <div v-for="metric in profileMetrics" :key="metric.label" class="metric-item">
              <span class="metric-label">{{ metric.label }}</span>
              <span class="metric-value">{{ metric.value }}{{ metric.unit || '' }}</span>
            </div>
          </div>
          <div class="profile-health-tags">
            <span class="metric-label">患者标签</span>
            <ElTag
              v-for="tag in selectedPatient.tags"
              :key="tag"
              size="small"
              :type="tag === '过敏史' ? 'danger' : 'warning'"
              effect="light"
              >{{ tag }}</ElTag
            >
            <span v-if="!selectedPatient.tags.length" class="metric-label">暂无标签</span>
          </div>
          <dl class="profile-info-grid">
            <div
              v-for="row in profileInfoRows"
              :key="row.label"
              :class="['profile-info-field', { wide: row.wide }]"
            >
              <dt>{{ row.label }}</dt>
              <dd :class="{ alert: row.alert }">{{ row.value }}</dd>
            </div>
          </dl>
        </section>
        <PatientProfileDetails
          :family-members="selectedPatient.family_members || []"
          :can-edit-family="canEditFamily && !usingMockData"
          :saving="familySaving"
          @add-member="openFamilyDialog"
          @remove-member="removeFamilyMember"
        />
      </ElScrollbar>
      <ElDialog
        v-model="familyDialogVisible"
        title="添加家庭成员"
        width="460px"
        :close-on-click-modal="!familySaving"
        :close-on-press-escape="!familySaving"
        :show-close="!familySaving"
        @closed="familySearchId++"
      >
        <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
          ><ElForm label-position="top">
            <ElFormItem label="选择患者"
              ><ElSelect
                v-model="familyForm.patientId"
                filterable
                remote
                :remote-method="searchFamilyPatients"
                :loading="familySearchLoading"
                placeholder="搜索姓名或手机号"
                style="width: 100%"
                ><ElOption
                  v-for="option in familyOptions"
                  :key="option.id"
                  :value="option.id"
                  :label="`${option.name} · ${maskPhone(option.phone)}`" /></ElSelect
            ></ElFormItem>
            <ElFormItem label="与当前患者的关系"
              ><ElSelect v-model="familyForm.relationship" style="width: 100%"
                ><ElOption
                  v-for="relationship in relationshipOptions"
                  :key="relationship"
                  :value="relationship"
                  :label="relationship" /></ElSelect
            ></ElFormItem> </ElForm
        ></ElScrollbar>
        <template #footer
          ><ElButton :disabled="familySaving" @click="familyDialogVisible = false">取消</ElButton
          ><ElButton type="primary" :loading="familySaving" @click="addFamilyMember"
            >确认添加</ElButton
          ></template
        >
      </ElDialog>
      <PatientDialog
        v-model:visible="dialogVisible"
        :type="dialogType"
        :patient-data="currentData"
        @submit="handleDialogSubmit"
      />
    </main>

    <aside
      v-if="selectedPatient"
      class="patient-history-sidebar art-card-xs"
      aria-label="患者相关记录"
    >
      <div class="sidebar-tabs app-tab-header" role="tablist" aria-label="患者记录分类">
        <button
          v-for="tab in sidebarTabs"
          :key="tab.key"
          type="button"
          role="tab"
          :aria-selected="activeSidebarTab === tab.key"
          :class="['sidebar-tab', { active: activeSidebarTab === tab.key }]"
          @click="activeSidebarTab = tab.key"
        >
          {{ tab.label }}
        </button>
      </div>
      <PatientFollowUps
        v-if="activeSidebarTab === 'follow'"
        :patient-id="selectedPatient.id"
        :patient-name="selectedPatient.name"
        :can-edit="canEditFamily"
        :demo="usingMockData"
      />
      <ElScrollbar
        v-else
        v-loading="activeSidebarLoading"
        class="history-sidebar-list app-scrollbar"
        view-class="history-sidebar-content"
      >
        <article
          v-for="record in activeSidebarTab === 'history' ? visitHistoryRecords : []"
          :key="record.id"
          class="history-card"
        >
          <div class="history-card-head">
            <time>{{ record.visitDate }}</time>
            <span class="history-status">{{ record.status }}</span>
          </div>
          <div class="history-meta">
            <span>{{ record.visitType }}</span>
            <span>{{ record.doctor }}</span>
          </div>
          <div class="history-diagnosis">{{ record.diagnosis }}</div>
          <div class="history-detail"><span>主诉</span>{{ record.complaint }}</div>
          <div class="history-detail"><span>处方</span>{{ record.prescription }}</div>
          <div class="history-detail"><span>费用</span>{{ formatMoney(record.fee) }}</div>
        </article>
        <article
          v-for="record in activeSidebarTab !== 'history' ? sidebarRecords : []"
          :key="record.id"
          class="history-card"
        >
          <div class="history-card-head">
            <time>{{ record.date }}</time>
            <span class="history-status">{{ record.status }}</span>
          </div>
          <div class="history-diagnosis">{{ record.title }}</div>
          <div v-for="detail in record.details" :key="detail.label" class="history-detail">
            <span>{{ detail.label }}</span
            >{{ detail.value }}
          </div>
        </article>
        <div v-if="!activeSidebarLoading && activeSidebarError" class="history-feedback">
          <ElEmpty :description="`${activeSidebarLabel}加载失败`" :image-size="60" />
          <ElButton type="primary" link @click="loadSidebarContent">重试</ElButton>
        </div>
        <ElEmpty
          v-else-if="!activeSidebarLoading && activeSidebarCount === 0"
          :description="`暂无${activeSidebarLabel}`"
          :image-size="60"
        />
      </ElScrollbar>
    </aside>
  </div>
</template>

<style scoped lang="scss">
  @reference '@styles/core/tailwind.css';

  .patient-workbench {
    --patient-female-color: #db2777;
    --patient-purple-color: #7c3aed;
    --patient-sidebar-width: clamp(320px, 23vw, 380px);

    display: grid;
    grid-template-columns: var(--art-business-sidebar-width) minmax(0, 1fr) var(
        --patient-sidebar-width
      );
    gap: clamp(14px, 1.2vw, 20px);
    height: calc(100vh - var(--app-navigation-size, 60px) - 32px);
    min-height: 560px;
    padding: 0;
    overflow: hidden;
  }

  .patient-list-container,
  .patient-history-sidebar,
  .profile-card,
  .metric-strip,
  .detail-board,
  .info-block {
    border-radius: 8px;
  }

  .patient-list-container {
    position: relative;
    z-index: 2;
    display: flex;
    flex-direction: column;
    width: 100%;
    min-width: 0;
    height: 100%;
    min-height: 0;
    overflow: visible;
    border: 1px solid var(--art-card-border) !important;
    box-shadow: none !important;
  }

  .patient-history-sidebar {
    display: flex;
    flex-direction: column;
    min-width: 0;
    height: 100%;
    min-height: 0;
    padding: 0;
    overflow: hidden;
  }

  .history-sidebar-heading {
    display: flex;
    flex: 0 0 auto;
    align-items: center;
    justify-content: space-between;
    padding: 20px 18px 14px;
    border-bottom: 1px solid var(--el-border-color-lighter);

    h3 {
      margin: 0;
      font-size: 15px;
      font-weight: 800;
      color: var(--el-text-color-primary);
    }

    span {
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  .sidebar-tabs {
    display: grid;
    flex: 0 0 auto;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 2px;
    padding: 8px 10px 0;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }

  .sidebar-tab {
    flex: 0 0 auto;
    min-height: 36px;
    padding: 0 8px;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-regular);
    white-space: nowrap;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-bottom: 2px solid transparent;

    &:hover,
    &.active {
      color: var(--el-color-primary);
    }

    &.active {
      border-bottom-color: var(--el-color-primary);
    }
  }

  .history-sidebar-list {
    flex: 1;
    min-height: 0;
  }

  .history-sidebar-list :deep(.history-sidebar-content) {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 14px;
  }

  :deep(.history-sidebar-list .el-scrollbar__wrap) {
    overscroll-behavior: contain;
  }

  .history-feedback {
    display: flex;
    flex-direction: column;
    align-items: center;
  }

  .header-section {
    position: relative;
    z-index: 2;
    flex: 0 0 auto;
    padding: 16px 18px 12px;
    border-bottom: 0;
  }

  .header-row {
    display: flex;
    gap: 10px;
    align-items: center;
    min-width: 0;
  }

  .search-input {
    flex: 1;
    min-width: 0;

    :deep(.el-input__wrapper) {
      min-height: 38px;
      background-color: var(--el-fill-color-blank);
      border-radius: 7px;
      box-shadow: 0 0 0 1px var(--el-border-color-lighter) inset;
    }

    :deep(.el-input__wrapper.is-focus) {
      background-color: var(--el-fill-color-blank);
    }
  }

  .quick-btn {
    flex: 0 0 auto;
    height: 38px;
    padding: 0 20px;
    border-radius: 7px;
    box-shadow: 0 8px 18px rgb(37 99 235 / 18%);
  }

  .patient-items {
    flex: 1;
    min-height: 0;
    padding: 6px clamp(10px, 1vw, 14px) 0;
    overflow: hidden;
    overscroll-behavior: contain;
  }

  .patient-icon {
    display: flex;
    flex: 0 0 auto;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
    border-radius: 50%;

    &.is-female {
      color: var(--patient-female-color);
      background: color-mix(in srgb, var(--patient-female-color) 14%, var(--el-bg-color));
    }

    &.large {
      width: 82px;
      height: 82px;
      font-size: 38px;
      color: var(--el-color-primary);
      background: linear-gradient(
        145deg,
        var(--el-color-primary-light-9) 0%,
        var(--el-color-primary-light-8) 100%
      );
      box-shadow:
        inset 0 0 0 1px rgb(64 115 255 / 14%),
        0 8px 18px rgb(64 115 255 / 12%);
    }
  }

  .patient-card {
    display: flex;
    gap: 12px;
    align-items: center;
    min-height: 68px;
    padding: 10px clamp(10px, 0.8vw, 12px);
    margin-bottom: 8px;
    color: var(--el-text-color-primary);
    cursor: pointer;
    border-radius: 10px;
    transition:
      color 0.18s ease,
      background-color 0.18s ease;

    &:hover {
      background-color: var(--el-fill-color-light);
    }

    &.active {
      color: var(--el-color-white);
      background: linear-gradient(90deg, var(--el-color-primary), var(--el-color-primary-light-4));

      &:hover {
        background: linear-gradient(
          90deg,
          var(--el-color-primary),
          var(--el-color-primary-light-4)
        );
      }

      .patient-icon {
        color: var(--el-color-primary);
        background: var(--el-color-white);
      }

      .patient-icon.is-female {
        color: var(--patient-female-color);
        background: color-mix(in srgb, var(--patient-female-color) 10%, var(--el-color-white));
      }

      .patient-name,
      .patient-subline {
        color: var(--el-color-white);
      }
    }

    .card-main {
      flex: 1;
      min-width: 0;
    }

    .patient-name {
      display: block;
      overflow: hidden;
      font-size: 14px;
      font-weight: 700;
      line-height: 20px;
      color: inherit;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .patient-subline {
      display: flex;
      align-items: center;
      min-width: 0;
      margin-top: 3px;
      overflow: hidden;
      font-size: 12px;
      line-height: 18px;
      color: var(--el-text-color-secondary);
      white-space: nowrap;

      span {
        flex: 0 0 auto;
      }

      span + span::before {
        margin: 0 6px;
        color: currentcolor;
        content: '·';
        opacity: 0.55;
      }

      .patient-phone {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
      }
    }
  }

  .list-footer {
    padding: 12px 0 16px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    text-align: center;
  }

  .profile-content,
  .metric-body {
    min-width: 0;
  }

  .patient-main {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    overflow: hidden;
  }

  .content-scroll-frame {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 14px;
    min-height: 0;
    padding: 0;
    overflow: hidden;
  }

  .profile-card {
    display: grid;
    grid-template-columns: minmax(180px, 1fr) minmax(0, 2.4fr);
    gap: 24px;
    align-items: center;
    flex-shrink: 0;
    padding: 16px 20px;
    overflow: hidden;
    background: var(--el-bg-color);
  }

  .profile-top {
    display: flex;
    gap: 24px;
    align-items: center;
    justify-content: space-between;
    min-width: 0;
  }

  .profile-summary {
    display: flex;
    gap: 16px;
    align-items: center;
    min-width: 0;

    .patient-icon.large {
      width: 56px;
      height: 56px;
      font-size: 30px;
    }
  }

  .profile-title {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    margin-bottom: 6px;

    h2 {
      margin: 0;
      font-size: 22px;
      font-weight: 800;
      color: var(--el-text-color-primary);
      letter-spacing: 0;
    }
  }

  .profile-created {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .profile-health-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
  }

  .profile-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 12px;
    margin-bottom: 4px;
    font-size: 12px;
    color: var(--el-text-color-regular);

    span + span {
      position: relative;
    }

    span + span::before {
      position: absolute;
      top: 3px;
      left: -8px;
      width: 1px;
      height: 14px;
      content: '';
      background: var(--el-border-color);
    }
  }

  .metric-strip {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
    align-items: center;
    min-width: 0;
    width: 100%;
    min-height: 76px;
    padding: 0;
    background: transparent;
  }

  .metric-item {
    display: flex;
    gap: 6px;
    align-items: center;
    min-width: 0;
    padding: 12px;
    background: var(--el-fill-color-light);
    border-radius: 8px;
  }

  .metric-icon {
    display: none;
    flex: 0 0 auto;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    font-size: 21px;
    border-radius: 50%;

    &.blue {
      color: var(--el-color-primary);
      background: var(--el-color-primary-light-9);
    }

    &.green {
      color: var(--el-color-success);
      background: var(--el-color-success-light-9);
    }

    &.purple {
      color: var(--patient-purple-color);
      background: color-mix(in srgb, var(--patient-purple-color) 14%, var(--el-bg-color));
    }

    &.amber {
      color: var(--el-color-warning);
      background: var(--el-color-warning-light-9);
    }
  }

  .metric-body {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  .metric-label {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .metric-value {
    font-size: clamp(13px, 1vw, 16px);
    font-weight: 700;
    line-height: 1.4;
    color: var(--el-text-color-primary);
    overflow-wrap: anywhere;
  }

  .metric-unit {
    margin-left: 4px;
    font-size: 14px;
    font-weight: 500;
  }

  .detail-board {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
    overflow: hidden;
  }

  .detail-board-heading {
    display: flex;
    flex: 0 0 auto;
    gap: 12px;
    align-items: center;
    padding: 15px 18px;
    border-bottom: 1px solid var(--el-border-color-lighter);

    h3 {
      margin: 0;
      font-size: 16px;
      font-weight: 800;
      color: var(--el-text-color-primary);
    }

    span {
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }
  }

  .detail-content {
    display: grid;
    flex: 1;
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
    align-content: start;
    align-items: start;
    min-height: 0;
    padding: 12px;
    overflow: hidden;
  }

  .history-card {
    flex: 0 0 auto;
    min-width: 0;
    padding: 12px;
    background: var(--el-fill-color-light);
    border-radius: 8px;
  }

  .history-card-head {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    font-size: 13px;
    font-weight: 700;
    color: var(--el-text-color-primary);
  }

  .history-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 12px;
    margin-top: 6px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .history-status {
    font-size: 12px;
    font-weight: 500;
    color: var(--el-color-primary);
  }

  .history-diagnosis {
    margin: 10px 0;
    font-size: 14px;
    font-weight: 700;
    color: var(--el-text-color-primary);
    overflow-wrap: anywhere;
  }

  .history-detail {
    display: flex;
    gap: 6px;
    margin-top: 6px;
    font-size: 12px;
    line-height: 1.5;
    color: var(--el-text-color-regular);
    overflow-wrap: anywhere;

    span {
      flex: 0 0 28px;
      color: var(--el-text-color-secondary);
    }
  }

  @media (width <= 1400px) {
    .patient-workbench {
      --patient-sidebar-width: 320px;
    }

    .profile-top {
      flex-wrap: wrap;
    }
  }

  @media (width <= 1180px) {
    .patient-workbench {
      grid-template-columns: 1fr;
      height: auto;
      overflow: visible;
    }

    .patient-list-container {
      width: 100%;
      height: 330px;
    }

    .patient-history-sidebar {
      height: 330px;
    }

    .patient-main {
      min-height: 720px;
    }
  }

  @media (width <= 720px) {
    .patient-workbench {
      height: auto;
      min-height: auto;
      overflow: visible;
    }

    .patient-list-container {
      height: min(440px, 56vh);
    }

    .patient-history-sidebar {
      height: min(440px, 56vh);
    }

    .header-section {
      padding: 12px 12px 10px;
    }

    .header-row {
      gap: 8px;
    }

    .quick-btn {
      padding: 0 16px;
    }

    .profile-top {
      gap: 14px;
    }

    .profile-title h2 {
      font-size: 24px;
    }

    .patient-icon.large {
      width: 64px;
      height: 64px;
      font-size: 28px;
    }

    .profile-card {
      grid-template-columns: minmax(0, 1fr);
      gap: 16px;
      padding: 16px;
    }

    .metric-strip {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  .patient-profile-scroll {
    flex: 1;
    min-height: 0;
  }
  :deep(.patient-profile-sections) {
    display: block;
    padding-right: 10px;
    padding-bottom: 16px;

    > * + * {
      margin-top: 16px;
    }
  }
  .profile-card {
    display: block;
    padding: 20px;
  }
  .profile-top {
    gap: 12px;
    align-items: flex-start;
  }
  .profile-summary {
    flex-wrap: wrap;
    gap: 8px 14px;
    font-size: 14px;
  }
  .profile-summary h2 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
  }
  .metric-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 24px;
    min-height: 0;
    margin-top: 18px;
    padding-top: 16px;
    border-top: 1px dashed var(--el-border-color-lighter);
  }
  .metric-item {
    padding: 0;
    gap: 8px;
    background: transparent;
  }
  .metric-value {
    font-size: 13px;
    font-weight: 500;
  }
  .profile-health-tags {
    align-items: center;
    margin: 12px 0 16px;
  }
  .profile-info-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px 24px;
    margin: 0;
    padding-top: 18px;
    border-top: 1px dashed var(--el-border-color-lighter);
  }
  .profile-info-field {
    display: grid;
    grid-template-columns: 72px minmax(0, 1fr);
    gap: 8px;
    font-size: 13px;
    line-height: 1.6;
    min-width: 0;
  }
  .profile-info-field.wide {
    grid-column: 1 / -1;
  }
  .profile-info-field dt {
    color: var(--el-text-color-secondary);
  }
  .profile-info-field dd {
    margin: 0;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    color: var(--el-text-color-primary);
  }
  .profile-info-field dd.alert {
    color: var(--el-color-danger);
  }
  @media (width <= 1400px) {
    .profile-info-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  @media (width <= 1180px) {
    .patient-main {
      height: 1000px;
    }
  }
  @media (width <= 720px) {
    .profile-card {
      padding: 16px;
    }
    .profile-info-grid {
      grid-template-columns: minmax(0, 1fr);
    }
  }
</style>
