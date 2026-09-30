<!-- 库存管理页面 -->
<template>
  <div class="stock-page art-full-height">
    <ElTabs v-model="activeTab" type="border-card" class="stock-tabs">
      <!-- 入库记录 -->
      <ElTabPane label="入库记录" name="in-records">
        <StockInRecords ref="inRecordsRef" />
      </ElTabPane>

      <!-- 出库记录 -->
      <ElTabPane label="出库记录" name="out-records">
        <StockOutRecords ref="outRecordsRef" />
      </ElTabPane>

      <!-- 库存预警 -->
      <ElTabPane label="库存预警" name="alert">
        <StockAlert />
      </ElTabPane>
    </ElTabs>
  </div>
</template>

<script setup lang="ts">
  import { ref } from 'vue'
  import StockInRecords from './in-records.vue'
  import StockOutRecords from './out-records.vue'
  import StockAlert from './alert.vue'

  defineOptions({ name: 'DrugStock' })

  const activeTab = ref('in-records')
  const inRecordsRef = ref()
  const outRecordsRef = ref()
</script>

<style scoped lang="scss">
  .stock-page {
    :deep(.stock-tabs) {
      height: 100%;
      display: flex;
      flex-direction: column;

      .el-tabs__header {
        flex-shrink: 0;
      }

      .el-tabs__content {
        flex: 1;
        padding: 20px;
        overflow: hidden;
        display: flex;
        flex-direction: column;

        .el-tab-pane {
          height: 100%;
          display: flex;
          flex-direction: column;
        }
      }
    }
  }
</style>
