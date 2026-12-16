import request from '@/utils/http'
import type {
  InventoryAlert,
  InventoryBatchStock,
  InventoryDashboard,
  InventoryDocument,
  InventoryDocumentInput,
  InventoryDocumentType,
  InventoryItem,
  InventoryItemDetail,
  InventoryDetailInput,
  InventoryMovement,
  InventorySettlement,
  InventoryStockPage,
  InventorySupplier,
  MarketDrugEnsureResult,
  MarketDrugMatch,
  PageResult,
  ReceiptImportResult,
  TraceJob,
  VisionAiStatus
} from '@/views/inventory/types'

type PageQuery = { page?: number; size?: number; keyword?: string; status?: string | number }

const documentResource: Record<InventoryDocumentType, string> = {
  receipt: 'receipts',
  issue: 'issues',
  damage: 'damages',
  count: 'counts'
}

export const fetchInventoryDashboard = () =>
  request.get<InventoryDashboard>({ url: '/api/inventory/dashboard' })

export const searchMarketDrugs = (params?: { keyword?: string; limit?: number }) =>
  request.get<MarketDrugMatch[]>({ url: '/api/inventory/market-drugs/search', params })

export const ensureMarketDrug = (data: {
  catalog_key?: string
  medicine_id?: number | null
  approval_number?: string
  generic_name?: string
}) => request.post<MarketDrugEnsureResult>({ url: '/api/inventory/market-drugs/ensure', data })

export const fetchInventoryItems = (params?: PageQuery & { item_type?: string }) =>
  request.get<PageResult<InventoryItem>>({ url: '/api/inventory/items', params })

export const fetchInventoryItemDetail = (id: number) =>
  request.get<InventoryItemDetail>({ url: `/api/inventory/items/${id}/detail` })

export const updateInventoryItemDetail = (id: number, data: InventoryDetailInput) =>
  request.put<InventoryItemDetail>({ url: `/api/inventory/items/${id}/detail`, data })

export const createInventoryItem = (data: {
  item_type: 'consumable'
  item_code: string
  name: string
  specification?: string
  manufacturer?: string
  minimum_unit: string
  warning_quantity?: number
  reference_cost?: number
  trace_required?: boolean
  units?: Array<{ unit_name: string; conversion_to_minimum: number }>
}) => request.post<InventoryItem>({ url: '/api/inventory/items', data })

export const createClinicDrugItem = (data: {
  item_code?: string
  name: string
  generic_name?: string
  type?: string
  specification?: string
  manufacturer?: string
  minimum_unit: string
  reference_cost?: number
  retail_price?: number
  warning_quantity?: number
  storage_condition?: string
  usage?: string
  dosage?: string
  dosage_unit?: string
  frequency?: string
  default_days?: number
  units?: Array<{ unit_name: string; conversion_to_minimum: number }>
}) => request.post<InventoryItem>({ url: '/api/inventory/drugs', data })

export const fetchReceiptVisionStatus = () =>
  request.get<VisionAiStatus>({ url: '/api/inventory/receipts/vision-status' })

export const recognizeReceiptPhoto = (formData: FormData) =>
  request.post<ReceiptImportResult>({
    url: '/api/inventory/receipts/recognize-photo',
    data: formData,
    headers: { 'Content-Type': 'multipart/form-data' },
    timeout: 120000
  })

export const matchReceiptLines = (data: {
  supplier_name?: string
  invoice_no?: string
  receipt_date?: string
  items: Array<{
    name: string
    specification?: string
    manufacturer?: string
    approval_number?: string
    batch_no?: string
    expiry_date?: string
    quantity?: number
    unit?: string
    unit_cost?: number
  }>
}) => request.post<ReceiptImportResult>({ url: '/api/inventory/receipts/match-lines', data })

export const fetchInventoryStocks = (
  params?: PageQuery & {
    item_type?: string
    drug_type?: string
    manufacturer?: string
    movement_type?: string
    warning?: string
  }
) => request.get<InventoryStockPage>({ url: '/api/inventory/stocks', params })

export const fetchInventoryBatchStocks = (params?: PageQuery & { item_id?: number }) =>
  request.get<PageResult<InventoryBatchStock>>({ url: '/api/inventory/stocks/batches', params })

export const fetchInventoryAlerts = (params?: PageQuery & { expiry_days?: number }) =>
  request.get<PageResult<InventoryAlert>>({ url: '/api/inventory/alerts', params })

export const fetchInventoryMovements = (
  params?: PageQuery & { movement_type?: string; item_id?: number }
) => request.get<PageResult<InventoryMovement>>({ url: '/api/inventory/movements', params })

export const fetchInventoryDocuments = (type: InventoryDocumentType, params?: PageQuery) =>
  request.get<PageResult<InventoryDocument>>({
    url: `/api/inventory/${documentResource[type]}`,
    params
  })

export const createInventoryDocument = (
  type: InventoryDocumentType,
  data: InventoryDocumentInput
) =>
  request.post<InventoryDocument>({
    url: `/api/inventory/${documentResource[type]}`,
    data,
    headers: { 'Idempotency-Key': data.idempotency_key }
  })

export const inspectInventoryReceipt = (
  id: number,
  items: Array<{ id: number; qualified_qty: number; pending_qty: number; unqualified_qty: number }>
) =>
  request.post<InventoryDocument>({ url: `/api/inventory/receipts/${id}/inspect`, data: { items } })

export const runInventoryDocumentAction = (
  type: InventoryDocumentType,
  id: number,
  action: 'complete' | 'submit' | 'approve' | 'reject' | 'cancel',
  data?: { remark?: string }
) =>
  request.post<InventoryDocument>({
    url: `/api/inventory/${documentResource[type]}/${id}/${action}`,
    data
  })

export const fetchInventorySuppliers = (params?: PageQuery) =>
  request.get<PageResult<InventorySupplier>>({ url: '/api/inventory/suppliers', params })

export const createInventorySupplier = (data: {
  idempotency_key: string
  supplier_name: string
  supplier_code?: string
  uscc?: string
  license_no?: string
  license_valid_to?: string
  contact_name?: string
  contact_phone?: string
}) =>
  request.post<InventorySupplier>({
    url: '/api/inventory/suppliers',
    data,
    headers: { 'Idempotency-Key': data.idempotency_key }
  })

export const fetchInventorySettlements = (params?: PageQuery) =>
  request.get<PageResult<InventorySettlement>>({ url: '/api/inventory/settlements', params })

export const createInventorySettlement = (data: {
  idempotency_key: string
  supplier_id: number
  receipt_document_ids: number[]
  invoice_no?: string
  invoice_amount?: number
}) =>
  request.post<InventorySettlement>({
    url: '/api/inventory/settlements',
    data,
    headers: { 'Idempotency-Key': data.idempotency_key }
  })

export const runSettlementAction = (
  id: number,
  action: 'submit' | 'approve' | 'reject' | 'pay',
  data?: { remark?: string; pay_method?: string }
) => request.post<InventorySettlement>({ url: `/api/inventory/settlements/${id}/${action}`, data })

export const fetchTraceJobs = (params?: PageQuery) =>
  request.get<PageResult<TraceJob>>({ url: '/api/inventory/trace', params })

export const createTraceJob = (data: {
  idempotency_key: string
  transaction_code: string
  biz_no?: string
  payload: Record<string, unknown>
}) =>
  request.post<TraceJob>({
    url: '/api/inventory/trace',
    data,
    headers: { 'Idempotency-Key': data.idempotency_key }
  })

export const retryTraceJob = (id: number) =>
  request.post<TraceJob>({ url: `/api/inventory/trace/jobs/${id}/retry` })
