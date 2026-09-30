<template>
  <div class="page-content service-page">
    <ElAlert
      v-if="overview"
      :title="statusText"
      :type="expired ? 'warning' : 'success'"
      :closable="false"
      show-icon
    />
    <div v-if="overview" class="cards">
      <div class="card"
        ><span>当前版本</span><strong>{{ overview.subscription.edition.name }}</strong></div
      >
      <div class="card"
        ><span>到期时间</span
        ><strong>{{ overview.subscription.expires_at || '长期有效' }}</strong></div
      >
      <div class="card"
        ><span>门店额度</span><strong>{{ overview.subscription.max_clinics }}</strong></div
      >
    </div>
    <ElTabs v-model="tab">
      <ElTabPane label="版本套餐" name="plans">
        <ElTable :data="overview?.plans || []"
          ><ElTableColumn prop="name" label="套餐" min-width="180" /><ElTableColumn
            prop="edition.name"
            label="版本"
            width="150"
          /><ElTableColumn label="年费" width="150"
            ><template #default="{ row }"
              >¥ {{ (row.annual_price_cents / 100).toFixed(2) }}</template
            ></ElTableColumn
          ><ElTableColumn label="操作" width="160"
            ><template #default="{ row }"
              ><ElButton type="primary" link @click="renew(row.id)"
                >创建续费订单</ElButton
              ></template
            ></ElTableColumn
          ></ElTable
        >
        <ElButton
          v-if="overview?.subscription.edition.code === 'SOLO'"
          class="upgrade"
          type="primary"
          :disabled="!!overview.pending_upgrade"
          @click="upgrade"
          >{{ overview.pending_upgrade ? '升级申请处理中' : '申请升级多门店版' }}</ElButton
        >
      </ElTabPane>
      <ElTabPane label="我的订单" name="orders"
        ><ElTable :data="orders"
          ><ElTableColumn prop="order_no" label="订单号" min-width="210" /><ElTableColumn
            prop="plan.name"
            label="套餐"
            min-width="150"
          /><ElTableColumn label="金额" width="130"
            ><template #default="{ row }"
              >¥ {{ (row.payable_amount_cents / 100).toFixed(2) }}</template
            ></ElTableColumn
          ><ElTableColumn prop="status" label="状态" width="110" /><ElTableColumn
            label="操作"
            width="120"
            ><template #default="{ row }"
              ><ElButton v-if="row.status === 'pending'" link type="success" @click="pay(row.id)"
                >微信支付</ElButton
              ><ElButton
                v-if="row.status === 'paid'"
                link
                type="primary"
                @click="requestInvoice(row.id)"
                >申请发票</ElButton
              ></template
            ></ElTableColumn
          ></ElTable
        ></ElTabPane
      >
      <ElTabPane label="服务工单" name="tickets"
        ><div class="toolbar"
          ><ElButton type="primary" @click="createTicket">提交工单</ElButton></div
        ><ElTable :data="tickets"
          ><ElTableColumn prop="ticket_no" label="工单号" min-width="180" /><ElTableColumn
            prop="subject"
            label="主题"
            min-width="220" /><ElTableColumn
            prop="priority"
            label="优先级"
            width="100" /><ElTableColumn prop="status" label="状态" width="110" /></ElTable
      ></ElTabPane>
      <ElTabPane label="平台公告" name="announcements"
        ><ElTable :data="announcements"
          ><ElTableColumn prop="title" label="标题" min-width="220" /><ElTableColumn
            prop="content"
            label="内容"
            min-width="360" /><ElTableColumn
            prop="published_at"
            label="发布时间"
            width="180" /></ElTable
      ></ElTabPane>
      <ElTabPane label="开票资料" name="invoice-profile">
        <ElForm :model="invoiceProfile" label-width="110px" class="invoice-form">
          <ElFormItem label="发票抬头"><ElInput v-model="invoiceProfile.title" /></ElFormItem>
          <ElFormItem label="税号"><ElInput v-model="invoiceProfile.tax_no" /></ElFormItem>
          <ElFormItem label="接收邮箱"><ElInput v-model="invoiceProfile.email" /></ElFormItem>
          <ElFormItem label="注册地址"><ElInput v-model="invoiceProfile.address" /></ElFormItem>
          <ElFormItem label="注册电话"><ElInput v-model="invoiceProfile.phone" /></ElFormItem>
          <ElFormItem
            ><ElButton type="primary" @click="saveInvoiceProfile"
              >保存开票资料</ElButton
            ></ElFormItem
          >
        </ElForm>
      </ElTabPane>
    </ElTabs>
  </div>
</template>

<script setup lang="ts">
  import { ElMessage, ElMessageBox } from 'element-plus'
  import {
    fetchCreateOrganizationTicket,
    fetchCreateRenewal,
    fetchInvoiceProfile,
    fetchNativePayment,
    fetchOrganizationAnnouncements,
    fetchOrganizationCommercialOverview,
    fetchOrganizationOrders,
    fetchOrganizationTickets,
    fetchRequestUpgrade,
    fetchRequestInvoice,
    fetchSaveInvoiceProfile,
    type InvoiceProfile,
    type OrganizationCommercialOverview
  } from '@/api/organization-commercial'
  import type { CommercialOrder, SupportTicket } from '@/api/platform-commercial'
  defineOptions({ name: 'HeadquartersCommercial' })
  const tab = ref('plans')
  const overview = ref<OrganizationCommercialOverview>()
  const orders = ref<CommercialOrder[]>([])
  const tickets = ref<SupportTicket[]>([])
  const announcements = ref<Array<Record<string, unknown>>>([])
  const invoiceProfile = reactive<InvoiceProfile>({
    title: '',
    tax_no: '',
    email: '',
    address: '',
    phone: ''
  })
  const expired = computed(
    () =>
      !!overview.value?.subscription.expires_at &&
      new Date(overview.value.subscription.expires_at).getTime() < Date.now()
  )
  const statusText = computed(() =>
    expired.value
      ? '版本已到期，当前空间仅供查看和导出；完成续费后自动恢复。'
      : '版本服务正常，诊所业务数据仅对本组织成员开放。'
  )
  async function load(): Promise<void> {
    const [overviewData, orderData, ticketData, announcementData, profileData] = await Promise.all([
      fetchOrganizationCommercialOverview(),
      fetchOrganizationOrders({ size: 100 }).then((v) => v.list),
      fetchOrganizationTickets({ size: 100 }).then((v) => v.list),
      fetchOrganizationAnnouncements().then((v) => v.list),
      fetchInvoiceProfile()
    ])
    overview.value = overviewData
    orders.value = orderData
    tickets.value = ticketData
    announcements.value = announcementData
    if (profileData.profile) Object.assign(invoiceProfile, profileData.profile)
  }
  async function upgrade(): Promise<void> {
    await ElMessageBox.confirm('提交后由平台审核并生成差价订单，是否继续？', '申请升级')
    await fetchRequestUpgrade()
    ElMessage.success('升级申请已提交')
    await load()
  }
  async function renew(planId: number): Promise<void> {
    await fetchCreateRenewal(planId)
    ElMessage.success('续费订单已创建')
    await load()
  }
  async function pay(id: number): Promise<void> {
    const result = await fetchNativePayment(id)
    await ElMessageBox.alert(`微信支付链接：${result.code_url}`, '请使用微信扫码支付', {
      confirmButtonText: '已完成'
    })
    await load()
  }
  async function createTicket(): Promise<void> {
    const { value: subject } = await ElMessageBox.prompt('请简要描述问题', '提交服务工单', {
      inputPattern: /\S+/,
      inputErrorMessage: '主题不能为空'
    })
    const { value: content } = await ElMessageBox.prompt(
      '请提供问题详情，请勿填写患者隐私数据',
      '问题详情',
      { inputType: 'textarea', inputPattern: /\S+/, inputErrorMessage: '详情不能为空' }
    )
    await fetchCreateOrganizationTicket({ subject, content })
    ElMessage.success('工单已提交')
    await load()
  }
  async function saveInvoiceProfile(): Promise<void> {
    if (!invoiceProfile.title || !invoiceProfile.tax_no || !invoiceProfile.email) {
      ElMessage.warning('请填写发票抬头、税号和接收邮箱')
      return
    }
    await fetchSaveInvoiceProfile(invoiceProfile)
    ElMessage.success('开票资料已保存')
  }
  async function requestInvoice(orderId: number): Promise<void> {
    await fetchRequestInvoice(orderId)
    ElMessage.success('开票申请已提交')
  }
  onMounted(load)
</script>

<style scoped lang="scss">
  .service-page {
    display: flex;
    flex-direction: column;
    gap: 18px;
  }
  .cards {
    display: grid;
    grid-template-columns: repeat(3, minmax(180px, 1fr));
    gap: 16px;
  }
  .card {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 20px;
    border: 1px solid var(--art-border-color);
    border-radius: 10px;
    strong {
      font-size: 20px;
    }
  }
  .toolbar,
  .upgrade {
    margin-bottom: 16px;
  }
  .invoice-form {
    max-width: 620px;
  }
</style>
