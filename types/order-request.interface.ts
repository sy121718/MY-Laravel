/**
 * 订单列表查询请求参数接口
 * 基于 WooCommerce 订单数据结构定义，采用嵌套对象结构
 */
export interface OrderListRequest {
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
   * 主表：订单号(number)、订单密钥(order_key)、支付方式标题(payment_method_title)、
   * 交易ID(transaction_id)、客户备注(customer_note)、IP地址(customer_ip_address)、
   * 用户代理(customer_user_agent)、购物车哈希(cart_hash)
   * 
   * 账单地址：姓名(first_name, last_name)、邮箱(email)、电话(phone)、
   * 公司(company)、地址(address_1, address_2)、城市(city)、州(state)、邮编(postcode)
   * 
   * 收货地址：姓名(first_name, last_name)、电话(phone)、公司(company)、
   * 地址(address_1, address_2)、城市(city)、州(state)、邮编(postcode)
   * 
   * 商品：商品名称(product_name)、SKU(sku)、税收类别(tax_class)、图片URL(image_url)
   * 
   * 运费：运费方式标题(method_title)、方式ID(method_id)、实例ID(instance_id)
   * 
   * 优惠券：优惠券代码(code)
   * 
   * 费用：费用名称(name)
   * 
   * 退款：退款原因(reason)
   * 
   * 税收：税率代码(rate_code)、标签(label)
   */
  search?: string;

  // ===== 基础信息过滤 =====
  
  /**
   * 站点ID
   */
  site_id?: string | number;
  
  /**
   * 父订单ID
   */
  parent_id?: string | number;
  
  /**
   * 订单状态
   * 常见状态: pending, processing, on-hold, completed, cancelled, refunded, failed, trash
   */
  status?: string;
  
  /**
   * 客户ID
   */
  customer_id?: string | number;
  
  /**
   * 货币代码 (如: USD, EUR, CNY)
   */
  currency?: string;
  
  /**
   * 价格是否含税
   */
  prices_include_tax?: string | boolean;

  // ===== 时间范围过滤 =====
  
  /**
   * 创建时间 - 开始
   */
  date_created_min?: string;
  
  /**
   * 创建时间 - 结束
   */
  date_created_max?: string;
  
  /**
   * 修改时间 - 开始
   */
  date_modified_min?: string;
  
  /**
   * 修改时间 - 结束
   */
  date_modified_max?: string;
  
  /**
   * 支付时间 - 开始
   */
  date_paid_min?: string;
  
  /**
   * 支付时间 - 结束
   */
  date_paid_max?: string;
  
  /**
   * 完成时间 - 开始
   */
  date_completed_min?: string;
  
  /**
   * 完成时间 - 结束
   */
  date_completed_max?: string;

  // ===== 金额范围过滤 =====
  
  /**
   * 订单总额 - 最小值
   */
  total_min?: string | number;
  
  /**
   * 订单总额 - 最大值
   */
  total_max?: string | number;
  
  /**
   * 折扣总额 - 最小值
   */
  discount_total_min?: string | number;
  
  /**
   * 折扣总额 - 最大值
   */
  discount_total_max?: string | number;
  
  /**
   * 运费总额 - 最小值
   */
  shipping_total_min?: string | number;
  
  /**
   * 运费总额 - 最大值
   */
  shipping_total_max?: string | number;
  
  /**
   * 税额总计 - 最小值
   */
  total_tax_min?: string | number;
  
  /**
   * 税额总计 - 最大值
   */
  total_tax_max?: string | number;

  // ===== 支付信息过滤 =====
  
  /**
   * 支付方式 (如: stripe, paypal, cod)
   */
  payment_method?: string;
  

  // ===== 订单来源分析过滤 =====
  
  /**
   * 创建方式 (如: checkout, admin, rest-api)
   */
  created_via?: string;
  
  /**
   * 来源类型 (utm, typein, referral)
   */
  source_type?: string;
  
  /**
   * UTM来源 (ig, fb, google, direct等)
   */
  utm_source?: string;
  
  /**
   * UTM媒介 (paid, organic, email, social等)
   */
  utm_medium?: string;
  
  /**
   * UTM活动ID或名称
   */
  utm_campaign?: string;
  
  /**
   * UTM内容标识
   */
  utm_content?: string;
  
  /**
   * UTM关键词
   */
  utm_term?: string;
  
  /**
   * 设备类型 (Desktop, Mobile, Tablet)
   */
  device_type?: string;
  
  /**
   * 会话页面数 - 最小值
   */
  session_pages_min?: string | number;
  
  /**
   * 会话页面数 - 最大值
   */
  session_pages_max?: string | number;

  // ===== 客户信息过滤 =====
  

  // ===== 订单状态过滤 =====
  
  /**
   * 是否需要支付
   */
  needs_payment?: string | boolean;
  
  /**
   * 是否需要处理
   */
  needs_processing?: string | boolean;

  // ===== 其他字段过滤 =====
  

  // ===== 嵌套对象过滤 =====
  
  /**
   * 账单地址过滤条件
   * 基于 OrderBillingModel 的 whereableFields（条件查询）
   * 注意：姓名、邮箱、电话、公司、地址等文本字段请使用 search 参数进行模糊查询
   */
  billing?: {
    /** 账单国家代码 (如: US, CN, GB) - 适合精确匹配 */
    country?: string;
  };

  /**
   * 收货地址过滤条件
   * 基于 OrderShippingModel 的 whereableFields（条件查询）
   * 注意：姓名、电话、公司、地址、城市、州、邮编等文本字段请使用 search 参数进行模糊查询
   */
  shipping?: {
    /** 收货国家代码 (如: US, CN, GB) - 适合精确匹配 */
    country?: string;
  };

  /**
   * 商品过滤条件
   * 基于 OrderProductModel 的 whereableFields（条件查询）
   * 注意：商品名称(product_name)和SKU请使用 search 参数进行模糊查询
   */
  products?: {
    /** 商品ID */
    product_id?: string | number;
    /** 变体ID */
    variation_id?: string | number;
    /** 数量 */
    quantity?: string | number;
    /** 数量 - 最小值 */
    quantity_min?: string | number;
    /** 数量 - 最大值 */
    quantity_max?: string | number;
    /** 单价 - 最小值 */
    unit_price_min?: string | number;
    /** 单价 - 最大值 */
    unit_price_max?: string | number;
    /** 商品小计 - 最小值 */
    subtotal_min?: string | number;
    /** 商品小计 - 最大值 */
    subtotal_max?: string | number;
    /** 商品小计税额 - 最小值 */
    subtotal_tax_min?: string | number;
    /** 商品小计税额 - 最大值 */
    subtotal_tax_max?: string | number;
    /** 商品总计 - 最小值 */
    total_min?: string | number;
    /** 商品总计 - 最大值 */
    total_max?: string | number;
    /** 商品总计税额 - 最小值 */
    total_tax_min?: string | number;
    /** 商品总计税额 - 最大值 */
    total_tax_max?: string | number;
    /** 税收类别 */
    tax_class?: string;
    /** 图片ID */
    image_id?: string | number;
  };

  /**
   * 运费行过滤条件
   * 基于 OrderShippingLineModel 的 whereableFields（条件查询）
   * 注意：运费方式标题(method_title)、方式ID(method_id)、实例ID(instance_id)请使用 search 参数进行模糊查询
   */
  shipping_lines?: {
    /** 运费总额 - 最小值 */
    total_min?: string | number;
    /** 运费总额 - 最大值 */
    total_max?: string | number;
    /** 运费税额 - 最小值 */
    total_tax_min?: string | number;
    /** 运费税额 - 最大值 */
    total_tax_max?: string | number;
    /** 税收状态 */
    tax_status?: string;
  };

  /**
   * 优惠券行过滤条件
   * 基于 OrderCouponLineModel 的 whereableFields（条件查询）
   * 注意：优惠券代码(code)请使用 search 参数进行模糊查询
   */
  coupon_lines?: {
    /** 折扣金额 - 最小值 */
    discount_min?: string | number;
    /** 折扣金额 - 最大值 */
    discount_max?: string | number;
    /** 折扣税额 - 最小值 */
    discount_tax_min?: string | number;
    /** 折扣税额 - 最大值 */
    discount_tax_max?: string | number;
  };

  /**
   * 费用行过滤条件
   * 注意：费用名称(name)请使用 search 参数进行模糊查询
   */
  fee_lines?: {
    /** 费用总额 - 最小值 */
    total_min?: string | number;
    /** 费用总额 - 最大值 */
    total_max?: string | number;
    /** 费用税额 - 最小值 */
    total_tax_min?: string | number;
    /** 费用税额 - 最大值 */
    total_tax_max?: string | number;
    /** 税收类别 */
    tax_class?: string;
    /** 税收状态 */
    tax_status?: string;
  };

  /**
   * 退款过滤条件
   * 注意：退款原因(reason)请使用 search 参数进行模糊查询
   */
  refunds?: {
    /** 退款金额 - 最小值 */
    amount_min?: string | number;
    /** 退款金额 - 最大值 */
    amount_max?: string | number;
    /** 退款操作人 */
    refunded_by?: string | number;
    /** 退款创建时间 - 开始 */
    date_created_min?: string;
    /** 退款创建时间 - 结束 */
    date_created_max?: string;
  };

  /**
   * 税收行过滤条件
   * 注意：税率代码(rate_code)、标签(label)请使用 search 参数进行模糊查询
   */
  tax_lines?: {
    /** 是否复合税 */
    compound?: boolean;
    /** 税额总计 - 最小值 */
    tax_total_min?: string | number;
    /** 税额总计 - 最大值 */
    tax_total_max?: string | number;
    /** 运费税额 - 最小值 */
    shipping_tax_total_min?: string | number;
    /** 运费税额 - 最大值 */
    shipping_tax_total_max?: string | number;
  };

  /**
   * 排序配置 - 主表字段（数值和时间字段）
   * 基于 OrderModel 的 orderableFields
   */
  order?: {
    /** 订单ID排序 */
    id?: 'asc' | 'desc';
    /** 创建时间排序 */
    date_created?: 'asc' | 'desc';
    /** 支付时间排序 */
    date_paid?: 'asc' | 'desc';
    /** 完成时间排序 */
    date_completed?: 'asc' | 'desc';
    /** 订单总额排序 */
    total?: 'asc' | 'desc';
  };

  /**
   * 账单地址排序配置（数值和时间字段）
   * 基于 OrderBillingModel 的 orderableFields
   */
  billing_order?: {
    /** 主键ID排序 */
    id?: 'asc' | 'desc';
  };

  /**
   * 收货地址排序配置（数值和时间字段）
   * 基于 OrderShippingModel 的 orderableFields
   */
  shipping_order?: {
    /** 主键ID排序 */
    id?: 'asc' | 'desc';
  };

  /**
   * 商品排序配置（数值和时间字段）
   * 基于 OrderProductModel 的 orderableFields
   */
  products_order?: {
    /** 主键ID排序 */
    id?: 'asc' | 'desc';
    /** 数量排序 */
    quantity?: 'asc' | 'desc';
    /** 单价排序 */
    unit_price?: 'asc' | 'desc';
    /** 小计排序 */
    subtotal?: 'asc' | 'desc';
    /** 总计排序 */
    total?: 'asc' | 'desc';
    /** 小计税额排序 */
    subtotal_tax?: 'asc' | 'desc';
    /** 总计税额排序 */
    total_tax?: 'asc' | 'desc';
  };

  /**
   * 运费行排序配置（数值和时间字段）
   * 基于 OrderShippingLineModel 的 orderableFields
   */
  shipping_lines_order?: {
    /** 主键ID排序 */
    id?: 'asc' | 'desc';
    /** 运费总额排序 */
    total?: 'asc' | 'desc';
    /** 运费税额排序 */
    total_tax?: 'asc' | 'desc';
  };

  /**
   * 优惠券行排序配置（数值和时间字段）
   * 基于 OrderCouponLineModel 的 orderableFields
   */
  coupon_lines_order?: {
    /** 主键ID排序 */
    id?: 'asc' | 'desc';
    /** 折扣金额排序 */
    discount?: 'asc' | 'desc';
    /** 折扣税额排序 */
    discount_tax?: 'asc' | 'desc';
  };

  /**
   * 费用行排序配置（数值和时间字段）
   * 基于 OrderFeeLineModel 的 orderableFields
   */
  fee_lines_order?: {
    /** 主键ID排序 */
    id?: 'asc' | 'desc';
    /** 费用总额排序 */
    total?: 'asc' | 'desc';
    /** 费用税额排序 */
    total_tax?: 'asc' | 'desc';
  };

  /**
   * 税收行排序配置（数值和时间字段）
   * 基于 OrderTaxLineModel 的 orderableFields
   */
  tax_lines_order?: {
    /** 主键ID排序 */
    id?: 'asc' | 'desc';
    /** 税额总计排序 */
    tax_total?: 'asc' | 'desc';
    /** 运费税额排序 */
    shipping_tax_total?: 'asc' | 'desc';
  };

  /**
   * 退款排序配置（数值和时间字段）
   * 基于 OrderRefundModel 的 orderableFields
   */
  refunds_order?: {
    /** 主键ID排序 */
    id?: 'asc' | 'desc';
    /** 退款金额排序 */
    amount?: 'asc' | 'desc';
    /** 创建时间排序 */
    date_created?: 'asc' | 'desc';
    /** 创建时间GMT排序 */
    date_created_gmt?: 'asc' | 'desc';
  };

  // ===== 扩展字段 =====
  
  /**
   * 其他动态查询参数
   * 用于支持未来可能新增的查询条件
   */
  [property: string]: any;
}

/**
 * 订单列表页面显示字段配置
 * 根据实际中文界面设计 - 核心业务字段优先
 */
export interface OrderListDisplayFields {
  /** 必显示字段（核心列）*/
  required: {
    checkbox: boolean;              // 复选框（批量操作）
    order_number: boolean;          // 订单号 #AS0352666
    channel: boolean;               // 渠道来源
    date: boolean;                  // 日期（可排序）
    status: boolean;                // 地位（订单状态）
    billing_info: boolean;          // 计费信息（客户姓名+地址）
    shipping_info: boolean;         // 运送至（收货地址）
    total_amount: boolean;          // 总金额 €62.99
    actions: boolean;               // 行动（操作按钮）
  };
  
  /** 可选显示字段（扩展列）*/
  optional: {
    update_info: boolean;           // 更新信息
    tracking_info: boolean;         // 货件追踪
    referral_reminder: boolean;     // 会员推荐提醒
    policy_reminder: boolean;       // 已发送的政策提醒
    origin_source: boolean;         // 起源（UTM来源等）
  };
}

/**
 * 订单列表筛选配置
 * 根据实际中文界面的筛选选项
 */
export interface OrderListFilterConfig {
  /** 状态标签页（顶部快速筛选）*/
  status_tabs: {
    all: boolean;                   // 全部 (18)
    pending_shipment: boolean;      // 待发货 (12) 
    shipped: boolean;               // 已发货 (15)
    cancelled: boolean;             // 已取消 (3)
  };
  
  /** 下拉筛选器（工具栏）*/
  dropdown_filters: {
    bulk_actions: boolean;          // 批量操作
    date_filter: boolean;           // 所有日期
    customer_filter: boolean;       // 按注册客户过滤
    shipping_provider: boolean;     // 按配送服务提供商过滤
    order_type: boolean;           // 所有订单类型
    advanced_filter: boolean;       // 筛选（高级筛选）
    locale_standard: boolean;       // EN-1 标准（本地化）
    abandoned_order: boolean;       // 发送abandoned order
  };
  
  /** 表格操作 */
  table_actions: {
    select_all: boolean;           // 全选功能
    sort_by_date: boolean;         // 日期排序
    sort_by_total: boolean;        // 金额排序
    export_orders: boolean;        // 导出订单
    search_orders: boolean;        // 搜索订单
  };
}

/**
 * 订单列表响应数据结构
 * 定义从后端返回的列表数据格式
 */
export interface OrderListResponse {
  /** 分页信息 */
  pagination: {
    current_page: number;          // 当前页码
    per_page: number;              // 每页条数
    total: number;                 // 总记录数
    last_page: number;             // 最后一页
  };
  
  /** 状态统计（用于顶部标签页显示数量）*/
  status_counts: {
    all: number;                   // 全部订单数量
    pending_shipment: number;      // 待发货数量
    shipped: number;               // 已发货数量
    cancelled: number;             // 已取消数量
  };
  
  /** 订单列表数据 */
  data: OrderListItem[];
}

/**
 * 订单列表项数据结构
 * 对应表格中的每一行数据
 */
export interface OrderListItem {
  /** 基础信息 */
  id: number;                      // 订单ID
  order_number: string;            // 订单号 #AS0352666
  status: string;                  // 订单状态
  date_created: string;            // 创建日期
  total: string;                   // 订单总额 €62.99
  currency: string;                // 货币符号
  
  /** 客户信息 */
  customer_name: string;           // 客户姓名
  customer_email?: string;         // 客户邮箱
  
  /** 地址信息（摘要）*/
  billing_summary: string;         // 账单地址摘要
  shipping_summary: string;        // 收货地址摘要
  
  /** 业务信息 */
  channel: string;                 // 渠道来源
  payment_method: string;          // 支付方式
  utm_source?: string;             // UTM来源
  
  /** 扩展信息（可选）*/
  tracking_number?: string;        // 物流追踪号
  referral_info?: string;          // 推荐信息
  main_product?: string;           // 主要商品
  products_count?: number;         // 商品数量
  
  /** 操作相关 */
  can_edit: boolean;               // 是否可编辑
  can_cancel: boolean;             // 是否可取消
  can_refund: boolean;             // 是否可退款
}

/**
 * WooCommerce Orders API 请求参数接口
 * 基于官方 REST API 文档完整参数列表
 * @see https://woocommerce.github.io/woocommerce-rest-api-docs/?shell#orders
 */
export interface WooCommerceOrdersApiRequest {
  /** ===== 站点配置 ===== */
  site_id?: number;                  // 站点ID (自定义参数)

  /** ===== 基础分页参数 ===== */
  per_page?: number;                 // 每页条数 (1-100，默认10)
  page?: number;                     // 页码 (默认1)
  offset?: number;                   // 偏移量 (跳过指定数量的项目)

  /** ===== 搜索参数 ===== */
  search?: string;                   // 搜索关键词 (模糊匹配订单字段)

  /** ===== 时间范围筛选 ===== */
  after?: string;                    // 在指定时间之后 (ISO8601: 2023-01-01T00:00:00)
  before?: string;                   // 在指定时间之前 (ISO8601: 2023-12-31T23:59:59)

  /** ===== ID筛选 ===== */
  include?: string;                  // 包含特定订单ID (逗号分隔: "123,456,789")
  exclude?: string;                  // 排除特定订单ID (逗号分隔: "123,456")

  /** ===== 状态筛选 ===== */
  status?: WooCommerceOrderStatus;   // 订单状态

  /** ===== 客户和产品筛选 ===== */
  customer?: number;                 // 客户ID (限制特定客户的订单)
  product?: number;                  // 产品ID (限制包含特定产品的订单)

  /** ===== 父子订单关系 ===== */
  parent?: number;                   // 父订单ID
  parent_exclude?: string;           // 排除特定父订单ID (逗号分隔)

  /** ===== 排序参数 ===== */
  orderby?: WooCommerceOrderBy;      // 排序字段
  order?: 'asc' | 'desc';            // 排序方向 (升序/降序)

  /** ===== 其他参数 ===== */
  context?: 'view' | 'edit';         // 请求范围 (view: 查看, edit: 编辑)
  dp?: number;                       // 小数位数 (默认2位)
}

/**
 * WooCommerce 订单状态枚举
 * 基于官方API文档支持的状态
 */
export type WooCommerceOrderStatus = 
  | 'pending'        // 等待付款
  | 'processing'     // 处理中
  | 'on-hold'        // 暂停
  | 'completed'      // 已完成
  | 'cancelled'      // 已取消
  | 'refunded'       // 已退款
  | 'failed'         // 失败
  | 'trash';         // 已删除

/**
 * WooCommerce 订单排序字段枚举
 * 基于官方API文档支持的排序字段
 */
export type WooCommerceOrderBy =
  | 'date'           // 按日期排序 (默认)
  | 'id'             // 按ID排序
  | 'include'        // 按包含顺序排序
  | 'title'          // 按标题排序
  | 'slug';          // 按slug排序

/**
 * 简化的订单查询接口（实际使用）
 * 基于真实界面需求的精简版本
 */
export interface SimpleOrderListRequest {
  /** 基础分页 */
  page?: number;                     // 页码
  limit?: number;                    // 每页条数
  search?: string;                   // 搜索关键词
  
  /** 核心筛选 */
  status?: string;                   // 订单状态：pending_shipment, shipped, cancelled
  date_range?: {                     // 日期范围
    start: string;
    end: string;
  };
  customer_type?: 'guest' | 'registered';  // 客户类型
  shipping_provider?: string;        // 配送服务商
  order_type?: string;              // 订单类型
  
  /** 排序 */
  sort_by?: 'date' | 'total' | 'status';   // 排序字段
  sort_order?: 'asc' | 'desc';      // 排序方向
  
  /** 批量操作相关 */
  selected_ids?: number[];           // 选中的订单ID列表
  bulk_action?: string;              // 批量操作类型
}

/**
 * 简化版请求接口 - 向后兼容
 * @deprecated 请使用 OrderListRequest
 */
export interface Request extends Pick<OrderListRequest, 'page' | 'search'> {
  /**
   * 每页条数 (拼写错误，应使用 limit)
   * @deprecated 请使用 limit
   */
  limt?: string;
  
  /**
   * 第几页
   */
  page?: string;
  
  /**
   * 搜索关键词
   */
  search?: string;
  
  /**
   * 其他参数
   */
  [property: string]: any;
}

/**
 * 订单状态枚举
 */
export enum OrderStatus {
  PENDING = 'pending',           // 等待中
  PROCESSING = 'processing',     // 处理中
  ON_HOLD = 'on-hold',          // 暂停
  COMPLETED = 'completed',       // 已完成
  CANCELLED = 'cancelled',       // 已取消
  REFUNDED = 'refunded',        // 已退款
  FAILED = 'failed',            // 失败
  TRASH = 'trash'               // 已删除
}

/**
 * 支付方式枚举
 */
export enum PaymentMethod {
  STRIPE = 'stripe',             // Stripe信用卡
  PAYPAL = 'paypal',            // PayPal
  COD = 'cod',                  // 货到付款
  BANK_TRANSFER = 'bacs',       // 银行转账
  CHECK = 'cheque'              // 支票付款
}

/**
 * 设备类型枚举
 */
export enum DeviceType {
  DESKTOP = 'Desktop',          // 桌面端
  MOBILE = 'Mobile',            // 移动端
  TABLET = 'Tablet'             // 平板端
}

/**
 * 来源类型枚举
 */
export enum SourceType {
  UTM = 'utm',                  // UTM参数来源
  TYPEIN = 'typein',           // 直接输入
  REFERRAL = 'referral'         // 推荐来源
}
