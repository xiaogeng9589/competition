<template>
  <div class="page-content platform-organizations">
    <ElTabs v-model="activeTab" @tab-change="handleTabChange">
      <ElTabPane :label="t('platform.organizationsTab')" name="organizations">
        <div class="toolbar">
          <ElInput
            v-model="keyword"
            clearable
            :placeholder="t('platform.searchPlaceholder')"
            @keyup.enter="loadOrganizations"
          />
          <ElButton type="primary" @click="loadOrganizations">{{ t('common.search') }}</ElButton>
        </div>
        <ElTable v-loading="organizationLoading" :data="organizations">
          <ElTableColumn prop="name" :label="t('platform.organizationName')" min-width="180" />
          <ElTableColumn :label="t('platform.owner')" min-width="140">
            <template #default="{ row }">{{ row.owner?.real_name || '-' }}</template>
          </ElTableColumn>
          <ElTableColumn :label="t('platform.edition')" width="120">
            <template #default="{ row }">
              <ElTag>{{ row.subscription?.edition?.name || '-' }}</ElTag>
            </template>
          </ElTableColumn>
          <ElTableColumn label="服务状态" width="110">
            <template #default="{ row }">
              <ElTag :type="row.service_status === 'read_only' ? 'danger' : 'success'">
                {{ row.service_status === 'read_only' ? '只读' : '正常' }}
              </ElTag>
            </template>
          </ElTableColumn>
          <ElTableColumn prop="clinics_count" :label="t('platform.clinicCount')" width="100" />
          <ElTableColumn :label="t('platform.expiry')" min-width="170">
            <template #default="{ row }">{{
              row.subscription?.expires_at || t('platform.permanent')
            }}</template>
          </ElTableColumn>
          <ElTableColumn :label="t('common.operation')" width="290" fixed="right">
            <template #default="{ row }">
              <ElButton
                v-if="canManageCredentials"
                type="primary"
                link
                @click="credentialDialog?.open(row.id)"
                >营业执照</ElButton
              >
              <ElButton type="primary" link @click="openSubscription(row.id)">
                {{ t('platform.authorize') }}
              </ElButton>
              <ElButton type="warning" link @click="changeStatus(row)">
                {{ row.service_status === 'read_only' ? '恢复服务' : '设为只读' }}
              </ElButton>
            </template>
          </ElTableColumn>
        </ElTable>
        <ElPagination
          v-model:current-page="organizationPage"
          :page-size="20"
          :total="organizationTotal"
          layout="prev, pager, next, total"
          @current-change="loadOrganizations"
        />
      </ElTabPane>

      <ElTabPane :label="t('platform.applicationsTab')" name="applications">
        <ElTable v-loading="applicationLoading" :data="applications">
          <ElTableColumn prop="clinic_name" :label="t('platform.clinicName')" min-width="180" />
          <ElTableColumn prop="user.real_name" :label="t('platform.applicant')" width="120" />
          <ElTableColumn prop="clinic_phone" :label="t('platform.phone')" width="140" />
          <ElTableColumn prop="clinic_address" :label="t('platform.address')" min-width="220" />
          <ElTableColumn :label="t('platform.status')" width="110">
            <template #default="{ row }">
              <ElTag :type="applicationStatusType(row.status)">
                {{ applicationStatusText(row.status) }}
              </ElTag>
            </template>
          </ElTableColumn>
          <ElTableColumn :label="t('common.operation')" width="170" fixed="right">
            <template #default="{ row }">
              <template v-if="row.status === 0">
                <ElButton type="success" link @click="review(row, 'approve')">{{
                  t('platform.approve')
                }}</ElButton>
                <ElButton type="danger" link @click="review(row, 'reject')">{{
                  t('platform.reject')
                }}</ElButton>
              </template>
              <span v-else>{{ row.review_remark || '-' }}</span>
            </template>
          </ElTableColumn>
        </ElTable>
      </ElTabPane>
    </ElTabs>

    <ClinicCredentialDialog ref="credentialDialog" />
    <ElDialog v-model="subscriptionVisible" :title="t('platform.subscriptionTitle')" width="560px">
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm v-if="subscriptionDetail" label-width="110px">
          <ElFormItem :label="t('platform.organizationName')">
            <span>{{ subscriptionDetail.organization.name }}</span>
          </ElFormItem>
          <ElFormItem :label="t('platform.edition')">
            <ElSelect v-model="subscriptionForm.edition_code" @change="syncEditionQuota">
              <ElOption
                v-for="edition in subscriptionDetail.editions"
                :key="edition.code"
                :label="edition.name"
                :value="edition.code"
              />
            </ElSelect>
          </ElFormItem>
          <ElFormItem :label="t('platform.maxClinics')">
            <ElInputNumber
              v-model="subscriptionForm.max_clinics"
              :min="subscriptionForm.edition_code === 'SOLO' ? 1 : 2"
              :disabled="subscriptionForm.edition_code === 'SOLO'"
            />
          </ElFormItem>
          <ElFormItem :label="t('platform.primaryClinic')">
            <ElSelect v-model="subscriptionForm.primary_clinic_id">
              <ElOption
                v-for="clinic in subscriptionDetail.organization.clinics"
                :key="clinic.id"
                :label="clinic.name"
                :value="clinic.id"
              />
            </ElSelect>
          </ElFormItem>
          <ElFormItem :label="t('platform.period')">
            <ElDatePicker
              v-model="subscriptionForm.period"
              type="datetimerange"
              value-format="YYYY-MM-DD HH:mm:ss"
              :start-placeholder="t('platform.startsAt')"
              :end-placeholder="t('platform.expiresAt')"
            />
          </ElFormItem>
          <ElFormItem label="调整理由">
            <ElInput v-model="subscriptionForm.reason" type="textarea" :rows="2" maxlength="500" />
          </ElFormItem> </ElForm
      ></ElScrollbar>
      <template #footer>
        <ElButton @click="subscriptionVisible = false">{{ t('common.cancel') }}</ElButton>
        <ElButton type="primary" :loading="saving" @click="saveSubscription">{{
          t('common.confirm')
        }}</ElButton>
      </template>
    </ElDialog>

    <ElDialog
      v-model="reviewVisible"
      :title="reviewAction === 'approve' ? t('platform.approve') : t('platform.reject')"
      width="480px"
    >
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElInput
          v-model="reviewRemark"
          type="textarea"
          :rows="4"
          :placeholder="t('platform.reviewRemark')"
        />
        <ElFormItem v-if="reviewAction === 'approve'" label="试用期限" class="trial-field">
          <ElRadioGroup v-model="trialMonths">
            <ElRadioButton :value="1">1 个月</ElRadioButton>
            <ElRadioButton :value="2">2 个月</ElRadioButton>
            <ElRadioButton :value="3">3 个月</ElRadioButton>
          </ElRadioGroup>
        </ElFormItem></ElScrollbar
      >
      <template #footer>
        <ElButton @click="reviewVisible = false">{{ t('common.cancel') }}</ElButton>
        <ElButton
          :type="reviewAction === 'approve' ? 'success' : 'danger'"
          :loading="saving"
          @click="submitReview"
        >
          {{ t('common.confirm') }}
        </ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import ClinicCredentialDialog from './components/ClinicCredentialDialog.vue'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  const credentialDialog = ref<InstanceType<typeof ClinicCredentialDialog>>()
  const workspace = useWorkspaceStore()
  const canManageCredentials = computed(() =>
    workspace.permissions.includes('PLATFORM_APPLICATION_REVIEW')
  )
  import { useI18n } from 'vue-i18n'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import {
    fetchClinicApplications,
    fetchPlatformOrganizations,
    fetchPlatformSubscription,
    fetchReviewClinicApplication,
    fetchUpdatePlatformSubscription,
    fetchUpdateOrganizationStatus,
    type ClinicApplication,
    type PlatformOrganization,
    type PlatformSubscriptionDetail
  } from '@/api/platform'

  defineOptions({ name: 'PlatformOrganizations' })

  const { t } = useI18n()
  const activeTab = ref('organizations')
  const keyword = ref('')
  const organizations = ref<PlatformOrganization[]>([])
  const organizationLoading = ref(false)
  const organizationPage = ref(1)
  const organizationTotal = ref(0)
  const applications = ref<ClinicApplication[]>([])
  const applicationLoading = ref(false)
  const subscriptionVisible = ref(false)
  const subscriptionDetail = ref<PlatformSubscriptionDetail | null>(null)
  const selectedOrganizationId = ref(0)
  const saving = ref(false)
  const subscriptionForm = reactive<{
    edition_code: 'SOLO' | 'MULTI_CLINIC'
    max_clinics: number
    primary_clinic_id: number
    period: [string, string] | []
    reason: string
  }>({ edition_code: 'SOLO', max_clinics: 1, primary_clinic_id: 0, period: [], reason: '' })
  const reviewVisible = ref(false)
  const reviewAction = ref<'approve' | 'reject'>('approve')
  const reviewApplication = ref<ClinicApplication | null>(null)
  const reviewRemark = ref('')
  const trialMonths = ref<1 | 2 | 3>(1)

  async function loadOrganizations(): Promise<void> {
    organizationLoading.value = true
    try {
      const data = await fetchPlatformOrganizations({
        page: organizationPage.value,
        size: 20,
        keyword: keyword.value || undefined
      })
      organizations.value = data.list
      organizationTotal.value = data.total
    } finally {
      organizationLoading.value = false
    }
  }

  async function loadApplications(): Promise<void> {
    applicationLoading.value = true
    try {
      const data = await fetchClinicApplications({ page: 1, size: 100 })
      applications.value = data.list
    } finally {
      applicationLoading.value = false
    }
  }

  async function openSubscription(id: number): Promise<void> {
    selectedOrganizationId.value = id
    const data = await fetchPlatformSubscription(id)
    subscriptionDetail.value = data
    subscriptionForm.edition_code = data.edition?.configured_code || 'SOLO'
    subscriptionForm.max_clinics = data.edition?.max_clinics || 1
    subscriptionForm.primary_clinic_id =
      data.organization.primary_clinic?.id || data.organization.clinics[0]?.id || 0
    subscriptionForm.period =
      data.edition?.starts_at && data.edition?.expires_at
        ? [data.edition.starts_at, data.edition.expires_at]
        : []
    subscriptionForm.reason = ''
    subscriptionVisible.value = true
  }

  function syncEditionQuota(): void {
    if (subscriptionForm.edition_code === 'SOLO') subscriptionForm.max_clinics = 1
    else subscriptionForm.max_clinics = Math.max(2, subscriptionForm.max_clinics)
  }

  async function saveSubscription(): Promise<void> {
    if (!subscriptionForm.reason.trim()) {
      ElMessage.warning('请填写调整理由')
      return
    }
    saving.value = true
    try {
      await fetchUpdatePlatformSubscription(selectedOrganizationId.value, {
        edition_code: subscriptionForm.edition_code,
        max_clinics: subscriptionForm.max_clinics,
        primary_clinic_id: subscriptionForm.primary_clinic_id,
        starts_at: subscriptionForm.period[0] || null,
        expires_at: subscriptionForm.period[1] || null,
        reason: subscriptionForm.reason.trim()
      })
      ElMessage.success(t('platform.saveSuccess'))
      subscriptionVisible.value = false
      await loadOrganizations()
    } finally {
      saving.value = false
    }
  }

  function review(application: ClinicApplication, action: 'approve' | 'reject'): void {
    reviewApplication.value = application
    reviewAction.value = action
    reviewRemark.value = ''
    trialMonths.value = 1
    reviewVisible.value = true
  }

  async function submitReview(): Promise<void> {
    if (!reviewApplication.value) return
    if (reviewAction.value === 'reject' && !reviewRemark.value.trim()) {
      ElMessage.warning(t('platform.rejectRemarkRequired'))
      return
    }
    saving.value = true
    try {
      await fetchReviewClinicApplication(
        reviewApplication.value.id,
        reviewAction.value,
        reviewRemark.value || undefined,
        trialMonths.value
      )
      ElMessage.success(t('platform.reviewSuccess'))
      reviewVisible.value = false
      await Promise.all([loadApplications(), loadOrganizations()])
    } finally {
      saving.value = false
    }
  }

  async function changeStatus(row: PlatformOrganization): Promise<void> {
    const next = row.service_status === 'read_only' ? 'active' : 'read_only'
    const { value } = await ElMessageBox.prompt(
      '请输入本次服务状态调整理由',
      next === 'read_only' ? '暂停服务' : '恢复服务',
      {
        inputPattern: /\S+/,
        inputErrorMessage: '理由不能为空'
      }
    )
    await fetchUpdateOrganizationStatus(row.id, { service_status: next, reason: value })
    ElMessage.success('服务状态已更新')
    await loadOrganizations()
  }

  function applicationStatusText(status: number): string {
    return [t('platform.pending'), t('platform.approved'), t('platform.rejected')][status] || '-'
  }

  function applicationStatusType(status: number): 'warning' | 'success' | 'danger' {
    return status === 0 ? 'warning' : status === 1 ? 'success' : 'danger'
  }

  function handleTabChange(name: string | number): void {
    if (name === 'applications') void loadApplications()
  }

  onMounted(() => {
    void Promise.all([loadOrganizations(), loadApplications()])
  })
</script>

<style scoped lang="scss">
  .platform-organizations {
    .toolbar {
      display: flex;
      gap: 12px;
      width: 420px;
      margin-bottom: 16px;
    }

    :deep(.el-pagination) {
      justify-content: flex-end;
      margin-top: 16px;
    }

    .trial-field {
      margin-top: 16px;
    }
  }
</style>
