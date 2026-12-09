<template>
  <div class="page-content commercial-page">
    <ElAlert
      title="平台仅管理授权、订单与服务，不提供进入诊所或查看患者数据的能力。"
      type="info"
      :closable="false"
      show-icon
    />
    <ElTabs v-model="tab" @tab-change="loadTab">
      <ElTabPane label="版本套餐" name="plans">
        <ElTable v-loading="loading" :data="plans">
          <ElTableColumn prop="name" label="套餐" min-width="180" />
          <ElTableColumn prop="edition.name" label="版本" width="150" />
          <ElTableColumn label="年费" width="160">
            <template #default="{ row }">¥ {{ money(row.annual_price_cents) }}</template>
          </ElTableColumn>
          <ElTableColumn label="状态" width="100">
            <template #default="{ row }"
              ><ElTag :type="row.status ? 'success' : 'info'">{{
                row.status ? '已上架' : '未上架'
              }}</ElTag></template
            >
          </ElTableColumn>
          <ElTableColumn label="操作" width="100"
            ><template #default="{ row }"
              ><ElButton link type="primary" @click="editPlan(row)">编辑</ElButton></template
            ></ElTableColumn
          >
        </ElTable>
      </ElTabPane>
      <ElTabPane label="升级审核" name="upgrades">
        <ElTable v-loading="loading" :data="upgrades">
          <ElTableColumn prop="organization.name" label="诊所组织" min-width="180" />
          <ElTableColumn prop="requester.real_name" label="申请人" width="120" />
          <ElTableColumn prop="to_edition.name" label="目标版本" width="140" />
          <ElTableColumn prop="created_at" label="申请时间" min-width="170" />
          <ElTableColumn prop="status" label="状态" width="110" />
          <ElTableColumn label="操作" width="150"
            ><template #default="{ row }"
              ><template v-if="row.status === 'pending'"
                ><ElButton link type="success" @click="review(row.id, 'approve')">通过</ElButton
                ><ElButton link type="danger" @click="review(row.id, 'reject')"
                  >驳回</ElButton
                ></template
              ></template
            ></ElTableColumn
          >
        </ElTable>
      </ElTabPane>
      <ElTabPane label="订单" name="orders">
        <ElTable v-loading="loading" :data="orders">
          <ElTableColumn prop="order_no" label="订单号" min-width="210" />
          <ElTableColumn prop="organization.name" label="诊所组织" min-width="180" />
          <ElTableColumn prop="plan.name" label="套餐" min-width="150" />
          <ElTableColumn label="金额" width="130"
            ><template #default="{ row }"
              >¥ {{ money(row.payable_amount_cents) }}</template
            ></ElTableColumn
          >
          <ElTableColumn prop="status" label="状态" width="110" />
        </ElTable>
      </ElTabPane>
      <ElTabPane label="退款" name="refunds">
        <ElTable v-loading="loading" :data="refunds">
          <ElTableColumn prop="refund_no" label="退款单号" min-width="210" />
          <ElTableColumn prop="order.organization.name" label="诊所组织" min-width="180" />
          <ElTableColumn label="退款金额" width="140"
            ><template #default="{ row }">¥ {{ money(row.amount_cents) }}</template></ElTableColumn
          >
          <ElTableColumn prop="reason" label="退款原因" min-width="220" />
          <ElTableColumn prop="status" label="状态" width="110" />
        </ElTable>
      </ElTabPane>
      <ElTabPane label="发票" name="invoices">
        <ElTable v-loading="loading" :data="invoices">
          <ElTableColumn prop="order.order_no" label="订单号" min-width="210" />
          <ElTableColumn prop="organization.name" label="诊所组织" min-width="180" />
          <ElTableColumn label="开票金额" width="140"
            ><template #default="{ row }">¥ {{ money(row.amount_cents) }}</template></ElTableColumn
          >
          <ElTableColumn prop="status" label="状态" width="110" />
          <ElTableColumn prop="error_message" label="失败原因" min-width="180" />
          <ElTableColumn label="操作" width="120"
            ><template #default="{ row }"
              ><ElButton
                v-if="['pending', 'failed'].includes(row.status)"
                link
                type="primary"
                @click="issueInvoice(row.id)"
                >提交开票</ElButton
              ></template
            ></ElTableColumn
          >
        </ElTable>
      </ElTabPane>
      <ElTabPane label="优惠券" name="coupons">
        <div class="toolbar"
          ><ElButton type="primary" @click="createCoupon">创建优惠券</ElButton></div
        >
        <ElTable v-loading="loading" :data="coupons"
          ><ElTableColumn prop="code" label="优惠码" min-width="160" /><ElTableColumn
            prop="name"
            label="名称"
            min-width="180" /><ElTableColumn
            prop="discount_type"
            label="类型"
            width="100" /><ElTableColumn
            prop="discount_value"
            label="优惠值"
            width="120" /><ElTableColumn prop="used_count" label="已使用" width="100"
        /></ElTable>
      </ElTabPane>
      <ElTabPane label="客户工单" name="tickets">
        <ElTable v-loading="loading" :data="tickets">
          <ElTableColumn prop="ticket_no" label="工单号" min-width="180" />
          <ElTableColumn prop="organization.name" label="诊所组织" min-width="160" />
          <ElTableColumn prop="subject" label="主题" min-width="220" />
          <ElTableColumn prop="priority" label="优先级" width="100" />
          <ElTableColumn prop="status" label="状态" width="110" />
          <ElTableColumn label="操作" width="100"
            ><template #default="{ row }"
              ><ElButton link type="primary" @click="reply(row.id)">回复</ElButton></template
            ></ElTableColumn
          >
        </ElTable>
      </ElTabPane>
      <ElTabPane label="系统公告" name="announcements">
        <div class="toolbar"
          ><ElButton type="primary" @click="createAnnouncement">发布公告</ElButton></div
        >
        <ElTable v-loading="loading" :data="announcements"
          ><ElTableColumn prop="title" label="标题" min-width="220" /><ElTableColumn
            prop="audience_type"
            label="范围"
            width="130" /><ElTableColumn prop="status" label="状态" width="110" /><ElTableColumn
            prop="published_at"
            label="发布时间"
            min-width="180"
        /></ElTable>
      </ElTabPane>
      <ElTabPane label="系统健康" name="health">
        <div class="health-grid" v-if="health"
          ><div v-for="item in healthItems" :key="item.label" class="health-card"
            ><span>{{ item.label }}</span
            ><ElTag :type="item.ok ? 'success' : 'danger'">{{ item.value }}</ElTag></div
          ></div
        >
      </ElTabPane>
    </ElTabs>
  </div>
</template>

<script setup lang="ts">
  import { ElMessage, ElMessageBox } from 'element-plus'
  import {
    fetchCreatePlatformAnnouncement,
    fetchCreatePlatformCoupon,
    fetchPlatformAnnouncements,
    fetchPlatformHealth,
    fetchPlatformInvoices,
    fetchPlatformRefunds,
    fetchPlatformCoupons,
    fetchPlatformOrders,
    fetchPlatformPlans,
    fetchPlatformTickets,
    fetchPlatformUpgradeRequests,
    fetchReplyPlatformTicket,
    fetchIssuePlatformInvoice,
    fetchReviewUpgradeRequest,
    fetchUpdatePlatformPlan,
    type CommercialOrder,
    type CommercialPlan,
    type PlatformAnnouncement,
    type PlatformCoupon,
    type PlatformHealth,
    type PlatformInvoice,
    type PlatformRefund,
    type SupportTicket,
    type UpgradeRequest
  } from '@/api/platform-commercial'

  defineOptions({ name: 'PlatformCommercial' })
  const tab = ref('plans')
  const loading = ref(false)
  const plans = ref<CommercialPlan[]>([])
  const upgrades = ref<UpgradeRequest[]>([])
  const orders = ref<CommercialOrder[]>([])
  const refunds = ref<PlatformRefund[]>([])
  const invoices = ref<PlatformInvoice[]>([])
  const coupons = ref<PlatformCoupon[]>([])
  const tickets = ref<SupportTicket[]>([])
  const announcements = ref<PlatformAnnouncement[]>([])
  const health = ref<PlatformHealth>()
  const healthItems = computed(() =>
    health.value
      ? [
          {
            label: '应用',
            value: health.value.application.status,
            ok: health.value.application.status === 'ok'
          },
          {
            label: '数据库',
            value: health.value.database.status,
            ok: health.value.database.status === 'ok'
          },
          {
            label: 'Redis',
            value: health.value.redis.status,
            ok: health.value.redis.status === 'ok'
          },
          {
            label: '失败队列',
            value: String(health.value.queue.failed_jobs),
            ok: health.value.queue.failed_jobs === 0
          }
        ]
      : []
  )
  const money = (cents: number) => (cents / 100).toFixed(2)

  async function loadTab(): Promise<void> {
    loading.value = true
    try {
      if (tab.value === 'plans') plans.value = (await fetchPlatformPlans()).list
      if (tab.value === 'upgrades')
        upgrades.value = (await fetchPlatformUpgradeRequests({ size: 100 })).list
      if (tab.value === 'orders') orders.value = (await fetchPlatformOrders({ size: 100 })).list
      if (tab.value === 'refunds') refunds.value = (await fetchPlatformRefunds({ size: 100 })).list
      if (tab.value === 'invoices')
        invoices.value = (await fetchPlatformInvoices({ size: 100 })).list
      if (tab.value === 'coupons') coupons.value = (await fetchPlatformCoupons()).list
      if (tab.value === 'tickets') tickets.value = (await fetchPlatformTickets({ size: 100 })).list
      if (tab.value === 'announcements')
        announcements.value = (await fetchPlatformAnnouncements()).list
      if (tab.value === 'health') health.value = await fetchPlatformHealth()
    } finally {
      loading.value = false
    }
  }
  async function editPlan(plan: CommercialPlan): Promise<void> {
    const { value } = await ElMessageBox.prompt('请输入年费（元）', `编辑 ${plan.name}`, {
      inputValue: money(plan.annual_price_cents),
      inputPattern: /^\d+(\.\d{1,2})?$/,
      inputErrorMessage: '请输入正确金额'
    })
    await fetchUpdatePlatformPlan(plan.id, {
      name: plan.name,
      annual_price_cents: Math.round(Number(value) * 100),
      status: 1,
      reason: '平台商业配置调价'
    })
    ElMessage.success('套餐已更新')
    await loadTab()
  }
  async function review(id: number, action: 'approve' | 'reject'): Promise<void> {
    const { value } = await ElMessageBox.prompt(
      '请输入审核备注',
      action === 'approve' ? '通过升级申请' : '驳回升级申请',
      {
        inputPattern: action === 'reject' ? /\S+/ : undefined,
        inputErrorMessage: '驳回原因不能为空'
      }
    )
    await fetchReviewUpgradeRequest(id, action, value)
    ElMessage.success('审核完成')
    await loadTab()
  }
  async function reply(id: number): Promise<void> {
    const { value } = await ElMessageBox.prompt('请输入回复内容', '回复客户工单', {
      inputType: 'textarea',
      inputPattern: /\S+/,
      inputErrorMessage: '回复不能为空'
    })
    await fetchReplyPlatformTicket(id, value, 'processing')
    ElMessage.success('回复已发送')
    await loadTab()
  }
  async function issueInvoice(id: number): Promise<void> {
    await fetchIssuePlatformInvoice(id)
    ElMessage.success('已提交诺诺开票')
    await loadTab()
  }
  async function createCoupon(): Promise<void> {
    const { value: code } = await ElMessageBox.prompt('请输入唯一优惠码', '创建优惠券', {
      inputPattern: /^[A-Za-z0-9_-]+$/,
      inputErrorMessage: '仅支持字母、数字、横线和下划线'
    })
    const { value: amount } = await ElMessageBox.prompt('请输入固定优惠金额（元）', '优惠金额', {
      inputPattern: /^\d+(\.\d{1,2})?$/,
      inputErrorMessage: '请输入正确金额'
    })
    await fetchCreatePlatformCoupon({
      code,
      name: code,
      discount_type: 'fixed',
      discount_value: Math.round(Number(amount) * 100),
      status: 1
    })
    ElMessage.success('优惠券已创建')
    await loadTab()
  }
  async function createAnnouncement(): Promise<void> {
    const { value: title } = await ElMessageBox.prompt('请输入公告标题', '发布平台公告', {
      inputPattern: /\S+/,
      inputErrorMessage: '标题不能为空'
    })
    const { value: content } = await ElMessageBox.prompt('请输入公告内容', '公告内容', {
      inputType: 'textarea',
      inputPattern: /\S+/,
      inputErrorMessage: '内容不能为空'
    })
    await fetchCreatePlatformAnnouncement({ title, content, audience_type: 'all', publish: true })
    ElMessage.success('公告已发布')
    await loadTab()
  }
  onMounted(loadTab)
</script>

<style scoped lang="scss">
  .commercial-page {
    display: flex;
    flex-direction: column;
    gap: 16px;
  }
  .toolbar {
    margin-bottom: 16px;
  }
  .health-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
  }
  .health-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px;
    border: 1px solid var(--art-border-color);
    border-radius: 10px;
  }
</style>
