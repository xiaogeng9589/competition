<template>
  <div class="gsp-sub-page">
    <!-- 搜索栏 -->
    <div class="search-bar">
      <ElForm :inline="true" :model="searchForm">
        <ElFormItem label="药品名称">
          <ElInput
            v-model="searchForm.drug_name"
            placeholder="请输入药品名称"
            clearable
            @clear="refreshData"
          />
        </ElFormItem>
        <ElFormItem label="验收状态">
          <ElSelect
            v-model="searchForm.acceptance_status"
            placeholder="全部"
            clearable
            @change="refreshData"
            style="width: 200px"
          >
            <ElOption label="待验收" :value="1" />
            <ElOption label="已验收" :value="2" />
            <ElOption label="不合格" :value="3" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem>
          <ElButton type="primary" @click="refreshData">查询</ElButton>
        </ElFormItem>
      </ElForm>
    </div>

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

    <!-- 验收弹窗 -->
    <ElDialog v-model="dialogVisible" title="药品验收" width="600px" destroy-on-close>
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm :model="acceptForm" label-width="100px" v-if="currentRecord">
          <ElFormItem label="药品名称">
            <span>{{ currentRecord.drug?.name || '-' }}</span>
          </ElFormItem>
          <ElFormItem label="批次号">
            <span>{{ currentRecord.batch_no || '-' }}</span>
          </ElFormItem>
          <ElFormItem label="数量">
            <span>{{ currentRecord.quantity }}</span>
          </ElFormItem>
          <ElDivider content-position="left">检查项目</ElDivider>
          <ElFormItem label="外观检查" required>
            <ElRadioGroup v-model="acceptForm.appearance_check">
              <ElRadio :value="1">合格</ElRadio>
              <ElRadio :value="2">不合格</ElRadio>
            </ElRadioGroup>
          </ElFormItem>
          <ElFormItem label="包装检查" required>
            <ElRadioGroup v-model="acceptForm.package_check">
              <ElRadio :value="1">合格</ElRadio>
              <ElRadio :value="2">不合格</ElRadio>
            </ElRadioGroup>
          </ElFormItem>
          <ElFormItem label="标签检查" required>
            <ElRadioGroup v-model="acceptForm.label_check">
              <ElRadio :value="1">合格</ElRadio>
              <ElRadio :value="2">不合格</ElRadio>
            </ElRadioGroup>
          </ElFormItem>
          <ElFormItem label="单据检查" required>
            <ElRadioGroup v-model="acceptForm.document_check">
              <ElRadio :value="1">合格</ElRadio>
              <ElRadio :value="2">不合格</ElRadio>
            </ElRadioGroup>
          </ElFormItem>
          <ElDivider content-position="left">附加信息</ElDivider>
          <ElFormItem label="发票号">
            <ElInput v-model="acceptForm.invoice_no" placeholder="请输入发票号" />
          </ElFormItem>
          <ElFormItem label="运输单号">
            <ElInput v-model="acceptForm.transport_no" placeholder="请输入运输单号" />
          </ElFormItem>
          <ElFormItem label="验收备注">
            <ElInput
              v-model="acceptForm.acceptance_remark"
              type="textarea"
              :rows="2"
              placeholder="请输入备注"
            />
          </ElFormItem> </ElForm
      ></ElScrollbar>
      <template #footer>
        <ElButton @click="dialogVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="submitLoading" @click="handleSubmitAccept"
          >确认验收</ElButton
        >
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, h } from 'vue'
  import { ElMessage, ElTag, ElButton as ElBtn } from 'element-plus'
  import { useTable } from '@/hooks/core/useTable'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetAcceptanceList, fetchAcceptDrug } from '@/api/drug-gsp'

  defineOptions({ name: 'GspAcceptance' })

  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? 0)

  const dialogVisible = ref(false)
  const submitLoading = ref(false)
  const currentRecord = ref<any>(null)

  const searchForm = ref({
    drug_name: '',
    acceptance_status: undefined as number | undefined
  })

  const acceptForm = ref({
    appearance_check: 1,
    package_check: 1,
    label_check: 1,
    document_check: 1,
    invoice_no: '',
    transport_no: '',
    acceptance_remark: ''
  })

  const statusMap: Record<number, { text: string; type: string }> = {
    1: { text: '待验收', type: 'warning' },
    2: { text: '已验收', type: 'success' },
    3: { text: '不合格', type: 'danger' }
  }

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
      apiFn: fetchGetAcceptanceList,
      apiParams: {
        clinic_id: clinicId.value,
        page: 1,
        page_size: 20,
        ...searchForm.value
      },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        {
          prop: 'drug.name',
          label: '药品名称',
          minWidth: 140,
          formatter: (row: any) => row?.drug?.name || '-'
        },
        { prop: 'batch_no', label: '批次号', width: 120 },
        {
          prop: 'quantity',
          label: '入库数量',
          width: 90,
          formatter: (row: any) => row.quantity || 0
        },
        { prop: 'supplier', label: '供应商', width: 120 },
        { prop: 'manufacturer', label: '生产厂家', width: 120 },
        {
          prop: 'acceptance_status',
          label: '验收状态',
          width: 100,
          formatter: (row: any) => {
            const status = statusMap[row.acceptance_status] || { text: '待验收', type: 'warning' }
            return h(ElTag, { type: status.type as any, size: 'small' }, () => status.text)
          }
        },
        {
          prop: 'acceptance_person',
          label: '验收人',
          width: 90,
          formatter: (row: any) => row?.acceptance_person?.real_name || '-'
        },
        { prop: 'acceptance_time', label: '验收时间', width: 170 },
        { prop: 'in_time', label: '入库时间', width: 170 },
        {
          prop: 'action',
          label: '操作',
          width: 100,
          fixed: 'right',
          formatter: (row: any) => {
            if (row.acceptance_status === 1) {
              return h(
                ElBtn,
                {
                  type: 'primary',
                  link: true,
                  size: 'small',
                  onClick: () => handleAccept(row)
                },
                () => '验收'
              )
            }
            return h('span', { style: 'color: #999' }, '已处理')
          }
        }
      ]
    }
  })

  const handleAccept = (row: any) => {
    currentRecord.value = row
    acceptForm.value = {
      appearance_check: 1,
      package_check: 1,
      label_check: 1,
      document_check: 1,
      invoice_no: '',
      transport_no: '',
      acceptance_remark: ''
    }
    dialogVisible.value = true
  }

  const handleSubmitAccept = async () => {
    if (!currentRecord.value) return
    submitLoading.value = true
    try {
      await fetchAcceptDrug(currentRecord.value.id, acceptForm.value)
      ElMessage.success('验收完成')
      dialogVisible.value = false
      refreshData()
    } catch (e: any) {
      ElMessage.error(e?.message || '验收失败')
    } finally {
      submitLoading.value = false
    }
  }
</script>

<style scoped lang="scss">
  .gsp-sub-page {
    height: 100%;
    display: flex;
    flex-direction: column;

    .search-bar {
      flex-shrink: 0;
      margin-bottom: 12px;
    }

    :deep(.art-table-card) {
      flex: 1;
      margin-top: 0;
    }
  }
</style>
