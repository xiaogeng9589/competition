<template>
  <div class="platform-page applications-page">
    <div class="art-card-sm toolbar">
      <div class="segmented-tabs">
        <button
          v-for="tab in statusTabs"
          :key="String(tab.value)"
          type="button"
          class="seg-btn"
          :class="{ 'is-active': status === tab.value }"
          @click="switchStatus(tab.value)"
        >
          {{ tab.label }}
        </button>
      </div>
      <div class="toolbar-right">
        <ElInput
          v-model="keyword"
          placeholder="搜索诊所名称、申请人或地址"
          clearable
          class="w-260"
          @keyup.enter="search"
          @clear="search"
        >
          <template #prefix><ArtSvgIcon icon="ri:search-line" /></template>
        </ElInput>
        <ElButton type="primary" plain @click="search">查询</ElButton>
        <ElButton :loading="loading" @click="load">刷新</ElButton>
      </div>
    </div>

    <div class="art-card panel" v-loading="loading">
      <ElAlert
        v-if="loadError"
        title="入驻申请列表加载失败，请重试"
        type="error"
        :closable="false"
        show-icon
        class="mb-3"
      />
      <ElTable :data="rows" empty-text="当前筛选条件下暂无入驻申请">
        <ElTableColumn label="拟入驻诊所" min-width="210">
          <template #default="{ row }">
            <div class="clinic-info">
              <strong>{{ row.clinic_name }}</strong>
              <span class="muted">{{ row.clinic_address || '未填写地址' }}</span>
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn label="申请人 / 联系" min-width="160">
          <template #default="{ row }">
            <div class="clinic-info">
              <span>{{ row.user?.real_name || row.user?.username || '—' }}</span>
              <span class="muted">{{ row.clinic_phone || row.user?.phone || '—' }}</span>
            </div>
          </template>
        </ElTableColumn>

        <ElTableColumn prop="created_at" label="提交时间" width="168" />

        <ElTableColumn label="审核状态" width="105">
          <template #default="{ row }">
            <ElTag
              :type="row.status === 0 ? 'warning' : row.status === 1 ? 'success' : 'danger'"
              effect="light"
            >
              {{ statusLabels[row.status as 0 | 1 | 2] }}
            </ElTag>
          </template>
        </ElTableColumn>

        <ElTableColumn label="审核记录" min-width="210">
          <template #default="{ row }">
            <template v-if="row.status !== 0">
              <div class="review-note">{{ row.review_remark || '—' }}</div>
              <span v-if="row.reviewer?.real_name || row.reviewed_at" class="muted">
                {{ row.reviewer?.real_name || '平台审核' }}
                <template v-if="row.reviewed_at"> · {{ row.reviewed_at }}</template>
              </span>
            </template>
            <span v-else class="muted">等待平台核验</span>
          </template>
        </ElTableColumn>

        <ElTableColumn label="操作" width="150" fixed="right">
          <template #default="{ row }">
            <template v-if="row.status === 0 && canReview">
              <ElButton type="success" size="small" plain @click="review(row, 'approve')">
                通过
              </ElButton>
              <ElButton type="danger" size="small" link @click="review(row, 'reject')">
                驳回
              </ElButton>
            </template>
            <span v-else class="muted">已完结</span>
          </template>
        </ElTableColumn>
      </ElTable>

      <div class="table-footer">
        <ElPagination
          v-model:current-page="page"
          :total="total"
          :page-size="20"
          layout="total, prev, pager, next"
          @current-change="load"
        />
      </div>
    </div>

    <!-- 审核弹窗 -->
    <ElDialog
      v-model="visible"
      :title="action === 'approve' ? '通过诊所入驻审核' : '驳回诊所入驻申请'"
      width="540px"
    >
      <div v-if="selected" class="review-summary">
        <div><strong>{{ selected.clinic_name }}</strong></div>
        <div class="muted">
          申请人：{{ selected.user?.real_name }} · 电话：{{ selected.clinic_phone }} ·
          地址：{{ selected.clinic_address }}
        </div>
      </div>

      <ElForm label-width="88px" class="mt-4">
        <ElFormItem v-if="action === 'approve'" label="试用期限">
          <ElRadioGroup v-model="trialMonths">
            <ElRadioButton :value="1">1 个月（标准）</ElRadioButton>
            <ElRadioButton :value="2">2 个月</ElRadioButton>
            <ElRadioButton :value="3">3 个月</ElRadioButton>
          </ElRadioGroup>
        </ElFormItem>
        <ElFormItem label="快捷说明">
          <div class="preset-chips">
            <button
              v-for="preset in remarkPresets"
              :key="preset"
              type="button"
              class="preset-chip"
              @click="remark = preset"
            >
              {{ preset }}
            </button>
          </div>
        </ElFormItem>
        <ElFormItem label="审核说明" required>
          <ElInput
            v-model="remark"
            type="textarea"
            :rows="3"
            maxlength="500"
            show-word-limit
            placeholder="请输入审核意见，将留存于审核记录"
          />
        </ElFormItem>
      </ElForm>

      <ElAlert
        v-if="action === 'approve'"
        title="审批通过后将自动激活申请人账号、创建独立诊所空间，并授予所选时长的单店试用权限。"
        type="success"
        :closable="false"
        show-icon
      />

      <template #footer>
        <ElButton @click="visible = false">取消</ElButton>
        <ElButton
          :type="action === 'approve' ? 'success' : 'danger'"
          :loading="saving"
          @click="save"
        >
          {{ action === 'approve' ? '确认通过并开通' : '确认驳回' }}
        </ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ElMessage } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import { useSidebarBadgeStore } from '@/store/modules/sidebarBadge'
  import {
    fetchClinicApplications,
    fetchReviewClinicApplication,
    type ClinicApplication
  } from '@/api/platform'

  defineOptions({ name: 'PlatformApplications' })

  const workspace = useWorkspaceStore()
  const sidebarBadgeStore = useSidebarBadgeStore()
  const canReview = computed(() => workspace.buttons.includes('PLATFORM_APPLICATION_REVIEW'))

  const statusTabs: Array<{ label: string; value: number | undefined }> = [
    { label: '全部申请', value: undefined },
    { label: '待审核', value: 0 },
    { label: '已通过', value: 1 },
    { label: '已驳回', value: 2 }
  ]

  const rows = ref<ClinicApplication[]>([])
  const loading = ref(false)
  const loadError = ref(false)
  const status = ref<number | undefined>(undefined)
  const keyword = ref('')
  const page = ref(1)
  const total = ref(0)

  const selected = ref<ClinicApplication | null>(null)
  const action = ref<'approve' | 'reject'>('approve')
  const visible = ref(false)
  const remark = ref('')
  const trialMonths = ref<1 | 2 | 3>(1)
  const saving = ref(false)

  const statusLabels = { 0: '待审核', 1: '已通过', 2: '已驳回' }

  const remarkPresets = computed(() =>
    action.value === 'approve'
      ? [
          '诊所主体资料核验无误，批准开通单店试用授权。',
          '已完成电话回访核实，同意入驻并发放试用期。'
        ]
      : [
          '诊所名称或执业地址不完整，请补充后重新提交。',
          '未能核实申请人联系方式，暂予驳回。'
        ]
  )

  async function load() {
    loading.value = true
    loadError.value = false
    try {
      const response = await fetchClinicApplications({
        page: page.value,
        size: 20,
        status: status.value,
        keyword: keyword.value || undefined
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

  function switchStatus(val: number | undefined) {
    status.value = val
    page.value = 1
    void load()
  }

  function search() {
    page.value = 1
    void load()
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
      ElMessage.success(action.value === 'approve' ? '审核通过，诊所已开通试用' : '申请已驳回')
      await load()
      void sidebarBadgeStore.refresh(true)
    } finally {
      saving.value = false
    }
  }

  onMounted(load)
</script>

<style scoped lang="scss">
  .platform-page {
    display: flex;
    flex-direction: column;
    gap: 14px;
    background: transparent;
  }

  .page-head {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 16px;
    align-items: center;
    justify-content: space-between;

    h2 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
    }

    p {
      margin: 4px 0 0;
      font-size: 13px;
      color: var(--el-text-color-secondary);
    }
  }

  .toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
  }

  .segmented-tabs {
    display: inline-flex;
    gap: 4px;
    padding: 3px;
    background: color-mix(in srgb, var(--el-text-color-primary) 5%, transparent);
    border-radius: 999px;
  }

  .seg-btn {
    padding: 5px 14px;
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 999px;
    transition: all 0.16s ease;

    &.is-active {
      font-weight: 600;
      color: var(--el-color-primary);
      background: color-mix(in srgb, var(--el-color-primary) 12%, var(--el-bg-color));
      box-shadow: 0 1px 4px color-mix(in srgb, var(--el-color-primary) 14%, transparent);
    }
  }

  .toolbar-right {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .w-260 {
    width: 260px;
  }

  .panel {
    padding: 16px;
  }

  .clinic-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
  }

  .review-note {
    font-size: 13px;
    color: var(--el-text-color-primary);
  }

  .muted {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .table-footer {
    display: flex;
    justify-content: flex-end;
    margin-top: 16px;
  }

  .review-summary {
    padding: 12px 14px;
    background: color-mix(in srgb, var(--el-color-primary) 6%, transparent);
    border: 1px solid color-mix(in srgb, var(--el-color-primary) 16%, transparent);
    border-radius: calc(var(--custom-radius) - 2px);
  }

  .preset-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  .preset-chip {
    padding: 4px 10px;
    font-size: 12px;
    color: var(--el-text-color-regular);
    cursor: pointer;
    background: color-mix(in srgb, var(--el-text-color-primary) 4%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 6px;
    transition: all 0.15s ease;

    &:hover {
      color: var(--el-color-primary);
      border-color: color-mix(in srgb, var(--el-color-primary) 35%, transparent);
    }
  }
</style>
