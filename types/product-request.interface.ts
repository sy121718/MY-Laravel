/**
 * 商品列表查询请求参数接口
 * 基于 WooCommerce 商品数据结构定义，采用嵌套对象结构
 */
export interface ProductListRequest {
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
   * 主表：商品名称(name)、商品别名(slug)、商品描述(description)、SKU(sku)、
   * 外部链接(external_url)、按钮文本(button_text)、购买说明(purchase_note)、配送类别(shipping_class)
   * 
   * 分类：分类名称(name)、分类别名(slug)、分类描述(description)
   * 
   * 标签：标签名称(name)、标签别名(slug)、标签描述(description)
   * 
   * 属性：属性名称(name)
   * 
   * 优惠券：优惠券代码(code)、优惠券描述(description)
   * 
   */
  search?: string;

  // ===== 基础信息过滤 =====
  
  /**
   * 站点ID
   */
  site_id?: string | number;
  
  /**
   * 商品类型
   * 常见类型: simple(简单商品), variable(可变商品), grouped(组合商品), external(外部商品)
   */
  type?: string;
  
  /**
   * 商品状态
   * 常见状态: publish(已发布), draft(草稿), private(私有)
   */
  status?: string;
  
  /**
   * 是否特色商品
   */
  featured?: string | boolean;
  
  /**
   * 是否促销中
   */
  on_sale?: string | boolean;
  
  /**
   * 是否可购买
   */
  purchasable?: string | boolean;
  
  /**
   * 是否管理库存
   */
  manage_stock?: string | boolean;
  
  /**
   * 是否虚拟商品
   */
  virtual?: string | boolean;
  
  /**
   * 是否可下载商品
   */
  downloadable?: string | boolean;
  
  /**
   * 父商品ID（获取变体商品）
   */
  parent_id?: string | number;

  // ===== 价格范围过滤 =====
  
  /**
   * 价格 - 最小值
   */
  price_min?: string | number;
  
  /**
   * 价格 - 最大值
   */
  price_max?: string | number;
  
  /**
   * 常规价格 - 最小值
   */
  regular_price_min?: string | number;
  
  /**
   * 常规价格 - 最大值
   */
  regular_price_max?: string | number;
  
  /**
   * 促销价格 - 最小值
   */
  sale_price_min?: string | number;
  
  /**
   * 促销价格 - 最大值
   */
  sale_price_max?: string | number;

  // ===== 库存范围过滤 =====
  
  /**
   * 库存数量 - 最小值
   */
  stock_quantity_min?: string | number;
  
  /**
   * 库存数量 - 最大值
   */
  stock_quantity_max?: string | number;
  
  /**
   * 总销量 - 最小值
   */
  total_sales_min?: string | number;
  
  /**
   * 总销量 - 最大值
   */
  total_sales_max?: string | number;

  // ===== 评价范围过滤 =====
  
  /**
   * 平均评分 - 最小值 (0-5)
   */
  average_rating_min?: string | number;
  
  /**
   * 平均评分 - 最大值 (0-5)
   */
  average_rating_max?: string | number;
  
  /**
   * 评分数量 - 最小值
   */
  rating_count_min?: string | number;
  
  /**
   * 评分数量 - 最大值
   */
  rating_count_max?: string | number;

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

  // ===== 税收信息过滤 =====
  
  /**
   * 税收状态 (taxable, shipping, none)
   */
  tax_status?: string;
  
  /**
   * 税收类别
   */
  tax_class?: string;

  // ===== 物理属性过滤 =====
  
  /**
   * 重量 - 最小值
   */
  weight_min?: string | number;
  
  /**
   * 重量 - 最大值
   */
  weight_max?: string | number;
  
  /**
   * 长度 - 最小值
   */
  length_min?: string | number;
  
  /**
   * 长度 - 最大值
   */
  length_max?: string | number;
  
  /**
   * 宽度 - 最小值
   */
  width_min?: string | number;
  
  /**
   * 宽度 - 最大值
   */
  width_max?: string | number;
  
  /**
   * 高度 - 最小值
   */
  height_min?: string | number;
  
  /**
   * 高度 - 最大值
   */
  height_max?: string | number;

  // ===== 配送相关过滤 =====
  
  /**
   * 是否需要配送
   */
  shipping_required?: string | boolean;
  
  /**
   * 配送是否应税
   */
  shipping_taxable?: string | boolean;
  
  /**
   * 配送类别ID
   */
  shipping_class_id?: string | number;

  // ===== 其他功能过滤 =====
  

  // ===== 嵌套对象过滤 =====
  
  /**
   * 分类过滤条件
   * 基于 CategoryModel 的 whereableFields（条件查询）
   * 注意：分类名称、别名、描述等文本字段请使用 search 参数进行模糊查询
   */
  categories?: {
    /** 分类ID */
    id?: string | number;
    /** 父分类ID */
    parent?: string | number;
    /** 显示类型 */
    display?: string;
    /** 菜单排序 */
    menu_order?: string | number;
    /** 分类商品数量 - 最小值 */
    count_min?: string | number;
    /** 分类商品数量 - 最大值 */
    count_max?: string | number;
  };

  /**
   * 标签过滤条件
   * 基于 TagModel 的 whereableFields（条件查询）
   * 注意：标签名称、别名、描述等文本字段请使用 search 参数进行模糊查询
   */
  tags?: {
    /** 标签ID */
    id?: string | number;
    /** 标签商品数量 - 最小值 */
    count_min?: string | number;
    /** 标签商品数量 - 最大值 */
    count_max?: string | number;
  };


  /**
   * 属性过滤条件
   * 基于 ProductAttributeModel 的 whereableFields（条件查询）
   * 注意：属性名称等文本字段请使用 search 参数进行模糊查询
   */
  attributes?: {
    /** 属性ID */
    id?: string | number;
    /** WooCommerce属性ID */
    attribute_id?: string | number;
    /** 属性位置 - 最小值 */
    position_min?: string | number;
    /** 属性位置 - 最大值 */
    position_max?: string | number;
    /** 是否可见 */
    visible?: string | boolean;
    /** 是否用于变体 */
    variation?: string | boolean;
  };

  /**
   * 优惠券过滤条件
   * 基于 CouponModel 的 whereableFields（条件查询）
   * 注意：优惠券代码、描述等文本字段请使用 search 参数进行模糊查询
   */
  coupons?: {
    /** 优惠券ID */
    id?: string | number;
    /** 折扣类型 (percent, fixed_cart, fixed_product) */
    discount_type?: string;
    /** 折扣金额 - 最小值 */
    amount_min?: string | number;
    /** 折扣金额 - 最大值 */
    amount_max?: string | number;
    /** 使用次数 - 最小值 */
    usage_count_min?: string | number;
    /** 使用次数 - 最大值 */
    usage_count_max?: string | number;
    /** 是否个人专用 */
    individual_use?: string | boolean;
    /** 是否免运费 */
    free_shipping?: string | boolean;
    /** 是否排除促销商品 */
    exclude_sale_items?: string | boolean;
    /** 过期时间 - 开始 */
    date_expires_min?: string;
    /** 过期时间 - 结束 */
    date_expires_max?: string;
  };


  /**
   * 排序配置 - 主表字段（数值和时间字段）
   * 基于 ProductModel 的 orderableFields
   */
  order?: {
    /** 商品ID排序 */
    id?: 'asc' | 'desc';
    /** 创建时间排序 */
    date_created?: 'asc' | 'desc';
    /** 修改时间排序 */
    date_modified?: 'asc' | 'desc';
    /** 价格排序 */
    price?: 'asc' | 'desc';
    /** 常规价格排序 */
    regular_price?: 'asc' | 'desc';
    /** 促销价格排序 */
    sale_price?: 'asc' | 'desc';
    /** 总销量排序 */
    total_sales?: 'asc' | 'desc';
    /** 平均评分排序 */
    average_rating?: 'asc' | 'desc';
    /** 评分数量排序 */
    rating_count?: 'asc' | 'desc';
    /** 库存数量排序 */
    stock_quantity?: 'asc' | 'desc';
    /** 菜单排序 */
    menu_order?: 'asc' | 'desc';
    /** 重量排序 */
    weight?: 'asc' | 'desc';
  };

  /**
   * 分类排序配置（数值和时间字段）
   * 基于 CategoryModel 的 orderableFields
   */
  categories_order?: {
    /** 分类ID排序 */
    id?: 'asc' | 'desc';
    /** 菜单排序 */
    menu_order?: 'asc' | 'desc';
    /** 分类商品数量排序 */
    count?: 'asc' | 'desc';
    /** 父分类ID排序 */
    parent?: 'asc' | 'desc';
  };

  /**
   * 标签排序配置（数值和时间字段）
   * 基于 TagModel 的 orderableFields
   */
  tags_order?: {
    /** 标签ID排序 */
    id?: 'asc' | 'desc';
    /** 标签商品数量排序 */
    count?: 'asc' | 'desc';
    /** 创建时间排序 */
    created_at?: 'asc' | 'desc';
    /** 更新时间排序 */
    updated_at?: 'asc' | 'desc';
  };


  /**
   * 属性排序配置（数值和时间字段）
   * 基于 ProductAttributeModel 的 orderableFields
   */
  attributes_order?: {
    /** 属性ID排序 */
    id?: 'asc' | 'desc';
    /** 属性位置排序 */
    position?: 'asc' | 'desc';
    /** WooCommerce属性ID排序 */
    attribute_id?: 'asc' | 'desc';
  };

  /**
   * 优惠券排序配置（数值和时间字段）
   * 基于 CouponModel 的 orderableFields
   */
  coupons_order?: {
    /** 优惠券ID排序 */
    id?: 'asc' | 'desc';
    /** 折扣金额排序 */
    amount?: 'asc' | 'desc';
    /** 使用次数排序 */
    usage_count?: 'asc' | 'desc';
    /** 过期时间排序 */
    date_expires?: 'asc' | 'desc';
    /** 创建时间排序 */
    created_at?: 'asc' | 'desc';
    /** 更新时间排序 */
    updated_at?: 'asc' | 'desc';
  };


  // ===== 扩展字段 =====
  
  /**
   * 其他动态查询参数
   * 用于支持未来可能新增的查询条件
   */
  [property: string]: any;
}

/**
 * 商品列表页面显示字段配置
 * 根据实际商品管理界面设计 - 核心业务字段优先
 */
export interface ProductListDisplayFields {
  /** 必显示字段（核心列）*/
  required: {
    checkbox: boolean;              // 复选框（批量操作）
    product_image: boolean;         // 商品图片
    product_name: boolean;          // 商品名称
    sku: boolean;                   // SKU
    type: boolean;                  // 商品类型
    status: boolean;                // 状态（发布/草稿）
    price: boolean;                 // 价格信息
    stock: boolean;                 // 库存信息
    categories: boolean;            // 分类
    actions: boolean;               // 操作按钮
  };
  
  /** 可选显示字段（扩展列）*/
  optional: {
    product_id: boolean;            // 商品ID
    featured: boolean;              // 是否特色
    sales_count: boolean;           // 销量
    rating: boolean;                // 评分信息
    tags: boolean;                  // 标签
    attributes: boolean;            // 属性摘要
    weight: boolean;                // 重量
    dimensions: boolean;            // 尺寸
    date_created: boolean;          // 创建日期
    date_modified: boolean;         // 修改日期
  };
}

/**
 * 商品列表筛选配置
 * 根据实际商品管理界面的筛选选项
 */
export interface ProductListFilterConfig {
  /** 状态标签页（顶部快速筛选）*/
  status_tabs: {
    all: boolean;                   // 全部商品
    published: boolean;             // 已发布
    draft: boolean;                 // 草稿
    private: boolean;               // 私有
    featured: boolean;              // 特色商品
    on_sale: boolean;               // 促销中
    out_of_stock: boolean;          // 缺货
  };
  
  /** 下拉筛选器（工具栏）*/
  dropdown_filters: {
    bulk_actions: boolean;          // 批量操作
    product_type: boolean;          // 商品类型筛选
    category_filter: boolean;       // 按分类筛选
    stock_status: boolean;          // 库存状态筛选
    price_range: boolean;           // 价格范围筛选
    date_filter: boolean;           // 日期筛选
    advanced_filter: boolean;       // 高级筛选
  };
  
  /** 表格操作 */
  table_actions: {
    select_all: boolean;           // 全选功能
    sort_by_price: boolean;        // 价格排序
    sort_by_stock: boolean;        // 库存排序
    sort_by_sales: boolean;        // 销量排序
    sort_by_date: boolean;         // 日期排序
    export_products: boolean;      // 导出商品
    search_products: boolean;      // 搜索商品
  };
}

/**
 * 商品列表响应数据结构
 * 定义从后端返回的列表数据格式
 */
export interface ProductListResponse {
  /** 分页信息 */
  pagination: {
    current_page: number;          // 当前页码
    per_page: number;              // 每页条数
    total: number;                 // 总记录数
    last_page: number;             // 最后一页
  };
  
  /** 状态统计（用于顶部标签页显示数量）*/
  status_counts: {
    all: number;                   // 全部商品数量
    published: number;             // 已发布数量
    draft: number;                 // 草稿数量
    private: number;               // 私有数量
    featured: number;              // 特色商品数量
    on_sale: number;               // 促销中数量
    out_of_stock: number;          // 缺货数量
  };
  
  /** 商品列表数据 */
  data: ProductListItem[];
}

/**
 * 商品列表项数据结构
 * 对应表格中的每一行数据
 */
export interface ProductListItem {
  /** 基础信息 */
  id: number;                      // 商品ID
  name: string;                    // 商品名称
  slug: string;                    // 商品别名
  sku?: string;                    // SKU
  type: string;                    // 商品类型
  status: string;                  // 商品状态
  featured: boolean;               // 是否特色
  
  /** 价格信息 */
  price: string;                   // 当前价格
  regular_price?: string;          // 常规价格
  sale_price?: string;             // 促销价格
  on_sale: boolean;                // 是否促销中
  
  /** 库存信息 */
  manage_stock: boolean;           // 是否管理库存
  stock_quantity?: number;         // 库存数量
  stock_status: string;            // 库存状态
  
  /** 销售信息 */
  total_sales: number;             // 总销量
  average_rating: number;          // 平均评分
  rating_count: number;            // 评分数量
  
  /** 分类和标签 */
  categories?: Array<{
    id: number;
    name: string;
    slug: string;
  }>;
  tags?: Array<{
    id: number;
    name: string;
    slug: string;
  }>;
  
  /** 图片信息 */
  main_image?: {
    id: number;
    src: string;
    alt: string;
  };
  images_count?: number;           // 图片数量
  
  /** 物理属性 */
  weight?: string;                 // 重量
  dimensions?: {                   // 尺寸
    length: string;
    width: string;
    height: string;
  };
  
  /** 时间信息 */
  date_created: string;            // 创建时间
  date_modified: string;           // 修改时间
  
  /** 扩展信息 */
  attributes_count?: number;       // 属性数量
  variations_count?: number;       // 变体数量
  
  /** 操作相关 */
  can_edit: boolean;               // 是否可编辑
  can_delete: boolean;             // 是否可删除
  can_duplicate: boolean;          // 是否可复制
}

/**
 * WooCommerce Products API 请求参数接口
 * 基于官方 REST API 文档完整参数列表
 * @see https://woocommerce.github.io/woocommerce-rest-api-docs/?shell#products
 */
export interface WooCommerceProductsApiRequest {
  /** ===== 站点配置 ===== */
  site_id?: number;                  // 站点ID (自定义参数)

  /** ===== 基础分页参数 ===== */
  per_page?: number;                 // 每页条数 (1-100，默认10)
  page?: number;                     // 页码 (默认1)
  offset?: number;                   // 偏移量 (跳过指定数量的项目)

  /** ===== 搜索参数 ===== */
  search?: string;                   // 搜索关键词 (模糊匹配商品字段)

  /** ===== 时间范围筛选 ===== */
  after?: string;                    // 在指定时间之后 (ISO8601: 2023-01-01T00:00:00)
  before?: string;                   // 在指定时间之前 (ISO8601: 2023-12-31T23:59:59)
  modified_after?: string;           // 修改时间之后
  modified_before?: string;          // 修改时间之前

  /** ===== ID筛选 ===== */
  include?: string;                  // 包含特定商品ID (逗号分隔: "123,456,789")
  exclude?: string;                  // 排除特定商品ID (逗号分隔: "123,456")

  /** ===== 状态筛选 ===== */
  status?: WooCommerceProductStatus; // 商品状态
  type?: WooCommerceProductType;     // 商品类型

  /** ===== 分类和标签筛选 ===== */
  category?: string;                 // 分类ID (逗号分隔)
  tag?: string;                      // 标签ID (逗号分隔)

  /** ===== 价格筛选 ===== */
  min_price?: string;                // 最低价格
  max_price?: string;                // 最高价格

  /** ===== SKU筛选 ===== */
  sku?: string;                      // SKU

  /** ===== 特色商品 ===== */
  featured?: boolean;                // 是否特色商品

  /** ===== 库存筛选 ===== */
  stock_status?: WooCommerceStockStatus; // 库存状态

  /** ===== 父子商品关系 ===== */
  parent?: number;                   // 父商品ID
  parent_exclude?: string;           // 排除特定父商品ID (逗号分隔)

  /** ===== 排序参数 ===== */
  orderby?: WooCommerceProductOrderBy; // 排序字段
  order?: 'asc' | 'desc';            // 排序方向 (升序/降序)

  /** ===== 其他参数 ===== */
  context?: 'view' | 'edit';         // 请求范围 (view: 查看, edit: 编辑)
}

/**
 * WooCommerce 商品状态枚举
 * 基于官方API文档支持的状态
 */
export type WooCommerceProductStatus = 
  | 'draft'         // 草稿
  | 'pending'       // 待审核
  | 'private'       // 私有
  | 'publish';      // 已发布

/**
 * WooCommerce 商品类型枚举
 * 基于官方API文档支持的类型
 */
export type WooCommerceProductType =
  | 'simple'        // 简单商品
  | 'grouped'       // 组合商品
  | 'external'      // 外部商品
  | 'variable';     // 可变商品

/**
 * WooCommerce 库存状态枚举
 * 基于官方API文档支持的状态
 */
export type WooCommerceStockStatus =
  | 'instock'       // 有库存
  | 'outofstock'    // 缺货
  | 'onbackorder';  // 可预订

/**
 * WooCommerce 商品排序字段枚举
 * 基于官方API文档支持的排序字段
 */
export type WooCommerceProductOrderBy =
  | 'date'          // 按日期排序 (默认)
  | 'id'            // 按ID排序
  | 'include'       // 按包含顺序排序
  | 'title'         // 按标题排序
  | 'slug'          // 按slug排序
  | 'price'         // 按价格排序
  | 'popularity'    // 按受欢迎程度排序
  | 'rating'        // 按评分排序
  | 'menu_order';   // 按菜单排序

/**
 * 简化的商品查询接口（实际使用）
 * 基于真实商品管理界面需求的精简版本
 */
export interface SimpleProductListRequest {
  /** 基础分页 */
  page?: number;                     // 页码
  limit?: number;                    // 每页条数
  search?: string;                   // 搜索关键词
  
  /** 核心筛选 */
  status?: string;                   // 商品状态：published, draft, private
  type?: string;                     // 商品类型：simple, variable, grouped, external
  category?: number | string;        // 分类ID
  tag?: number | string;             // 标签ID
  stock_status?: string;             // 库存状态：instock, outofstock, onbackorder
  featured?: boolean;                // 是否特色商品
  on_sale?: boolean;                 // 是否促销中
  
  /** 价格范围 */
  price_range?: {                    // 价格范围
    min: string | number;
    max: string | number;
  };
  
  /** 排序 */
  sort_by?: 'date' | 'name' | 'price' | 'sales' | 'rating'; // 排序字段
  sort_order?: 'asc' | 'desc';       // 排序方向
  
  /** 批量操作相关 */
  selected_ids?: number[];           // 选中的商品ID列表
  bulk_action?: string;              // 批量操作类型
}

/**
 * 商品状态枚举
 */
export enum ProductStatus {
  DRAFT = 'draft',           // 草稿
  PENDING = 'pending',       // 待审核
  PRIVATE = 'private',       // 私有
  PUBLISH = 'publish'        // 已发布
}

/**
 * 商品类型枚举
 */
export enum ProductType {
  SIMPLE = 'simple',         // 简单商品
  GROUPED = 'grouped',       // 组合商品
  EXTERNAL = 'external',     // 外部商品
  VARIABLE = 'variable'      // 可变商品
}

/**
 * 库存状态枚举
 */
export enum StockStatus {
  IN_STOCK = 'instock',      // 有库存
  OUT_OF_STOCK = 'outofstock', // 缺货
  ON_BACKORDER = 'onbackorder' // 可预订
}

/**
 * 税收状态枚举
 */
export enum TaxStatus {
  TAXABLE = 'taxable',       // 应税
  SHIPPING = 'shipping',     // 仅运费应税
  NONE = 'none'             // 免税
}

/**
 * 折扣类型枚举
 */
export enum DiscountType {
  PERCENT = 'percent',       // 百分比折扣
  FIXED_CART = 'fixed_cart', // 购物车固定金额折扣
  FIXED_PRODUCT = 'fixed_product' // 商品固定金额折扣
}
