<template>
  <div class="platform-page subscriptions-page">
    <!-- 快捷状态筛选条 -->
    <div class="status-pills-bar">
      <button
        v-for="pill in quickStatusPills"
        :key="pill.key"
        type="button"
        class="status-pill art-card-xs"
        :class="{ 'is-active': isQuickPillActive(pill) }"
        @click="applyQuickPill(pill)"
      >
        <span class="pill-dot" :style="{ background: pill.color }" />
        <span class="pill-label">{{ pill.label }}</span>
        <strong class="pill-count">{{ pill.count }}</strong>
      </button>
    </div>

    <!-- 搜索与筛选工具栏 -->
    <div class="art-card-sm filter-bar">
      <ElInput
        v-model="filters.keyword"
        placeholder="搜索诊所名称"
        clearable
        class="w-220"
        @keyup.enter="search"
      >
        <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
      </ElInput>
      <ElSelect v-model="filters.state" placeholder="订阅状态" clearable class="w-140" @change="search">
        <ElOption v-for="(label, key) in stateLabels" :key="key" :label="label" :value="key" />
      </ElSelect>
      <ElSelect v-model="filters.plan_id" placeholder="所属套餐" clearable class="w-180" @change="search">
        <ElOption v-for="plan in plans" :key="plan.id" :label="plan.name" :value="plan.id" />
      </ElSelect>
      <ElSelect
        v-model="filters.expiring_days"
        placeholder="到期范围"
        clearable
        class="w-140"
        @change="search"
      >
        <ElOption label="7 天内到期" :value="7" />
        <ElOption label="30 天内到期" :value="30" />
        <ElOption label="90 天内到期" :value="90" />
      </ElSelect>
      <ElSelect
        v-model="filters.service_status"
        placeholder="服务状态"
        clearable
        class="w-130"
        @change="search"
      >
        <ElOption label="正常" value="active" />
        <ElOption label="人工只读" value="read_only" />
      </ElSelect>
      <div class="filter-actions">
        <ElButton type="primary" @click="search">查询</ElButton>
        <ElButton @click="reset">重置</ElButton>
        <ElButton :loading="loading" @click="reloadAll">刷新</ElButton>
      </div>
    </div>

    <!-- 诊所列表 -->
    <div class="art-card table-card" v-loading="loading">
      <ElAlert
        v-if="loadError"
        title="诊所订阅列表加载失败，请重试"
        type="error"
        :closable="false"
        show-icon
        class="mb-3"
      />
      <ElTable :data="rows" empty-text="暂无符合条件的诊所">
        <ElTableColumn label="诊所主体" min-width="210">
          <template #default="{ row }">
            <div class="clinic-cell">
              <strong class="clinic-name" @click="openDetail(row.id)">{{ row.name }}</strong>
              <div class="clinic-sub">
                <span class="code-chip">{{ row.customer_code }}</span>
                <span v-if="row.owner_name">{{ row.owner_name }}</span>
                <span v-if="row.contact">{{ row.contact }}</span>
              </div>
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn label="当前套餐" min-width="175">
          <template #default="{ row }">
            <div class="plan-cell">
              <span>{{ row.plan_name || '未开通' }}</span>
              <div class="plan-sub">
                <ElTag v-if="row.plan_version" size="small" effect="plain">V{{ row.plan_version }}</ElTag>
                <span class="muted">{{ sourceLabel(row.source) }}</span>
              </div>
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn label="订阅状态" width="105">
          <template #default="{ row }">
            <ElTag :type="stateTone(row.subscription_state)" effect="light">
              {{ stateLabels[row.subscription_state as SubscriptionState] }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn label="服务期限" min-width="195">
          <template #default="{ row }">
            <div class="expiry-cell">
              <span>{{ row.permanent ? '长期有效' : formatDate(row.expires_at) }}</span>
              <span v-if="!row.permanent && row.remaining_days !== null" class="days-pill" :class="daysTone(row)">
                {{ row.subscription_state === 'expired' ? '已到期' : `剩余 ${row.remaining_days} 天` }}
              </span>
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn label="服务状态" width="115">
          <template #default="{ row }">
            <ElTooltip
              v-if="row.service_status === 'read_only' && row.service_lock_reason"
              :content="row.service_lock_reason"
              placement="top"
            >
              <ElTag type="danger" effect="dark">人工只读</ElTag>
            </ElTooltip>
            <ElTag
              v-else-if="row.service_status === 'read_only'"
              type="danger"
              effect="dark"
            >
              人工只读
            </ElTag>
            <ElTag
              v-else-if="['active', 'trial'].includes(row.subscription_state)"
              type="success"
              effect="plain"
            >
              读写正常
            </ElTag>
            <ElTag v-else type="info" effect="plain">受限只读</ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn label="操作" width="220" fixed="right">
          <template #default="{ row }">
            <ElButton link type="primary" @click="openDetail(row.id)">详情工作台</ElButton>
            <ElButton
              v-if="canCredentials"
              link
              type="primary"
              @click="credentialDialog?.open(row.id)"
            >
              资质证照
            </ElButton>
            <ElButton
              v-if="canEdit && row.subscription_state !== 'unopened' && !row.permanent"
              link
              type="success"
              @click="openChange(row, 'renew')"
            >
              续期
            </ElButton>
          </template>
        </ElTableColumn>
      </ElTable>

      <div class="table-footer">
        <ElPagination
          v-model:current-page="page"
          :page-size="20"
          :total="total"
          layout="total, prev, pager, next"
          @current-change="load"
        />
      </div>
    </div>

    <!-- 诊所 360° 详情抽屉 -->
    <ElDrawer v-model="detailVisible" title="诊所 360° 订阅与客户档案" size="min(800px, 95vw)" destroy-on-close>
      <div v-loading="detailLoading" class="drawer-shell">
        <ElAlert
          v-if="detailError"
          title="诊所详情加载失败，请重试"
          type="error"
          :closable="false"
          show-icon
        />
        <template v-else-if="detail">
          <!-- 头部概要卡片 -->
          <div class="drawer-hero">
            <div class="hero-left">
              <div class="hero-name-row">
                <h3>{{ detail.organization.name }}</h3>
                <span class="code-chip">{{ detail.organization.customer_code }}</span>
                <ElTag :type="stateTone(detail.organization.subscription_state)" size="small">
                  {{ stateLabels[detail.organization.subscription_state] }}
                </ElTag>
                <ElTag
                  v-if="detail.organization.service_status === 'read_only'"
                  type="danger"
                  size="small"
                  effect="dark"
                >
                  人工只读
                </ElTag>
              </div>
              <p class="hero-meta">
                联系人：{{ detail.organization.owner_name || '—' }}（{{ detail.organization.contact || '—' }}） ·
                当前套餐：{{ detail.organization.plan_name || '未开通' }}
                <template v-if="detail.organization.plan_version">
                  V{{ detail.organization.plan_version }}
                </template>
              </p>
            </div>
            <div class="hero-right">
              <ElButton
                v-if="canCredentials"
                size="small"
                @click="credentialDialog?.open(detail.organization.id)"
              >
                <ArtSvgIcon icon="ri:award-line" class="mr-1" />
                营业执照
              </ElButton>
              <ElButton
                v-if="canEdit && !detail.organization.permanent && detail.subscription"
                type="primary"
                size="small"
                @click="openChange(detail.organization, 'renew')"
              >
                立即续期
              </ElButton>
            </div>
          </div>

          <ElTabs v-model="drawerTab" class="drawer-tabs">
            <!-- Tab 1: 授权概览 -->
            <ElTabPane label="授权与功能" name="overview">
              <ElScrollbar max-height="calc(100dvh - 260px)">
                <div class="tab-body">
                  <ElAlert
                    v-if="detail.organization.service_lock_reason"
                    :title="`人工只读原因：${detail.organization.service_lock_reason}`"
                    type="warning"
                    :closable="false"
                    show-icon
                    class="mb-4"
                  />

                  <ElDescriptions :column="2" border size="small">
                    <ElDescriptionsItem label="授权来源">
                      {{ sourceLabel(detail.organization.source) }}
                    </ElDescriptionsItem>
                    <ElDescriptionsItem label="剩余天数">
                      {{
                        detail.organization.permanent
                          ? '长期有效'
                          : detail.organization.remaining_days === null
                            ? '—'
                            : `${detail.organization.remaining_days} 天`
                      }}
                    </ElDescriptionsItem>
                    <ElDescriptionsItem label="生效时间">
                      {{ detail.organization.starts_at || '—' }}
                    </ElDescriptionsItem>
                    <ElDescriptionsItem label="到期时间">
                      {{
                        detail.organization.permanent
                          ? '长期有效'
                          : detail.organization.expires_at || '—'
                      }}
                    </ElDescriptionsItem>
                  </ElDescriptions>

                  <div class="action-strip" v-if="canEdit || canStatus">
                    <template v-if="canEdit">
                      <ElButton
                        v-if="!detail.subscription"
                        type="primary"
                        size="small"
                        @click="openChange(detail.organization, 'open')"
                      >
                        开通套餐
                      </ElButton>
                      <template v-else>
                        <ElButton
                          type="primary"
                          plain
                          size="small"
                          @click="openChange(detail.organization, 'switch')"
                        >
                          更换套餐
                        </ElButton>
                        <ElButton size="small" @click="openChange(detail.organization, 'adjust')">
                          调整有效期
                        </ElButton>
                        <ElButton
                          size="small"
                          :type="detail.subscription.status === 0 ? 'success' : 'warning'"
                          plain
                          @click="
                            openChange(
                              detail.organization,
                              detail.subscription.status === 0 ? 'resume' : 'pause'
                            )
                          "
                        >
                          {{ detail.subscription.status === 0 ? '恢复订阅' : '暂停订阅' }}
                        </ElButton>
                      </template>
                      <ElButton
                        v-if="!detail.subscription || detail.organization.source === 'trial'"
                        size="small"
                        @click="openChange(detail.organization, 'trial')"
                      >
                        设置试用
                      </ElButton>
                      <ElButton size="small" @click="reminder">记录到期跟进</ElButton>
                    </template>
                    <ElButton
                      v-if="canStatus"
                      size="small"
                      :type="detail.organization.service_status === 'read_only' ? 'success' : 'danger'"
                      plain
                      @click="changeService"
                    >
                      {{
                        detail.organization.service_status === 'read_only'
                          ? '解除人工只读'
                          : '设为人工只读'
                      }}
                    </ElButton>
                  </div>

                  <div class="feature-block">
                    <h4>套餐基准功能（{{ detail.base_features.length }} 项）</h4>
                    <div class="feature-tags">
                      <ElTag v-for="code in detail.base_features" :key="code" effect="plain">
                        {{ featureName(code) }}
                      </ElTag>
                      <span v-if="!detail.base_features.length" class="muted">尚未开通套餐</span>
                    </div>
                  </div>

                  <div class="feature-block">
                    <h4>当前实时生效模块（{{ detail.enabled_features.length }} 项）</h4>
                    <p class="block-hint">
                      员工端菜单同时受岗位权限约束；订阅暂停、未生效或到期后自动切换历史只读。
                    </p>
                    <div class="feature-tags">
                      <ElTag
                        v-for="code in detail.enabled_features"
                        :key="code"
                        type="success"
                        effect="light"
                      >
                        {{ featureName(code) }}
                      </ElTag>
                    </div>
                  </div>
                </div>
              </ElScrollbar>
            </ElTabPane>

            <!-- Tab 2: 临时功能授权 -->
            <ElTabPane :label="`临时特权 (${detail.grants.length})`" name="grants">
              <div class="tab-toolbar">
                <span class="muted">向诊所定向临时开放套餐外的高级模块，到期自动回收。</span>
                <ElButton
                  v-if="canGrant && detail.subscription"
                  type="primary"
                  size="small"
                  @click="openGrant"
                >
                  添加临时授权
                </ElButton>
              </div>
              <ElTable :data="detail.grants" empty-text="暂无临时功能授权">
                <ElTableColumn prop="name" label="功能模块" width="120" />
                <ElTableColumn prop="starts_at" label="生效时间" width="160" />
                <ElTableColumn prop="expires_at" label="到期时间" width="160" />
                <ElTableColumn label="状态" width="88">
                  <template #default="{ row }">
                    <ElTag
                      size="small"
                      :type="
                        grantState(row) === '有效'
                          ? 'success'
                          : grantState(row) === '未生效'
                            ? 'warning'
                            : 'info'
                      "
                    >
                      {{ grantState(row) }}
                    </ElTag>
                  </template>
                </ElTableColumn>
                <ElTableColumn prop="reason" label="原因" min-width="140" show-overflow-tooltip />
                <ElTableColumn label="操作" width="76">
                  <template #default="{ row }">
                    <ElButton
                      v-if="canGrant && !row.revoked_at && grantState(row) !== '已到期'"
                      link
                      type="danger"
                      @click="revoke(row)"
                    >
                      撤销
                    </ElButton>
                  </template>
                </ElTableColumn>
              </ElTable>
            </ElTabPane>

            <!-- Tab 3: 客户跟进 CRM -->
            <ElTabPane :label="`客户跟进 (${customerNotes.length})`" name="notes">
              <ElScrollbar max-height="calc(100dvh - 260px)">
                <div class="tab-body">
                  <div v-if="canNotes" class="note-composer">
                    <div class="note-composer-row">
                      <ElSelect v-model="noteForm.stage" size="small" class="w-130">
                        <ElOption label="入驻实施" value="onboarding" />
                        <ElOption label="续费跟进" value="renewal" />
                        <ElOption label="资质合规" value="compliance" />
                        <ElOption label="增购升级" value="upsell" />
                        <ElOption label="日常维护" value="support" />
                      </ElSelect>
                      <ElDatePicker
                        v-model="noteForm.next_contact_at"
                        type="datetime"
                        size="small"
                        value-format="YYYY-MM-DD HH:mm:ss"
                        placeholder="下次跟进时间（选填）"
                      />
                    </div>
                    <ElInput
                      v-model="noteForm.content"
                      type="textarea"
                      :rows="2"
                      maxlength="1000"
                      placeholder="记录与诊所负责人的沟通进展、续费意向或培训事项..."
                    />
                    <div class="note-composer-actions">
                      <ElButton
                        type="primary"
                        size="small"
                        :loading="noteSaving"
                        @click="submitNote"
                      >
                        保存跟进记录
                      </ElButton>
                    </div>
                  </div>

                  <div v-loading="notesLoading" class="notes-timeline">
                    <ElEmpty
                      v-if="!notesLoading && !customerNotes.length"
                      :image-size="60"
                      description="暂无客户跟进记录"
                    />
                    <div v-for="note in customerNotes" :key="note.id" class="note-card">
                      <div class="note-head">
                        <ElTag size="small" effect="plain">{{ stageLabel(note.stage) }}</ElTag>
                        <span class="muted">
                          {{ note.creator_name || '平台运营' }} · {{ note.created_at }}
                        </span>
                      </div>
                      <p class="note-content">{{ note.content }}</p>
                      <div v-if="note.next_contact_at" class="note-next">
                        <ArtSvgIcon icon="ri:calendar-event-line" />
                        下次计划联系：{{ note.next_contact_at }}
                      </div>
                    </div>
                  </div>
                </div>
              </ElScrollbar>
            </ElTabPane>

            <!-- Tab 4: 本诊所变更日志 -->
            <ElTabPane :label="`变更审计 (${orgEvents.length})`" name="audit">
              <div class="tab-toolbar">
                <span class="muted">展示该诊所最近 15 条套餐、续期与状态审计记录。</span>
                <ElButton
                  v-if="canAudit"
                  link
                  type="primary"
                  @click="
                    router.push({
                      path: '/platform/subscription-audit',
                      query: { organization_id: detail.organization.id }
                    })
                  "
                >
                  前往完整审计中心
                </ElButton>
              </div>
              <ElTable v-loading="eventsLoading" :data="orgEvents" empty-text="暂无变更记录">
                <ElTableColumn prop="created_at" label="时间" width="165" />
                <ElTableColumn label="操作类型" width="120">
                  <template #default="{ row }">
                    <ElTag size="small" effect="plain">
                      {{ eventLabels[row.event_type] || row.event_type }}
                    </ElTag>
                  </template>
                </ElTableColumn>
                <ElTableColumn prop="actor_name" label="操作人" width="145" show-overflow-tooltip />
                <ElTableColumn prop="reason" label="变更说明" min-width="200" show-overflow-tooltip />
              </ElTable>
            </ElTabPane>
          </ElTabs>
        </template>
      </div>
    </ElDrawer>

    <!-- 营业执照审核弹窗 -->
    <ClinicCredentialDialog ref="credentialDialog" />

    <!-- 订阅变更弹窗 -->
    <ElDialog v-model="changeVisible" :title="eventLabels[changeForm.action]" width="560px">
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)">
        <ElForm label-width="96px">
          <ElFormItem label="目标诊所">
            <strong>{{ selected?.name }}</strong>
          </ElFormItem>
          <template v-if="['open', 'switch', 'trial'].includes(changeForm.action)">
            <ElFormItem label="选择套餐" required>
              <ElSelect v-model="changeForm.plan_id" placeholder="选择已上架的单店套餐" class="w-full">
                <ElOption
                  v-for="plan in availablePlans"
                  :key="plan.id"
                  :label="`${plan.name} · V${plan.versions[0]?.version}（¥${((plan.versions[0]?.price_cents || 0) / 100).toFixed(0)}/${plan.versions[0]?.duration_months}月）`"
                  :value="plan.id"
                />
              </ElSelect>
            </ElFormItem>
            <ElAlert
              v-if="selectedPlan"
              :title="`包含模块：${selectedPlan.feature_codes.map(featureName).join('、')}`"
              type="info"
              :closable="false"
              class="mb-3"
            />
            <ElAlert
              v-if="changeForm.action === 'switch'"
              title="更换套餐保留原服务有效期与暂停状态，如需延长有效期请单独续期。"
              type="warning"
              :closable="false"
              class="mb-3"
            />
          </template>
          <ElFormItem v-if="['renew', 'trial'].includes(changeForm.action)" label="增加时长">
            <ElInputNumber v-model="changeForm.months" :min="1" :max="36" />
            <span class="ml-2 muted">个月</span>
          </ElFormItem>
          <ElFormItem
            v-if="['open', 'trial', 'adjust'].includes(changeForm.action)"
            label="生效时间"
          >
            <ElDatePicker
              v-model="changeForm.starts_at"
              type="datetime"
              value-format="YYYY-MM-DD HH:mm:ss"
              placeholder="默认立即生效"
              class="w-full"
            />
          </ElFormItem>
          <template v-if="['open', 'adjust'].includes(changeForm.action)">
            <ElFormItem label="永久授权">
              <ElSwitch v-model="changeForm.permanent" />
            </ElFormItem>
            <ElFormItem
              v-if="changeForm.action === 'adjust' && !changeForm.permanent"
              label="到期时间"
              required
            >
              <ElDatePicker
                v-model="changeForm.expires_at"
                type="datetime"
                value-format="YYYY-MM-DD HH:mm:ss"
                class="w-full"
              />
            </ElFormItem>
          </template>
          <ElFormItem label="调整原因" required>
            <ElInput
              v-model="changeForm.reason"
              type="textarea"
              :rows="3"
              maxlength="500"
              show-word-limit
              placeholder="请输入本次授权变更的原因，将写入审计日志"
            />
          </ElFormItem>
        </ElForm>
        <ElAlert
          title="续期不会自动解除人工只读限制；所有变更均自动记录修改前后快照。"
          type="info"
          :closable="false"
        />
      </ElScrollbar>
      <template #footer>
        <ElButton @click="changeVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="saving" @click="saveChange">确认保存</ElButton>
      </template>
    </ElDialog>

    <!-- 临时功能授权弹窗 -->
    <ElDialog v-model="grantVisible" title="添加临时功能授权" width="500px">
      <ElForm label-width="96px">
        <ElFormItem label="授权模块" required>
          <ElSelect v-model="grantForm.feature_code" placeholder="选择套餐外功能模块" class="w-full">
            <ElOption
              v-for="feature in features.filter(
                (f) => !requiredFeatures.includes(f.code) && !detail?.base_features.includes(f.code)
              )"
              :key="feature.code"
              :label="feature.name"
              :value="feature.code"
            />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="生效时间">
          <ElDatePicker
            v-model="grantForm.starts_at"
            type="datetime"
            value-format="YYYY-MM-DD HH:mm:ss"
            placeholder="默认立即生效"
            class="w-full"
          />
        </ElFormItem>
        <ElFormItem label="到期时间" required>
          <ElDatePicker
            v-model="grantForm.expires_at"
            type="datetime"
            value-format="YYYY-MM-DD HH:mm:ss"
            class="w-full"
          />
        </ElFormItem>
        <ElFormItem label="授权原因" required>
          <ElInput v-model="grantForm.reason" type="textarea" :rows="3" maxlength="500" />
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="grantVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="saving" @click="saveGrant">保存授权</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { useSidebarBadgeStore } from '@/store/modules/sidebarBadge'
  import { fetchUpdateOrganizationStatus } from '@/api/platform'
  import {
    fetchPlatformCustomerNotes,
    fetchCreatePlatformCustomerNote,
    type PlatformCustomerNote
  } from '@/api/platform-commercial'
  import {
    getSubscriptions,
    getSubscriptionSummary,
    getSubscriptionDetail,
    getServicePlans,
    getSubscriptionEvents,
    changeSubscription,
    grantFeature,
    revokeFeature,
    recordReminder,
    stateLabels,
    eventLabels,
    type Summary,
    type SubscriptionState,
    type SubscriptionRow,
    type SubscriptionDetail,
    type SubscriptionFilters,
    type SubscriptionChange,
    type SubscriptionEvent,
    type ServicePlan,
    type Feature,
    type FeatureGrant
  } from '@/api/platform-subscriptions'
  import ClinicCredentialDialog from '../organizations/components/ClinicCredentialDialog.vue'

  defineOptions({ name: 'PlatformSubscriptions' })

  const route = useRoute()
  const router = useRouter()
  const workspace = useWorkspaceStore()
  const sidebarBadgeStore = useSidebarBadgeStore()
  const credentialDialog = ref<InstanceType<typeof ClinicCredentialDialog>>()

  const canEdit = computed(() => workspace.buttons.includes('PLATFORM_SUBSCRIPTION_EDIT'))
  const canGrant = computed(() => workspace.buttons.includes('PLATFORM_FEATURE_GRANT'))
  const canStatus = computed(() => workspace.buttons.includes('PLATFORM_ORGANIZATION_STATUS'))
  const canAudit = computed(() => workspace.permissions.includes('PLATFORM_AUDIT_VIEW'))
  const canCredentials = computed(() =>
    workspace.buttons.includes('PLATFORM_APPLICATION_REVIEW') ||
    workspace.permissions.includes('PLATFORM_APPLICATION_REVIEW')
  )
  const canNotes = computed(() => workspace.permissions.includes('PLATFORM_CUSTOMER_MANAGE'))

  const summary = ref<Summary | null>(null)
  const filters = reactive<SubscriptionFilters>({
    keyword: '',
    state: typeof route.query.state === 'string' ? route.query.state : '',
    expiring_days: undefined,
    service_status: ''
  })
  const page = ref(1)
  const total = ref(0)
  const loading = ref(false)
  const loadError = ref(false)
  const rows = ref<SubscriptionRow[]>([])
  const plans = ref<ServicePlan[]>([])
  const features = ref<Feature[]>([])
  const requiredFeatures = ref<string[]>([])

  const detailVisible = ref(false)
  const detailLoading = ref(false)
  const detailError = ref(false)
  const detail = ref<SubscriptionDetail | null>(null)
  const drawerTab = ref('overview')
  const customerNotes = ref<PlatformCustomerNote[]>([])
  const notesLoading = ref(false)
  const noteSaving = ref(false)
  const noteForm = reactive({ stage: 'renewal', content: '', next_contact_at: '' })
  const orgEvents = ref<SubscriptionEvent[]>([])
  const eventsLoading = ref(false)

  const changeVisible = ref(false)
  const grantVisible = ref(false)
  const saving = ref(false)
  const selected = ref<SubscriptionRow | null>(null)
  const changeForm = reactive<SubscriptionChange>({
    action: 'renew',
    reason: '',
    months: 12,
    permanent: false
  })
  const grantForm = reactive({ feature_code: '', starts_at: '', expires_at: '', reason: '' })

  interface QuickPill {
    key: string
    label: string
    count: number | string
    color: string
    state?: string
    service_status?: string
  }

  const quickStatusPills = computed<QuickPill[]>(() => [
    { key: 'all', label: '全部诊所', count: summary.value?.total ?? '—', color: '#64748b' },
    {
      key: 'active',
      label: '正式有效',
      count: summary.value?.active ?? '—',
      color: '#10b981',
      state: 'active'
    },
    {
      key: 'trial',
      label: '试用中',
      count: summary.value?.trial ?? '—',
      color: '#3b82f6',
      state: 'trial'
    },
    {
      key: 'expired',
      label: '已到期',
      count: summary.value?.expired ?? '—',
      color: '#ef4444',
      state: 'expired'
    },
    {
      key: 'paused',
      label: '已暂停',
      count: summary.value?.paused ?? '—',
      color: '#f59e0b',
      state: 'paused'
    },
    {
      key: 'read_only',
      label: '人工只读',
      count: summary.value?.read_only ?? '—',
      color: '#dc2626',
      service_status: 'read_only'
    }
  ])

  function isQuickPillActive(pill: QuickPill) {
    if (pill.key === 'all') return !filters.state && !filters.service_status
    if (pill.service_status) return filters.service_status === pill.service_status
    return filters.state === pill.state && !filters.service_status
  }

  function applyQuickPill(pill: QuickPill) {
    filters.state = pill.state || ''
    filters.service_status = pill.service_status || ''
    search()
  }

  const availablePlans = computed(() =>
    plans.value.filter((p) => p.status === 1 && p.edition.code === 'SOLO' && p.versions.length)
  )
  const selectedPlan = computed(
    () => availablePlans.value.find((p) => p.id === changeForm.plan_id)?.versions[0]
  )
  const featureName = (code: string) =>
    features.value.find((f) => f.code === code)?.name ||
    (code === 'MULTI_CLINIC' ? '多门店管理' : code)
  const sources: Record<string, string> = {
    trial: '试用',
    paid: '付费',
    manual: '人工授权',
    legacy_manual: '历史授权'
  }
  const sourceLabel = (source: string | null) => sources[source || ''] || '—'
  const stageLabels: Record<string, string> = {
    onboarding: '入驻实施',
    renewal: '续费跟进',
    compliance: '资质合规',
    upsell: '增购升级',
    support: '日常维护',
    active: '客户跟进'
  }
  const stageLabel = (stage: string) => stageLabels[stage] || stage

  const stateTone = (state: SubscriptionState) =>
    state === 'active'
      ? 'success'
      : state === 'trial' || state === 'scheduled'
        ? 'warning'
        : state === 'expired' || state === 'paused'
          ? 'danger'
          : 'info'

  const daysTone = (row: SubscriptionRow) => {
    if (row.subscription_state === 'expired' || (row.remaining_days ?? 999) <= 7) return 'is-danger'
    if ((row.remaining_days ?? 999) <= 30) return 'is-warning'
    return 'is-ok'
  }

  const formatDate = (val: string | null) => (val ? val.slice(0, 10) : '—')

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

  async function loadSummary() {
    try {
      summary.value = await getSubscriptionSummary()
    } catch {
      // 忽略汇总失败
    }
  }

  async function reloadAll() {
    await Promise.all([load(), loadSummary()])
    void sidebarBadgeStore.refresh(true)
  }

  function search() {
    page.value = 1
    void load()
  }

  function reset() {
    Object.assign(filters, {
      keyword: '',
      state: '',
      plan_id: undefined,
      service_status: '',
      expiring_days: undefined
    })
    search()
  }

  async function openDetail(id: number) {
    detail.value = null
    detailError.value = false
    drawerTab.value = 'overview'
    detailVisible.value = true
    detailLoading.value = true
    try {
      detail.value = await getSubscriptionDetail(id)
      void loadDrawerAux(id)
    } catch {
      detailError.value = true
    } finally {
      detailLoading.value = false
    }
  }

  async function loadDrawerAux(orgId: number) {
    notesLoading.value = true
    eventsLoading.value = true
    const [notesRes, eventsRes] = await Promise.allSettled([
      canNotes.value ? fetchPlatformCustomerNotes(orgId) : Promise.resolve({ list: [] }),
      canAudit.value
        ? getSubscriptionEvents({ organization_id: orgId, size: 15 })
        : Promise.resolve({ list: [], total: 0, page: 1, size: 15 })
    ])
    customerNotes.value = notesRes.status === 'fulfilled' ? notesRes.value.list : []
    orgEvents.value = eventsRes.status === 'fulfilled' ? eventsRes.value.list : []
    notesLoading.value = false
    eventsLoading.value = false
  }

  async function submitNote() {
    if (!detail.value || noteSaving.value) return
    if (!noteForm.content.trim()) return void ElMessage.warning('请输入跟进内容')
    noteSaving.value = true
    try {
      await fetchCreatePlatformCustomerNote(detail.value.organization.id, {
        stage: noteForm.stage,
        content: noteForm.content.trim(),
        next_contact_at: noteForm.next_contact_at || null
      })
      noteForm.content = ''
      noteForm.next_contact_at = ''
      ElMessage.success('客户跟进记录已保存')
      await loadDrawerAux(detail.value.organization.id)
    } finally {
      noteSaving.value = false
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
      if (detailVisible.value) {
        detail.value = result
        void loadDrawerAux(selected.value.id)
      }
      changeVisible.value = false
      ElMessage.success('订阅授权已保存')
      await reloadAll()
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
      void loadDrawerAux(detail.value.organization.id)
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
    void loadDrawerAux(detail.value.organization.id)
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
    await reloadAll()
    ElMessage.success('服务状态已更新')
  }

  async function reminder() {
    if (!detail.value) return
    const reason = await reasonPrompt('记录到期跟进')
    if (!reason) return
    await recordReminder(detail.value.organization.id, reason)
    ElMessage.success('跟进记录已保存')
    void loadDrawerAux(detail.value.organization.id)
  }

  watch(
    () => route.query.state,
    (nextState) => {
      if (typeof nextState === 'string') {
        filters.state = nextState
        filters.service_status = ''
        search()
      }
    }
  )

  onMounted(async () => {
    await Promise.all([load(), loadSummary()])
    const response = await getServicePlans()
    plans.value = response.list
    features.value = response.features
    requiredFeatures.value = response.required_features
  })
</script>

<style scoped lang="scss">
  .platform-page {
    display: flex;
    flex-direction: column;
    gap: 14px;
    background: transparent;
  }

  .page-head {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 16px;
    align-items: center;
    justify-content: space-between;
    padding: 2px 2px 4px;

    h2 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 4px 0 0;
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }
  }

  .head-actions {
    display: flex;
    gap: 8px;
    align-items: center;

    .el-button {
      margin-left: 0;
    }
  }

  .status-pills-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
  }

  .status-pill {
    display: inline-flex;
    gap: 8px;
    align-items: center;
    padding: 8px 14px;
    font-size: 13px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    transition: all 0.16s ease;

    &:hover {
      border-color: color-mix(in srgb, var(--el-color-primary) 35%, var(--art-card-border)) !important;
      transform: translateY(-1px);
    }

    &.is-active {
      color: var(--el-color-primary);
      border-color: color-mix(in srgb, var(--el-color-primary) 55%, var(--art-card-border)) !important;
      box-shadow: 0 4px 14px color-mix(in srgb, var(--el-color-primary) 16%, transparent) !important;
    }

    .pill-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
    }

    .pill-count {
      font-variant-numeric: tabular-nums;
      color: var(--el-text-color-primary);
    }
  }

  .filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    padding: 14px 16px;
  }

  .w-220 {
    width: 220px;
  }

  .w-180 {
    width: 180px;
  }

  .w-140 {
    width: 140px;
  }

  .w-130 {
    width: 130px;
  }

  .filter-actions {
    display: flex;
    gap: 8px;
    margin-left: auto;

    .el-button {
      margin-left: 0;
    }
  }

  .table-card {
    padding: 16px;
  }

  .clinic-cell {
    display: flex;
    flex-direction: column;
    gap: 3px;
  }

  .clinic-name {
    font-size: 14px;
    font-weight: 600;
    color: var(--el-text-color-primary);
    cursor: pointer;

    &:hover {
      color: var(--el-color-primary);
    }
  }

  .clinic-sub {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .code-chip {
    padding: 1px 6px;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 11px;
    color: var(--el-text-color-secondary);
    background: color-mix(in srgb, var(--el-text-color-primary) 6%, transparent);
    border-radius: 4px;
  }

  .plan-cell {
    display: flex;
    flex-direction: column;
    gap: 3px;
    font-size: 13px;
    font-weight: 500;
  }

  .plan-sub {
    display: flex;
    gap: 6px;
    align-items: center;
  }

  .expiry-cell {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
    font-variant-numeric: tabular-nums;
  }

  .days-pill {
    padding: 1px 7px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 999px;

    &.is-ok {
      color: #059669;
      background: rgb(16 185 129 / 12%);
    }

    &.is-warning {
      color: #d97706;
      background: rgb(245 158 11 / 14%);
    }

    &.is-danger {
      color: #dc2626;
      background: rgb(239 68 68 / 12%);
    }
  }

  .muted {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .table-footer {
    display: flex;
    justify-content: flex-end;
    margin-top: 16px;
  }

  .drawer-shell {
    display: flex;
    flex-direction: column;
    height: 100%;
  }

  .drawer-hero {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding: 14px 16px;
    margin-bottom: 12px;
    background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
    border: 1px solid color-mix(in srgb, var(--el-color-primary) 16%, transparent);
    border-radius: var(--custom-radius);
  }

  .hero-name-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;

    h3 {
      margin: 0;
      font-size: 16px;
      font-weight: 700;
    }
  }

  .hero-meta {
    margin: 5px 0 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .hero-right {
    display: flex;
    gap: 8px;

    .el-button {
      margin-left: 0;
    }
  }

  .tab-body {
    padding: 4px 2px 16px;
  }

  .action-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 16px 0;

    .el-button {
      margin-left: 0;
    }
  }

  .feature-block {
    margin-top: 18px;

    h4 {
      margin: 0 0 8px;
      font-size: 14px;
      font-weight: 600;
    }
  }

  .block-hint {
    margin: 0 0 10px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .feature-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  .tab-toolbar {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
  }

  .note-composer {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 12px;
    margin-bottom: 16px;
    background: color-mix(in srgb, var(--el-text-color-primary) 3%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) - 2px);
  }

  .note-composer-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
  }

  .note-composer-actions {
    display: flex;
    justify-content: flex-end;
  }

  .notes-timeline {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .note-card {
    padding: 12px 14px;
    background: color-mix(in srgb, var(--el-text-color-primary) 2.5%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) - 2px);
  }

  .note-head {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
  }

  .note-content {
    margin: 0;
    font-size: 13px;
    line-height: 1.65;
    color: var(--el-text-color-primary);
    white-space: pre-wrap;
  }

  .note-next {
    display: inline-flex;
    gap: 5px;
    align-items: center;
    margin-top: 8px;
    font-size: 12px;
    color: var(--el-color-primary);
  }
</style>
