<!-- 药品档案管理页面 -->
<template>
  <div class="medicine-page art-full-height">
    <ArtSearchBar
      v-model="searchForm"
      :items="searchItems"
      @reset="resetSearchParams"
      @search="handleSearch"
    />

    <ElCard class="art-table-card" shadow="never">
      <ArtTableHeader v-model:columns="columnChecks" :loading="loading" @refresh="refreshData">
        <template #left>
          <ElButton v-auth="'DRUG_ARCHIVE_CREATE'" @click="showDialog('add')" v-ripple>新建档案</ElButton>
          <ElButton v-auth="'DRUG_ARCHIVE_IMPORT'" @click="importDialogVisible = true" v-ripple>导入医保目录</ElButton>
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

      <MedicineFormDialog
        v-model:visible="dialogVisible"
        :type="dialogType"
        :medicine-data="currentData"
        @submit="handleDialogSubmit"
      />

      <InsuranceImportDialog v-model:visible="importDialogVisible" @success="refreshData" />
    </ElCard>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, nextTick, h } from 'vue'
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import { useTable } from '@/hooks/core/useTable'
  import { useAuth } from '@/hooks/core/useAuth'
  import {
    fetchGetMedicineList,
    fetchDeleteMedicine,
    fetchToggleMedicineStatus
  } from '@/api/medicine'
  import MedicineFormDialog from './modules/medicine-form-dialog.vue'
  import InsuranceImportDialog from './modules/insurance-import-dialog.vue'
  import { ElTag, ElMessageBox, ElMessage } from 'element-plus'
  import { DialogType } from '@/types'

  defineOptions({ name: 'MedicineArchive' })

  const { hasAuth } = useAuth()

  const dialogType = ref<DialogType>('add')
  const dialogVisible = ref(false)
  const importDialogVisible = ref(false)
  const currentData = ref<Record<string, any>>({})

  const searchForm = ref({
    keyword: undefined,
    type: undefined,
    dosage_form: undefined,
    prescription_type: undefined,
    status: undefined
  })

  const searchItems = computed(() => [
    {
      label: '关键词',
      key: 'keyword',
      type: 'input',
      placeholder: '通用名/商品名/批准文号/厂家',
      clearable: true
    },
    {
      label: '类型',
      key: 'type',
      type: 'select',
      props: {
        placeholder: '请选择类型',
        clearable: true,
        options: [
          { label: '中成药', value: '中成药' },
          { label: '化学药', value: '化学药' },
          { label: '抗生素', value: '抗生素' },
          { label: '生物制品', value: '生物制品' },
          { label: '中药饮片', value: '中药饮片' }
        ]
      }
    },
    {
      label: '剂型',
      key: 'dosage_form',
      type: 'select',
      props: {
        placeholder: '请选择剂型',
        clearable: true,
        options: [
          { label: '片剂', value: '片剂' },
          { label: '胶囊', value: '胶囊' },
          { label: '注射剂', value: '注射剂' },
          { label: '颗粒剂', value: '颗粒剂' },
          { label: '口服液', value: '口服液' },
          { label: '软膏', value: '软膏' },
          { label: '滴眼液', value: '滴眼液' },
          { label: '喷雾剂', value: '喷雾剂' }
        ]
      }
    },
    {
      label: '处方类型',
      key: 'prescription_type',
      type: 'select',
      props: {
        placeholder: '请选择',
        clearable: true,
        options: [
          { label: '甲类非处方', value: '甲类非处方' },
          { label: '乙类非处方', value: '乙类非处方' },
          { label: '处方药', value: '处方药' }
        ]
      }
    },
    {
      label: '状态',
      key: 'status',
      type: 'select',
      props: {
        placeholder: '请选择状态',
        clearable: true,
        options: [
          { label: '启用', value: '1' },
          { label: '禁用', value: '0' }
        ]
      }
    }
  ])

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
      apiFn: fetchGetMedicineList,
      apiParams: { page: 1, size: 20, ...searchForm.value },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        { prop: 'generic_name', label: '通用名', minWidth: 140 },
        { prop: 'trade_name', label: '商品名', minWidth: 120 },
        { prop: 'approval_number', label: '批准文号', minWidth: 160 },
        { prop: 'type', label: '类型', width: 100 },
        {
          prop: 'department_name',
          label: '分类',
          width: 100,
          formatter: (row: any) => row.department_name || row.department?.name || '-'
        },
        { prop: 'dosage_form', label: '剂型', width: 80 },
        { prop: 'manufacturer', label: '生产厂家', minWidth: 160 },
        {
          prop: 'spec_info',
          label: '规格',
          minWidth: 140,
          formatter: (row: any) => {
            const parts = []
            if (row.dosage && row.dosage_unit) parts.push(`${row.dosage}${row.dosage_unit}`)
            parts.push(`${row.min_pack_qty}${row.min_pack_unit}/${row.pack_unit}`)
            return parts.join('*')
          }
        },
        {
          prop: 'retail_price',
          label: '零售价',
          width: 110,
          formatter: (row: any) => `¥${row.retail_price}/${row.pack_unit}`
        },
        { prop: 'prescription_type', label: '处方类型', width: 110 },
        {
          prop: 'insurance_type',
          label: '医保类别',
          width: 100,
          formatter: (row: any) => {
            if (!row.insurance_type) return '-'
            const typeMap: any = {
              甲类: 'success',
              乙类: 'warning',
              丙类: 'info'
            }
            return h(
              ElTag,
              { type: typeMap[row.insurance_type] || '', size: 'small' },
              () => row.insurance_type
            )
          }
        },
        {
          prop: 'storage_condition',
          label: '储存条件',
          width: 100,
          formatter: (row: any) => {
            if (!row.storage_condition) return '-'
            const badges: any = {
              常温: { text: '常温', type: '' },
              阴凉: { text: '阴凉', type: 'info' },
              冷藏: { text: '冷藏', type: 'primary' },
              冷冻: { text: '冷冻', type: 'warning' }
            }
            const badge = badges[row.storage_condition] || { text: row.storage_condition, type: '' }
            return h(ElTag, { type: badge.type, size: 'small' }, () => badge.text)
          }
        },
        {
          prop: 'is_special_drug',
          label: '特殊药品',
          width: 100,
          formatter: (row: any) => {
            if (row.is_special_drug === 1) {
              return h(
                ElTag,
                { type: 'danger', size: 'small' },
                () => row.special_drug_type || '特殊'
              )
            }
            return '-'
          }
        },
        {
          prop: 'status',
          label: '状态',
          width: 80,
          formatter: (row: any) =>
            h(ElTag, { type: row.status === 1 ? 'success' : 'info', size: 'small' }, () =>
              row.status === 1 ? '启用' : '禁用'
            )
        },
        { prop: 'created_at', label: '创建时间', minWidth: 170 },
        {
          prop: 'operation',
          label: '操作',
          width: 180,
          fixed: 'right',
          formatter: (row: any) =>
            h('div', [
              hasAuth('DRUG_ARCHIVE_EDIT')
                ? h(ArtButtonTable, { type: 'edit', onClick: () => showDialog('edit', row) })
                : null,
              hasAuth('DRUG_ARCHIVE_TOGGLE')
                ? h(ArtButtonTable, {
                    icon: row.status === 1 ? 'ri:close-circle-line' : 'ri-checkbox-circle-line',
                    iconClass:
                      row.status === 1 ? 'bg-warning/12 text-warning' : 'bg-success/12 text-success',
                    onClick: () => handleToggleStatus(row)
                  })
                : null,
              hasAuth('DRUG_ARCHIVE_DELETE')
                ? h(ArtButtonTable, { type: 'delete', onClick: () => handleDelete(row) })
                : null
            ])
        }
      ]
    }
  })

  const handleSearch = () => {
    Object.assign(searchParams, searchForm.value)
    getData()
  }

  const showDialog = (type: DialogType, row?: Record<string, any>) => {
    dialogType.value = type
    currentData.value = row || {}
    nextTick(() => (dialogVisible.value = true))
  }

  const handleToggleStatus = async (row: Record<string, any>) => {
    const action = row.status === 1 ? '禁用' : '启用'
    try {
      await ElMessageBox.confirm(`确定要${action}该药品档案吗？`, `${action}确认`, {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      })
      await fetchToggleMedicineStatus(row.id)
      ElMessage.success(`${action}成功`)
      refreshData()
    } catch (error: any) {
      if (error !== 'cancel') console.error(`${action}失败:`, error)
    }
  }

  const handleDelete = (row: Record<string, any>) => {
    ElMessageBox.confirm('确定要删除该药品档案吗？删除后不可恢复。', '删除确认', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'error'
    }).then(async () => {
      try {
        await fetchDeleteMedicine(row.id)
        ElMessage.success('删除成功')
        refreshData()
      } catch (error) {
        console.error('删除失败:', error)
      }
    })
  }

  const handleDialogSubmit = () => {
    dialogVisible.value = false
    currentData.value = {}
    refreshData()
  }
</script>
