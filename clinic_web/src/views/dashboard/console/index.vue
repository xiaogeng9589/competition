<!-- 工作台页面 -->
<template>
  <div class="console-page">
    <CardList></CardList>

    <ElRow :gutter="20" class="console-row">
      <ElCol class="console-column" :sm="24" :md="12" :lg="10">
        <ActiveUser />
      </ElCol>
      <ElCol class="console-column" :sm="24" :md="12" :lg="14">
        <SalesOverview />
      </ElCol>
    </ElRow>

    <ElRow :gutter="20" class="console-row">
      <ElCol class="console-column" :sm="24" :md="24" :lg="12">
        <NewUser />
      </ElCol>
      <ElCol class="console-column" :sm="24" :md="12" :lg="6">
        <Dynamic />
      </ElCol>
      <ElCol class="console-column" :sm="24" :md="12" :lg="6">
        <TodoList />
      </ElCol>
    </ElRow>
  </div>
</template>

<script setup lang="ts">
  import CardList from './modules/card-list.vue'
  import ActiveUser from './modules/active-user.vue'
  import SalesOverview from './modules/sales-overview.vue'
  import NewUser from './modules/new-user.vue'
  import Dynamic from './modules/dynamic-stats.vue'
  import TodoList from './modules/todo-list.vue'

  defineOptions({ name: 'Console' })
</script>

<style scoped lang="scss">
  .console-page {
    box-sizing: border-box;
    width: 100%;
    min-width: 0;
    max-width: 100%;
    overflow-x: hidden;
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
