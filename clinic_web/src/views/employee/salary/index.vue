<!-- 员工工资管理页面 -->
<template>
  <div class="employee-salary-page art-full-height">
    <!-- 搜索和统计 -->
    <ElCard shadow="never" class="mb-3">
      <ElForm :model="searchForm" inline>
        <ElFormItem label="员工">
          <ElInput
            v-model="searchForm.keyword"
            placeholder="搜索员工姓名"
            clearable
            style="width: 180px"
          />
        </ElFormItem>
        <ElFormItem label="月份">
          <ElDatePicker
            v-model="searchForm.month"
            type="month"
            placeholder="选择月份"
            value-format="YYYY-MM"
            style="width: 160px"
          />
        </ElFormItem>
        <ElFormItem label="发放状态">
          <ElSelect
            v-model="searchForm.pay_status"
            placeholder="全部"
            clearable
            style="width: 130px"
          >
            <ElOption label="待发放" value="pending" />
            <ElOption label="已发放" value="paid" />
          </ElSelect>
        </ElFormItem>
        <ElFormItem>
          <ElButton type="primary" @click="handleSearch">
            <template #icon
              ><el-icon><Search /></el-icon
            ></template>
            搜索
          </ElButton>
          <ElButton @click="resetSearch">重置</ElButton>
        </ElFormItem>
      </ElForm>
    </ElCard>

    <!-- 工资统计概览 -->
    <div class="salary-stats">
      <ElCard shadow="never" class="stat-card">
        <div class="stat-item">
          <div class="stat-value text-blue-500">{{ stats.totalEmployees }}</div>
          <div class="stat-label">在职员工</div>
        </div>
      </ElCard>
      <ElCard shadow="never" class="stat-card">
        <div class="stat-item">
          <div class="stat-value text-green-500">¥{{ formatMoney(stats.totalSalary) }}</div>
          <div class="stat-label">本月应发总额</div>
        </div>
      </ElCard>
      <ElCard shadow="never" class="stat-card">
        <div class="stat-item">
          <div class="stat-value text-orange-500">¥{{ formatMoney(stats.paidSalary) }}</div>
          <div class="stat-label">已发放总额</div>
        </div>
      </ElCard>
      <ElCard shadow="never" class="stat-card">
        <div class="stat-item">
          <div class="stat-value text-red-500">¥{{ formatMoney(stats.unpaidSalary) }}</div>
          <div class="stat-label">待发放总额</div>
        </div>
      </ElCard>
    </div>

    <ElCard class="art-table-card" shadow="never">
      <div class="table-header">
        <div class="table-header-left">
          <ElButton type="primary" @click="showSalaryDialog()">
            <template #icon
              ><el-icon><Plus /></el-icon
            ></template>
            设置工资
          </ElButton>
          <ElButton type="success" @click="batchPay" :disabled="selectedRows.length === 0">
            <template #icon
              ><el-icon><Check /></el-icon
            ></template>
            批量发放 ({{ selectedRows.length }})
          </ElButton>
        </div>
        <div class="table-header-right">
          <ElButton :icon="Refresh" circle @click="loadData" />
        </div>
      </div>

      <ElTable
        :data="tableData"
        v-loading="loading"
        stripe
        border
        @selection-change="handleSelectionChange"
      >
        <ElTableColumn type="selection" width="50" />
        <ElTableColumn type="index" width="60" label="序号" align="center" />
        <ElTableColumn prop="employee_name" label="员工姓名" width="130">
          <template #default="{ row }">
            <div class="flex items-center">
              <ElAvatar :size="28">{{ (row.employee_name || '').charAt(0) }}</ElAvatar>
              <span class="ml-2">{{ row.employee_name }}</span>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="role_name" label="职位" width="110">
          <template #default="{ row }">
            <ElTag size="small" type="info">{{ row.role_name || '未设置' }}</ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="base_salary" label="基本工资" width="120" align="right">
          <template #default="{ row }">
            <span class="font-medium">¥{{ formatMoney(row.base_salary) }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="bonus" label="奖金/补贴" width="120" align="right">
          <template #default="{ row }">
            <span class="text-green-600">+¥{{ formatMoney(row.bonus) }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="deduction" label="扣款" width="120" align="right">
          <template #default="{ row }">
            <span class="text-red-500">-¥{{ formatMoney(row.deduction) }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="actual_salary" label="实发工资" width="130" align="right">
          <template #default="{ row }">
            <span class="font-bold text-blue-600">¥{{ formatMoney(row.actual_salary) }}</span>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="month" label="工资月份" width="110" align="center" />
        <ElTableColumn prop="pay_status" label="发放状态" width="100" align="center">
          <template #default="{ row }">
            <ElTag :type="row.pay_status === 'paid' ? 'success' : 'warning'" size="small">
              {{ row.pay_status === 'paid' ? '已发放' : '待发放' }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="pay_date" label="发放日期" width="120" />
        <ElTableColumn label="操作" width="180" fixed="right" align="center">
          <template #default="{ row }">
            <ElButton type="primary" link size="small" @click="showSalaryDialog(row)"
              >编辑</ElButton
            >
            <ElButton
              v-if="row.pay_status !== 'paid'"
              type="success"
              link
              size="small"
              @click="paySalary(row)"
            >
              发放
            </ElButton>
            <ElPopconfirm title="确定要删除该工资记录吗？" @confirm="deleteSalary(row)">
              <template #reference>
                <ElButton type="danger" link size="small">删除</ElButton>
              </template>
            </ElPopconfirm>
          </template>
        </ElTableColumn>
      </ElTable>

      <div class="pagination-wrapper">
        <ElPagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.size"
          :total="pagination.total"
          :page-sizes="[10, 20, 50]"
          layout="total, sizes, prev, pager, next"
          @size-change="handleSizeChange"
          @current-change="handleCurrentChange"
        />
      </div>
    </ElCard>

    <!-- 工资设置弹窗 -->
    <ElDialog
      v-model="salaryDialogVisible"
      :title="editingSalary ? '编辑工资' : '设置工资'"
      width="550px"
      align-center
      :close-on-click-modal="false"
    >
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm :model="salaryForm" label-width="100px" :rules="salaryRules" ref="salaryFormRef">
          <ElFormItem label="员工" prop="user_id">
            <ElSelect
              v-model="salaryForm.user_id"
              placeholder="选择员工"
              filterable
              style="width: 100%"
              :disabled="!!editingSalary"
            >
              <ElOption
                v-for="emp in employeeOptions"
                :key="emp.id"
                :label="emp.real_name || emp.username"
                :value="emp.id"
              />
            </ElSelect>
          </ElFormItem>
          <ElFormItem label="工资月份" prop="month">
            <ElDatePicker
              v-model="salaryForm.month"
              type="month"
              placeholder="选择月份"
              value-format="YYYY-MM"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="基本工资" prop="base_salary">
            <ElInputNumber
              v-model="salaryForm.base_salary"
              :min="0"
              :precision="2"
              :step="500"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="奖金/补贴">
            <ElInputNumber
              v-model="salaryForm.bonus"
              :min="0"
              :precision="2"
              :step="100"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="扣款">
            <ElInputNumber
              v-model="salaryForm.deduction"
              :min="0"
              :precision="2"
              :step="50"
              style="width: 100%"
            />
          </ElFormItem>
          <ElFormItem label="实发工资">
            <div class="actual-salary">¥{{ formatMoney(computedActualSalary) }}</div>
          </ElFormItem>
          <ElFormItem label="备注">
            <ElInput v-model="salaryForm.remark" type="textarea" :rows="2" placeholder="可选备注" />
          </ElFormItem> </ElForm
      ></ElScrollbar>
      <template #footer>
        <ElButton @click="salaryDialogVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="saving" @click="saveSalary">保存</ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ref, reactive, computed, onMounted } from 'vue'
  import { Search, Plus, Refresh, Check } from '@element-plus/icons-vue'
  import { ElMessage, ElMessageBox, type FormInstance, type FormRules } from 'element-plus'
  import { fetchGetUserList } from '@/api/system-manage'
  import request from '@/utils/http'

  defineOptions({ name: 'EmployeeSalary' })

  const loading = ref(false)
  const saving = ref(false)
  const tableData = ref<any[]>([])
  const employeeOptions = ref<any[]>([])
  const selectedRows = ref<any[]>([])
  const salaryDialogVisible = ref(false)
  const editingSalary = ref<any>(null)
  const salaryFormRef = ref<FormInstance>()

  const searchForm = reactive({
    keyword: '',
    month: '',
    pay_status: ''
  })

  const pagination = reactive({ page: 1, size: 20, total: 0 })

  const stats = reactive({
    totalEmployees: 0,
    totalSalary: 0,
    paidSalary: 0,
    unpaidSalary: 0
  })

  const salaryForm = reactive({
    user_id: undefined as number | undefined,
    month: '',
    base_salary: 5000,
    bonus: 0,
    deduction: 0,
    remark: ''
  })

  const salaryRules: FormRules = {
    user_id: [{ required: true, message: '请选择员工', trigger: 'change' }],
    month: [{ required: true, message: '请选择月份', trigger: 'change' }],
    base_salary: [{ required: true, message: '请输入基本工资', trigger: 'blur' }]
  }

  const computedActualSalary = computed(() => {
    return (salaryForm.base_salary || 0) + (salaryForm.bonus || 0) - (salaryForm.deduction || 0)
  })

  const formatMoney = (val: any) => {
    const num = Number(val) || 0
    return num.toLocaleString('zh-CN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
  }

  onMounted(() => {
    loadData()
    loadEmployees()
  })

  const loadData = async () => {
    loading.value = true
    try {
      const params: any = { page: pagination.page, size: pagination.size }
      if (searchForm.keyword) params.keyword = searchForm.keyword
      if (searchForm.month) params.month = searchForm.month
      if (searchForm.pay_status) params.pay_status = searchForm.pay_status

      const res = await request.get<any>({ url: '/api/employee-salaries', params })
      const records = res?.records || res?.data || []
      tableData.value = records
      pagination.total = res?.total || records.length

      // 统计
      stats.totalEmployees = res?.stats?.totalEmployees || records.length
      stats.totalSalary =
        res?.stats?.totalSalary ||
        records.reduce((s: number, r: any) => s + Number(r.actual_salary || 0), 0)
      stats.paidSalary =
        res?.stats?.paidSalary ||
        records
          .filter((r: any) => r.pay_status === 'paid')
          .reduce((s: number, r: any) => s + Number(r.actual_salary || 0), 0)
      stats.unpaidSalary = stats.totalSalary - stats.paidSalary
    } catch {
      // 如果API尚未实现，使用模拟数据
      console.warn('工资API尚未实现，使用模拟数据')
      loadMockData()
    } finally {
      loading.value = false
    }
  }

  const loadMockData = () => {
    tableData.value = []
    stats.totalEmployees = 0
    stats.totalSalary = 0
    stats.paidSalary = 0
    stats.unpaidSalary = 0
    pagination.total = 0
  }

  const loadEmployees = async () => {
    try {
      const res = (await fetchGetUserList({ page: 1, size: 100, status: '1' })) as any
      employeeOptions.value = res?.records || res?.data || res || []
    } catch (error) {
      console.error('加载员工列表失败:', error)
    }
  }

  const handleSearch = () => {
    pagination.page = 1
    loadData()
  }
  const resetSearch = () => {
    searchForm.keyword = ''
    searchForm.month = ''
    searchForm.pay_status = ''
    pagination.page = 1
    loadData()
  }
  const handleSizeChange = (size: number) => {
    pagination.size = size
    pagination.page = 1
    loadData()
  }
  const handleCurrentChange = (page: number) => {
    pagination.page = page
    loadData()
  }
  const handleSelectionChange = (rows: any[]) => {
    selectedRows.value = rows
  }

  const showSalaryDialog = (row?: any) => {
    editingSalary.value = row || null
    if (row) {
      salaryForm.user_id = row.user_id
      salaryForm.month = row.month
      salaryForm.base_salary = row.base_salary
      salaryForm.bonus = row.bonus || 0
      salaryForm.deduction = row.deduction || 0
      salaryForm.remark = row.remark || ''
    } else {
      salaryForm.user_id = undefined
      const now = new Date()
      salaryForm.month = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`
      salaryForm.base_salary = 5000
      salaryForm.bonus = 0
      salaryForm.deduction = 0
      salaryForm.remark = ''
    }
    salaryDialogVisible.value = true
  }

  const saveSalary = async () => {
    const valid = await salaryFormRef.value?.validate().catch(() => false)
    if (!valid) return
    saving.value = true
    try {
      const data = {
        ...salaryForm,
        actual_salary: computedActualSalary.value
      }
      if (editingSalary.value?.id) {
        await request.put({ url: `/api/employee-salaries/${editingSalary.value.id}`, data })
      } else {
        await request.post({ url: '/api/employee-salaries', data })
      }
      ElMessage.success('工资保存成功')
      salaryDialogVisible.value = false
      loadData()
    } catch {
      ElMessage.error('保存失败')
    } finally {
      saving.value = false
    }
  }

  const paySalary = async (row: any) => {
    try {
      await ElMessageBox.confirm(
        `确定要发放 ${row.employee_name} 的 ${row.month} 工资 ¥${formatMoney(row.actual_salary)} 吗？`,
        '确认发放'
      )
      await request.put({ url: `/api/employee-salaries/${row.id}/pay` })
      ElMessage.success('发放成功')
      loadData()
    } catch (error: any) {
      if (error !== 'cancel') ElMessage.error('发放失败')
    }
  }

  const batchPay = async () => {
    const unpaid = selectedRows.value.filter((r) => r.pay_status !== 'paid')
    if (unpaid.length === 0) {
      ElMessage.warning('选中的记录已全部发放')
      return
    }
    try {
      await ElMessageBox.confirm(`确定要批量发放 ${unpaid.length} 条工资记录吗？`, '批量发放')
      await request.post({
        url: '/api/employee-salaries/batch-pay',
        data: { ids: unpaid.map((r) => r.id) }
      })
      ElMessage.success('批量发放成功')
      loadData()
    } catch (error: any) {
      if (error !== 'cancel') ElMessage.error('批量发放失败')
    }
  }

  const deleteSalary = async (row: any) => {
    try {
      await request.del({ url: `/api/employee-salaries/${row.id}` })
      ElMessage.success('删除成功')
      loadData()
    } catch {
      ElMessage.error('删除失败')
    }
  }
</script>

<style scoped>
  .salary-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 12px;
  }
  .stat-card {
    text-align: center;
  }
  .stat-item {
    padding: 8px 0;
  }
  .stat-value {
    font-size: 24px;
    font-weight: 700;
    margin-bottom: 4px;
  }
  .stat-label {
    font-size: 13px;
    color: #909399;
  }
  .actual-salary {
    font-size: 20px;
    font-weight: 700;
    color: var(--el-color-primary);
    line-height: 32px;
  }
  .table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
  }
  .pagination-wrapper {
    display: flex;
    justify-content: flex-end;
    margin-top: 16px;
    padding: 8px 0;
  }
  @media (max-width: 768px) {
    .salary-stats {
      grid-template-columns: repeat(2, 1fr);
    }
  }
</style>
