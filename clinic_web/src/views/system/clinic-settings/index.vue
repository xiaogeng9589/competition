<script setup lang="ts">
  import { defineAsyncComponent, onMounted, reactive, ref, watch } from 'vue'
  import { useRoute, useRouter } from 'vue-router'
  import { ElMessage, type UploadRequestOptions, type UploadRawFile } from 'element-plus'
  import { Plus, Edit } from '@element-plus/icons-vue'
  import UserCenter from '@/views/system/user-center/index.vue'
  import {
    fetchClinicSettings,
    updateClinicDisplaySettings,
    uploadClinicPhoto,
    updatePharmacySettings,
    updateInventorySettings,
    updatePrintingSettings,
    type ClinicProfileSettings,
    type InventorySettings,
    type PrintingSettings
  } from '@/api/clinic-settings'
  import { useWorkspaceStore } from '@/store/modules/workspace'

  defineOptions({ name: 'ClinicSettings' })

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
  const inventory = reactive<InventorySettings>({ expiry_warning_days: 30 })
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
    const path =
      section === 'appointment'
        ? '/system/appointment-settings'
        : section === 'serviceItems'
          ? '/system/service-items'
          : section === 'registration'
            ? '/system/fee-settings'
            : section === 'inventory'
              ? '/system/inventory-settings'
              : section === 'printing'
                ? '/system/printing-settings'
                : section === 'department'
                  ? '/system/department-settings'
                  : section === 'role'
                    ? '/system/role'
                    : section === 'log'
                      ? '/system/log'
                      : section === 'commercial'
                        ? '/system/commercial'
                        : '/system/clinic-settings'
    void router.push({
      path,
      query: section === 'profile' || section === 'pharmacy' ? { section } : {}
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
  const uploadPhoto = async (options: UploadRequestOptions) => {
    uploadingPhoto.value = true
    try {
      const data = new FormData()
      data.append('file', options.file)
      const result = await uploadClinicPhoto(data)
      const photos = (clinic.clinic_photos ||= [])
      photos.push({
        url: result.url,
        type: photos.some((photo) => photo.type === 'front')
          ? photos.some((photo) => photo.type === 'interior')
            ? 'other'
            : 'interior'
          : 'front'
      })
      options.onSuccess(result)
    } catch (error) {
      options.onError(error as Parameters<UploadRequestOptions['onError']>[0])
    } finally {
      uploadingPhoto.value = false
    }
  }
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
      ElMessage.success('库存预警设置已保存')
    } catch {
      // 请求层展示服务端错误。
    } finally {
      saving.value = null
    }
  }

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
      <nav class="settings-nav" aria-label="管理设置分类">
        <button
          type="button"
          :class="{ active: activeSection === 'clinic' }"
          @click="selectSection('clinic')"
        >
          <ArtSvgIcon icon="ri:hospital-line" />诊所设置
        </button>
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
              activeSection === 'appointment' && route.path !== '/system/consultation-settings'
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
        <template v-if="workspace.type === 'organization'">
          <div class="nav-divider" aria-hidden="true"></div>
          <button
            v-if="workspace.permissions.includes('DEPARTMENT_MANAGE')"
            type="button"
            :class="{ active: activeSection === 'department' }"
            @click="selectSection('department')"
            ><ArtSvgIcon icon="ri:building-line" />科室设置</button
          >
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
      </nav>

      <main
        class="settings-content art-card-xs"
        :class="{
          'profile-content': activeSection === 'profile',
          'embedded-content': [
            'appointment',
            'registration',
            'serviceItems',
            'department',
            'role',
            'log',
            'commercial'
          ].includes(activeSection)
        }"
      >
        <UserCenter v-if="activeSection === 'profile'" embedded />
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
          <ElForm
            label-position="left"
            label-width="138px"
            class="clinic-overview-form"
            :disabled="saving === 'clinic'"
          >
            <section class="clinic-info-section">
              <h3>诊所信息</h3>
              <ElFormItem label="诊所名称"
                ><span>{{ clinic.name || '—' }}</span></ElFormItem
              >
              <ElFormItem label="诊所编码"
                ><span>{{ clinic.clinic_code || clinic.id || '—' }}</span></ElFormItem
              >
              <ElFormItem label="诊所地址"
                ><span>{{ clinic.address || '—' }}</span></ElFormItem
              >
              <ElFormItem label="定点医疗机构代码"
                ><ElInput
                  v-model="clinic.medical_institution_code"
                  :disabled="!canEdit"
                  maxlength="50"
                  class="institution-code-input"
              /></ElFormItem>
            </section>
            <section class="clinic-info-section business-info-section">
              <h3>经营信息</h3>
              <ElFormItem label="执业许可科目">
                <span>{{ clinic.scope || '未设置' }}</span>
                <ElButton
                  v-if="canEdit"
                  link
                  type="primary"
                  :icon="Edit"
                  class="scope-edit-button"
                  @click="openScopeEditor"
                  >修改</ElButton
                >
              </ElFormItem>
              <ElFormItem label="营业执照" class="license-form-item">
                <div>
                  <ElImage
                    v-if="clinic.license_image"
                    :src="clinic.license_image"
                    :preview-src-list="[clinic.license_image]"
                    fit="contain"
                    class="license-preview"
                    preview-teleported
                  />
                  <span v-else>平台尚未录入营业执照</span>
                  <div class="license-review">
                    <ElTag
                      :type="
                        clinic.audit_status === 2
                          ? 'success'
                          : clinic.audit_status === 3
                            ? 'danger'
                            : 'warning'
                      "
                      >{{
                        clinic.audit_status === 2
                          ? '平台审核通过'
                          : clinic.audit_status === 3
                            ? '平台审核未通过'
                            : '待平台审核'
                      }}</ElTag
                    >
                    <span v-if="clinic.audit_user_name">{{ clinic.audit_user_name }}</span>
                    <span v-if="clinic.audit_time">{{ clinic.audit_time }}</span>
                  </div>
                  <p class="license-hint">营业执照由平台管理员录入并审核。</p>
                  <p v-if="clinic.audit_status === 3 && clinic.audit_remark" class="license-hint"
                    >审核意见：{{ clinic.audit_remark }}</p
                  >
                </div>
              </ElFormItem>
              <ElFormItem label="诊所照片" class="clinic-photo-item">
                <div>
                  <div class="clinic-photo-list">
                    <div
                      v-for="(photo, index) in clinic.clinic_photos || []"
                      :key="photo.url"
                      class="clinic-photo-card"
                    >
                      <ElImage
                        :src="photo.url"
                        :preview-src-list="(clinic.clinic_photos || []).map((item) => item.url)"
                        :initial-index="index"
                        fit="cover"
                        class="clinic-photo-preview"
                        preview-teleported
                      />
                      <ElSelect
                        v-if="canEdit"
                        v-model="photo.type"
                        size="small"
                        :disabled="saving === 'clinic'"
                        aria-label="诊所照片类型"
                      >
                        <ElOption label="门面照片" value="front" /><ElOption
                          label="室内照片"
                          value="interior"
                        /><ElOption label="其他照片" value="other" />
                      </ElSelect>
                      <span v-else>{{
                        photo.type === 'front'
                          ? '门面照片'
                          : photo.type === 'interior'
                            ? '室内照片'
                            : '其他照片'
                      }}</span>
                      <ElButton
                        v-if="canEdit"
                        link
                        type="danger"
                        :disabled="saving === 'clinic' || uploadingPhoto"
                        @click="clinic.clinic_photos?.splice(index, 1)"
                        >移除</ElButton
                      >
                    </div>
                    <ElUpload
                      v-if="canEdit && (clinic.clinic_photos?.length || 0) < 6"
                      action="#"
                      :show-file-list="false"
                      accept=".jpg,.jpeg,.png,.bmp"
                      :disabled="uploadingPhoto || saving === 'clinic'"
                      :before-upload="beforePhotoUpload"
                      :http-request="uploadPhoto"
                      aria-label="上传诊所照片"
                    >
                      <div class="clinic-photo-upload"
                        ><ElIcon :size="22"><Plus /></ElIcon
                        ><span>{{ uploadingPhoto ? '上传中' : '上传' }}</span></div
                      >
                    </ElUpload>
                  </div>
                  <p class="license-hint"
                    >请上传 3–6 张诊所照片，支持 jpg/jpeg/png/bmp 格式，单张不超过
                    10MB。至少包括：</p
                  >
                  <ul class="photo-requirements"
                    ><li>1 张门面照片（露出诊所全称）</li
                    ><li>1 张室内照片</li></ul
                  >
                </div>
              </ElFormItem>
            </section>
            <ElButton
              v-if="canEdit"
              type="primary"
              :loading="saving === 'clinic'"
              :disabled="uploadingPhoto"
              @click="saveClinicDisplay"
              >保存</ElButton
            >
          </ElForm>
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
          <div class="section-header">
            <div><h3>药房设置</h3><p>维护审方退回时常用的原因，药师仍可编辑具体说明</p></div>
          </div>
          <ElForm label-position="top" class="settings-form">
            <ElFormItem label="常用退回原因">
              <ElInput
                v-model="rejectionReasons"
                type="textarea"
                :rows="8"
                :disabled="!canEdit"
                placeholder="每行填写一条原因"
              />
            </ElFormItem>
            <p class="field-help">每行一条，最多 8 条；药房退回处方时可直接选择。</p>
            <div v-if="canEdit" class="form-actions"
              ><ElButton type="primary" :loading="saving === 'pharmacy'" @click="savePharmacy"
                >保存药房设置</ElButton
              ></div
            >
          </ElForm>
        </template>

        <template v-else-if="activeSection === 'inventory'">
          <div class="section-header">
            <div><h3>库存设置</h3><p>设置药品效期预警页首次打开时使用的时间范围</p></div>
          </div>
          <ElForm label-position="top" class="settings-form">
            <ElFormItem label="默认效期预警天数">
              <ElInputNumber
                v-model="inventory.expiry_warning_days"
                :disabled="!canEdit"
                :min="1"
                :max="365"
                :step="1"
              />
              <span class="field-unit">天</span>
            </ElFormItem>
            <ElAlert
              title="保存后，药品效期预警页会按此天数默认筛选；在预警页仍可临时切换范围。"
              type="info"
              :closable="false"
              show-icon
            />
            <div v-if="canEdit" class="form-actions"
              ><ElButton type="primary" :loading="saving === 'inventory'" @click="saveInventory"
                >保存库存预警</ElButton
              ></div
            >
          </ElForm>
        </template>
        <template v-else>
          <div class="section-header"
            ><div><h3>打印设置</h3><p>设置收费小票的标题、页脚和纸张宽度</p></div></div
          >
          <ElForm label-position="top" class="settings-form">
            <div class="form-grid">
              <ElFormItem label="小票标题"
                ><ElInput
                  v-model="printing.receipt_title"
                  :disabled="!canEdit"
                  maxlength="80"
                  placeholder="默认使用诊所名称"
              /></ElFormItem>
              <ElFormItem label="纸张宽度"
                ><ElSelect v-model="printing.receipt_paper" :disabled="!canEdit"
                  ><ElOption label="58 毫米" value="58mm" /><ElOption
                    label="80 毫米"
                    value="80mm" /></ElSelect
              ></ElFormItem>
              <ElFormItem label="页脚文字" class="full-width"
                ><ElInput
                  v-model="printing.receipt_footer"
                  :disabled="!canEdit"
                  maxlength="200"
                  show-word-limit
              /></ElFormItem>
            </div>
            <div v-if="canEdit" class="form-actions"
              ><ElButton type="primary" :loading="saving === 'printing'" @click="savePrinting"
                >保存打印设置</ElButton
              ></div
            >
          </ElForm>
        </template>
      </main>
    </div>
  </div>
</template>

<style scoped lang="scss">
  .scope-dialog :deep(.el-dialog__header) {
    padding-bottom: 16px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .scope-dialog :deep(.el-dialog__footer) {
    padding-top: 12px;
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .scope-checkbox-list {
    display: flex;
    flex-direction: column;
    padding: 4px 4px 4px 6px;
    :deep(.el-checkbox) {
      margin-right: 0;
      min-height: 30px;
      height: auto;
    }
  }
  .license-review {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
  .clinic-photo-item {
    margin-top: 20px;
  }
  .clinic-photo-list {
    display: flex;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 10px;
  }
  .clinic-photo-card {
    display: flex;
    flex-direction: column;
    gap: 6px;
    width: 110px;
    padding: 8px;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 6px;
  }
  .clinic-photo-preview {
    width: 92px;
    height: 76px;
  }
  .clinic-photo-upload {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 110px;
    height: 94px;
    border: 1px dashed var(--el-border-color);
    border-radius: 6px;
    background: var(--el-fill-color-light);
    color: var(--el-text-color-regular);
  }
  .photo-requirements {
    margin: 0;
    padding-left: 20px;
    font-size: 13px;
    line-height: 22px;
    color: var(--el-text-color-secondary);
  }
  .clinic-info-section {
    padding-bottom: 16px;
    margin-bottom: 24px;
    border-bottom: 1px solid var(--el-border-color-lighter);
    h3 {
      margin: 0 0 18px;
      font-size: 14px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }
  .clinic-overview-form :deep(.el-form-item) {
    margin-bottom: 6px;
    min-height: 32px;
  }
  .clinic-overview-form :deep(.el-form-item__label) {
    color: var(--el-text-color-secondary);
    font-size: 14px;
  }
  .institution-code-input {
    max-width: 260px;
  }
  .scope-edit-button {
    margin-left: 16px;
  }
  .business-info-section {
    border-bottom: 0;
    margin-bottom: 14px;
  }
  .license-form-item {
    margin-top: 10px;
  }
  .license-uploader :deep(.el-upload) {
    display: block;
  }
  .license-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 160px;
    height: 112px;
    border: 1px dashed var(--el-border-color);
    border-radius: 6px;
    color: var(--el-text-color-secondary);
  }
  .license-placeholder:hover {
    border-color: var(--el-color-primary);
    color: var(--el-color-primary);
  }
  .license-preview {
    display: block;
    width: 200px;
    height: 140px;
    object-fit: contain;
  }
  .license-hint {
    margin: 14px 0 0;
    line-height: 22px;
    color: var(--el-text-color-secondary);
    font-size: 13px;
  }

  .clinic-settings-page {
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-height: 0;
    background: var(--el-bg-color);
    color: var(--el-text-color-primary);
  }
  .page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 20px 24px;
  }
  h2,
  h3,
  p {
    margin: 0;
  }
  h2 {
    font-size: 20px;
  }
  h3 {
    font-size: 18px;
  }
  .page-header p,
  .section-header p {
    margin-top: 6px;
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }
  .state-card {
    padding: 24px;
  }
  .settings-layout {
    display: grid;
    grid-template-columns: 200px minmax(0, 1fr);
    grid-template-rows: minmax(0, 1fr);
    gap: 14px;
    min-height: 0;
    flex: 1;
  }
  .settings-nav {
    display: flex;
    flex-direction: column;
    gap: 6px;
    height: 100%;
    min-height: 0;
    padding: 10px;
    overflow-y: auto;
    width: 100%;
  }
  .settings-nav button {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 12px 14px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--el-text-color-regular);
    cursor: pointer;
    text-align: left;
  }
  .settings-nav button.active {
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
    font-weight: 600;
  }
  .settings-nav button:not(.active):hover {
    background: var(--el-fill-color-light);
  }
  .nav-divider {
    width: 100%;
    margin: 6px 0;
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .settings-content {
    min-width: 0;
    padding: 26px 30px;
    overflow-y: auto;
    background: var(--el-bg-color);
    border-radius: 6px;
  }
  .embedded-content {
    padding: 0;
  }
  .profile-content {
    padding: 12px;
  }
  .section-header {
    padding-bottom: 18px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .settings-form {
    max-width: 880px;
    padding-top: 24px;
  }
  .form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 4px 20px;
  }
  .full-width {
    grid-column: 1 / -1;
  }
  .settings-form :deep(.el-input-number) {
    width: 180px;
  }
  .field-unit {
    margin-left: 10px;
    color: var(--el-text-color-secondary);
  }
  .field-help {
    margin-top: -8px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
  .form-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 24px;
  }
  @media (width <= 760px) {
    .settings-layout {
      grid-template-columns: 1fr;
      grid-template-rows: auto minmax(0, 1fr);
    }
    .settings-nav {
      flex-direction: row;
      height: auto;
      overflow-x: auto;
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
      padding: 20px;
    }
    .form-grid {
      grid-template-columns: 1fr;
    }
  }
</style>
