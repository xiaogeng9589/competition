/**
 * API 接口类型定义模块
 *
 * 提供所有后端接口的类型定义
 *
 * ## 主要功能
 *
 * - 通用类型（分页参数、响应结构等）
 * - 认证类型（登录、用户信息等）
 * - 系统管理类型（用户、角色等）
 * - 全局命名空间声明
 *
 * ## 使用场景
 *
 * - API 请求参数类型约束
 * - API 响应数据类型定义
 * - 接口文档类型同步
 *
 * ## 注意事项
 *
 * - 在 .vue 文件使用需要在 eslint.config.mjs 中配置 globals: { Api: 'readonly' }
 * - 使用全局命名空间，无需导入即可使用
 *
 * ## 使用方式
 *
 * ```typescript
 * const params: Api.Auth.LoginParams = { username: 'admin', password: '123456' }
 * const response: Api.Auth.UserInfo = await fetchUserInfo()
 * ```
 *
 * @module types/api/api
 * @author Art Design Pro Team
 */

declare namespace Api {
  /** 通用类型 */
  namespace Common {
    /** 分页参数 */
    interface PaginationParams {
      /** 当前页码 */
      page: number
      /** 每页条数 */
      size: number
      /** 总条数 */
      total: number
    }

    /** 通用搜索参数 */
    type CommonSearchParams = Pick<PaginationParams, 'page' | 'size'>

    /** 分页响应基础结构 */
    interface PaginatedResponse<T = any> {
      /** 数据记录列表 */
      list: T[]
      /** 当前页码 */
      page: number
      /** 每页条数 */
      size: number
      /** 总条数 */
      total: number
    }

    /** 启用状态 */
    type EnableStatus = '1' | '2'
  }

  /** 认证类型 */
  namespace User {
    type WorkspaceType = 'platform' | 'organization' | 'clinic'

    interface WorkspaceItem {
      type: WorkspaceType
      id: number
      name: string
      organization_id: number | null
      clinic_id: number | null
      role_code: string
      role_name: string
      is_primary: boolean
      access_mode: 'read_write' | 'read_only'
      lock_reason: string | null
    }

    /** 登录参数 */
    interface LoginParams {
      username: string
      password: string
    }

    interface RegisterParams {
      username: string
      password: string
      real_name: string
      phone: string
      clinic_name: string
      clinic_phone: string
      clinic_address: string
    }

    /** 登录响应 */
    interface LoginResponse {
      token: string
      refreshToken: string
    }

    /** 用户信息 */
    interface UserInfo {
      current_workspace: {
        type: WorkspaceType
        id: number
        name: string
        organization_id: number | null
        clinic_id: number | null
        access_mode: 'read_write' | 'read_only'
        lock_reason: string | null
      }
      workspaces: WorkspaceItem[]
      workspace_role: { id: number | null; code: string; name: string }
      home_path: string
      edition: {
        code: 'SOLO' | 'MULTI_CLINIC'
        name: string
        configured_code: 'SOLO' | 'MULTI_CLINIC'
        configured_name: string
        max_clinics: number
        starts_at: string | null
        expires_at: string | null
        status: 'active' | 'trial' | 'scheduled' | 'paused' | 'expired'
      } | null
      enabled_features: string[]
      /** 权限按钮列表 */
      buttons: string[]
      /** 角色列表 */
      roles: string[]
      /** 权限码列表（菜单+按钮权限） */
      permissions: string[]
      /** 用户ID */
      id: number
      /** 用户名 */
      username: string
      /** 真实姓名 */
      real_name?: string
      /** 手机号 */
      phone?: string
      /** 头像地址（可选） */
      avatar?: string
      gender?: number
      status?: number
      created_at?: string
      last_login_time?: string
      departments?: Array<{
        id: number
        name: string
        description?: string
        is_primary: boolean
        leader_name?: string
      }>
      /** 是否超级管理员 */
      is_super_admin?: boolean
      /** 是否诊所管理员 */
      is_clinic_admin?: boolean
      /** 诊所ID */
      clinic_id?: number
      /** 诊所信息 */
      clinic?: {
        id: number
        name: string
        clinic_code?: string
        address?: string
        phone?: string
        hours?: string
        scope?: string
      }
      /** 可切换诊所列表 */
      clinics?: Array<{
        id: number
        name: string
      }>
      /** 可切换诊所列表（兼容后端命名） */
      clinic_list?: Array<{
        id: number
        name: string
      }>
      /** 可用诊所列表（兼容后端命名） */
      available_clinics?: Array<{
        id: number
        name: string
      }>
      /** 角色ID */
      role_id?: number
      /** 角色信息 */
      role?: {
        id: number
        name: string
        code: string
      }
      /** 科室信息 */
      department?: {
        id: number
        name: string
      }
    }
  }

  /** 诊所管理类型 */
  namespace Clinic {
    /** 诊所列表 */
    type ClinicList = Api.Common.PaginatedResponse<ClinicItem>

    /** 诊所列表项 */
    interface ClinicItem {
      /** 诊所ID */
      id: number
      /** 诊所名称 */
      name: string
      /** 地址 */
      address: string
      /** 联系电话 */
      phone: string
      /** 营业执照 */
      license?: string
      /** 经营范围 */
      scope?: string
      /** 负责人ID */
      principal_id?: number
      /** 负责人信息 */
      principal?: {
        id: number
        username: string
        real_name: string
      }
      /** 营业时间 */
      hours?: string
      /** 状态：1-启用，0-禁用 */
      status: number
      /** 状态文本 */
      status_text?: string
      /** 创建时间 */
      created_at: string
      /** 更新时间 */
      updated_at: string
    }

    /** 诊所搜索参数 */
    type ClinicSearchParams = Partial<
      Pick<ClinicItem, 'name' | 'status'> & Api.Common.CommonSearchParams
    >

    /** 科室列表 */
    type DepartmentList = Api.Common.PaginatedResponse<DepartmentItem>

    /** 科室列表项 */
    interface DepartmentItem {
      /** 科室ID */
      id: number
      /** 科室名称 */
      name: string
      /** 所属诊所ID */
      clinic_id: number
      /** 所属诊所信息 */
      clinic?: ClinicItem
      /** 描述 */
      description?: string
      /** 排序 */
      sort?: number
      /** 创建时间 */
      created_at: string
      /** 更新时间 */
      updated_at: string
    }

    /** 科室搜索参数 */
    type DepartmentSearchParams = Partial<
      Pick<DepartmentItem, 'name' | 'clinic_id'> & Api.Common.CommonSearchParams
    >
  }

  /** 患者管理类型 */
  namespace Patient {
    /** 患者列表 */
    type PatientList = Api.Common.PaginatedResponse<PatientItem>

    /** 患者列表项 */
    interface PatientItem {
      /** 患者ID */
      id: number
      /** 患者姓名 */
      name: string
      /** 性别 */
      gender?: string
      /** 年龄 */
      age?: number
      /** 联系电话 */
      phone?: string
      /** 身份证号 */
      id_card?: string
      /** 地址 */
      address?: string
      /** 创建时间 */
      created_at: string
      /** 更新时间 */
      updated_at: string
    }

    /** 患者搜索参数 */
    type PatientSearchParams = Partial<
      Pick<PatientItem, 'name' | 'phone' | 'id_card'> & Api.Common.CommonSearchParams
    >
  }

  /** 药品管理类型 */
  namespace Drug {
    /** 药品列表 */
    type DrugList = Api.Common.PaginatedResponse<DrugItem>

    /** 药品列表项 */
    interface DrugItem {
      /** 药品ID */
      id: number
      /** 药品名称 */
      name: string
      /** 规格 */
      spec?: string
      unit?: string
      category?: { name: string }
      /** 生产厂家 */
      manufacturer?: string
      /** 批号 */
      batch_no?: string
      /** 有效期 */
      expiry_date?: string
      /** 进价 */
      purchase_price?: number
      /** 售价 */
      sell_price?: number
      /** 库存 */
      stock?: number
      /** 药品类型 */
      type?: string
      /** 预警库存 */
      warning_stock?: number
      /** 状态 */
      status?: number
      /** 创建时间 */
      created_at: string
      /** 更新时间 */
      updated_at: string
    }

    /** 药品领用列表 */
    type DrugApplyList = Api.Common.PaginatedResponse<DrugApplyItem>

    /** 药品领用列表项 */
    interface DrugApplyItem {
      /** 领用ID */
      id: number
      /** 药品ID */
      drug_id: number
      /** 药品信息 */
      drug?: DrugItem
      /** 申请数量 */
      quantity: number
      /** 申请人ID */
      applicant_id: number
      /** 申请人信息 */
      applicant?: Api.SystemManage.UserListItem
      /** 状态：1-待审核，2-已通过，3-已拒绝，4-已取消 */
      status: number
      /** 备注 */
      remark?: string
      /** 创建时间 */
      created_at: string
      /** 更新时间 */
      updated_at: string
    }

    /** 药品领用搜索参数 */
    type DrugApplySearchParams = Partial<
      Pick<DrugApplyItem, 'status'> & Api.Common.CommonSearchParams
    >
  }

  /** 财务管理类型 */
  namespace Finance {
    /** 费用列表 */
    type FeeList = Api.Common.PaginatedResponse<FeeItem>

    /** 费用列表项 */
    interface FeeItem {
      /** 费用ID */
      id: number
      /** 患者ID */
      patient_id: number
      /** 患者信息 */
      patient?: Api.Patient.PatientItem
      /** 就诊记录ID */
      visit_id?: number
      /** 费用类型 */
      type: string
      /** 关联业务ID */
      relate_id?: number
      /** 金额 */
      amount: number
      /** 减免金额 */
      discount: number
      /** 实付金额 */
      actual_amount: number
      /** 减免原因 */
      discount_reason?: string
      /** 付款状态：1-待付款 2-已付款 3-欠费 */
      status: number
      /** 付款时间 */
      paid_at?: string
      /** 创建时间 */
      created_at: string
      /** 更新时间 */
      updated_at: string
    }

    /** 费用搜索参数 */
    type FeeSearchParams = Partial<
      Pick<FeeItem, 'patient_id' | 'type'> & Api.Common.CommonSearchParams
    >
  }

  /** 系统管理类型 */
  namespace SystemManage {
    /** 用户列表 */
    type UserList = Api.Common.PaginatedResponse<UserListItem>

    /** 用户列表项 */
    interface UserListItem {
      /** 用户ID，唯一标识符 */
      id: number
      /** 用户头像URL */
      avatar: string
      /** 用户状态：1-启用，2-禁用 */
      status: string
      /** 用户名，登录账号 */
      username: string
      /** 用户性别：0-未知，1-男，2-女 */
      gender: string
      /** 用户昵称，显示名称 */
      real_name: string
      /** 手机号码 */
      phone: string
      /** 用户角色对象 */
      role: {
        id: number
        name: string
        code: string
        clinic_id: number
        description: string
        deleted_at: string | null
        created_at: string
        updated_at: string
      }
      /** 所属诊所对象 */
      clinic: {
        id: number
        name: string
        address: string
        phone: string
        license: string
        scope: string
        principal_id: number
        hours: string
        status: number
        deleted_at: string | null
        created_at: string
        updated_at: string
        status_text: string
      }
      /** 当前组织内的全部门店岗位 */
      clinics: Array<{
        id: number
        name: string
        organization_id: number
        pivot: {
          role_id: number
          role_name: string
          is_primary: boolean
          status: number
        }
      }>
      /** 组织级负责人/管理员身份 */
      organization_memberships?: Array<{
        id: number
        role_code: 'ORG_OWNER' | 'ORG_ADMIN'
        role?: { id: number; name: string; code: string }
      }>
      /** 创建时间，ISO格式字符串 */
      created_at: string
      /** 更新时间，ISO格式字符串 */
      updated_at: string
    }

    /** 用户搜索参数 */
    type UserSearchParams = Partial<
      Pick<UserListItem, 'id' | 'username' | 'gender' | 'phone' | 'status' | 'role' | 'clinic'> &
        Api.Common.CommonSearchParams
    >

    /** 角色列表 */
    type RoleList = Api.Common.PaginatedResponse<RoleListItem>

    /** 角色列表项 */
    interface RoleListItem {
      /** 角色ID，主键 */
      id: number
      /** 角色名称 */
      name: string
      /** 角色编码 */
      code: string
      /** 角色描述 */
      description: string
      /** 是否启用 */
      enabled?: boolean
      /** 是否为系统默认身份 */
      is_system?: boolean
      /** 是否可分配给门店成员 */
      is_assignable?: boolean
      /** 诊所ID */
      clinic_id?: number
      /** 关联的诊所信息 */
      clinic?: {
        id: number
        name: string
      }
      /** 创建时间，ISO格式字符串 */
      created_at: string
    }

    /** 角色搜索参数 */
    type RoleSearchParams = Partial<
      Pick<RoleListItem, 'id' | 'name' | 'code' | 'description'> & {
        enabled?: boolean
      } & Api.Common.CommonSearchParams
    >
  }
}
