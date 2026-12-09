<template>
  <div class="platform-page expiry-page">
    <!-- 4 个紧迫度分级桶（可点击切换） -->
    <ElRow :gutter="16">
      <ElCol v-for="bucket in buckets" :key="bucket.key" :xs="24" :sm="12" :lg="6">
        <button
          type="button"
          class="bucket-card art-card"
          :class="[`tone-${bucket.tone}`, { 'is-active': activeBucket === bucket.key }]"
          @click="selectBucket(bucket.key)"
        >
          <div class="bucket-top">
            <span class="bucket-title">{{ bucket.label }}</span>
            <span class="bucket-icon" :class="`tone-${bucket.tone}`">
              <ArtSvgIcon :icon="bucket.icon" />
            </span>
          </div>
          <div class="bucket-count">{{ bucket.count }} <span>家</span></div>
          <p class="bucket-desc">{{ bucket.desc }}</p>
        </button>
      </ElCol>
    </ElRow>

    <!-- 续期优先工作台表格 -->
    <div class="art-card list-card" v-loading="loading">
      <div class="list-head">
        <div class="list-head-left">
          <h3>{{ currentBucketTitle }}</h3>
          <ElTag size="small" effect="plain">共 {{ total }} 家</ElTag>
        </div>
        <div class="list-head-right">
          <ElInput
            v-model="keyword"
            placeholder="搜索诊所名称"
            clearable
            class="w-220"
            @keyup.enter="loadList"
            @clear="loadList"
          >
            <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
          </ElInput>
          <ElButton type="primary" plain @click="loadList">搜索</ElButton>
          <ElButton :loading="loading" @click="reloadAll">刷新</ElButton>
        </div>
      </div>

      <ElAlert
        v-if="loadError"
        title="到期列表加载失败，请点击刷新重试"
        type="error"
        :closable="false"
        show-icon
        class="mb-3"
      />

      <ElTable :data="rows" empty-text="当前分级暂无待续期诊所，状态良好">
        <ElTableColumn label="诊所与联系人" min-width="220">
          <template #default="{ row }">
            <div class="clinic-col">
              <strong>{{ row.name }}</strong>
              <span class="muted">
                {{ row.customer_code }} · {{ row.owner_name || '未填联系人' }} {{ row.contact || '' }}
              </span>
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn label="当前套餐" min-width="160">
          <template #default="{ row }">
            <div>{{ row.plan_name || '未开通' }}</div>
            <span class="muted">{{ row.source === 'trial' ? '试用授权' : '正式授权' }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn label="到期时间" width="165">
          <template #default="{ row }">
            <span class="mono">{{ row.expires_at || '—' }}</span>
          </template>
        </ElTableColumn>

        <ElTableColumn label="紧急程度" width="120">
          <template #default="{ row }">
            <span class="countdown-badge" :class="badgeClass(row)">
              {{ countdownLabel(row) }}
            </span>
          </template>
        </ElTableColumn>

        <ElTableColumn label="服务状态" width="110">
          <template #default="{ row }">
            <ElTag v-if="row.service_status === 'read_only'" type="danger" effect="dark">
              人工只读
            </ElTag>
            <ElTag v-else-if="row.subscription_state === 'expired'" type="info" effect="plain">
              到期只读
            </ElTag>
            <ElTag v-else type="success" effect="plain">读写正常</ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn label="快捷处置" width="210" fixed="right">
          <template #default="{ row }">
            <ElButton
              v-if="canEdit && !row.permanent"
              type="primary"
              size="small"
              @click="openRenew(row)"
            >
              一键续期
            </ElButton>
            <ElButton v-if="canEdit" size="small" plain @click="logFollowUp(row)">记录跟进</ElButton>
          </template>
        </ElTableColumn>
      </ElTable>

      <div class="table-footer">
        <ElPagination
          v-model:current-page="page"
          :page-size="20"
          :total="total"
          layout="total, prev, pager, next"
          @current-change="loadList"
        />
      </div>
    </div>

    <!-- 一键续期弹窗 -->
    <ElDialog v-model="renewVisible" title="快捷续期授权" width="480px">
      <ElForm label-width="90px">
        <ElFormItem label="目标诊所">
          <strong>{{ renewTarget?.name }}</strong>
        </ElFormItem>
        <ElFormItem label="原到期时间">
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
        <ElFormItem label="预计续期至">
          <ElTag type="success" effect="light">{{ projectedExpiry }}</ElTag>
        </ElFormItem>
        <ElFormItem label="续期说明" required>
          <ElInput
            v-model="renewForm.reason"
            type="textarea"
            :rows="3"
            maxlength="500"
            show-word-limit
            placeholder="填写付款确认号、合同编号或续期沟通说明"
          />
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="renewVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="saving" @click="confirmRenew">确认续期</ElButton>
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
    type Summary,
    type SubscriptionRow
  } from '@/api/platform-subscriptions'

  defineOptions({ name: 'PlatformExpiry' })

  type BucketKey = 'expired' | '7d' | '30d' | '90d'

  const router = useRouter()
  const workspace = useWorkspaceStore()
  const sidebarBadgeStore = useSidebarBadgeStore()

  const canEdit = computed(() => workspace.buttons.includes('PLATFORM_SUBSCRIPTION_EDIT'))

  const activeBucket = ref<BucketKey>('30d')
  const keyword = ref('')
  const page = ref(1)
  const total = ref(0)
  const loading = ref(false)
  const loadError = ref(false)
  const summary = ref<Summary | null>(null)
  const rows = ref<SubscriptionRow[]>([])

  const renewVisible = ref(false)
  const saving = ref(false)
  const renewTarget = ref<SubscriptionRow | null>(null)
  const renewForm = reactive({ months: 12, reason: '' })

  const buckets = computed(() => [
    {
      key: 'expired' as BucketKey,
      label: '已逾期诊所',
      count: summary.value?.expired ?? 0,
      tone: 'rose',
      icon: 'ri:error-warning-line',
      desc: '已进入只读受限态，需尽快联系挽回续约'
    },
    {
      key: '7d' as BucketKey,
      label: '7 天内紧急到期',
      count: summary.value?.expiring_7 ?? 0,
      tone: 'orange',
      icon: 'ri:alarm-warning-line',
      desc: '高风险临期窗口，建议今日电话确认续费'
    },
    {
      key: '30d' as BucketKey,
      label: '30 天内临期',
      count: summary.value?.expiring_30 ?? 0,
      tone: 'amber',
      icon: 'ri:calendar-event-line',
      desc: '常规续约触达窗口，提前发送报价与发票确认'
    },
    {
      key: '90d' as BucketKey,
      label: '90 天内关注',
      count: summary.value?.expiring_90 ?? 0,
      tone: 'blue',
      icon: 'ri:time-line',
      desc: '中长期续费客户池，适合开展满意度回访'
    }
  ])

  const currentBucketTitle = computed(
    () => buckets.value.find((b) => b.key === activeBucket.value)?.label || '到期队列'
  )

  const projectedExpiry = computed(() => {
    const row = renewTarget.value
    if (!row) return '—'
    const now = new Date()
    const current = row.expires_at ? new Date(row.expires_at.replace(' ', 'T')) : now
    const base = current.getTime() > now.getTime() ? current : now
    const target = new Date(base)
    target.setMonth(target.getMonth() + renewForm.months)
    const y = target.getFullYear()
    const m = String(target.getMonth() + 1).padStart(2, '0')
    const d = String(target.getDate()).padStart(2, '0')
    return `${y}-${m}-${d}`
  })

  function badgeClass(row: SubscriptionRow) {
    if (row.subscription_state === 'expired') return 'is-danger'
    if ((row.remaining_days ?? 999) <= 7) return 'is-danger'
    if ((row.remaining_days ?? 999) <= 30) return 'is-warning'
    return 'is-info'
  }

  function countdownLabel(row: SubscriptionRow) {
    if (row.subscription_state === 'expired') return '已逾期'
    return `剩 ${row.remaining_days ?? 0} 天`
  }

  function selectBucket(key: BucketKey) {
    activeBucket.value = key
    page.value = 1
    void loadList()
  }

  async function loadSummary() {
    try {
      summary.value = await getSubscriptionSummary()
    } catch {
      // ignore
    }
  }

  async function loadList() {
    loading.value = true
    loadError.value = false
    try {
      const params: Record<string, unknown> = {
        page: page.value,
        size: 20,
        keyword: keyword.value || undefined,
        sort: 'expires_asc'
      }
      if (activeBucket.value === 'expired') {
        params.state = 'expired'
      } else if (activeBucket.value === '7d') {
        params.expiring_days = 7
      } else if (activeBucket.value === '30d') {
        params.expiring_days = 30
      } else {
        params.expiring_days = 90
      }
      const res = await getSubscriptions(params)
      rows.value = res.list
      total.value = res.total
    } catch {
      rows.value = []
      total.value = 0
      loadError.value = true
    } finally {
      loading.value = false
    }
  }

  async function reloadAll() {
    await Promise.all([loadSummary(), loadList()])
    void sidebarBadgeStore.refresh(true)
  }

  function openRenew(row: SubscriptionRow) {
    renewTarget.value = row
    renewForm.months = 12
    renewForm.reason = ''
    renewVisible.value = true
  }

  async function confirmRenew() {
    if (!renewTarget.value || saving.value) return
    if (!renewForm.reason.trim()) return void ElMessage.warning('请填写续期说明')
    saving.value = true
    try {
      await changeSubscription(renewTarget.value.id, {
        action: 'renew',
        months: renewForm.months,
        reason: renewForm.reason.trim()
      })
      ElMessage.success(`「${renewTarget.value.name}」续期成功`)
      renewVisible.value = false
      await reloadAll()
    } finally {
      saving.value = false
    }
  }

  async function logFollowUp(row: SubscriptionRow) {
    try {
      const result = await ElMessageBox.prompt(
        `记录对「${row.name}」的续期跟进进展`,
        '记录到期跟进',
        {
          inputType: 'textarea',
          inputValidator: (v) => (!!v?.trim() && v.trim().length <= 500) || '请输入 1 至 500 字',
          confirmButtonText: '保存',
          cancelButtonText: '取消'
        }
      )
      await recordReminder(row.id, result.value.trim())
      ElMessage.success('跟进记录已写入审计')
    } catch {
      // cancelled
    }
  }

  onMounted(async () => {
    await loadSummary()
    if ((summary.value?.expiring_30 ?? 0) === 0 && (summary.value?.expired ?? 0) > 0) {
      activeBucket.value = 'expired'
    }
    await loadList()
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

    h2 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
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

    .el-button {
      margin-left: 0;
    }
  }

  .bucket-card {
    --b-accent: var(--el-color-primary);

    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    gap: 8px;
    width: 100%;
    height: calc(100% - 12px);
    min-height: 132px;
    padding: 18px 20px;
    margin-bottom: 12px;
    text-align: left;
    cursor: pointer;
    transition: all 0.18s ease;

    &:hover {
      transform: translateY(-2px);
      border-color: color-mix(in srgb, var(--b-accent) 45%, var(--art-card-border)) !important;
    }

    &.is-active {
      background: color-mix(in srgb, var(--b-accent) 7%, var(--default-box-color)) !important;
      border: 2px solid var(--b-accent) !important;
      box-shadow: 0 8px 22px color-mix(in srgb, var(--b-accent) 22%, transparent) !important;
    }

    &.tone-rose {
      --b-accent: #ef4444;
    }

    &.tone-orange {
      --b-accent: #f97316;
    }

    &.tone-amber {
      --b-accent: #f59e0b;
    }

    &.tone-blue {
      --b-accent: #3b82f6;
    }
  }

  .bucket-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .bucket-title {
    font-size: 13px;
    font-weight: 600;
    color: var(--el-text-color-secondary);
  }

  .bucket-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    font-size: 15px;
    color: var(--b-accent);
    background: color-mix(in srgb, var(--b-accent) 13%, transparent);
    border-radius: 8px;
  }

  .bucket-count {
    font-size: 26px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: var(--b-accent);

    span {
      font-size: 12px;
      font-weight: 400;
      color: var(--el-text-color-secondary);
    }
  }

  .bucket-desc {
    margin: 0;
    font-size: 12px;
    line-height: 1.5;
    color: var(--el-text-color-secondary);
  }

  .list-card {
    padding: 18px;
  }

  .list-head {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
  }

  .list-head-left {
    display: flex;
    gap: 10px;
    align-items: center;

    h3 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
    }
  }

  .list-head-right {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .w-220 {
    width: 220px;
  }

  .clinic-col {
    display: flex;
    flex-direction: column;
    gap: 3px;
  }

  .muted {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .mono {
    font-variant-numeric: tabular-nums;
    font-size: 13px;
  }

  .countdown-badge {
    display: inline-flex;
    padding: 3px 10px;
    font-size: 12px;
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

    &.is-info {
      color: #2563eb;
      background: rgb(59 130 246 / 12%);
    }
  }

  .table-footer {
    display: flex;
    justify-content: flex-end;
    margin-top: 16px;
  }
</style>
