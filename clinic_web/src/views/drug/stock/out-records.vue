<!-- 出库记录页面 -->
<template>
  <div class="out-records-page">
    <ElCard class="art-table-card" shadow="never">
      <template #header>
        <div class="card-header">
          <span>出库记录</span>
          <ElButton type="primary" @click="handleAdd" v-ripple>
            <template #icon>
              <i class="i-ep-minus" />
            </template>
            药品出库
          </ElButton>
        </div>
      </template>

      <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData" />

      <ArtTable
        :loading="loading"
        :data="data"
        :columns="columns"
        :pagination="pagination"
        @pagination:size-change="handleSizeChange"
        @pagination:current-change="handleCurrentChange"
      />
    </ElCard>

    <!-- 出库弹窗 -->
    <OutDialog v-model:visible="dialogVisible" @success="handleSuccess" />
  </div>
</template>

<script setup lang="ts">
  import { ref, computed } from 'vue'
  import { useTable } from '@/hooks/core/useTable'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetOutStockList } from '@/api/drug'
  import OutDialog from './modules/out-dialog.vue'

  defineOptions({ name: 'StockOutRecords' })

  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? 0)

  const dialogVisible = ref(false)

  // 出库类型映射
  const outTypeMap: Record<number, string> = {
    1: '处方出库',
    2: '损耗出库',
    3: '退货出库',
    4: '其他出库'
  }

  // 使用 useTable hook 管理出库记录
  const {
    columns,
    columnChecks,
    data,
    loading,
    pagination,
    handleSizeChange,
    handleCurrentChange,
    refreshData
  } = useTable({
    core: {
      apiFn: fetchGetOutStockList,
      apiParams: { clinic_id: clinicId.value, page: 1, page_size: 15 },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        { prop: 'drug_name', label: '药品名称', minWidth: 150 },
        { prop: 'spec', label: '规格', width: 120 },
        { prop: 'quantity', label: '数量', width: 80 },
        { prop: 'batch_no', label: '批次号', width: 120 },
        {
          prop: 'out_type',
          label: '出库类型',
          width: 120,
          formatter: (row: any) => outTypeMap[row.out_type] || '未知'
        },
        { prop: 'related_no', label: '关联单号', width: 150 },
        { prop: 'operator_name', label: '操作人', width: 100 },
        { prop: 'remark', label: '备注', minWidth: 150 },
        { prop: 'created_at', label: '出库时间', minWidth: 180 }
      ]
    }
  })

  // 打开出库弹窗
  const handleAdd = () => {
    dialogVisible.value = true
  }

  // 出库成功
  const handleSuccess = () => {
    refreshData()
  }
</script>

<style scoped lang="scss">
  .out-records-page {
    height: 100%;
    display: flex;
    flex-direction: column;

    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    :deep(.art-table-card) {
      flex: 1;
      margin-top: 0;
    }
  }
</style>
