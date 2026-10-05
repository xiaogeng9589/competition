<template>
  <div class="inventory-page art-full-height">
    <ElTabs v-model="activeName" class="inventory-tabs" @tab-change="handleTabChange">
      <ElTabPane label="库存信息" name="overview">
        <section class="stock-content">
          <div class="stock-toolbar">
            <div class="stock-filters">
              <ElSelect
                v-model="stockFilters.category"
                class="category-select"
                @change="searchStocks"
              >
                <ElOption label="全部" value="all" /><ElOption label="药品" value="drug" />
                <ElOption
                  v-for="type in ['西药', '中成药', '中药饮片', '中药颗粒']"
                  :key="type"
                  :label="type"
                  :value="type"
                />
                <ElOption label="医疗耗材" value="consumable" />
              </ElSelect>
              <ElInput
                v-model="stockFilters.keyword"
                class="keyword-input"
                clearable
                placeholder="商品名 / 编码 / 条形码 / 国药准字 / 医保码"
                @keyup.enter="searchStocks"
              />
              <ElSelect
                v-model="stockFilters.manufacturer"
                class="manufacturer-select"
                clearable
                filterable
                placeholder="全部生产厂家"
                @change="searchStocks"
              >
                <ElOption
                  v-for="name in stocks.manufacturers"
                  :key="name"
                  :label="name"
                  :value="name"
                />
              </ElSelect>
              <ElSelect
                v-model="stockFilters.movement_type"
                class="reason-select"
                clearable
                placeholder="全部变动原因"
                @change="searchStocks"
              >
                <ElOption
                  v-for="option in movementOptions"
                  :key="option.value"
                  :label="option.label"
                  :value="option.value"
                />
              </ElSelect>
              <ElSelect
                v-model="stockFilters.warning"
                class="warning-select"
                clearable
                placeholder="预警信息"
                @change="searchStocks"
              >
                <ElOption label="库存不足" value="low_stock" /><ElOption
                  label="近效期"
                  value="expiry"
                /><ElOption label="已过期" value="expired" />
              </ElSelect>
              <ElButton type="primary" plain :loading="loading" @click="searchStocks"
                >搜索</ElButton
              >
              <ElButton @click="resetStockFilters">重置</ElButton>
            </div>
            <div class="stock-actions">
              <ElDropdown
                v-if="canPermission('INVENTORY_RECEIPT') || canPermission('DRUG_LIST')"
                @command="addStockAction"
              >
                <ElButton type="primary">新增<ArtSvgIcon icon="ri:arrow-down-s-line" /></ElButton>
                <template #dropdown
                  ><ElDropdownMenu>
                    <ElDropdownItem v-if="canPermission('DRUG_LIST')" command="drug"
                      >药品</ElDropdownItem
                    >
                    <ElDropdownItem v-if="canPermission('INVENTORY_RECEIPT')" command="consumable"
                      >医疗耗材</ElDropdownItem
                    >
                    <ElDropdownItem
                      v-if="canPermission('INVENTORY_RECEIPT')"
                      command="purchase"
                      divided
                      >采购入库</ElDropdownItem
                    >
                  </ElDropdownMenu></template
                >
              </ElDropdown>
            </div>
          </div>
          <ElTable
            v-loading="loading"
            :data="stocks.list"
            border
            height="100%"
            class="stock-table"
            @row-click="showStock"
            empty-text="暂无库存数据"
          >
            <ElTableColumn prop="item_code" label="编码" width="110" show-overflow-tooltip />
            <ElTableColumn label="药品名" min-width="215" show-overflow-tooltip
              ><template #default="{ row }"
                ><ElButton link type="primary" @click.stop="showStock(row)">{{
                  row.name
                }}</ElButton></template
              ></ElTableColumn
            >
            <ElTableColumn prop="type_label" label="类型" width="100" />
            <ElTableColumn
              prop="specification"
              label="规格"
              min-width="145"
              show-overflow-tooltip
            />
            <ElTableColumn
              prop="manufacturer"
              label="生产厂家"
              min-width="170"
              show-overflow-tooltip
            />
            <ElTableColumn label="最近一次进价" width="130" align="right"
              ><template #default="{ row }">{{
                row.latest_purchase_price == null
                  ? '--'
                  : `¥${money(row.latest_purchase_price)}/${row.minimum_unit}`
              }}</template></ElTableColumn
            >
            <ElTableColumn
              prop="retail_price"
              label="零售价"
              width="105"
              sortable
              :sort-method="
                (a: InventoryStock, b: InventoryStock) =>
                  Number(a.retail_price ?? -1) - Number(b.retail_price ?? -1)
              "
              align="right"
              ><template #default="{ row }">{{
                row.retail_price == null ? '--' : `¥${money(row.retail_price)}`
              }}</template></ElTableColumn
            >
            <ElTableColumn label="拆零售价" width="105" align="right"
              ><template #default="{ row }">{{
                row.split_price == null ? '--' : `¥${money(row.split_price)}`
              }}</template></ElTableColumn
            >
            <ElTableColumn
              prop="total_qty"
              label="库存总量"
              width="125"
              sortable
              :sort-method="
                (a: InventoryStock, b: InventoryStock) =>
                  Number(a.total_qty ?? -1) - Number(b.total_qty ?? -1)
              "
              align="right"
              ><template #default="{ row }"
                >{{ quantity(row.total_qty) }}{{ row.minimum_unit }}</template
              ></ElTableColumn
            >
            <ElTableColumn
              prop="saleable_qty"
              label="可售库存"
              width="125"
              sortable
              :sort-method="
                (a: InventoryStock, b: InventoryStock) =>
                  Number(a.saleable_qty ?? -1) - Number(b.saleable_qty ?? -1)
              "
              align="right"
              ><template #default="{ row }"
                ><span
                  :class="{
                    'stock-warning': Number(row.saleable_qty) <= Number(row.warning_quantity)
                  }"
                  >{{ quantity(row.saleable_qty) }}{{ row.minimum_unit }}</span
                ></template
              ></ElTableColumn
            >
            <ElTableColumn label="库存成本" width="120" align="right"
              ><template #default="{ row }">¥{{ money(row.stock_value) }}</template></ElTableColumn
            >
            <ElTableColumn prop="nearest_expiry_date" label="最近有效期" width="145" sortable
              ><template #default="{ row }">{{
                row.nearest_expiry_date || '--'
              }}</template></ElTableColumn
            >
            <ElTableColumn
              prop="daily_consumption"
              label="日均消耗"
              width="120"
              sortable
              :sort-method="
                (a: InventoryStock, b: InventoryStock) =>
                  Number(a.daily_consumption ?? -1) - Number(b.daily_consumption ?? -1)
              "
              align="right"
              ><template #default="{ row }">{{
                quantity(row.daily_consumption)
              }}</template></ElTableColumn
            >
            <ElTableColumn
              prop="turnover_days"
              label="周转天数"
              width="120"
              sortable
              :sort-method="
                (a: InventoryStock, b: InventoryStock) =>
                  Number(a.turnover_days ?? -1) - Number(b.turnover_days ?? -1)
              "
              align="right"
              ><template #default="{ row }">{{
                row.turnover_days ?? '--'
              }}</template></ElTableColumn
            >
          </ElTable>
          <div class="stock-footer">
            <div class="stock-summary"
              ><span
                >品种：<b>{{ stocks.summary.item_count }}</b
                >（不包括停用）</span
              ><span
                >库内总成本：<b>¥{{ money(stocks.summary.stock_value) }}</b></span
              ><span
                >总售价：<b>¥{{ money(stocks.summary.retail_value) }}</b></span
              ></div
            >
            <ElPagination
              v-model:current-page="stocks.page"
              v-model:page-size="stocks.size"
              :total="stocks.total"
              :page-sizes="[20, 50, 100]"
              layout="total, prev, pager, next, sizes"
              @current-change="loadStocks"
              @size-change="searchStocks"
            />
          </div>
        </section>
      </ElTabPane>
      <ElTabPane v-for="tab in documentTabs" :key="tab.name" :label="tab.label" :name="tab.name">
        <section class="tab-content">
          <div class="panel-header">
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

      <ElTabPane v-if="canPermission('INVENTORY_SUPPLIER')" label="供应商" name="supplier">
        <section class="tab-content">
          <div class="panel-header"
            ><div class="filter-row"
              ><ElInput
                v-model="supplierKeyword"
                clearable
                placeholder="供应商名称 / 编码"
                @keyup.enter="searchSuppliers"
              /><ElButton @click="searchSuppliers">搜索</ElButton></div
            ><ElButton
              v-auth="'INVENTORY_SUPPLIER'"
              type="primary"
              @click="supplierDialogVisible = true"
              >新增供应商</ElButton
            ></div
          >
          <ElTable v-loading="loading" :data="suppliers.list" border empty-text="暂无供应商">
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
          <ElPagination
            v-model:current-page="suppliers.page"
            v-model:page-size="suppliers.size"
            :total="suppliers.total"
            layout="total, prev, pager, next, sizes"
            @current-change="loadSuppliers"
            @size-change="searchSuppliers"
          />
        </section>
      </ElTabPane>
    </ElTabs>
    <ElAlert v-if="errorMessage" :title="errorMessage" type="error" show-icon class="error-alert"
      ><template #default
        ><ElButton link type="primary" @click="refreshCurrent">重新加载</ElButton></template
      ></ElAlert
    >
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

    <InventoryDetailDrawer
      v-model:visible="stockDetailVisible"
      :item-id="selectedStock?.id"
      :can-edit="canPermission('INVENTORY_RECEIPT')"
      @saved="loadStocks"
    />
  </div>
</template>

<script setup lang="ts">
  import { computed, onMounted, reactive, ref } from 'vue'
  import { ElMessage, ElMessageBox } from 'element-plus'
  import { useRouter } from 'vue-router'
  import { useWorkspaceStore } from '@/store/modules/workspace'
  import InventoryOperationDialog from './components/InventoryOperationDialog.vue'
  import InventoryDetailDrawer from './components/InventoryDetailDrawer.vue'
  import {
    createInventoryDocument,
    createInventoryItem,
    createInventorySupplier,
    fetchInventoryBatchStocks,
    fetchInventoryDocuments,
    fetchInventoryItems,
    fetchInventoryStocks,
    fetchInventorySuppliers,
    inspectInventoryReceipt,
    runInventoryDocumentAction
  } from '@/api/inventory'
  import type {
    InventoryBatchStock,
    InventoryDocument,
    InventoryDocumentInput,
    InventoryDocumentStatus,
    InventoryDocumentType,
    InventoryItem,
    InventoryOperation,
    InventoryOperationPayload,
    InventoryStock,
    InventoryStockPage,
    InventorySupplier,
    PageResult
  } from './types'

  defineOptions({ name: 'InventoryWorkbench' })

  const router = useRouter()
  const workspaceStore = useWorkspaceStore()
  const canPermission = (permission: string) => {
    return [...workspaceStore.permissions, ...workspaceStore.buttons].includes(permission)
  }

  const emptyPage = <T,>(): PageResult<T> => ({ list: [], page: 1, size: 20, total: 0 })
  const activeName = ref('overview')
  const loading = ref(false)
  const submitting = ref(false)
  const errorMessage = ref('')
  const stockFilters = reactive({
    category: 'all',
    keyword: '',
    manufacturer: '',
    movement_type: '',
    warning: ''
  })
  const stocks = reactive<InventoryStockPage>({
    ...emptyPage<InventoryStock>(),
    summary: { item_count: 0, stock_value: 0, retail_value: 0 },
    manufacturers: []
  })
  const supplierKeyword = ref('')
  const stockDetailVisible = ref(false)
  const selectedStock = ref<InventoryStock | null>(null)
  const items = reactive<PageResult<InventoryItem>>(emptyPage())
  const batchStocks = reactive<PageResult<InventoryBatchStock>>(emptyPage())
  const suppliers = reactive<PageResult<InventorySupplier>>(emptyPage())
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
        permission: 'INVENTORY_RECEIPT'
      },
      {
        name: 'check',
        label: '盘点',
        type: 'count' as const,
        operation: 'check' as const,
        permission: 'INVENTORY_COUNT'
      },
      {
        name: 'outbound',
        label: '领用',
        type: 'issue' as const,
        operation: 'outbound' as const,
        permission: 'INVENTORY_ISSUE'
      },
      {
        name: 'damage',
        label: '报损',
        type: 'damage' as const,
        operation: 'damage' as const,
        permission: 'INVENTORY_DAMAGE'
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

  const operationVisible = ref(false)
  const operationType =
    ref<Extract<InventoryOperation, 'purchase' | 'outbound' | 'damage' | 'check'>>('purchase')
  const detailVisible = ref(false)
  const selectedDocument = ref<InventoryDocument | null>(null)
  const supplierDialogVisible = ref(false)
  const itemDialogVisible = ref(false)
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
  const captureError = (error: unknown) => {
    errorMessage.value = error instanceof Error ? error.message : '库存数据加载失败，请稍后重试'
  }

  const loadStocks = async () => {
    loading.value = true
    errorMessage.value = ''
    try {
      Object.assign(
        stocks,
        await fetchInventoryStocks({
          page: stocks.page,
          size: stocks.size,
          keyword: stockFilters.keyword.trim() || undefined,
          item_type: ['drug', 'consumable'].includes(stockFilters.category)
            ? stockFilters.category
            : undefined,
          drug_type:
            stockFilters.category && !['all', 'drug', 'consumable'].includes(stockFilters.category)
              ? stockFilters.category
              : undefined,
          manufacturer: stockFilters.manufacturer || undefined,
          movement_type: stockFilters.movement_type || undefined,
          warning: stockFilters.warning || undefined
        })
      )
    } catch (error) {
      captureError(error)
    } finally {
      loading.value = false
    }
  }
  const searchStocks = () => {
    stocks.page = 1
    return loadStocks()
  }
  const resetStockFilters = () => {
    Object.assign(stockFilters, {
      category: 'all',
      keyword: '',
      manufacturer: '',
      movement_type: '',
      warning: ''
    })
    return searchStocks()
  }
  const movementOptions = [
    { value: 'receipt', label: '采购入库' },
    { value: 'issue', label: '领用' },
    { value: 'damage', label: '报损' },
    { value: 'count_gain', label: '盘盈' },
    { value: 'count_loss', label: '盘亏' },
    { value: 'dispense', label: '发药' },
    { value: 'opening', label: '期初入库' }
  ]
  const addStockAction = (command: string) => {
    if (command === 'consumable') itemDialogVisible.value = true
    else if (command === 'drug') router.push('/drug/list')
    else if (command === 'purchase') openOperation('purchase')
  }
  const showStock = (row: InventoryStock) => {
    selectedStock.value = row
    stockDetailVisible.value = true
  }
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
  const loadSuppliers = async () => {
    assignPage(
      suppliers,
      await fetchInventorySuppliers({
        page: suppliers.page,
        size: suppliers.size,
        keyword: supplierKeyword.value || undefined
      })
    )
  }
  const searchSuppliers = () => {
    suppliers.page = 1
    return refreshCurrent()
  }

  const handleTabChange = async (name: string | number) => {
    const tab = documentTabs.value.find((entry) => entry.name === name)
    loading.value = true
    errorMessage.value = ''
    try {
      if (tab) await loadDocuments(tab.type)
      else if (name === 'supplier') await loadSuppliers()
      else if (name === 'overview') await loadStocks()
    } catch (error) {
      captureError(error)
    } finally {
      loading.value = false
    }
  }
  const refreshCurrent = () => handleTabChange(activeName.value)

  const openOperation = async (
    operation: Extract<InventoryOperation, 'purchase' | 'outbound' | 'damage' | 'check'>
  ) => {
    operationType.value = operation
    try {
      const [itemData, batchData] = await Promise.all([
        fetchInventoryItems({ page: 1, size: 100 }),
        fetchInventoryBatchStocks({ page: 1, size: 100 })
      ])
      assignPage(items, itemData)
      assignPage(batchStocks, batchData)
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
      await Promise.all([loadDocuments(type), loadStocks()])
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
      await Promise.all([loadDocuments(type), loadStocks()])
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
      await loadStocks()
      ElMessage.success('耗材档案创建成功')
    } catch (error) {
      captureError(error)
    } finally {
      submitting.value = false
    }
  }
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
  onMounted(loadStocks)
</script>

<style scoped lang="scss">
  .inventory-page {
    display: flex;
    flex-direction: column;
    min-height: 0;
    overflow: hidden;
    background: var(--el-bg-color);
  }
  .inventory-tabs {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;
  }
  .inventory-tabs :deep(> .el-tabs__header) {
    margin: 0;
    padding: 0 24px;
    border-bottom: 1px solid var(--el-border-color-lighter);
  }
  .inventory-tabs :deep(> .el-tabs__header .el-tabs__item) {
    height: 50px;
    padding: 0;
    font-size: 14px;
    color: var(--el-text-color-secondary);
  }
  .inventory-tabs :deep(> .el-tabs__header .el-tabs__item.is-active) {
    font-weight: 600;
    color: var(--el-text-color-primary);
  }
  .inventory-tabs :deep(> .el-tabs__header .el-tabs__nav) {
    display: flex;
    gap: 26px;
  }
  .inventory-tabs :deep(> .el-tabs__header .el-tabs__nav-wrap::after) {
    display: none;
  }
  .inventory-tabs :deep(> .el-tabs__header .el-tabs__active-bar) {
    height: 3px;
    border-radius: 2px;
  }
  .inventory-tabs :deep(> .el-tabs__content) {
    flex: 1;
    min-height: 0;
    overflow: auto;
  }
  .inventory-tabs :deep(.el-tab-pane) {
    height: 100%;
  }
  .stock-content {
    display: flex;
    flex-direction: column;
    height: 100%;
    min-height: 400px;
    padding: 20px;
  }
  .stock-toolbar,
  .stock-filters,
  .stock-actions,
  .filter-row,
  .panel-header,
  .stock-footer {
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .stock-toolbar {
    justify-content: space-between;
    flex-wrap: wrap;
    margin-bottom: 20px;
  }
  .stock-filters {
    flex: 1;
    flex-wrap: wrap;
    min-width: 0;
  }
  .stock-actions {
    margin-left: auto;
  }
  .stock-filters .el-button,
  .stock-actions .el-button {
    margin-left: 0;
  }
  .category-select {
    width: 96px;
  }
  .keyword-input {
    width: clamp(240px, 25vw, 480px);
  }
  .manufacturer-select {
    width: 150px;
  }
  .reason-select {
    width: 135px;
  }
  .warning-select {
    width: 115px;
  }
  .stock-table {
    flex: 1;
    min-height: 0;
  }
  .stock-table :deep(.el-table__row) {
    cursor: pointer;
  }
  .stock-table :deep(.el-table__cell) {
    height: 52px;
    padding: 8px 0;
    font-size: 13px;
  }
  .stock-table :deep(th.el-table__cell) {
    height: 42px;
    background: var(--el-fill-color-light);
    color: var(--el-text-color-secondary);
    font-weight: 400;
  }
  .stock-table :deep(.el-button.is-link) {
    max-width: 100%;
    font-size: 13px;
  }
  .stock-table :deep(.el-button.is-link span) {
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .stock-warning {
    color: var(--el-color-warning);
  }
  .stock-footer {
    justify-content: space-between;
    flex-wrap: wrap;
    padding-top: 16px;
  }
  .stock-summary {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }
  .stock-summary b {
    color: var(--el-text-color-primary);
    font-weight: 400;
  }
  .stock-footer .el-pagination {
    margin: 0;
  }
  .tab-content {
    padding: 20px;
  }
  .panel-header {
    justify-content: space-between;
    margin-bottom: 20px;
  }
  .filter-row .el-select {
    width: 130px;
  }
  .filter-row .el-input {
    width: 260px;
  }
  .el-pagination {
    justify-content: flex-end;
    margin-top: 16px;
  }
  .error-alert {
    margin: 0 20px 12px;
  }
  .detail-table {
    margin-top: 20px;
  }
  .form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 14px;
  }
  .form-grid :deep(.el-date-editor) {
    width: 100%;
  }
  .field-hint {
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }
  @media (width <= 700px) {
    .inventory-tabs :deep(> .el-tabs__header) {
      padding: 0 12px;
    }
    .inventory-tabs :deep(> .el-tabs__header .el-tabs__nav) {
      gap: 16px;
    }
    .stock-content,
    .tab-content {
      padding: 12px;
    }
    .keyword-input {
      width: 100%;
      order: -1;
    }
    .stock-toolbar {
      gap: 12px;
    }
    .stock-footer .el-pagination {
      max-width: 100%;
      overflow-x: auto;
    }
    .panel-header {
      flex-wrap: wrap;
    }
    .form-grid {
      grid-template-columns: 1fr;
    }
  }
</style>
