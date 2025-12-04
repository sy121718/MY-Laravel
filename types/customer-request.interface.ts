/**
 * 客户列表查询请求参数接口
 * 基于 WooCommerce 客户数据结构定义，采用嵌套对象结构
 */
export interface CustomerListRequest {
  /**
   * 每页条数
   * @default 10
   */
  limit?: string | number;
  
  /**
   * 第几页
   * @default 1
   */
  page?: string | number;
  
  /**
   * 搜索关键词 - 支持模糊搜索以下字段：
   * 
   * 主表：邮箱(email)、名(first_name)、姓(last_name)、用户名(username)、
   * 推荐码(referral_code)、推荐来源渠道(referral_origin)
   * 
   * 账单地址：姓名(first_name, last_name)、邮箱(email)、电话(phone)、
   * 公司(company)、地址(address_1, address_2)、城市(city)、州(state)、邮编(postcode)
   * 
   * 收货地址：姓名(first_name, last_name)、电话(phone)、公司(company)、
   * 地址(address_1, address_2)、城市(city)、州(state)、邮编(postcode)
   */
  search?: string;

  // ===== 基础信息过滤 =====
  
  /**
   * 站点ID
   */
  site_id?: string | number;
  
  /**
   * 客户ID
   */
  id?: string | number;
  
  /**
   * 是否付费客户
   */
  is_paying_customer?: string | boolean;
  
  /**
   * 注册来源
   * 枚举值: self_registration, guest_checkout, referral, admin_created, social_login
   */
  source_type?: string;
  
  /**
   * 推荐人ID
   */
  referrer_id?: string | number;
  
  /**
   * 账户等级
   */
  account_level?: string;
  
  /**
   * 是否访客
   */
  is_guest?: string | boolean;
  
  /**
   * 首选配送方式
   */
  preferred_shipping_method?: string;

  // ===== 数值范围过滤 =====
  
  /**
   * 最后活跃时间 - 开始
   */
  last_active_time_min?: string | number;
  
  /**
   * 最后活跃时间 - 结束
   */
  last_active_time_max?: string | number;
  
  /**
   * 订单数量 - 最小值
   */
  order_count_min?: string | number;
  
  /**
   * 订单数量 - 最大值
   */
  order_count_max?: string | number;
  
  /**
   * 积分余额 - 最小值
   */
  points_balance_min?: string | number;
  
  /**
   * 积分余额 - 最大值
   */
  points_balance_max?: string | number;

  // ===== 嵌套对象过滤（仅基于CustomerService.getList中with关联的字段）=====
  
  /**
   * 账单地址过滤条件
   * 基于 CustomerBillingModel 的 whereableFields（条件查询）
   * 注意：姓名、邮箱、电话、公司、地址等文本字段请使用 search 参数进行模糊查询
   */
  billing?: {
    /** 账单国家代码 (如: US, CN, GB) - 适合精确匹配 */
    country?: string;
  };

  /**
   * 收货地址过滤条件
   * 基于 CustomerShippingModel 的 whereableFields（条件查询）
   * 注意：姓名、电话、公司、地址、城市、州、邮编等文本字段请使用 search 参数进行模糊查询
   */
  shipping?: {
    /** 收货国家代码 (如: US, CN, GB) - 适合精确匹配 */
    country?: string;
  };

  /**
   * 心愿单过滤条件
   * 基于 CustomerWishlistModel 的 whereableFields（条件查询）
   */
  wishlist?: {
    /** 商品ID */
    product_id?: string | number;
  };

  /**
   * 排序配置 - 主表字段（数值和时间字段）
   * 基于 CustomerModel 的 orderableFields
   */
  order?: {
    /** 客户ID排序 */
    id?: 'asc' | 'desc';
    /** 最后活跃时间排序 */
    last_active_time?: 'asc' | 'desc';
    /** 订单数量排序 */
    order_count?: 'asc' | 'desc';
    /** 积分余额排序 */
    points_balance?: 'asc' | 'desc';
  };

  /**
   * 账单地址排序配置（数值和时间字段）
   * 基于 CustomerBillingModel 的 orderableFields
   */
  billing_order?: {
    /** 主键ID排序 */
    id?: 'asc' | 'desc';
  };

  /**
   * 收货地址排序配置（数值和时间字段）
   * 基于 CustomerShippingModel 的 orderableFields
   */
  shipping_order?: {
    /** 主键ID排序 */
    id?: 'asc' | 'desc';
  };

  /**
   * 心愿单排序配置（数值和时间字段）
   * 基于 CustomerWishlistModel 的 orderableFields
   */
  wishlist_order?: {
    /** 主键ID排序 */
    id?: 'asc' | 'desc';
  };

  // ===== 扩展字段 =====
  
  /**
   * 其他动态查询参数
   * 用于支持未来可能新增的查询条件
   */
  [property: string]: any;
}

/**
 * 客户列表页面显示字段配置
 * 基于客户管理界面设计
 */
export interface CustomerListDisplayFields {
  /** 必显示字段（核心列）*/
  required: {
    checkbox: boolean;              // 复选框（批量操作）
    customer_id: boolean;           // 客户ID
    customer_name: boolean;         // 客户姓名
    email: boolean;                 // 邮箱
    registration_date: boolean;     // 注册日期
    order_count: boolean;           // 订单数量
    total_spent: boolean;           // 总消费
    status: boolean;                // 状态（付费客户/访客等）
    actions: boolean;               // 操作按钮
  };
  
  /** 可选显示字段（扩展列）*/
  optional: {
    last_active: boolean;           // 最后活跃时间
    points_balance: boolean;        // 积分余额
    account_level: boolean;         // 账户等级
    referral_info: boolean;         // 推荐信息
    shipping_address: boolean;      // 收货地址
    billing_address: boolean;       // 账单地址
    preferred_shipping: boolean;    // 首选配送方式
  };
}

/**
 * 客户列表筛选配置
 * 基于客户管理界面的筛选选项
 */
export interface CustomerListFilterConfig {
  /** 状态标签页（顶部快速筛选）*/
  status_tabs: {
    all: boolean;                   // 全部客户
    paying_customers: boolean;      // 付费客户
    guest_customers: boolean;       // 访客客户
    inactive: boolean;              // 不活跃客户
  };
  
  /** 下拉筛选器（工具栏）*/
  dropdown_filters: {
    bulk_actions: boolean;          // 批量操作
    registration_date: boolean;     // 注册日期
    source_type: boolean;           // 注册来源
    account_level: boolean;         // 账户等级
    country_filter: boolean;        // 按国家过滤
    advanced_filter: boolean;       // 高级筛选
  };
  
  /** 表格操作 */
  table_actions: {
    select_all: boolean;           // 全选功能
    sort_by_name: boolean;         // 姓名排序
    sort_by_date: boolean;         // 注册日期排序
    sort_by_orders: boolean;       // 订单数排序
    sort_by_points: boolean;       // 积分排序
    export_customers: boolean;      // 导出客户
    search_customers: boolean;      // 搜索客户
  };
}

/**
 * 客户列表响应数据结构
 * 定义从后端返回的列表数据格式
 */
export interface CustomerListResponse {
  /** 分页信息 */
  pagination: {
    current_page: number;          // 当前页码
    per_page: number;              // 每页条数
    total: number;                 // 总记录数
    last_page: number;             // 最后一页
  };
  
  /** 状态统计（用于顶部标签页显示数量）*/
  status_counts: {
    all: number;                   // 全部客户数量
    paying_customers: number;      // 付费客户数量
    guest_customers: number;       // 访客客户数量
    inactive: number;              // 不活跃客户数量
  };
  
  /** 客户列表数据 */
  data: CustomerListItem[];
}

/**
 * 客户列表项数据结构
 * 对应表格中的每一行数据
 */
export interface CustomerListItem {
  /** 基础信息 */
  id: number;                      // 客户ID
  email: string;                   // 邮箱
  first_name: string;              // 名
  last_name: string;               // 姓
  full_name: string;               // 全名
  username?: string;               // 用户名
  
  /** 状态信息 */
  is_paying_customer: boolean;     // 是否付费客户
  is_guest: boolean;               // 是否访客
  source_type: string;             // 注册来源
  account_level: string;           // 账户等级
  
  /** 统计信息 */
  order_count: number;             // 订单数量
  points_balance: number;          // 积分余额
  last_active_time?: number;       // 最后活跃时间
  
  /** 地址信息（摘要）*/
  billing_summary?: string;        // 账单地址摘要
  shipping_summary?: string;       // 收货地址摘要
  
  /** 推荐信息 */
  referrer_id?: number;            // 推荐人ID
  referral_code?: string;          // 推荐码
  referral_origin?: string;        // 推荐来源渠道
  
  /** 关联数据 */
  site_name: string;               // 站点名称
  wishlist_count?: number;         // 心愿单商品数量
  
  /** 操作相关 */
  can_edit: boolean;               // 是否可编辑
  can_delete: boolean;             // 是否可删除
  can_view_orders: boolean;        // 是否可查看订单
}

/**
 * 客户来源类型枚举
 */
export enum CustomerSourceType {
  SELF_REGISTRATION = 'self_registration',    // 自主注册
  GUEST_CHECKOUT = 'guest_checkout',          // 访客结账
  REFERRAL = 'referral',                      // 推荐注册
  ADMIN_CREATED = 'admin_created',            // 管理员创建
  SOCIAL_LOGIN = 'social_login'               // 社交登录
}

/**
 * 简化的客户查询接口（实际使用）
 * 基于真实界面需求的精简版本
 */
export interface SimpleCustomerListRequest {
  /** 基础分页 */
  page?: number;                     // 页码
  limit?: number;                    // 每页条数
  search?: string;                   // 搜索关键词
  
  /** 核心筛选 */
  is_paying_customer?: boolean;      // 是否付费客户
  is_guest?: boolean;                // 是否访客
  source_type?: CustomerSourceType;  // 注册来源
  account_level?: string;            // 账户等级
  country?: string;                  // 国家（账单或收货地址）
  
  /** 排序 */
  sort_by?: 'id' | 'last_active_time' | 'order_count' | 'points_balance';   // 排序字段
  sort_order?: 'asc' | 'desc';       // 排序方向
  
  /** 批量操作相关 */
  selected_ids?: number[];           // 选中的客户ID列表
  bulk_action?: string;              // 批量操作类型
}
