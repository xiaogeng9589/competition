<!-- 患者档案中心：左-患者列表 / 中-详细资料 / 右-就诊记录 -->
<script setup lang="ts">
  import { ref, computed, onMounted, watch, nextTick } from 'vue'
  import { ElMessage } from 'element-plus'
  import {
    fetchGetPatientList,
    fetchGetPatientVisitRecords,
    fetchGetPatientDetail,
    fetchGetVisitRecordDetail
  } from '@/api/patient'
  import PatientDialog from '@/views/patient/list/modules/patient-dialog.vue'
  import VisitDialog from '@/views/patient/visit/modules/visit-dialog.vue'

  defineOptions({ name: 'PatientCenter' })

  /* ---------- types ---------- */
  interface PatientItem {
    id: number
    name: string
    gender?: number | string
    age?: number
    real_time_age?: number
    birth_date?: string | null
    phone?: string
    id_card?: string
    address?: string
    email?: string
    marital_status?: string
    occupation?: string
    guardian_name?: string
    insurance_no?: string
    allergy_history?: string
    past_history?: string
    archive_no?: string
    ethnicity?: string
    created_at?: string
  }

  interface VisitItem {
    id: number
    visit_time?: string
    created_at?: string
    status?: number
    chief_complaint?: string
    diagnosis?: string
    department?: { name?: string }
    doctor?: { real_name?: string; username?: string; title?: string }
  }

  /* ---------- state ---------- */
  const keyword = ref('')
  const patients = ref<PatientItem[]>([])
  const loadingPatients = ref(false)
  const patientsTotal = ref(0)
  const activeId = ref<number | null>(null)

  const activeDetail = ref<PatientItem | null>(null)
  const loadingDetail = ref(false)

  const visitRecords = ref<VisitItem[]>([])
  const visitsTotal = ref(0)
  const loadingVisits = ref(false)

  const visitFilter = ref<'all' | '30d'>('all')
  const visitFilterOptions = [
    { label: '全部', value: 'all' },
    { label: '近30天', value: '30d' }
  ]

  /* ---------- dialogs ---------- */
  const patientDialogVisible = ref(false)
  const patientDialogType = ref<'add' | 'edit' | 'view'>('view')
  const patientDialogData = ref<Record<string, any>>({})

  const visitDialogVisible = ref(false)
  const visitDialogType = ref<'add' | 'view'>('add')
  const visitDialogData = ref<Record<string, any>>({})

  /* ---------- inline expand ---------- */
  const expandedVisitId = ref<number | null>(null)
  const visitDetailCache = ref<Record<number, any>>({})
  const loadingVisitDetail = ref<Record<number, boolean>>({})

  /* ---------- family members ---------- */
  interface FamilyMember {
    id: number
    name: string
    isSelf?: boolean
  }

  interface FamilyRecord {
    type: string
    time: string
    content: string
  }

  const familyMembers = ref<FamilyMember[]>([])
  const activeFamilyId = ref<number | null>(null)
  const familyRecords = ref<FamilyRecord[]>([])
  const familyTotal = ref(0)
  const familyPage = ref(1)
  const familyPageSize = 10
  const loadingFamilyRecords = ref(false)
  const familyTotalFee = ref('0.00')

  /* ---------- helpers ---------- */
  const phoneMask = (p?: string) =>
    p ? p.replace(/(\d{3})\d{4}(\d{4})/, '$1****$2') : '-'

  const idCardMask = (i?: string) => {
    if (!i) return '-'
    if (i.length < 8) return i
    return i.replace(/^(.{6}).*(.{4})$/, '$1********$2')
  }

  const genderText = (g?: number | string) => {
    const n = Number(g)
    if (n === 1) return '男'
    if (n === 2) return '女'
    return ''
  }

  const initial = (n?: string) => (n ? n.trim().slice(0, 1) : '?')

  const formatDate = (s?: string) => (s ? s.slice(0, 10) : '-')
  const formatDateTime = (s?: string) => (s ? s.slice(0, 16).replace('T', ' ') : '-')

  const visitStatusMap: Record<number, { text: string; type: 'success' | 'warning' | 'info' }> = {
    1: { text: '就诊中', type: 'warning' },
    2: { text: '已完成', type: 'success' }
  }

  /* ---------- API ---------- */
  async function loadPatients() {
    loadingPatients.value = true
    try {
      const res: any = await fetchGetPatientList({
        page: 1,
        size: 50,
        name: keyword.value || undefined,
        phone: keyword.value || undefined
      })
      patients.value = (res?.list ?? []) as PatientItem[]
      patientsTotal.value = res?.total ?? patients.value.length
      if (!activeId.value && patients.value.length) {
        activeId.value = patients.value[0].id
      } else if (activeId.value && !patients.value.find((p) => p.id === activeId.value)) {
        activeId.value = patients.value[0]?.id ?? null
      }
    } catch (e) {
      console.error('[patient-center] loadPatients failed', e)
    } finally {
      loadingPatients.value = false
    }
  }

  async function loadDetail(id: number) {
    loadingDetail.value = true
    try {
      const res: any = await fetchGetPatientDetail(id)
      activeDetail.value = (res?.patient ?? null) as PatientItem | null
    } catch (e) {
      // 回退：使用列表项
      activeDetail.value = patients.value.find((p) => p.id === id) ?? null
      console.warn('[patient-center] loadDetail fallback to list item', e)
    } finally {
      loadingDetail.value = false
    }
  }

  async function loadVisits(id: number) {
    loadingVisits.value = true
    try {
      const res: any = await fetchGetPatientVisitRecords(id)
      visitRecords.value = (res?.list ?? []) as VisitItem[]
      visitsTotal.value = res?.total ?? visitRecords.value.length
    } catch (e) {
      visitRecords.value = []
      visitsTotal.value = 0
      console.error('[patient-center] loadVisits failed', e)
    } finally {
      loadingVisits.value = false
    }
  }

  /* ---------- derived ---------- */
  const activePatient = computed<PatientItem | null>(
    () => activeDetail.value || patients.value.find((p) => p.id === activeId.value) || null
  )

  const ageDisplay = computed(() => {
    const p = activePatient.value
    if (!p) return ''
    const v = p.real_time_age ?? p.age
    return v != null ? `${v}岁` : ''
  })

  const recentVisitDate = computed(() => {
    const v = visitRecords.value[0]
    const t = v?.visit_time || v?.created_at
    return t ? formatDate(t) : '暂无'
  })

  const allergyState = computed(() => {
    const a = (activePatient.value?.allergy_history || '').trim()
    const empty = !a || /^(无|none|否认)/i.test(a)
    return {
      value: empty ? '无过敏史' : '有过敏史',
      type: empty ? 'success' : 'danger'
    } as const
  })

  const insuranceState = computed(() => {
    const i = (activePatient.value?.insurance_no || '').trim()
    return {
      value: i ? '已登记' : '未填写',
      type: i ? 'primary' : 'info'
    } as const
  })

  const basicInfoItems = computed(() => {
    const p = activePatient.value
    if (!p) return []
    return [
      { label: '档案号', value: p.archive_no || '-' },
      { label: '身份证号', value: idCardMask(p.id_card) },
      { label: '出生日期', value: p.birth_date || '-' },
      { label: '婚姻状况', value: p.marital_status || '-' },
      { label: '职业', value: p.occupation || '-' },
      { label: '联系电话', value: phoneMask(p.phone) },
      { label: '邮箱', value: p.email || '-' },
      { label: '紧急联系人', value: p.guardian_name || '-' },
      { label: '民族', value: p.ethnicity || '-' }
    ]
  })

  const filteredVisits = computed(() => {
    if (visitFilter.value === 'all') return visitRecords.value
    const cutoff = Date.now() - 30 * 24 * 60 * 60 * 1000
    return visitRecords.value.filter((v) => {
      const t = new Date(v.visit_time || v.created_at || 0).getTime()
      return t >= cutoff
    })
  })

  /* ---------- watchers ---------- */
  watch(activeId, (id) => {
    expandedVisitId.value = null
    visitDetailCache.value = {}
    loadingVisitDetail.value = {}
    familyRecords.value = []
    familyTotal.value = 0
    familyPage.value = 1
    familyTotalFee.value = '0.00'
    if (!id) {
      activeDetail.value = null
      visitRecords.value = []
      visitsTotal.value = 0
      familyMembers.value = []
      activeFamilyId.value = null
      return
    }
    loadDetail(id)
    loadVisits(id)
  })

  // 当患者详情加载完成后，初始化家庭成员列表（本人）
  watch(activeDetail, (detail) => {
    if (!detail) return
    familyMembers.value = [{ id: detail.id, name: detail.name, isSelf: true }]
    activeFamilyId.value = detail.id
    loadFamilyRecords()
  })

  /* ---------- handlers ---------- */
  function selectPatient(id: number) {
    activeId.value = id
  }

  let searchTimer: number | undefined
  function onSearchInput() {
    if (searchTimer) clearTimeout(searchTimer)
    searchTimer = window.setTimeout(() => loadPatients(), 300)
  }

  function refreshAll() {
    loadPatients()
    if (activeId.value) {
      loadDetail(activeId.value)
      loadVisits(activeId.value)
    }
  }

  function openAddPatient() {
    patientDialogType.value = 'add'
    patientDialogData.value = {}
    nextTick(() => (patientDialogVisible.value = true))
  }

  function openEditPatient() {
    if (!activePatient.value) return
    patientDialogType.value = 'edit'
    patientDialogData.value = { ...activePatient.value }
    nextTick(() => (patientDialogVisible.value = true))
  }

  function handlePatientSubmit() {
    patientDialogVisible.value = false
    refreshAll()
  }

  function openAddVisit() {
    if (!activePatient.value) return
    visitDialogType.value = 'add'
    visitDialogData.value = { patient_id: activePatient.value.id }
    nextTick(() => (visitDialogVisible.value = true))
  }

  async function toggleVisitExpand(row: VisitItem) {
    if (expandedVisitId.value === row.id) {
      expandedVisitId.value = null
      return
    }
    expandedVisitId.value = row.id
    if (visitDetailCache.value[row.id]) return
    loadingVisitDetail.value[row.id] = true
    try {
      const res: any = await fetchGetVisitRecordDetail(row.id)
      // 兼容不同的返回结构：res 直接是数据 / res.data / res.visit_record
      visitDetailCache.value[row.id] = res?.data ?? res ?? row
    } catch (e) {
      console.error('[patient-center] fetchGetVisitRecordDetail failed', e)
      visitDetailCache.value[row.id] = row
    } finally {
      loadingVisitDetail.value[row.id] = false
    }
  }

  function handleVisitSubmit() {
    visitDialogVisible.value = false
    if (activeId.value) loadVisits(activeId.value)
  }

  function selectFamilyMember(m: FamilyMember) {
    activeFamilyId.value = m.id
    familyPage.value = 1
    loadFamilyRecords()
  }

  async function loadFamilyRecords() {
    if (!activeFamilyId.value) return
    loadingFamilyRecords.value = true
    try {
      // 调用就诊记录接口，以就诊记录作为家庭成员的操作记录
      const res: any = await fetchGetPatientVisitRecords(activeFamilyId.value, {
        page: familyPage.value,
        size: familyPageSize
      } as any)
      const list: any[] = res?.list ?? []
      familyTotal.value = res?.total ?? list.length
      familyRecords.value = list.map((v: any) => ({
        type: v.department?.name || '门诊',
        time: (v.visit_time || v.created_at || '').slice(0, 10),
        content: [
          v.doctor?.real_name ? `医生 ${v.doctor.real_name}` : '',
          v.diagnosis ? `/ 费用 ¥${v.fee ?? '-'}` : ''
        ]
          .filter(Boolean)
          .join(' ') || v.diagnosis || '-'
      }))
    } catch (e) {
      familyRecords.value = []
      console.error('[patient-center] loadFamilyRecords failed', e)
    } finally {
      loadingFamilyRecords.value = false
    }
  }

  function handleAddFamilyMember() {
    // 预留：后续可弹窗选择/新增家庭成员
    ElMessage.info('家庭成员管理功能即将上线')
  }

  onMounted(() => {
    loadPatients()
  })
</script>

<template>
  <div class="patient-center art-full-height">
    <ElContainer class="pc-container">
      <!-- ================= 左栏：患者列表 ================= -->
      <ElAside width="300px" class="pc-aside">
        <ElCard shadow="never" class="pc-card list-card">
          <div class="card-head">
            <div class="card-title">
              <ArtSvgIcon icon="ri:contacts-book-line" class="title-icon" />
              <span>患者列表</span>
              <span class="total">{{ patientsTotal }}</span>
            </div>
            <ElTooltip content="新增患者" placement="top">
              <ElButton text circle @click="openAddPatient">
                <ArtSvgIcon icon="ri:user-add-line" />
              </ElButton>
            </ElTooltip>
          </div>

          <div class="list-search">
            <ElInput
              v-model="keyword"
              placeholder="搜索姓名 / 手机号"
              clearable
              @input="onSearchInput"
              @clear="loadPatients"
            >
              <template #prefix>
                <ArtSvgIcon icon="ri:search-line" />
              </template>
            </ElInput>
          </div>

          <div v-loading="loadingPatients" class="list-body">
            <ElEmpty
              v-if="!loadingPatients && !patients.length"
              description="暂无患者"
              :image-size="60"
            />
            <ElScrollbar v-else>
              <div class="patient-items">
                <div
                  v-for="p in patients"
                  :key="p.id"
                  class="patient-item"
                  :class="{ active: p.id === activeId }"
                  @click="selectPatient(p.id)"
                >
                  <div class="patient-icon">
                    <ArtSvgIcon icon="ri:user-line" class="patient-icon-svg" />
                  </div>
                  <div class="patient-main">
                    <span class="patient-name">{{ p.name }}</span>
                  </div>
                  <div class="patient-meta">
                    <span class="patient-age">
                      {{ (p.real_time_age ?? p.age) != null ? `${p.real_time_age ?? p.age}岁` : '' }}
                    </span>
                    <ElTag
                      v-if="genderText(p.gender)"
                      size="small"
                      :type="Number(p.gender) === 1 ? 'primary' : 'danger'"
                      effect="light"
                    >
                      {{ genderText(p.gender) }}
                    </ElTag>
                  </div>
                </div>
                <div v-if="patients.length > 0" class="list-footer">没有更多了</div>
              </div>
            </ElScrollbar>
          </div>
        </ElCard>
      </ElAside>

      <!-- ================= 中栏：详细资料 ================= -->
      <ElMain class="pc-main">
        <ElCard
          v-if="!activePatient"
          shadow="never"
          class="pc-card empty-card"
        >
          <ElEmpty description="请从左侧选择患者" :image-size="120" />
        </ElCard>

        <template v-else>
          <!-- 资料头 -->
          <ElCard shadow="never" class="pc-card profile-header" v-loading="loadingDetail">
            <div class="profile-row">
              <ElAvatar :size="72" class="profile-avatar">
                {{ initial(activePatient.name) }}
              </ElAvatar>
              <div class="profile-info">
                <div class="profile-name-row">
                  <span class="profile-name">{{ activePatient.name }}</span>
                  <ElTag
                    v-if="genderText(activePatient.gender)"
                    size="small"
                    :type="Number(activePatient.gender) === 1 ? 'primary' : 'danger'"
                  >
                    {{ genderText(activePatient.gender) }}
                  </ElTag>
                  <ElTag v-if="ageDisplay" size="small" type="warning">
                    {{ ageDisplay }}
                  </ElTag>
                </div>
                <div class="profile-meta">
                  <span v-if="activePatient.phone">{{ phoneMask(activePatient.phone) }}</span>
                  <span v-if="activePatient.archive_no">
                    档案号：{{ activePatient.archive_no }}
                  </span>
                  <span>ID：{{ activePatient.id }}</span>
                </div>
              </div>
              <div class="profile-actions">
                <ElButton v-auth="'PATIENT_CENTER_EDIT'" @click="openEditPatient">
                  编辑档案
                </ElButton>
                <ElButton type="primary" @click="openAddVisit">新增就诊</ElButton>
              </div>
            </div>

            <div class="status-pills">
              <div class="pill-item">
                <div class="pill-label">最近就诊</div>
                <div class="pill-value">{{ recentVisitDate }}</div>
              </div>
              <div class="pill-item">
                <div class="pill-label">就诊次数</div>
                <div class="pill-value">{{ visitsTotal }} 次</div>
              </div>
              <div class="pill-item">
                <div class="pill-label">过敏史</div>
                <div class="pill-value">
                  <ElTag size="small" :type="allergyState.type" effect="light">
                    {{ allergyState.value }}
                  </ElTag>
                </div>
              </div>
              <div class="pill-item">
                <div class="pill-label">医保号</div>
                <div class="pill-value">
                  <ElTag size="small" :type="insuranceState.type" effect="light">
                    {{ insuranceState.value }}
                  </ElTag>
                </div>
              </div>
            </div>
          </ElCard>

          <!-- 基本信息 -->
          <ElCard shadow="never" class="pc-card section-card">
            <template #header>
              <div class="section-title">基本信息</div>
            </template>
            <ElDescriptions :column="3" border>
              <ElDescriptionsItem
                v-for="(it, i) in basicInfoItems"
                :key="i"
                :label="it.label"
              >
                {{ it.value }}
              </ElDescriptionsItem>
              <ElDescriptionsItem label="地址" :span="3">
                {{ activePatient.address || '-' }}
              </ElDescriptionsItem>
            </ElDescriptions>
          </ElCard>

          <!-- 健康概览 -->
          <ElCard shadow="never" class="pc-card section-card">
            <template #header>
              <div class="section-title">健康概览</div>
            </template>
            <ElRow :gutter="12">
              <ElCol :span="12">
                <div class="health-block health-block--danger">
                  <div class="health-title">过敏史</div>
                  <div class="health-content">
                    {{ (activePatient.allergy_history || '').trim() || '暂无记录' }}
                  </div>
                </div>
              </ElCol>
              <ElCol :span="12">
                <div class="health-block health-block--primary">
                  <div class="health-title">既往史</div>
                  <div class="health-content">
                    {{ (activePatient.past_history || '').trim() || '暂无记录' }}
                  </div>
                </div>
              </ElCol>
            </ElRow>
          </ElCard>

          <!-- 家庭成员 -->
          <ElCard shadow="never" class="pc-card section-card">
            <template #header>
              <div class="family-header">
                <div class="section-title">家庭成员</div>
                <span class="family-total">
                  总消费
                  <span class="family-amount">¥{{ familyTotalFee }}</span>
                </span>
              </div>
            </template>

            <!-- 成员标签行 -->
            <div class="family-tabs app-tab-header">
              <div
                v-for="m in familyMembers"
                :key="m.id"
                class="family-tab"
                :class="{ active: activeFamilyId === m.id }"
                @click="selectFamilyMember(m)"
              >
                {{ m.name }}
                <span v-if="m.isSelf" class="self-badge">本人</span>
              </div>
              <ElTooltip content="添加家庭成员" placement="top">
                <div class="family-tab family-tab--add" @click="handleAddFamilyMember">
                  <ArtSvgIcon icon="ri:add-line" />
                </div>
              </ElTooltip>
            </div>

            <!-- 记录表格 -->
            <ElTable
              :data="familyRecords"
              size="small"
              style="width: 100%"
              v-loading="loadingFamilyRecords"
            >
              <ElTableColumn label="操作" prop="type" width="90" />
              <ElTableColumn label="时间" prop="time" width="120" />
              <ElTableColumn label="内容" prop="content" min-width="160" show-overflow-tooltip />
            </ElTable>

            <div v-if="familyRecords.length > 0" class="family-pagination">
              <ElPagination
                v-model:current-page="familyPage"
                :page-size="familyPageSize"
                :total="familyTotal"
                layout="prev, pager, next, total"
                small
                @current-change="loadFamilyRecords"
              />
            </div>
          </ElCard>
        </template>
      </ElMain>

      <!-- ================= 右栏：就诊记录 ================= -->
      <ElAside width="380px" class="pc-aside">
        <ElCard shadow="never" class="pc-card visit-card">
          <div class="card-head">
            <div class="card-title">
              <ArtSvgIcon icon="ri:stethoscope-line" class="title-icon" />
              <span>就诊记录</span>
              <span class="total">{{ visitsTotal }}</span>
            </div>
            <ElTooltip content="刷新" placement="top">
              <ElButton text circle :loading="loadingVisits" @click="refreshAll">
                <ArtSvgIcon icon="ri:refresh-line" />
              </ElButton>
            </ElTooltip>
          </div>

          <div class="visit-filter">
            <ElSegmented v-model="visitFilter" :options="visitFilterOptions" size="small" />
          </div>

          <div v-loading="loadingVisits" class="visit-body">
            <ElEmpty
              v-if="!loadingVisits && !filteredVisits.length"
              description="暂无就诊记录"
              :image-size="60"
            />
            <ElScrollbar v-else>
              <ElTimeline class="visit-timeline">
                <ElTimelineItem
                  v-for="v in filteredVisits"
                  :key="v.id"
                  :timestamp="formatDateTime(v.visit_time || v.created_at)"
                  placement="top"
                  :type="Number(v.status) === 2 ? 'success' : 'primary'"
                >
                  <div
                    class="visit-item"
                    :class="{ expanded: expandedVisitId === v.id }"
                    @click="toggleVisitExpand(v)"
                  >
                    <div class="visit-item-head">
                      <span class="visit-dept">
                        {{ v.department?.name || '未指定科室' }}
                      </span>
                      <div class="visit-item-head-right">
                        <ElTag
                          v-if="visitStatusMap[Number(v.status)]"
                          size="small"
                          :type="visitStatusMap[Number(v.status)].type"
                        >
                          {{ visitStatusMap[Number(v.status)].text }}
                        </ElTag>
                        <ArtSvgIcon
                          icon="ri:arrow-down-s-line"
                          class="expand-arrow"
                          :class="{ 'is-expanded': expandedVisitId === v.id }"
                        />
                      </div>
                    </div>
                    <div v-if="v.doctor" class="visit-doctor">
                      {{ v.doctor.real_name || v.doctor.username || '-' }}
                      <span v-if="v.doctor.title"> · {{ v.doctor.title }}</span>
                    </div>
                    <div v-if="v.diagnosis" class="visit-row">
                      <span class="visit-label">诊断：</span>
                      <span class="visit-value">{{ v.diagnosis }}</span>
                    </div>

                    <!-- 展开区域 -->
                    <ElCollapseTransition>
                      <div
                        v-show="expandedVisitId === v.id"
                        class="visit-detail"
                        @click.stop
                      >
                        <div v-loading="loadingVisitDetail[v.id]">
                          <template v-if="visitDetailCache[v.id]">
                            <div
                              v-if="visitDetailCache[v.id].complaint || v.chief_complaint"
                              class="detail-row"
                            >
                              <span class="detail-label">主诉</span>
                              <span class="detail-value">
                                {{ visitDetailCache[v.id].complaint || v.chief_complaint }}
                              </span>
                            </div>
                            <div
                              v-if="visitDetailCache[v.id].present_illness"
                              class="detail-row"
                            >
                              <span class="detail-label">现病史</span>
                              <span class="detail-value">
                                {{ visitDetailCache[v.id].present_illness }}
                              </span>
                            </div>
                            <div
                              v-if="visitDetailCache[v.id].treatment"
                              class="detail-row"
                            >
                              <span class="detail-label">治疗方案</span>
                              <span class="detail-value">
                                {{ visitDetailCache[v.id].treatment }}
                              </span>
                            </div>
                            <div
                              v-if="visitDetailCache[v.id].suggestion"
                              class="detail-row"
                            >
                              <span class="detail-label">医嘱建议</span>
                              <span class="detail-value">
                                {{ visitDetailCache[v.id].suggestion }}
                              </span>
                            </div>
                            <div
                              v-if="visitDetailCache[v.id].nursing_record"
                              class="detail-row"
                            >
                              <span class="detail-label">护理记录</span>
                              <span class="detail-value">
                                {{ visitDetailCache[v.id].nursing_record }}
                              </span>
                            </div>

                            <!-- 处方 -->
                            <div
                              v-if="visitDetailCache[v.id].prescription_orders?.length"
                              class="detail-section"
                            >
                              <div class="detail-section-title">处方</div>
                              <div
                                v-for="order in visitDetailCache[v.id].prescription_orders"
                                :key="order.id"
                                class="detail-sub-item"
                              >
                                <div
                                  v-for="drug in order.drug_items || []"
                                  :key="drug.id"
                                  class="detail-drug-line"
                                >
                                  <span class="drug-name">
                                    {{ drug.drug?.name || drug.drug_name || '未知药品' }}
                                  </span>
                                  <span class="drug-qty">
                                    ×{{ drug.quantity || 1 }}
                                  </span>
                                </div>
                              </div>
                            </div>

                            <!-- 检查 -->
                            <div
                              v-if="visitDetailCache[v.id].examination_orders?.length"
                              class="detail-section"
                            >
                              <div class="detail-section-title">检查检验</div>
                              <div class="detail-tags">
                                <ElTag
                                  v-for="exam in visitDetailCache[v.id].examination_orders"
                                  :key="exam.id"
                                  size="small"
                                  type="info"
                                  effect="light"
                                >
                                  {{ exam.name || exam.item_name }}
                                </ElTag>
                              </div>
                            </div>
                          </template>
                          <ElEmpty
                            v-else-if="!loadingVisitDetail[v.id]"
                            description="暂无详情"
                            :image-size="40"
                          />
                        </div>
                      </div>
                    </ElCollapseTransition>
                  </div>
                </ElTimelineItem>
              </ElTimeline>
            </ElScrollbar>
          </div>
        </ElCard>
      </ElAside>
    </ElContainer>

    <!-- 弹窗：患者新增/编辑 -->
    <PatientDialog
      v-model:visible="patientDialogVisible"
      :type="patientDialogType"
      :patient-data="patientDialogData"
      @submit="handlePatientSubmit"
    />

    <!-- 弹窗：就诊新增/详情 -->
    <VisitDialog
      v-model:visible="visitDialogVisible"
      :type="visitDialogType"
      :visit-data="visitDialogData"
      @submit="handleVisitSubmit"
    />
  </div>
</template>

<style scoped lang="scss">
  .patient-center {
    height: 100%;
    overflow: hidden;
    display: flex;
    flex-direction: column;

    .pc-container {
      flex: 1;
      min-height: 0;
      height: 100%;
      gap: 12px;
      padding: 0;
      align-items: stretch;
    }

    // 左右两栏固定填满，内部滚动
    .pc-aside {
      height: 100%;
      overflow: hidden !important; // 覆盖 ElAside 默认 overflow: auto
      padding: 0;
      flex-shrink: 0;
      display: flex;
      flex-direction: column;

      // 卡片直接撑满 aside
      > .pc-card {
        flex: 1;
        min-height: 0;
      }
    }

    // 中间栏：外层滚动，内容超出向下滚
    .pc-main {
      height: 100%;
      padding: 0;
      overflow-y: auto;
      overflow-x: hidden;
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 12px;
      min-width: 0;

      &::-webkit-scrollbar {
        width: 6px;
      }
      &::-webkit-scrollbar-thumb {
        background: var(--el-border-color);
        border-radius: 3px;
      }
      &::-webkit-scrollbar-thumb:hover {
        background: var(--el-border-color-darker);
      }

      :deep(.el-main) {
        padding: 0;
        --el-main-padding: 0;
      }
    }

    .pc-card {
      border-radius: 14px;
      border: 1px solid var(--el-border-color-lighter);
      overflow: hidden;

      :deep(.el-card__header) {
        padding: 12px 16px;
        border-bottom: 1px solid var(--el-border-color-lighter);
      }

      :deep(.el-card__body) {
        padding: 0;
      }
    }

    // ---------- 公共卡片头 ----------
    .card-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 14px;
      border-bottom: 1px solid var(--el-border-color-lighter);

      .card-title {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 16px;
        font-weight: 500;
        color: var(--el-text-color-primary);

        .title-icon {
          font-size: 20px;
          color: var(--el-color-primary);
        }

        .total {
          font-size: 14px;
          font-weight: 400;
          color: var(--el-text-color-secondary);
          padding: 0 7px;
          border-radius: 10px;
          background: var(--el-fill-color-light);
        }
      }
    }

    // ===================== 左栏：患者列表 =====================
    .list-card {
      flex: 1;
      min-height: 0;
      display: flex;
      flex-direction: column;

      :deep(.el-card__body) {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-height: 0;
      }
    }

    .list-search {
      padding: 10px 14px;
      border-bottom: 1px solid var(--el-border-color-lighter);

      :deep(.el-input__wrapper) {
        border-radius: 10px;
      }
    }

    .list-body {
      flex: 1;
      min-height: 0;
      overflow: hidden;
      display: flex;
      flex-direction: column;

      :deep(.el-scrollbar) {
        flex: 1;
      }
    }

    .patient-items {
      padding: 8px 12px;
    }

    .patient-item {
      display: flex;
      align-items: center;
      gap: 12px;
      height: 56px;
      padding: 0 12px;
      margin-bottom: 4px;
      border-radius: 8px;
      cursor: pointer;
      color: var(--el-text-color-primary);
      transition: background-color 0.18s ease, color 0.18s ease;

      &:hover {
        background-color: var(--el-fill-color-light);
      }

      &.active {
        background: linear-gradient(
          90deg,
          var(--el-color-primary),
          var(--el-color-primary-light-4)
        );
        color: #fff;

        .patient-icon {
          background: #fff;
          color: var(--el-color-primary);
        }

        .patient-name,
        .patient-age {
          color: #fff;
        }

        :deep(.el-tag) {
          background: rgba(255, 255, 255, 0.2);
          border-color: transparent;
          color: #fff;
        }
      }

      .patient-icon {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border-radius: 50%;
        background: var(--el-color-primary-light-9);
        color: var(--el-color-primary);
        transition: background 0.18s, color 0.18s;

        .patient-icon-svg {
          font-size: 18px;
        }
      }

      .patient-main {
        flex: 1;
        min-width: 0;

        .patient-name {
          display: block;
          font-size: 15px;
          font-weight: 600;
          line-height: 20px;
          color: inherit;
          overflow: hidden;
          text-overflow: ellipsis;
          white-space: nowrap;
        }
      }

      .patient-meta {
        display: flex;
        flex-shrink: 0;
        align-items: center;
        gap: 6px;
        font-size: 13px;

        .patient-age {
          color: var(--el-text-color-secondary);
          font-weight: 500;
          white-space: nowrap;
        }
      }
    }

    .list-footer {
      text-align: center;
      padding: 12px 0 8px;
      color: var(--el-text-color-placeholder);
      font-size: 13px;
    }

    // ===================== 中栏：详细资料 =====================
    .empty-card {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;

      :deep(.el-card__body) {
        padding: 60px 0;
      }
    }

    .profile-header {
      :deep(.el-card__body) {
        padding: 20px 24px;
      }

      .profile-row {
        display: flex;
        align-items: center;
        gap: 16px;
      }

      .profile-avatar {
        flex-shrink: 0;
        background: var(--el-color-primary-light-7);
        color: var(--el-color-primary);
        font-size: 28px;
        font-weight: 600;
      }

      .profile-info {
        flex: 1;
        min-width: 0;
      }

      .profile-name-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 6px;

        .profile-name {
          font-size: 22px;
          font-weight: 600;
          color: var(--el-text-color-primary);
        }
      }

      .profile-meta {
        display: flex;
        align-items: center;
        gap: 16px;
        font-size: 14px;
        color: var(--el-text-color-secondary);
      }

      .profile-actions {
        display: flex;
        gap: 8px;
      }

      .status-pills {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px dashed var(--el-border-color-lighter);
      }

      .pill-item {
        .pill-label {
          font-size: 14px;
          color: var(--el-text-color-secondary);
          margin-bottom: 4px;
        }

        .pill-value {
          font-size: 16px;
          font-weight: 500;
          color: var(--el-text-color-primary);
        }
      }
    }

    // ---------- 小节卡片 ----------
    .section-card {
      :deep(.el-card__body) {
        padding: 16px;
      }
    }

    .section-title {
      font-size: 16px;
      font-weight: 500;
      color: var(--el-text-color-primary);
    }

    // ---------- 家庭成员 ----------
    .family-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      width: 100%;

      .family-total {
        font-size: 13px;
        color: var(--el-text-color-secondary);

        .family-amount {
          font-weight: 600;
          color: var(--el-color-danger);
          margin-left: 2px;
        }
      }
    }

    .family-tabs {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 14px;

      .family-tab {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 5px 14px;
        border-radius: 20px;
        border: 1px solid var(--el-border-color);
        font-size: 13px;
        color: var(--el-text-color-regular);
        cursor: pointer;
        transition: all 0.15s;
        background: var(--el-bg-color);

        &:hover {
          border-color: var(--el-color-primary);
          color: var(--el-color-primary);
        }

        &.active {
          background: var(--el-color-primary);
          border-color: var(--el-color-primary);
          color: #fff;

          .self-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #fff;
          }
        }

        &--add {
          padding: 5px 10px;
          color: var(--el-text-color-secondary);

          &:hover {
            color: var(--el-color-primary);
            border-color: var(--el-color-primary);
          }
        }

        .self-badge {
          font-size: 11px;
          padding: 0 5px;
          border-radius: 8px;
          background: var(--el-color-primary-light-8);
          color: var(--el-color-primary);
          line-height: 16px;
        }
      }
    }

    .family-pagination {
      display: flex;
      justify-content: flex-end;
      margin-top: 12px;
    }

    .health-block {
      padding: 12px 14px;
      border-radius: 10px;
      border: 1px solid var(--el-border-color-lighter);
      background: var(--el-fill-color-lighter);
      min-height: 88px;

      &--danger {
        border-left: 3px solid var(--el-color-danger);
        .health-title {
          color: var(--el-color-danger);
        }
      }

      &--primary {
        border-left: 3px solid var(--el-color-primary);
        .health-title {
          color: var(--el-color-primary);
        }
      }

      .health-title {
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 6px;
      }

      .health-content {
        font-size: 12px;
        line-height: 1.6;
        color: var(--el-text-color-regular);
        white-space: pre-wrap;
        word-break: break-all;
      }
    }

    // ===================== 右栏：就诊记录 =====================
    .visit-card {
      flex: 1;
      min-height: 0;
      display: flex;
      flex-direction: column;

      :deep(.el-card__body) {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-height: 0;
      }
    }

    .visit-filter {
      padding: 10px 14px;
      border-bottom: 1px solid var(--el-border-color-lighter);

      :deep(.el-segmented) {
        width: 100%;
        --el-segmented-border-radius: 10px;
      }
    }

    .visit-body {
      flex: 1;
      min-height: 0;
      overflow: hidden;
      display: flex;
      flex-direction: column;

      :deep(.el-scrollbar) {
        flex: 1;
      }
    }

    .visit-timeline {
      padding: 16px 14px 0;
    }

    .visit-item {
      padding: 12px 14px;
      border: 1px solid var(--el-border-color-lighter);
      border-radius: 10px;
      cursor: pointer;
      transition: all 0.15s;
      background: var(--el-fill-color-lighter);

      &:hover {
        border-color: var(--el-color-primary);
        background: var(--el-color-primary-light-9);
      }

      &.expanded {
        border-color: var(--el-color-primary);
        background: var(--el-bg-color);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
      }

      .visit-item-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 6px;

        .visit-dept {
          font-size: 15px;
          font-weight: 500;
          color: var(--el-text-color-primary);
        }

        .visit-item-head-right {
          display: flex;
          align-items: center;
          gap: 6px;
        }

        .expand-arrow {
          color: var(--el-text-color-secondary);
          font-size: 18px;
          transition: transform 0.2s ease;

          &.is-expanded {
            transform: rotate(180deg);
            color: var(--el-color-primary);
          }
        }
      }

      .visit-doctor {
        font-size: 14px;
        color: var(--el-text-color-secondary);
        margin-bottom: 4px;
      }

      .visit-row {
        font-size: 14px;
        line-height: 1.5;
        color: var(--el-text-color-regular);

        .visit-label {
          color: var(--el-text-color-secondary);
        }

        .visit-value {
          word-break: break-all;
        }
      }

      // ===== 展开区域 =====
      .visit-detail {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed var(--el-border-color-lighter);
        cursor: default;
        font-size: 14px;
        color: var(--el-text-color-regular);

        .detail-row {
          display: flex;
          gap: 8px;
          line-height: 1.6;
          margin-bottom: 6px;

          .detail-label {
            flex-shrink: 0;
            width: 64px;
            color: var(--el-text-color-secondary);
          }

          .detail-value {
            flex: 1;
            min-width: 0;
            color: var(--el-text-color-primary);
            white-space: pre-wrap;
            word-break: break-all;
          }
        }

        .detail-section {
          margin-top: 10px;

          .detail-section-title {
            font-size: 14px;
            font-weight: 500;
            color: var(--el-text-color-primary);
            margin-bottom: 6px;
          }

          .detail-sub-item {
            padding: 6px 8px;
            margin-bottom: 4px;
            background: var(--el-fill-color-lighter);
            border-radius: 6px;
          }

          .detail-drug-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            line-height: 1.6;

            .drug-name {
              color: var(--el-text-color-primary);
            }

            .drug-qty {
              color: var(--el-text-color-secondary);
            }
          }

          .detail-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
          }
        }
      }
    }
  }
</style>
