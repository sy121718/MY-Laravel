<?php

namespace App\Models\Woocommerce\Orders;

use App\Models\BaseModel;
use App\Models\Woocommerce\Site\SiteModel;
use App\Models\Woocommerce\Customers\CustomerModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;


// 订单相关模型
use App\Models\Woocommerce\Orders\OrderBillingModel;
use App\Models\Woocommerce\Orders\OrderShippingModel;
use App\Models\Woocommerce\Orders\OrderProductModel;
use App\Models\Woocommerce\Orders\OrderTaxLineModel;
use App\Models\Woocommerce\Orders\OrderShippingLineModel;
use App\Models\Woocommerce\Orders\OrderFeeLineModel;
use App\Models\Woocommerce\Orders\OrderCouponLineModel;
use App\Models\Woocommerce\Orders\OrderRefundModel;
use Illuminate\Support\Facades\DB;


class OrderModel extends BaseModel
{
    protected $table = 'wc_orders';

    // 使用WooCommerce原始ID作为主键
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'int';

    // 禁用Laravel自动时间戳
    public $timestamps = false;

    // 禁用BaseModel的自动填充
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;

    // 禁用批量赋值保护
    protected $guarded = [];

    // 条件查询白名单（用于等值/范围过滤）
    protected $whereableFields = [
        // 基础信息
        'site_id',           // 站点ID
        'parent_id',         // 父订单ID
        'status',            // 订单状态
        'customer_id',       // 客户ID
        'currency',          // 货币
        'version',           // WooCommerce版本
        'prices_include_tax', // 价格是否含税

        // 时间字段（支持范围查询）
        'date_created',      // 创建时间
        'date_modified',     // 修改时间
        'date_paid',         // 支付时间
        'date_completed',    // 完成时间
        'date_created_gmt',  // 创建时间GMT
        'date_modified_gmt', // 修改时间GMT
        'date_paid_gmt',     // 支付时间GMT
        'date_completed_gmt', // 完成时间GMT

        // 金额字段（支持范围查询）
        'total',             // 订单总额
        'discount_total',    // 折扣总额
        'discount_tax',      // 折扣税额
        'shipping_total',    // 运费总额
        'shipping_tax',      // 运费税额
        'cart_tax',          // 购物车税额
        'total_tax',         // 税额总计

        // 支付相关（只保留枚举类字段）
        'payment_method',    // 支付方式

        // 订单来源分析
        'created_via',       // 创建方式
        'source_type',       // 来源类型：utm,typein,referral
        'utm_source',        // UTM来源：ig,fb,google,direct等
        'utm_medium',        // UTM媒介：paid,organic,email,social等
        'utm_campaign',      // UTM活动ID或名称
        'utm_content',       // UTM内容标识
        'utm_term',          // UTM关键词
        'device_type',       // 设备类型：Desktop,Mobile,Tablet
        'session_pages',     // 会话页面数

        // 订单状态
        'needs_payment',     // 是否需要支付
        'needs_processing',  // 是否需要处理
    ];

    // 排序白名单字段（用于 ORDER BY）
    protected $orderableFields = [
        'id',                // 订单ID
        'date_created',      // 创建时间
        'date_paid',         // 支付时间
        'date_completed',    // 完成时间
        'total',             // 订单总额
    ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected $searchableFields = [
        'number',                    // 订单号
        'order_key',                 // 订单密钥
        'payment_method_title',      // 支付方式标题
        'transaction_id',            // 交易ID
        'customer_note',             // 客户备注
        'customer_ip_address',       // 客户IP地址
        'customer_user_agent',       // 客户用户代理
        'cart_hash',                 // 购物车哈希
    ];

    // 关联配置（新增，只需1行！）
    // 只需定义哪些关联支持搜索即可，字段白名单自动从关联模型读取！
    protected $searchableRelations = ['customer', 'billing', 'shipping', 'products'];

    protected $casts = [
        'site_id' => 'integer',
        'parent_id' => 'integer',
        'customer_id' => 'integer',
        'prices_include_tax' => 'boolean',
        'is_editable' => 'boolean',
        'needs_payment' => 'boolean',
        'needs_processing' => 'boolean',

    ];

    /**
     * 关联站点
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(SiteModel::class, 'site_id')
            ->select(['id', 'site_name', 'site_url', 'api_url', 'status']);
    }

    /**
     * 关联客户
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(CustomerModel::class, 'customer_id')->select(['id', 'first_name', 'last_name', 'email']);
    }

    /**
     * 关联父订单
     */
    public function parentOrder(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * 关联子订单
     */
    public function childOrders(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * 关联订单账单地址
     */
    public function billing(): HasOne
    {
        return $this->hasOne(OrderBillingModel::class, 'order_id');
    }

    /**
     * 关联订单收货地址
     */
    public function shipping(): HasOne
    {
        return $this->hasOne(OrderShippingModel::class, 'order_id');
    }
    public function demo()
    {
        // 正确写法：foreignKeys = order_products 对应列, localKeys = orders 对应列
        return $this->hasMany(OrderProductModel::class, ['order_id','site_id'], ['id','site_id'])
            ->select([
                'id',
                'order_id',
                'product_id',
                'variation_id',
                'product_name',
                'sku',
                'quantity',
                'total',
                'site_id',
            ]);
    }
    /**
     * 关联订单商品
     */
    public function products(): HasMany
    {
        return $this->hasMany(OrderProductModel::class, 'order_id', 'id')
            ->with(['product' => function($query) {
                $query->select(['id', 'name', 'sku','daily_views','site_id']);
            }])
            ->select([
                'id',
                'order_id',
                'product_id',
                'variation_id',
                'product_name',
                'sku',
                'quantity',
                'total',
                'site_id',
            ]);
    }
        /**
     * 关联订单商品
     */
    public function order_detail(): HasMany
    {
        return $this->hasMany(OrderProductModel::class, 'order_id', 'id')
            ->select([
                'id',
                'order_id',
                'product_id',
                'variation_id',
                'product_name',
                'sku',
                'quantity',
                'total',
                'site_id',
                'meta_data'
            ]);
    }


    /**
     * 关联订单税收行
     */
    public function taxLines(): HasMany
    {
        return $this->hasMany(OrderTaxLineModel::class, 'order_id');
    }

    /**
     * 关联订单运费行
     */
    public function shippingLines(): HasMany
    {
        return $this->hasMany(OrderShippingLineModel::class, 'order_id');
    }

    /**
     * 关联订单费用行
     */
    public function feeLines(): HasMany
    {
        return $this->hasMany(OrderFeeLineModel::class, 'order_id');
    }

    /**
     * 关联订单优惠券行
     */
    public function couponLines(): HasMany
    {
        return $this->hasMany(OrderCouponLineModel::class, 'order_id');
    }

    /**
     * 关联订单退款
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(OrderRefundModel::class, 'order_id');
    }



    /**
     * 获取订单总额（统一为数字类型，保留原始小数）
     */
    public function getTotalAttribute($value)
    {
        if (!is_numeric($value)) {
            return '[订单总额格式错误]';
        }

        return (float) $value;
    }

    /**
     * 获取格式化的订单总额
     */
    public function getFormattedTotalAttribute(): string
    {
        return $this->currency_symbol . number_format((float)$this->getOriginal('total'), 2);
    }

    /**
     * 判断订单是否已支付
     */
    public function isPaid(): bool
    {
        return !empty($this->date_paid) || in_array($this->status, ['processing', 'completed']);
    }

    /**
     * 判断订单是否已完成
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * 判断订单是否可编辑
     */
    public function isEditable(): bool
    {
        return (bool)$this->is_editable;
    }
}
