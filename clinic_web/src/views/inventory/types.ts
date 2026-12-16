export type InventoryOperation =
  | 'purchase'
  | 'outbound'
  | 'damage'
  | 'check'
  | 'trace'
  | 'supplier'
  | 'settlement'

export type InventoryDocumentType = 'receipt' | 'issue' | 'damage' | 'count'
export type InventoryDocumentStatus =
  | 'draft'
  | 'inspected'
  | 'submitted'
  | 'approved'
  | 'rejected'
  | 'completed'
  | 'cancelled'

export interface PageResult<T> {
  list: T[]
  page: number
  size: number
  total: number
}

export interface InventoryDashboard {
  metrics: {
    available_quantity: number
    reserved_quantity: number
    frozen_quantity: number
    inventory_value: number
    low_stock_count: number
    expiry_alert_count: number
  }
  pending: Record<InventoryDocumentType, number>
  recent_documents: Array<
    Pick<
      InventoryDocument,
      'id' | 'document_no' | 'document_type' | 'status' | 'total_amount' | 'created_at'
    >
  >
  recent_movements: InventoryMovement[]
}

export interface InventoryItem {
  id: number
  item_code: string
  item_type: 'drug' | 'consumable'
  name: string
  generic_name: string | null
  specification: string | null
  manufacturer: string | null
  minimum_unit: string
  warning_quantity: string | number
  reference_cost: string | number
  is_special: boolean | number
  trace_required: boolean | number
  enabled: boolean | number
  drug_id?: number | null
  units?: Array<{
    unit_name: string
    conversion_to_minimum: string | number
    is_base: boolean | number
  }>
}

export interface InventoryItemDetail {
  item: InventoryItem
  drug: Record<string, string | number | boolean | null> | null
  medicine: Record<string, unknown> | null
}

export interface InventoryDetailInput {
  name?: string
  generic_name?: string | null
  specification?: string | null
  manufacturer?: string | null
  enabled?: boolean
  warning_quantity?: number
  type?: string
  unit?: string
  min_pack_qty?: number
  min_pack_unit?: string | null
  sell_price?: number
  allow_split_sale?: boolean
  split_price?: number | null
  medicare_code?: string | null
  storage_condition?: string | null
  usage?: string | null
  dosage?: string | null
  dosage_unit?: string | null
  frequency?: string | null
  default_days?: number | null
  remark?: string | null
}

export interface MarketDrugMatch {
  catalog_key: string
  medicine_id: number | null
  generic_name: string
  trade_name: string
  display_name: string
  approval_number: string
  barcode: string
  type: string
  category_name: string
  dosage_form: string
  spec: string
  manufacturer: string
  pack_unit: string
  min_pack_qty: number
  min_pack_unit: string
  prescription_type: string
  medicare_type: string | null
  storage_condition: string
  reference_purchase_price: number
  reference_sell_price: number
  default_usage: string
  default_dosage: string
  default_dosage_unit: string
  default_frequency: string
  default_days: number
  default_remark: string
  existing_drug_id: number | null
  existing_inventory_item_id: number | null
  current_stock: number | null
  source: 'clinic' | 'archive' | 'market'
}

export interface MarketDrugEnsureResult {
  created: boolean
  inventory_item: InventoryItem
  drug: Record<string, any>
  medicine: Record<string, any>
  suggested_unit_cost: number
  suggested_batch_no: string
  suggested_expiry_date: string
}

export interface InventoryStock {
  id: number
  drug_id: number | null
  enabled: boolean | number
  type_label: string
  item_code: string
  name: string
  item_type: 'drug' | 'consumable'
  specification: string | null
  minimum_unit: string
  manufacturer: string | null
  warning_quantity: string | number
  available_qty: string | number
  reserved_qty: string | number
  frozen_qty: string | number
  total_qty: string | number
  saleable_qty: string | number
  reference_cost: string | number
  latest_purchase_price: string | number | null
  retail_price: string | number | null
  split_price: string | number | null
  retail_unit: string | null
  stock_value: string | number
  batch_count: number
  nearest_expiry_date: string | null
  daily_consumption: string | number
  turnover_days: string | number | null
}

export interface InventoryStockPage extends PageResult<InventoryStock> {
  summary: {
    item_count: number
    disabled_count?: number
    stock_value: number
    retail_value: number
  }
  manufacturers: string[]
}

export interface InventoryBatchStock {
  batch_id: number
  inventory_item_id: number
  item_name: string
  item_code: string
  minimum_unit: string
  batch_no: string
  expiry_date: string | null
  available_qty: string | number
  reserved_qty: string | number
  frozen_qty: string | number
}

export interface InventoryAlert {
  alert_type: 'low_stock' | 'expiry'
  level: 'critical' | 'warning'
  item_id: number
  item_name: string
  message: string
  quantity: number
  date: string | null
}

export interface InventoryMovement {
  id: number
  movement_type: string
  quantity_delta: string | number
  frozen_delta: string | number
  reserved_delta: string | number
  occurred_at: string
  item_name: string
  minimum_unit: string
  batch_no: string
  document_no?: string | null
}

export interface InventoryDocumentItem {
  id: number
  inventory_item_id: number
  batch_id: number | null
  batch_no: string | null
  requested_qty: string | number
  qualified_qty: string | number
  pending_qty: string | number
  unqualified_qty: string | number
  actual_qty: string | number | null
  system_qty: string | number | null
  unit_cost: string | number
  line_amount: string | number
  snapshot: { item_code: string; name: string; specification: string | null; minimum_unit: string }
}

export interface InventoryDocument {
  id: number
  document_no: string
  document_type: InventoryDocumentType
  status: InventoryDocumentStatus
  supplier_id: number | null
  department_name: string | null
  total_amount: string | number
  approval_required: boolean | number
  created_by: number
  approved_by: number | null
  completed_at: string | null
  created_at: string
  remark: string | null
  items: InventoryDocumentItem[]
}

export interface InventoryDocumentLineInput {
  inventory_item_id: number
  quantity: number
  batch_id?: number
  batch_no?: string
  expiry_date?: string
  production_date?: string
  qualified_qty?: number
  pending_qty?: number
  unqualified_qty?: number
  actual_qty?: number
  unit_cost?: number
  tax_rate?: number
}

export interface InventoryDocumentInput {
  idempotency_key: string
  supplier_id?: number
  department_name?: string
  signed_at?: string
  remark?: string
  items: InventoryDocumentLineInput[]
}

export interface InventorySupplier {
  id: number
  supplier_code: string
  supplier_name: string
  uscc: string | null
  license_no: string | null
  license_valid_to: string | null
  contact_name: string | null
  contact_phone: string | null
  status: number
  qualification_valid_to: string | null
  qualification_count: number
}

export interface InventorySettlement {
  id: number
  supplier_id: number
  supplier_name: string
  settlement_no: string
  purchase_amount: string | number
  invoice_no: string | null
  status: number
  pay_status: 'unpaid' | 'paid' | null
  pay_time: string | null
  created_at: string
}

export interface TraceJob {
  id: number
  transaction_code: string
  biz_no: string | null
  request_id: string
  status: 'pending' | 'processing' | 'success' | 'failed' | 'timeout'
  retry_count: number
  created_at: string
}

export interface InventoryOperationLine {
  inventoryItemId?: number
  batchId?: number
  batchNo: string
  expiryDate: string
  quantity: number
  qualifiedQuantity: number
  pendingQuantity: number
  unqualifiedQuantity: number
  actualQuantity: number
  unitCost: number
}

export interface InventoryOperationPayload {
  operation: Extract<InventoryOperation, 'purchase' | 'outbound' | 'damage' | 'check'>
  status: 'draft' | 'submitted'
  supplierId?: number
  departmentName: string
  remark: string
  lines: InventoryOperationLine[]
}

export interface VisionAiStatus {
  configured: boolean
  base_url: string
  model: string
}

export interface ReceiptImportMarketMatch {
  catalog_key: string | null
  medicine_id: number | null
  display_name: string
  generic_name: string
  spec: string
  manufacturer: string
  approval_number: string
  reference_purchase_price: number
}

export interface ReceiptImportMatchedItem {
  row_index: number
  name: string
  specification: string
  manufacturer: string
  approval_number: string
  batch_no: string
  expiry_date: string
  quantity: number
  unit: string
  unit_cost: number
  match_status: 'clinic' | 'market' | 'unmatched'
  inventory_item_id: number | null
  matched_item_name: string | null
  matched_item_unit: string | null
  market_match: ReceiptImportMarketMatch | null
}

export interface ReceiptImportResult {
  source: 'vision_ai' | 'excel' | 'demo'
  model?: string | null
  supplier_name: string
  matched_supplier: { id: number; supplier_name: string } | null
  invoice_no: string
  receipt_date: string
  summary: {
    total: number
    clinic: number
    market: number
    unmatched: number
  }
  items: ReceiptImportMatchedItem[]
}

export interface PurchasePrefillDraft {
  supplierId?: number
  remark?: string
  extraItems?: InventoryItem[]
  lines: InventoryOperationLine[]
}
