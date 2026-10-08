<template>
  <div class="page-content plans-page">
    <div class="heading"
      ><div><h2>套餐与功能配置</h2><p>按诊所需要配置功能和期限。已有客户保留原套餐版本。</p></div
      ><ElButton v-if="canManage" type="primary" @click="edit()">创建套餐</ElButton></div
    >
    <div class="art-card panel" v-loading="loading">
      <ElAlert v-if="loadError" title="套餐加载失败" type="error" :closable="false" />
      <ElTable :data="plans" empty-text="暂无套餐，请创建实际需要的套餐">
        <ElTableColumn prop="name" label="套餐名称" min-width="160" />
        <ElTableColumn label="版本" width="90"
          ><template #default="{ row }"
            >V{{ row.versions[0]?.version || '—' }}</template
          ></ElTableColumn
        >
        <ElTableColumn label="价格 / 期限" width="150"
          ><template #default="{ row }"
            >¥{{ ((row.versions[0]?.price_cents || 0) / 100).toFixed(2) }} /
            {{ row.versions[0]?.duration_months || 12 }} 个月</template
          ></ElTableColumn
        >
        <ElTableColumn label="包含功能" min-width="280"
          ><template #default="{ row }"
            ><div class="tags"
              ><ElTag
                v-for="code in row.versions[0]?.feature_codes || []"
                :key="code"
                size="small"
                >{{ featureName(code) }}</ElTag
              ></div
            ></template
          ></ElTableColumn
        >
        <ElTableColumn label="状态" width="90"
          ><template #default="{ row }"
            ><ElTag :type="row.status === 1 ? 'success' : 'info'">{{
              row.status === 1 ? '已上架' : '已下架'
            }}</ElTag></template
          ></ElTableColumn
        >
        <ElTableColumn label="操作" width="170" fixed="right"
          ><template #default="{ row }"
            ><ElButton
              v-if="canManage && row.edition.code === 'SOLO'"
              link
              type="primary"
              @click="edit(row)"
              >编辑新版本</ElButton
            ><ElButton link @click="openHistory(row)">版本记录</ElButton></template
          ></ElTableColumn
        >
      </ElTable>
      <ElButton v-if="loadError" @click="load">重试</ElButton>
    </div>
    <ElDialog v-model="visible" :title="editingId ? '发布套餐新版本' : '创建套餐'" width="680px">
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
        ><ElForm label-width="105px">
          <ElFormItem v-if="!editingId" label="套餐编码" required
            ><ElInput
              v-model="form.code"
              maxlength="50"
              placeholder="英文字母、数字、下划线或短横线"
          /></ElFormItem>
          <ElFormItem label="套餐名称" required
            ><ElInput v-model="form.name" maxlength="100"
          /></ElFormItem>
          <ElFormItem label="套餐说明"
            ><ElInput v-model="form.description" type="textarea" maxlength="1000"
          /></ElFormItem>
          <ElFormItem label="价格（元）" required
            ><ElInputNumber v-model="priceYuan" :min="0" :max="9999999.99" :precision="2"
          /></ElFormItem>
          <ElFormItem label="期限（月）" required
            ><ElInputNumber v-model="form.duration_months" :min="1" :max="36"
          /></ElFormItem>
          <ElFormItem label="上架状态"
            ><ElSwitch v-model="form.status" :active-value="1" :inactive-value="0"
          /></ElFormItem>
          <ElFormItem label="包含功能"
            ><ElCheckboxGroup v-model="form.feature_codes"
              ><ElCheckbox
                v-for="feature in features"
                :key="feature.code"
                :value="feature.code"
                :disabled="requiredFeatures.includes(feature.code)"
                >{{ feature.name
                }}{{ requiredFeatures.includes(feature.code) ? '（基础）' : '' }}</ElCheckbox
              ></ElCheckboxGroup
            ></ElFormItem
          >
          <ElFormItem label="发布原因" required
            ><ElInput v-model="form.reason" type="textarea" maxlength="500" show-word-limit
          /></ElFormItem>
        </ElForm>
        <ElAlert
          v-if="editingId"
          title="发布新版本仅影响后续开通或更换套餐。已有订阅、临时授权和待支付订单保留原配置。下架只阻止新开通，不暂停已有服务。"
          type="info"
          :closable="false"
      /></ElScrollbar>
      <template #footer
        ><ElButton @click="visible = false">取消</ElButton
        ><ElButton type="primary" :loading="saving" @click="save">{{
          editingId ? '发布新版本' : '创建套餐'
        }}</ElButton></template
      >
    </ElDialog>
    <ElDrawer v-model="historyVisible" :title="`${history?.name || ''} · 版本记录`" size="650px">
      <ElScrollbar height="100%" view-style="height: 100%"
        ><div v-for="version in history?.versions || []" :key="version.id" class="version-row">
          <div class="heading"
            ><h3>V{{ version.version }} · {{ version.name }}</h3
            ><span class="muted">{{ version.created_at }}</span></div
          >
          <p>¥{{ (version.price_cents / 100).toFixed(2) }} / {{ version.duration_months }} 个月</p
          ><p v-if="version.description" class="muted">{{ version.description }}</p
          ><div class="tags"
            ><ElTag v-for="code in version.feature_codes" :key="code" size="small">{{
              featureName(code)
            }}</ElTag></div
          >
        </div></ElScrollbar
      >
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
  const workspace = useWorkspaceStore(),
    canManage = computed(() => workspace.permissions.includes('PLATFORM_PLAN_MANAGE'))
  const plans = ref<ServicePlan[]>([]),
    features = ref<Feature[]>([]),
    requiredFeatures = ref<string[]>([])
  const loading = ref(false),
    loadError = ref(false),
    visible = ref(false),
    saving = ref(false),
    editingId = ref<number | null>(null)
  const history = ref<ServicePlan | null>(null),
    historyVisible = ref(false),
    priceYuan = ref(0)
  const form = reactive<PlanInput>({
    code: '',
    name: '',
    description: '',
    price_cents: 0,
    duration_months: 12,
    status: 0,
    feature_codes: [],
    reason: ''
  })
  const featureName = (code: string) =>
    features.value.find((feature) => feature.code === code)?.name || code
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
      status: plan?.status || 0,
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
  onMounted(load)
  function openHistory(plan: ServicePlan) {
    history.value = plan
    historyVisible.value = true
  }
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

  h3 {
    font-size: 15px;
  }

  .heading p,
  .muted {
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }

  .panel {
    padding: 16px;
    margin-top: 16px;
  }

  .tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  .version-row {
    padding-bottom: 20px;
    margin-bottom: 20px;
    border-bottom: 1px solid var(--el-border-color-light);
  }
</style>
