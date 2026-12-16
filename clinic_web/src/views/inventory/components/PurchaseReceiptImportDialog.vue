<template>
  <ElDialog
    v-model="dialogVisible"
    :title="mode === 'photo' ? '拍单入库（AI 图片识别）' : 'Excel 导入采购单'"
    width="980px"
    align-center
    destroy-on-close
    class="receipt-import-dialog"
  >
    <ElScrollbar class="app-dialog-scroll" max-height="min(620px, calc(80dvh - 130px))">
      <!-- 拍单模式：AI 配置状态 + 图片上传 -->
      <template v-if="mode === 'photo'">
        <div class="ai-status-bar" :class="{ 'is-ready': visionStatus?.configured }">
          <div class="ai-status-info">
            <ArtSvgIcon :icon="visionStatus?.configured ? 'ri:sparkling-2-fill' : 'ri:settings-3-line'" />
            <span v-if="visionStatus?.configured">
              视觉识别 AI 已就绪：<strong>{{ visionStatus.model }}</strong>
            </span>
            <span v-else>
              未检测到 <code>VISION_AI_API_KEY</code>，请在后端 <code>.env</code> 填入任意 OpenAI 兼容视觉接口（如通义千问 Qwen-VL / 智谱 GLM-4V / 豆包视觉）
            </span>
          </div>
          <ElButton
            size="small"
            plain
            type="primary"
            :loading="parsing"
            @click="runDemoSample"
          >
            <ArtSvgIcon icon="ri:magic-line" class="mr-1" />
            体验示例随货同行单
          </ElButton>
        </div>

        <div class="photo-upload-row">
          <ElUpload
            drag
            :auto-upload="false"
            :show-file-list="false"
            accept="image/jpeg,image/png,image/webp"
            class="photo-uploader"
            :on-change="handlePhotoSelect"
          >
            <template v-if="photoPreviewUrl">
              <div class="photo-preview-box">
                <img :src="photoPreviewUrl" alt="采购单据预览" class="photo-preview-img" />
                <div class="photo-preview-mask">点击或拖拽更换单据图片</div>
              </div>
            </template>
            <template v-else>
              <ArtSvgIcon icon="ri:camera-lens-line" class="upload-icon" />
              <div class="upload-text">点击上传 / 拖拽采购随货同行单、送货单或发票照片</div>
              <div class="upload-hint">支持 JPG / PNG / WebP，单张不超过 10MB</div>
            </template>
          </ElUpload>

          <div class="photo-actions-col">
            <div class="photo-tips">
              <h4>识别说明</h4>
              <ul>
                <li>自动抽取供应商、药名、规格、厂家、批号、有效期、数量与进价</li>
                <li>自动与本院库存档案及市场药品标准库匹配</li>
                <li>识别结果可人工微调后再一键填入采购入库单</li>
              </ul>
            </div>
            <ElButton
              type="primary"
              :disabled="!selectedPhotoFile"
              :loading="parsing"
              @click="recognizeUploadedPhoto"
            >
              <ArtSvgIcon icon="ri:scan-2-line" class="mr-1" />
              开始 AI 识图解析
            </ElButton>
          </div>
        </div>
      </template>

      <!-- Excel 导入模式 -->
      <template v-else>
        <div class="excel-toolbar">
          <div class="excel-toolbar-text">
            支持导入 <code>.xlsx</code>、<code>.xls</code>、<code>.csv</code> 采购明细表，系统将自动匹配本院档案与市场药品库。
          </div>
          <ElButton type="primary" plain @click="downloadExcelTemplate">
            <ArtSvgIcon icon="ri:download-2-line" class="mr-1" />
            下载标准 Excel 模板
          </ElButton>
        </div>

        <ElUpload
          drag
          :auto-upload="false"
          :show-file-list="false"
          accept=".xlsx,.xls,.csv"
          class="excel-uploader"
          :on-change="handleExcelSelect"
        >
          <ArtSvgIcon icon="ri:file-excel-2-line" class="upload-icon" />
          <div class="upload-text">
            {{ excelFileName ? `已选择：${excelFileName}（点击可重新选择）` : '点击或拖拽上传采购单 Excel / CSV 文件' }}
          </div>
          <div class="upload-hint">标准表头：商品名称、规格、生产厂家、批准文号、批号、有效期、数量、单位、进价、供应商名称</div>
        </ElUpload>
      </template>

      <!-- 解析后的校对区 -->
      <section v-if="importResult" class="result-section" v-loading="parsing">
        <div class="result-header">
          <div class="result-meta">
            <span class="result-title">识别结果校对</span>
            <ElTag size="small" effect="light" type="success">
              本院已有 {{ statusCounts.clinic }}
            </ElTag>
            <ElTag size="small" effect="light" type="primary">
              市场库自动建档 {{ statusCounts.market }}
            </ElTag>
            <ElTag v-if="statusCounts.unmatched > 0" size="small" effect="light" type="warning">
              新档案自动建档 {{ statusCounts.unmatched }}
            </ElTag>
          </div>
          <div class="supplier-picker">
            <span class="supplier-label">
              供应商{{ importResult.supplier_name ? `（识别：${importResult.supplier_name}）` : '' }}
            </span>
            <ElSelect
              v-model="selectedSupplierId"
              filterable
              clearable
              placeholder="选择供应商"
              size="small"
              style="width: 220px"
            >
              <ElOption
                v-for="s in suppliers"
                :key="s.id"
                :label="s.supplier_name"
                :value="s.id"
              />
            </ElSelect>
          </div>
        </div>

        <ElTable :data="editableRows" border size="small" class="result-table">
          <ElTableColumn label="识别商品 / 匹配档案" min-width="230">
            <template #default="{ row }">
              <div class="match-cell">
                <div class="match-name-row">
                  <ElInput v-model="row.name" size="small" placeholder="商品名称" />
                  <ElTag
                    size="small"
                    effect="light"
                    :type="row.inventory_item_id ? 'success' : row.market_match ? 'primary' : 'warning'"
                  >
                    {{ row.inventory_item_id ? '本院已有' : row.market_match ? '市场库' : '新建档' }}
                  </ElTag>
                </div>
                <ElSelect
                  v-model="row.inventory_item_id"
                  filterable
                  clearable
                  size="small"
                  placeholder="留空则按市场库/新药品自动建档"
                  style="width: 100%"
                >
                  <ElOption
                    v-for="item in items"
                    :key="item.id"
                    :label="`${item.name}${item.specification ? ` · ${item.specification}` : ''}`"
                    :value="item.id"
                  />
                </ElSelect>
              </div>
            </template>
          </ElTableColumn>
          <ElTableColumn label="规格 / 厂家" min-width="150">
            <template #default="{ row }">
              <div class="spec-cell">
                <ElInput v-model="row.specification" size="small" placeholder="规格" />
                <ElInput v-model="row.manufacturer" size="small" placeholder="生产厂家" />
              </div>
            </template>
          </ElTableColumn>
          <ElTableColumn label="批号" width="120">
            <template #default="{ row }">
              <ElInput v-model="row.batch_no" size="small" placeholder="批号" />
            </template>
          </ElTableColumn>
          <ElTableColumn label="有效期" width="142">
            <template #default="{ row }">
              <ElDatePicker
                v-model="row.expiry_date"
                type="date"
                size="small"
                value-format="YYYY-MM-DD"
                placeholder="有效期"
                style="width: 100%"
              />
            </template>
          </ElTableColumn>
          <ElTableColumn label="数量" width="96">
            <template #default="{ row }">
              <ElInputNumber
                v-model="row.quantity"
                size="small"
                :min="1"
                :precision="0"
                controls-position="right"
                style="width: 100%"
              />
            </template>
          </ElTableColumn>
          <ElTableColumn label="进价(元)" width="106">
            <template #default="{ row }">
              <ElInputNumber
                v-model="row.unit_cost"
                size="small"
                :min="0"
                :precision="2"
                controls-position="right"
                style="width: 100%"
              />
            </template>
          </ElTableColumn>
          <ElTableColumn width="56" align="center">
            <template #default="{ $index }">
              <ElButton link type="danger" @click="removeRow($index)">删</ElButton>
            </template>
          </ElTableColumn>
        </ElTable>
      </section>
    </ElScrollbar>

    <template #footer>
      <ElButton @click="dialogVisible = false">取消</ElButton>
      <ElButton
        type="primary"
        :disabled="!editableRows.length"
        :loading="applying"
        @click="applyToPurchaseOrder"
      >
        确认并填入采购入库单（{{ editableRows.length }} 项）
      </ElButton>
    </template>
  </ElDialog>
</template>

<script setup lang="ts">
  import { computed, ref, watch } from 'vue'
  import { ElMessage } from 'element-plus'
  import type { UploadFile } from 'element-plus'
  import * as XLSX from 'xlsx'
  import {
    createClinicDrugItem,
    ensureMarketDrug,
    fetchReceiptVisionStatus,
    matchReceiptLines,
    recognizeReceiptPhoto
  } from '@/api/inventory'
  import type {
    InventoryItem,
    InventoryOperationLine,
    InventorySupplier,
    PurchasePrefillDraft,
    ReceiptImportMatchedItem,
    ReceiptImportResult,
    VisionAiStatus
  } from '../types'

  const props = defineProps<{
    visible: boolean
    mode: 'photo' | 'excel'
    items: InventoryItem[]
    suppliers: InventorySupplier[]
  }>()

  const emit = defineEmits<{
    'update:visible': [value: boolean]
    apply: [draft: PurchasePrefillDraft]
  }>()

  const dialogVisible = computed({
    get: () => props.visible,
    set: (value) => emit('update:visible', value)
  })

  const visionStatus = ref<VisionAiStatus | null>(null)
  const selectedPhotoFile = ref<File | null>(null)
  const photoPreviewUrl = ref('')
  const excelFileName = ref('')
  const parsing = ref(false)
  const applying = ref(false)
  const importResult = ref<ReceiptImportResult | null>(null)
  const editableRows = ref<ReceiptImportMatchedItem[]>([])
  const selectedSupplierId = ref<number | undefined>(undefined)

  const statusCounts = computed(() => {
    let clinic = 0
    let market = 0
    let unmatched = 0
    for (const row of editableRows.value) {
      if (row.inventory_item_id) clinic++
      else if (row.market_match) market++
      else unmatched++
    }
    return { clinic, market, unmatched }
  })

  const resetState = () => {
    if (photoPreviewUrl.value) {
      URL.revokeObjectURL(photoPreviewUrl.value)
      photoPreviewUrl.value = ''
    }
    selectedPhotoFile.value = null
    excelFileName.value = ''
    importResult.value = null
    editableRows.value = []
    selectedSupplierId.value = undefined
  }

  watch(
    () => props.visible,
    async (open) => {
      if (!open) return
      resetState()
      if (props.mode === 'photo') {
        try {
          visionStatus.value = await fetchReceiptVisionStatus()
        } catch {
          visionStatus.value = null
        }
      }
    }
  )

  const applyResult = (result: ReceiptImportResult) => {
    importResult.value = result
    editableRows.value = (result.items || []).map((item) => ({ ...item }))
    selectedSupplierId.value = result.matched_supplier?.id ?? props.suppliers[0]?.id
  }

  const handlePhotoSelect = (uploadFile: UploadFile) => {
    const raw = uploadFile.raw
    if (!raw) return
    if (raw.size > 10 * 1024 * 1024) {
      ElMessage.warning('单张图片不能超过 10MB')
      return
    }
    if (photoPreviewUrl.value) URL.revokeObjectURL(photoPreviewUrl.value)
    selectedPhotoFile.value = raw
    photoPreviewUrl.value = URL.createObjectURL(raw)
  }

  const recognizeUploadedPhoto = async () => {
    if (!selectedPhotoFile.value) return
    parsing.value = true
    try {
      const formData = new FormData()
      formData.append('image', selectedPhotoFile.value)
      const result = await recognizeReceiptPhoto(formData)
      applyResult(result)
      ElMessage.success(`识别完成，共提取 ${result.items.length} 条商品明细`)
    } catch (error) {
      ElMessage.error(error instanceof Error ? error.message : '图片识别失败，请检查 AI 配置或重试')
    } finally {
      parsing.value = false
    }
  }

  const runDemoSample = async () => {
    parsing.value = true
    try {
      const formData = new FormData()
      formData.append('demo_sample', '1')
      const result = await recognizeReceiptPhoto(formData)
      applyResult(result)
      ElMessage.success('已载入示例随货同行单识别结果')
    } catch (error) {
      ElMessage.error(error instanceof Error ? error.message : '示例单据载入失败')
    } finally {
      parsing.value = false
    }
  }

  const downloadExcelTemplate = () => {
    const templateRows = [
      {
        商品名称: '阿莫西林胶囊',
        规格: '0.25g*24粒',
        生产厂家: '珠海联邦制药股份有限公司',
        批准文号: '国药准字H44021351',
        批号: '20261201',
        有效期: '2028-11-30',
        数量: 20,
        单位: '盒',
        进价: 11.5,
        供应商名称: props.suppliers[0]?.supplier_name || '桂康医药有限公司'
      },
      {
        商品名称: '布洛芬缓释胶囊',
        规格: '0.3g*20粒',
        生产厂家: '中美天津史克制药有限公司',
        批准文号: '国药准字H10900089',
        批号: '20261202',
        有效期: '2028-12-31',
        数量: 15,
        单位: '盒',
        进价: 16.8,
        供应商名称: props.suppliers[0]?.supplier_name || '桂康医药有限公司'
      }
    ]
    const sheet = XLSX.utils.json_to_sheet(templateRows)
    const book = XLSX.utils.book_new()
    XLSX.utils.book_append_sheet(book, sheet, '采购入库明细')
    XLSX.writeFile(book, '桂诊云_采购入库导入模板.xlsx')
  }

  const pickCell = (row: Record<string, unknown>, keys: string[]) => {
    for (const key of keys) {
      const val = row[key]
      if (val !== undefined && val !== null && String(val).trim() !== '') {
        return String(val).trim()
      }
    }
    return ''
  }

  const handleExcelSelect = async (uploadFile: UploadFile) => {
    const raw = uploadFile.raw
    if (!raw) return
    excelFileName.value = raw.name
    parsing.value = true
    try {
      const buffer = await raw.arrayBuffer()
      const workbook = XLSX.read(buffer, { type: 'array' })
      const firstSheet = workbook.Sheets[workbook.SheetNames[0]]
      const jsonRows = XLSX.utils.sheet_to_json<Record<string, unknown>>(firstSheet, { defval: '' })
      if (!jsonRows.length) {
        ElMessage.warning('表格中没有检测到数据行')
        return
      }

      let detectedSupplier = ''
      const parsedItems = jsonRows
        .map((r) => {
          if (!detectedSupplier) {
            detectedSupplier = pickCell(r, ['供应商名称', '供应商', 'supplier_name', 'supplier'])
          }
          const name = pickCell(r, ['商品名称', '药品名称', '通用名', '名称', 'name'])
          if (!name) return null
          return {
            name,
            specification: pickCell(r, ['规格', '规格型号', 'specification', 'spec']),
            manufacturer: pickCell(r, ['生产厂家', '厂家', '产地', 'manufacturer']),
            approval_number: pickCell(r, ['批准文号', '国药准字', 'approval_number']),
            batch_no: pickCell(r, ['批号', '生产批号', 'batch_no']),
            expiry_date: pickCell(r, ['有效期', '有效期至', 'expiry_date']),
            quantity: Number(pickCell(r, ['数量', '入库数量', 'quantity']) || 1) || 1,
            unit: pickCell(r, ['单位', '包装单位', 'unit']) || '盒',
            unit_cost: Number(pickCell(r, ['进价', '采购单价', '单价', 'unit_cost']) || 0) || 0
          }
        })
        .filter((item): item is NonNullable<typeof item> => Boolean(item))

      if (!parsedItems.length) {
        ElMessage.warning('未识别到有效商品列，请下载标准模板对照表头名称')
        return
      }

      const result = await matchReceiptLines({
        supplier_name: detectedSupplier || undefined,
        items: parsedItems
      })
      applyResult(result)
      ElMessage.success(`解析完成，共匹配 ${result.items.length} 条商品明细`)
    } catch (error) {
      ElMessage.error(error instanceof Error ? error.message : 'Excel 解析失败，请检查文件格式')
    } finally {
      parsing.value = false
    }
  }

  const removeRow = (index: number) => {
    editableRows.value.splice(index, 1)
  }

  const applyToPurchaseOrder = async () => {
    const validRows = editableRows.value.filter((row) => row.name.trim())
    if (!validRows.length) return ElMessage.warning('请至少保留一条有效明细')
    applying.value = true
    try {
      const createdItems: InventoryItem[] = []
      const lines: InventoryOperationLine[] = []

      for (const row of validRows) {
        let inventoryItemId = row.inventory_item_id || undefined

        if (!inventoryItemId && row.market_match) {
          const ensured = await ensureMarketDrug({
            catalog_key: row.market_match.catalog_key || undefined,
            medicine_id: row.market_match.medicine_id,
            approval_number: row.market_match.approval_number || undefined,
            generic_name: row.market_match.generic_name || row.name
          })
          inventoryItemId = ensured.inventory_item.id
          createdItems.push(ensured.inventory_item)
        } else if (!inventoryItemId) {
          const created = await createClinicDrugItem({
            name: row.name.trim(),
            generic_name: row.name.trim(),
            type: '西药',
            specification: row.specification.trim() || undefined,
            manufacturer: row.manufacturer.trim() || undefined,
            minimum_unit: row.unit.trim() || '盒',
            reference_cost: Number(row.unit_cost || 0),
            retail_price: Number((Number(row.unit_cost || 0) * 1.25).toFixed(2)),
            warning_quantity: 10
          })
          inventoryItemId = created.id
          createdItems.push(created)
        }

        const qty = Math.max(1, Number(row.quantity || 1))
        lines.push({
          inventoryItemId,
          batchNo: row.batch_no.trim() || `${new Date().toISOString().slice(0, 7).replace('-', '')}01`,
          expiryDate: row.expiry_date || '',
          quantity: qty,
          qualifiedQuantity: qty,
          pendingQuantity: 0,
          unqualifiedQuantity: 0,
          actualQuantity: 0,
          unitCost: Math.max(0, Number(row.unit_cost || 0))
        })
      }

      const sourceLabel =
        importResult.value?.source === 'excel'
          ? 'Excel导入'
          : importResult.value?.source === 'demo'
            ? '拍单入库（示例）'
            : '拍单AI识别'

      emit('apply', {
        supplierId: selectedSupplierId.value,
        remark: [sourceLabel, importResult.value?.invoice_no ? `单号:${importResult.value.invoice_no}` : '']
          .filter(Boolean)
          .join(' · '),
        extraItems: createdItems,
        lines
      })
      dialogVisible.value = false
    } catch (error) {
      ElMessage.error(error instanceof Error ? error.message : '自动建档并回填采购单失败')
    } finally {
      applying.value = false
    }
  }
</script>

<style scoped lang="scss">
  .ai-status-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    margin-bottom: 12px;
    font-size: 12px;
    color: var(--el-text-color-regular);
    background: color-mix(in srgb, var(--el-color-warning) 10%, transparent);
    border: 1px solid color-mix(in srgb, var(--el-color-warning) 30%, transparent);
    border-radius: calc(var(--custom-radius) / 2 + 2px);

    &.is-ready {
      background: color-mix(in srgb, var(--el-color-success) 10%, transparent);
      border-color: color-mix(in srgb, var(--el-color-success) 30%, transparent);
    }
  }

  .ai-status-info {
    display: flex;
    flex: 1;
    gap: 8px;
    align-items: center;
    min-width: 0;
  }

  .photo-upload-row {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(240px, 1fr);
    gap: 14px;
    align-items: stretch;
  }

  .photo-uploader,
  .excel-uploader {
    width: 100%;

    :deep(.el-upload) {
      width: 100%;
    }

    :deep(.el-upload-dragger) {
      display: flex;
      flex-direction: column;
      gap: 6px;
      align-items: center;
      justify-content: center;
      width: 100%;
      min-height: 176px;
      padding: 16px;
    }
  }

  .photo-preview-box {
    position: relative;
    width: 100%;
    max-height: 180px;
    overflow: hidden;
    border-radius: 6px;
  }

  .photo-preview-img {
    display: block;
    width: 100%;
    max-height: 180px;
    object-fit: contain;
  }

  .photo-preview-mask {
    position: absolute;
    inset-inline: 0;
    bottom: 0;
    padding: 4px 8px;
    font-size: 12px;
    color: #fff;
    text-align: center;
    background: rgb(0 0 0 / 52%);
  }

  .photo-actions-col {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 12px;
    padding: 14px;
    background: color-mix(in srgb, var(--el-fill-color-light) 65%, transparent);
    border: 1px solid var(--el-border-color-lighter);
    border-radius: calc(var(--custom-radius) / 2 + 2px);
  }

  .photo-tips h4 {
    margin: 0 0 8px;
    font-size: 13px;
    font-weight: 600;
  }

  .photo-tips ul {
    padding-left: 16px;
    margin: 0;
    font-size: 12px;
    line-height: 1.75;
    color: var(--el-text-color-secondary);
  }

  .upload-icon {
    font-size: 32px;
    color: var(--el-color-primary);
  }

  .upload-text {
    font-size: 13px;
    font-weight: 500;
    color: var(--el-text-color-primary);
  }

  .upload-hint {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .excel-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .result-section {
    margin-top: 16px;
  }

  .result-header {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
  }

  .result-meta,
  .supplier-picker {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
  }

  .result-title {
    font-size: 14px;
    font-weight: 600;
  }

  .supplier-label {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .match-cell,
  .spec-cell {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  .match-name-row {
    display: flex;
    gap: 6px;
    align-items: center;
  }

  @media (width <= 760px) {
    .photo-upload-row {
      grid-template-columns: 1fr;
    }
  }
</style>
