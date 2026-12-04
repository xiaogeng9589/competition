<!-- 诊所工作台首页 -->
<template>
  <div class="console-page" v-loading="loading && !overview">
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

      <ElRow :gutter="16" class="console-row">
        <ElCol class="console-column" :sm="24" :md="12" :lg="10">
          <ActiveUser :visit-chart="overview.visit_chart" />
        </ElCol>
        <ElCol class="console-column" :sm="24" :md="12" :lg="14">
          <SalesOverview
            :revenue-chart="overview.revenue_chart"
            :range="revenueRange"
            @update:range="handleRangeChange"
          />
        </ElCol>
      </ElRow>

      <ElRow :gutter="16" class="console-row">
        <ElCol class="console-column" :sm="24" :md="24" :lg="12">
          <NewUser :queue="overview.today_queue" />
        </ElCol>
        <ElCol class="console-column" :sm="24" :md="12" :lg="6">
          <Dynamic :activities="overview.recent_activities" />
        </ElCol>
        <ElCol class="console-column" :sm="24" :md="12" :lg="6">
          <TodoList :todos="overview.todos" />
        </ElCol>
      </ElRow>
    </template>
  </div>
</template>

<script setup lang="ts">
  import { onActivated, onMounted, ref } from 'vue'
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

  const loading = ref(true)
  const loadError = ref(false)
  const revenueRange = ref<DashboardRevenueRange>('7d')
  const overview = ref<DashboardOverview | null>(null)

  const loadOverview = async (range: DashboardRevenueRange = revenueRange.value) => {
    loading.value = true
    loadError.value = false
    try {
      overview.value = await fetchDashboardOverview(range)
    } catch {
      loadError.value = true
    } finally {
      loading.value = false
    }
  }

  const handleRangeChange = (nextRange: DashboardRevenueRange) => {
    if (nextRange === revenueRange.value) return
    revenueRange.value = nextRange
    void loadOverview(nextRange)
  }

  onMounted(() => {
    void loadOverview()
  })

  onActivated(() => {
    void loadOverview()
  })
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
</style>
