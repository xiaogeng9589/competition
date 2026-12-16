<template>
  <section class="clinic-operations">
    <h3>操作记录</h3>
    <p>仅显示本店的写入请求和人员变更。请求是否成功，以业务记录为准。</p>
    <div class="filters">
      <ElDatePicker
        v-model="date"
        value-format="YYYY-MM-DD"
        placeholder="全部日期"
        clearable
        @change="search"
      />
      <ElSelect v-model="type" placeholder="全部类型" clearable @change="search">
        <ElOption v-for="(name, key) in types" :key="key" :value="key" :label="name" />
      </ElSelect>
      <ElButton :loading="loading" @click="load">刷新</ElButton>
    </div>
    <ElAlert v-if="failed" title="操作记录加载失败，请刷新重试" type="error" :closable="false" />
    <template v-else>
      <ElTable :data="items" v-loading="loading" empty-text="暂无符合条件的操作记录">
        <ElTableColumn prop="operation_time" label="操作时间" width="176" />
        <ElTableColumn label="操作人" min-width="110" show-overflow-tooltip>
          <template #default="{ row }">{{ row.operator || '未知用户' }}</template>
        </ElTableColumn>
        <ElTableColumn label="操作类型" width="126">
          <template #default="{ row }"
            ><ElTag effect="plain">{{ types[row.type] || row.type }}</ElTag></template
          >
        </ElTableColumn>
        <ElTableColumn label="操作内容" min-width="240" show-overflow-tooltip>
          <template #default="{ row }">{{ describe(row.description) }}</template>
        </ElTableColumn>
      </ElTable>
      <ElPagination
        v-if="total"
        v-model:current-page="page"
        :page-size="size"
        :total="total"
        :pager-count="5"
        layout="total, prev, pager, next"
        @current-change="load"
      />
    </template>
  </section>
</template>

<script setup lang="ts">
  import { fetchClinicOperations, type ClinicOperation } from '@/api/clinic-operations'

  const types: Record<string, string> = {
    post: '提交请求',
    put: '修改请求',
    patch: '局部修改',
    delete: '删除请求',
    update: '人员变更'
  }
  const areas: Record<string, string> = {
    'clinic-settings': '诊所设置',
    'clinic-service-items': '诊疗项目',
    'employee-schedules': '问诊排班',
    departments: '科室管理',
    'clinic-team': '人员与权限',
    inventory: '库存管理',
    drugs: '药品目录',
    registers: '预约挂号',
    executions: '治疗执行',
    prescriptions: '处方',
    patients: '患者档案',
    fees: '收费',
    settlements: '结算',
    'visit-records': '就诊记录',
    user: '账号',
    notifications: '消息通知',
    'patient-portal-inbox': '患者消息',
    medicines: '药品资料',
    pharmacy: '药房',
    ai: '智能辅助'
  }
  const actions: Record<string, string> = {
    cancel: '取消',
    call: '叫号',
    audit: '审核',
    charge: '收款',
    refund: '退费',
    read: '标记已读',
    perform: '执行',
    complete: '完成',
    dispense: '发药',
    receipts: '采购入库',
    damages: '报损',
    counts: '盘点',
    issues: '出库',
    suppliers: '供应商',
    'mark-paid': '标记已收款',
    'line-price': '调整单价',
    'workbench-action': '工作台操作',
    items: '库存项目',
    detail: '明细',
    submit: '提交',
    inspect: '验收',
    approve: '审批',
    reject: '退回',
    weekly: '每周排班',
    temporary: '临时排班',
    shifts: '班次',
    login: '登录',
    logout: '退出登录',
    'clinic-display': '诊所资料',
    printing: '打印',
    registration: '预约',
    nurses: '护士',
    'bind-doctors': '绑定医生',
    fee: '收费',
    consultation: '诊查费'
  }
  function describe(description: string) {
    const match = description.match(/^\w+ api\/([^/]+)(.*)$/)
    if (!match) return description
    const parts = match[2].split('/').filter(Boolean)
    const labels = parts.map((part) =>
      /^\d+$/.test(part) ? '#' + part : actions[part] || areas[part] || part
    )
    return [areas[match[1]] || match[1], ...labels].join(' · ')
  }
  const type = ref('')
  const date = ref('')
  const items = ref<ClinicOperation[]>([])
  const total = ref(0)
  const size = ref(15)
  const page = ref(1)
  const loading = ref(false)
  const failed = ref(false)
  let version = 0
  async function load() {
    const id = ++version
    loading.value = true
    failed.value = false
    try {
      const data = await fetchClinicOperations({
        page: page.value,
        type: type.value || undefined,
        date: date.value || undefined
      })
      if (id !== version) return
      items.value = data.list
      total.value = data.total
      size.value = data.size
    } catch {
      if (id === version) failed.value = true
    } finally {
      if (id === version) loading.value = false
    }
  }
  function search() {
    page.value = 1
    void load()
  }
  onMounted(load)
</script>

<style scoped lang="scss">
  .clinic-operations {
    min-height: 230px;
    h3 {
      font-size: 18px;
    }
    p {
      font-size: 13px;
      color: var(--el-text-color-secondary);
      margin: 6px 0 20px;
    }
    .filters {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
      margin-bottom: 16px;
    }
    .filters :deep(.el-select),
    .filters :deep(.el-date-editor) {
      width: 168px;
    }
    .el-pagination {
      margin-top: 16px;
      flex-wrap: wrap;
    }
  }
</style>
