<template>
  <div class="inventory-page art-full-height">
    <header class="inventory-header art-card-xs">
      <div>
        <h2>库存工作台</h2>
        <p>药品与医疗耗材统一账本 · 批次余额 · 不可变流水 · FEFO</p>
      </div>
      <div class="header-actions">
        <ElTag type="success" effect="plain">真实数据</ElTag>
        <ElButton v-auth="'INVENTORY_RECEIPT'" @click="itemDialogVisible = true">
          <ArtSvgIcon icon="ri:add-box-line" />新增耗材档案
        </ElButton>
        <ElButton :loading="loading" @click="refreshCurrent">
          <ArtSvgIcon icon="ri:refresh-line" />刷新
        </ElButton>
      </div>
    </header>

    <ElAlert v-if="errorMessage" :title="errorMessage" type="error" show-icon class="error-alert">
      <template #default
        ><ElButton link type="primary" @click="refreshCurrent">重新加载</ElButton></template
      >
    </ElAlert>

    <section class="metric-grid">
      <article v-for="metric in metricCards" :key="metric.label" class="metric-card art-card-xs">
        <span>{{ metric.label }}</span>
        <strong>{{ metric.value }}</strong>
        <small>{{ metric.hint }}</small>
      </article>
    </section>

    <ElTabs v-model="activeName" class="inventory-tabs" @tab-change="handleTabChange">
      <ElTabPane label="总览" name="overview">
        <div class="overview-grid">
          <section class="panel art-card-xs">
            <div class="panel-header">
              <div><h3>库存余额</h3><p>按最小单位汇总，预占库存不可用于普通出库</p></div>
              <div class="filter-row">
                <ElInput
                  v-model="stockKeyword"
                  clearable
                  placeholder="名称或编码"
                  @keyup.enter="loadStocks"
                />
                <ElButton type="primary" @click="loadStocks">查询</ElButton>
              </div>
            </div>
            <ElTable v-loading="loading" :data="stocks.list" border empty-text="暂无库存数据">
              <ElTableColumn prop="name" label="档案" min-width="190">
                <template #default="{ row }"
                  ><strong>{{ row.name }}</strong
                  ><small class="cell-sub"
                    >{{ row.item_code }} · {{ row.specification || '无规格' }}</small
                  ></template
                >
              </ElTableColumn>
              <ElTableColumn label="类型" width="90"
                ><template #default="{ row }">{{
                  row.item_type === 'drug' ? '药品' : '耗材'
                }}</template></ElTableColumn
              >
              <ElTableColumn label="可用" width="100" align="right"
                ><template #default="{ row }">{{
                  quantity(row.available_qty)
                }}</template></ElTableColumn
              >
              <ElTableColumn label="预占" width="100" align="right"
                ><template #default="{ row }">{{
                  quantity(row.reserved_qty)
                }}</template></ElTableColumn
              >
              <ElTableColumn label="冻结" width="100" align="right"
                ><template #default="{ row }">{{
                  quantity(row.frozen_qty)
                }}</template></ElTableColumn
              >
              <ElTableColumn label="批次" width="80" align="right" prop="batch_count" />
              <ElTableColumn prop="nearest_expiry_date" label="最近有效期" width="125" />
              <ElTableColumn label="状态" width="100" align="center">
                <template #default="{ row }"
                  ><ElTag :type="stockTag(row)">{{ stockStatus(row) }}</ElTag></template
                >
              </ElTableColumn>
            </ElTable>
            <ElPagination
              v-model:current-page="stocks.page"
              v-model:page-size="stocks.size"
              :total="stocks.total"
              layout="total, prev, pager, next"
              @current-change="loadStocks"
            />
          </section>

          <aside class="panel art-card-xs alert-panel">
            <div class="panel-header"
              ><div><h3>风险预警</h3><p>低库存与近效期批次</p></div></div
            >
            <ElEmpty
              v-if="!alerts.list.length && !loading"
              description="当前没有库存预警"
              :image-size="72"
            />
            <div
              v-for="alert in alerts.list"
              :key="`${alert.alert_type}-${alert.item_id}-${alert.date}`"
              class="alert-row"
            >
              <span class="alert-icon" :class="alert.level"
                ><ArtSvgIcon
                  :icon="alert.alert_type === 'expiry' ? 'ri:time-line' : 'ri:alert-line'"
              /></span>
              <div
                ><strong>{{ alert.item_name }}</strong
                ><small
                  >{{ alert.message
                  }}<template v-if="alert.date"> · {{ alert.date }}</template></small
                ></div
              >
              <ElTag :type="alert.level === 'critical' ? 'danger' : 'warning'" size="small">{{
                alert.level === 'critical' ? '紧急' : '预警'
              }}</ElTag>
            </div>
          </aside>
        </div>

        <section class="panel art-card-xs movement-panel">
          <div class="panel-header"
            ><div><h3>最近库存流水</h3><p>每次余额变化均记录变更前后数量</p></div></div
          >
          <ElTable :data="movements.list" empty-text="暂无库存流水">
            <ElTableColumn prop="occurred_at" label="发生时间" width="170" />
            <ElTableColumn label="类型" width="110"
              ><template #default="{ row }">{{
                movementLabel(row.movement_type)
              }}</template></ElTableColumn
            >
            <ElTableColumn label="档案/批次" min-width="210"
              ><template #default="{ row }"
                >{{ row.item_name }} / {{ row.batch_no }}</template
              ></ElTableColumn
            >
            <ElTableColumn prop="document_no" label="业务单号" width="190" />
            <ElTableColumn label="实存变化" width="110" align="right"
              ><template #default="{ row }"
                ><span :class="Number(row.quantity_delta) < 0 ? 'negative' : 'positive'">{{
                  signed(row.quantity_delta)
                }}</span></template
              ></ElTableColumn
            >
            <ElTableColumn label="预占变化" width="110" align="right"
              ><template #default="{ row }">{{
                signed(row.reserved_delta)
              }}</template></ElTableColumn
            >
          </ElTable>
        </section>
      </ElTabPane>

      <ElTabPane v-for="tab in documentTabs" :key="tab.name" :label="tab.label" :name="tab.name">
        <section class="panel art-card-xs">
          <div class="panel-header">
            <div
              ><h3>{{ tab.label }}</h3
              ><p>{{ tab.description }}</p></div
            >
            <div class="filter-row">
              <ElSelect
                v-model="documentFilters[tab.type].status"
                clearable
                placeholder="全部状态"
                @change="loadDocuments(tab.type)"
              >
                <ElOption
                  v-for="option in documentStatusOptions"
                  :key="option.value"
                  :label="option.label"
                  :value="option.value"
                />
              </ElSelect>
              <ElButton
                v-auth="tab.permission"
                :disabled="!tab.operation"
                type="primary"
                @click="openOperation(tab.operation)"
                ><ArtSvgIcon icon="ri:add-line" />新建{{ tab.label }}</ElButton
              >
            </div>
          </div>
          <ElTable
            v-loading="loading"
            :data="documents[tab.type].list"
            border
            empty-text="暂无业务单据"
          >
            <ElTableColumn prop="document_no" label="单据号" width="205" />
            <ElTableColumn label="明细" min-width="230"
              ><template #default="{ row }">{{ documentSummary(row) }}</template></ElTableColumn
            >
            <ElTableColumn
              v-if="tab.type === 'issue'"
              prop="department_name"
              label="领用科室"
              width="130"
            />
            <ElTableColumn label="金额" width="105" align="right"
              ><template #default="{ row }">¥{{ money(row.total_amount) }}</template></ElTableColumn
            >
            <ElTableColumn label="状态" width="110" align="center"
              ><template #default="{ row }"
                ><ElTag :type="documentStatusTag(row.status)">{{
                  documentStatusLabel(row.status)
                }}</ElTag></template
              ></ElTableColumn
            >
            <ElTableColumn prop="created_at" label="创建时间" width="170" />
            <ElTableColumn label="操作" width="230" fixed="right">
              <template #default="{ row }">
                <ElButton link type="primary" @click="showDocument(row)">详情</ElButton>
                <ElButton
                  v-if="tab.type === 'issue' && row.status === 'draft'"
                  link
                  type="success"
                  @click="documentAction(tab.type, row, 'complete')"
                  >完成</ElButton
                >
                <ElButton
                  v-if="
                    ['damage', 'count'].includes(tab.type) &&
                    ['draft', 'rejected'].includes(row.status)
                  "
                  link
                  type="success"
                  @click="documentAction(tab.type, row, 'submit')"
                  >提交</ElButton
                >
                <ElButton
                  v-if="['damage', 'count'].includes(tab.type) && row.status === 'submitted'"
                  v-auth="
                    tab.type === 'damage' ? 'INVENTORY_DAMAGE_APPROVE' : 'INVENTORY_COUNT_APPROVE'
                  "
                  link
                  type="success"
                  @click="documentAction(tab.type, row, 'approve')"
                  >审核</ElButton
                >
                <ElButton
                  v-if="['draft', 'inspected', 'submitted', 'rejected'].includes(row.status)"
                  link
                  type="danger"
                  @click="documentAction(tab.type, row, 'cancel')"
                  >取消</ElButton
                >
              </template>
            </ElTableColumn>
          </ElTable>
          <ElPagination
            v-model:current-page="documents[tab.type].page"
            :page-size="documents[tab.type].size"
            :total="documents[tab.type].total"
            layout="total, prev, pager, next"
            @current-change="loadDocuments(tab.type)"
          />
        </section>
      </ElTabPane>

      <ElTabPane v-if="canPermission('INVENTORY_TRACE')" label="追溯" name="trace">
        <section class="panel art-card-xs">
          <div class="panel-header"
            ><div
              ><h3>追溯平台任务</h3
              ><p>第一版使用“码上放心”形态的确定性假适配器，保留完整请求响应与重试记录</p></div
            ><ElButton v-auth="'INVENTORY_TRACE'" type="primary" @click="traceDialogVisible = true"
              >新建追溯任务</ElButton
            ></div
          >
          <ElTable :data="traceJobs.list" border empty-text="暂无追溯任务">
            <ElTableColumn prop="request_id" label="请求ID" min-width="230" />
            <ElTableColumn prop="transaction_code" label="交易" width="130" />
            <ElTableColumn prop="biz_no" label="业务单号" width="180" />
            <ElTableColumn label="状态" width="100"
              ><template #default="{ row }"
                ><ElTag :type="traceStatusTag(row.status)">{{ row.status }}</ElTag></template
              ></ElTableColumn
            >
            <ElTableColumn prop="retry_count" label="重试" width="80" />
            <ElTableColumn prop="created_at" label="创建时间" width="170" />
            <ElTableColumn label="操作" width="90"
              ><template #default="{ row }"
                ><ElButton
                  v-if="['failed', 'timeout'].includes(row.status)"
                  link
                  type="primary"
                  @click="retryTrace(row.id)"
                  >重试</ElButton
                ></template
              ></ElTableColumn
            >
          </ElTable>
        </section>
      </ElTabPane>

      <ElTabPane v-if="canPermission('INVENTORY_SUPPLIER')" label="供应商" name="supplier">
        <section class="panel art-card-xs">
          <div class="panel-header"
            ><div><h3>供应商与资质</h3><p>供应商启用状态、许可证和资质有效期统一管理</p></div
            ><ElButton
              v-auth="'INVENTORY_SUPPLIER'"
              type="primary"
              @click="supplierDialogVisible = true"
              >新增供应商</ElButton
            ></div
          >
          <ElTable :data="suppliers.list" border empty-text="暂无供应商">
            <ElTableColumn prop="supplier_code" label="编码" width="140" />
            <ElTableColumn prop="supplier_name" label="供应商" min-width="200" />
            <ElTableColumn prop="uscc" label="统一信用代码" width="190" />
            <ElTableColumn prop="license_no" label="许可证" width="180" />
            <ElTableColumn prop="qualification_valid_to" label="最近资质有效期" width="145" />
            <ElTableColumn label="状态" width="90"
              ><template #default="{ row }"
                ><ElTag :type="row.status === 1 ? 'success' : 'info'">{{
                  row.status === 1 ? '启用' : '停用'
                }}</ElTag></template
              ></ElTableColumn
            >
          </ElTable>
        </section>
      </ElTabPane>

      <ElTabPane v-if="canPermission('INVENTORY_SETTLEMENT')" label="结算" name="settlement">
        <section class="panel art-card-xs">
          <div class="panel-header"
            ><div><h3>供应商结算</h3><p>只允许选择已完成入库单，审核后由财务确认付款</p></div
            ><ElButton v-auth="'INVENTORY_SETTLEMENT'" type="primary" @click="openSettlementDialog"
              >新建结算</ElButton
            ></div
          >
          <ElTable :data="settlements.list" border empty-text="暂无结算单">
            <ElTableColumn prop="settlement_no" label="结算单号" width="210" />
            <ElTableColumn prop="supplier_name" label="供应商" min-width="190" />
            <ElTableColumn label="含税金额" width="120" align="right"
              ><template #default="{ row }"
                >¥{{ money(row.purchase_amount) }}</template
              ></ElTableColumn
            >
            <ElTableColumn prop="invoice_no" label="发票号" width="160" />
            <ElTableColumn label="状态" width="100"
              ><template #default="{ row }"
                ><ElTag :type="settlementStatusTag(row.status)">{{
                  settlementStatusLabel(row.status)
                }}</ElTag></template
              ></ElTableColumn
            >
            <ElTableColumn prop="created_at" label="创建时间" width="170" />
            <ElTableColumn label="操作" width="200" fixed="right"
              ><template #default="{ row }">
                <ElButton
                  v-if="row.status === 1"
                  link
                  type="primary"
                  @click="settlementAction(row.id, 'submit')"
                  >提交</ElButton
                >
                <ElButton
                  v-if="row.status === 2"
                  link
                  type="success"
                  @click="settlementAction(row.id, 'approve')"
                  >审核</ElButton
                >
                <ElButton
                  v-if="row.status === 3"
                  v-auth="'INVENTORY_SETTLEMENT_PAY'"
                  link
                  type="success"
                  @click="settlementAction(row.id, 'pay')"
                  >确认付款</ElButton
                >
              </template></ElTableColumn
            >
          </ElTable>
        </section>
      </ElTabPane>
    </ElTabs>

    <InventoryOperationDialog
      v-model:visible="operationVisible"
      :operation="operationType"
      :items="items.list"
      :suppliers="suppliers.list"
      :batch-stocks="batchStocks.list"
      :submitting="submitting"
      @submit="submitOperation"
    />

    <ElDrawer v-model="detailVisible" title="库存单据详情" size="min(620px, 92vw)">
      <template v-if="selectedDocument">
        <ElDescriptions :column="1" border>
          <ElDescriptionsItem label="单据号">{{ selectedDocument.document_no }}</ElDescriptionsItem>
          <ElDescriptionsItem label="状态">{{
            documentStatusLabel(selectedDocument.status)
          }}</ElDescriptionsItem>
          <ElDescriptionsItem label="金额"
            >¥{{ money(selectedDocument.total_amount) }}</ElDescriptionsItem
          >
          <ElDescriptionsItem label="备注">{{
            selectedDocument.remark || '无'
          }}</ElDescriptionsItem>
        </ElDescriptions>
        <ElTable :data="selectedDocument.items" border class="detail-table">
          <ElTableColumn label="档案" min-width="160"
            ><template #default="{ row }">{{ row.snapshot?.name }}</template></ElTableColumn
          >
          <ElTableColumn prop="batch_no" label="批号" width="130" />
          <ElTableColumn prop="requested_qty" label="数量" width="90" />
          <ElTableColumn prop="line_amount" label="金额" width="100" />
        </ElTable>
      </template>
    </ElDrawer>

    <ElDialog v-model="supplierDialogVisible" title="新增供应商" width="560px">
      <ElForm label-position="top"
        ><ElFormItem label="供应商名称"><ElInput v-model="supplierForm.supplier_name" /></ElFormItem
        ><div class="form-grid"
          ><ElFormItem label="统一信用代码"><ElInput v-model="supplierForm.uscc" /></ElFormItem
          ><ElFormItem label="许可证号"><ElInput v-model="supplierForm.license_no" /></ElFormItem
          ><ElFormItem label="许可证有效期"
            ><ElDatePicker
              v-model="supplierForm.license_valid_to"
              type="date"
              value-format="YYYY-MM-DD" /></ElFormItem
          ><ElFormItem label="联系人"><ElInput v-model="supplierForm.contact_name" /></ElFormItem
          ><ElFormItem label="联系电话"
            ><ElInput v-model="supplierForm.contact_phone" /></ElFormItem></div
      ></ElForm>
      <template #footer
        ><ElButton @click="supplierDialogVisible = false">取消</ElButton
        ><ElButton type="primary" :loading="submitting" @click="saveSupplier"
          >保存</ElButton
        ></template
      >
    </ElDialog>

    <ElDialog v-model="itemDialogVisible" title="新增医疗耗材库存档案" width="620px">
      <ElForm label-position="top">
        <div class="form-grid">
          <ElFormItem label="档案编码"><ElInput v-model="itemForm.item_code" /></ElFormItem>
          <ElFormItem label="耗材名称"><ElInput v-model="itemForm.name" /></ElFormItem>
          <ElFormItem label="规格"><ElInput v-model="itemForm.specification" /></ElFormItem>
          <ElFormItem label="生产厂家"><ElInput v-model="itemForm.manufacturer" /></ElFormItem>
          <ElFormItem label="最小单位"
            ><ElInput v-model="itemForm.minimum_unit" placeholder="如：支"
          /></ElFormItem>
          <ElFormItem label="库存预警线"
            ><ElInputNumber v-model="itemForm.warning_quantity" :min="0" :precision="4"
          /></ElFormItem>
          <ElFormItem label="参考成本"
            ><ElInputNumber v-model="itemForm.reference_cost" :min="0" :precision="4"
          /></ElFormItem>
          <ElFormItem label="包装单位"
            ><ElInput v-model="itemForm.package_unit" placeholder="如：盒（可选）"
          /></ElFormItem>
          <ElFormItem label="包装换算"
            ><ElInputNumber v-model="itemForm.package_conversion" :min="1" :precision="4" /><small
              class="field-hint"
              >1 包装单位等于多少最小单位</small
            ></ElFormItem
          >
        </div>
      </ElForm>
      <template #footer
        ><ElButton @click="itemDialogVisible = false">取消</ElButton
        ><ElButton type="primary" :loading="submitting" @click="saveItem"
          >保存档案</ElButton
        ></template
      >
    </ElDialog>

    <ElDialog v-model="settlementDialogVisible" title="新建供应商结算" width="620px">
      <ElForm label-position="top"
        ><ElFormItem label="供应商"
          ><ElSelect v-model="settlementForm.supplier_id" filterable @change="filterReceiptOptions"
            ><ElOption
              v-for="supplier in suppliers.list"
              :key="supplier.id"
              :label="supplier.supplier_name"
              :value="supplier.id" /></ElSelect></ElFormItem
        ><ElFormItem label="已完成入库单"
          ><ElSelect v-model="settlementForm.receipt_document_ids" multiple filterable
            ><ElOption
              v-for="receipt in settlementReceiptOptions"
              :key="receipt.id"
              :label="`${receipt.document_no} / ¥${money(receipt.total_amount)}`"
              :value="receipt.id" /></ElSelect></ElFormItem
        ><ElFormItem label="发票号"><ElInput v-model="settlementForm.invoice_no" /></ElFormItem
        ><ElFormItem label="发票金额"
          ><ElInputNumber
            v-model="settlementForm.invoice_amount"
            :min="0"
            :precision="2" /></ElFormItem
      ></ElForm>
      <template #footer
        ><ElButton @click="settlementDialogVisible = false">取消</ElButton
        ><ElButton type="primary" :loading="submitting" @click="saveSettlement"
          >保存草稿</ElButton
        ></template
      >
    </ElDialog>

    <ElDialog v-model="traceDialogVisible" title="新建追溯假平台任务" width="600px">
      <ElAlert
        title="在载荷中填入 FAIL 或 TIMEOUT 可验证失败和超时重试流程；不会调用真实平台。"
        type="info"
        :closable="false"
      />
      <ElForm label-position="top" class="dialog-form"
        ><ElFormItem label="交易代码"><ElInput v-model="traceForm.transaction_code" /></ElFormItem
        ><ElFormItem label="业务单号"><ElInput v-model="traceForm.biz_no" /></ElFormItem
        ><ElFormItem label="JSON 载荷"
          ><ElInput v-model="traceForm.payload" type="textarea" :rows="7" /></ElFormItem
      ></ElForm>
      <template #footer
        ><ElButton @click="traceDialogVisible = false">取消</ElButton
        ><ElButton type="primary" :loading="submitting" @click="saveTrace">提交</ElButton></template
      >
    </ElDialog>
  </div>
</template>

<script setup lang="ts">
  import { computed, onMounted, reactive, ref } from 'vue'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import InventoryOperationDialog from './components/InventoryOperationDialog.vue'
  import {
    createInventoryDocument,
    createInventoryItem,
    createInventorySettlement,
    createInventorySupplier,
    createTraceJob,
    fetchInventoryAlerts,
    fetchInventoryBatchStocks,
    fetchInventoryDashboard,
    fetchInventoryDocuments,
    fetchInventoryItems,
    fetchInventoryMovements,
    fetchInventorySettlements,
    fetchInventoryStocks,
    fetchInventorySuppliers,
    fetchTraceJobs,
    inspectInventoryReceipt,
    retryTraceJob,
    runInventoryDocumentAction,
    runSettlementAction
  } from '@/api/inventory'
  import type {
    InventoryAlert,
    InventoryBatchStock,
    InventoryDashboard,
    InventoryDocument,
    InventoryDocumentInput,
    InventoryDocumentStatus,
    InventoryDocumentType,
    InventoryItem,
    InventoryOperation,
    InventoryOperationPayload,
    InventorySettlement,
    InventoryStock,
    InventorySupplier,
    InventoryMovement,
    PageResult,
    TraceJob
  } from './types'

  defineOptions({ name: 'InventoryWorkbench' })

  const workspaceStore = useWorkspaceStore()
  const canPermission = (permission: string) => {
    return [...workspaceStore.permissions, ...workspaceStore.buttons].includes(permission)
  }

  const emptyPage = <T,>(): PageResult<T> => ({ list: [], page: 1, size: 20, total: 0 })
  const activeName = ref('overview')
  const loading = ref(false)
  const submitting = ref(false)
  const errorMessage = ref('')
  const stockKeyword = ref('')
  const dashboard = ref<InventoryDashboard | null>(null)
  const stocks = reactive<PageResult<InventoryStock>>(emptyPage())
  const alerts = reactive<PageResult<InventoryAlert>>(emptyPage())
  const movements = reactive<PageResult<InventoryMovement>>(emptyPage())
  const items = reactive<PageResult<InventoryItem>>(emptyPage())
  const batchStocks = reactive<PageResult<InventoryBatchStock>>(emptyPage())
  const suppliers = reactive<PageResult<InventorySupplier>>(emptyPage())
  const settlements = reactive<PageResult<InventorySettlement>>(emptyPage())
  const traceJobs = reactive<PageResult<TraceJob>>(emptyPage())
  const documents = reactive<Record<InventoryDocumentType, PageResult<InventoryDocument>>>({
    receipt: emptyPage(),
    issue: emptyPage(),
    damage: emptyPage(),
    count: emptyPage()
  })
  const documentFilters = reactive<Record<InventoryDocumentType, { status: string }>>({
    receipt: { status: '' },
    issue: { status: '' },
    damage: { status: '' },
    count: { status: '' }
  })

  const documentTabs = computed(() =>
    [
      {
        name: 'purchase',
        label: '采购入库',
        type: 'receipt' as const,
        operation: 'purchase' as const,
        permission: 'INVENTORY_RECEIPT',
        description: '草稿 → 到货验收 → 完成入库'
      },
      {
        name: 'outbound',
        label: '领用出库',
        type: 'issue' as const,
        operation: 'outbound' as const,
        permission: 'INVENTORY_ISSUE',
        description: '授权库管直接完成，自动执行 FEFO'
      },
      {
        name: 'damage',
        label: '报损',
        type: 'damage' as const,
        operation: 'damage' as const,
        permission: 'INVENTORY_DAMAGE',
        description: '低风险直接完成，高风险不同人员审核'
      },
      {
        name: 'check',
        label: '盘点',
        type: 'count' as const,
        operation: 'check' as const,
        permission: 'INVENTORY_COUNT',
        description: '有差异时审核后生成调整流水'
      }
    ].filter((tab) => canPermission(tab.permission))
  )
  const documentStatusOptions = [
    { label: '草稿', value: 'draft' },
    { label: '已验收', value: 'inspected' },
    { label: '待审核', value: 'submitted' },
    { label: '已完成', value: 'completed' },
    { label: '已驳回', value: 'rejected' },
    { label: '已取消', value: 'cancelled' }
  ]

  const metricCards = computed(() => {
    const metrics = dashboard.value?.metrics
    return [
      {
        label: '可用库存',
        value: quantity(metrics?.available_quantity || 0),
        hint: `预占 ${quantity(metrics?.reserved_quantity || 0)}`
      },
      {
        label: '库存金额',
        value: `¥${money(metrics?.inventory_value || 0)}`,
        hint: '可用与冻结库存成本'
      },
      {
        label: '冻结库存',
        value: quantity(metrics?.frozen_quantity || 0),
        hint: '待处理库存不可出库'
      },
      {
        label: '风险预警',
        value: (metrics?.low_stock_count || 0) + (metrics?.expiry_alert_count || 0),
        hint: `低库存 ${metrics?.low_stock_count || 0} · 效期 ${metrics?.expiry_alert_count || 0}`
      }
    ]
  })

  const operationVisible = ref(false)
  const operationType =
    ref<Extract<InventoryOperation, 'purchase' | 'outbound' | 'damage' | 'check'>>('purchase')
  const detailVisible = ref(false)
  const selectedDocument = ref<InventoryDocument | null>(null)
  const supplierDialogVisible = ref(false)
  const itemDialogVisible = ref(false)
  const settlementDialogVisible = ref(false)
  const traceDialogVisible = ref(false)
  const completedReceipts = ref<InventoryDocument[]>([])
  const settlementReceiptOptions = ref<InventoryDocument[]>([])
  const supplierForm = reactive({
    supplier_name: '',
    uscc: '',
    license_no: '',
    license_valid_to: '',
    contact_name: '',
    contact_phone: ''
  })
  const itemForm = reactive({
    item_code: '',
    name: '',
    specification: '',
    manufacturer: '',
    minimum_unit: '支',
    warning_quantity: 0,
    reference_cost: 0,
    package_unit: '',
    package_conversion: 1
  })
  const settlementForm = reactive({
    supplier_id: undefined as number | undefined,
    receipt_document_ids: [] as number[],
    invoice_no: '',
    invoice_amount: 0
  })
  const traceForm = reactive({
    transaction_code: 'TRACE_UPLOAD',
    biz_no: '',
    payload: '{\n  "trace_code": "DEMO-TRACE-001",\n  "event": "in_stock"\n}'
  })

  const assignPage = <T,>(target: PageResult<T>, source: PageResult<T>) =>
    Object.assign(target, source)
  const idempotencyKey = (prefix: string) => `${prefix}:${crypto.randomUUID()}`
  const quantity = (value: string | number) =>
    Number(value || 0).toLocaleString('zh-CN', { maximumFractionDigits: 4 })
  const money = (value: string | number) =>
    Number(value || 0).toLocaleString('zh-CN', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    })
  const signed = (value: string | number) => `${Number(value) > 0 ? '+' : ''}${quantity(value)}`
  const captureError = (error: unknown) => {
    errorMessage.value = error instanceof Error ? error.message : '库存数据加载失败，请稍后重试'
  }

  const loadOverview = async () => {
    loading.value = true
    errorMessage.value = ''
    try {
      const [dashboardData, stockData, alertData, movementData, itemData, batchData] =
        await Promise.all([
          fetchInventoryDashboard(),
          fetchInventoryStocks({
            page: stocks.page,
            size: stocks.size,
            keyword: stockKeyword.value || undefined
          }),
          fetchInventoryAlerts({ page: 1, size: 8 }),
          fetchInventoryMovements({ page: 1, size: 10 }),
          fetchInventoryItems({ page: 1, size: 100 }),
          fetchInventoryBatchStocks({ page: 1, size: 200 })
        ])
      dashboard.value = dashboardData
      assignPage(stocks, stockData)
      assignPage(alerts, alertData)
      assignPage(movements, movementData)
      assignPage(items, itemData)
      assignPage(batchStocks, batchData)
    } catch (error) {
      captureError(error)
    } finally {
      loading.value = false
    }
  }
  const loadStocks = () => loadOverview()
  const loadDocuments = async (type: InventoryDocumentType) => {
    loading.value = true
    errorMessage.value = ''
    try {
      assignPage(
        documents[type],
        await fetchInventoryDocuments(type, {
          page: documents[type].page,
          size: documents[type].size,
          status: documentFilters[type].status || undefined
        })
      )
    } catch (error) {
      captureError(error)
    } finally {
      loading.value = false
    }
  }
  const loadSuppliers = async () =>
    assignPage(suppliers, await fetchInventorySuppliers({ page: 1, size: 100 }))
  const loadSettlements = async () =>
    assignPage(settlements, await fetchInventorySettlements({ page: 1, size: 100 }))
  const loadTraceJobs = async () =>
    assignPage(traceJobs, await fetchTraceJobs({ page: 1, size: 100 }))

  const handleTabChange = async (name: string | number) => {
    const tab = documentTabs.value.find((entry) => entry.name === name)
    try {
      if (tab) await loadDocuments(tab.type)
      else if (name === 'supplier') await loadSuppliers()
      else if (name === 'settlement') await Promise.all([loadSuppliers(), loadSettlements()])
      else if (name === 'trace') await loadTraceJobs()
      else if (name === 'overview') await loadOverview()
    } catch (error) {
      captureError(error)
    }
  }
  const refreshCurrent = () => handleTabChange(activeName.value)

  const openOperation = async (
    operation: Extract<InventoryOperation, 'purchase' | 'outbound' | 'damage' | 'check'>
  ) => {
    operationType.value = operation
    try {
      if (!items.list.length || !batchStocks.list.length) await loadOverview()
      if (operation === 'purchase' && !suppliers.list.length) await loadSuppliers()
      operationVisible.value = true
    } catch (error) {
      captureError(error)
    }
  }

  const submitOperation = async (payload: InventoryOperationPayload) => {
    const typeMap = {
      purchase: 'receipt',
      outbound: 'issue',
      damage: 'damage',
      check: 'count'
    } as const
    const type = typeMap[payload.operation]
    const data: InventoryDocumentInput = {
      idempotency_key: idempotencyKey(type),
      supplier_id: payload.supplierId,
      department_name: payload.departmentName || undefined,
      signed_at: payload.operation === 'outbound' ? new Date().toISOString() : undefined,
      remark: payload.remark || undefined,
      items: payload.lines.map((line) => ({
        inventory_item_id: line.inventoryItemId!,
        quantity: line.quantity,
        batch_id: line.batchId,
        batch_no: line.batchNo || undefined,
        expiry_date: line.expiryDate || undefined,
        qualified_qty: line.qualifiedQuantity,
        pending_qty: line.pendingQuantity,
        unqualified_qty: line.unqualifiedQuantity,
        actual_qty: line.actualQuantity,
        unit_cost: line.unitCost
      }))
    }
    submitting.value = true
    try {
      const document = await createInventoryDocument(type, data)
      if (payload.status === 'submitted') {
        if (type === 'receipt') {
          const inspected = await inspectInventoryReceipt(
            document.id,
            document.items.map((item, index) => ({
              id: item.id,
              qualified_qty: payload.lines[index].qualifiedQuantity,
              pending_qty: payload.lines[index].pendingQuantity,
              unqualified_qty: payload.lines[index].unqualifiedQuantity
            }))
          )
          await runInventoryDocumentAction('receipt', inspected.id, 'complete')
        } else if (type === 'issue') await runInventoryDocumentAction(type, document.id, 'complete')
        else await runInventoryDocumentAction(type, document.id, 'submit')
      }
      operationVisible.value = false
      ElMessage.success(payload.status === 'draft' ? '草稿保存成功' : '库存流程执行成功')
      await Promise.all([loadDocuments(type), loadOverview()])
    } catch (error) {
      captureError(error)
    } finally {
      submitting.value = false
    }
  }

  const documentAction = async (
    type: InventoryDocumentType,
    document: InventoryDocument,
    action: 'complete' | 'submit' | 'approve' | 'cancel'
  ) => {
    try {
      if (['approve', 'cancel'].includes(action))
        await ElMessageBox.confirm(
          `确认${action === 'approve' ? '审核通过' : '取消'}单据 ${document.document_no}？`,
          '操作确认'
        )
      await runInventoryDocumentAction(type, document.id, action)
      ElMessage.success('操作成功')
      await Promise.all([loadDocuments(type), loadOverview()])
    } catch (error) {
      if (error !== 'cancel') captureError(error)
    }
  }
  const showDocument = (document: InventoryDocument) => {
    selectedDocument.value = document
    detailVisible.value = true
  }

  const saveSupplier = async () => {
    if (!supplierForm.supplier_name.trim()) return ElMessage.warning('请输入供应商名称')
    submitting.value = true
    try {
      await createInventorySupplier({
        ...supplierForm,
        idempotency_key: idempotencyKey('supplier')
      })
      supplierDialogVisible.value = false
      Object.assign(supplierForm, {
        supplier_name: '',
        uscc: '',
        license_no: '',
        license_valid_to: '',
        contact_name: '',
        contact_phone: ''
      })
      await loadSuppliers()
      ElMessage.success('供应商创建成功')
    } catch (error) {
      captureError(error)
    } finally {
      submitting.value = false
    }
  }
  const saveItem = async () => {
    if (!itemForm.item_code.trim() || !itemForm.name.trim() || !itemForm.minimum_unit.trim()) {
      return ElMessage.warning('请填写档案编码、耗材名称和最小单位')
    }
    submitting.value = true
    try {
      await createInventoryItem({
        item_type: 'consumable',
        item_code: itemForm.item_code,
        name: itemForm.name,
        specification: itemForm.specification || undefined,
        manufacturer: itemForm.manufacturer || undefined,
        minimum_unit: itemForm.minimum_unit,
        warning_quantity: itemForm.warning_quantity,
        reference_cost: itemForm.reference_cost,
        units: itemForm.package_unit
          ? [
              {
                unit_name: itemForm.package_unit,
                conversion_to_minimum: itemForm.package_conversion
              }
            ]
          : undefined
      })
      itemDialogVisible.value = false
      Object.assign(itemForm, {
        item_code: '',
        name: '',
        specification: '',
        manufacturer: '',
        minimum_unit: '支',
        warning_quantity: 0,
        reference_cost: 0,
        package_unit: '',
        package_conversion: 1
      })
      await loadOverview()
      ElMessage.success('耗材档案创建成功')
    } catch (error) {
      captureError(error)
    } finally {
      submitting.value = false
    }
  }
  const openSettlementDialog = async () => {
    try {
      await loadSuppliers()
      const result = await fetchInventoryDocuments('receipt', {
        page: 1,
        size: 100,
        status: 'completed'
      })
      completedReceipts.value = result.list
      filterReceiptOptions()
      settlementDialogVisible.value = true
    } catch (error) {
      captureError(error)
    }
  }
  const filterReceiptOptions = () => {
    settlementReceiptOptions.value = completedReceipts.value.filter(
      (receipt) => !settlementForm.supplier_id || receipt.supplier_id === settlementForm.supplier_id
    )
    settlementForm.receipt_document_ids = settlementForm.receipt_document_ids.filter((id) =>
      settlementReceiptOptions.value.some((receipt) => receipt.id === id)
    )
  }
  const saveSettlement = async () => {
    if (!settlementForm.supplier_id || !settlementForm.receipt_document_ids.length)
      return ElMessage.warning('请选择供应商和已完成入库单')
    submitting.value = true
    try {
      await createInventorySettlement({
        idempotency_key: idempotencyKey('settlement'),
        supplier_id: settlementForm.supplier_id,
        receipt_document_ids: settlementForm.receipt_document_ids,
        invoice_no: settlementForm.invoice_no || undefined,
        invoice_amount: settlementForm.invoice_amount || undefined
      })
      settlementDialogVisible.value = false
      await loadSettlements()
      ElMessage.success('结算草稿创建成功')
    } catch (error) {
      captureError(error)
    } finally {
      submitting.value = false
    }
  }
  const settlementAction = async (id: number, action: 'submit' | 'approve' | 'pay') => {
    try {
      await runSettlementAction(
        id,
        action,
        action === 'pay' ? { pay_method: 'bank_transfer' } : undefined
      )
      await loadSettlements()
      ElMessage.success('结算状态更新成功')
    } catch (error) {
      captureError(error)
    }
  }
  const saveTrace = async () => {
    let payload: Record<string, unknown>
    try {
      payload = JSON.parse(traceForm.payload) as Record<string, unknown>
    } catch {
      return ElMessage.warning('追溯载荷必须是有效 JSON')
    }
    submitting.value = true
    try {
      await createTraceJob({
        idempotency_key: idempotencyKey('trace'),
        transaction_code: traceForm.transaction_code,
        biz_no: traceForm.biz_no || undefined,
        payload
      })
      traceDialogVisible.value = false
      await loadTraceJobs()
      ElMessage.success('追溯任务已执行')
    } catch (error) {
      captureError(error)
    } finally {
      submitting.value = false
    }
  }
  const retryTrace = async (id: number) => {
    try {
      await retryTraceJob(id)
      await loadTraceJobs()
      ElMessage.success('重试完成')
    } catch (error) {
      captureError(error)
    }
  }

  const stockStatus = (row: InventoryStock) =>
    Number(row.available_qty) - Number(row.reserved_qty) <= Number(row.warning_quantity)
      ? '库存不足'
      : Number(row.frozen_qty) > 0
        ? '含冻结'
        : '正常'
  const stockTag = (row: InventoryStock) =>
    stockStatus(row) === '库存不足'
      ? 'danger'
      : stockStatus(row) === '含冻结'
        ? 'warning'
        : 'success'
  const movementLabel = (type: string) =>
    ({
      opening: '期初',
      receipt: '入库',
      issue: '领用',
      damage: '报损',
      count_gain: '盘盈',
      count_loss: '盘亏',
      reserve: '预占',
      release: '释放',
      dispense: '发药'
    })[type] || type
  const documentStatusLabel = (status: InventoryDocumentStatus) =>
    ({
      draft: '草稿',
      inspected: '已验收',
      submitted: '待审核',
      approved: '已审核',
      rejected: '已驳回',
      completed: '已完成',
      cancelled: '已取消'
    })[status]
  const documentStatusTag = (status: InventoryDocumentStatus) =>
    status === 'completed'
      ? 'success'
      : status === 'submitted'
        ? 'warning'
        : status === 'rejected' || status === 'cancelled'
          ? 'danger'
          : 'info'
  const documentSummary = (document: InventoryDocument) =>
    document.items
      ?.slice(0, 2)
      .map(
        (item) =>
          `${item.snapshot?.name || item.inventory_item_id} × ${quantity(item.requested_qty)}`
      )
      .join('；') || '无明细'
  const traceStatusTag = (status: TraceJob['status']) =>
    status === 'success'
      ? 'success'
      : status === 'failed' || status === 'timeout'
        ? 'danger'
        : 'warning'
  const settlementStatusLabel = (status: number) =>
    ({ 0: '已作废', 1: '草稿', 2: '待审核', 3: '待付款', 4: '已驳回', 5: '已付款' })[status] ||
    '未知'
  const settlementStatusTag = (status: number) =>
    status === 5
      ? 'success'
      : status === 2 || status === 3
        ? 'warning'
        : status === 4 || status === 0
          ? 'danger'
          : 'info'

  onMounted(loadOverview)
</script>

<style scoped lang="scss">
  .inventory-page {
    --panel-radius: calc(var(--custom-radius) / 2 + 4px);
    min-height: 100%;
    padding: 12px;
    background: var(--el-bg-color);
  }
  .inventory-header,
  .panel,
  .metric-card {
    border: 1px solid var(--el-border-color-lighter);
    border-radius: var(--panel-radius);
    background: var(--el-bg-color);
  }
  .inventory-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 16px 18px;
  }
  h2,
  h3,
  p {
    margin: 0;
  }
  .inventory-header h2 {
    font-size: 20px;
  }
  .inventory-header p,
  .panel-header p {
    margin-top: 5px;
    color: var(--el-text-color-secondary);
    font-size: 13px;
  }
  .header-actions,
  .filter-row {
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .error-alert {
    margin-top: 12px;
  }
  .metric-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin: 12px 0;
  }
  .metric-card {
    padding: 14px 16px;
  }
  .metric-card span,
  .metric-card small {
    display: block;
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }
  .metric-card strong {
    display: block;
    margin: 8px 0 5px;
    color: var(--el-text-color-primary);
    font-size: 24px;
  }
  .inventory-tabs {
    min-height: 480px;
  }
  .inventory-tabs :deep(.el-tabs__header) {
    margin-bottom: 12px;
    padding: 0 10px;
    border-radius: var(--panel-radius);
    background: var(--el-bg-color);
  }
  .overview-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 330px;
    gap: 12px;
  }
  .panel {
    min-width: 0;
    padding: 14px;
  }
  .panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 12px;
  }
  .panel-header h3 {
    font-size: 16px;
  }
  .filter-row .el-input {
    width: 220px;
  }
  .filter-row .el-select {
    width: 130px;
  }
  .cell-sub {
    display: block;
    margin-top: 3px;
    color: var(--el-text-color-secondary);
  }
  .alert-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 0;
    border-top: 1px solid var(--el-border-color-lighter);
  }
  .alert-row:first-of-type {
    border-top: 0;
  }
  .alert-row > div {
    flex: 1;
    min-width: 0;
  }
  .alert-row strong,
  .alert-row small {
    display: block;
  }
  .alert-row small {
    margin-top: 3px;
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }
  .alert-icon {
    display: inline-flex;
    width: 30px;
    height: 30px;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    color: var(--el-color-warning);
    background: var(--el-color-warning-light-9);
  }
  .alert-icon.critical {
    color: var(--el-color-danger);
    background: var(--el-color-danger-light-9);
  }
  .movement-panel {
    margin-top: 12px;
  }
  .positive {
    color: var(--el-color-success);
  }
  .negative {
    color: var(--el-color-danger);
  }
  .el-pagination {
    justify-content: flex-end;
    margin-top: 12px;
  }
  .detail-table,
  .dialog-form {
    margin-top: 16px;
  }
  .form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 14px;
  }
  .form-grid :deep(.el-date-editor),
  :deep(.el-dialog .el-select) {
    width: 100%;
  }
  .field-hint {
    display: block;
    margin-top: 4px;
    color: var(--el-text-color-secondary);
  }
  @media (max-width: 1100px) {
    .metric-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .overview-grid {
      grid-template-columns: 1fr;
    }
  }
  @media (max-width: 720px) {
    .inventory-page {
      padding: 8px;
    }
    .inventory-header,
    .panel-header,
    .header-actions,
    .filter-row {
      align-items: stretch;
      flex-direction: column;
    }
    .metric-grid,
    .form-grid {
      grid-template-columns: 1fr;
    }
    .filter-row .el-input,
    .filter-row .el-select {
      width: 100%;
    }
    .inventory-tabs :deep(.el-tabs__nav-wrap) {
      overflow-x: auto;
    }
  }
</style>
