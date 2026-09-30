<!-- 结算管理页面 -->
<template>
  <div class="settlement-page art-full-height">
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
          <ElSpace wrap>
            <ElButton @click="showSettleDialog('cash')" v-ripple>现金结算</ElButton>
            <ElButton @click="showSettleDialog('insurance')" v-ripple>医保结算</ElButton>
            <ElButton @click="showSettleDialog('online')" v-ripple>线上结算</ElButton>
          </ElSpace>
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

      <SettlementDialog
        v-model:visible="settleDialogVisible"
        :type="settleType"
        :settle-data="currentData"
        @submit="handleDialogSubmit"
      />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, nextTick, h } from 'vue'
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import { useTable } from '@/hooks/core/useTable'
  import { fetchGetSettlementList } from '@/api/finance'
  import SettlementDialog from './modules/settlement-dialog.vue'
  import { ElTag } from 'element-plus'

  defineOptions({ name: 'Settlement' })

  const settleDialogVisible = ref(false)
  const settleType = ref<'cash' | 'insurance' | 'online'>('cash')
  const currentData = ref<Record<string, any>>({})
  const searchBarRef = ref()

  const searchForm = ref({
    patient_name: undefined,
    settle_type: undefined
  })

  const searchItems = computed(() => [
    {
      label: '患者姓名',
      key: 'patient_name',
      type: 'input',
      placeholder: '请输入患者姓名',
      clearable: true
    },
    {
      label: '结算方式',
      key: 'settle_type',
      type: 'select',
      props: {
        placeholder: '请选择结算方式',
        options: [
          { label: '现金', value: '现金' },
          { label: '医保', value: '医保' },
          { label: '微信', value: '微信' },
          { label: '支付宝', value: '支付宝' }
        ]
      }
    }
  ])

  const SETTLE_TYPE_MAP: Record<string, { text: string; type: 'success' | 'primary' | 'warning' }> =
    {
      现金: { text: '现金', type: 'success' },
      医保: { text: '医保', type: 'primary' },
      微信: { text: '微信', type: 'warning' },
      支付宝: { text: '支付宝', type: 'warning' }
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
      apiFn: fetchGetSettlementList,
      apiParams: { page: 1, size: 20, ...searchForm.value },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        { prop: 'no', label: '结算单号', width: 250 },
        {
          prop: 'patient',
          label: '患者姓名',
          formatter: (row: any) => row.patient?.name || '-'
        },
        {
          prop: 'actual_pay',
          label: '结算金额',
          width: 100,
          formatter: (row: any) => `¥${row.actual_pay || 0}`
        },
        {
          prop: 'pay_type',
          label: '结算方式',
          width: 100,
          formatter: (row: any) => {
            const config = SETTLE_TYPE_MAP[row.pay_type] || {
              text: row.pay_type || '未知',
              type: 'success' as const
            }
            return h(ElTag, { type: config.type }, () => config.text)
          }
        },
        {
          prop: 'operator',
          label: '操作人',
          formatter: (row: any) => row.operator?.real_name || '-'
        },
        { prop: 'pay_time', label: '结算时间', minWidth: 180 },
        {
          prop: 'operation',
          label: '操作',
          width: 160,
          fixed: 'right',
          formatter: (row: any) =>
            h('div', [
              h(ArtButtonTable, {
                type: 'view',
                onClick: () => showSettleDialog('cash', row)
              })
            ])
        }
      ]
    }
  })

  const handleSearch = () => {
    Object.assign(searchParams, searchForm.value)
    getData()
  }

  const showSettleDialog = (type: 'cash' | 'insurance' | 'online', row?: Record<string, any>) => {
    settleType.value = type
    currentData.value = row || {}
    nextTick(() => (settleDialogVisible.value = true))
  }

  const handleDialogSubmit = () => {
    settleDialogVisible.value = false
    currentData.value = {}
    refreshData()
  }
</script>
