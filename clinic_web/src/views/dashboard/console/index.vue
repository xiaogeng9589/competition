<!-- 诊所工作台首页 -->
<template>
  <div class="console-page">
    <section v-if="!owner || !management" class="role-home art-card">
      <header>
        <div>
          <h2>{{ title }}</h2>
          <span>{{ workspace.current?.name }} · {{ workspace.role?.name }}</span>
        </div>
        <div class="freshness">
          <span v-if="workspace.current?.access_mode === 'read_only'">只读</span>
          <span v-if="failed">更新失败</span>
          <span v-else-if="updated">{{ updated }} 更新</span>
          <ElButton circle :loading="loading" aria-label="刷新工作台" @click="refresh">
            <ArtSvgIcon icon="ri:refresh-line" />
          </ElButton>
        </div>
      </header>
      <nav v-if="actions.length" :class="{ compact: management }" aria-label="岗位快捷入口">
        <button
          v-for="item in actions"
          :key="item.path"
          type="button"
          @click="router.push(item.path)"
        >
          <ArtSvgIcon :icon="item.icon" class="entry-icon" />
          <span class="caption"
            ><strong>{{ item.title }}</strong
            ><small v-if="!management">{{ item.note }}</small></span
          >
          <b v-if="!management && item.count">{{ updated ? badges.counts[item.count] : '—' }}</b>
          <ArtSvgIcon icon="ri:arrow-right-s-line" />
        </button>
      </nav>
      <ElEmpty v-else-if="!management" description="当前岗位暂无可用业务入口" />
    </section>
    <template v-if="management">
      <ElResult
        v-if="loadError && !overview"
        icon="error"
        title="工作台数据加载失败"
        sub-title="请检查网络连接或稍后重试"
      >
        <template #extra>
          <ElButton type="primary" @click="loadOverview()">重新加载</ElButton>
        </template>
      </ElResult>

      <template v-else-if="overview">
        <CardList :kpis="overview.kpis" />

        <ElRow :gutter="16" class="console-row trends">
          <ElCol class="console-column" :sm="24" :md="12" :lg="10">
            <TodoList v-if="operating" :todos="overview.todos" />
            <ActiveUser v-else :visit-chart="overview.visit_chart" />
          </ElCol>
          <ElCol class="console-column" :sm="24" :md="12" :lg="14">
            <SalesOverview
              :revenue-chart="overview.revenue_chart"
              :range="revenueRange"
              @update:range="handleRangeChange"
            />
          </ElCol>
        </ElRow>

        <ElRow :gutter="16" class="console-row operations">
          <ElCol class="console-column" :sm="24" :md="24" :lg="12">
            <NewUser :queue="overview.today_queue" />
          </ElCol>
          <ElCol class="console-column" :sm="24" :md="12" :lg="6">
            <Dynamic :activities="overview.recent_activities" />
          </ElCol>
          <ElCol class="console-column" :sm="24" :md="12" :lg="6">
            <ActiveUser v-if="operating" :visit-chart="overview.visit_chart" />
            <TodoList v-else :todos="overview.todos" />
          </ElCol>
        </ElRow>
      </template>
      <div v-else class="art-card" v-loading="loading"><ElSkeleton :rows="6" /></div>
    </template>
  </div>
</template>

<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { useSidebarBadgeStore } from '@/store/modules/sidebarBadge'
  import { roleActions } from './role-actions'
  import {
    fetchDashboardOverview,
    type DashboardOverview,
    type DashboardRevenueRange
  } from '@/api/dashboard'
  import CardList from './modules/card-list.vue'
  import ActiveUser from './modules/active-user.vue'
  import SalesOverview from './modules/sales-overview.vue'
  import NewUser from './modules/new-user.vue'
  import Dynamic from './modules/dynamic-stats.vue'
  import TodoList from './modules/todo-list.vue'

  defineOptions({ name: 'Console' })

  const workspace = useWorkspaceStore()
  const badges = useSidebarBadgeStore()
  const router = useRouter()
  const role = computed(() => workspace.role?.code || '')
  const owner = computed(() => role.value === 'DOCTOR_ADMIN')
  const operating = computed(() => role.value === 'ADMIN')
  const management = computed(
    () => workspace.isClinicManager && workspace.permissions.includes('REPORT_REVENUE')
  )
  const title = computed(
    () =>
      (
        ({
          ADMIN: '诊所运营',
          DOCTOR_ADMIN: '医生工作台',
          DOCTOR: '医生工作台',
          NURSE: '护理执行',
          RECEPTIONIST: '前台与收费',
          PHARMACIST: '药房与库存'
        }) as Record<string, string>
      )[role.value] || '岗位工作台'
  )
  const actions = computed(() =>
    roleActions(role.value, management.value).filter(
      (item) =>
        router.getRoutes().some((route) => route.path === item.path.split('?')[0]) &&
        (!item.permission || workspace.permissions.includes(item.permission))
    )
  )
  const loading = ref(false)
  const loadError = ref(false)
  const revenueRange = ref<DashboardRevenueRange>('7d')
  const overview = ref<DashboardOverview | null>(null)
  const updated = computed(() => (management.value ? overview.value?.updated_at : badges.updatedAt))
  const failed = computed(() => (management.value ? loadError.value : badges.failed))
  let requestId = 0
  async function loadOverview(range: DashboardRevenueRange = revenueRange.value) {
    const id = ++requestId
    loading.value = true
    loadError.value = false
    try {
      const next = await fetchDashboardOverview(range)
      if (id === requestId) {
        overview.value = next
        revenueRange.value = range
      }
    } catch {
      if (id === requestId) loadError.value = true
    } finally {
      if (id === requestId) loading.value = false
    }
  }

  async function refresh() {
    if (management.value) return loadOverview()
    loading.value = true
    try {
      await badges.refresh(true)
    } finally {
      loading.value = false
    }
  }
  function handleRangeChange(range: DashboardRevenueRange) {
    if (range !== revenueRange.value || loading.value) void loadOverview(range)
  }
  watch(
    [role, management, () => workspace.id],
    () => {
      requestId++
      overview.value = null
      revenueRange.value = '7d'
      if (management.value) void loadOverview()
      else void badges.refresh()
    },
    { immediate: true }
  )
</script>

<style scoped lang="scss">
  .console-page {
    box-sizing: border-box;
    width: 100%;
    min-width: 0;
    max-width: 100%;
    height: auto !important;
    min-height: 100%;
    overflow-x: clip;
    background: transparent;
  }

  .console-row,
  .console-column {
    min-width: 0;
  }

  .console-page :deep(.art-card),
  .console-page :deep(.el-table) {
    min-width: 0;
    max-width: 100%;
  }
  .trends :deep(.todo-card) {
    height: 400px;
    margin-bottom: 16px;
  }
  .operations :deep(.visit-card) {
    height: 368px;
  }
  .role-home {
    padding: 20px 24px;
    margin-bottom: 16px;
    header,
    .freshness,
    nav button {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    header {
      justify-content: space-between;
      flex-wrap: wrap;
    }
    h2 {
      margin: 0 0 4px;
      font-size: 20px;
      font-weight: 650;
    }
    header span,
    small {
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }
    nav {
      display: grid;
      gap: 14px;
      grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr));
      margin-top: 20px;
    }
    nav button {
      border-radius: var(--custom-radius);
      text-align: left;
      min-width: 0;
      padding: 24px 18px;
      background: var(--el-fill-color-light);
      color: var(--el-text-color-primary);
      cursor: pointer;
      &:hover,
      &:focus-visible {
        background: var(--el-color-primary-light-9);
        color: var(--el-color-primary);
      }
    }
    .entry-icon {
      color: var(--el-color-primary);
      font-size: 23px;
    }
    .caption {
      display: grid;
      gap: 5px;
      flex: 1;
    }
    strong {
      font-size: 16px;
      font-weight: 600;
    }
    b {
      font-size: 26px;
      font-variant-numeric: tabular-nums;
      color: var(--el-color-primary);
    }
    .compact {
      grid-template-columns: repeat(auto-fit, minmax(min(100%, 145px), 1fr));
      gap: 8px;
      margin-top: 14px;
      button {
        padding: 11px 12px;
        gap: 8px;
      }
      strong {
        font-size: 14px;
      }
      .entry-icon {
        font-size: 18px;
      }
    }
    @media (max-width: 640px) {
      padding: 14px;
      .compact {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }
  }
</style>
