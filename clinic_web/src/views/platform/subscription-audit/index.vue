<template>
  <div class="platform-page audit-page">
    <div class="audit-switch-bar">
      <div class="segmented-tabs">
        <button
          type="button"
          class="seg-btn"
          :class="{ 'is-active': activeTab === 'subscription' }"
          @click="activeTab = 'subscription'"
        >
          订阅授权审计
        </button>
        <button
          type="button"
          class="seg-btn"
          :class="{ 'is-active': activeTab === 'operation' }"
          @click="switchToOperation"
        >
          平台操作日志
        </button>
      </div>
    </div>

    <!-- Tab 1: 订阅授权审计 -->
    <template v-if="activeTab === 'subscription'">
      <div class="art-card-sm toolbar">
        <ElInput
          v-model="keyword"
          clearable
          placeholder="诊所名称或编号 (CL000002)"
          class="w-260"
          @keyup.enter="search"
        >
          <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
        </ElInput>
        <ElTag v-if="organizationId" closable @close="clearOrganization">
          限定诊所：CL{{ String(organizationId).padStart(6, '0') }}
        </ElTag>
        <ElSelect v-model="eventType" clearable placeholder="操作类型" class="w-150" @change="search">
          <ElOption v-for="(label, key) in eventLabels" :key="key" :label="label" :value="key" />
        </ElSelect>
        <ElDatePicker
          v-model="period"
          type="datetimerange"
          value-format="YYYY-MM-DD HH:mm:ss"
          start-placeholder="开始时间"
          end-placeholder="结束时间"
        />
        <div class="toolbar-actions">
          <ElButton type="primary" @click="search">查询</ElButton>
          <ElButton @click="reset">重置</ElButton>
        </div>
      </div>

      <div class="art-card panel" v-loading="loading">
        <ElAlert
          v-if="loadError"
          title="授权记录加载失败，请重试"
          type="error"
          :closable="false"
          class="mb-3"
        />
        <ElTable :data="rows" empty-text="暂无授权审计记录">
          <ElTableColumn prop="created_at" label="操作时间" width="170" />
          <ElTableColumn label="目标诊所 / 套餐" min-width="180">
            <template #default="{ row }">
              <strong>{{ row.organization_name || row.after_snapshot?.name || '套餐配置' }}</strong>
            </template>
          </ElTableColumn>
          <ElTableColumn label="变更类型" width="135">
            <template #default="{ row }">
              <ElTag :type="eventTone(row.event_type)" size="small" effect="light">
                {{ eventLabels[row.event_type] || row.event_type }}
              </ElTag>
            </template>
          </ElTableColumn>
          <ElTableColumn prop="actor_name" label="操作人" width="145" show-overflow-tooltip />
          <ElTableColumn prop="reason" label="变更原因" min-width="220" show-overflow-tooltip />
          <ElTableColumn label="快照对比" width="110" fixed="right">
            <template #default="{ row }">
              <ElButton type="primary" link @click="showEvent(row)">查看 Diff</ElButton>
            </template>
          </ElTableColumn>
        </ElTable>
        <div class="table-footer">
          <ElPagination
            v-model:current-page="page"
            :total="total"
            :page-size="20"
            layout="total, prev, pager, next"
            @current-change="load"
          />
        </div>
      </div>
    </template>

    <!-- Tab 2: 平台操作日志 -->
    <div v-else class="art-card panel" v-loading="opLoading">
      <ElTable :data="opRows" empty-text="暂无平台操作日志">
        <ElTableColumn label="操作时间" width="175">
          <template #default="{ row }">{{ row.operation_time || row.created_at || '—' }}</template>
        </ElTableColumn>
        <ElTableColumn label="操作人" width="145">
          <template #default="{ row }">{{ row.real_name || row.username || '系统' }}</template>
        </ElTableColumn>
        <ElTableColumn label="权限 / 标识" min-width="210">
          <template #default="{ row }">
            <ElTag v-if="row.perm_code" size="small" effect="plain" class="mono">
              {{ row.perm_code }}
            </ElTag>
            <span v-else class="muted">—</span>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="description" label="操作说明" min-width="220" show-overflow-tooltip />
        <ElTableColumn prop="ip" label="来源 IP" width="135" />
      </ElTable>
      <div class="table-footer">
        <ElPagination
          v-model:current-page="opPage"
          :total="opTotal"
          :page-size="20"
          layout="total, prev, pager, next"
          @current-change="loadOpLogs"
        />
      </div>
    </div>

    <!-- 快照差异对比弹窗 -->
    <ElDialog v-model="visible" title="授权变更快照对比 (Before / After)" width="760px">
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)">
        <template v-if="selected">
          <div class="diff-summary">
            <div class="diff-meta">
              <ElTag :type="eventTone(selected.event_type)" size="small">
                {{ eventLabels[selected.event_type] || selected.event_type }}
              </ElTag>
              <strong>{{ selected.organization_name || '套餐配置' }}</strong>
              <span class="muted">
                {{ selected.actor_name || '系统' }} · {{ selected.created_at }}
              </span>
            </div>
            <p class="diff-reason">{{ selected.reason || '无备注说明' }}</p>
          </div>
          <ElTable :data="changes" empty-text="本次记录仅包含跟进备注，无字段变更">
            <ElTableColumn prop="label" label="字段项" width="135" />
            <ElTableColumn label="修改前" min-width="210">
              <template #default="{ row }">
                <span :class="{ 'diff-old': row.changed }">{{ row.before }}</span>
              </template>
            </ElTableColumn>
            <ElTableColumn label="修改后" min-width="210">
              <template #default="{ row }">
                <span :class="{ 'diff-new': row.changed }">{{ row.after }}</span>
              </template>
            </ElTableColumn>
          </ElTable>
        </template>
      </ElScrollbar>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import {
    getSubscriptionEvents,
    getServicePlans,
    eventLabels,
    type SubscriptionEvent
  } from '@/api/platform-subscriptions'
  import {
    fetchPlatformAuditLogs,
    type PlatformOperationLog
  } from '@/api/platform-commercial'

  defineOptions({ name: 'PlatformSubscriptionAudit' })

  const route = useRoute()
  const activeTab = ref<'subscription' | 'operation'>('subscription')

  const organizationId = ref<number | undefined>(
    route.query.organization_id ? Number(route.query.organization_id) : undefined
  )
  const eventType = ref('')
  const keyword = ref('')
  const period = ref<[string, string] | null>(null)
  const page = ref(1)
  const total = ref(0)
  const loading = ref(false)
  const loadError = ref(false)
  const rows = ref<SubscriptionEvent[]>([])
  const selected = ref<SubscriptionEvent | null>(null)
  const visible = ref(false)
  const featureNames = ref<Record<string, string>>({})

  const opLoading = ref(false)
  const opRows = ref<PlatformOperationLog[]>([])
  const opPage = ref(1)
  const opTotal = ref(0)

  const labels: Record<string, string> = {
    edition_id: '版本编号',
    plan_version_id: '套餐版本编号',
    feature_codes: '授权功能',
    max_clinics: '门店额度',
    starts_at: '生效时间',
    expires_at: '到期时间',
    status: '授权状态',
    source: '授权来源',
    service_status: '服务状态',
    service_lock_reason: '只读原因',
    grant_id: '临时授权编号',
    feature_id: '功能编号',
    feature_code: '授权功能',
    revoked_at: '撤销时间',
    plan_id: '套餐编号',
    version: '套餐版本',
    name: '套餐名称',
    description: '套餐说明',
    price_cents: '价格（元）',
    duration_months: '期限（月）',
    edition_code: '诊所版本',
    trial_months: '试用（月）'
  }

  const eventTone = (type: string) =>
    ['renewal_paid', 'upgrade_paid', 'renew', 'open', 'resume'].includes(type)
      ? 'success'
      : ['pause', 'service_status', 'feature_revoke'].includes(type)
        ? 'danger'
        : ['trial', 'trial_granted', 'feature_grant', 'reminder_record'].includes(type)
          ? 'warning'
          : 'primary'

  const formatIsoIfNeeded = (raw: string) => {
    if (/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/.test(raw)) {
      const parsed = new Date(raw)
      if (!Number.isNaN(parsed.getTime())) {
        const pad = (n: number) => String(n).padStart(2, '0')
        return `${parsed.getFullYear()}-${pad(parsed.getMonth() + 1)}-${pad(parsed.getDate())} ${pad(parsed.getHours())}:${pad(parsed.getMinutes())}:${pad(parsed.getSeconds())}`
      }
    }
    return raw
  }

  const format = (key: string, value: unknown) =>
    value === null || value === undefined
      ? '—'
      : key === 'price_cents'
        ? (Number(value) / 100).toFixed(2)
        : key === 'status'
          ? Number(value) === 1
            ? '有效'
            : '暂停'
          : key === 'service_status'
            ? value === 'active'
              ? '正常'
              : '人工只读'
            : key === 'source'
              ? (
                  {
                    paid: '付费',
                    manual: '人工授权',
                    trial: '试用',
                    legacy_manual: '历史授权'
                  } as Record<string, string>
                )[String(value)] || String(value)
              : Array.isArray(value)
                ? value
                    .map((code) => featureNames.value[String(code)] || (code === 'MULTI_CLINIC' ? '多门店管理' : code))
                    .join('、')
                : key === 'feature_code'
                  ? featureNames.value[String(value)] || (value === 'MULTI_CLINIC' ? '多门店管理' : String(value))
                  : formatIsoIfNeeded(String(value))

  const changes = computed(() =>
    !selected.value
      ? []
      : [
          ...new Set([
            ...Object.keys(selected.value.before_snapshot || {}),
            ...Object.keys(selected.value.after_snapshot || {})
          ])
        ].map((key) => {
          const before = format(key, selected.value!.before_snapshot?.[key])
          const after = format(key, selected.value!.after_snapshot?.[key])
          return {
            label: labels[key] || key,
            before,
            after,
            changed: before !== after
          }
        })
  )

  async function load() {
    loading.value = true
    loadError.value = false
    try {
      const response = await getSubscriptionEvents({
        keyword: keyword.value || undefined,
        page: page.value,
        organization_id: organizationId.value || undefined,
        event_type: eventType.value || undefined,
        from: period.value?.[0],
        to: period.value?.[1]
      })
      rows.value = response.list
      total.value = response.total
    } catch {
      rows.value = []
      total.value = 0
      loadError.value = true
    } finally {
      loading.value = false
    }
  }

  async function loadOpLogs() {
    opLoading.value = true
    try {
      const res = await fetchPlatformAuditLogs({ page: opPage.value, size: 20 })
      opRows.value = res.list
      opTotal.value = res.total
    } catch {
      opRows.value = []
      opTotal.value = 0
    } finally {
      opLoading.value = false
    }
  }

  function switchToOperation() {
    activeTab.value = 'operation'
    if (!opRows.value.length) void loadOpLogs()
  }

  function search() {
    page.value = 1
    void load()
  }

  function reset() {
    keyword.value = ''
    organizationId.value = undefined
    eventType.value = ''
    period.value = null
    search()
  }

  function clearOrganization() {
    organizationId.value = undefined
    search()
  }

  function showEvent(event: SubscriptionEvent) {
    selected.value = event
    visible.value = true
  }

  watch(
    () => route.query.organization_id,
    (value) => {
      organizationId.value = value ? Number(value) : undefined
      search()
    }
  )

  onMounted(async () => {
    await load()
    try {
      const catalog = await getServicePlans()
      featureNames.value = Object.fromEntries(
        catalog.features.map((feature) => [feature.code, feature.name])
      )
    } catch {
      // ignore
    }
  })
</script>

<style scoped lang="scss">
  .platform-page {
    display: flex;
    flex-direction: column;
    gap: 14px;
    background: transparent;
  }

  .audit-switch-bar {
    display: flex;
    align-items: center;
    justify-content: flex-start;
  }

  .segmented-tabs {
    display: inline-flex;
    gap: 3px;
    padding: 3px;
    background: color-mix(in srgb, var(--el-text-color-primary) 5%, transparent);
    border-radius: 999px;
  }

  .seg-btn {
    padding: 5px 14px;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 999px;
    transition: all 0.16s ease;

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, var(--el-bg-color));
    }
  }

  .toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    padding: 14px 16px;
  }

  .w-260 {
    width: 260px;
  }

  .w-150 {
    width: 150px;
  }

  .toolbar-actions {
    display: flex;
    gap: 8px;
    margin-left: auto;

    .el-button {
      margin-left: 0;
    }
  }

  .panel {
    padding: 16px;
  }

  .table-footer {
    display: flex;
    justify-content: flex-end;
    margin-top: 16px;
  }

  .diff-summary {
    padding: 12px 14px;
    margin-bottom: 14px;
    background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
    border: 1px solid color-mix(in srgb, var(--el-color-primary) 16%, transparent);
    border-radius: calc(var(--custom-radius) - 2px);
  }

  .diff-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
  }

  .diff-reason {
    margin: 8px 0 0;
    font-size: 13px;
    color: var(--el-text-color-regular);
  }

  .diff-old {
    padding: 2px 6px;
    color: #dc2626;
    background: rgb(239 68 68 / 10%);
    border-radius: 4px;
  }

  .diff-new {
    padding: 2px 6px;
    font-weight: 600;
    color: #059669;
    background: rgb(16 185 129 / 12%);
    border-radius: 4px;
  }

  .mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 12px;
  }

  .muted {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
</style>
