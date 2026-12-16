<template>
  <div class="platform-page growth-page">
    <div class="art-card panel-card">
      <div class="panel-toolbar">
        <div class="segmented-tabs">
          <button
            type="button"
            class="seg-btn"
            :class="{ 'is-active': activeTab === 'coupons' }"
            @click="activeTab = 'coupons'"
          >
            优惠券管理（{{ coupons.length }}）
          </button>
          <button
            type="button"
            class="seg-btn"
            :class="{ 'is-active': activeTab === 'upgrades' }"
            @click="activeTab = 'upgrades'"
          >
            升级申请审核（{{ upgrades.length }}）
          </button>
        </div>
        <div class="head-actions">
          <ElButton v-if="activeTab === 'coupons'" type="primary" @click="openCouponDialog">
            <ArtSvgIcon icon="ri:add-line" class="mr-1" />
            新建优惠券
          </ElButton>
          <ElButton :loading="loading" @click="loadAll">刷新</ElButton>
        </div>
      </div>

      <!-- Tab 1: 优惠券 -->
      <div v-if="activeTab === 'coupons'" v-loading="loading">
        <ElEmpty v-if="!loading && !coupons.length" description="暂无优惠券活动" />
        <div v-else class="coupon-grid">
          <article
            v-for="coupon in coupons"
            :key="coupon.id"
            class="coupon-card"
            :class="{ 'is-disabled': coupon.status !== 1 }"
          >
            <div class="coupon-left">
              <div class="coupon-value">
                <template v-if="coupon.discount_type === 'fixed'">
                  <span>¥</span>{{ (coupon.discount_value / 100).toFixed(0) }}
                </template>
                <template v-else>
                  {{ (coupon.discount_value / 1000).toFixed(1) }}<span>折</span>
                </template>
              </div>
              <span class="coupon-type">
                {{ coupon.discount_type === 'fixed' ? '满减直降' : '折扣专享' }}
              </span>
            </div>
            <div class="coupon-body">
              <div class="coupon-top">
                <strong>{{ coupon.name }}</strong>
                <ElTag :type="coupon.status === 1 ? 'success' : 'info'" size="small">
                  {{ coupon.status === 1 ? '生效中' : '已停用' }}
                </ElTag>
              </div>
              <div class="coupon-code-row">
                <span class="code-chip">{{ coupon.code }}</span>
                <span class="muted">
                  已核销 {{ coupon.used_count }} / {{ coupon.usage_limit ?? '不限' }}
                </span>
              </div>
              <ElProgress
                v-if="coupon.usage_limit"
                :percentage="Math.min(100, Math.round((coupon.used_count / coupon.usage_limit) * 100))"
                :show-text="false"
                :stroke-width="6"
                class="mt-2"
              />
              <div class="coupon-period muted">
                有效期：{{ coupon.starts_at?.slice(0, 10) || '不限' }} 至
                {{ coupon.expires_at?.slice(0, 10) || '长期有效' }}
              </div>
            </div>
          </article>
        </div>
      </div>

      <!-- Tab 2: 升级申请 -->
      <ElTable
        v-else
        v-loading="loading"
        :data="upgrades"
        empty-text="暂无版本升级申请"
      >
        <ElTableColumn label="诊所组织" min-width="180">
          <template #default="{ row }">
            <strong>{{ row.organization?.name || '—' }}</strong>
          </template>
        </ElTableColumn>
        <ElTableColumn label="申请人" width="120">
          <template #default="{ row }">{{ row.requester?.real_name || '—' }}</template>
        </ElTableColumn>
        <ElTableColumn label="版本变更路径" min-width="210">
          <template #default="{ row }">
            <div class="upgrade-path">
              <ElTag size="small" effect="plain">{{ row.from_edition?.name }}</ElTag>
              <ArtSvgIcon icon="ri:arrow-right-line" />
              <ElTag size="small" type="primary">{{ row.to_edition?.name }}</ElTag>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="created_at" label="申请时间" width="170" />
        <ElTableColumn label="审核状态" width="105">
          <template #default="{ row }">
            <ElTag :type="upgradeTone(row.status)" effect="light">
              {{ upgradeLabel(row.status) }}
            </ElTag>
          </template>
        </ElTableColumn>
        <ElTableColumn prop="review_remark" label="审核备注" min-width="160" show-overflow-tooltip />
        <ElTableColumn label="操作" width="150" fixed="right">
          <template #default="{ row }">
            <template v-if="row.status === 'pending'">
              <ElButton type="success" size="small" plain @click="openReview(row, 'approve')">
                通过
              </ElButton>
              <ElButton type="danger" size="small" link @click="openReview(row, 'reject')">
                驳回
              </ElButton>
            </template>
            <span v-else class="muted">已处理</span>
          </template>
        </ElTableColumn>
      </ElTable>
    </div>

    <!-- 新建优惠券弹窗 -->
    <ElDialog v-model="couponVisible" title="创建平台优惠券" width="520px">
      <ElForm label-width="96px">
        <ElFormItem label="优惠码" required>
          <ElInput v-model="couponForm.code" maxlength="50" placeholder="例如 CLINIC2026（字母数字）" />
        </ElFormItem>
        <ElFormItem label="活动名称" required>
          <ElInput v-model="couponForm.name" maxlength="100" placeholder="例如 基层诊所年付直降券" />
        </ElFormItem>
        <ElFormItem label="优惠类型">
          <ElRadioGroup v-model="couponForm.discount_type">
            <ElRadioButton value="fixed">固定直减（元）</ElRadioButton>
            <ElRadioButton value="percent">折扣比例（%）</ElRadioButton>
          </ElRadioGroup>
        </ElFormItem>
        <ElFormItem :label="couponForm.discount_type === 'fixed' ? '直减金额(元)' : '折扣(%) '" required>
          <ElInputNumber
            v-if="couponForm.discount_type === 'fixed'"
            v-model="couponForm.amountYuan"
            :min="1"
            :max="100000"
            :precision="2"
            class="w-full"
          />
          <ElInputNumber
            v-else
            v-model="couponForm.percentValue"
            :min="10"
            :max="99"
            :precision="0"
            class="w-full"
          />
        </ElFormItem>
        <ElFormItem label="发放上限">
          <ElInputNumber v-model="couponForm.usage_limit" :min="1" :max="100000" class="w-full" />
        </ElFormItem>
        <ElFormItem label="立即启用">
          <ElSwitch v-model="couponForm.status" :active-value="1" :inactive-value="0" />
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="couponVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="saving" @click="submitCoupon">创建优惠券</ElButton>
      </template>
    </ElDialog>

    <!-- 升级审核弹窗 -->
    <ElDialog
      v-model="reviewVisible"
      :title="reviewAction === 'approve' ? '通过升级申请' : '驳回升级申请'"
      width="480px"
    >
      <ElForm label-width="88px">
        <ElFormItem label="申请诊所">
          <strong>{{ reviewTarget?.organization?.name }}</strong>
        </ElFormItem>
        <ElFormItem label="目标版本">
          <ElTag type="primary">{{ reviewTarget?.to_edition?.name }}</ElTag>
        </ElFormItem>
        <ElFormItem label="审核备注" :required="reviewAction === 'reject'">
          <ElInput
            v-model="reviewRemark"
            type="textarea"
            :rows="3"
            maxlength="500"
            placeholder="填写审批说明或驳回原因"
          />
        </ElFormItem>
      </ElForm>
      <template #footer>
        <ElButton @click="reviewVisible = false">取消</ElButton>
        <ElButton
          :type="reviewAction === 'approve' ? 'success' : 'danger'"
          :loading="saving"
          @click="submitReview"
        >
          确认提交
        </ElButton>
      </template>
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { ElMessage } from 'element-plus'
  import { useSidebarBadgeStore } from '@/store/modules/sidebarBadge'
  import {
    fetchPlatformCoupons,
    fetchCreatePlatformCoupon,
    fetchPlatformUpgradeRequests,
    fetchReviewUpgradeRequest,
    type PlatformCoupon,
    type UpgradeRequest
  } from '@/api/platform-commercial'

  defineOptions({ name: 'PlatformCommercialGrowth' })

  const sidebarBadgeStore = useSidebarBadgeStore()

  const activeTab = ref<'coupons' | 'upgrades'>('coupons')
  const route = useRoute()
  watch(() => route.query.tab, (value) => {
    activeTab.value = value === 'upgrades' ? 'upgrades' : 'coupons'
  }, { immediate: true })

  const loading = ref(false)
  const saving = ref(false)
  const coupons = ref<PlatformCoupon[]>([])
  const upgrades = ref<UpgradeRequest[]>([])

  const couponVisible = ref(false)
  const couponForm = reactive({
    code: '',
    name: '',
    discount_type: 'fixed' as 'fixed' | 'percent',
    amountYuan: 200,
    percentValue: 90,
    usage_limit: 50,
    status: 1 as 0 | 1
  })

  const reviewVisible = ref(false)
  const reviewAction = ref<'approve' | 'reject'>('approve')
  const reviewTarget = ref<UpgradeRequest | null>(null)
  const reviewRemark = ref('')

  const upgradeLabel = (s: string) =>
    ({ pending: '待审核', approved: '已通过待付', rejected: '已驳回', completed: '已完成' }[s] || s)

  const upgradeTone = (s: string) =>
    s === 'completed' || s === 'approved' ? 'success' : s === 'rejected' ? 'danger' : 'warning'

  async function loadAll() {
    loading.value = true
    const [cRes, uRes] = await Promise.allSettled([
      fetchPlatformCoupons(),
      fetchPlatformUpgradeRequests({ size: 100 })
    ])
    coupons.value = cRes.status === 'fulfilled' ? cRes.value.list : []
    upgrades.value = uRes.status === 'fulfilled' ? uRes.value.list : []
    loading.value = false
  }

  function openCouponDialog() {
    Object.assign(couponForm, {
      code: '',
      name: '',
      discount_type: 'fixed',
      amountYuan: 200,
      percentValue: 90,
      usage_limit: 50,
      status: 1
    })
    couponVisible.value = true
  }

  async function submitCoupon() {
    if (saving.value) return
    if (!couponForm.code.trim() || !couponForm.name.trim()) {
      ElMessage.warning('请填写优惠码和活动名称')
      return
    }
    saving.value = true
    try {
      await fetchCreatePlatformCoupon({
        code: couponForm.code.trim().toUpperCase(),
        name: couponForm.name.trim(),
        discount_type: couponForm.discount_type,
        discount_value:
          couponForm.discount_type === 'fixed'
            ? Math.round(couponForm.amountYuan * 100)
            : couponForm.percentValue * 100,
        usage_limit: couponForm.usage_limit,
        status: couponForm.status
      })
      ElMessage.success('优惠券创建成功')
      couponVisible.value = false
      await loadAll()
    } finally {
      saving.value = false
    }
  }

  function openReview(row: UpgradeRequest, action: 'approve' | 'reject') {
    reviewTarget.value = row
    reviewAction.value = action
    reviewRemark.value = ''
    reviewVisible.value = true
  }

  async function submitReview() {
    if (!reviewTarget.value || saving.value) return
    if (reviewAction.value === 'reject' && !reviewRemark.value.trim()) {
      ElMessage.warning('请填写驳回原因')
      return
    }
    saving.value = true
    try {
      await fetchReviewUpgradeRequest(
        reviewTarget.value.id,
        reviewAction.value,
        reviewRemark.value.trim() || undefined
      )
      ElMessage.success(reviewAction.value === 'approve' ? '升级申请已通过' : '升级申请已驳回')
      reviewVisible.value = false
      await loadAll()
      void sidebarBadgeStore.refresh(true)
    } finally {
      saving.value = false
    }
  }

  onMounted(loadAll)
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

  .head-actions {
    display: flex;
    gap: 8px;

    .el-button {
      margin-left: 0;
    }
  }

  .panel-card {
    padding: 18px;
  }

  .panel-toolbar {
    display: flex;
    justify-content: space-between;
    margin-bottom: 16px;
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
    }
  }

  .coupon-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 14px;
  }

  .coupon-card {
    display: flex;
    overflow: hidden;
    background: color-mix(in srgb, var(--el-text-color-primary) 3%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: var(--custom-radius);

    &.is-disabled {
      opacity: 0.65;
    }
  }

  .coupon-left {
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 96px;
    padding: 16px 8px;
    color: #fff;
    background: linear-gradient(135deg, var(--el-color-primary) 0%, color-mix(in srgb, var(--el-color-primary) 72%, #1d4ed8) 100%);
  }

  .coupon-value {
    font-size: 26px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    line-height: 1.1;

    span {
      font-size: 13px;
      font-weight: 500;
    }
  }

  .coupon-type {
    margin-top: 6px;
    font-size: 11px;
    opacity: 0.9;
  }

  .coupon-body {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
    padding: 14px 16px;
  }

  .coupon-top {
    display: flex;
    gap: 8px;
    align-items: flex-start;
    justify-content: space-between;

    strong {
      display: -webkit-box;
      flex: 1;
      min-width: 0;
      overflow: hidden;
      font-size: 14px;
      line-height: 1.4;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
    }
  }

  .coupon-code-row {
    display: flex;
    gap: 10px;
    align-items: center;
  }

  .code-chip {
    padding: 2px 8px;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 10%, transparent);
    border-radius: 4px;
  }

  .coupon-period {
    margin-top: auto;
    padding-top: 4px;
  }

  .upgrade-path {
    display: inline-flex;
    gap: 8px;
    align-items: center;
  }

  .muted {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
</style>
