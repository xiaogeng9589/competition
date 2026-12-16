<script setup lang="ts">
  import { computed, defineAsyncComponent, onMounted, reactive, ref, watch } from 'vue'
  import { useRoute, useRouter } from 'vue-router'
  import { ElMessage, type UploadRequestOptions, type UploadRawFile } from 'element-plus'
  import { Plus, Edit, Delete, Refresh } from '@element-plus/icons-vue'
  import InventorySettingsPanel from './InventorySettingsPanel.vue'
  import ClinicMiniProgramPreview from './ClinicMiniProgramPreview.vue'
  import UserCenter from '@/views/system/user-center/index.vue'
  import {
    fetchClinicSettings,
    updateClinicDisplaySettings,
    uploadClinicPhoto,
    updatePharmacySettings,
    updateInventorySettings,
    defaultInventorySettings,
    updatePrintingSettings,
    type ClinicPhoto,
    type ClinicProfileSettings,
    type InventorySettings,
    type PrintingSettings
  } from '@/api/clinic-settings'
  import { useWorkspaceStore } from '@/store/modules/workspace'

  defineOptions({ name: 'ClinicSettings' })

  const ClinicOperations = defineAsyncComponent(() => import('./ClinicOperations.vue'))
  const ClinicTeam = defineAsyncComponent(() => import('./ClinicTeam.vue'))
  const AppointmentSettings = defineAsyncComponent(
    () => import('@/views/system/appointment-settings/index.vue')
  )
  const FeeSettings = defineAsyncComponent(() => import('@/views/system/fee-settings/index.vue'))
  const ServiceItems = defineAsyncComponent(() => import('@/views/system/service-items/index.vue'))
  const DepartmentSettings = defineAsyncComponent(
    () => import('@/views/clinic/department/index.vue')
  )
  const RoleSettings = defineAsyncComponent(() => import('@/views/system/role/index.vue'))
  const OperationLog = defineAsyncComponent(() => import('@/views/system/log/index.vue'))
  const CommercialSettings = defineAsyncComponent(
    () => import('@/views/headquarters/commercial/index.vue')
  )

  type Section =
    | 'clinic'
    | 'team'
    | 'operations'
    | 'serviceItems'
    | 'appointment'
    | 'registration'
    | 'pharmacy'
    | 'inventory'
    | 'printing'
    | 'department'
    | 'role'
    | 'log'
    | 'commercial'
    | 'profile'
  const route = useRoute()
  const router = useRouter()
  const workspace = useWorkspaceStore()
  const isOwner = computed(() => workspace.type === 'clinic' && workspace.role?.code === 'DOCTOR_ADMIN')
  const sectionFromRoute = (): Section => {
    if (
      route.path === '/system/appointment-settings' ||
      route.path === '/system/consultation-settings'
    )
      return 'appointment'
    if (route.path === '/system/service-items') return 'serviceItems'
    if (route.path === '/system/fee-settings') return 'registration'
    if (route.path === '/system/inventory-settings') return 'inventory'
    if (route.path === '/system/printing-settings') return 'printing'
    if (route.path === '/system/department-settings') return 'department'
    if (route.path === '/system/role') return 'role'
    if (route.path === '/system/log') return 'log'
    if (route.path === '/system/commercial') return 'commercial'
    const section = route.query.section
    if (isOwner.value && section === 'team') return 'team'
    if (workspace.isClinicManager && section === 'operations') return 'operations'
    return section === 'profile' || section === 'pharmacy' ? section : 'clinic'
  }
  const activeSection = ref<Section>(sectionFromRoute())
  const loading = ref(true)
  const loadError = ref(false)
  const canEdit = ref(false)
  const saving = ref<Section | null>(null)
  const clinic = reactive<ClinicProfileSettings>({
    id: 0,
    clinic_code: null,
    medical_institution_code: null,
    license_image: null,
    clinic_photos: [],
    audit_status: 0,
    audit_user_name: null,
    audit_time: null,
    audit_remark: null,
    name: '',
    address: '',
    phone: '',
    hours: null,
    scope: null
  })
  const rejectionReasons = ref('')
  const inventory = reactive<InventorySettings>(defaultInventorySettings())
  const printing = reactive<PrintingSettings>({
    receipt_title: null,
    receipt_footer: '请妥善保管此凭证',
    receipt_paper: '80mm'
  })

  watch(
    () => [route.path, route.query.section],
    () => {
      if (route.meta.pageKey !== 'clinic-settings') return
      activeSection.value = sectionFromRoute()
    }
  )

  function selectSection(section: Section) {
    const paths: Partial<Record<Section, string>> = {
      appointment: '/system/appointment-settings',
      serviceItems: '/system/service-items',
      registration: '/system/fee-settings',
      inventory: '/system/inventory-settings',
      printing: '/system/printing-settings',
      department: '/system/department-settings',
      role: '/system/role',
      log: '/system/log',
      commercial: '/system/commercial'
    }
    void router.push({
      path: paths[section] || '/system/clinic-settings',
      query: ['team', 'operations', 'profile', 'pharmacy'].includes(section) ? { section } : {}
    })
  }

  const settingsLoaded = ref(false)

  async function loadSettings(force = false) {
    if (settingsLoaded.value && !force) return
    loading.value = true
    loadError.value = false
    try {
      const result = await fetchClinicSettings()
      Object.assign(clinic, result.clinic)
      rejectionReasons.value = result.pharmacy.rejection_reasons.join('\n')
      Object.assign(inventory, result.inventory)
      Object.assign(printing, result.printing)
      canEdit.value = result.can_edit
      settingsLoaded.value = true
    } catch {
      loadError.value = true
    } finally {
      loading.value = false
    }
  }

  function checkAndLoadSettings() {
    const nativeSections: Section[] = ['clinic', 'pharmacy', 'inventory', 'printing']
    if (nativeSections.includes(activeSection.value) && !settingsLoaded.value) {
      void loadSettings()
    }
  }

  onMounted(checkAndLoadSettings)
  watch(() => activeSection.value, checkAndLoadSettings)

  const scopeVisible = ref(false)
  const scopeDraft = ref<string[]>([])
  const scopeOptions = [
    '预防保健科',
    '全科医疗科',
    '内科',
    '外科',
    '妇产科',
    '妇女保健科',
    '儿科',
    '小儿外科',
    '儿童保健科',
    '眼科',
    '耳鼻咽喉科',
    '口腔科',
    '皮肤科',
    '全科',
    '医疗美容科',
    '精神科',
    '传染科',
    '结核病科',
    '地方病科',
    '肿瘤科',
    '急诊医学科',
    '康复医学科',
    '运动医学科',
    '职业病科',
    '临终关怀科',
    '特种医学与军事医学科',
    '麻醉科',
    '疼痛科',
    '重症医学科',
    '医学检验科',
    '病理科',
    '医学影像科',
    '中医科',
    '中西医结合科'
  ]
  const scopeChoices = ref([...scopeOptions])
  const uploadingPhoto = ref(false)
  const openScopeEditor = () => {
    scopeDraft.value = [
      ...new Set(
        (clinic.scope || '')
          .split(/[、，,；;\n]/)
          .map((item) => item.trim())
          .filter(Boolean)
      )
    ]
    scopeChoices.value = [
      ...scopeOptions,
      ...scopeDraft.value.filter((item) => !scopeOptions.includes(item))
    ]
    scopeVisible.value = true
  }
  const applyScope = () => {
    clinic.scope = scopeDraft.value.join('、') || null
    scopeVisible.value = false
  }
  const beforePhotoUpload = (file: UploadRawFile) => {
    if (!['image/jpeg', 'image/png', 'image/bmp', 'image/x-ms-bmp'].includes(file.type)) {
      ElMessage.warning('请上传 JPG、PNG 或 BMP 图片')
      return false
    }
    if (file.size > 10 * 1024 * 1024) {
      ElMessage.warning('图片大小不能超过 10MB')
      return false
    }
    return true
  }
  const uploadPhotoForSlot =
    (targetType: ClinicPhoto['type'], replaceIndex?: number) =>
    async (options: UploadRequestOptions) => {
      const photos = (clinic.clinic_photos ||= [])
      if (replaceIndex === undefined && photos.length >= 6) {
        ElMessage.warning('最多上传 6 张诊所照片')
        return
      }
      uploadingPhoto.value = true
      try {
        const data = new FormData()
        data.append('file', options.file)
        const result = await uploadClinicPhoto(data)
        const nextPhoto: ClinicPhoto = { url: result.url, type: targetType }
        if (replaceIndex !== undefined && photos[replaceIndex]) {
          photos.splice(replaceIndex, 1, nextPhoto)
        } else {
          photos.push(nextPhoto)
        }
        options.onSuccess(result)
      } catch (error) {
        options.onError(error as Parameters<UploadRequestOptions['onError']>[0])
      } finally {
        uploadingPhoto.value = false
      }
    }

  const removePhotoAt = (index: number) => {
    clinic.clinic_photos?.splice(index, 1)
  }

  interface IndexedClinicPhoto extends ClinicPhoto {
    index: number
  }

  const indexedPhotos = computed<IndexedClinicPhoto[]>(() =>
    (clinic.clinic_photos || []).map((photo, index) => ({ ...photo, index }))
  )

  const allPhotoUrls = computed(() => (clinic.clinic_photos || []).map((item) => item.url))
  const frontPhotos = computed(() =>
    indexedPhotos.value.filter((photo) => photo.type === 'front')
  )
  const interiorPhotos = computed(() =>
    indexedPhotos.value.filter((photo) => photo.type === 'interior')
  )
  const otherPhotos = computed(() =>
    indexedPhotos.value.filter((photo) => photo.type === 'other')
  )
  const canAddMorePhotos = computed(() => (clinic.clinic_photos?.length || 0) < 6)
  async function saveClinicDisplay() {
    const photos = clinic.clinic_photos || []
    if (
      photos.length < 3 ||
      photos.length > 6 ||
      !photos.some((photo) => photo.type === 'front') ||
      !photos.some((photo) => photo.type === 'interior')
    ) {
      return ElMessage.warning('请上传 3–6 张诊所照片，至少包含一张门面照片和一张室内照片')
    }
    saving.value = 'clinic'
    try {
      const result = await updateClinicDisplaySettings({
        medical_institution_code: clinic.medical_institution_code?.trim() || null,
        scope: clinic.scope?.trim() || null,
        clinic_photos: photos.map(({ url, type }) => ({ url, type }))
      })
      Object.assign(clinic, result)
      ElMessage.success('诊所设置已保存')
    } finally {
      saving.value = null
    }
  }

  async function savePharmacy() {
    const reasons = [
      ...new Set(
        rejectionReasons.value
          .split(/\r?\n/)
          .map((item) => item.trim())
          .filter(Boolean)
      )
    ]
    if (!reasons.length || reasons.length > 8 || reasons.some((item) => item.length > 40)) {
      ElMessage.warning('请填写 1 至 8 条退回原因，每条不超过 40 字')
      return
    }
    saving.value = 'pharmacy'
    try {
      const result = await updatePharmacySettings({ rejection_reasons: reasons })
      rejectionReasons.value = result.rejection_reasons.join('\n')
      ElMessage.success('药房设置已保存')
    } catch {
      // 请求层展示服务端错误。
    } finally {
      saving.value = null
    }
  }

  async function saveInventory() {
    if (
      !Number.isInteger(inventory.expiry_warning_days) ||
      inventory.expiry_warning_days < 1 ||
      inventory.expiry_warning_days > 365
    ) {
      ElMessage.warning('效期预警天数须为 1 至 365 天')
      return
    }
    saving.value = 'inventory'
    try {
      const result = await updateInventorySettings({ ...inventory })
      Object.assign(inventory, result)
      ElMessage.success('库存设置已保存')
    } catch {
      // 请求层展示服务端错误。
    } finally {
      saving.value = null
    }
  }

  const scopeTags = computed(() =>
    (clinic.scope || '')
      .split(/[、，,；;\n]/)
      .map((item) => item.trim())
      .filter(Boolean)
  )

  const photoStats = computed(() => {
    const photos = clinic.clinic_photos || []
    return {
      count: photos.length,
      hasFront: photos.some((photo) => photo.type === 'front'),
      hasInterior: photos.some((photo) => photo.type === 'interior'),
      countValid: photos.length >= 3 && photos.length <= 6
    }
  })

  const parsedRejectionReasons = computed(() => [
    ...new Set(
      rejectionReasons.value
        .split(/\r?\n/)
        .map((item) => item.trim())
        .filter(Boolean)
    )
  ])

  const receiptPreviewTitle = computed(
    () => printing.receipt_title?.trim() || clinic.name?.trim() || '桂诊云诊所管家演示诊所'
  )

  const receiptPaperOptions = [
    {
      value: '58mm',
      label: '58 mm 便携热敏',
      desc: '适合桌面小型热敏打印机，版面紧凑省纸'
    },
    {
      value: '80mm',
      label: '80 mm 标准热敏',
      desc: '适合标准收费票据打印机，明细列更舒展'
    }
  ] as const

  async function savePrinting() {
    saving.value = 'printing'
    try {
      const result = await updatePrintingSettings({
        receipt_title: printing.receipt_title?.trim() || null,
        receipt_footer: printing.receipt_footer?.trim() || null,
        receipt_paper: printing.receipt_paper
      })
      Object.assign(printing, result)
      ElMessage.success('打印设置已保存')
    } finally {
      saving.value = null
    }
  }
</script>

<template>
  <div class="clinic-settings-page art-full-height">
    <div class="settings-layout">
      <ElScrollbar
        class="settings-nav app-scrollbar"
        aria-label="管理设置分类"
        view-style="display: flex"
      >
        <button
          type="button"
          :class="{ active: activeSection === 'clinic' }"
          @click="selectSection('clinic')"
        >
          <ArtSvgIcon icon="ri:hospital-line" />诊所设置
        </button>
        <button
          v-if="(workspace.isClinicManager || workspace.type === 'organization') && workspace.permissions.includes('DEPARTMENT_MANAGE')"
          type="button"
          :class="{ active: activeSection === 'department' }"
          @click="selectSection('department')"
        >
          <ArtSvgIcon icon="ri:building-line" />科室管理
        </button>
        <button
          v-if="isOwner"
          type="button"
          :class="{ active: activeSection === 'team' }"
          @click="selectSection('team')"
        >
          <ArtSvgIcon icon="ri:team-line" />人员与权限
        </button>
        <button
          v-if="workspace.isClinicManager"
          type="button"
          :class="{ active: activeSection === 'appointment' && route.query.section === 'schedule' }"
          @click="router.push('/system/appointment-settings?section=schedule')"
        >
          <ArtSvgIcon icon="ri:calendar-schedule-line" />问诊排班
        </button>
        <div v-if="workspace.isClinicManager" class="nav-divider" aria-hidden="true"></div>
        <button
          type="button"
          :class="{ active: activeSection === 'serviceItems' }"
          @click="selectSection('serviceItems')"
        >
          <ArtSvgIcon icon="ri:stethoscope-line" />诊疗项目
        </button>
        <button
          type="button"
          :class="{
            active:
              activeSection === 'appointment' && (!workspace.isClinicManager || route.query.section !== 'schedule') && route.path !== '/system/consultation-settings'
          }"
          @click="selectSection('appointment')"
        >
          <ArtSvgIcon icon="ri:calendar-check-line" />预约设置
        </button>
        <button
          type="button"
          :class="{ active: activeSection === 'registration' }"
          @click="selectSection('registration')"
        >
          <ArtSvgIcon icon="ri:money-cny-circle-line" />收费设置
        </button>
        <button
          type="button"
          :class="{ active: activeSection === 'pharmacy' }"
          @click="selectSection('pharmacy')"
        >
          <ArtSvgIcon icon="ri:medicine-bottle-line" />药房设置
        </button>
        <button
          type="button"
          :class="{ active: activeSection === 'inventory' }"
          @click="selectSection('inventory')"
        >
          <ArtSvgIcon icon="ri:alarm-warning-line" />库存设置
        </button>
        <button
          type="button"
          :class="{ active: activeSection === 'printing' }"
          @click="selectSection('printing')"
        >
          <ArtSvgIcon icon="ri:printer-line" />打印设置
        </button>
        <button
          v-if="workspace.isClinicManager"
          type="button"
          :class="{ active: activeSection === 'operations' }"
          @click="selectSection('operations')"
        >
          <ArtSvgIcon icon="ri:history-line" />操作记录
        </button>
        <template v-if="workspace.type === 'organization'">
          <button
            v-if="workspace.permissions.includes('EMPLOYEE_SCHEDULE')"
            type="button"
            :class="{
              active:
                activeSection === 'appointment' && route.path === '/system/consultation-settings'
            }"
            @click="router.push('/system/consultation-settings')"
            ><ArtSvgIcon icon="ri:calendar-schedule-line" />问诊设置</button
          >
          <button
            v-if="workspace.permissions.includes('ROLE_LIST')"
            type="button"
            :class="{ active: activeSection === 'role' }"
            @click="selectSection('role')"
            ><ArtSvgIcon icon="ri:shield-user-line" />权限设置</button
          >
          <button
            v-if="workspace.permissions.includes('LOG_OPERATION')"
            type="button"
            :class="{ active: activeSection === 'log' }"
            @click="selectSection('log')"
            ><ArtSvgIcon icon="ri:file-list-3-line" />日志设置</button
          >
          <button
            v-if="workspace.permissions.includes('ORG_COMMERCIAL')"
            type="button"
            :class="{ active: activeSection === 'commercial' }"
            @click="selectSection('commercial')"
            ><ArtSvgIcon icon="ri:vip-crown-line" />产品服务设置</button
          >
        </template>
        <div class="nav-divider" aria-hidden="true"></div>
        <button
          type="button"
          :class="{ active: activeSection === 'profile' }"
          @click="selectSection('profile')"
        >
          <ArtSvgIcon icon="ri:user-settings-line" />个人设置
        </button>
      </ElScrollbar>

      <ElScrollbar
        class="settings-content art-card-xs app-scrollbar"
        :class="{
          'profile-content': activeSection === 'profile',
          'embedded-content': [
            'appointment',
            'registration',
            'serviceItems',
            'inventory',
            'department',
            'role',
            'log',
            'commercial'
          ].includes(activeSection)
        }"
        view-style="display: block"
      >
        <ClinicTeam v-if="activeSection === 'team' && isOwner" />
        <ClinicOperations v-else-if="activeSection === 'operations' && workspace.isClinicManager" />
        <UserCenter v-else-if="activeSection === 'profile'" embedded />
        <AppointmentSettings v-else-if="activeSection === 'appointment'" />
        <FeeSettings v-else-if="activeSection === 'registration'" />
        <ServiceItems v-else-if="activeSection === 'serviceItems'" />
        <DepartmentSettings v-else-if="activeSection === 'department'" />
        <RoleSettings v-else-if="activeSection === 'role'" />
        <OperationLog v-else-if="activeSection === 'log'" />
        <CommercialSettings v-else-if="activeSection === 'commercial'" />
        <div v-else-if="loading" class="state-card"><ElSkeleton :rows="8" animated /></div>
        <ElResult
          v-else-if="loadError"
          icon="error"
          title="设置加载失败"
          sub-title="请检查网络后重试"
        >
          <template #extra
            ><ElButton type="primary" @click="loadSettings(true)">重新加载</ElButton></template
          >
        </ElResult>
        <template v-else-if="activeSection === 'clinic'">
          <div class="clinic-studio-layout" :class="{ 'is-readonly': !canEdit }">
            <div class="settings-shell clinic-studio-main">
              <!-- 1. 诊所基础信息 -->
              <section class="setting-card">
                <header class="card-header">
                  <span class="card-icon"><ArtSvgIcon icon="ri:hospital-line" /></span>
                  <div class="card-heading">
                    <h3>诊所信息</h3>
                    <p>查看平台核准的诊所基础档案，并维护定点医疗机构代码</p>
                  </div>
                </header>

                <div class="clinic-meta-grid">
                  <div class="meta-tile">
                    <span class="meta-label">诊所名称</span>
                    <strong class="meta-value">{{ clinic.name || '—' }}</strong>
                  </div>
                  <div class="meta-tile">
                    <span class="meta-label">诊所编码</span>
                    <strong class="meta-value is-mono">{{
                      clinic.clinic_code || clinic.id || '—'
                    }}</strong>
                  </div>
                  <div class="meta-tile meta-tile--full">
                    <span class="meta-label">诊所地址</span>
                    <span class="meta-value">{{ clinic.address || '—' }}</span>
                  </div>
                  <div class="meta-tile meta-tile--editable meta-tile--full">
                    <div class="meta-edit-heading">
                      <span class="meta-label">定点医疗机构代码</span>
                      <span class="meta-tip">用于医保对码与医疗机构标识，最多 50 位</span>
                    </div>
                    <ElInput
                      v-model="clinic.medical_institution_code"
                      :disabled="!canEdit || saving === 'clinic'"
                      maxlength="50"
                      clearable
                      placeholder="请输入定点医疗机构代码"
                      class="institution-code-input"
                    />
                  </div>
                </div>
              </section>

              <!-- 2. 执业资质与证照 -->
              <section class="setting-card">
                <header class="card-header">
                  <span class="card-icon"><ArtSvgIcon icon="ri:shield-check-line" /></span>
                  <div class="card-heading">
                    <h3>经营信息</h3>
                    <p>管理执业许可科目并查看平台审核的营业执照状态</p>
                  </div>
                </header>

                <div class="scope-box">
                  <div class="scope-box-main">
                    <span class="meta-label">执业许可科目</span>
                    <div v-if="scopeTags.length" class="scope-chips">
                      <span v-for="item in scopeTags" :key="item" class="scope-chip">{{
                        item
                      }}</span>
                    </div>
                    <span v-else class="meta-empty">暂未设置执业许可科目</span>
                  </div>
                  <ElButton
                    v-if="canEdit"
                    type="primary"
                    plain
                    size="small"
                    :icon="Edit"
                    :disabled="saving === 'clinic'"
                    @click="openScopeEditor"
                  >
                    修改科目
                  </ElButton>
                </div>

                <div class="license-card">
                  <div class="license-media">
                    <ElImage
                      v-if="clinic.license_image"
                      :src="clinic.license_image"
                      :preview-src-list="[clinic.license_image]"
                      fit="contain"
                      class="license-preview"
                      preview-teleported
                    />
                    <div v-else class="license-empty">
                      <ArtSvgIcon icon="ri:file-paper-2-line" class="license-empty-icon" />
                      <span>尚未录入执照</span>
                    </div>
                  </div>
                  <div class="license-detail">
                    <div class="license-title-row">
                      <strong>营业执照</strong>
                      <ElTag
                        size="small"
                        effect="light"
                        :type="
                          clinic.audit_status === 2
                            ? 'success'
                            : clinic.audit_status === 3
                              ? 'danger'
                              : 'warning'
                        "
                      >
                        {{
                          clinic.audit_status === 2
                            ? '平台审核通过'
                            : clinic.audit_status === 3
                              ? '平台审核未通过'
                              : '待平台审核'
                        }}
                      </ElTag>
                    </div>
                    <div
                      v-if="clinic.audit_user_name || clinic.audit_time"
                      class="license-audit-meta"
                    >
                      <span v-if="clinic.audit_user_name">
                        <ArtSvgIcon icon="ri:user-3-line" />审核人：{{ clinic.audit_user_name }}
                      </span>
                      <span v-if="clinic.audit_time">
                        <ArtSvgIcon icon="ri:time-line" />{{ clinic.audit_time }}
                      </span>
                    </div>
                    <p class="license-hint"
                      >营业执照由平台管理员录入并审核，点击左侧图片可放大查验原件。</p
                    >
                    <p
                      v-if="clinic.audit_status === 3 && clinic.audit_remark"
                      class="license-remark"
                    >
                      审核意见：{{ clinic.audit_remark }}
                    </p>
                  </div>
                </div>
              </section>

              <!-- 3. 诊所照片（按固定位置分区上传，无需手动切换类型） -->
              <section class="setting-card">
                <header class="card-header card-header--split">
                  <div class="card-header-left">
                    <span class="card-icon"><ArtSvgIcon icon="ri:image-2-line" /></span>
                    <div class="card-heading">
                      <h3>诊所照片</h3>
                      <p>按对应位置上传照片，右侧小程序门店封面与环境相册将同步更新</p>
                    </div>
                  </div>
                  <div class="photo-status-pills">
                    <span class="status-pill" :class="{ 'is-ok': photoStats.countValid }">
                      已上传 {{ photoStats.count }} / 6 张
                    </span>
                    <span class="status-pill" :class="{ 'is-ok': photoStats.hasFront }">
                      <ArtSvgIcon
                        :icon="photoStats.hasFront ? 'ri:check-line' : 'ri:error-warning-line'"
                      />
                      门面照
                    </span>
                    <span class="status-pill" :class="{ 'is-ok': photoStats.hasInterior }">
                      <ArtSvgIcon
                        :icon="photoStats.hasInterior ? 'ri:check-line' : 'ri:error-warning-line'"
                      />
                      室内照
                    </span>
                  </div>
                </header>

                <div class="clinic-photo-panel">
                  <!-- 必传固定槽位：门面照片 + 室内照片 -->
                  <div class="required-photo-grid">
                    <!-- 门面照片槽位 -->
                    <div class="photo-slot-group">
                      <div class="slot-group-head">
                        <div class="slot-group-title">
                          <strong>门面照片</strong>
                          <span class="slot-badge is-required">必传</span>
                        </div>
                        <span class="slot-group-sub">露出诊所全称 · 小程序首图</span>
                      </div>

                      <div v-if="frontPhotos.length" class="slot-primary-list">
                        <div
                          v-for="photo in frontPhotos"
                          :key="photo.url"
                          class="clinic-photo-card is-featured"
                        >
                          <ElImage
                            :src="photo.url"
                            :preview-src-list="allPhotoUrls"
                            :initial-index="photo.index"
                            fit="cover"
                            class="clinic-photo-preview is-featured"
                            preview-teleported
                          />
                          <div class="clinic-photo-footer">
                            <span class="photo-fixed-tag">门面位置</span>
                            <div v-if="canEdit" class="photo-card-actions">
                              <ElUpload
                                action="#"
                                :show-file-list="false"
                                accept=".jpg,.jpeg,.png,.bmp"
                                :disabled="uploadingPhoto || saving === 'clinic'"
                                :before-upload="beforePhotoUpload"
                                :http-request="uploadPhotoForSlot('front', photo.index)"
                                aria-label="更换门面照片"
                              >
                                <ElButton
                                  link
                                  type="primary"
                                  size="small"
                                  :icon="Refresh"
                                  :disabled="saving === 'clinic' || uploadingPhoto"
                                  >更换</ElButton
                                >
                              </ElUpload>
                              <ElButton
                                link
                                type="danger"
                                size="small"
                                :icon="Delete"
                                :disabled="saving === 'clinic' || uploadingPhoto"
                                class="photo-remove-btn"
                                aria-label="移除门面照片"
                                @click="removePhotoAt(photo.index)"
                                >移除</ElButton
                              >
                            </div>
                          </div>
                        </div>
                      </div>

                      <ElUpload
                        v-else-if="canEdit && canAddMorePhotos"
                        action="#"
                        :show-file-list="false"
                        accept=".jpg,.jpeg,.png,.bmp"
                        :disabled="uploadingPhoto || saving === 'clinic'"
                        :before-upload="beforePhotoUpload"
                        :http-request="uploadPhotoForSlot('front')"
                        aria-label="上传门面照片"
                        class="clinic-photo-upload-wrap is-featured"
                      >
                        <div class="clinic-photo-upload">
                          <span class="upload-plus-badge"
                            ><ElIcon :size="20"><Plus /></ElIcon
                          ></span>
                          <span class="upload-title">{{
                            uploadingPhoto ? '上传中...' : '上传门面照片'
                          }}</span>
                          <span class="upload-sub">需清晰露出诊所门头全称</span>
                        </div>
                      </ElUpload>
                      <div v-else class="slot-empty-readonly">暂未上传门面照片</div>
                    </div>

                    <!-- 室内照片槽位 -->
                    <div class="photo-slot-group">
                      <div class="slot-group-head">
                        <div class="slot-group-title">
                          <strong>室内照片</strong>
                          <span class="slot-badge is-required">必传</span>
                        </div>
                        <span class="slot-group-sub">候诊大厅或诊室内部环境</span>
                      </div>

                      <div v-if="interiorPhotos.length" class="slot-primary-list">
                        <div
                          v-for="photo in interiorPhotos"
                          :key="photo.url"
                          class="clinic-photo-card is-featured"
                        >
                          <ElImage
                            :src="photo.url"
                            :preview-src-list="allPhotoUrls"
                            :initial-index="photo.index"
                            fit="cover"
                            class="clinic-photo-preview is-featured"
                            preview-teleported
                          />
                          <div class="clinic-photo-footer">
                            <span class="photo-fixed-tag">室内位置</span>
                            <div v-if="canEdit" class="photo-card-actions">
                              <ElUpload
                                action="#"
                                :show-file-list="false"
                                accept=".jpg,.jpeg,.png,.bmp"
                                :disabled="uploadingPhoto || saving === 'clinic'"
                                :before-upload="beforePhotoUpload"
                                :http-request="uploadPhotoForSlot('interior', photo.index)"
                                aria-label="更换室内照片"
                              >
                                <ElButton
                                  link
                                  type="primary"
                                  size="small"
                                  :icon="Refresh"
                                  :disabled="saving === 'clinic' || uploadingPhoto"
                                  >更换</ElButton
                                >
                              </ElUpload>
                              <ElButton
                                link
                                type="danger"
                                size="small"
                                :icon="Delete"
                                :disabled="saving === 'clinic' || uploadingPhoto"
                                class="photo-remove-btn"
                                aria-label="移除室内照片"
                                @click="removePhotoAt(photo.index)"
                                >移除</ElButton
                              >
                            </div>
                          </div>
                        </div>
                      </div>

                      <ElUpload
                        v-else-if="canEdit && canAddMorePhotos"
                        action="#"
                        :show-file-list="false"
                        accept=".jpg,.jpeg,.png,.bmp"
                        :disabled="uploadingPhoto || saving === 'clinic'"
                        :before-upload="beforePhotoUpload"
                        :http-request="uploadPhotoForSlot('interior')"
                        aria-label="上传室内照片"
                        class="clinic-photo-upload-wrap is-featured"
                      >
                        <div class="clinic-photo-upload">
                          <span class="upload-plus-badge"
                            ><ElIcon :size="20"><Plus /></ElIcon
                          ></span>
                          <span class="upload-title">{{
                            uploadingPhoto ? '上传中...' : '上传室内照片'
                          }}</span>
                          <span class="upload-sub">展示整洁明亮的诊室或候诊区</span>
                        </div>
                      </ElUpload>
                      <div v-else class="slot-empty-readonly">暂未上传室内照片</div>
                    </div>
                  </div>

                  <!-- 其他环境照片槽位（固定 other，补足 3–6 张） -->
                  <div class="other-photo-section">
                    <div class="slot-group-head">
                      <div class="slot-group-title">
                        <strong>其他环境照片</strong>
                        <span class="slot-badge">已传 {{ otherPhotos.length }} 张</span>
                      </div>
                      <span class="slot-group-sub"
                        >展示药房、治疗室、走廊等细节（总照片数需 3–6 张）</span
                      >
                    </div>

                    <div class="clinic-photo-list">
                      <div
                        v-for="(photo, idx) in otherPhotos"
                        :key="photo.url"
                        class="clinic-photo-card"
                      >
                        <ElImage
                          :src="photo.url"
                          :preview-src-list="allPhotoUrls"
                          :initial-index="photo.index"
                          fit="cover"
                          class="clinic-photo-preview"
                          preview-teleported
                        />
                        <div class="clinic-photo-footer">
                          <span class="photo-fixed-tag">环境照 {{ idx + 1 }}</span>
                          <ElButton
                            v-if="canEdit"
                            link
                            type="danger"
                            size="small"
                            :icon="Delete"
                            :disabled="saving === 'clinic' || uploadingPhoto"
                            class="photo-remove-btn"
                            aria-label="移除照片"
                            title="移除照片"
                            @click="removePhotoAt(photo.index)"
                          />
                        </div>
                      </div>

                      <ElUpload
                        v-if="canEdit && canAddMorePhotos"
                        action="#"
                        :show-file-list="false"
                        accept=".jpg,.jpeg,.png,.bmp"
                        :disabled="uploadingPhoto || saving === 'clinic'"
                        :before-upload="beforePhotoUpload"
                        :http-request="uploadPhotoForSlot('other')"
                        aria-label="上传其他环境照片"
                        class="clinic-photo-upload-wrap"
                      >
                        <div class="clinic-photo-upload">
                          <span class="upload-plus-badge"
                            ><ElIcon :size="18"><Plus /></ElIcon
                          ></span>
                          <span class="upload-title">{{
                            uploadingPhoto ? '上传中...' : '添加其他照片'
                          }}</span>
                          <span class="upload-sub">JPG / PNG / BMP</span>
                        </div>
                      </ElUpload>
                    </div>
                  </div>

                  <p class="photo-rules-note">
                    支持 jpg / jpeg / png / bmp 格式，单张不超过 10MB；上传至对应区域即自动归类，无需手动切换类型。
                  </p>
                </div>
              </section>

              <footer v-if="canEdit" class="save-bar">
                <span class="save-hint">保存后将同步更新诊所档案信息与患者端小程序门店展示</span>
                <ElButton
                  type="primary"
                  :loading="saving === 'clinic'"
                  :disabled="uploadingPhoto"
                  @click="saveClinicDisplay"
                >
                  保存诊所设置
                </ElButton>
              </footer>
            </div>

            <!-- 右侧小程序门店装修实时预览手机 -->
            <ClinicMiniProgramPreview :clinic="clinic" :scopes="scopeTags" />
          </div>
          <ElDialog
            v-model="scopeVisible"
            title="执业许可科目设置"
            width="min(320px, 94vw)"
            class="scope-dialog"
            align-center
          >
            <ElScrollbar max-height="min(520px, 65vh)">
              <ElCheckboxGroup
                v-model="scopeDraft"
                class="scope-checkbox-list"
                aria-label="执业许可科目"
              >
                <ElCheckbox v-for="subject in scopeChoices" :key="subject" :value="subject">{{
                  subject
                }}</ElCheckbox>
              </ElCheckboxGroup>
            </ElScrollbar>
            <template #footer
              ><ElButton @click="scopeVisible = false">取消</ElButton
              ><ElButton type="primary" @click="applyScope">确定</ElButton></template
            >
          </ElDialog>
        </template>

        <template v-else-if="activeSection === 'pharmacy'">
          <div class="settings-shell">
            <section class="setting-card">
              <header class="card-header card-header--split">
                <div class="card-header-left">
                  <span class="card-icon"><ArtSvgIcon icon="ri:medicine-bottle-line" /></span>
                  <div class="card-heading">
                    <h3>审方退回常用原因</h3>
                    <p>维护药房审方退回时的快捷选项，药师退回时仍可按需补充具体说明</p>
                  </div>
                </div>
                <span
                  class="status-pill"
                  :class="{
                    'is-ok': parsedRejectionReasons.length >= 1 && parsedRejectionReasons.length <= 8
                  }"
                >
                  已配置 {{ parsedRejectionReasons.length }} / 8 条
                </span>
              </header>

              <div class="soft-panel">
                <div class="soft-panel-head">
                  <span class="meta-label">退回原因清单</span>
                  <span class="meta-tip">每行填写一条，支持 1–8 条，每条不超过 40 字</span>
                </div>
                <ElInput
                  v-model="rejectionReasons"
                  type="textarea"
                  :rows="7"
                  :disabled="!canEdit || saving === 'pharmacy'"
                  placeholder="每行填写一条原因，例如：用法用量不明确"
                  resize="vertical"
                />
                <div v-if="parsedRejectionReasons.length" class="reason-preview">
                  <span class="preview-label">快捷标签预览</span>
                  <div class="scope-chips">
                    <span
                      v-for="reason in parsedRejectionReasons"
                      :key="reason"
                      class="scope-chip"
                      :class="{ 'is-warn': reason.length > 40 }"
                    >
                      {{ reason }}
                    </span>
                  </div>
                </div>
              </div>
            </section>

            <footer v-if="canEdit" class="save-bar">
              <span class="save-hint">保存后将立即同步至药房审方退回弹窗</span>
              <ElButton type="primary" :loading="saving === 'pharmacy'" @click="savePharmacy">
                保存药房设置
              </ElButton>
            </footer>
          </div>
        </template>

        <template v-else-if="activeSection === 'inventory'">
          <InventorySettingsPanel
            :settings="inventory"
            :can-edit="canEdit"
            :saving="saving === 'inventory'"
            @save="saveInventory"
          />
        </template>
        <template v-else>
          <div class="settings-shell settings-shell--wide">
            <section class="setting-card">
              <header class="card-header">
                <span class="card-icon"><ArtSvgIcon icon="ri:printer-line" /></span>
                <div class="card-heading">
                  <h3>收费小票打印设置</h3>
                  <p>自定义热敏收费小票的抬头标题、纸张规格及底部温馨提示</p>
                </div>
              </header>

              <div class="printing-grid">
                <div class="printing-config">
                  <div class="soft-panel">
                    <span class="meta-label">小票标题</span>
                    <ElInput
                      v-model="printing.receipt_title"
                      :disabled="!canEdit || saving === 'printing'"
                      maxlength="80"
                      clearable
                      placeholder="留空则默认使用诊所名称"
                    />
                  </div>

                  <div class="soft-panel">
                    <span class="meta-label">热敏纸张宽度</span>
                    <div class="paper-mode-grid" role="radiogroup" aria-label="纸张宽度">
                      <button
                        v-for="opt in receiptPaperOptions"
                        :key="opt.value"
                        type="button"
                        role="radio"
                        :aria-checked="printing.receipt_paper === opt.value"
                        :disabled="!canEdit || saving === 'printing'"
                        class="paper-option"
                        :class="{ 'is-selected': printing.receipt_paper === opt.value }"
                        @click="printing.receipt_paper = opt.value"
                      >
                        <div class="paper-option-top">
                          <strong>{{ opt.label }}</strong>
                          <span class="mode-radio-dot" aria-hidden="true" />
                        </div>
                        <p>{{ opt.desc }}</p>
                      </button>
                    </div>
                  </div>

                  <div class="soft-panel">
                    <span class="meta-label">页脚文字</span>
                    <ElInput
                      v-model="printing.receipt_footer"
                      type="textarea"
                      :rows="3"
                      :disabled="!canEdit || saving === 'printing'"
                      maxlength="200"
                      show-word-limit
                      placeholder="例如：请妥善保管此凭证，退费请出示本小票"
                    />
                  </div>
                </div>

                <aside class="receipt-preview-wrap" aria-label="小票排版实时预览">
                  <div class="preview-caption">
                    <ArtSvgIcon icon="ri:eye-line" />
                    <span>小票排版预览（{{ printing.receipt_paper === '58mm' ? '58mm 窄幅' : '80mm 标准' }}）</span>
                  </div>
                  <div
                    class="receipt-paper"
                    :class="printing.receipt_paper === '58mm' ? 'is-58mm' : 'is-80mm'"
                  >
                    <div class="receipt-head">
                      <strong>{{ receiptPreviewTitle }}</strong>
                      <span>门诊收费凭证</span>
                    </div>
                    <div class="receipt-dash" />
                    <div class="receipt-meta">
                      <span>单号：SF20261203001</span>
                      <span>患者：示例患者</span>
                    </div>
                    <div class="receipt-dash" />
                    <div class="receipt-items">
                      <div><span>普通诊查费 ×1</span><span>¥15.00</span></div>
                      <div><span>阿莫西林胶囊 ×2</span><span>¥36.00</span></div>
                    </div>
                    <div class="receipt-dash" />
                    <div class="receipt-total">
                      <span>实收金额</span>
                      <strong>¥51.00</strong>
                    </div>
                    <p class="receipt-footer-text">
                      {{ printing.receipt_footer?.trim() || '请妥善保管此凭证' }}
                    </p>
                  </div>
                </aside>
              </div>
            </section>

            <footer v-if="canEdit" class="save-bar">
              <span class="save-hint">保存后将应用于收费工作台小票打印模板</span>
              <ElButton type="primary" :loading="saving === 'printing'" @click="savePrinting">
                保存打印设置
              </ElButton>
            </footer>
          </div>
        </template>
      </ElScrollbar>
    </div>
  </div>
</template>

<style scoped lang="scss">
  .clinic-settings-page {
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-height: 0;
    color: var(--el-text-color-primary);
    background: transparent;
  }

  .state-card {
    padding: 28px;
  }

  .settings-layout {
    display: grid;
    flex: 1;
    grid-template-rows: minmax(0, 1fr);
    grid-template-columns: 196px minmax(0, 1fr);
    gap: 14px;
    min-height: 0;
  }

  .settings-nav {
    display: flex;
    flex-direction: column;
    gap: 6px;
    width: 100%;
    height: 100%;
    min-height: 0;
    overflow: hidden;
  }

  .settings-nav button {
    display: flex;
    gap: 10px;
    align-items: center;
    width: 100%;
    padding: 11px 14px;
    font-size: 14px;
    color: var(--el-text-color-regular);
    text-align: left;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: calc(var(--custom-radius) / 2 + 2px);
    outline: none;
    transition:
      background-color 0.2s ease,
      color 0.2s ease,
      box-shadow 0.2s ease;

    :deep(svg) {
      flex-shrink: 0;
      font-size: 16px;
    }

    &:focus-visible {
      box-shadow: inset 0 0 0 1.5px var(--el-color-primary);
    }
  }

  .settings-nav button.active {
    font-weight: 600;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 20%, transparent);
    backdrop-filter: blur(14px);
    box-shadow:
      inset 0 0 0 1px color-mix(in srgb, var(--el-color-primary) 38%, transparent),
      0 4px 14px color-mix(in srgb, var(--el-color-primary) 14%, transparent);
  }

  .settings-nav button:not(.active):hover {
    color: var(--el-text-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 11%, transparent);
    backdrop-filter: blur(12px);
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--el-color-primary) 22%, transparent);
  }

  .nav-divider {
    width: 100%;
    margin: 6px 0;
    border-top: 1px solid var(--el-border-color-lighter);
  }

  .settings-content {
    min-width: 0;
    padding: 26px 28px 32px;
    overflow: hidden;
  }

  .embedded-content,
  .profile-content {
    padding: 0;

    :deep(> .el-scrollbar__wrap > .el-scrollbar__view) {
      height: 100%;
    }
  }

  .embedded-content :deep(.department-page) {
    height: 100%;
    min-height: 0;
    padding-bottom: 10px;
    box-sizing: border-box;
  }

  /* 通用设置主体壳层（与预约设置视觉语言统一） */
  .clinic-studio-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 336px;
    gap: 24px;
    align-items: start;
    max-width: 1320px;
  }

  .clinic-studio-main {
    max-width: none;
  }

  .settings-shell {
    display: flex;
    flex-direction: column;
    gap: 28px;
    min-width: 0;
    max-width: 880px;

    &.settings-shell--wide {
      max-width: 920px;
    }
  }

  .setting-card {
    padding: 0;
    background: transparent;
    border: 0;
  }

  .card-header {
    display: flex;
    gap: 12px;
    align-items: center;
    margin-bottom: 14px;

    &.card-header--split {
      flex-wrap: wrap;
      justify-content: space-between;
    }
  }

  .card-header-left {
    display: flex;
    gap: 12px;
    align-items: center;
    min-width: 0;
  }

  .card-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 32px;
    height: 32px;
    font-size: 16px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .card-heading {
    min-width: 0;

    h3 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      line-height: 1.35;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 2px 0 0;
      font-size: 12px;
      line-height: 1.5;
      color: var(--el-text-color-secondary);
    }
  }

  /* 1. 诊所基础信息网格 */
  .clinic-meta-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }

  .meta-tile {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 14px 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);

    &.meta-tile--full {
      grid-column: 1 / -1;
    }

    &.meta-tile--editable {
      flex-direction: row;
      gap: 16px;
      align-items: center;
      justify-content: space-between;
    }
  }

  .meta-edit-heading {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
  }

  .meta-label {
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-secondary);
  }

  .meta-tip {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .meta-value {
    font-size: 14px;
    font-weight: 500;
    line-height: 1.5;
    color: var(--el-text-color-primary);
    overflow-wrap: anywhere;

    &.is-mono {
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      letter-spacing: 0.02em;
    }
  }

  .meta-empty {
    font-size: 13px;
    color: var(--el-text-color-placeholder);
  }

  .institution-code-input {
    flex-shrink: 0;
    width: 280px;
    max-width: 100%;
  }

  /* 2. 执业科目与营业执照 */
  .scope-box {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
    padding: 14px 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .scope-box-main {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
  }

  .scope-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  .scope-chip {
    display: inline-flex;
    align-items: center;
    padding: 4px 11px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-radius: 999px;

    &.is-warn {
      color: var(--el-color-danger);
      background: color-mix(in srgb, var(--el-color-danger) 14%, transparent);
    }
  }

  .license-card {
    display: flex;
    gap: 20px;
    align-items: center;
    padding: 16px;
    margin-top: 12px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .license-media {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 152px;
    height: 112px;
    padding: 6px;
    overflow: hidden;
    background: color-mix(in srgb, var(--el-bg-color) 72%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) / 2);
  }

  .license-preview {
    width: 100%;
    height: 100%;
    cursor: zoom-in;
  }

  .license-empty {
    display: flex;
    flex-direction: column;
    gap: 6px;
    align-items: center;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .license-empty-icon {
    font-size: 24px;
    opacity: 0.7;
  }

  .license-detail {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
  }

  .license-title-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;

    strong {
      font-size: 14px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }

  .license-audit-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    font-size: 12px;
    color: var(--el-text-color-secondary);

    span {
      display: inline-flex;
      gap: 4px;
      align-items: center;
    }
  }

  .license-hint {
    margin: 0;
    font-size: 12px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }

  .license-remark {
    padding: 6px 10px;
    margin: 0;
    font-size: 12px;
    line-height: 1.5;
    color: var(--el-color-danger);
    background: color-mix(in srgb, var(--el-color-danger) 10%, transparent);
    border-radius: 6px;
  }

  /* 3. 诊所照片网格 */
  .photo-status-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
  }

  .status-pill {
    display: inline-flex;
    gap: 4px;
    align-items: center;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-color-warning);
    background: color-mix(in srgb, var(--el-color-warning) 13%, transparent);
    border-radius: 999px;

    &.is-ok {
      color: var(--el-color-success);
      background: color-mix(in srgb, var(--el-color-success) 13%, transparent);
    }
  }

  .clinic-photo-panel {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .required-photo-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
  }

  .photo-slot-group {
    display: flex;
    flex-direction: column;
    gap: 10px;
    min-width: 0;
  }

  .slot-group-head {
    display: flex;
    flex-direction: column;
    gap: 2px;
  }

  .slot-group-title {
    display: flex;
    gap: 6px;
    align-items: center;

    strong {
      font-size: 13px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }

  .slot-badge {
    padding: 1px 7px;
    font-size: 11px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    background: color-mix(in srgb, var(--el-border-color) 28%, transparent);
    border-radius: 999px;

    &.is-required {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 13%, transparent);
    }
  }

  .slot-group-sub {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .slot-primary-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .slot-empty-readonly {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 152px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    border: 1px dashed var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .other-photo-section {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding-top: 14px;
    border-top: 1px dashed var(--el-border-color-lighter);
  }

  .clinic-photo-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(144px, 160px));
    gap: 12px;
    align-items: stretch;
  }

  .clinic-photo-card {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 8px;
    background: color-mix(in srgb, var(--el-bg-color) 75%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
    transition: border-color 0.2s ease;

    &:hover {
      border-color: color-mix(in srgb, var(--el-color-primary) 40%, transparent);
    }
  }

  .clinic-photo-preview {
    width: 100%;
    height: 98px;
    overflow: hidden;
    cursor: zoom-in;
    border-radius: calc(var(--custom-radius) / 2 - 2px);

    &.is-featured {
      height: 132px;
    }
  }

  .clinic-photo-footer {
    display: flex;
    gap: 6px;
    align-items: center;
    justify-content: space-between;
  }

  .photo-fixed-tag {
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
    border-radius: 999px;
  }

  .photo-card-actions {
    display: inline-flex;
    gap: 6px;
    align-items: center;

    :deep(.el-upload) {
      display: inline-flex;
      align-items: center;
    }
  }

  .photo-remove-btn {
    flex-shrink: 0;
    padding: 2px 4px;
    margin-left: 0;
  }

  .clinic-photo-upload-wrap {
    display: flex;
    min-height: 142px;

    &.is-featured {
      min-height: 176px;
    }

    :deep(.el-upload) {
      display: flex;
      width: 100%;
      height: 100%;
    }
  }

  .clinic-photo-upload {
    display: flex;
    flex-direction: column;
    gap: 6px;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    padding: 12px;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: color-mix(in srgb, var(--el-color-primary) 4%, transparent);
    border: 1.5px dashed color-mix(in srgb, var(--el-color-primary) 34%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
    transition:
      background-color 0.2s ease,
      border-color 0.2s ease,
      color 0.2s ease;

    &:hover {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
      border-color: var(--el-color-primary);
    }
  }

  .upload-plus-badge {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 12%, transparent);
    border-radius: 50%;
  }

  .upload-title {
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-primary);
  }

  .upload-sub {
    font-size: 11px;
    color: var(--el-text-color-secondary);
    text-align: center;
  }

  .photo-rules-note {
    margin: 0;
    font-size: 12px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }

  .scope-checkbox-list {
    display: flex;
    flex-direction: column;
    padding: 4px 4px 4px 6px;

    :deep(.el-checkbox) {
      height: auto;
      min-height: 30px;
      margin-right: 0;
    }
  }

  /* 药房与打印通用柔底面板 */
  .soft-panel {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .soft-panel-head {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
  }

  .reason-preview {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-top: 10px;
    margin-top: 2px;
    border-top: 1px dashed var(--el-border-color-lighter);
  }

  .preview-label {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  /* 打印设置：左配置 + 右小票实时预览 */
  .printing-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 280px;
    gap: 18px;
    align-items: start;
  }

  .printing-config {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-width: 0;
  }

  .paper-mode-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }

  .paper-option {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 12px 14px;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: color-mix(in srgb, var(--el-bg-color) 65%, transparent);
    border: 1px solid transparent;
    border-radius: calc(var(--custom-radius) / 2 + 2px);
    outline: none;
    transition:
      background-color 0.2s ease,
      border-color 0.2s ease,
      box-shadow 0.2s ease;

    p {
      margin: 0;
      font-size: 12px;
      line-height: 1.5;
      color: var(--el-text-color-secondary);
    }

    &:hover:not(:disabled) {
      background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    }

    &.is-selected {
      background: color-mix(in srgb, var(--el-color-primary) 14%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 55%, transparent);
      box-shadow: 0 4px 14px color-mix(in srgb, var(--el-color-primary) 12%, transparent);

      .mode-radio-dot {
        border-color: var(--el-color-primary);

        &::after {
          transform: scale(1);
        }
      }
    }

    &:disabled {
      cursor: not-allowed;
      opacity: 0.65;
    }
  }

  .paper-option-top {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;

    strong {
      font-size: 13px;
      font-weight: 600;
    }
  }

  .mode-radio-dot {
    position: relative;
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 16px;
    height: 16px;
    border: 1.5px solid var(--el-border-color);
    border-radius: 50%;

    &::after {
      width: 8px;
      height: 8px;
      content: '';
      background: var(--el-color-primary);
      border-radius: 50%;
      transition: transform 0.2s cubic-bezier(0.34, 1.4, 0.64, 1);
      transform: scale(0);
    }
  }

  .receipt-preview-wrap {
    display: flex;
    flex-direction: column;
    gap: 12px;
    align-items: center;
    padding: 16px;
    background: color-mix(in srgb, var(--el-color-primary) 5%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .preview-caption {
    display: flex;
    gap: 6px;
    align-items: center;
    align-self: flex-start;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-secondary);
  }

  .receipt-paper {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 16px 14px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 12px;
    color: var(--el-text-color-primary);
    background: var(--el-bg-color);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 6px;
    box-shadow: 0 8px 20px rgb(15 23 42 / 8%);
    transition: width 0.22s ease;

    &.is-58mm {
      width: 196px;
      font-size: 11px;
    }

    &.is-80mm {
      width: 244px;
    }
  }

  .receipt-head {
    display: flex;
    flex-direction: column;
    gap: 3px;
    align-items: center;
    text-align: center;

    strong {
      font-size: 13px;
      font-weight: 700;
      overflow-wrap: anywhere;
    }

    span {
      font-size: 11px;
      color: var(--el-text-color-secondary);
    }
  }

  .receipt-dash {
    border-top: 1px dashed var(--el-border-color);
  }

  .receipt-meta {
    display: flex;
    flex-direction: column;
    gap: 3px;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .receipt-items {
    display: flex;
    flex-direction: column;
    gap: 5px;

    > div {
      display: flex;
      gap: 8px;
      justify-content: space-between;
    }
  }

  .receipt-total {
    display: flex;
    align-items: baseline;
    justify-content: space-between;

    strong {
      font-size: 14px;
      color: var(--el-color-primary);
    }
  }

  .receipt-footer-text {
    padding-top: 4px;
    margin: 0;
    font-size: 11px;
    line-height: 1.5;
    color: var(--el-text-color-secondary);
    text-align: center;
    overflow-wrap: anywhere;
  }

  /* 底部保存栏 */
  .save-bar {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
    padding-top: 4px;
  }

  .save-hint {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  @media (width <= 1180px) {
    .clinic-studio-layout {
      grid-template-columns: 1fr;
    }
  }

  @media (width <= 960px) {
    .printing-grid {
      grid-template-columns: 1fr;
    }
  }

  @media (width <= 760px) {
    .settings-layout {
      grid-template-rows: auto minmax(0, 1fr);
      grid-template-columns: 1fr;
    }

    .settings-nav {
      flex-direction: row;
      height: auto;
      overflow: hidden;
    }

    .settings-nav button {
      flex: 0 0 auto;
      width: auto;
    }

    .nav-divider {
      width: 1px;
      height: 24px;
      border-top: 0;
      border-left: 1px solid var(--el-border-color-lighter);
    }

    .settings-content {
      padding: 20px 16px 24px;
    }

    .clinic-meta-grid,
    .required-photo-grid,
    .paper-mode-grid {
      grid-template-columns: 1fr;
    }

    .meta-tile.meta-tile--editable,
    .scope-box,
    .license-card,
    .save-bar {
      flex-direction: column;
      align-items: flex-start;
    }

    .institution-code-input {
      width: 100%;
    }
  }
</style>
