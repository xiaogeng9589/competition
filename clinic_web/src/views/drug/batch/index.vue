<!-- 药品批次管理页面 -->
<template>
  <div class="drug-batch-page art-full-height">
    <ArtSearchBar
      v-model="searchForm"
      :items="searchItems"
      @reset="resetSearchParams"
      @search="handleSearch"
    />

    <ElCard class="art-table-card" shadow="never">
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

    <!-- 编辑弹窗 -->
    <ElDialog
      v-model="dialogVisible"
      title="编辑批次"
      width="500px"
      align-center
      :close-on-click-modal="false"
    >
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm ref="formRef" :model="formData" :rules="formRules" label-width="100px">
          <ElFormItem label="药品名称">
            <ElInput v-model="formData.drug_name" disabled />
          </ElFormItem>
          <ElFormItem label="批次号">
            <ElInput v-model="formData.batch_no" disabled />
          </ElFormItem>
          <ElFormItem label="当前库存">
            <ElInput v-model="formData.stock" disabled />
          </ElFormItem>
          <ElFormItem label="生产日期" prop="production_date">
            <ElDatePicker
              v-model="formData.production_date"
              type="date"
              placeholder="请选择生产日期"
              value-format="YYYY-MM-DD"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="有效期至" prop="expiry_date">
            <ElDatePicker
              v-model="formData.expiry_date"
              type="date"
              placeholder="请选择有效期"
              value-format="YYYY-MM-DD"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="备注" prop="remark">
            <ElInput v-model="formData.remark" type="textarea" :rows="3" placeholder="请输入备注" />
          </ElFormItem> </ElForm
      ></ElScrollbar>
      <template #footer>
        <ElButton @click="dialogVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="submitLoading" @click="handleSubmit">提交</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, h } from 'vue'
  import { ElMessage, ElTag, type FormInstance, type FormRules } from 'element-plus'
  import { useTable } from '@/hooks/core/useTable'
  import { useAuth } from '@/hooks/core/useAuth'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import ArtButtonTable from '@/components/core/forms/art-button-table/index.vue'
  import { fetchGetDrugBatches, fetchUpdateDrugBatch } from '@/api/drug'
  import dayjs from 'dayjs'

  defineOptions({ name: 'DrugBatch' })

  const { hasAuth } = useAuth()
  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? 0)

  // 搜索表单
  const searchForm = ref({
    drug_name: undefined,
    batch_no: undefined,
    status: undefined
  })

  const searchItems = computed(() => [
    {
      label: '药品名称',
      key: 'drug_name',
      type: 'input',
      placeholder: '请输入药品名称',
      clearable: true
    },
    {
      label: '批次号',
      key: 'batch_no',
      type: 'input',
      placeholder: '请输入批次号',
      clearable: true
    },
    {
      label: '状态',
      key: 'status',
      type: 'select',
      props: {
        placeholder: '请选择状态',
        options: [
          { label: '正常', value: 'normal' },
          { label: '近效期', value: 'near_expiry' },
          { label: '已过期', value: 'expired' }
        ]
      }
    }
  ])

  // 使用 useTable hook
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
      apiFn: fetchGetDrugBatches,
      apiParams: { page: 1, size: 15, clinic_id: clinicId.value, ...searchForm.value },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        {
          prop: 'drug.name',
          label: '药品名称',
          minWidth: 150,
          formatter: (row: any) => row.drug?.name || '-'
        },
        {
          prop: 'drug.spec',
          label: '规格',
          width: 120,
          formatter: (row: any) => row.drug?.spec || '-'
        },
        { prop: 'batch_no', label: '批次号', width: 150 },
        {
          prop: 'quantity',
          label: '库存数量',
          width: 100,
          formatter: (row: any) => `${row.quantity || 0} ${row.drug?.unit || ''}`
        },
        {
          prop: 'production_date',
          label: '生产日期',
          width: 120,
          formatter: (row: any) =>
            row.production_date ? dayjs(row.production_date).format('YYYY-MM-DD') : '-'
        },
        {
          prop: 'expiry_date',
          label: '有效期至',
          width: 120,
          formatter: (row: any) =>
            row.expiry_date ? dayjs(row.expiry_date).format('YYYY-MM-DD') : '-'
        },
        {
          prop: 'remaining_days',
          label: '剩余天数',
          width: 120,
          formatter: (row: any) => {
            const days = Math.floor(row.remaining_days || 0)

            let type: 'danger' | 'warning' | 'success' = 'success'
            if (days <= 0) type = 'danger'
            else if (days <= 30) type = 'warning'

            return h(ElTag, { type }, () => `${days} 天`)
          }
        },
        {
          prop: 'status',
          label: '状态',
          width: 100,
          formatter: (row: any) => {
            let text = '正常'
            let type: 'danger' | 'warning' | 'success' = 'success'

            if (row.is_expired) {
              text = '已过期'
              type = 'danger'
            } else if (row.is_near_expiry) {
              text = '近效期'
              type = 'warning'
            }

            return h(ElTag, { type }, () => text)
          }
        },
        {
          prop: 'manufacturer',
          label: '生产厂家',
          minWidth: 150,
          formatter: (row: any) => row.manufacturer || '-'
        },
        {
          prop: 'created_at',
          label: '创建时间',
          minWidth: 180,
          formatter: (row: any) =>
            row.created_at ? dayjs(row.created_at).format('YYYY-MM-DD HH:mm:ss') : '-'
        },
        {
          prop: 'operation',
          label: '操作',
          width: 100,
          fixed: 'right',
          formatter: (row: any) => {
            const buttons = []

            if (hasAuth('DRUG_BATCH_EDIT')) {
              buttons.push(h(ArtButtonTable, { type: 'edit', onClick: () => showDialog(row) }))
            }

            return h('div', buttons)
          }
        }
      ]
    }
  })

  const handleSearch = () => {
    Object.assign(searchParams, { clinic_id: clinicId.value, ...searchForm.value })
    getData()
  }

  // 弹窗相关
  const dialogVisible = ref(false)
  const formRef = ref<FormInstance>()
  const submitLoading = ref(false)
  const formData = ref({
    id: undefined as number | undefined,
    drug_name: '',
    batch_no: '',
    stock: 0,
    production_date: '',
    expiry_date: '',
    remark: ''
  })

  const formRules: FormRules = {
    production_date: [{ required: true, message: '请选择生产日期', trigger: 'change' }],
    expiry_date: [{ required: true, message: '请选择有效期', trigger: 'change' }]
  }

  const showDialog = (row: Record<string, any>) => {
    formData.value = {
      id: row.id,
      drug_name: row.drug?.name || '',
      batch_no: row.batch_no || '',
      stock: row.quantity || 0,
      production_date: row.production_date ? dayjs(row.production_date).format('YYYY-MM-DD') : '',
      expiry_date: row.expiry_date ? dayjs(row.expiry_date).format('YYYY-MM-DD') : '',
      remark: row.remark || ''
    }

    dialogVisible.value = true
  }

  const handleSubmit = async () => {
    if (!formRef.value) return

    await formRef.value.validate(async (valid) => {
      if (!valid) return

      submitLoading.value = true
      try {
        const data = {
          production_date: formData.value.production_date,
          expiry_date: formData.value.expiry_date,
          remark: formData.value.remark
        }

        await fetchUpdateDrugBatch(formData.value.id!, data)
        ElMessage.success('更新成功')

        dialogVisible.value = false
        refreshData()
      } catch (error: any) {
        console.error('提交失败:', error)
        ElMessage.error(error.response?.data?.msg || '操作失败')
      } finally {
        submitLoading.value = false
      }
    })
  }
</script>

<style scoped lang="scss">
  .drug-batch-page {
    padding: 20px;
  }
</style>
