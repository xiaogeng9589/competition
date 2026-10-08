<template>
  <div class="page-content">
    <div class="heading"
      ><div><h2>授权审计</h2><p>查询套餐、订阅、临时授权和服务状态的变更记录。</p></div></div
    >
    <div class="art-card toolbar">
      <ElInput v-model="keyword" clearable placeholder="诊所名称或客户编号" @keyup.enter="search" />
      <ElTag v-if="organizationId" closable @close="clearOrganization"
        >指定诊所：CL{{ String(organizationId).padStart(6, '0') }}</ElTag
      >
      <ElSelect v-model="eventType" clearable placeholder="操作类型"
        ><ElOption v-for="(label, key) in eventLabels" :key="key" :label="label" :value="key"
      /></ElSelect>
      <ElDatePicker
        v-model="period"
        type="datetimerange"
        value-format="YYYY-MM-DD HH:mm:ss"
        start-placeholder="开始时间"
        end-placeholder="结束时间"
      />
      <ElButton type="primary" @click="search">查询</ElButton
      ><ElButton @click="reset">重置</ElButton>
    </div>
    <div class="art-card panel" v-loading="loading">
      <ElAlert v-if="loadError" title="授权记录加载失败，请重试" type="error" :closable="false" />
      <ElTable :data="rows" empty-text="暂无授权记录"
        ><ElTableColumn prop="created_at" label="操作时间" width="175" /><ElTableColumn
          label="诊所 / 套餐"
          min-width="160"
          ><template #default="{ row }">{{
            row.organization_name || row.after_snapshot.name || '套餐配置'
          }}</template></ElTableColumn
        ><ElTableColumn label="操作" width="140"
          ><template #default="{ row }">{{
            eventLabels[row.event_type] || row.event_type
          }}</template></ElTableColumn
        ><ElTableColumn prop="actor_name" label="操作人" width="120" /><ElTableColumn
          prop="reason"
          label="原因"
          min-width="200"
          show-overflow-tooltip
        /><ElTableColumn label="变更内容" width="110"
          ><template #default="{ row }"
            ><ElButton type="primary" link @click="showEvent(row)">查看</ElButton></template
          ></ElTableColumn
        ></ElTable
      >
      <ElPagination
        v-model:current-page="page"
        :total="total"
        :page-size="20"
        layout="total, prev, pager, next"
        @current-change="load"
      />
    </div>
    <ElDialog v-model="visible" title="授权变更内容" width="720px"
      ><ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><template v-if="selected"
          ><p>{{ selected.actor_name || '系统' }} · {{ selected.created_at }}</p
          ><p>{{ selected.reason || '无备注' }}</p
          ><ElTable :data="changes"
            ><ElTableColumn prop="label" label="项目" width="140" /><ElTableColumn
              prop="before"
              label="修改前"
              min-width="200" /><ElTableColumn
              prop="after"
              label="修改后"
              min-width="200" /></ElTable></template></ElScrollbar
    ></ElDialog>
  </div>
</template>
<script setup lang="ts">
  import {
    getSubscriptionEvents,
    getServicePlans,
    eventLabels,
    type SubscriptionEvent
  } from '@/api/platform-subscriptions'
  defineOptions({ name: 'PlatformSubscriptionAudit' })
  const route = useRoute(),
    organizationId = ref<number | undefined>(
      route.query.organization_id ? Number(route.query.organization_id) : undefined
    )
  const eventType = ref(''),
    keyword = ref(''),
    period = ref<[string, string] | null>(null),
    page = ref(1),
    total = ref(0),
    loading = ref(false),
    loadError = ref(false)
  const rows = ref<SubscriptionEvent[]>([]),
    selected = ref<SubscriptionEvent | null>(null),
    visible = ref(false)
  const featureNames = ref<Record<string, string>>({})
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
                ? value.map((code) => featureNames.value[String(code)] || code).join('、')
                : key === 'feature_code'
                  ? featureNames.value[String(value)] || String(value)
                  : String(value)
  const changes = computed(() =>
    !selected.value
      ? []
      : [
          ...new Set([
            ...Object.keys(selected.value.before_snapshot),
            ...Object.keys(selected.value.after_snapshot)
          ])
        ].map((key) => ({
          label: labels[key] || key,
          before: format(key, selected.value!.before_snapshot[key]),
          after: format(key, selected.value!.after_snapshot[key])
        }))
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
  function search() {
    page.value = 1
    load()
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
  watch(
    () => route.query.organization_id,
    (value) => {
      organizationId.value = value ? Number(value) : undefined
      search()
    }
  )
  onMounted(async () => {
    await load()
    const catalog = await getServicePlans()
    featureNames.value = Object.fromEntries(
      catalog.features.map((feature) => [feature.code, feature.name])
    )
  })
  function showEvent(event: SubscriptionEvent) {
    selected.value = event
    visible.value = true
  }
</script>
<style scoped lang="scss">
  h2 {
    margin: 0;
    font-size: 20px;
  }

  .heading p {
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }

  .toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    padding: 16px;
    margin: 16px 0;
  }

  .toolbar .el-select {
    width: 160px;
  }

  .toolbar .el-input {
    width: 220px;
  }

  .panel {
    padding: 16px;
  }

  .el-pagination {
    justify-content: flex-end;
    margin-top: 16px;
  }
</style>
