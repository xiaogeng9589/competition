<template>
  <div class="gsp-page art-full-height">
    <ElTabs v-model="activeTab" type="border-card" class="gsp-tabs">
      <ElTabPane label="药品验收" name="acceptance">
        <Acceptance />
      </ElTabPane>
      <ElTabPane label="养护记录" name="maintenance">
        <Maintenance />
      </ElTabPane>
      <ElTabPane label="温湿度监测" name="temperature">
        <Temperature />
      </ElTabPane>
      <ElTabPane label="药品追溯" name="trace">
        <Trace />
      </ElTabPane>
    </ElTabs>
  </div>
</template>

<script setup lang="ts">
  import { ref } from 'vue'
  import Acceptance from './acceptance.vue'
  import Maintenance from './maintenance.vue'
  import Temperature from './temperature.vue'
  import Trace from './trace.vue'

  defineOptions({ name: 'DrugGsp' })

  const activeTab = ref('acceptance')
</script>

<style scoped lang="scss">
  .gsp-page {
    :deep(.gsp-tabs) {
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
