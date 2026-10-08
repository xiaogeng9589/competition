<template>
  <div class="page-content subscriptions-page">
    <div class="page-heading"
      ><div
        ><h2>{{ expiryMode ? '到期与续期中心' : '诊所与订阅管理' }}</h2
        ><p>查看套餐、有效期和功能授权，管理诊所的软件服务。</p></div
      ><ElButton @click="load">刷新</ElButton></div
    >
    <div class="art-card toolbar">
      <ElInput
        v-model="filters.keyword"
        placeholder="搜索诊所名称"
        clearable
        @keyup.enter="search"
      />
      <ElSelect v-model="filters.state" placeholder="订阅状态" clearable
        ><ElOption v-for="(label, key) in stateLabels" :key="key" :label="label" :value="key"
      /></ElSelect>
      <ElSelect v-model="filters.plan_id" placeholder="套餐" clearable
        ><ElOption v-for="plan in plans" :key="plan.id" :label="plan.name" :value="plan.id"
      /></ElSelect>
      <ElSelect v-model="filters.expiring_days" placeholder="到期范围" clearable
        ><ElOption label="7 天内到期" :value="7" /><ElOption
          label="30 天内到期"
          :value="30" /><ElOption label="90 天内到期" :value="90"
      /></ElSelect>
      <ElSelect v-model="filters.service_status" placeholder="服务状态" clearable
        ><ElOption label="正常" value="active" /><ElOption label="人工只读" value="read_only"
      /></ElSelect>
      <ElButton type="primary" @click="search">查询</ElButton
      ><ElButton @click="reset">重置</ElButton>
    </div>
    <div class="art-card table-panel" v-loading="loading">
      <ElAlert v-if="loadError" title="加载失败，请重试" type="error" :closable="false" show-icon />
      <ElTable :data="rows" empty-text="暂无符合条件的诊所">
        <ElTableColumn label="诊所" min-width="180"
          ><template #default="{ row }"
            ><strong>{{ row.name }}</strong
            ><div class="muted">{{ row.customer_code }}</div></template
          ></ElTableColumn
        >
        <ElTableColumn label="套餐" min-width="150"
          ><template #default="{ row }"
            >{{ row.plan_name || '未开通'
            }}<span v-if="row.plan_version" class="muted">
              · V{{ row.plan_version }}</span
            ></template
          ></ElTableColumn
        >
        <ElTableColumn label="订阅状态" width="105"
          ><template #default="{ row }"
            ><ElTag :type="stateTone(row.subscription_state)">{{
              stateLabels[row.subscription_state as SubscriptionState]
            }}</ElTag></template
          ></ElTableColumn
        >
        <ElTableColumn label="授权来源" width="110"
          ><template #default="{ row }">{{ sourceLabel(row.source) }}</template></ElTableColumn
        >
        <ElTableColumn prop="starts_at" label="生效时间" width="170" />
        <ElTableColumn label="到期时间" width="170"
          ><template #default="{ row }">{{
            row.permanent ? '长期有效' : row.expires_at || '—'
          }}</template></ElTableColumn
        >
        <ElTableColumn label="剩余" width="90"
          ><template #default="{ row }">{{
            row.remaining_days === null ? '—' : `${row.remaining_days} 天`
          }}</template></ElTableColumn
        >
        <ElTableColumn label="服务状态" width="100"
          ><template #default="{ row }">{{
            row.service_status === 'read_only'
              ? '人工只读'
              : ['active', 'trial'].includes(row.subscription_state)
                ? '正常'
                : '只读'
          }}</template></ElTableColumn
        >
        <ElTableColumn label="操作" width="150" fixed="right"
          ><template #default="{ row }"
            ><ElButton link type="primary" @click="openDetail(row.id)">详情与授权</ElButton
            ><ElButton
              v-if="canEdit && row.subscription_state !== 'unopened' && !row.permanent"
              link
              type="success"
              @click="openChange(row, 'renew')"
              >续期</ElButton
            ></template
          ></ElTableColumn
        >
      </ElTable>
      <ElPagination
        v-model:current-page="page"
        :page-size="20"
        :total="total"
        layout="total, prev, pager, next"
        @current-change="load"
      />
    </div>

    <ElDrawer v-model="detailVisible" title="诊所订阅详情" size="720px" destroy-on-close>
      <ElScrollbar height="100%" view-style="height: 100%"
        ><div v-loading="detailLoading">
          <ElAlert
            v-if="detailError"
            title="详情加载失败，请关闭后重试"
            type="error"
            :closable="false"
          />
          <template v-if="detail">
            <ElDescriptions :column="2" border>
              <ElDescriptionsItem label="诊所">{{ detail.organization.name }}</ElDescriptionsItem
              ><ElDescriptionsItem label="客户编号">{{
                detail.organization.customer_code
              }}</ElDescriptionsItem>
              <ElDescriptionsItem label="服务联系人">{{
                detail.organization.owner_name || '—'
              }}</ElDescriptionsItem
              ><ElDescriptionsItem label="联系方式">{{
                detail.organization.contact || '—'
              }}</ElDescriptionsItem>
              <ElDescriptionsItem label="套餐"
                >{{ detail.organization.plan_name || '未开通' }}
                <span v-if="detail.organization.plan_version"
                  >V{{ detail.organization.plan_version }}</span
                ></ElDescriptionsItem
              ><ElDescriptionsItem label="订阅状态">{{
                stateLabels[detail.organization.subscription_state]
              }}</ElDescriptionsItem>
              <ElDescriptionsItem label="生效时间">{{
                detail.organization.starts_at || '—'
              }}</ElDescriptionsItem
              ><ElDescriptionsItem label="到期时间">{{
                detail.organization.permanent ? '长期有效' : detail.organization.expires_at || '—'
              }}</ElDescriptionsItem>
              <ElDescriptionsItem
                v-if="detail.organization.service_lock_reason"
                label="人工只读原因"
                :span="2"
                >{{ detail.organization.service_lock_reason }}</ElDescriptionsItem
              >
            </ElDescriptions>
            <div class="actions" v-if="canEdit">
              <ElButton
                v-if="!detail.subscription"
                type="primary"
                @click="openChange(detail.organization, 'open')"
                >开通套餐</ElButton
              >
              <template v-else
                ><ElButton type="primary" @click="openChange(detail.organization, 'switch')"
                  >更换套餐</ElButton
                ><ElButton
                  v-if="!detail.organization.permanent"
                  @click="openChange(detail.organization, 'renew')"
                  >续期</ElButton
                ><ElButton @click="openChange(detail.organization, 'adjust')">调整有效期</ElButton
                ><ElButton
                  @click="
                    openChange(
                      detail.organization,
                      detail.subscription.status === 0 ? 'resume' : 'pause'
                    )
                  "
                  >{{ detail.subscription.status === 0 ? '恢复订阅' : '暂停订阅' }}</ElButton
                ></template
              >
              <ElButton
                v-if="!detail.subscription || detail.organization.source === 'trial'"
                @click="openChange(detail.organization, 'trial')"
                >设置试用</ElButton
              >
            </div>
            <div class="actions"
              ><ElButton v-if="canStatus" @click="changeService">{{
                detail.organization.service_status === 'read_only' ? '解除人工只读' : '设为人工只读'
              }}</ElButton
              ><ElButton v-if="canEdit" @click="reminder">记录到期跟进</ElButton
              ><ElButton
                v-if="canAudit"
                @click="
                  router.push({
                    path: '/platform/subscription-audit',
                    query: { organization_id: detail.organization.id }
                  })
                "
                >查看授权记录</ElButton
              ></div
            >
            <h3>套餐包含的功能</h3
            ><div class="feature-tags"
              ><ElTag v-for="code in detail.base_features" :key="code">{{
                featureName(code)
              }}</ElTag
              ><span v-if="!detail.base_features.length" class="muted">尚未开通套餐</span></div
            >
            <h3>当前可见功能</h3
            ><p class="muted">员工还需要对应岗位权限；暂停、未生效或到期时仅允许历史数据查看。</p
            ><div class="feature-tags"
              ><ElTag v-for="code in detail.enabled_features" :key="code" type="success">{{
                featureName(code)
              }}</ElTag></div
            >
            <div class="section-heading"
              ><h3>临时功能授权</h3
              ><ElButton
                v-if="canGrant && detail.subscription"
                type="primary"
                size="small"
                @click="openGrant"
                >添加授权</ElButton
              ></div
            >
            <ElTable :data="detail.grants" empty-text="暂无临时授权"
              ><ElTableColumn prop="name" label="功能" width="120" /><ElTableColumn
                prop="starts_at"
                label="生效时间"
                width="165"
              /><ElTableColumn prop="expires_at" label="到期时间" width="165" /><ElTableColumn
                label="状态"
                width="90"
                ><template #default="{ row }">{{ grantState(row) }}</template></ElTableColumn
              ><ElTableColumn label="操作"
                ><template #default="{ row }"
                  ><ElButton
                    v-if="canGrant && !row.revoked_at && grantState(row) !== '已到期'"
                    link
                    type="danger"
                    @click="revoke(row)"
                    >撤销</ElButton
                  ></template
                ></ElTableColumn
              ></ElTable
            >
          </template>
        </div></ElScrollbar
      >
    </ElDrawer>

    <ElDialog v-model="changeVisible" :title="eventLabels[changeForm.action]" width="580px">
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm label-width="100px">
          <ElFormItem label="诊所">{{ selected?.name }}</ElFormItem>
          <template v-if="['open', 'switch', 'trial'].includes(changeForm.action)">
            <ElFormItem label="套餐"
              ><ElSelect v-model="changeForm.plan_id" placeholder="选择已上架的单店套餐"
                ><ElOption
                  v-for="plan in availablePlans"
                  :key="plan.id"
                  :label="`${plan.name} · V${plan.versions[0]?.version}`"
                  :value="plan.id" /></ElSelect
            ></ElFormItem>
            <ElAlert
              v-if="selectedPlan"
              :title="`新授权功能：${selectedPlan.feature_codes.map(featureName).join('、')}`"
              type="info"
              :closable="false"
            />
            <ElAlert
              v-if="changeForm.action === 'switch'"
              title="更换套餐保留原有效期和暂停状态，续期请单独操作。"
              type="warning"
              :closable="false"
            />
          </template>
          <ElFormItem v-if="['renew', 'trial'].includes(changeForm.action)" label="增加时长"
            ><ElInputNumber v-model="changeForm.months" :min="1" :max="36" />
            <span>个月</span></ElFormItem
          >
          <ElFormItem
            v-if="['open', 'trial', 'adjust'].includes(changeForm.action)"
            label="生效时间"
            ><ElDatePicker
              v-model="changeForm.starts_at"
              type="datetime"
              value-format="YYYY-MM-DD HH:mm:ss"
              placeholder="默认立即生效"
          /></ElFormItem>
          <template v-if="['open', 'adjust'].includes(changeForm.action)"
            ><ElFormItem label="永久授权"><ElSwitch v-model="changeForm.permanent" /></ElFormItem
            ><ElFormItem
              v-if="changeForm.action === 'adjust' && !changeForm.permanent"
              label="到期时间"
              ><ElDatePicker
                v-model="changeForm.expires_at"
                type="datetime"
                value-format="YYYY-MM-DD HH:mm:ss" /></ElFormItem
          ></template>
          <ElFormItem label="调整原因" required
            ><ElInput
              v-model="changeForm.reason"
              type="textarea"
              :rows="3"
              maxlength="500"
              show-word-limit
          /></ElFormItem>
        </ElForm>
        <ElAlert
          title="续期不会解除人工只读限制；所有变更都会记录修改前后内容。"
          type="info"
          :closable="false"
      /></ElScrollbar>
      <template #footer
        ><ElButton @click="changeVisible = false">取消</ElButton
        ><ElButton type="primary" :loading="saving" @click="saveChange"
          >确认保存</ElButton
        ></template
      >
    </ElDialog>
    <ElDialog v-model="grantVisible" title="添加临时功能授权" width="520px"
      ><ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm label-width="100px"
          ><ElFormItem label="功能"
            ><ElSelect v-model="grantForm.feature_code"
              ><ElOption
                v-for="feature in features.filter(
                  (f) =>
                    !requiredFeatures.includes(f.code) && !detail?.base_features.includes(f.code)
                )"
                :key="feature.code"
                :label="feature.name"
                :value="feature.code" /></ElSelect></ElFormItem
          ><ElFormItem label="生效时间"
            ><ElDatePicker
              v-model="grantForm.starts_at"
              type="datetime"
              value-format="YYYY-MM-DD HH:mm:ss"
              placeholder="默认立即生效" /></ElFormItem
          ><ElFormItem label="到期时间" required
            ><ElDatePicker
              v-model="grantForm.expires_at"
              type="datetime"
              value-format="YYYY-MM-DD HH:mm:ss" /></ElFormItem
          ><ElFormItem label="授权原因" required
            ><ElInput
              v-model="grantForm.reason"
              type="textarea"
              maxlength="500" /></ElFormItem></ElForm></ElScrollbar
      ><template #footer
        ><ElButton @click="grantVisible = false">取消</ElButton
        ><ElButton type="primary" :loading="saving" @click="saveGrant">保存授权</ElButton></template
      ></ElDialog
    >
  </div>
</template>

<script setup lang="ts">
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchUpdateOrganizationStatus } from '@/api/platform'
  import {
    getSubscriptions,
    getSubscriptionDetail,
    getServicePlans,
    changeSubscription,
    grantFeature,
    revokeFeature,
    recordReminder,
    stateLabels,
    eventLabels,
    type SubscriptionState,
    type SubscriptionRow,
    type SubscriptionDetail,
    type SubscriptionFilters,
    type SubscriptionChange,
    type ServicePlan,
    type Feature,
    type FeatureGrant
  } from '@/api/platform-subscriptions'
  defineOptions({ name: 'PlatformSubscriptions' })
  const route = useRoute(),
    router = useRouter(),
    workspace = useWorkspaceStore()
  const canEdit = computed(() => workspace.buttons.includes('PLATFORM_SUBSCRIPTION_EDIT'))
  const canGrant = computed(() => workspace.buttons.includes('PLATFORM_FEATURE_GRANT'))
  const canStatus = computed(() => workspace.buttons.includes('PLATFORM_ORGANIZATION_STATUS'))
  const canAudit = computed(() => workspace.permissions.includes('PLATFORM_AUDIT_VIEW'))
  const expiryMode = computed(() => route.path === '/platform/expiry')
  const filters = reactive<SubscriptionFilters>({
    keyword: '',
    state: '',
    expiring_days: expiryMode.value ? 30 : undefined
  })
  const page = ref(1),
    total = ref(0),
    loading = ref(false),
    loadError = ref(false),
    rows = ref<SubscriptionRow[]>([])
  const plans = ref<ServicePlan[]>([]),
    features = ref<Feature[]>([]),
    requiredFeatures = ref<string[]>([])
  const detailVisible = ref(false),
    detailLoading = ref(false),
    detailError = ref(false),
    detail = ref<SubscriptionDetail | null>(null)
  const changeVisible = ref(false),
    grantVisible = ref(false),
    saving = ref(false),
    selected = ref<SubscriptionRow | null>(null)
  const changeForm = reactive<SubscriptionChange>({
    action: 'renew',
    reason: '',
    months: 12,
    permanent: false
  })
  const grantForm = reactive({ feature_code: '', starts_at: '', expires_at: '', reason: '' })
  const availablePlans = computed(() =>
    plans.value.filter((p) => p.status === 1 && p.edition.code === 'SOLO' && p.versions.length)
  )
  const selectedPlan = computed(
    () => availablePlans.value.find((p) => p.id === changeForm.plan_id)?.versions[0]
  )
  const featureName = (code: string) => features.value.find((f) => f.code === code)?.name || code
  const sources: Record<string, string> = {
    trial: '试用',
    paid: '付费',
    manual: '人工授权',
    legacy_manual: '历史授权'
  }
  const sourceLabel = (source: string | null) => sources[source || ''] || '—'
  const stateTone = (state: SubscriptionState) =>
    state === 'active'
      ? 'success'
      : state === 'trial' || state === 'scheduled'
        ? 'warning'
        : state === 'expired' || state === 'paused'
          ? 'danger'
          : 'info'
  function grantState(grant: FeatureGrant) {
    if (grant.revoked_at) return '已撤销'
    if (new Date(grant.expires_at.replace(' ', 'T')).getTime() <= Date.now()) return '已到期'
    return new Date(grant.starts_at.replace(' ', 'T')).getTime() > Date.now() ? '未生效' : '有效'
  }
  let loadSequence = 0
  async function load() {
    const sequence = ++loadSequence
    loading.value = true
    loadError.value = false
    try {
      const response = await getSubscriptions({ ...filters, page: page.value, size: 20 })
      if (sequence === loadSequence) {
        rows.value = response.list
        total.value = response.total
      }
    } catch {
      if (sequence === loadSequence) {
        rows.value = []
        total.value = 0
        loadError.value = true
      }
    } finally {
      if (sequence === loadSequence) loading.value = false
    }
  }
  function search() {
    page.value = 1
    load()
  }
  function reset() {
    Object.assign(filters, {
      keyword: '',
      state: '',
      plan_id: undefined,
      service_status: '',
      expiring_days: expiryMode.value ? 30 : undefined
    })
    search()
  }
  async function openDetail(id: number) {
    detail.value = null
    detailError.value = false
    detailVisible.value = true
    detailLoading.value = true
    try {
      detail.value = await getSubscriptionDetail(id)
    } catch {
      detailError.value = true
    } finally {
      detailLoading.value = false
    }
  }
  function openChange(row: SubscriptionRow, action: string) {
    selected.value = row
    Object.assign(changeForm, {
      action,
      reason: '',
      plan_id: undefined,
      months: action === 'trial' ? 1 : 12,
      starts_at: action === 'adjust' ? row.starts_at || undefined : undefined,
      expires_at: row.expires_at || undefined,
      permanent: row.permanent
    })
    changeVisible.value = true
  }
  async function saveChange() {
    if (!selected.value || saving.value) return
    if (!changeForm.reason.trim()) return void ElMessage.warning('请填写调整原因')
    if (['open', 'switch', 'trial'].includes(changeForm.action) && !changeForm.plan_id)
      return void ElMessage.warning('请选择套餐')
    if (changeForm.action === 'adjust' && !changeForm.permanent && !changeForm.expires_at)
      return void ElMessage.warning('请选择到期时间')
    saving.value = true
    try {
      const result = await changeSubscription(selected.value.id, {
        ...changeForm,
        reason: changeForm.reason.trim()
      })
      if (detailVisible.value) detail.value = result
      changeVisible.value = false
      ElMessage.success('订阅授权已保存')
      await load()
    } finally {
      saving.value = false
    }
  }
  function openGrant() {
    Object.assign(grantForm, { feature_code: '', starts_at: '', expires_at: '', reason: '' })
    grantVisible.value = true
  }
  async function saveGrant() {
    if (!detail.value || saving.value) return
    if (!grantForm.feature_code || !grantForm.expires_at || !grantForm.reason.trim())
      return void ElMessage.warning('请选择功能、到期时间并填写原因')
    saving.value = true
    try {
      detail.value = await grantFeature(detail.value.organization.id, {
        ...grantForm,
        starts_at: grantForm.starts_at || undefined,
        reason: grantForm.reason.trim()
      })
      grantVisible.value = false
      ElMessage.success('临时授权已保存')
    } finally {
      saving.value = false
    }
  }
  async function reasonPrompt(title: string) {
    try {
      const result = await ElMessageBox.prompt('请输入原因或跟进内容', title, {
        inputType: 'textarea',
        inputValidator: (value) =>
          (!!value?.trim() && value.trim().length <= 500) || '请输入 1 至 500 字',
        confirmButtonText: '保存',
        cancelButtonText: '取消'
      })
      return result.value.trim()
    } catch {
      return null
    }
  }
  async function revoke(grant: FeatureGrant) {
    const reason = await reasonPrompt(`撤销${grant.name}授权`)
    if (!reason || !detail.value) return
    detail.value = await revokeFeature(detail.value.organization.id, grant.id, reason)
    ElMessage.success('临时授权已撤销')
  }
  async function changeService() {
    if (!detail.value) return
    const row = detail.value.organization
    const reason = await reasonPrompt(
      row.service_status === 'read_only' ? '解除人工只读' : '设为人工只读'
    )
    if (!reason) return
    await fetchUpdateOrganizationStatus(row.id, {
      service_status: row.service_status === 'read_only' ? 'active' : 'read_only',
      reason
    })
    await openDetail(row.id)
    await load()
    ElMessage.success('服务状态已更新')
  }
  async function reminder() {
    if (!detail.value) return
    const reason = await reasonPrompt('记录到期跟进')
    if (!reason) return
    await recordReminder(detail.value.organization.id, reason)
    ElMessage.success('跟进记录已保存')
  }
  watch(() => route.path, reset)
  onMounted(async () => {
    await load()
    const response = await getServicePlans()
    plans.value = response.list
    features.value = response.features
    requiredFeatures.value = response.required_features
  })
</script>

<style scoped lang="scss">
  .subscriptions-page {
    color: var(--el-text-color-primary);
  }

  .page-heading,
  .section-heading {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
  }

  h2 {
    margin: 0;
    font-size: 20px;
  }

  h3 {
    margin: 24px 0 12px;
    font-size: 15px;
  }

  .page-heading p,
  .muted {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    padding: 16px;
    margin: 16px 0;
  }

  .toolbar .el-input {
    width: 220px;
  }

  .toolbar .el-select {
    width: 150px;
  }

  .table-panel {
    padding: 16px;
  }

  .el-pagination {
    justify-content: flex-end;
    margin-top: 16px;
  }

  .feature-tags,
  .actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  .actions {
    margin-top: 16px;
  }

  .actions .el-button {
    margin-left: 0;
  }

  .el-alert {
    margin-bottom: 16px;
  }

  .el-form .el-select {
    width: 100%;
  }
</style>
