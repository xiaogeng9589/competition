declare namespace Api {
  namespace Drug {
    // 药品分类
    interface CategoryItem {
      id: number
      clinic_id: number
      parent_id?: number
      name: string
      code: string
      description?: string
      sort: number
      status: number
      children?: CategoryItem[]
      created_at: string
      updated_at: string
    }

    interface CategoryList {
      list: CategoryItem[]
      total?: number
    }

    // 药品批次
    interface BatchItem {
      id: number
      clinic_id: number
      drug_id: number
      batch_no: string
      production_date?: string
      expiry_date: string
      quantity: number
      purchase_price: number
      sell_price: number
      supplier?: string
      manufacturer?: string
      status: number
      remaining_days?: number
      is_near_expiry?: boolean
      is_expired?: boolean
      drug?: any
      created_at: string
      updated_at: string
    }

    interface BatchList {
      list: BatchItem[]
      total: number
    }

    // 入库记录
    interface InStockItem {
      id: number
      clinic_id: number
      drug_id: number
      batch_id?: number
      in_no?: string
      quantity: number
      price: number
      batch_no: string
      expiry_date: string
      manufacturer?: string
      supplier?: string
      remark?: string
      in_time: string
      operator_id: number
      drug?: any
      batch?: BatchItem
      operator?: any
      created_at: string
    }

    interface InStockList {
      list: InStockItem[]
      total: number
    }

    // 出库记录
    interface OutStockItem {
      id: number
      clinic_id: number
      drug_id: number
      batch_id?: number
      out_no?: string
      batch_no?: string
      prescription_id?: number
      quantity: number
      price: number
      type: number
      remark?: string
      out_time: string
      operator_id: number
      recipient_id?: number
      drug?: any
      batch?: BatchItem
      operator?: any
      recipient?: any
      created_at: string
    }

    interface OutStockList {
      list: OutStockItem[]
      total: number
    }

    // 盘点记录
    interface StockCheckItem {
      id: number
      check_id: number
      drug_id: number
      system_stock: number
      actual_stock: number
      difference: number
      remark?: string
      drug?: any
    }

    interface StockCheck {
      id: number
      clinic_id: number
      check_date: string
      checker_id: number
      auditor_id?: number
      status: number
      items?: StockCheckItem[]
      checker?: any
      auditor?: any
      created_at: string
    }

    interface StockCheckList {
      list: StockCheck[]
      total: number
    }

    // 效期预警
    interface ExpiryAlert {
      id: number
      drug_name: string
      drug_code?: string
      batch_no: string
      quantity: number
      expiry_date: string
      remaining_days: number
      manufacturer?: string
      alert_level: 'warning' | 'danger'
    }

    // 库存预警
    interface StockAlert {
      type: 'low' | 'over'
      drug_id: number
      drug_name: string
      drug_code?: string
      category?: string
      current_stock: number
      min_stock?: number
      max_stock?: number
      difference: number
    }

    // 药品领用
    interface DrugApplyItem {
      id: number
      apply_id: number
      drug_id: number
      apply_quantity: number
      actual_quantity?: number
      purpose?: string
      drug?: any
      created_at?: string
      updated_at?: string
    }

    interface DrugApply {
      id: number
      clinic_id: number
      applicant_id: number
      title?: string
      remark?: string
      apply_time: string
      status: number
      auditor_id?: number
      audit_time?: string
      reject_reason?: string
      items?: DrugApplyItem[]
      applicant?: any
      auditor?: any
      created_at: string
      updated_at: string
    }

    interface DrugApplyList {
      list: DrugApply[]
      total: number
    }
  }
}
