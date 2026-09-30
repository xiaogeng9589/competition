<!-- 药品领用页面 -->
<template>
  <div class="apply-page art-full-height">
    <ArtSearchBar
      ref="searchBarRef"
      v-model="searchForm"
      :items="searchItems"
      @reset="resetSearchParams"
      @search="handleSearch"
    />

    <ElCard class="art-table-card" shadow="never">
      <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData">
        <template #left>
          <ElButton v-auth="'DRUG_APPLY_CREATE'" @click="showDialog('add')" v-ripple>新增领用申请</ElButton>
        </template>
      </ArtTableHeader>

      <ArtTable
        :loading="loading"
        :data="data"
        :columns="columns"
        :pagination="pagination"
        @pagination:size-change="handleSizeChange"
        @pagination:current-change="handleCurrentChange"
      />

      <ApplyDialog
        v-model:visible="dialogVisible"
        :type="dialogType"
        :apply-data="currentData"
        @submit="handleDialogSubmit"
      />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, nextTick, h } from 'vue'
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import { useTable } from '@/hooks/core/useTable'
  import { useAuth } from '@/hooks/core/useAuth'
  import { fetchGetDrugApplyList, fetchAuditDrugApply, fetchCancelDrugApply } from '@/api/stock'
  import ApplyDialog from './modules/apply-dialog.vue'
  import { ElTag, ElMessageBox, ElMessage } from 'element-plus'
  import { DialogType } from '@/types'

  defineOptions({ name: 'DrugApply' })

  const { hasAuth } = useAuth()

  const dialogType = ref<DialogType>('add')
  const dialogVisible = ref(false)
  const currentData = ref<Record<string, any>>({})
  const searchBarRef = ref()

  const searchForm = ref({
    status: undefined
  })

  const searchItems = computed(() => [
    {
      label: '状态',
      key: 'status',
      type: 'select',
      props: {
        placeholder: '请选择状态',
        options: [
          { label: '待审核', value: '1' },
          { label: '已通过', value: '2' },
          { label: '已拒绝', value: '3' },
          { label: '已取消', value: '4' }
        ]
      }
    }
  ])

  const STATUS_MAP: Record<
    number,
    { text: string; type: 'warning' | 'success' | 'danger' | 'info' }
  > = {
    1: { text: '待审核', type: 'warning' },
    2: { text: '已通过', type: 'success' },
    3: { text: '已拒绝', type: 'danger' },
    4: { text: '已取消', type: 'info' }
  }

  const {
    columns,
    columnChecks,
    data,
    loading,
    pagination,
    getData,
    searchParams,
    resetSearchParams,
    handleSizeChange,
    handleCurrentChange,
    refreshData
  } = useTable({
    core: {
      apiFn: fetchGetDrugApplyList,
      apiParams: { page: 1, size: 20, ...searchForm.value },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        {
          prop: 'title',
          label: '申请标题',
          minWidth: 150
        },
        {
          prop: 'items',
          label: '申请药品',
          minWidth: 200,
          formatter: (row: any) => {
            if (!row.items || row.items.length === 0) return '-'
            return row.items
              .map((item: any) => `${item.drug?.name || '-'}(${item.apply_quantity})`)
              .join('、')
          }
        },
        {
          prop: 'applicant',
          label: '申请人',
          width: 150,
          formatter: (row: any) => row.applicant?.real_name || '-'
        },
        {
          prop: 'apply_time',
          label: '申请时间',
          width: 180
        },
        {
          prop: 'status',
          label: '状态',
          width: 100,
          formatter: (row: any) => {
            const config = STATUS_MAP[row.status] || { text: '未知', type: 'info' as const }
            return h(ElTag, { type: config.type }, () => config.text)
          }
        },
        {
          prop: 'remark',
          label: '备注',
          minWidth: 150,
          showOverflowTooltip: true
        },
        {
          prop: 'operation',
          label: '操作',
          width: 200,
          fixed: 'right',
          formatter: (row: any) =>
            h(
              'div',
              { style: 'display: flex; gap: 4px;' },
              [
                hasAuth('DRUG_APPLY_VIEW')
                  ? h(ArtButtonTable, {
                      type: 'view',
                      onClick: () => showDialog('view' as DialogType, row)
                    })
                  : null,
                row.status === 1 && hasAuth('DRUG_APPLY_AUDIT')
                  ? h(ArtButtonTable, {
                      type: 'success' as any,
                      text: '通过',
                      onClick: () => handleAudit(row, true)
                    })
                  : null,
                row.status === 1 && hasAuth('DRUG_APPLY_AUDIT')
                  ? h(ArtButtonTable, {
                      type: 'danger' as any,
                      text: '拒绝',
                      onClick: () => handleAudit(row, false)
                    })
                  : null,
                row.status === 1 && hasAuth('DRUG_APPLY_CANCEL')
                  ? h(ArtButtonTable, {
                      type: 'warning' as any,
                      text: '取消',
                      onClick: () => handleCancel(row)
                    })
                  : null
              ].filter(Boolean)
            )
        }
      ]
    }
  })

  const handleSearch = () => {
    Object.assign(searchParams, searchForm.value)
    getData()
  }

  const showDialog = (type: DialogType, row?: any) => {
    dialogType.value = type
    currentData.value = row || {}
    nextTick(() => (dialogVisible.value = true))
  }

  const handleAudit = (row: any, approved: boolean) => {
    ElMessageBox.confirm(`确定要${approved ? '通过' : '拒绝'}该申请吗？`, '审核确认', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    }).then(async () => {
      try {
        await fetchAuditDrugApply(row.id, { approved })
        ElMessage.success(approved ? '审核通过' : '已拒绝')
        refreshData()
      } catch (error) {
        console.error('审核失败:', error)
      }
    })
  }

  const handleCancel = (row: any) => {
    ElMessageBox.confirm('确定要取消该申请吗？', '取消申请', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    }).then(async () => {
      try {
        await fetchCancelDrugApply(row.id)
        ElMessage.success('取消成功')
        refreshData()
      } catch (error) {
        console.error('取消失败:', error)
      }
    })
  }

  const handleDialogSubmit = () => {
    dialogVisible.value = false
    currentData.value = {}
    refreshData()
  }
</script>
