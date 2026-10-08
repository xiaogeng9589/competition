<template>
  <div class="gsp-sub-page">
    <div class="search-bar">
      <ElForm :inline="true" :model="searchForm">
        <ElFormItem label="储存区域">
          <ElSelect
            v-model="searchForm.storage_area"
            placeholder="全部"
            clearable
            @change="refreshData"
            style="width: 200px"
          >
            <ElOption label="常温区" value="normal" />
            <ElOption label="阴凉区" value="cool" />
            <ElOption label="冷藏区" value="cold" />
            <ElOption label="冷冻区" value="frozen" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem label="异常状态">
          <ElSelect
            v-model="searchForm.is_abnormal"
            placeholder="全部"
            clearable
            @change="refreshData"
            style="width: 200px"
          >
            <ElOption label="正常" :value="0" />
            <ElOption label="异常" :value="1" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem>
          <ElButton type="primary" @click="refreshData">查询</ElButton>
          <ElButton type="primary" @click="handleAdd">
            <template #icon><i class="i-ep-plus" /></template>
            新增记录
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

    <!-- 新增温湿度记录弹窗 -->
    <ElDialog v-model="dialogVisible" title="新增温湿度记录" width="500px" destroy-on-close>
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm :model="form" label-width="100px">
          <ElFormItem label="储存区域" required>
            <ElSelect v-model="form.storage_area" placeholder="请选择" style="width: 100%">
              <ElOption label="常温区" value="normal" />
              <ElOption label="阴凉区" value="cool" />
              <ElOption label="冷藏区" value="cold" />
              <ElOption label="冷冻区" value="frozen" />
            </ElSelect>
          </ElFormItem>
          <ElFormItem label="温度(℃)" required>
            <ElInputNumber
              v-model="form.temperature"
              :precision="1"
              :step="0.5"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="湿度(%)" required>
            <ElInputNumber
              v-model="form.humidity"
              :precision="1"
              :step="1"
              :min="0"
              :max="100"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="是否异常" required>
            <ElRadioGroup v-model="form.is_abnormal">
              <ElRadio :value="false">正常</ElRadio>
              <ElRadio :value="true">异常</ElRadio>
            </ElRadioGroup>
          </ElFormItem>
          <ElFormItem label="异常原因" v-if="form.is_abnormal">
            <ElInput
              v-model="form.abnormal_reason"
              type="textarea"
              :rows="2"
              placeholder="请输入异常原因"
            />
          </ElFormItem>
          <ElFormItem label="处理措施" v-if="form.is_abnormal">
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
  import { ref, computed, h } from 'vue'
  import { ElMessage, ElTag } from 'element-plus'
  import { useTable } from '@/hooks/core/useTable'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { fetchGetTemperatureList, fetchAddTemperature } from '@/api/drug-gsp'

  defineOptions({ name: 'GspTemperature' })

  const workspaceStore = useWorkspaceStore()
  const clinicId = computed(() => workspaceStore.current?.clinic_id ?? 0)

  const dialogVisible = ref(false)
  const submitLoading = ref(false)

  const searchForm = ref({
    storage_area: '',
    is_abnormal: undefined as number | undefined
  })

  const areaMap: Record<string, string> = {
    normal: '常温区',
    cool: '阴凉区',
    cold: '冷藏区',
    frozen: '冷冻区'
  }

  const form = ref({
    storage_area: 'normal',
    temperature: 25.0,
    humidity: 50.0,
    is_abnormal: false,
    abnormal_reason: '',
    treatment_measures: ''
  })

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
      apiFn: fetchGetTemperatureList,
      apiParams: { clinic_id: clinicId.value, page: 1, page_size: 20 },
      columnsFactory: () => [
        { type: 'index', width: 60, label: '序号' },
        {
          prop: 'storage_area',
          label: '储存区域',
          width: 100,
          formatter: (row: any) => areaMap[row.storage_area] || row.storage_area
        },
        {
          prop: 'temperature',
          label: '温度(℃)',
          width: 100,
          formatter: (row: any) => `${row.temperature}℃`
        },
        {
          prop: 'humidity',
          label: '湿度(%)',
          width: 100,
          formatter: (row: any) => `${row.humidity}%`
        },
        {
          prop: 'is_abnormal',
          label: '状态',
          width: 80,
          formatter: (row: any) => {
            return h(
              ElTag,
              {
                type: row.is_abnormal ? 'danger' : 'success',
                size: 'small'
              },
              () => (row.is_abnormal ? '异常' : '正常')
            )
          }
        },
        { prop: 'abnormal_reason', label: '异常原因', minWidth: 150 },
        { prop: 'treatment_measures', label: '处理措施', minWidth: 150 },
        {
          prop: 'monitor_person',
          label: '监测人',
          width: 90,
          formatter: (row: any) => row?.monitor_person?.real_name || '-'
        },
        { prop: 'monitor_time', label: '监测时间', width: 170 }
      ]
    }
  })

  const handleAdd = () => {
    form.value = {
      storage_area: 'normal',
      temperature: 25.0,
      humidity: 50.0,
      is_abnormal: false,
      abnormal_reason: '',
      treatment_measures: ''
    }
    dialogVisible.value = true
  }

  const handleSubmit = async () => {
    submitLoading.value = true
    try {
      await fetchAddTemperature(form.value)
      ElMessage.success('温湿度记录创建成功')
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
