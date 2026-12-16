<template>
  <div class="platform-dashboard" v-loading="loading && !summary">
    <ElResult
      v-if="loadError && !summary"
      icon="error"
      title="平台概览数据加载失败"
      sub-title="请检查后端服务连接或稍后重试"
    >
      <template #extra>
        <ElButton type="primary" @click="loadAll">重新加载</ElButton>
      </template>
    </ElResult>

    <template v-else-if="summary">
      <header class="hero-strip">
        <div class="hero-copy"><h2>平台运营</h2></div>
        <nav class="hero-actions" aria-label="平台待办">
          <ElButton v-for="task in tasks" :key="task.path" @click="router.push(task.path)">
            {{ task.label }}<strong class="task-number">{{ task.count }}</strong>
          </ElButton>
          <ElButton circle :loading="loading" aria-label="刷新平台概览" @click="loadAll">
            <ArtSvgIcon icon="ri:refresh-line" />
          </ElButton>
        </nav>
      </header>
      <ElAlert v-if="loadError || partialError" type="warning" :closable="false" title="部分数据未更新，请刷新后再核对待办" />
      <!-- Row 1: 4 核心指标 KPI 卡片 -->
      <ElRow :gutter="16" class="bento-row">
        <ElCol v-for="card in kpiCards" :key="card.key" :xs="24" :sm="12" :lg="6">
          <button
            type="button"
            class="kpi-card art-card"
            :class="`tone-${card.tone}`"
            @click="router.push(card.route)"
          >
            <div class="kpi-head">
              <span class="kpi-label">{{ card.label }}</span>
              <span class="kpi-icon-badge" :class="`tone-${card.tone}`">
                <ArtSvgIcon :icon="card.icon" />
              </span>
            </div>
            <div class="kpi-value-row" :class="{ 'is-colored': card.colorValue }">
              <span v-if="card.prefix" class="kpi-prefix">{{ card.prefix }}</span>
              <ArtCountTo
                class="kpi-number"
                :target="card.value"
                :decimals="card.decimals"
                :duration="750"
              />
              <span v-if="card.unit" class="kpi-unit">{{ card.unit }}</span>
            </div>
            <div class="kpi-footer">
              <span class="kpi-sub">{{ card.subText }}</span>
              <span class="kpi-pill" :class="card.pillTone">{{ card.pillText }}</span>
            </div>
          </button>
        </ElCol>
      </ElRow>

      <!-- Row 2: 订阅结构环形图 + 6个月平台趋势图 -->
      <ElRow :gutter="16" class="bento-row">
        <ElCol :xs="24" :lg="9" class="bento-col">
          <section class="panel-card art-card chart-panel">
            <div class="panel-head">
              <div>
                <h3>订阅结构分布</h3>
                <p>按实时授权状态统计（点击图例快速筛选）</p>
              </div>
              <ElButton link type="primary" @click="router.push('/platform/subscriptions')">
                全部诊所
              </ElButton>
            </div>
            <div class="ring-layout">
              <div class="ring-chart-wrap">
                <ArtRingChart
                  height="210px"
                  :data="statusRingData"
                  :colors="statusRingColors"
                  :radius="['56%', '82%']"
                  :border-radius="8"
                  :center-text="`${summary.total} 家`"
                />
              </div>
              <div class="ring-legend">
                <button
                  v-for="item in statusLegendItems"
                  :key="item.state"
                  type="button"
                  class="legend-row"
                  @click="goFilteredSubscriptions(item.state)"
                >
                  <span class="legend-dot" :style="{ background: item.color }" />
                  <span class="legend-name">{{ item.label }}</span>
                  <strong class="legend-count">{{ item.count }}</strong>
                </button>
              </div>
            </div>
            <div v-if="summary.plan_distribution?.length" class="plan-share-strip">
              <span class="strip-label">套餐采用：</span>
              <div class="strip-tags">
                <span
                  v-for="plan in summary.plan_distribution"
                  :key="plan.name"
                  class="plan-chip"
                >
                  {{ plan.name }} <strong>{{ plan.value }}</strong>
                </span>
              </div>
            </div>
          </section>
        </ElCol>

        <ElCol :xs="24" :lg="15" class="bento-col">
          <section class="panel-card art-card chart-panel">
            <div class="panel-head">
              <div>
                <h3>平台商业与授权趋势</h3>
                <p>
                  <template v-if="trendMode === 'revenue'">
                    近 6 个月累计到账
                    <strong class="metric-inline">
                      ¥{{ totalTrendRevenue.toLocaleString('zh-CN', { minimumFractionDigits: 2 }) }}
                    </strong>
                    · 在售套餐 {{ summary.active_plans ?? 0 }} 款
                  </template>
                  <template v-else>
                    近 6 个月累计授权运维事件
                    <strong class="metric-inline">{{ totalTrendEvents }}</strong> 次 · 全链路可追溯
                  </template>
                </p>
              </div>
              <div class="segmented-pills" role="tablist">
                <button
                  type="button"
                  class="seg-pill"
                  :class="{ 'is-active': trendMode === 'revenue' }"
                  @click="trendMode = 'revenue'"
                >
                  商业营收
                </button>
                <button
                  type="button"
                  class="seg-pill"
                  :class="{ 'is-active': trendMode === 'events' }"
                  @click="trendMode = 'events'"
                >
                  授权活跃度
                </button>
              </div>
            </div>
            <div class="trend-chart-wrap">
              <ArtLineChart
                v-if="trendMode === 'revenue'"
                height="100%"
                :data="trendRevenueSeries"
                :x-axis-data="trendLabels"
                :show-area-color="true"
                :show-axis-line="false"
              />
              <ArtBarChart
                v-else
                height="100%"
                :data="trendEventSeries"
                :x-axis-data="trendLabels"
                bar-width="34%"
                :border-radius="6"
                :show-axis-line="false"
              />
            </div>
          </section>
        </ElCol>
      </ElRow>

      <!-- Row 3: 到期跟进队列 + 授权动态 + 基础设施健康与快捷矩阵 -->
      <ElRow :gutter="16" class="bento-row">
        <ElCol :xs="24" :lg="10" class="bento-col">
          <section class="panel-card art-card work-panel">
            <div class="panel-head">
              <div>
                <h3>到期与续期优先队列</h3>
                <p>未来 30 天临期及已逾期诊所，支持一键续期或记录跟进</p>
              </div>
              <ElButton link type="primary" @click="router.push('/platform/expiry')">
                续期中心
              </ElButton>
            </div>
            <div v-if="!priorityClinics.length" class="empty-box">
              <ElEmpty :image-size="64" :description="queueFailed ? '续期队列加载失败' : '未来 30 天暂无临期或逾期诊所'" />
            </div>
            <ElScrollbar v-else max-height="310px">
              <div class="queue-list">
                <div v-for="row in priorityClinics" :key="row.id" class="queue-item">
                  <div class="queue-main">
                    <div class="queue-title-row">
                      <strong>{{ row.name }}</strong>
                      <span
                        class="urgency-pill"
                        :class="urgencyClass(row)"
                      >
                        {{ urgencyText(row) }}
                      </span>
                    </div>
                    <div class="queue-meta">
                      <span>{{ row.plan_name || '未开通' }}</span>
                      <span>·</span>
                      <span>{{ row.owner_name || '未填联系人' }} {{ row.contact || '' }}</span>
                      <span>·</span>
                      <span>到期 {{ formatShortDate(row.expires_at) }}</span>
                    </div>
                  </div>
                  <div class="queue-actions">
                    <ElButton
                      v-if="canEdit && !row.permanent"
                      type="primary"
                      size="small"
                      plain
                      @click="openQuickRenew(row)"
                    >
                      续期
                    </ElButton>
                    <ElButton
                      v-if="canEdit"
                      size="small"
                      text
                      @click="quickReminder(row)"
                    >
                      跟进
                    </ElButton>
                  </div>
                </div>
              </div>
            </ElScrollbar>
          </section>
        </ElCol>

        <ElCol :xs="24" :lg="7" class="bento-col">
          <section class="panel-card art-card work-panel">
            <div class="panel-head">
              <div>
                <h3>近期授权与运维动态</h3>
                <p>实时记录套餐、续期与状态变更</p>
              </div>
              <ElButton
                v-if="canAudit"
                link
                type="primary"
                @click="router.push('/platform/subscription-audit')"
              >
                全部审计
              </ElButton>
            </div>
            <div v-if="!recentEvents.length" class="empty-box">
              <ElEmpty :image-size="64" description="暂无授权变更记录" />
            </div>
            <ElScrollbar v-else max-height="310px">
              <div class="timeline-list">
                <div v-for="ev in recentEvents" :key="ev.id" class="timeline-item">
                  <span class="tl-dot" :class="eventDotTone(ev.event_type)" />
                  <div class="tl-body">
                    <div class="tl-head">
                      <span class="tl-event">{{ eventLabels[ev.event_type] || ev.event_type }}</span>
                      <span class="tl-time">{{ formatShortDateTime(ev.created_at) }}</span>
                    </div>
                    <div class="tl-org">{{ ev.organization_name || '套餐配置' }}</div>
                    <p v-if="ev.reason" class="tl-reason">{{ ev.reason }}</p>
                  </div>
                </div>
              </div>
            </ElScrollbar>
          </section>
        </ElCol>

        <ElCol :xs="24" :lg="7" class="bento-col">
          <section class="panel-card art-card work-panel">
            <div class="panel-head">
              <div>
                <h3>平台健康与快捷调度</h3>
                <p>核心基础设施实时探活</p>
              </div>
              <ElButton link type="primary" @click="router.push('/platform/health')">
                健康详情
              </ElButton>
            </div>

            <ElEmpty v-if="!health" :image-size="44" description="暂时无法获取系统状态" />
            <div v-else class="health-mini-grid">
              <div
                v-for="item in healthNodes"
                :key="item.label"
                class="health-node"
                :class="item.ok ? 'is-ok' : 'is-err'"
              >
                <span class="node-dot" />
                <div class="node-info">
                  <span>{{ item.label }}</span>
                  <strong>{{ item.value }}</strong>
                </div>
              </div>
            </div>

            <div class="quick-nav-title">高频运维入口</div>
            <div class="quick-nav-grid">
              <button
                v-for="nav in quickLinks"
                :key="nav.path"
                type="button"
                class="quick-nav-btn"
                @click="router.push(nav.path)"
              >
                <ArtSvgIcon :icon="nav.icon" class="q-icon" />
                <span class="q-label">{{ nav.label }}</span>
                <span v-if="nav.badge > 0" class="q-badge">{{ nav.badge }}</span>
              </button>
            </div>
          </section>
        </ElCol>
      </ElRow>
    </template>

    <!-- 快捷续期弹窗 -->
    <ElDialog v-model="renewVisible" title="快捷续期授权" width="460px">
      <ElForm label-width="88px">
        <ElFormItem label="目标诊所">
          <strong>{{ renewTarget?.name }}</strong>
        </ElFormItem>
        <ElFormItem label="当前到期">
          <span>{{ renewTarget?.expires_at || '—' }}</span>
        </ElFormItem>
        <ElFormItem label="续期时长">
          <ElRadioGroup v-model="renewForm.months">
            <ElRadioButton :value="1">1 个月</ElRadioButton>
            <ElRadioButton :value="3">3 个月</ElRadioButton>
            <ElRadioButton :value="6">6 个月</ElRadioButton>
            <ElRadioButton :value="12">12 个月</ElRadioButton>
          </ElRadioGroup>
        </ElFormItem>
        <ElFormItem label="续期说明" required>
          <ElInput
            v-model="renewForm.reason"
            type="textarea"
            :rows="3"
            maxlength="500"
            show-word-limit
            placeholder="请填写续期凭据或沟通记录"
          />
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="renewVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="renewSaving" @click="submitQuickRenew">确认续期</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { useSidebarBadgeStore } from '@/store/modules/sidebarBadge'
  import {
    getSubscriptionSummary,
    getSubscriptions,
    changeSubscription,
    recordReminder,
    eventLabels,
    type Summary,
    type SubscriptionRow
  } from '@/api/platform-subscriptions'
  import { fetchPlatformHealth, type PlatformHealth } from '@/api/platform-commercial'

  defineOptions({ name: 'PlatformDashboard' })

  const router = useRouter()
  const workspace = useWorkspaceStore()
  const sidebarBadgeStore = useSidebarBadgeStore()

  const loading = ref(false)
  const loadError = ref(false)
  const summary = ref<Summary | null>(null)
  const expiringList = ref<SubscriptionRow[]>([])
  const expiredList = ref<SubscriptionRow[]>([])
  const health = ref<PlatformHealth | null>(null)
  const trendMode = ref<'revenue' | 'events'>('revenue')

  const renewVisible = ref(false)
  const renewSaving = ref(false)
  const renewTarget = ref<SubscriptionRow | null>(null)
  const renewForm = reactive({ months: 12, reason: '' })

  const canEdit = computed(() => workspace.buttons.includes('PLATFORM_SUBSCRIPTION_EDIT'))
  const canAudit = computed(() => workspace.permissions.includes('PLATFORM_AUDIT_VIEW'))
  const partialError = ref(false)
  const queueFailed = ref(false)
  const tasks = computed(() => [
    { label: '入驻审核', path: '/platform/organizations', count: pendingApps.value },
    { label: '客户工单', path: '/platform/tickets', count: summary.value?.pending?.tickets ?? 0 },
    { label: '升级申请', path: '/platform/commercial/growth?tab=upgrades', count: summary.value?.pending?.upgrades ?? 0 },
    { label: '发票申请', path: '/platform/commercial/orders?tab=invoices', count: summary.value?.pending?.invoices ?? 0 },
    { label: '临期与逾期', path: '/platform/expiry', count: (summary.value?.expiring_30 ?? 0) + (summary.value?.expired ?? 0) }
  ].filter(task => router.getRoutes().some(route => route.path === task.path.split('?')[0])))

  const pendingApps = computed(
    () => summary.value?.pending?.applications ?? summary.value?.pending_applications ?? 0
  )

  const kpiCards = computed(() => {
    const s = summary.value
    if (!s) return []
    const activeTotal = s.active + s.trial
    const activeRate = s.total > 0 ? Math.round((activeTotal / s.total) * 100) : 0
    const totalPaidYuan = (s.revenue?.total_paid_cents ?? 0) / 100
    const monthPaidYuan = (s.revenue?.month_paid_cents ?? 0) / 100
    const pendingTickets = s.pending?.tickets ?? 0
    const pendingCommercial = (s.pending?.upgrades ?? 0) + (s.pending?.invoices ?? 0)
    const pendingAll = pendingApps.value + pendingTickets + pendingCommercial
    const expiringUrgent = s.expiring_30 + s.expired

    return [
      {
        key: 'clinics',
        label: '入驻诊所总数',
        icon: 'ri:hospital-line',
        tone: 'blue',
        value: s.total,
        decimals: 0,
        prefix: '',
        unit: '家',
        colorValue: false,
        subText: `正式有效 ${s.active} · 试用中 ${s.trial}`,
        pillText: `有效率 ${activeRate}%`,
        pillTone: 'is-up',
        route: '/platform/subscriptions'
      },
      {
        key: 'revenue',
        label: '平台累计订阅营收',
        icon: 'ri:money-cny-circle-line',
        tone: 'emerald',
        value: totalPaidYuan,
        decimals: 2,
        prefix: '¥',
        unit: '',
        colorValue: true,
        subText: `本月 ¥${monthPaidYuan.toLocaleString('zh-CN', { minimumFractionDigits: 0 })} · 已付 ${s.revenue?.paid_orders_count ?? 0} 笔`,
        pillText:
          (s.revenue?.pending_orders_count ?? 0) > 0
            ? `待付 ${s.revenue?.pending_orders_count} 笔`
            : '收款正常',
        pillTone: (s.revenue?.pending_orders_count ?? 0) > 0 ? 'is-amber' : 'is-up',
        route: '/platform/commercial/orders'
      },
      {
        key: 'expiry',
        label: '临期与逾期预警',
        icon: 'ri:calendar-schedule-line',
        tone: 'amber',
        value: expiringUrgent,
        decimals: 0,
        prefix: '',
        unit: '家',
        colorValue: expiringUrgent > 0,
        subText: `7天内 ${s.expiring_7} · 已到期 ${s.expired} · 只读 ${s.read_only}`,
        pillText: s.expiring_7 > 0 || s.expired > 0 ? '需优先跟进' : '周期充裕',
        pillTone: s.expiring_7 > 0 || s.expired > 0 ? 'is-amber' : 'is-up',
        route: '/platform/expiry'
      },
      {
        key: 'pending',
        label: '待处理审批与工单',
        icon: 'ri:inbox-archive-line',
        tone: 'rose',
        value: pendingAll,
        decimals: 0,
        prefix: '',
        unit: '项',
        colorValue: pendingAll > 0,
        subText: `入驻 ${pendingApps.value} · 工单 ${pendingTickets} · 财务 ${pendingCommercial}`,
        pillText: pendingAll > 0 ? '待即时响应' : '全部清零',
        pillTone: pendingAll > 0 ? 'is-alert' : 'is-up',
        route: tasks.value.find(task => task.path !== '/platform/expiry' && task.count > 0)?.path ?? '/platform/tickets'
      }
    ]
  })

  const statusRingColors = ['#10b981', '#3b82f6', '#ef4444', '#f59e0b', '#94a3b8']

  const statusLegendItems = computed(() => {
    const s = summary.value
    if (!s) return []
    return [
      { state: 'active', label: '正式有效', count: s.active, color: '#10b981' },
      { state: 'trial', label: '试用中', count: s.trial, color: '#3b82f6' },
      { state: 'expired', label: '已到期', count: s.expired, color: '#ef4444' },
      { state: 'paused', label: '已暂停', count: s.paused, color: '#f59e0b' },
      { state: 'unopened', label: '未开通', count: s.unopened ?? 0, color: '#94a3b8' }
    ]
  })

  const statusRingData = computed(() =>
    statusLegendItems.value.map((item) => ({ name: item.label, value: item.count }))
  )

  const trendLabels = computed(
    () => summary.value?.monthly_trend?.map((item) => item.short_label) ?? []
  )
  const trendRevenueSeries = computed(
    () => summary.value?.monthly_trend?.map((item) => item.revenue_yuan) ?? []
  )
  const trendEventSeries = computed(
    () => summary.value?.monthly_trend?.map((item) => item.events_count) ?? []
  )
  const totalTrendRevenue = computed(() =>
    trendRevenueSeries.value.reduce((acc, val) => acc + val, 0)
  )
  const totalTrendEvents = computed(() =>
    trendEventSeries.value.reduce((acc, val) => acc + val, 0)
  )

  const priorityClinics = computed(() => {
    const map = new Map<number, SubscriptionRow>()
    for (const row of [...expiredList.value, ...expiringList.value]) {
      if (!map.has(row.id)) map.set(row.id, row)
    }
    return [...map.values()].slice(0, 8)
  })

  const recentEvents = computed(() => summary.value?.recent_events ?? [])

  const healthNodes = computed(() => {
    const h = health.value
    if (!h) return []
    return [
      { label: '应用引擎', value: h.application.status === 'ok' ? '运行正常' : '异常', ok: h.application.status === 'ok' },
      { label: 'MySQL', value: h.database.status === 'ok' ? '连接正常' : '断开', ok: h.database.status === 'ok' },
      { label: 'Redis', value: h.redis.status === 'ok' ? '缓存正常' : '异常', ok: h.redis.status === 'ok' },
      {
        label: '队列任务',
        value: h.queue.failed_jobs === 0 ? '0 异常' : `${h.queue.failed_jobs} 失败`,
        ok: h.queue.failed_jobs === 0
      }
    ]
  })

  const quickLinks = computed(() => [
    {
      label: '诊所与订阅',
      icon: 'ri:hospital-line',
      path: '/platform/subscriptions',
      badge: 0
    },
    {
      label: '套餐与功能',
      icon: 'ri:vip-crown-2-line',
      path: '/platform/plans',
      badge: 0
    },
    {
      label: '客户工单',
      icon: 'ri:customer-service-2-line',
      path: '/platform/tickets',
      badge: summary.value?.pending?.tickets ?? 0
    },
    {
      label: '订单与财务',
      icon: 'ri:bill-line',
      path: '/platform/commercial/orders',
      badge: summary.value?.pending?.invoices ?? 0
    },
    {
      label: '升级与营销',
      icon: 'ri:coupon-3-line',
      path: '/platform/commercial/growth',
      badge: summary.value?.pending?.upgrades ?? 0
    },
    {
      label: '授权审计',
      icon: 'ri:history-line',
      path: '/platform/subscription-audit',
      badge: 0
    }
  ])

  function goFilteredSubscriptions(state: string) {
    void router.push({ path: '/platform/subscriptions', query: { state } })
  }

  function urgencyClass(row: SubscriptionRow) {
    if (row.subscription_state === 'expired') return 'is-danger'
    if ((row.remaining_days ?? 999) <= 7) return 'is-danger'
    return 'is-warning'
  }

  function urgencyText(row: SubscriptionRow) {
    if (row.subscription_state === 'expired') return '已逾期'
    return `剩 ${row.remaining_days ?? 0} 天`
  }

  function eventDotTone(type: string) {
    if (['renewal_paid', 'upgrade_paid', 'renew', 'open', 'resume'].includes(type)) return 'is-success'
    if (['pause', 'service_status', 'feature_revoke'].includes(type)) return 'is-danger'
    if (['trial', 'trial_granted', 'feature_grant', 'reminder_record'].includes(type)) return 'is-warning'
    return 'is-primary'
  }

  function formatShortDate(value: string | null) {
    return value ? value.slice(0, 10) : '—'
  }

  function formatShortDateTime(value: string | null) {
    return value ? value.slice(5, 16) : '—'
  }

  function openQuickRenew(row: SubscriptionRow) {
    renewTarget.value = row
    renewForm.months = 12
    renewForm.reason = ''
    renewVisible.value = true
  }

  async function submitQuickRenew() {
    if (!renewTarget.value || renewSaving.value) return
    if (!renewForm.reason.trim()) {
      ElMessage.warning('请填写续期说明')
      return
    }
    renewSaving.value = true
    try {
      await changeSubscription(renewTarget.value.id, {
        action: 'renew',
        months: renewForm.months,
        reason: renewForm.reason.trim()
      })
      ElMessage.success(`已为「${renewTarget.value.name}」续期 ${renewForm.months} 个月`)
      renewVisible.value = false
      await loadAll()
    } finally {
      renewSaving.value = false
    }
  }

  async function quickReminder(row: SubscriptionRow) {
    try {
      const result = await ElMessageBox.prompt(
        `记录对「${row.name}」的续期沟通情况`,
        '记录到期跟进',
        {
          inputType: 'textarea',
          inputValidator: (v) => (!!v?.trim() && v.trim().length <= 500) || '请输入 1 至 500 字',
          confirmButtonText: '保存跟进',
          cancelButtonText: '取消'
        }
      )
      await recordReminder(row.id, result.value.trim())
      ElMessage.success('跟进记录已保存')
      await loadAll()
    } catch {
      // 用户取消
    }
  }

  async function loadAll() {
    loading.value = true
    loadError.value = false
    const [sumRes, expRes, expiredRes, healthRes] = await Promise.allSettled([
      getSubscriptionSummary(),
      getSubscriptions({ expiring_days: 30, sort: 'expires_asc', size: 10 }),
      getSubscriptions({ state: 'expired', sort: 'expires_asc', size: 10 }),
      fetchPlatformHealth()
    ])

    if (sumRes.status === 'fulfilled') {
      summary.value = sumRes.value
    } else {
      loadError.value = true
    }

    queueFailed.value = expRes.status === 'rejected' || expiredRes.status === 'rejected'
    partialError.value = queueFailed.value || healthRes.status === 'rejected'
    expiringList.value = expRes.status === 'fulfilled' ? expRes.value.list : []
    expiredList.value = expiredRes.status === 'fulfilled' ? expiredRes.value.list : []
    health.value = healthRes.status === 'fulfilled' ? healthRes.value : null
    loading.value = false
    void sidebarBadgeStore.refresh(true)
  }

  onMounted(() => {
    void loadAll()
  })
</script>

<style scoped lang="scss">
  .platform-dashboard {
    box-sizing: border-box;
    width: 100%;
    min-width: 0;
    height: auto !important;
    min-height: 100%;
    overflow-x: clip;
    background: transparent;
  }

  .task-number { margin-left: 8px; color: var(--el-color-primary); }

  .hero-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 14px 20px;
    align-items: center;
    justify-content: space-between;
    padding: 4px 2px 18px;
  }

  .hero-copy {
    min-width: 0;

    h2 {
      margin: 0;
      font-size: 21px;
      font-weight: 700;
      color: var(--el-text-color-primary);
      letter-spacing: -0.01em;
    }

    p {
      margin: 5px 0 0;
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }
  }

  .hero-title-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
  }

  .isolation-chip {
    display: inline-flex;
    gap: 5px;
    align-items: center;
    padding: 3px 10px;
    font-size: 11px;
    font-weight: 600;
    color: #059669;
    background: rgb(16 185 129 / 11%);
    border: 1px solid rgb(16 185 129 / 22%);
    border-radius: 999px;
  }

  .hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;

    .el-button {
      margin-left: 0;
    }
  }

  .btn-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 17px;
    height: 17px;
    padding: 0 5px;
    margin-left: 6px;
    font-size: 10px;
    font-weight: 700;
    color: #fff;
    background: #ef4444;
    border-radius: 999px;
  }

  .bento-row {
    margin-bottom: 0;
  }

  .bento-col {
    min-width: 0;
  }

  .kpi-card {
    --kpi-accent: var(--el-color-primary);

    position: relative;
    display: flex;
    flex-direction: column;
    gap: 10px;
    justify-content: space-between;
    width: 100%;
    min-height: 124px;
    padding: 18px 20px;
    margin-bottom: 16px;
    overflow: hidden;
    text-align: left;
    cursor: pointer;
    transition:
      transform 0.18s ease,
      border-color 0.18s ease;

    &:hover {
      border-color: color-mix(in srgb, var(--kpi-accent) 42%, var(--art-card-border));
      transform: translateY(-2px);
    }

    &.tone-blue {
      --kpi-accent: #3b82f6;
    }

    &.tone-emerald {
      --kpi-accent: #10b981;
    }

    &.tone-amber {
      --kpi-accent: #f59e0b;
    }

    &.tone-rose {
      --kpi-accent: #ef4444;
    }
  }

  .kpi-head {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
  }

  .kpi-label {
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
  }

  .kpi-icon-badge {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    font-size: 17px;
    color: var(--kpi-accent);
    background: color-mix(in srgb, var(--kpi-accent) 13%, transparent);
    border-radius: 9px;
  }

  .kpi-value-row {
    display: flex;
    gap: 3px;
    align-items: baseline;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);

    &.is-colored {
      color: var(--kpi-accent);
    }
  }

  .kpi-prefix {
    font-size: 18px;
    font-weight: 600;
  }

  .kpi-number {
    font-size: 28px;
    font-weight: 700;
    line-height: 1.15;
    letter-spacing: -0.02em;
  }

  .kpi-unit {
    margin-left: 2px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .kpi-footer {
    display: flex;
    flex-wrap: wrap;
    gap: 4px 10px;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
  }

  .kpi-sub {
    color: var(--el-text-color-secondary);
  }

  .kpi-pill {
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
    border-radius: 999px;

    &.is-up {
      color: #059669;
      background: rgb(16 185 129 / 12%);
    }

    &.is-amber {
      color: #d97706;
      background: rgb(245 158 11 / 14%);
    }

    &.is-alert {
      color: #dc2626;
      background: rgb(239 68 68 / 13%);
    }
  }

  .panel-card {
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    padding: 18px 20px;
    margin-bottom: 16px;
    overflow: hidden;
  }

  .chart-panel {
    height: 364px;
  }

  .work-panel {
    min-height: 392px;
  }

  .panel-head {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 14px;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 14px;

    h3 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 4px 0 0;
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  .metric-inline {
    font-size: 14px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);
  }

  .segmented-pills {
    display: inline-flex;
    gap: 2px;
    padding: 3px;
    background: color-mix(in srgb, var(--el-text-color-primary) 6%, transparent);
    border-radius: 999px;
  }

  .seg-pill {
    padding: 4px 12px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 999px;
    transition: all 0.18s ease;

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, var(--el-bg-color));
      box-shadow: 0 1px 3px color-mix(in srgb, var(--el-color-primary) 16%, transparent);
    }
  }

  .ring-layout {
    display: grid;
    grid-template-columns: minmax(160px, 1fr) minmax(130px, 0.92fr);
    gap: 12px;
    align-items: center;
    flex: 1;
    min-height: 0;
  }

  .ring-chart-wrap {
    min-width: 0;
  }

  .ring-legend {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  .legend-row {
    display: flex;
    gap: 8px;
    align-items: center;
    width: 100%;
    padding: 6px 10px;
    font-size: 12px;
    color: var(--el-text-color-regular);
    text-align: left;
    cursor: pointer;
    background: color-mix(in srgb, var(--el-text-color-primary) 3%, transparent);
    border: 1px solid transparent;
    border-radius: 8px;
    transition: all 0.15s ease;

    &:hover {
      background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 24%, transparent);
    }
  }

  .legend-dot {
    width: 8px;
    height: 8px;
    flex-shrink: 0;
    border-radius: 50%;
  }

  .legend-name {
    flex: 1;
  }

  .legend-count {
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-primary);
  }

  .plan-share-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
    padding-top: 10px;
    margin-top: 8px;
    border-top: 1px dashed var(--el-border-color-lighter);
    font-size: 11px;
  }

  .strip-label {
    color: var(--el-text-color-secondary);
  }

  .strip-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  .plan-chip {
    padding: 2px 8px;
    color: var(--el-text-color-regular);
    background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
    border-radius: 999px;

    strong {
      margin-left: 3px;
      color: var(--el-color-primary);
    }
  }

  .trend-chart-wrap {
    flex: 1;
    min-height: 0;
  }

  .empty-box {
    display: flex;
    flex: 1;
    align-items: center;
    justify-content: center;
    min-height: 240px;
  }

  .queue-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .queue-item {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding: 12px 14px;
    background: color-mix(in srgb, var(--el-text-color-primary) 3%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) - 2px);
    transition: border-color 0.16s ease;

    &:hover {
      border-color: color-mix(in srgb, var(--el-color-primary) 34%, transparent);
    }
  }

  .queue-main {
    min-width: 0;
    flex: 1;
  }

  .queue-title-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;

    strong {
      font-size: 14px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }

  .urgency-pill {
    padding: 1px 8px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 999px;

    &.is-danger {
      color: #dc2626;
      background: rgb(239 68 68 / 12%);
    }

    &.is-warning {
      color: #d97706;
      background: rgb(245 158 11 / 14%);
    }
  }

  .queue-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 5px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .queue-actions {
    display: flex;
    flex-shrink: 0;
    gap: 4px;
    align-items: center;
  }

  .timeline-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding-left: 4px;
  }

  .timeline-item {
    position: relative;
    display: flex;
    gap: 10px;
    align-items: flex-start;
    padding-bottom: 12px;
    border-bottom: 1px dashed var(--el-border-color-lighter);

    &:last-child {
      padding-bottom: 0;
      border-bottom: 0;
    }
  }

  .tl-dot {
    width: 8px;
    height: 8px;
    margin-top: 6px;
    flex-shrink: 0;
    border-radius: 50%;

    &.is-success {
      background: #10b981;
      box-shadow: 0 0 0 3px rgb(16 185 129 / 18%);
    }

    &.is-danger {
      background: #ef4444;
      box-shadow: 0 0 0 3px rgb(239 68 68 / 18%);
    }

    &.is-warning {
      background: #f59e0b;
      box-shadow: 0 0 0 3px rgb(245 158 11 / 18%);
    }

    &.is-primary {
      background: var(--el-color-primary);
      box-shadow: 0 0 0 3px color-mix(in srgb, var(--el-color-primary) 18%, transparent);
    }
  }

  .tl-body {
    flex: 1;
    min-width: 0;
  }

  .tl-head {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
  }

  .tl-event {
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  .tl-time {
    font-size: 11px;
    font-variant-numeric: tabular-nums;
    color: var(--el-text-color-secondary);
  }

  .tl-org {
    margin-top: 2px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-color-primary);
  }

  .tl-reason {
    margin: 3px 0 0;
    font-size: 12px;
    line-height: 1.5;
    color: var(--el-text-color-secondary);
    display: -webkit-box;
    overflow: hidden;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
  }

  .health-mini-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }

  .health-node {
    display: flex;
    gap: 10px;
    align-items: center;
    padding: 11px 12px;
    background: color-mix(in srgb, var(--el-text-color-primary) 3%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) - 2px);

    .node-dot {
      width: 8px;
      height: 8px;
      flex-shrink: 0;
      border-radius: 50%;
    }

    &.is-ok .node-dot {
      background: #10b981;
      box-shadow: 0 0 0 3px rgb(16 185 129 / 20%);
    }

    &.is-err .node-dot {
      background: #ef4444;
      box-shadow: 0 0 0 3px rgb(239 68 68 / 20%);
    }

    .node-info {
      min-width: 0;

      span {
        display: block;
        font-size: 11px;
        color: var(--el-text-color-secondary);
      }

      strong {
        display: block;
        margin-top: 2px;
        font-size: 13px;
        font-weight: 600;
        color: var(--el-text-color-primary);
      }
    }
  }

  .quick-nav-title {
    margin: 16px 0 10px;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-secondary);
  }

  .quick-nav-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
  }

  .quick-nav-btn {
    position: relative;
    display: flex;
    gap: 8px;
    align-items: center;
    padding: 10px 12px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-primary);
    text-align: left;
    cursor: pointer;
    background: color-mix(in srgb, var(--el-text-color-primary) 3%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) - 2px);
    transition: all 0.16s ease;

    &:hover {
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 8%, transparent);
      border-color: color-mix(in srgb, var(--el-color-primary) 28%, transparent);
    }

    .q-icon {
      font-size: 16px;
      color: var(--el-color-primary);
      flex-shrink: 0;
    }

    .q-label {
      flex: 1;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .q-badge {
      padding: 1px 6px;
      font-size: 10px;
      font-weight: 700;
      color: #fff;
      background: #ef4444;
      border-radius: 999px;
    }
  }

  @media (width <= 640px) {
    .ring-layout {
      grid-template-columns: minmax(0, 1fr);
    }

    .chart-panel {
      height: auto;
    }
  }
</style>
