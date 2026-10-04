<!-- 患者档案工作台 -->
<script setup lang="ts">
  import { computed, onMounted, ref, watch } from 'vue'
  import { fetchGetPatientList, fetchGetPatientVisitRecords } from '@/api/patient'
  import { fetchGetPatientFeeHistory } from '@/api/finance'
  import PatientDialog from './modules/patient-dialog.vue'

  defineOptions({ name: 'PatientList' })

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
    activeSidebarTab.value === 'history' ? visitHistoryRecords.value.length : sidebarRecords.value.length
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

  const basicRows = computed(() => {
    const patient = selectedPatient.value
    if (!patient) return []
    return [
      ['姓名', patient.name || '-'],
      ['性别', formatGender(patient.gender)],
      ['年龄', formatAge(patient.age)],
      ['出生日期', patient.birth_date || inferBirthDate(patient.id_card) || '-'],
      ['手机号', maskPhone(patient.phone)],
      ['身份证号', maskIdCard(patient.id_card)],
      ['会员等级', formatMemberLabel(patient)],
      ['会员有效期', patient.validUntil],
      ['职业', patient.occupation],
      ['婚姻状况', patient.maritalStatus],
      ['过敏史', patient.allergy_history],
      ['血型', patient.bloodType]
    ]
  })

  const baseInfoRows = computed(() => basicRows.value.slice(0, 6))
  const memberInfoRows = computed(() => {
    const patient = selectedPatient.value
    if (!patient) return []
    return [
      ['会员等级', formatMemberLabel(patient)],
      ['会员有效期', patient.validUntil]
    ]
  })
  const healthInfoRows = computed(() => {
    const patient = selectedPatient.value
    if (!patient) return []
    return [
      ['过敏史', patient.allergy_history],
      ['备注', patient.note]
    ]
  })

  onMounted(() => {
    resetPatientList()
  })

  watch(
    () => [selectedPatient.value?.id, activeSidebarTab.value],
    loadSidebarContent
  )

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
        const res = (await fetchGetPatientFeeHistory(patient.id)) as { list?: Record<string, any>[] }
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
      allergy_history: raw.allergy_history || profile.allergy_history,
      past_history: raw.past_history || profile.note
    }
  }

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
        visitHistoryRecords.value = records.map((record, index) => normalizeVisitHistory(record, index))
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

  function maskIdCard(idCard?: string) {
    if (!idCard) return '-'
    return idCard.replace(/^(.{3}).+(.{4})$/, '$1******$2')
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

      <div
        v-infinite-scroll="loadMorePatients"
        v-loading="loading && visiblePatients.length === 0"
        class="patient-items"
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
    </aside>

    <main class="patient-main" v-if="selectedPatient">
      <div class="content-scroll-frame">
        <section class="profile-card">
          <div class="profile-top">
            <div class="profile-summary">
              <span class="patient-icon large">
                <ArtSvgIcon icon="ri:user-3-line" />
              </span>
              <div class="profile-content">
                <div class="profile-title">
                  <h2>{{ selectedPatient.name }}</h2>
                </div>

                <div class="profile-meta">
                  <span>{{ formatGender(selectedPatient.gender) }}</span>
                  <span>{{ formatAge(selectedPatient.age) }}</span>
                  <span>{{ maskPhone(selectedPatient.phone) }}</span>
                </div>
                <div class="profile-created">建档于 {{ selectedPatient.registeredAt }}</div>
              </div>
            </div>

            <div class="profile-actions" aria-label="患者快捷操作">
              <ElButton type="primary">
                <ArtSvgIcon icon="ri:first-aid-kit-line" />
                新建就诊
              </ElButton>
              <ElButton plain>
                <ArtSvgIcon icon="ri:calendar-check-line" />
                预约管理
              </ElButton>
              <ElButton plain>
                <ArtSvgIcon icon="ri:send-plane-line" />
                发送随访
              </ElButton>
            </div>
          </div>

          <div class="metric-strip art-card-xs">
            <div v-for="metric in profileMetrics" :key="metric.label" class="metric-item">
              <span class="metric-icon" :class="metric.tone">
                <ArtSvgIcon :icon="metric.icon" />
              </span>
              <span class="metric-body">
                <span class="metric-label">{{ metric.label }}</span>
                <span class="metric-value">
                  {{ metric.value }}
                  <span v-if="metric.unit" class="metric-unit">{{ metric.unit }}</span>
                </span>
              </span>
            </div>
          </div>
        </section>

        <section class="detail-board art-card">
          <div class="detail-board-heading">
            <h3>患者信息</h3>
            <span>概览</span>
          </div>

          <div class="detail-content">
            <div class="basic-section">
              <section class="info-block art-card-xs">
                <h3>
                  <ArtSvgIcon icon="ri:heart-pulse-line" />
                  健康信息
                </h3>
                <dl class="info-grid health-grid">
                  <div v-for="row in healthInfoRows" :key="row[0]" class="info-field">
                    <dt>{{ row[0] }}</dt>
                    <dd :class="{ danger: row[0] === '过敏史' && row[1] !== '无' }">{{
                      row[1]
                    }}</dd>
                  </div>
                </dl>
              </section>

              <section class="info-block art-card-xs">
                <h3>
                  <ArtSvgIcon icon="ri:user-search-line" />
                  基础信息
                </h3>
                <dl class="info-grid">
                  <div v-for="row in baseInfoRows" :key="row[0]" class="info-field">
                    <dt>{{ row[0] }}</dt>
                    <dd>{{ row[1] }}</dd>
                  </div>
                </dl>
              </section>

              <section class="info-block art-card-xs">
                <h3>
                  <ArtSvgIcon icon="ri:settings-3-line" />
                  会员信息
                </h3>
                <dl class="info-grid member-grid">
                  <div v-for="row in memberInfoRows" :key="row[0]" class="info-field">
                    <dt>{{ row[0] }}</dt>
                    <dd>{{ row[1] }}</dd>
                  </div>
                </dl>
              </section>
            </div>
          </div>
        </section>
      </div>

      <PatientDialog
        v-model:visible="dialogVisible"
        :type="dialogType"
        :patient-data="currentData"
        @submit="handleDialogSubmit"
      />
    </main>

    <aside
      v-if="selectedPatient"
      v-loading="activeSidebarLoading"
      class="patient-history-sidebar art-card-xs"
      aria-label="患者相关记录"
    >
      <div class="sidebar-tabs" role="tablist" aria-label="患者记录分类">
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
      <div class="history-sidebar-list">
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
            <span>{{ detail.label }}</span>{{ detail.value }}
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
      </div>
    </aside>
  </div>
</template>

<style scoped lang="scss">
  @reference '@styles/core/tailwind.css';

  .patient-workbench {
    --patient-female-color: #db2777;
    --patient-purple-color: #7c3aed;
    --patient-sidebar-width: clamp(260px, 18vw, 300px);

    display: grid;
    grid-template-columns: var(--art-business-sidebar-width) minmax(0, 1fr) var(--patient-sidebar-width);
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
    border: 1px solid var(--art-card-border) !important;
    box-shadow: none !important;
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
    display: flex;
    flex: 0 0 auto;
    flex-wrap: wrap;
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
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 10px;
    min-height: 0;
    padding: 14px;
    overflow-y: auto;
    overscroll-behavior: contain;
    scrollbar-color: rgb(100 116 139 / 28%) transparent;
    scrollbar-width: thin;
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
    overflow-y: auto;
    overscroll-behavior: contain;
    scrollbar-color: rgb(100 116 139 / 28%) transparent;
    scrollbar-width: thin;

    &::-webkit-scrollbar {
      width: 6px;
    }

    &::-webkit-scrollbar-track {
      background: transparent;
    }

    &::-webkit-scrollbar-thumb {
      background-color: rgb(100 116 139 / 24%);
      border-radius: 999px;

      &:hover {
        background-color: rgb(100 116 139 / 38%);
      }
    }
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
    scrollbar-color: rgb(100 116 139 / 28%) transparent;
    scrollbar-width: thin;

    &::-webkit-scrollbar {
      width: 6px;
    }

    &::-webkit-scrollbar-track {
      background: transparent;
    }

    &::-webkit-scrollbar-thumb {
      background-color: rgb(100 116 139 / 24%);
      border-radius: 999px;
    }
  }

  .profile-card {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 16px 20px;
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
  }

  .profile-title {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    margin-bottom: 6px;

    h2 {
      margin: 0;
      font-size: 26px;
      font-weight: 800;
      color: var(--el-text-color-primary);
      letter-spacing: 0;
    }
  }

  .profile-created {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .profile-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 16px;
    margin-bottom: 4px;
    font-size: 14px;
    color: var(--el-text-color-regular);

    span + span {
      position: relative;
    }

    span + span::before {
      position: absolute;
      top: 3px;
      left: -10px;
      width: 1px;
      height: 14px;
      content: '';
      background: var(--el-border-color);
    }
  }

  .metric-strip {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    align-items: center;
    min-width: 0;
    width: 100%;
    min-height: 76px;
    padding: 10px 8px;
  }

  .profile-actions {
    display: flex;
    flex: 0 0 auto;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    justify-content: flex-end;

    .el-button {
      min-width: 0;
      height: 34px;
      padding: 0 12px;
      margin-left: 0;
      font-weight: 600;
      border-radius: 8px;
    }

    :deep(.art-svg-icon) {
      margin-right: 4px;
      font-size: 16px;
    }
  }

  .metric-item {
    display: flex;
    gap: 10px;
    align-items: center;
    min-width: 0;
    padding: 0 18px;

    & + & {
      border-left: 1px solid var(--el-border-color-lighter);
    }
  }

  .metric-icon {
    display: inline-flex;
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
    overflow: hidden;
    font-size: 18px;
    font-weight: 800;
    line-height: 1.2;
    color: var(--el-text-color-primary);
    text-overflow: ellipsis;
    white-space: nowrap;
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
    overflow-y: auto;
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

  .basic-section {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-width: 0;
  }

  .info-block {
    display: flex;
    flex-direction: column;
    min-width: 0;
    padding: 16px 18px;
    border-radius: 8px;

    h3 {
      display: flex;
      gap: 8px;
      align-items: center;
      margin: 0 0 14px;
      font-size: 15px;
      font-weight: 800;
      color: var(--el-text-color-primary);
      letter-spacing: 0;

      :deep(.art-svg-icon) {
        font-size: 17px;
        color: var(--el-color-primary);
      }
    }
  }

  .info-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px 18px;
    margin: 0;

    .info-field {
      min-width: 0;
    }

    dt {
      margin: 0;
      font-size: 12px;
      line-height: 1.4;
      color: var(--el-text-color-secondary);
    }

    dd {
      margin: 5px 0 0;
      font-size: 14px;
      line-height: 1.5;
      color: var(--el-text-color-primary);
      overflow-wrap: anywhere;
    }

    .danger {
      font-weight: 700;
      color: var(--el-color-warning);
    }
  }

  .health-grid {
    grid-template-columns: 1fr;
  }

  .member-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  @media (width <= 1400px) {
    .patient-workbench {
      --patient-sidebar-width: 260px;
    }

    .profile-top {
      flex-wrap: wrap;
    }

    .profile-actions {
      justify-content: flex-start;
    }

    .metric-item {
      padding: 0 14px;
    }
  }

  @media (width <= 1180px) {
    .patient-workbench {
      grid-template-columns: 1fr;
    }

    .patient-workbench {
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

    .metric-strip {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 18px 0;
    }

    .metric-item:nth-child(3) {
      border-left: 0;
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

    .metric-strip {
      grid-template-columns: 1fr;
    }

    .metric-item {
      padding: 0;
      border-left: 0 !important;
    }

    .info-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .health-grid {
      grid-template-columns: 1fr;
    }
  }
</style>
