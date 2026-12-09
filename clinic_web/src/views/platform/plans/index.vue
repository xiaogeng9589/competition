<template>
  <div class="platform-page plans-page">
    <div class="plans-toolbar">
      <div class="segmented-tabs">
        <button
          type="button"
          class="seg-btn"
          :class="{ 'is-active': viewMode === 'cards' }"
          @click="viewMode = 'cards'"
        >
          <ArtSvgIcon icon="ri:layout-grid-line" />
          套餐卡片
        </button>
        <button
          type="button"
          class="seg-btn"
          :class="{ 'is-active': viewMode === 'matrix' }"
          @click="viewMode = 'matrix'"
        >
          <ArtSvgIcon icon="ri:table-2" />
          功能对比矩阵
        </button>
      </div>
      <ElButton v-if="canManage" type="primary" @click="edit()">
        <ArtSvgIcon icon="ri:add-line" class="mr-1" />
        创建单店套餐
      </ElButton>
    </div>

    <ElAlert
      v-if="loadError"
      title="套餐配置加载失败，请重试"
      type="error"
      :closable="false"
      show-icon
    >
      <template #default>
        <ElButton link type="primary" @click="load">重新加载</ElButton>
      </template>
    </ElAlert>

    <!-- 视图 1: SaaS 套餐卡片墙 -->
    <div v-if="viewMode === 'cards'" v-loading="loading" class="plan-cards-grid">
      <ElEmpty
        v-if="!loading && !plans.length"
        description="暂无套餐配置，点击右上角创建第一个套餐"
        class="empty-span"
      />
      <article
        v-for="plan in plans"
        :key="plan.id"
        class="plan-card art-card"
        :class="{ 'is-offline': plan.status !== 1, 'is-featured': plan.code === 'SOLO_PRO' }"
      >
        <div class="plan-card-top">
          <div class="plan-badges">
            <ElTag :type="plan.status === 1 ? 'success' : 'info'" size="small" effect="light">
              {{ plan.status === 1 ? '已上架' : '已下架' }}
            </ElTag>
            <ElTag size="small" effect="plain">V{{ plan.versions[0]?.version || 1 }}</ElTag>
            <ElTag v-if="plan.edition?.code === 'MULTI_CLINIC'" type="warning" size="small" effect="plain">
              多门店版
            </ElTag>
          </div>
          <span class="sub-count-chip">
            <ArtSvgIcon icon="ri:hospital-line" />
            {{ plan.subscribers_count ?? 0 }} 家在用
          </span>
        </div>

        <h3 class="plan-title">{{ plan.name }}</h3>
        <div class="plan-code">{{ plan.code }}</div>

        <div class="plan-price-row">
          <span class="currency">¥</span>
          <strong class="amount">{{ formatYuan(plan.versions[0]?.price_cents || 0) }}</strong>
          <span class="duration">/ {{ plan.versions[0]?.duration_months || 12 }} 个月</span>
        </div>

        <p class="plan-desc">
          {{ plan.versions[0]?.description || '按版本快照自动同步至新开通与更换套餐的诊所。' }}
        </p>

        <div class="plan-features-wrap">
          <div class="features-heading">
            包含功能模块（{{ (plan.versions[0]?.feature_codes || []).length }} 项）
          </div>
          <div class="feature-chip-list">
            <span
              v-for="code in plan.versions[0]?.feature_codes || []"
              :key="code"
              class="feature-chip"
              :class="{ 'is-core': requiredFeatures.includes(code) }"
            >
              <ArtSvgIcon icon="ri:check-line" />
              {{ featureName(code) }}
            </span>
          </div>
        </div>

        <div class="plan-card-footer">
          <ElButton
            v-if="canManage && plan.edition?.code === 'SOLO'"
            type="primary"
            plain
            @click="edit(plan)"
          >
            发布新版本
          </ElButton>
          <ElButton text @click="openHistory(plan)">
            版本记录（{{ plan.versions.length }}）
          </ElButton>
        </div>
      </article>
    </div>

    <!-- 视图 2: 功能对比矩阵 -->
    <div v-else v-loading="loading" class="art-card matrix-card">
      <ElTable :data="features" empty-text="暂无功能目录">
        <ElTableColumn label="功能模块" min-width="180" fixed="left">
          <template #default="{ row }">
            <div class="matrix-feature">
              <strong>{{ row.name }}</strong>
              <ElTag v-if="requiredFeatures.includes(row.code)" size="small" effect="plain">
                基础必选
              </ElTag>
            </div>
          </template>
        </ElTableColumn>
        <ElTableColumn
          v-for="plan in plans"
          :key="plan.id"
          min-width="175"
          align="center"
        >
          <template #header>
            <div class="matrix-plan-header">
              <span>{{ plan.name }}</span>
              <div class="matrix-plan-sub">
                <ElTag size="small" effect="plain">V{{ plan.versions[0]?.version || 1 }}</ElTag>
                <ElButton link type="primary" size="small" @click="openHistory(plan)">
                  版本记录
                </ElButton>
              </div>
            </div>
          </template>
          <template #default="{ row }">
            <span
              v-if="(plan.versions[0]?.feature_codes || []).includes(row.code)"
              class="matrix-check is-yes"
            >
              <ArtSvgIcon icon="ri:checkbox-circle-fill" />
            </span>
            <span v-else class="matrix-check is-no">—</span>
          </template>
        </ElTableColumn>
      </ElTable>
    </div>

    <!-- 发布新版本 / 创建套餐弹窗 -->
    <ElDialog v-model="visible" :title="editingId ? '发布套餐新版本' : '创建单店套餐'" width="680px">
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)">
        <ElForm label-width="102px">
          <ElFormItem v-if="!editingId" label="套餐编码" required>
            <ElInput
              v-model="form.code"
              maxlength="50"
              placeholder="例如 SOLO_CLINIC_PLUS（字母、数字、下划线）"
            />
          </ElFormItem>
          <ElFormItem label="套餐名称" required>
            <ElInput v-model="form.name" maxlength="100" placeholder="请输入对外展示的套餐名称" />
          </ElFormItem>
          <ElFormItem label="套餐定位说明">
            <ElInput
              v-model="form.description"
              type="textarea"
              :rows="2"
              maxlength="1000"
              placeholder="描述适用诊所规模与核心卖点"
            />
          </ElFormItem>
          <ElRow :gutter="16">
            <ElCol :span="12">
              <ElFormItem label="定价（元）" required>
                <ElInputNumber
                  v-model="priceYuan"
                  :min="0"
                  :max="9999999.99"
                  :precision="2"
                  class="w-full"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="周期（月）" required>
                <ElInputNumber
                  v-model="form.duration_months"
                  :min="1"
                  :max="36"
                  class="w-full"
                />
              </ElFormItem>
            </ElCol>
          </ElRow>
          <ElFormItem label="上架状态">
            <ElSwitch
              v-model="form.status"
              :active-value="1"
              :inactive-value="0"
              active-text="上架可售"
              inactive-text="暂不上架"
            />
          </ElFormItem>
          <ElFormItem label="授权模块">
            <ElCheckboxGroup v-model="form.feature_codes" class="feature-check-grid">
              <ElCheckbox
                v-for="feature in features"
                :key="feature.code"
                :value="feature.code"
                :disabled="requiredFeatures.includes(feature.code)"
              >
                {{ feature.name }}{{ requiredFeatures.includes(feature.code) ? '（基础）' : '' }}
              </ElCheckbox>
            </ElCheckboxGroup>
          </ElFormItem>
          <ElFormItem label="版本发布原因" required>
            <ElInput
              v-model="form.reason"
              type="textarea"
              :rows="2"
              maxlength="500"
              show-word-limit
              placeholder="说明本次价格或功能变更原因，写入审计记录"
            />
          </ElFormItem>
        </ElForm>
        <ElAlert
          v-if="editingId"
          title="发布新版本仅对新开通和后续更换套餐生效；已有订阅客户与待支付订单自动锁定原版本权益。"
          type="info"
          :closable="false"
          show-icon
        />
      </ElScrollbar>
      <template #footer>
        <ElButton @click="visible = false">取消</ElButton>
        <ElButton type="primary" :loading="saving" @click="save">
          {{ editingId ? '发布新版本' : '创建套餐' }}
        </ElButton>
      </template>
    </ElDialog>

    <!-- 版本演进时间线抽屉 -->
    <ElDrawer v-model="historyVisible" :title="`${history?.name || ''} · 版本演进记录`" size="min(640px, 94vw)">
      <ElScrollbar height="100%">
        <div class="version-timeline">
          <div v-for="version in history?.versions || []" :key="version.id" class="version-card">
            <div class="version-head">
              <div class="version-title">
                <ElTag type="primary" effect="dark" size="small">V{{ version.version }}</ElTag>
                <strong>{{ version.name }}</strong>
              </div>
              <span class="muted">{{ formatTime(version.created_at) }}</span>
            </div>
            <div class="version-price">
              ¥{{ formatYuan(version.price_cents) }} / {{ version.duration_months }} 个月
            </div>
            <p v-if="version.description" class="version-desc">{{ version.description }}</p>
            <div class="version-tags">
              <ElTag v-for="code in version.feature_codes" :key="code" size="small" effect="plain">
                {{ featureName(code) }}
              </ElTag>
            </div>
          </div>
        </div>
      </ElScrollbar>
    </ElDrawer>
  </div>
</template>

<script setup lang="ts">
  import { ElMessage } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import {
    getServicePlans,
    publishPlan,
    type ServicePlan,
    type Feature,
    type PlanInput
  } from '@/api/platform-subscriptions'

  defineOptions({ name: 'PlatformPlans' })

  const workspace = useWorkspaceStore()
  const canManage = computed(() => workspace.permissions.includes('PLATFORM_PLAN_MANAGE'))

  const viewMode = ref<'cards' | 'matrix'>('cards')
  const plans = ref<ServicePlan[]>([])
  const features = ref<Feature[]>([])
  const requiredFeatures = ref<string[]>([])
  const loading = ref(false)
  const loadError = ref(false)
  const visible = ref(false)
  const saving = ref(false)
  const editingId = ref<number | null>(null)
  const history = ref<ServicePlan | null>(null)
  const historyVisible = ref(false)
  const priceYuan = ref(0)

  const form = reactive<PlanInput>({
    code: '',
    name: '',
    description: '',
    price_cents: 0,
    duration_months: 12,
    status: 1,
    feature_codes: [],
    reason: ''
  })

  const fallbackFeatureNames: Record<string, string> = {
    MULTI_CLINIC: '多门店管理',
    PLATFORM: '平台管理'
  }

  const featureName = (code: string) =>
    features.value.find((feature) => feature.code === code)?.name ||
    fallbackFeatureNames[code] ||
    code

  const formatYuan = (cents: number) =>
    (cents / 100).toLocaleString('zh-CN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

  const formatTime = (val: string) => val.replace('T', ' ').slice(0, 19)

  async function load() {
    loading.value = true
    loadError.value = false
    try {
      const response = await getServicePlans()
      plans.value = response.list
      features.value = response.features
      requiredFeatures.value = response.required_features
    } catch {
      plans.value = []
      loadError.value = true
    } finally {
      loading.value = false
    }
  }

  function edit(plan?: ServicePlan) {
    editingId.value = plan?.id || null
    const version = plan?.versions[0]
    Object.assign(form, {
      code: plan?.code || '',
      name: version?.name || '',
      description: version?.description || '',
      duration_months: version?.duration_months || 12,
      status: plan ? plan.status : 1,
      feature_codes: [...new Set([...requiredFeatures.value, ...(version?.feature_codes || [])])],
      reason: ''
    })
    priceYuan.value = (version?.price_cents || 0) / 100
    visible.value = true
  }

  async function save() {
    if (saving.value) return
    if (!form.name.trim() || !form.reason.trim() || (!editingId.value && !form.code?.trim()))
      return void ElMessage.warning('请填写套餐编码、名称和发布原因')
    saving.value = true
    try {
      await publishPlan(editingId.value, {
        ...form,
        name: form.name.trim(),
        reason: form.reason.trim(),
        price_cents: Math.round(priceYuan.value * 100)
      })
      ElMessage.success(editingId.value ? '套餐新版本已发布' : '套餐已创建')
      visible.value = false
      await load()
    } finally {
      saving.value = false
    }
  }

  function openHistory(plan: ServicePlan) {
    history.value = plan
    historyVisible.value = true
  }

  onMounted(load)
</script>

<style scoped lang="scss">
  .platform-page {
    display: flex;
    flex-direction: column;
    gap: 16px;
    background: transparent;
  }

  .plans-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
  }

  .segmented-tabs {
    display: inline-flex;
    gap: 3px;
    padding: 3px;
    background: color-mix(in srgb, var(--el-text-color-primary) 5%, transparent);
    border-radius: 999px;
  }

  .seg-btn {
    display: inline-flex;
    gap: 5px;
    align-items: center;
    padding: 5px 12px;
    font-size: 12px;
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

  .plan-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
    gap: 16px;
  }

  .empty-span {
    grid-column: 1 / -1;
  }

  .plan-card {
    display: flex;
    flex-direction: column;
    padding: 20px;
    transition:
      transform 0.18s ease,
      border-color 0.18s ease;

    &:hover {
      transform: translateY(-2px);
      border-color: color-mix(in srgb, var(--el-color-primary) 36%, var(--art-card-border)) !important;
    }

    &.is-featured {
      border-color: color-mix(in srgb, var(--el-color-primary) 42%, var(--art-card-border)) !important;
    }

    &.is-offline {
      opacity: 0.78;
    }
  }

  .plan-card-top {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
  }

  .plan-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  .sub-count-chip {
    display: inline-flex;
    gap: 4px;
    align-items: center;
    font-size: 12px;
    font-weight: 500;
    color: var(--el-text-color-secondary);
  }

  .plan-title {
    margin: 14px 0 2px;
    font-size: 17px;
    font-weight: 700;
    color: var(--el-text-color-primary);
  }

  .plan-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  .plan-price-row {
    display: flex;
    gap: 2px;
    align-items: baseline;
    margin: 14px 0 8px;
    font-variant-numeric: tabular-nums;

    .currency {
      font-size: 16px;
      font-weight: 600;
      color: var(--el-color-primary);
    }

    .amount {
      font-size: 28px;
      font-weight: 700;
      line-height: 1.1;
      color: var(--el-color-primary);
      letter-spacing: -0.02em;
    }

    .duration {
      margin-left: 4px;
      font-size: 12px;
      color: var(--el-text-color-secondary);
    }
  }

  .plan-desc {
    margin: 0 0 14px;
    min-height: 36px;
    font-size: 12px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }

  .plan-features-wrap {
    flex: 1;
    padding-top: 12px;
    border-top: 1px dashed var(--el-border-color-lighter);
  }

  .features-heading {
    margin-bottom: 10px;
    font-size: 12px;
    font-weight: 600;
    color: var(--el-text-color-secondary);
  }

  .feature-chip-list {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  .feature-chip {
    display: inline-flex;
    gap: 3px;
    align-items: center;
    padding: 3px 9px;
    font-size: 12px;
    color: var(--el-color-primary);
    background: color-mix(in srgb, var(--el-color-primary) 9%, transparent);
    border-radius: 6px;

    &.is-core {
      color: var(--el-text-color-regular);
      background: color-mix(in srgb, var(--el-text-color-primary) 5%, transparent);
    }
  }

  .plan-card-footer {
    display: flex;
    gap: 8px;
    align-items: center;
    justify-content: space-between;
    padding-top: 14px;
    margin-top: 16px;
    border-top: 1px solid var(--el-border-color-lighter);

    .el-button {
      margin-left: 0;
    }
  }

  .matrix-card {
    padding: 16px;
  }

  .matrix-feature {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .matrix-plan-header {
    display: flex;
    flex-direction: column;
    gap: 4px;
    align-items: center;
    line-height: 1.3;
  }

  .matrix-plan-sub {
    display: inline-flex;
    gap: 6px;
    align-items: center;
  }

  .matrix-check {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;

    &.is-yes {
      color: #10b981;
    }

    &.is-no {
      font-size: 14px;
      color: var(--el-text-color-placeholder);
    }
  }

  .feature-check-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 6px 12px;
    width: 100%;
  }

  .version-timeline {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding-right: 6px;
  }

  .version-card {
    padding: 14px 16px;
    background: color-mix(in srgb, var(--el-text-color-primary) 3%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: var(--custom-radius);
  }

  .version-head {
    display: flex;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
  }

  .version-title {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .version-price {
    margin-top: 8px;
    font-size: 15px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: var(--el-color-primary);
  }

  .version-desc {
    margin: 6px 0 10px;
    font-size: 12px;
    line-height: 1.6;
    color: var(--el-text-color-secondary);
  }

  .version-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  .muted {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
</style>
