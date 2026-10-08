<template>
  <div class="gsp-sub-page">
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
        <ElFormItem label="养护类型">
          <ElSelect
            v-model="searchForm.maintenance_type"
            placeholder="全部"
            clearable
            @change="refreshData"
            style="width: 200px"
          >
            <ElOption label="日常养护" value="daily" />
            <ElOption label="专项养护" value="special" />
            <ElOption label="应急养护" value="emergency" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="养护结论">
          <ElSelect
            v-model="searchForm.maintenance_result"
            placeholder="全部"
            clearable
            @change="refreshData"
            style="width: 200px"
          >
            <ElOption label="正常" value="normal" />
            <ElOption label="异常" value="abnormal" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem>
          <ElButton type="primary" @click="refreshData">查询</ElButton>
          <ElButton type="primary" @click="handleAdd">
            <template #icon><i class="i-ep-plus" /></template>
            新增养护记录
          </ElButton>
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

    <!-- 新增养护记录弹窗 -->
    <ElDialog v-model="dialogVisible" title="新增养护记录" width="600px" destroy-on-close>
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm :model="form" label-width="100px">
          <ElFormItem label="药品" required>
            <ElSelect
              v-model="form.drug_id"
              filterable
              placeholder="请选择药品"
              style="width: 100%"
            >
              <ElOption
                v-for="d in drugOptions"
                :key="d.id"
                :label="`${d.name} (${d.spec})`"
                :value="d.id"
              />
            </ElSelect>
          </ElFormItem>
          <ElFormItem label="养护类型" required>
            <ElSelect v-model="form.maintenance_type" placeholder="请选择" style="width: 100%">
              <ElOption label="日常养护" value="daily" />
              <ElOption label="专项养护" value="special" />
              <ElOption label="应急养护" value="emergency" />
            </ElSelect>
          </ElFormItem>
          <ElFormItem label="养护内容" required>
            <ElInput
              v-model="form.maintenance_content"
              type="textarea"
              :rows="3"
              placeholder="请输入养护内容"
            />
          </ElFormItem>
          <ElFormItem label="养护结论" required>
            <ElRadioGroup v-model="form.maintenance_result">
              <ElRadio value="normal">正常</ElRadio>
              <ElRadio value="abnormal">异常</ElRadio>
            </ElRadioGroup>
          </ElFormItem>
          <ElFormItem label="问题描述" v-if="form.maintenance_result === 'abnormal'">
            <ElInput
              v-model="form.problem_description"
              type="textarea"
              :rows="2"
              placeholder="请描述发现的问题"
            />
          </ElFormItem>
          <ElFormItem label="处理措施" v-if="form.maintenance_result === 'abnormal'">
            <ElInput
              v-model="form.treatment_measures"
              type="textarea"
              :rows="2"
              placeholder="请输入处理措施"
            />
          </ElFormItem> </ElForm
      ></ElScrollbar>
      <template #footer>
        <ElButton @click="dialogVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="submitLoading" @click="handleSubmit">确认</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, h, onMounted } from 'vue'
  import { ElMessage, ElTag } from 'element-plus'
  import { useTable } from '@/hooks/core/useTable'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetMaintenanceList, fetchAddMaintenance } from '@/api/drug-gsp'
  import { fetchGetDrugList } from '@/api/drug'

  defineOptions({ name: 'GspMaintenance' })

  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? 0)

  const dialogVisible = ref(false)
  const submitLoading = ref(false)
  const drugOptions = ref<any[]>([])

  const searchForm = ref({
    drug_name: '',
    maintenance_type: '',
    maintenance_result: ''
  })

  const form = ref({
    drug_id: undefined as number | undefined,
    maintenance_type: 'daily',
    maintenance_content: '',
    maintenance_result: 'normal',
    problem_description: '',
    treatment_measures: ''
  })

  const typeMap: Record<string, string> = {
    daily: '日常养护',
    special: '专项养护',
    emergency: '应急养护'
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
      apiFn: fetchGetMaintenanceList,
      apiParams: { clinic_id: clinicId.value, page: 1, page_size: 20 },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        {
          prop: 'drug.name',
          label: '药品名称',
          minWidth: 140,
          formatter: (row: any) => row?.drug?.name || '-'
        },
        {
          prop: 'maintenance_type',
          label: '养护类型',
          width: 100,
          formatter: (row: any) => typeMap[row.maintenance_type] || row.maintenance_type
        },
        { prop: 'maintenance_content', label: '养护内容', minWidth: 200 },
        {
          prop: 'maintenance_result',
          label: '养护结论',
          width: 90,
          formatter: (row: any) => {
            const isNormal = row.maintenance_result === 'normal'
            return h(ElTag, { type: isNormal ? 'success' : 'danger', size: 'small' }, () =>
              isNormal ? '正常' : '异常'
            )
          }
        },
        { prop: 'problem_description', label: '问题描述', minWidth: 150 },
        { prop: 'treatment_measures', label: '处理措施', minWidth: 150 },
        {
          prop: 'maintenance_person',
          label: '养护人',
          width: 90,
          formatter: (row: any) => row?.maintenance_person?.real_name || '-'
        },
        { prop: 'maintenance_time', label: '养护时间', width: 170 }
      ]
    }
  })

  const loadDrugs = async () => {
    try {
      const res: any = await fetchGetDrugList({
        clinic_id: clinicId.value,
        page: 1,
        page_size: 500
      })
      drugOptions.value = res?.data?.list || []
    } catch {
      /* ignore */
    }
  }

  onMounted(loadDrugs)

  const handleAdd = () => {
    form.value = {
      drug_id: undefined,
      maintenance_type: 'daily',
      maintenance_content: '',
      maintenance_result: 'normal',
      problem_description: '',
      treatment_measures: ''
    }
    dialogVisible.value = true
  }

  const handleSubmit = async () => {
    if (!form.value.drug_id) {
      ElMessage.warning('请选择药品')
      return
    }
    if (!form.value.maintenance_content) {
      ElMessage.warning('请输入养护内容')
      return
    }
    submitLoading.value = true
    try {
      await fetchAddMaintenance(form.value)
      ElMessage.success('养护记录创建成功')
      dialogVisible.value = false
      refreshData()
    } catch (e: any) {
      ElMessage.error(e?.message || '创建失败')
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
