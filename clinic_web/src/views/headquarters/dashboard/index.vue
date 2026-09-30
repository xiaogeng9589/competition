<template>
  <div class="headquarters-dashboard">
    <header class="headquarters-dashboard__header">
      <div>
        <p class="headquarters-dashboard__eyebrow">{{ workspaceStore.current?.name }}</p>
        <h1>{{ isMultiClinic ? '经营驾驶舱' : '诊所概览' }}</h1>
        <p>仅展示旗下诊所的脱敏汇总，不提供患者、病历或处方明细入口。</p>
      </div>
      <ElTag type="info" effect="plain">数据范围：脱敏汇总</ElTag>
    </header>

    <ElSkeleton :loading="loading" animated :rows="4">
      <div class="headquarters-dashboard__grid">
        <article v-for="card in cards" :key="card.label" class="metric-card">
          <div class="metric-card__icon"><ArtSvgIcon :icon="card.icon" /></div>
          <div>
            <span>{{ card.label }}</span>
            <strong>{{ card.value }}</strong>
            <small>{{ card.hint }}</small>
          </div>
        </article>
      </div>
    </ElSkeleton>

    <ElCard v-if="subscription" shadow="never" class="edition-card">
      <template #header>
        <div class="edition-card__header">
          <div>
            <strong>{{ subscription.edition.name }}</strong>
            <span>当前版本由平台超级管理员授权</span>
          </div>
          <ElTag :type="subscription.edition.status === 'active' ? 'success' : 'danger'">
            {{ subscription.edition.status === 'active' ? '授权有效' : '已到期/已降级' }}
          </ElTag>
        </div>
      </template>
      <ElDescriptions :column="3" border>
        <ElDescriptionsItem label="门店额度">
          {{ subscription.organization.clinics.length }} / {{ subscription.edition.max_clinics }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="主门店">
          {{ primaryClinicName }}
        </ElDescriptionsItem>
        <ElDescriptionsItem label="到期时间">
          {{ subscription.edition.expires_at || '长期有效' }}
        </ElDescriptionsItem>
      </ElDescriptions>
      <div class="edition-card__features">
        <span>已解锁功能</span>
        <ElTag v-for="feature in subscription.enabled_features" :key="feature" effect="plain">
          {{ featureNames[feature] || feature }}
        </ElTag>
      </div>
    </ElCard>

    <ElAlert
      title="隐私边界"
      type="info"
      :closable="false"
      show-icon
      description="总部统计服务使用字段白名单，只返回接诊量、收入、处方量、诊所数和库存预警数量。"
    />
  </div>
</template>

<script setup lang="ts">
  import { ElMessage } from 'element-plus'
  import {
    fetchOrganizationDashboard,
    fetchOrganizationSubscription,
    type OrganizationSubscriptionSnapshot
  } from '@/api/workspace'
  import { useWorkspaceStore } from '@/store/modules/workspace'

  defineOptions({ name: 'HeadquartersDashboard' })

  const loading = ref(true)
  const workspaceStore = useWorkspaceStore()
  const subscription = ref<OrganizationSubscriptionSnapshot | null>(null)
  const isMultiClinic = computed(() => subscription.value?.edition.code === 'MULTI_CLINIC')
  const primaryClinicName = computed(
    () =>
      subscription.value?.organization.clinics.find(
        (clinic) => clinic.id === subscription.value?.organization.primary_clinic_id
      )?.name || '—'
  )
  const featureNames: Record<string, string> = {
    CORE: '基础工作台',
    PATIENT: '患者管理',
    CLINICAL: '诊疗业务',
    PHARMACY: '药房管理',
    INVENTORY: '库存管理',
    FINANCE: '收费财务',
    REPORTS: '经营报表',
    WORKFORCE: '人员与身份',
    SETTINGS: '诊所配置',
    AUDIT: '日志审计',
    MULTI_CLINIC: '多门店管理'
  }
  const summary = ref({
    clinic_count: 0,
    visit_count: 0,
    prescription_count: 0,
    revenue_amount: '0.00',
    inventory_warning_count: 0
  })

  const cards = computed(() => [
    {
      label: '旗下诊所',
      value: summary.value.clinic_count,
      hint: '当前有效归属',
      icon: 'ri:hospital-line'
    },
    {
      label: '累计接诊量',
      value: summary.value.visit_count,
      hint: '不含患者身份',
      icon: 'ri:stethoscope-line'
    },
    {
      label: '累计收入',
      value: `¥${summary.value.revenue_amount}`,
      hint: '汇总金额',
      icon: 'ri:money-cny-circle-line'
    },
    {
      label: '处方量',
      value: summary.value.prescription_count,
      hint: '不含处方明细',
      icon: 'ri:file-list-3-line'
    },
    {
      label: '库存预警',
      value: summary.value.inventory_warning_count,
      hint: '需关注项目',
      icon: 'ri:alarm-warning-line'
    }
  ])

  onMounted(async () => {
    try {
      const [dashboard, edition] = await Promise.all([
        fetchOrganizationDashboard(),
        fetchOrganizationSubscription()
      ])
      summary.value = dashboard
      subscription.value = edition
    } catch {
      ElMessage.error('总部汇总加载失败')
    } finally {
      loading.value = false
    }
  })
</script>

<style scoped lang="scss">
  .headquarters-dashboard {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 20px;

    &__header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      padding: 24px;
      background: linear-gradient(135deg, rgb(64 128 255 / 12%), rgb(87 181 255 / 4%));
      border: 1px solid var(--art-border-color);
      border-radius: 14px;

      h1 {
        margin: 4px 0 8px;
        font-size: 24px;
      }

      p {
        margin: 0;
        color: var(--art-text-gray-600);
      }
    }

    &__eyebrow {
      font-size: 12px;
      font-weight: 600;
      color: var(--main-color) !important;
      letter-spacing: 0.12em;
    }

    &__grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 16px;
    }
  }

  .metric-card {
    display: flex;
    gap: 14px;
    align-items: center;
    min-height: 132px;
    padding: 20px;
    background: var(--art-main-bg-color);
    border: 1px solid var(--art-border-color);
    border-radius: 14px;

    &__icon {
      display: grid;
      place-items: center;
      width: 44px;
      height: 44px;
      font-size: 22px;
      color: var(--main-color);
      background: rgb(64 128 255 / 10%);
      border-radius: 12px;
    }

    span,
    small {
      display: block;
      color: var(--art-text-gray-500);
    }

    strong {
      display: block;
      margin: 5px 0;
      font-size: 24px;
    }
  }

  .edition-card {
    &__header {
      display: flex;
      align-items: center;
      justify-content: space-between;

      strong,
      span {
        display: block;
      }

      span {
        margin-top: 4px;
        color: var(--art-text-gray-500);
      }
    }

    &__features {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      align-items: center;
      margin-top: 16px;

      > span {
        margin-right: 4px;
        color: var(--art-text-gray-500);
      }
    }
  }
</style>
