<template>
  <div class="compliance-board">
    <div class="board-header">
      <div>
        <h3>{{ title }}</h3>
        <p>{{ description }}</p>
      </div>
      <ElButton v-if="primaryAction" type="primary" @click="emit('primary-action')">
        <ArtSvgIcon icon="ri:add-line" />
        {{ primaryAction }}
      </ElButton>
    </div>

    <div class="summary-grid">
      <div v-for="item in metrics" :key="item.label" class="summary-item">
        <span>{{ item.label }}</span>
        <strong>{{ item.value }}</strong>
      </div>
    </div>

    <ElTable :data="rows" border class="board-table">
      <ElTableColumn prop="name" :label="t('inventoryWorkbench.board.business')" min-width="160" />
      <ElTableColumn prop="rule" :label="t('inventoryWorkbench.board.summary')" min-width="260" />
      <ElTableColumn
        prop="status"
        :label="t('inventoryWorkbench.board.status')"
        width="120"
        align="center"
      >
        <template #default="{ row }">
          <ElTag :type="row.statusType || 'info'">{{ row.status }}</ElTag>
        </template>
      </ElTableColumn>
      <ElTableColumn
        prop="owner"
        :label="t('inventoryWorkbench.board.owner')"
        width="130"
        align="center"
      />
      <ElTableColumn
        :label="t('inventoryWorkbench.board.action')"
        width="100"
        align="center"
        fixed="right"
      >
        <template #default="{ row }">
          <ElButton link type="primary" @click="emit('row-action', row)">
            {{ t('inventoryWorkbench.board.process') }}
          </ElButton>
        </template>
      </ElTableColumn>
    </ElTable>
  </div>
</template>

<script setup lang="ts">
  import { useI18n } from 'vue-i18n'

  defineOptions({ name: 'ComplianceActionBoard' })

  interface BoardRow {
    name: string
    rule: string
    status: string
    statusType: 'primary' | 'success' | 'warning' | 'info' | 'danger'
    owner: string
  }

  defineProps<{
    title: string
    description: string
    primaryAction?: string
    metrics: Array<{ label: string; value: string | number }>
    rows: BoardRow[]
  }>()

  const emit = defineEmits<{
    'primary-action': []
    'row-action': [row: BoardRow]
  }>()

  const { t } = useI18n()
</script>

<style scoped lang="scss">
  .compliance-board {
    --inventory-card-radius: calc(var(--custom-radius) / 2 + 2px);

    height: 100%;
    display: flex;
    flex-direction: column;
    gap: 14px;
  }

  .board-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 16px 18px;
    background: transparent;

    h3 {
      margin: 0;
      font-size: 18px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }

    p {
      margin: 6px 0 0;
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }
  }

  .summary-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
  }

  .summary-item {
    padding: 14px 16px;
    background: var(--el-fill-color-extra-light);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: var(--inventory-card-radius);

    span {
      display: block;
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }

    strong {
      display: block;
      margin-top: 8px;
      font-size: 22px;
      line-height: 1;
      color: var(--el-text-color-primary);
    }
  }

  .board-table {
    flex: 1;
  }

  @media (max-width: 1200px) {
    .summary-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
</style>
