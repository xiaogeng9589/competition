<template>
  <div class="inventory-page art-full-height">
    <ElTabs v-model="activeName" class="inventory-tabs art-card-xs" @tab-change="handleTabChange">
      <ElTabPane label="库存信息" name="overview">
        <ElScrollbar height="100%" view-style="height: 100%">
          <section class="stock-content">
            <div class="stock-toolbar">
              <div class="stock-filters">
                <ElInput v-model="stockFilters.keyword" class="keyword-input" clearable
                  placeholder="搜索商品名 / 编码 / 生产厂家 / 条形码" @input="scheduleStockSearch"
                  @keyup.enter="searchStocks" @clear="searchStocks">
                  <template #prefix>
                    <ArtSvgIcon icon="ri:search-line" />
                  </template>
                </ElInput>
                <ElSelect v-model="stockFilters.category" class="category-select" clearable :value-on-clear="''"
                  placeholder="全部类型" aria-label="商品类型" @change="searchStocks">
                  <ElOption label="药品" value="drug" />
                  <ElOption v-for="type in ['西药', '中成药', '中药饮片', '中药颗粒']" :key="type" :label="type" :value="type" />
                  <ElOption label="医疗耗材" value="consumable" />
                </ElSelect>
                <ElSelect v-model="stockFilters.status" class="status-select" clearable :value-on-clear="''"
                  placeholder="全部状态" aria-label="启用状态" @change="searchStocks">
                  <ElOption label="启用中" value="enabled" />
                  <ElOption label="已停用" value="disabled" />
                </ElSelect>
                <ElSelect v-model="stockFilters.warning" class="warning-select" clearable :value-on-clear="''"
                  placeholder="全部预警" aria-label="预警信息" @change="searchStocks">
                  <ElOption label="库存不足" value="low_stock" />
                  <ElOption label="近效期" value="expiry" />
                  <ElOption label="已过期" value="expired" />
                </ElSelect>
                <ElButton @click="resetStockFilters">重置</ElButton>
              </div>
              <div class="stock-actions">
                <ElDropdown v-if="canPermission('INVENTORY_RECEIPT') || canPermission('DRUG_LIST')"
                  @command="addStockAction">
                  <ElButton type="primary">新增
                    <ArtSvgIcon icon="ri:arrow-down-s-line" />
                  </ElButton>
                  <template #dropdown>
                    <ElDropdownMenu>
                      <ElDropdownItem v-if="canPermission('DRUG_LIST')" command="drug">药品</ElDropdownItem>
                      <ElDropdownItem v-if="canPermission('INVENTORY_RECEIPT')" command="consumable">医疗耗材
                      </ElDropdownItem>
                      <ElDropdownItem v-if="canPermission('INVENTORY_RECEIPT')" command="purchase" divided>采购入库
                      </ElDropdownItem>
                    </ElDropdownMenu>
                  </template>
                </ElDropdown>
              </div>
            </div>
            <WorkbenchSkeleton v-if="loading" variant="table" :rows="9" />
            <ElTable v-else :data="stocks.list" border height="100%" class="stock-table"
              :row-class-name="stockRowClassName" @row-click="showStock" empty-text="暂无库存数据">
              <ElTableColumn label="药品 / 耗材" min-width="240">
                <template #default="{ row }">
                  <div class="item-primary-cell">
                    <div class="item-name-line">
                      <ElButton link type="primary" class="item-name-btn" @click.stop="showStock(row)">{{
                        row.name
                      }}</ElButton>
                      <span class="item-type-pill">{{ row.type_label }}</span>
                    </div>
                    <div class="item-sub-line">
                      <span>{{ row.item_code }}</span>
                      <span v-if="row.manufacturer" class="item-sub-sep">·</span>
                      <span v-if="row.manufacturer" class="item-manufacturer">{{ row.manufacturer }}</span>
                    </div>
                  </div>
                </template>
              </ElTableColumn>
              <ElTableColumn prop="specification" label="规格" min-width="115" show-overflow-tooltip>
                <template #default="{ row }">{{ row.specification || '--' }}</template>
              </ElTableColumn>
              <ElTableColumn prop="retail_price" label="售价 / 进价" width="148" sortable :sort-method="(a: InventoryStock, b: InventoryStock) =>
                Number(a.retail_price ?? -1) - Number(b.retail_price ?? -1)
                " align="right">
                <template #default="{ row }">
                  <div class="dual-metric-cell">
                    <strong class="metric-main">{{
                      row.retail_price == null ? '--' : `¥${money(row.retail_price)}`
                    }}</strong>
                    <span class="metric-sub">{{
                      row.latest_purchase_price == null
                        ? '进价 --'
                        : `进价 ¥${money(row.latest_purchase_price)}/${row.minimum_unit}`
                    }}</span>
                  </div>
                </template>
              </ElTableColumn>
              <ElTableColumn prop="saleable_qty" label="可售库存" width="136" sortable :sort-method="(a: InventoryStock, b: InventoryStock) =>
                Number(a.saleable_qty ?? -1) - Number(b.saleable_qty ?? -1)
                " align="right">
                <template #default="{ row }">
                  <div class="dual-metric-cell">
                    <strong class="metric-main" :class="{
                      'stock-warning': isRowEnabled(row) && Number(row.saleable_qty) <= Number(row.warning_quantity)
                    }">{{ quantity(row.saleable_qty) }}{{ row.minimum_unit }}</strong>
                    <span v-if="Number(row.total_qty) !== Number(row.saleable_qty)" class="metric-sub">
                      总库存 {{ quantity(row.total_qty) }}{{ row.minimum_unit }}
                    </span>
                    <span v-else-if="isRowEnabled(row) && Number(row.saleable_qty) <= Number(row.warning_quantity)"
                      class="metric-sub stock-warning">
                      低于预警 {{ quantity(row.warning_quantity) }}
                    </span>
                  </div>
                </template>
              </ElTableColumn>
              <ElTableColumn prop="nearest_expiry_date" label="最近有效期" width="122" align="center" sortable>
                <template #default="{ row }">
                  <span :class="expiryToneClass(row.nearest_expiry_date)">{{
                    row.nearest_expiry_date || '--'
                  }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="状态" width="88" align="center">
                <template #default="{ row }">
                  <ElTag size="small" effect="light" :type="isRowEnabled(row) ? 'success' : 'info'">
                    {{ isRowEnabled(row) ? '启用中' : '已停用' }}
                  </ElTag>
                </template>
              </ElTableColumn>
              <ElTableColumn v-if="canPermission('INVENTORY_RECEIPT')" label="操作" width="72" align="center" class-name="stock-action-col">
                <template #default="{ row }">
                  <div class="row-actions" @click.stop>
                    <ElButton link
                      :type="isRowEnabled(row) ? 'danger' : 'success'"
                      :loading="togglingItemId === row.id"
                      @click="toggleRowEnabled(row)">
                      {{ isRowEnabled(row) ? '停用' : '启用' }}
                    </ElButton>
                  </div>
                </template>
              </ElTableColumn>
            </ElTable>
            <div class="stock-footer">
              <div class="stock-summary">
                <span>在用 <b>{{ stocks.summary.item_count }}</b> 项</span>
                <button v-if="(stocks.summary.disabled_count || 0) > 0" type="button" class="disabled-summary-pill"
                  :class="{ active: stockFilters.status === 'disabled' }" @click="toggleDisabledFilter">
                  已停用 <b>{{ stocks.summary.disabled_count }}</b> 项
                </button>
                <span>库内总成本：<b>¥{{ money(stocks.summary.stock_value) }}</b></span>
                <span>总售价：<b>¥{{ money(stocks.summary.retail_value) }}</b></span>
              </div>
              <ElPagination v-model:current-page="stocks.page" v-model:page-size="stocks.size" :total="stocks.total"
                :page-sizes="[20, 50, 100]" layout="total, prev, pager, next, sizes" @current-change="loadStocks"
                @size-change="searchStocks" />
            </div>
          </section>
        </ElScrollbar>
      </ElTabPane>
      <ElTabPane v-for="tab in documentTabs" :key="tab.name" :label="tab.label" :name="tab.name">
        <ElScrollbar height="100%" view-style="height: 100%">
          <section class="stock-content">
            <div class="stock-toolbar">
              <div class="stock-filters">
                <ElInput v-model="documentFilters[tab.type].keyword" class="keyword-input" clearable
                  :placeholder="tab.type === 'issue' ? '搜索单据号 / 领用科室' : '搜索单据号'"
                  @input="scheduleDocumentSearch(tab.type)"
                  @keyup.enter="searchDocuments(tab.type)" @clear="searchDocuments(tab.type)">
                  <template #prefix>
                    <ArtSvgIcon icon="ri:search-line" />
                  </template>
                </ElInput>
                <ElSelect v-model="documentFilters[tab.type].status" class="status-select" clearable :value-on-clear="''"
                  placeholder="全部状态" :aria-label="`${tab.label}状态`" @change="searchDocuments(tab.type)">
                  <ElOption v-for="option in documentStatusOptions" :key="option.value" :label="option.label"
                    :value="option.value" />
                </ElSelect>
                <ElButton @click="resetDocumentFilters(tab.type)">重置</ElButton>
              </div>
              <div class="stock-actions">
                <ElDropdown v-if="tab.name === 'purchase' && canPermission('INVENTORY_RECEIPT')" trigger="click"
                  placement="bottom-end" @command="handlePurchaseEntry">
                  <ElButton type="primary" :disabled="submitting">
                    新增采购入库
                    <ArtSvgIcon icon="ri:arrow-down-s-line" class="purchase-arrow" />
                  </ElButton>
                  <template #dropdown>
                    <ElDropdownMenu>
                      <ElDropdownItem command="manual">手动入库</ElDropdownItem>
                      <ElDropdownItem command="photo">拍单入库（AI 识图）</ElDropdownItem>
                      <ElDropdownItem command="excel">Excel导入</ElDropdownItem>
                      <ElDropdownItem command="trace" disabled divided>码上放心入库（暂未开放）</ElDropdownItem>
                    </ElDropdownMenu>
                  </template>
                </ElDropdown>
                <ElButton v-else-if="tab.name !== 'purchase'" v-auth="tab.permission" :disabled="!tab.operation"
                  type="primary" @click="openOperation(tab.operation)">
                  <ArtSvgIcon icon="ri:add-line" />新建{{ tab.label }}
                </ElButton>
              </div>
            </div>
            <WorkbenchSkeleton v-if="loading" variant="table" :rows="9" />
            <ElTable v-else :data="documents[tab.type].list" border height="100%" class="stock-table"
              :row-class-name="documentRowClassName" @row-click="showDocument" empty-text="暂无业务单据">
              <ElTableColumn label="药品 / 耗材明细" min-width="280">
                <template #default="{ row }">
                  <div class="item-primary-cell">
                    <div class="item-name-line">
                      <ElButton
                        link
                        type="primary"
                        class="item-name-btn"
                        :title="documentFullSummary(row)"
                        @click.stop="showDocument(row)"
                      >{{ documentSummary(row) }}</ElButton>
                      <span v-if="row.items?.length" class="item-type-pill">共 {{ row.items.length }} 项</span>
                    </div>
                    <div class="item-sub-line">
                      <span>单号：{{ row.document_no }}</span>
                      <template v-if="row.remark">
                        <span class="item-sub-sep">·</span>
                        <span class="item-manufacturer">{{ row.remark }}</span>
                      </template>
                    </div>
                  </div>
                </template>
              </ElTableColumn>
              <ElTableColumn v-if="tab.type === 'issue'" prop="department_name" label="领用科室" width="130"
                show-overflow-tooltip>
                <template #default="{ row }">{{ row.department_name || '--' }}</template>
              </ElTableColumn>
              <ElTableColumn label="单据金额" width="130" align="right">
                <template #default="{ row }">
                  <strong class="metric-main">¥{{ money(row.total_amount) }}</strong>
                </template>
              </ElTableColumn>
              <ElTableColumn prop="created_at" label="创建时间" width="168" align="center">
                <template #default="{ row }">
                  <span class="metric-time">{{ row.created_at || '--' }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="状态" width="96" align="center">
                <template #default="{ row }">
                  <ElTag size="small" effect="light" :type="documentStatusTag(row.status)">{{
                    documentStatusLabel(row.status)
                  }}</ElTag>
                </template>
              </ElTableColumn>
              <ElTableColumn label="操作" width="156" align="left" fixed="right" class-name="stock-action-col">
                <template #default="{ row }">
                  <div class="doc-row-actions" @click.stop>
                    <ElButton
                      v-if="primaryDocumentAction(tab.type, row)"
                      link
                      type="primary"
                      class="doc-action-primary"
                      @click="documentAction(tab.type, row, primaryDocumentAction(tab.type, row)!.action)"
                    >
                      {{ primaryDocumentAction(tab.type, row)!.label }}
                    </ElButton>
                    <span v-if="primaryDocumentAction(tab.type, row)" class="doc-action-divider" aria-hidden="true" />
                    <ElButton
                      link
                      :type="primaryDocumentAction(tab.type, row) ? 'default' : 'primary'"
                      :class="primaryDocumentAction(tab.type, row) ? 'doc-action-secondary' : 'doc-action-primary'"
                      @click="showDocument(row)"
                    >
                      详情
                    </ElButton>
                    <ElDropdown
                      v-if="['draft', 'inspected', 'submitted', 'rejected'].includes(row.status)"
                      trigger="click"
                      placement="bottom-end"
                      @command="(cmd: string) => cmd === 'cancel' && documentAction(tab.type, row, 'cancel')"
                    >
                      <button type="button" class="doc-more-btn" aria-label="更多操作" title="更多操作">
                        <ArtSvgIcon icon="ri:more-fill" />
                      </button>
                      <template #dropdown>
                        <ElDropdownMenu>
                          <ElDropdownItem command="cancel" class="doc-danger-item">
                            <ArtSvgIcon icon="ri:close-circle-line" class="mr-1" />
                            取消单据
                          </ElDropdownItem>
                        </ElDropdownMenu>
                      </template>
                    </ElDropdown>
                  </div>
                </template>
              </ElTableColumn>
            </ElTable>
            <div class="stock-footer">
              <div class="stock-summary">
                <span>共 <b>{{ documents[tab.type].total }}</b> 笔{{ tab.label }}单</span>
                <span>本页合计金额：<b>¥{{ money(documentPageAmount(tab.type)) }}</b></span>
              </div>
              <ElPagination v-model:current-page="documents[tab.type].page" v-model:page-size="documents[tab.type].size"
                :total="documents[tab.type].total" :page-sizes="[20, 50, 100]" layout="total, prev, pager, next, sizes"
                @current-change="loadDocuments(tab.type)" @size-change="searchDocuments(tab.type)" />
            </div>
          </section>
        </ElScrollbar>
      </ElTabPane>

      <ElTabPane v-if="canPermission('INVENTORY_SUPPLIER')" label="供应商" name="supplier">
        <ElScrollbar height="100%" view-style="height: 100%">
          <section class="stock-content">
            <div class="stock-toolbar">
              <div class="stock-filters">
                <ElInput v-model="supplierKeyword" class="keyword-input" clearable placeholder="搜索供应商名称 / 编码"
                  @input="scheduleSupplierSearch" @keyup.enter="searchSuppliers" @clear="searchSuppliers">
                  <template #prefix>
                    <ArtSvgIcon icon="ri:search-line" />
                  </template>
                </ElInput>
                <ElButton @click="resetSuppliers">重置</ElButton>
              </div>
              <div class="stock-actions">
                <ElButton v-auth="'INVENTORY_SUPPLIER'" type="primary" @click="supplierDialogVisible = true">
                  <ArtSvgIcon icon="ri:add-line" />新增供应商
                </ElButton>
              </div>
            </div>
            <WorkbenchSkeleton v-if="loading" variant="table" :rows="9" />
            <ElTable v-else :data="suppliers.list" border height="100%" class="stock-table"
              :row-class-name="supplierRowClassName" empty-text="暂无供应商">
              <ElTableColumn label="供应商" min-width="230">
                <template #default="{ row }">
                  <div class="item-primary-cell">
                    <div class="item-name-line">
                      <strong class="supplier-name">{{ row.supplier_name }}</strong>
                    </div>
                    <div class="item-sub-line">
                      <span>{{ row.supplier_code || '--' }}</span>
                      <template v-if="row.contact_name || row.contact_phone">
                        <span class="item-sub-sep">·</span>
                        <span class="item-manufacturer">{{
                          [row.contact_name, row.contact_phone].filter(Boolean).join(' ')
                        }}</span>
                      </template>
                    </div>
                  </div>
                </template>
              </ElTableColumn>
              <ElTableColumn prop="uscc" label="统一信用代码" min-width="185" show-overflow-tooltip>
                <template #default="{ row }">{{ row.uscc || '--' }}</template>
              </ElTableColumn>
              <ElTableColumn prop="license_no" label="许可证号" min-width="165" show-overflow-tooltip>
                <template #default="{ row }">{{ row.license_no || '--' }}</template>
              </ElTableColumn>
              <ElTableColumn prop="qualification_valid_to" label="最近资质有效期" width="136" align="center">
                <template #default="{ row }">
                  <span :class="expiryToneClass(row.qualification_valid_to)">{{
                    row.qualification_valid_to || '--'
                  }}</span>
                </template>
              </ElTableColumn>
              <ElTableColumn label="状态" width="90" align="center">
                <template #default="{ row }">
                  <ElTag size="small" effect="light" :type="row.status === 1 ? 'success' : 'info'">{{
                    row.status === 1 ? '启用中' : '已停用'
                  }}</ElTag>
                </template>
              </ElTableColumn>
            </ElTable>
            <div class="stock-footer">
              <div class="stock-summary">
                <span>共 <b>{{ suppliers.total }}</b> 家供应商</span>
              </div>
              <ElPagination v-model:current-page="suppliers.page" v-model:page-size="suppliers.size"
                :total="suppliers.total" :page-sizes="[20, 50, 100]" layout="total, prev, pager, next, sizes"
                @current-change="loadSuppliers" @size-change="searchSuppliers" />
            </div>
          </section>
        </ElScrollbar>
      </ElTabPane>
    </ElTabs>
    <ElAlert v-if="errorMessage" :title="errorMessage" type="error" show-icon class="error-alert"><template #default>
        <ElButton link type="primary" @click="refreshCurrent">重新加载</ElButton>
      </template></ElAlert>
    <InventoryOperationDialog v-model:visible="operationVisible" :operation="operationType" :items="items.list"
      :suppliers="suppliers.list" :batch-stocks="batchStocks.list" :prefill="purchasePrefill" :submitting="submitting" @submit="submitOperation"
      @item-created="(item) => { if (!items.list.some((i) => i.id === item.id)) items.list = [item, ...items.list] }" />

    <InventoryDrugCreateDialog v-model:visible="drugCreateVisible" @created="handleDrugCreated" />

    <PurchaseReceiptImportDialog
      v-model:visible="receiptImportVisible"
      :mode="receiptImportMode"
      :items="items.list"
      :suppliers="suppliers.list"
      @apply="handleReceiptImportApply"
    />

    <ElDrawer v-model="detailVisible" title="库存单据详情" size="min(620px, 92vw)">
      <ElScrollbar height="100%" view-style="height: 100%"><template v-if="selectedDocument">
          <ElDescriptions :column="1" border>
            <ElDescriptionsItem label="单据号">{{
              selectedDocument.document_no
            }}</ElDescriptionsItem>
            <ElDescriptionsItem label="状态">{{
              documentStatusLabel(selectedDocument.status)
            }}</ElDescriptionsItem>
            <ElDescriptionsItem label="金额">¥{{ money(selectedDocument.total_amount) }}</ElDescriptionsItem>
            <ElDescriptionsItem label="备注">{{
              selectedDocument.remark || '无'
            }}</ElDescriptionsItem>
          </ElDescriptions>
          <ElTable :data="selectedDocument.items" border class="detail-table">
            <ElTableColumn label="药品 / 耗材" min-width="160"><template #default="{ row }">{{ row.snapshot?.name || '--' }}</template>
            </ElTableColumn>
            <ElTableColumn prop="batch_no" label="批号" width="130" />
            <ElTableColumn prop="requested_qty" label="数量" width="90" />
            <ElTableColumn prop="line_amount" label="金额" width="100" />
          </ElTable>
        </template>
      </ElScrollbar>
    </ElDrawer>

    <ElDialog v-model="supplierDialogVisible" title="新增供应商" width="560px">
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)">
        <ElForm label-position="top">
          <ElFormItem label="供应商名称">
            <ElInput v-model="supplierForm.supplier_name" />
          </ElFormItem>
          <div class="form-grid">
            <ElFormItem label="统一信用代码">
              <ElInput v-model="supplierForm.uscc" />
            </ElFormItem>
            <ElFormItem label="许可证号">
              <ElInput v-model="supplierForm.license_no" />
            </ElFormItem>
            <ElFormItem label="许可证有效期">
              <ElDatePicker v-model="supplierForm.license_valid_to" type="date" value-format="YYYY-MM-DD" />
            </ElFormItem>
            <ElFormItem label="联系人">
              <ElInput v-model="supplierForm.contact_name" />
            </ElFormItem>
            <ElFormItem label="联系电话">
              <ElInput v-model="supplierForm.contact_phone" />
            </ElFormItem>
          </div>
        </ElForm>
      </ElScrollbar>
      <template #footer>
        <ElButton @click="supplierDialogVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="submitting" @click="saveSupplier">保存</ElButton>
      </template>
    </ElDialog>

    <ElDialog v-model="itemDialogVisible" title="新增医疗耗材库存档案" width="620px">
      <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)">
        <ElForm label-position="top">
          <div class="form-grid">
            <ElFormItem label="档案编码">
              <ElInput v-model="itemForm.item_code" />
            </ElFormItem>
            <ElFormItem label="耗材名称">
              <ElInput v-model="itemForm.name" />
            </ElFormItem>
            <ElFormItem label="规格">
              <ElInput v-model="itemForm.specification" />
            </ElFormItem>
            <ElFormItem label="生产厂家">
              <ElInput v-model="itemForm.manufacturer" />
            </ElFormItem>
            <ElFormItem label="最小单位">
              <ElInput v-model="itemForm.minimum_unit" placeholder="如：支" />
            </ElFormItem>
            <ElFormItem label="库存预警线">
              <ElInputNumber v-model="itemForm.warning_quantity" :min="0" :precision="4" />
            </ElFormItem>
            <ElFormItem label="参考成本">
              <ElInputNumber v-model="itemForm.reference_cost" :min="0" :precision="4" />
            </ElFormItem>
            <ElFormItem label="包装单位">
              <ElInput v-model="itemForm.package_unit" placeholder="如：盒（可选）" />
            </ElFormItem>
            <ElFormItem label="包装换算">
              <ElInputNumber v-model="itemForm.package_conversion" :min="1" :precision="4" /><small class="field-hint">1
                包装单位等于多少最小单位</small>
            </ElFormItem>
          </div>
        </ElForm>
      </ElScrollbar>
      <template #footer>
        <ElButton @click="itemDialogVisible = false">取消</ElButton>
        <ElButton type="primary" :loading="submitting" @click="saveItem">保存档案</ElButton>
      </template>
    </ElDialog>

    <InventoryDetailDrawer v-model:visible="stockDetailVisible" :item-id="selectedStock?.id"
      :can-edit="canPermission('INVENTORY_RECEIPT')" @saved="handleDetailSaved" />
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import dayjs from 'dayjs'
import { useWorkspaceStore } from '@/store/modules/workspace'
import { useSidebarBadgeStore } from '@/store/modules/sidebarBadge'
import InventoryOperationDialog from './components/InventoryOperationDialog.vue'
import InventoryDetailDrawer from './components/InventoryDetailDrawer.vue'
import InventoryDrugCreateDialog from './components/InventoryDrugCreateDialog.vue'
import PurchaseReceiptImportDialog from './components/PurchaseReceiptImportDialog.vue'
import WorkbenchSkeleton from '@/components/business/WorkbenchSkeleton.vue'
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
  runInventoryDocumentAction,
  updateInventoryItemDetail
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
  PageResult,
  PurchasePrefillDraft
} from './types'

defineOptions({ name: 'InventoryWorkbench' })

const workspaceStore = useWorkspaceStore()
const sidebarBadgeStore = useSidebarBadgeStore()
const canPermission = (permission: string) => {
  return [...workspaceStore.permissions, ...workspaceStore.buttons].includes(permission)
}

const emptyPage = <T,>(): PageResult<T> => ({ list: [], page: 1, size: 20, total: 0 })
const activeName = ref('overview')
const loading = ref(false)
const submitting = ref(false)
const togglingItemId = ref<number | null>(null)
const errorMessage = ref('')
const stockFilters = reactive({
  category: '',
  keyword: '',
  status: '',
  warning: ''
})
const stocks = reactive<InventoryStockPage>({
  ...emptyPage<InventoryStock>(),
  summary: { item_count: 0, disabled_count: 0, stock_value: 0, retail_value: 0 },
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
const documentFilters = reactive<Record<InventoryDocumentType, { status: string; keyword: string }>>({
  receipt: { status: '', keyword: '' },
  issue: { status: '', keyword: '' },
  damage: { status: '', keyword: '' },
  count: { status: '', keyword: '' }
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
const drugCreateVisible = ref(false)
const receiptImportVisible = ref(false)
const receiptImportMode = ref<'photo' | 'excel'>('photo')
const purchasePrefill = ref<PurchasePrefillDraft | null>(null)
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

let stockSearchTimer: number | null = null
let supplierSearchTimer: number | null = null
const documentSearchTimers: Partial<Record<InventoryDocumentType, number>> = {}
let stockRequestVersion = 0
let supplierRequestVersion = 0
const documentRequestVersions: Record<InventoryDocumentType, number> = {
  receipt: 0,
  issue: 0,
  damage: 0,
  count: 0
}

const clearStockSearchTimer = () => {
  if (stockSearchTimer !== null) {
    window.clearTimeout(stockSearchTimer)
    stockSearchTimer = null
  }
}
const clearDocumentSearchTimer = (type: InventoryDocumentType) => {
  const timer = documentSearchTimers[type]
  if (timer !== undefined) {
    window.clearTimeout(timer)
    delete documentSearchTimers[type]
  }
}
const clearSupplierSearchTimer = () => {
  if (supplierSearchTimer !== null) {
    window.clearTimeout(supplierSearchTimer)
    supplierSearchTimer = null
  }
}

const loadStocks = async () => {
  const version = ++stockRequestVersion
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await fetchInventoryStocks({
      page: stocks.page,
      size: stocks.size,
      keyword: stockFilters.keyword.trim() || undefined,
      item_type: ['drug', 'consumable'].includes(stockFilters.category)
        ? stockFilters.category
        : undefined,
      drug_type:
        stockFilters.category && !['drug', 'consumable'].includes(stockFilters.category)
          ? stockFilters.category
          : undefined,
      status: stockFilters.status || undefined,
      warning: stockFilters.warning || undefined
    })
    if (version !== stockRequestVersion) return
    Object.assign(stocks, res)
  } catch (error) {
    if (version === stockRequestVersion) captureError(error)
  } finally {
    if (version === stockRequestVersion) loading.value = false
  }
}
const searchStocks = () => {
  clearStockSearchTimer()
  stocks.page = 1
  return loadStocks()
}
const scheduleStockSearch = () => {
  clearStockSearchTimer()
  stockSearchTimer = window.setTimeout(() => {
    stockSearchTimer = null
    void searchStocks()
  }, 240)
}
const resetStockFilters = () => {
  clearStockSearchTimer()
  Object.assign(stockFilters, {
    category: '',
    keyword: '',
    status: '',
    warning: ''
  })
  return searchStocks()
}
const isRowEnabled = (row: InventoryStock) => Boolean(Number(row.enabled))
const stockRowClassName = ({ row }: { row: InventoryStock }) =>
  isRowEnabled(row) ? '' : 'is-disabled-row'
const expiryToneClass = (date?: string | null) => {
  if (!date) return 'metric-muted'
  const diffDays = dayjs(date).startOf('day').diff(dayjs().startOf('day'), 'day')
  if (diffDays < 0) return 'expiry-danger'
  if (diffDays <= 90) return 'expiry-warning'
  return ''
}
const toggleDisabledFilter = () => {
  stockFilters.status = stockFilters.status === 'disabled' ? '' : 'disabled'
  void searchStocks()
}
const handleDetailSaved = () => {
  void loadStocks()
  void sidebarBadgeStore.refresh(true)
}
const toggleRowEnabled = async (row: InventoryStock) => {
  if (togglingItemId.value !== null) return
  const nextEnabled = !isRowEnabled(row)
  try {
    await ElMessageBox.confirm(
      nextEnabled
        ? `确认重新启用「${row.name}」吗？`
        : `停用后「${row.name}」将不再计入在用品种，也不会参与常规预警，确认停用吗？`,
      nextEnabled ? '确认启用' : '确认停用',
      {
        type: nextEnabled ? 'info' : 'warning',
        confirmButtonText: nextEnabled ? '确认启用' : '确认停用'
      }
    )
  } catch {
    return
  }
  togglingItemId.value = row.id
  try {
    await updateInventoryItemDetail(row.id, { enabled: nextEnabled })
    ElMessage.success(nextEnabled ? '已重新启用' : '已停用')
    await loadStocks()
    void sidebarBadgeStore.refresh(true)
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '状态更新失败，请重试')
  } finally {
    togglingItemId.value = null
  }
}
const generateConsumableCode = () =>
  `HC${dayjs().format('YYMMDD')}${Math.random().toString(36).slice(2, 6).toUpperCase()}`

const addStockAction = (command: string) => {
  if (command === 'consumable') {
    if (!itemForm.item_code.trim()) itemForm.item_code = generateConsumableCode()
    itemDialogVisible.value = true
  } else if (command === 'drug') {
    drugCreateVisible.value = true
  } else if (command === 'purchase') {
    purchasePrefill.value = null
    openOperation('purchase')
  }
}

const handleDrugCreated = async (item: InventoryItem) => {
  if (!items.list.some((i) => i.id === item.id)) items.list = [item, ...items.list]
  await loadStocks()
  void sidebarBadgeStore.refresh(true)
}

const handlePurchaseEntry = async (command: string) => {
  if (!canPermission('INVENTORY_RECEIPT')) return
  if (command === 'manual') {
    purchasePrefill.value = null
    return openOperation('purchase')
  }
  if (command === 'photo' || command === 'excel') {
    receiptImportMode.value = command
    try {
      const [itemData] = await Promise.all([
        fetchInventoryItems({ page: 1, size: 100 }),
        !suppliers.list.length ? loadSuppliers() : Promise.resolve()
      ])
      assignPage(items, itemData)
      receiptImportVisible.value = true
    } catch (error) {
      captureError(error)
    }
  }
}

const handleReceiptImportApply = async (draft: PurchasePrefillDraft) => {
  if (draft.extraItems?.length) {
    for (const item of draft.extraItems) {
      if (!items.list.some((i) => i.id === item.id)) items.list = [item, ...items.list]
    }
  }
  purchasePrefill.value = draft
  await openOperation('purchase')
}
const showStock = (row: InventoryStock) => {
  selectedStock.value = row
  stockDetailVisible.value = true
}
const loadDocuments = async (type: InventoryDocumentType) => {
  const version = ++documentRequestVersions[type]
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await fetchInventoryDocuments(type, {
      page: documents[type].page,
      size: documents[type].size,
      keyword: documentFilters[type].keyword.trim() || undefined,
      status: documentFilters[type].status || undefined
    })
    if (version !== documentRequestVersions[type]) return
    assignPage(documents[type], res)
  } catch (error) {
    if (version === documentRequestVersions[type]) captureError(error)
  } finally {
    if (version === documentRequestVersions[type]) loading.value = false
  }
}
const searchDocuments = (type: InventoryDocumentType) => {
  clearDocumentSearchTimer(type)
  documents[type].page = 1
  return loadDocuments(type)
}
const scheduleDocumentSearch = (type: InventoryDocumentType) => {
  clearDocumentSearchTimer(type)
  documentSearchTimers[type] = window.setTimeout(() => {
    delete documentSearchTimers[type]
    void searchDocuments(type)
  }, 240)
}
const resetDocumentFilters = (type: InventoryDocumentType) => {
  clearDocumentSearchTimer(type)
  documentFilters[type].keyword = ''
  documentFilters[type].status = ''
  return searchDocuments(type)
}
const documentPageAmount = (type: InventoryDocumentType) =>
  documents[type].list.reduce((sum, item) => sum + Number(item.total_amount || 0), 0)
const documentRowClassName = ({ row }: { row: InventoryDocument }) =>
  row.status === 'cancelled' ? 'is-disabled-row' : ''
const supplierRowClassName = ({ row }: { row: InventorySupplier }) =>
  row.status === 1 ? '' : 'is-disabled-row'
const loadSuppliers = async () => {
  const version = ++supplierRequestVersion
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await fetchInventorySuppliers({
      page: suppliers.page,
      size: suppliers.size,
      keyword: supplierKeyword.value.trim() || undefined
    })
    if (version !== supplierRequestVersion) return
    assignPage(suppliers, res)
  } catch (error) {
    if (version === supplierRequestVersion) captureError(error)
  } finally {
    if (version === supplierRequestVersion) loading.value = false
  }
}
const searchSuppliers = () => {
  clearSupplierSearchTimer()
  suppliers.page = 1
  return loadSuppliers()
}
const scheduleSupplierSearch = () => {
  clearSupplierSearchTimer()
  supplierSearchTimer = window.setTimeout(() => {
    supplierSearchTimer = null
    void searchSuppliers()
  }, 240)
}
const resetSuppliers = () => {
  clearSupplierSearchTimer()
  supplierKeyword.value = ''
  return searchSuppliers()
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

const primaryDocumentAction = (
  type: InventoryDocumentType,
  row: InventoryDocument
): { label: string; action: 'complete' | 'submit' | 'approve' } | null => {
  if (type === 'issue' && row.status === 'draft') {
    return { label: '完成', action: 'complete' }
  }
  if (['damage', 'count'].includes(type) && ['draft', 'rejected'].includes(row.status)) {
    return { label: '提交', action: 'submit' }
  }
  if (
    ['damage', 'count'].includes(type) &&
    row.status === 'submitted' &&
    canPermission(type === 'damage' ? 'INVENTORY_DAMAGE_APPROVE' : 'INVENTORY_COUNT_APPROVE')
  ) {
    return { label: '审核', action: 'approve' }
  }
  return null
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
const formatDocumentItemText = (item: InventoryDocument['items'][number]) =>
  `${item.snapshot?.name || `物品#${item.inventory_item_id}`} × ${quantity(item.requested_qty)}`

const documentSummary = (document: InventoryDocument) => {
  const list = document.items || []
  if (!list.length) return document.document_no || '无明细'
  const head = list.slice(0, 2).map(formatDocumentItemText).join('；')
  return list.length > 2 ? `${head} 等` : head
}

const documentFullSummary = (document: InventoryDocument) => {
  const list = document.items || []
  if (!list.length) return document.document_no || '无明细'
  return list.map(formatDocumentItemText).join('；')
}
onMounted(loadStocks)
onBeforeUnmount(() => {
  clearStockSearchTimer()
  clearSupplierSearchTimer()
  ;(['receipt', 'issue', 'damage', 'count'] as InventoryDocumentType[]).forEach(
    clearDocumentSearchTimer
  )
})
</script>

<style scoped lang="scss">
.inventory-page {
  display: flex;
  flex-direction: column;
  min-height: 0;
  overflow: hidden;
  background: transparent;
}

.inventory-tabs {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-height: 0;
  overflow: hidden;
}

.inventory-tabs :deep(> .el-tabs__header) {
  margin: 0;
  padding: 0 24px;
  background: transparent;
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
  overflow: hidden;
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
  flex: 0 0 118px;
  width: 118px;
}

.keyword-input {
  width: clamp(220px, 24vw, 340px);
}

.status-select {
  width: 112px;
}

.warning-select {
  width: 112px;
}

.stock-table {
  flex: 1;
  min-height: 0;
}

.stock-table :deep(.el-table__row) {
  cursor: pointer;
}

.stock-table :deep(.el-table__row.is-disabled-row > td:not(.stock-action-col)) {
  opacity: 0.56;
}

.stock-table :deep(.el-table__cell) {
  padding: 9px 0;
  font-size: 13px;
}

.stock-table :deep(th.el-table__cell) {
  height: 42px;
  color: var(--el-text-color-secondary);
  font-weight: 500;
}

.item-primary-cell {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.item-name-line {
  display: flex;
  gap: 6px;
  align-items: center;
  min-width: 0;
}

.item-name-btn {
  padding: 0;
  height: auto;
  min-width: 0;
  max-width: 100%;
  justify-content: flex-start;
  font-weight: 500;

  :deep(> span) {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}

.item-type-pill {
  flex-shrink: 0;
  padding: 1px 6px;
  font-size: 11px;
  line-height: 1.5;
  color: var(--el-text-color-secondary);
  background: var(--el-fill-color-light);
  border-radius: 4px;
}

.item-sub-line {
  display: flex;
  gap: 5px;
  align-items: center;
  min-width: 0;
  font-size: 11px;
  line-height: 1.4;
  color: var(--el-text-color-secondary);
}

.item-manufacturer {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.item-sub-sep {
  opacity: 0.6;
}

.dual-metric-cell {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 1px;
  font-variant-numeric: tabular-nums;
}

.metric-main {
  font-size: 13px;
  font-weight: 600;
  line-height: 1.35;
  color: var(--el-text-color-primary);
}

.metric-sub {
  font-size: 11px;
  line-height: 1.3;
  color: var(--el-text-color-secondary);
}

.metric-muted {
  color: var(--el-text-color-placeholder);
}

.metric-time {
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  color: var(--el-text-color-secondary);
}

.supplier-name {
  font-size: 13px;
  font-weight: 500;
  color: var(--el-text-color-primary);
}

.expiry-warning {
  color: var(--el-color-warning);
  font-weight: 500;
}

.expiry-danger {
  color: var(--el-color-danger);
  font-weight: 600;
}

.row-actions {
  display: inline-flex;
  gap: 10px;
  align-items: center;
  justify-content: center;
}

.doc-row-actions {
  display: flex;
  gap: 8px;
  align-items: center;
  justify-content: flex-start;
  padding-left: 4px;
}

.doc-row-actions .el-button {
  margin-left: 0;
  padding: 2px 0;
  font-size: 13px;
}

.doc-action-primary {
  font-weight: 500;
}

.doc-action-secondary {
  color: var(--el-text-color-regular);

  &:hover {
    color: var(--el-color-primary);
  }
}

.doc-action-divider {
  width: 1px;
  height: 12px;
  background: var(--el-border-color);
  flex-shrink: 0;
}

.doc-more-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  margin-left: auto;
  color: var(--el-text-color-secondary);
  cursor: pointer;
  background: transparent;
  border: 0;
  border-radius: 6px;
  transition:
    color 0.16s ease,
    background-color 0.16s ease;

  &:hover {
    color: var(--el-text-color-primary);
    background: var(--el-fill-color-light);
  }
}

:global(.doc-danger-item) {
  color: var(--el-color-danger) !important;
}

.disabled-summary-pill {
  display: inline-flex;
  gap: 3px;
  align-items: center;
  padding: 2px 8px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
  cursor: pointer;
  background: var(--el-fill-color-light);
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 999px;
  transition: border-color 0.16s ease, color 0.16s ease;

  &:hover,
  &.active {
    color: var(--el-color-primary);
    border-color: var(--el-color-primary-light-5);
  }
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

.purchase-arrow {
  margin-left: 8px;
}

.purchase-entry-label {
  display: flex;
  gap: 14px;
  align-items: center;
  justify-content: space-between;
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

@media (width <=700px) {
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
    overflow: visible;
  }

  .panel-header {
    flex-wrap: wrap;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
