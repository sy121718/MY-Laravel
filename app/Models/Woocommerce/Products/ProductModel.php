<?php

namespace App\Models\Woocommerce\Products;

use App\Models\BaseModel;
use App\Models\Woocommerce\Orders\OrderProductModel;
use App\Models\Woocommerce\Orders\OrderModel;
use App\Models\Woocommerce\Site\SiteModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use function Laravel\Prompts\select;

/**
 * WooCommerce商品模型
 * 对应表：wc_products
 */
class ProductModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'wc_products';
    protected $primaryKey = 'pid';

    // 禁用Laravel自动时间戳，使用WooCommerce原生时间戳
    public $timestamps = false;           //  Laravel标准禁用时间戳
    protected $enableTimestamps = false;  //  BaseModel自定义禁用

    // 禁用自动填充创建人和更新人
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

    // 批量赋值白名单 - 对应数据库表字段（与 wc_products 表完全一致）
    protected $fillable = [
        'id', 'site_id', 'name', 'slug', 'permalink', 'date_created', 'date_created_gmt',
        'date_modified', 'date_modified_gmt', 'type', 'status', 'featured',
        'description', 'short_description', 'sku', 'price', 'regular_price', 'sale_price',
        'date_on_sale_from', 'date_on_sale_from_gmt', 'date_on_sale_to',
        'date_on_sale_to_gmt', 'on_sale', 'purchasable', 'total_sales',
        'virtual', 'downloadable', 'download_limit', 'download_expiry',
        'external_url', 'button_text', 'tax_status', 'tax_class',
        'manage_stock', 'stock_quantity', 'backorders', 'backorders_allowed',
        'backordered', 'low_stock_amount', 'sold_individually', 'weight',
        'shipping_required', 'shipping_taxable',
        'shipping_class', 'shipping_class_id', 'reviews_allowed',
        'average_rating', 'rating_count', 'upsell_ids', 'cross_sell_ids',
        'parent_id', 'purchase_note', 'menu_order', 'variations',
        'related_ids', 'grouped_products', 'default_attributes', 'has_options','daily_views',
    ];

    // 条件查询白名单（用于等值/范围过滤）- 基于 wc_products 表结构
    protected $whereableFields = [
        // 基础信息
        'id',                   // 商品ID
        'site_id',              // 站点ID
        'type',                 // 商品类型 (simple,variable,grouped,external)
        'status',               // 商品状态 (publish,draft,private)
        'featured',             // 是否特色商品
        'catalog_visibility',   // 目录可见性
        'parent_id',            // 父商品ID

        // 价格相关（支持范围查询）
        'price',                // 价格
        'regular_price',        // 常规价格
        'sale_price',           // 促销价格
        'on_sale',              // 是否促销中
        'purchasable',          // 是否可购买
        'date_on_sale_from',    // 促销开始时间
        'date_on_sale_to',      // 促销结束时间

        // 库存管理
        'manage_stock',         // 是否管理库存
        'stock_quantity',       // 库存数量（支持范围查询）
        'backorders',           // 缺货订购策略
        'backorders_allowed',   // 是否允许缺货订购
        'backordered',          // 是否缺货中
        'low_stock_amount',     // 低库存阈值
        'sold_individually',    // 是否单独销售

        // 商品属性
        'virtual',              // 是否虚拟商品
        'downloadable',         // 是否可下载
        'download_limit',       // 下载次数限制
        'download_expiry',      // 下载过期天数
        'tax_status',           // 税收状态
        'tax_class',            // 税收类别

        // 物理属性（支持范围查询）
        'weight',               // 重量
        'length',               // 长度
        'width',                // 宽度
        'height',               // 高度

        // 运输相关
        'shipping_required',    // 是否需要运输
        'shipping_taxable',     // 运费是否征税
        'shipping_class_id',    // 运输类别ID

        // 评价相关
        'reviews_allowed',      // 是否允许评论
        'average_rating',       // 平均评分（支持范围查询）
        'rating_count',         // 评分数量（支持范围查询）

        // 销售统计（支持范围查询）
        'total_sales',          // 总销量

        // 时间字段（支持范围查询）
        'date_created',         // 创建时间
        'date_modified',        // 修改时间
        'date_created_gmt',     // 创建时间GMT
        'date_modified_gmt',    // 修改时间GMT
    ];

    // 排序白名单字段（用于 ORDER BY）- 数值和时间字段
    protected $orderableFields = [
        'id',                   // 商品ID
        'date_created',         // 创建时间
        'date_modified',        // 修改时间
        'price',                // 价格
        'regular_price',        // 常规价格
        'sale_price',           // 促销价格
        'total_sales',          // 总销量
        'average_rating',       // 平均评分
        'rating_count',         // 评分数量
        'stock_quantity',       // 库存数量
        'menu_order',           // 菜单排序
        'weight',               // 重量
    ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected $searchableFields = [
        'name',                 // 商品名称
        'slug',                 // 商品别名
        'description',          // 商品描述
        'sku',                  // SKU
        'external_url',         // 外部链接
        'button_text',          // 按钮文本
        'purchase_note',        // 购买备注
        'shipping_class',       // 运输类别
    ];


    // 字段类型转换（基于实际数据库字段）
    protected $casts = [
        // JSON字段
        'upsell_ids' => 'array',
        'cross_sell_ids' => 'array',
        'variations' => 'array',
        'related_ids' => 'array',
        'grouped_products' => 'array',
        'default_attributes' => 'array',
        'daily_views' => 'array',

        // 数值字段
        'total_sales' => 'integer',
        'download_limit' => 'integer',
        'download_expiry' => 'integer',
        'stock_quantity' => 'integer',
        'low_stock_amount' => 'integer',
        'shipping_class_id' => 'integer',
        'rating_count' => 'integer',
        'parent_id' => 'integer',
        'menu_order' => 'integer',

        // 布尔字段
        'featured' => 'boolean',
        'on_sale' => 'boolean',
        'purchasable' => 'boolean',
        'virtual' => 'boolean',
        'downloadable' => 'boolean',
        'manage_stock' => 'boolean',
        'backorders_allowed' => 'boolean',
        'backordered' => 'boolean',
        'sold_individually' => 'boolean',
        'shipping_required' => 'boolean',
        'shipping_taxable' => 'boolean',
        'reviews_allowed' => 'boolean',
        'has_options' => 'boolean',

    ];

    // ==================== 关联关系定义 ====================

    /**
     * 商品所属站点
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(SiteModel::class, 'site_id', 'id')
            ->select(['id', 'site_name', 'site_url']);
    }

    /**
     * 商品图片
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImageModel::class, 'product_id', 'id')
            ->orderBy('sort_order');
    }

    /**
     * 主图片
     */
    public function mainImage(): HasMany
    {
        return $this->hasMany(ProductImageModel::class, 'product_id', 'id')
            ->where('is_main', 1)
            ->orderBy('sort_order');
    }

    /**
     * 商品分类（多对多）
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(CategoryModel::class, 'wc_product_categories', 'product_id', 'category_id')
            ->select(['wc_categories.id', 'wc_categories.name', 'wc_categories.slug']);
    }

    /**
     * 商品标签（多对多）
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(TagModel::class, 'wc_product_tags', 'product_id', 'tag_id')
            ->select(['wc_tags.id', 'wc_tags.name', 'wc_tags.slug']);
    }

    /**
     * 商品属性
     */
    public function attributes(): HasMany
    {
        return $this->hasMany(ProductAttributeModel::class, 'product_id', 'id')
            ->orderBy('position');
    }

    /**
     * 商品评论
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReviewModel::class, 'product_id', 'id')
            ->where('status', 'approved')
            ->orderBy('date_created', 'desc');
    }

    /**
     * 父商品（用于变体商品）
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, ['parent_id', 'site_id'], ['id', 'site_id'])
            ->select(['id', 'site_id', 'name', 'sku', 'type']);
    }

    /**
     * 子商品/变体商品
     */
    public function variations(): HasMany
    {
        return $this->hasMany(ProductModel::class, ['parent_id', 'site_id'], ['id', 'site_id'])
            ->select(['id', 'parent_id', 'site_id', 'name', 'sku', 'type', 'price', 'status']);
    }

    /**
     * 订单商品关联
     */
    public function orderProducts(): HasMany
    {
        return $this->hasMany(OrderProductModel::class, ['product_id', 'site_id'], ['id', 'site_id'])->select('order_id', 'product_id', 'site_id');
    }

 /**
     * 订单商品关联
     */
    public function orderProductsBySku(): HasMany
    {
        return $this->hasMany(OrderProductModel::class, ['sku', 'site_id'], ['sku', 'site_id']);
    }

        /**
     * 订单商品关联（通过 product_id 匹配）
     */
    public function orders(): HasMany
    {
        return $this->hasMany(OrderProductModel::class, ['product_id', 'site_id'], ['id', 'site_id'])
            ->select('id', 'order_id', 'product_id', 'site_id', 'quantity', 'unit_price', 'total', 'sku', 'product_name', 'meta_data');
    }

    /**
     * 订单商品关联（通过 SKU 匹配，用于变体商品）
     * 订单商品中间表的 sku 字段与变体商品的 sku 字段匹配
     */
    public function ordersBySku(): HasMany
    {
        return $this->hasMany(OrderProductModel::class, ['sku', 'site_id'], ['sku', 'site_id'])
            ->select('id', 'order_id','site_id', 'product_id', 'quantity', 'unit_price', 'total', 'sku', 'product_name', 'meta_data');
    }




    /**
     * 通过 SKU 关联到订单（去重后的订单列表）
     * 商品 -> 订单商品中间表（通过 SKU）-> 订单
     * 过滤条件：订单的 site_id 必须与商品的 site_id 相同
     *
     * 使用 join 方式实现
     */
    /*
    public function product_orders(): HasManyThrough
    {
        $orderTable = (new OrderModel())->getTable();
        $productTable = $this->getTable();

        return $this->hasManyThrough(
            OrderModel::class,           // 最终目标模型：订单
            OrderProductModel::class,    // 中间模型：订单商品
            'sku',                       // 中间表的外键（订单商品表的 sku）
            'id',                        // 目标表的主键（订单表的 id）
            'sku',                       // 当前表的主键（商品表的 sku）
            'order_id'                   // 中间表关联到目标表的外键（订单商品表的 order_id）
        )
        ->whereHas('order', function($query) {
            $query->whereColumn('site_id', 'wc_products.site_id');
        })
        ->select([
            "{$orderTable}.id",
            "{$orderTable}.total",
            "{$orderTable}.site_id",
            "{$orderTable}.created_via",
            "{$orderTable}.date_created",
            "{$orderTable}.date_modified",
            "{$orderTable}.status",
            "{$orderTable}.currency"
        ])
        ->with('order_detail')  // 自动加载订单的所有明细（订单商品）
        ->distinct();        // 去重，因为一个订单可能包含多个相同 SKU 的商品
    }
    */

    /**
     * 通过 SKU 关联到订单（使用 join 方式）
     */
    public function product_orders()
    {
        $productTable = $this->getTable();
        $orderTable = (new OrderModel())->getTable();
        $orderProductTable = (new OrderProductModel())->getTable();

        return static::query()
            ->from("{$productTable} as wp")
            ->join("{$orderProductTable} as op", function ($join) {
                $join->on('op.sku', '=', 'wp.sku');
            })
            ->join("{$orderTable} as o", function ($join) {
                $join->on('op.order_id', '=', 'o.id')
                    ->on('wp.site_id', '=', 'o.site_id');
            })
            ->where('wp.pid', $this->getKey())
            ->select([
                'op.id as order_product_id',
                'op.order_id',
                'op.product_id',
                'op.sku',
                'op.quantity',
                'op.total',
                'op.meta_data',
                'o.id as order_id',
                'o.status',
                'o.currency',
                'o.total as order_total',
                'o.created_via',
                'o.date_created',
                'o.date_modified',
            ])
            ->limit(10)
            ->get();
    }

    public function siteSkuConfig(): HasOne
    {
        return $this->hasOne(SiteModel::class, 'site_id', 'site_id')
            ->select('sku_config');
    }


    // ==================== 虚拟属性 ====================

    /**
     * 获取商品价格（转换为整数）
     */
    public function getPriceAttribute($value)
    {
        // 如果值已经是整数，直接返回
        if (is_int($value)) {
            return $value;
        }

        // 如果值为空或null，返回0
        if (empty($value)) {
            return 0;
        }

        // 将字符串转换为整数（去掉小数部分）
        return (int)round((float)$value);
    }

    /**
     * 获取当前价格（促销价优先）
     */
    public function getCurrentPriceAttribute(): float
    {
        $salePrice = $this->getOriginal('sale_price') ?? 0;
        $regularPrice = $this->getOriginal('regular_price') ?? 0;
        return $this->on_sale && $salePrice > 0 ? (float)$salePrice : (float)$regularPrice;
    }

    /**
     * 获取库存状态
     */
    public function getStockStatusAttribute(): string
    {
        if (!$this->manage_stock) {
            return 'instock';
        }

        if ($this->stock_quantity <= 0) {
            return $this->backorders_allowed ? 'onbackorder' : 'outofstock';
        }

        if ($this->low_stock_amount && $this->stock_quantity <= $this->low_stock_amount) {
            return 'lowstock';
        }

        return 'instock';
    }

    /**
     * 是否为变体商品
     */
    public function getIsVariationAttribute(): bool
    {
        return $this->parent_id > 0;
    }

    /**
     * 是否为可变商品
     */
    public function getIsVariableAttribute(): bool
    {
        return $this->type === 'variable';
    }

}
