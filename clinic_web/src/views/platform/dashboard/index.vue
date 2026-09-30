<template>
  <div class="page-content platform-dashboard">
    <div class="heading"
      ><div><h2>平台工作台</h2><p>诊所的软件订阅、授权状态与到期跟进。</p></div
      ><ElButton :loading="loading" @click="load">刷新</ElButton></div
    >
    <ElAlert
      v-if="loadError"
      title="工作台加载失败，请重试"
      type="error"
      show-icon
      :closable="false"
    />
    <div class="metric-grid" v-loading="loading"
      ><div v-for="item in metrics" :key="item.label" class="metric art-card-sm"
        ><ArtSvgIcon :icon="item.icon" class="metric-icon" /><div
          ><span>{{ item.label }}</span
          ><strong>{{ item.value }}</strong></div
        ></div
      ></div
    >
    <div class="art-card shortcuts"
      ><ElButton @click="router.push('/platform/subscriptions')">诊所与订阅</ElButton
      ><ElButton v-if="canPlans" @click="router.push('/platform/plans')">套餐与功能</ElButton
      ><ElButton @click="router.push('/platform/expiry')">到期与续期</ElButton
      ><ElButton v-if="canAudit" @click="router.push('/platform/subscription-audit')"
        >授权审计</ElButton
      ><ElButton v-if="canReview" @click="router.push('/platform/organizations')"
        >入驻审核（{{ summary?.pending_applications ?? '—' }}）</ElButton
      ></div
    >
    <div class="art-card expiring"
      ><div class="heading"
        ><h3>未来 30 天到期</h3
        ><ElButton link type="primary" @click="router.push('/platform/expiry')"
          >查看全部</ElButton
        ></div
      ><ElTable :data="upcoming" empty-text="未来 30 天暂无到期订阅"
        ><ElTableColumn prop="name" label="诊所" min-width="180" /><ElTableColumn
          prop="plan_name"
          label="套餐"
          min-width="140"
        /><ElTableColumn prop="expires_at" label="到期时间" min-width="170" /><ElTableColumn
          label="剩余天数"
          width="110"
          ><template #default="{ row }">{{ row.remaining_days }} 天</template></ElTableColumn
        ></ElTable
      ></div
    >
    <p class="privacy"
      ><ArtSvgIcon
        icon="ri:shield-check-line"
      />平台管理仅展示诊所主体、套餐、有效期与授权信息，联系人信息默认脱敏。</p
    >
  </div>
</template>
<script setup lang="ts">
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import {
    getSubscriptionSummary,
    getSubscriptions,
    type Summary,
    type SubscriptionRow
  } from '@/api/platform-subscriptions'
  defineOptions({ name: 'PlatformDashboard' })
  const router = useRouter(),
    workspace = useWorkspaceStore(),
    loading = ref(false),
    loadError = ref(false)
  const summary = ref<Summary | null>(null),
    upcoming = ref<SubscriptionRow[]>([])
  const canPlans = computed(() => workspace.permissions.includes('PLATFORM_PLAN_MANAGE'))
  const canAudit = computed(() => workspace.permissions.includes('PLATFORM_AUDIT_VIEW'))
  const canReview = computed(() => workspace.buttons.includes('PLATFORM_APPLICATION_REVIEW'))
  const metrics = computed(() => [
    { label: '诊所总数', value: summary.value?.total ?? '—', icon: 'ri:hospital-line' },
    { label: '有效订阅', value: summary.value?.active ?? '—', icon: 'ri:checkbox-circle-line' },
    { label: '试用中', value: summary.value?.trial ?? '—', icon: 'ri:time-line' },
    { label: '已到期', value: summary.value?.expired ?? '—', icon: 'ri:calendar-close-line' },
    { label: '7 天内到期', value: summary.value?.expiring_7 ?? '—', icon: 'ri:alarm-warning-line' },
    {
      label: '30 天内到期',
      value: summary.value?.expiring_30 ?? '—',
      icon: 'ri:calendar-event-line'
    },
    { label: '已暂停订阅', value: summary.value?.paused ?? '—', icon: 'ri:pause-circle-line' },
    { label: '人工只读', value: summary.value?.read_only ?? '—', icon: 'ri:lock-line' }
  ])
  async function load() {
    loading.value = true
    loadError.value = false
    const results = await Promise.allSettled([
      getSubscriptionSummary(),
      getSubscriptions({ expiring_days: 30, size: 10 })
    ])
    if (results[0].status === 'fulfilled') summary.value = results[0].value
    else {
      summary.value = null
      loadError.value = true
    }
    if (results[1].status === 'fulfilled') upcoming.value = results[1].value.list
    else {
      upcoming.value = []
      loadError.value = true
    }
    loading.value = false
  }
  onMounted(load)
</script>
<style scoped lang="scss">
  .heading {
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
    margin: 0;
    font-size: 16px;
  }

  .heading p,
  .privacy {
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }

  .metric-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin: 16px 0;
  }

  .metric {
    display: flex;
    gap: 14px;
    align-items: center;
    padding: 20px;
  }

  .metric-icon {
    font-size: 26px;
    color: var(--el-color-primary);
  }

  .metric span,
  .metric strong {
    display: block;
  }

  .metric span {
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }

  .metric strong {
    margin-top: 6px;
    font-size: 24px;
  }

  .shortcuts {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    padding: 16px;
  }

  .shortcuts .el-button {
    margin-left: 0;
  }

  .expiring {
    padding: 20px;
    margin-top: 16px;
  }

  .expiring .heading {
    margin-bottom: 12px;
  }

  .privacy {
    display: flex;
    gap: 8px;
    align-items: center;
    margin-top: 18px;
  }

  @media (width <= 1000px) {
    .metric-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
</style>
