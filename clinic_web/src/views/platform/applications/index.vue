<template>
  <div class="page-content">
    <div class="heading"
      ><h2>诊所入驻审核</h2><ElButton :loading="loading" @click="load">刷新</ElButton></div
    >
    <div class="art-card panel">
      <div class="toolbar"
        ><ElSelect v-model="status" clearable placeholder="全部审核状态" @change="search"
          ><ElOption label="待审核" :value="0" /><ElOption label="已通过" :value="1" /><ElOption
            label="已驳回"
            :value="2" /></ElSelect
      ></div>
      <ElAlert v-if="loadError" title="申请列表加载失败，请重试" type="error" :closable="false" />
      <ElTable v-loading="loading" :data="rows" empty-text="暂无入驻申请">
        <ElTableColumn prop="clinic_name" label="诊所名称" min-width="180" /><ElTableColumn
          prop="user.real_name"
          label="服务联系人"
          width="120"
        /><ElTableColumn prop="clinic_phone" label="联系方式" width="145" /><ElTableColumn
          prop="clinic_address"
          label="诊所地址"
          min-width="200"
          show-overflow-tooltip
        /><ElTableColumn prop="created_at" label="申请时间" width="170" />
        <ElTableColumn label="状态" width="100"
          ><template #default="{ row }"
            ><ElTag
              :type="row.status === 0 ? 'warning' : row.status === 1 ? 'success' : 'danger'"
              >{{ statusLabels[row.status as 0 | 1 | 2] }}</ElTag
            ></template
          ></ElTableColumn
        >
        <ElTableColumn
          prop="review_remark"
          label="审核说明"
          min-width="180"
          show-overflow-tooltip
        />
        <ElTableColumn label="操作" width="150" fixed="right"
          ><template #default="{ row }"
            ><template v-if="row.status === 0 && canReview"
              ><ElButton type="success" link @click="review(row, 'approve')">通过</ElButton
              ><ElButton type="danger" link @click="review(row, 'reject')">驳回</ElButton></template
            ><span v-else>—</span></template
          ></ElTableColumn
        >
      </ElTable>
      <ElPagination
        v-model:current-page="page"
        :total="total"
        :page-size="20"
        layout="total, prev, pager, next"
        @current-change="load"
      />
    </div>
    <ElDialog
      v-model="visible"
      :title="action === 'approve' ? '通过入驻审核' : '驳回入驻申请'"
      width="520px"
      ><ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm label-width="90px"
          ><ElFormItem label="诊所">{{ selected?.clinic_name }}</ElFormItem
          ><ElFormItem v-if="action === 'approve'" label="试用期限"
            ><ElRadioGroup v-model="trialMonths"
              ><ElRadioButton :value="1">1 个月</ElRadioButton
              ><ElRadioButton :value="2">2 个月</ElRadioButton
              ><ElRadioButton :value="3">3 个月</ElRadioButton></ElRadioGroup
            ></ElFormItem
          ><ElFormItem label="审核说明" required
            ><ElInput
              v-model="remark"
              type="textarea"
              :rows="3"
              maxlength="500"
              show-word-limit /></ElFormItem></ElForm></ElScrollbar
      ><template #footer
        ><ElButton @click="visible = false">取消</ElButton
        ><ElButton type="primary" :loading="saving" @click="save">确认审核</ElButton></template
      ></ElDialog
    >
  </div>
</template>
<script setup lang="ts">
  import { ElMessage } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import {
    fetchClinicApplications,
    fetchReviewClinicApplication,
    type ClinicApplication
  } from '@/api/platform'
  defineOptions({ name: 'PlatformApplications' })
  const workspace = useWorkspaceStore(),
    canReview = computed(() => workspace.buttons.includes('PLATFORM_APPLICATION_REVIEW'))
  const rows = ref<ClinicApplication[]>([]),
    loading = ref(false),
    loadError = ref(false),
    status = ref<number | undefined>(0),
    page = ref(1),
    total = ref(0)
  const selected = ref<ClinicApplication | null>(null),
    action = ref<'approve' | 'reject'>('approve'),
    visible = ref(false),
    remark = ref(''),
    trialMonths = ref<1 | 2 | 3>(1),
    saving = ref(false)
  const statusLabels = { 0: '待审核', 1: '已通过', 2: '已驳回' }
  async function load() {
    loading.value = true
    loadError.value = false
    try {
      const response = await fetchClinicApplications({
        page: page.value,
        size: 20,
        status: status.value
      })
      rows.value = response.list
      total.value = response.total
    } catch {
      rows.value = []
      total.value = 0
      loadError.value = true
    } finally {
      loading.value = false
    }
  }
  function search() {
    page.value = 1
    load()
  }
  function review(row: ClinicApplication, next: 'approve' | 'reject') {
    selected.value = row
    action.value = next
    trialMonths.value = 1
    remark.value = ''
    visible.value = true
  }
  async function save() {
    if (!selected.value || saving.value) return
    if (!remark.value.trim()) return void ElMessage.warning('请填写审核说明')
    saving.value = true
    try {
      await fetchReviewClinicApplication(
        selected.value.id,
        action.value,
        remark.value.trim(),
        trialMonths.value
      )
      visible.value = false
      ElMessage.success('审核结果已保存')
      await load()
    } finally {
      saving.value = false
    }
  }
  onMounted(load)
</script>
<style scoped lang="scss">
  .heading {
    display: flex;
    gap: 16px;
    align-items: center;
    justify-content: space-between;
  }

  h2 {
    margin: 0;
    font-size: 20px;
  }

  .panel {
    padding: 16px;
    margin-top: 16px;
  }

  .toolbar {
    margin-bottom: 16px;
  }

  .toolbar .el-select {
    width: 160px;
  }

  .el-pagination {
    justify-content: flex-end;
    margin-top: 16px;
  }
</style>
