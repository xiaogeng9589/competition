<script setup lang="ts">
  import { defineAsyncComponent, onMounted, reactive, ref, watch } from 'vue'
  import { useRoute, useRouter } from 'vue-router'
  import { ElMessage } from 'element-plus'
  import UserCenter from '@/views/system/user-center/index.vue'
  import {
    fetchClinicSettings,
    updateClinicProfileSettings,
    updateRegistrationSettings,
    updatePharmacySettings,
    updateInventorySettings,
    updatePrintingSettings,
    type ClinicProfileSettings,
    type RegistrationSettings,
    type InventorySettings,
    type PrintingSettings
  } from '@/api/clinic-settings'
  import { useWorkspaceStore } from '@/store/modules/workspace'

  defineOptions({ name: 'ClinicSettings' })

  const AppointmentSettings = defineAsyncComponent(() => import('@/views/system/appointment-settings/index.vue'))
  const ServiceItems = defineAsyncComponent(() => import('@/views/system/service-items/index.vue'))
  const DepartmentSettings = defineAsyncComponent(() => import('@/views/clinic/department/index.vue'))
  const RoleSettings = defineAsyncComponent(() => import('@/views/system/role/index.vue'))
  const OperationLog = defineAsyncComponent(() => import('@/views/system/log/index.vue'))
  const CommercialSettings = defineAsyncComponent(() => import('@/views/headquarters/commercial/index.vue'))

  type Section = 'clinic' | 'contact' | 'serviceItems' | 'appointment' | 'registration' | 'pharmacy' | 'inventory' | 'printing' | 'department' | 'role' | 'log' | 'commercial' | 'profile'
  const route = useRoute()
  const router = useRouter()
  const workspace = useWorkspaceStore()
  const sectionFromRoute = (): Section => {
    if (route.path === '/system/appointment-settings' || route.path === '/system/consultation-settings' || route.path === '/system/my-schedule') return 'appointment'
    if (route.path === '/system/service-items') return 'serviceItems'
    if (route.path === '/system/fee-settings') return 'registration'
    if (route.path === '/system/inventory-settings') return 'inventory'
    if (route.path === '/system/printing-settings') return 'printing'
    if (route.path === '/system/department-settings') return 'department'
    if (route.path === '/system/role') return 'role'
    if (route.path === '/system/log') return 'log'
    if (route.path === '/system/commercial') return 'commercial'
    const section = route.query.section
    return section === 'contact' || section === 'profile' ? section : 'clinic'
  }
  const activeSection = ref<Section>(sectionFromRoute())
  const loading = ref(true)
  const loadError = ref(false)
  const canEdit = ref(false)
  const saving = ref<Section | null>(null)
  const clinic = reactive<ClinicProfileSettings>({
    name: '',
    short_name: null,
    address: '',
    phone: '',
    hours: null,
    emergency_phone: null,
    email: null,
    website: null,
    principal_name: null,
    principal_phone: null,
    scope: null,
    description: null,
    license: null,
    medical_license_no: null
  })
  const registration = reactive<RegistrationSettings>({
    registration_fee: 10,
    morning_slots: 8,
    afternoon_slots: 12,
    evening_slots: 6
  })
  const rejectionReasons = ref('')
  const inventory = reactive<InventorySettings>({ expiry_warning_days: 30 })
  const printing = reactive<PrintingSettings>({ receipt_title: null, receipt_footer: '请妥善保管此凭证', receipt_paper: '80mm' })

  watch(() => [route.path, route.query.section], () => { activeSection.value = sectionFromRoute() })

  function selectSection(section: Section) {
    const path = section === 'appointment' ? '/system/appointment-settings'
      : section === 'serviceItems' ? '/system/service-items'
      : section === 'registration' ? '/system/fee-settings'
      : section === 'inventory' ? '/system/inventory-settings'
      : section === 'printing' ? '/system/printing-settings'
      : section === 'department' ? '/system/department-settings'
      : section === 'role' ? '/system/role'
      : section === 'log' ? '/system/log'
      : section === 'commercial' ? '/system/commercial' : '/system/clinic-settings'
    void router.push({ path, query: section === 'contact' || section === 'profile' ? { section } : {} })
  }

  const settingsLoaded = ref(false)

  async function loadSettings(force = false) {
    if (settingsLoaded.value && !force) return
    loading.value = true
    loadError.value = false
    try {
      const result = await fetchClinicSettings()
      Object.assign(clinic, result.clinic)
      Object.assign(registration, result.registration, {
        registration_fee: Number(result.registration.registration_fee)
      })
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
    const nativeSections: Section[] = ['clinic', 'contact', 'registration', 'pharmacy', 'inventory', 'printing']
    if (nativeSections.includes(activeSection.value) && !settingsLoaded.value) {
      void loadSettings()
    }
  }

  onMounted(checkAndLoadSettings)
  watch(() => activeSection.value, checkAndLoadSettings)

  async function saveClinic() {
    if (!clinic.name.trim() || !clinic.address.trim() || !clinic.phone.trim()) {
      ElMessage.warning('请填写诊所名称、地址和联系电话')
      return
    }
    const section = activeSection.value
    saving.value = section
    try {
      const result = await updateClinicProfileSettings({
        name: clinic.name.trim(),
        address: clinic.address.trim(),
        phone: clinic.phone.trim(),
        hours: clinic.hours?.trim() || null,
        short_name: clinic.short_name?.trim() || null,
        emergency_phone: clinic.emergency_phone?.trim() || null,
        email: clinic.email?.trim() || null,
        website: clinic.website?.trim() || null,
        principal_name: clinic.principal_name?.trim() || null,
        principal_phone: clinic.principal_phone?.trim() || null,
        scope: clinic.scope?.trim() || null,
        description: clinic.description?.trim() || null
      })
      Object.assign(clinic, result)
      ElMessage.success('诊所信息已保存')
    } catch {
      // 请求层展示服务端错误。
    } finally {
      saving.value = null
    }
  }

  async function saveRegistration() {
    saving.value = 'registration'
    try {
      const result = await updateRegistrationSettings({ ...registration })
      Object.assign(registration, result, { registration_fee: Number(result.registration_fee) })
      ElMessage.success('挂号规则已保存，新挂号立即使用')
    } catch {
      // 请求层展示服务端错误。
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
      <nav class="settings-nav art-card-xs" aria-label="管理设置分类">
        <button
          type="button"
          :class="{ active: activeSection === 'clinic' }"
          @click="selectSection('clinic')"
        >
          <ArtSvgIcon icon="ri:hospital-line" />诊所设置
        </button>
        <button
          type="button"
          :class="{ active: activeSection === 'contact' }"
          @click="selectSection('contact')"
        >
          <ArtSvgIcon icon="ri:contacts-book-line" />资质设置
        </button>
        <button
          type="button"
          :class="{ active: activeSection === 'serviceItems' }"
          @click="selectSection('serviceItems')"
        >
          <ArtSvgIcon icon="ri:stethoscope-line" />诊疗项目设置
        </button>
        <button
          type="button"
          :class="{ active: activeSection === 'appointment' && route.path !== '/system/consultation-settings' }"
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
        <button type="button" :class="{ active: activeSection === 'printing' }" @click="selectSection('printing')">
          <ArtSvgIcon icon="ri:printer-line" />打印设置
        </button>
        <template v-if="workspace.type === 'organization'">
          <div class="nav-divider" aria-hidden="true"></div>
          <button v-if="workspace.permissions.includes('DEPARTMENT_MANAGE')" type="button" :class="{ active: activeSection === 'department' }" @click="selectSection('department')"><ArtSvgIcon icon="ri:building-line" />科室设置</button>
          <button v-if="workspace.permissions.includes('EMPLOYEE_SCHEDULE')" type="button" :class="{ active: activeSection === 'appointment' && route.path === '/system/consultation-settings' }" @click="router.push('/system/consultation-settings')"><ArtSvgIcon icon="ri:calendar-schedule-line" />问诊设置</button>
          <button v-if="workspace.permissions.includes('ROLE_LIST')" type="button" :class="{ active: activeSection === 'role' }" @click="selectSection('role')"><ArtSvgIcon icon="ri:shield-user-line" />权限设置</button>
          <button v-if="workspace.permissions.includes('LOG_OPERATION')" type="button" :class="{ active: activeSection === 'log' }" @click="selectSection('log')"><ArtSvgIcon icon="ri:file-list-3-line" />日志设置</button>
          <button v-if="workspace.permissions.includes('ORG_COMMERCIAL')" type="button" :class="{ active: activeSection === 'commercial' }" @click="selectSection('commercial')"><ArtSvgIcon icon="ri:vip-crown-line" />产品服务设置</button>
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
        :class="{ 'profile-content': activeSection === 'profile', 'embedded-content': ['appointment', 'serviceItems', 'department', 'role', 'log', 'commercial'].includes(activeSection) }"
      >
        <UserCenter v-if="activeSection === 'profile'" embedded />
        <AppointmentSettings v-else-if="activeSection === 'appointment'" />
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
          <div class="section-header">
            <div><h3>诊所设置</h3><p>维护名称、地址、营业时间和对外介绍</p></div>
          </div>
          <ElForm label-position="top" class="settings-form">
            <div class="form-grid">
              <ElFormItem label="诊所名称" required
                ><ElInput v-model="clinic.name" :disabled="!canEdit" maxlength="100"
              /></ElFormItem>
              <ElFormItem label="诊所简称"
                ><ElInput
                  v-model="clinic.short_name"
                  :disabled="!canEdit"
                  maxlength="50"
                  placeholder="用于列表和票据显示"
              /></ElFormItem>
              <ElFormItem label="联系电话" required
                ><ElInput v-model="clinic.phone" :disabled="!canEdit" maxlength="20"
              /></ElFormItem>
              <ElFormItem label="营业时间"
                ><ElInput
                  v-model="clinic.hours"
                  :disabled="!canEdit"
                  maxlength="100"
                  placeholder="例如 08:00-18:00"
              /></ElFormItem>
              <ElFormItem label="诊所地址" required class="full-width"
                ><ElInput v-model="clinic.address" :disabled="!canEdit" maxlength="500"
              /></ElFormItem>
              <ElFormItem label="诊疗范围" class="full-width"
                ><ElInput
                  v-model="clinic.scope"
                  type="textarea"
                  :rows="2"
                  :disabled="!canEdit"
                  maxlength="500"
                  show-word-limit
              /></ElFormItem>
              <ElFormItem label="诊所简介" class="full-width"
                ><ElInput
                  v-model="clinic.description"
                  type="textarea"
                  :rows="4"
                  :disabled="!canEdit"
                  maxlength="2000"
                  show-word-limit
              /></ElFormItem>
            </div>
            <div v-if="canEdit" class="form-actions"
              ><ElButton type="primary" :loading="saving === 'clinic'" @click="saveClinic"
                >保存诊所资料</ElButton
              ></div
            >
          </ElForm>
        </template>

        <template v-else-if="activeSection === 'contact'">
          <div class="section-header">
            <div><h3>资质设置</h3><p>紧急联系、负责人信息和证照编号</p></div>
          </div>
          <ElForm label-position="top" class="settings-form">
            <div class="form-grid">
              <ElFormItem label="紧急联系电话"
                ><ElInput v-model="clinic.emergency_phone" :disabled="!canEdit" maxlength="20"
              /></ElFormItem>
              <ElFormItem label="联系邮箱"
                ><ElInput
                  v-model="clinic.email"
                  :disabled="!canEdit"
                  maxlength="100"
                  placeholder="name@example.com"
              /></ElFormItem>
              <ElFormItem label="官方网站"
                ><ElInput
                  v-model="clinic.website"
                  :disabled="!canEdit"
                  maxlength="200"
                  placeholder="https://example.com"
              /></ElFormItem>
              <ElFormItem label="负责人姓名"
                ><ElInput v-model="clinic.principal_name" :disabled="!canEdit" maxlength="50"
              /></ElFormItem>
              <ElFormItem label="负责人电话"
                ><ElInput v-model="clinic.principal_phone" :disabled="!canEdit" maxlength="20"
              /></ElFormItem>
              <ElFormItem label="营业执照号"
                ><ElInput v-model="clinic.license" disabled maxlength="50"
              /></ElFormItem>
              <ElFormItem label="医疗机构执业许可证号" class="full-width"
                ><ElInput v-model="clinic.medical_license_no" disabled maxlength="50"
              /></ElFormItem>
            </div>
            <ElAlert
              title="证照编号由平台审核流程维护，此处仅供查看。"
              type="info"
              :closable="false"
              show-icon
            />
            <div v-if="canEdit" class="form-actions"
              ><ElButton type="primary" :loading="saving === 'contact'" @click="saveClinic"
                >保存联系与资质</ElButton
              ></div
            >
          </ElForm>
        </template>

        <template v-else-if="activeSection === 'registration'">
          <div class="section-header">
            <div><h3>收费设置</h3><p>号源上限按每位医生、每个时段计算</p></div>
          </div>
          <ElForm label-position="top" class="settings-form">
            <ElFormItem label="新挂号默认费用">
              <ElInputNumber
                v-model="registration.registration_fee"
                :disabled="!canEdit"
                :min="0"
                :max="9999.99"
                :precision="2"
                :step="1"
              />
              <span class="field-unit">元</span>
            </ElFormItem>
            <div class="form-grid">
              <ElFormItem label="上午号源上限"
                ><ElInputNumber
                  v-model="registration.morning_slots"
                  :disabled="!canEdit"
                  :min="1"
                  :max="100"
                  :step="1"
              /></ElFormItem>
              <ElFormItem label="下午号源上限"
                ><ElInputNumber
                  v-model="registration.afternoon_slots"
                  :disabled="!canEdit"
                  :min="1"
                  :max="100"
                  :step="1"
              /></ElFormItem>
              <ElFormItem label="晚上号源上限"
                ><ElInputNumber
                  v-model="registration.evening_slots"
                  :disabled="!canEdit"
                  :min="1"
                  :max="100"
                  :step="1"
              /></ElFormItem>
            </div>
            <ElAlert
              title="号源上限修改后，挂号页的余号和后台挂号校验会同步更新。"
              type="info"
              :closable="false"
              show-icon
            />
            <div v-if="canEdit" class="form-actions"
              ><ElButton
                type="primary"
                :loading="saving === 'registration'"
                @click="saveRegistration"
                >保存挂号规则</ElButton
              ></div
            >
          </ElForm>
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
          <div class="section-header"><div><h3>打印设置</h3><p>设置收费小票的标题、页脚和纸张宽度</p></div></div>
          <ElForm label-position="top" class="settings-form">
            <div class="form-grid">
              <ElFormItem label="小票标题"><ElInput v-model="printing.receipt_title" :disabled="!canEdit" maxlength="80" placeholder="默认使用诊所名称" /></ElFormItem>
              <ElFormItem label="纸张宽度"><ElSelect v-model="printing.receipt_paper" :disabled="!canEdit"><ElOption label="58 毫米" value="58mm" /><ElOption label="80 毫米" value="80mm" /></ElSelect></ElFormItem>
              <ElFormItem label="页脚文字" class="full-width"><ElInput v-model="printing.receipt_footer" :disabled="!canEdit" maxlength="200" show-word-limit /></ElFormItem>
            </div>
            <div v-if="canEdit" class="form-actions"><ElButton type="primary" :loading="saving === 'printing'" @click="savePrinting">保存打印设置</ElButton></div>
          </ElForm>
        </template>
      </main>
    </div>
  </div>
</template>

<style scoped lang="scss">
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
    grid-template-columns: 220px minmax(0, 1fr);
    gap: 14px;
    min-height: 0;
    flex: 1;
  }
  .settings-nav {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 12px;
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
  .embedded-content { padding: 0; }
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
    }
    .settings-nav {
      flex-direction: row;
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
