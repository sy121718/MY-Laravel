<?php

namespace App\Models\Woocommerce\Customers;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * WooCommerce客户模型
 */
class CustomerModel extends BaseModel
{
    protected $table = 'wc_customers';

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



    protected $casts = [
        'id' => 'integer',
        'site_id' => 'integer',
        'is_paying_customer' => 'boolean',
        'referrer_id' => 'integer',
        'last_active_time' => 'integer',
        'points_balance' => 'integer',
        'is_guest' => 'boolean',
        'default_password_nag' => 'boolean',
        'order_count' => 'integer',
        'date_created' => 'string',
        'date_modified' => 'string',
    ];

    /**
     * 条件查询字段（支持精确匹配、范围查询、枚举值）
     * 基于 wc_customers 表结构
     */
    protected $whereableFields = [
        'id',                    // 客户ID
        'site_id',               // 站点ID
        'is_paying_customer',    // 是否付费客户
        'source_type',           // 注册来源（枚举值）
        'referrer_id',           // 推荐人ID
        'last_active_time',      // 最后活跃时间（范围查询）
        'order_count',           // 订单数量（范围查询）
        'total_spent',           // 订单总金额（范围查询，动态计算字段）
        'points_balance',        // 积分余额（范围查询）
        'account_level',         // 账户等级
        'is_guest',              // 是否访客
        'preferred_shipping_method',  // 首选配送方式

    ];

    /**
     * 模糊搜索字段（支持LIKE查询）
     */
    protected $searchableFields = [
        'email',                 // 邮箱
        'first_name',            // 名
        'last_name',             // 姓
        'username',              // 用户名
        'referral_code',         // 推荐码
        'referral_origin',       // 推荐来源渠道
    ];

    /**
     * 排序字段（支持ORDER BY）
     * 仅数值和时间字段
     */
    protected $orderableFields = [
        'id',                    // 客户ID
        'last_active_time',      // 最后活跃时间
        'order_count',           // 订单数量
        'points_balance',        // 积分余额
        'total_spent',           // 订单总金额（动态计算字段）
    ];

    /**
     * 支持搜索的关联表配置
     * 用于 whereMultiLike 跨表搜索
     */
    protected $searchableRelations = [
        'billing',               // 搜索账单地址表的姓名等字段
        'shipping',              // 搜索收货地址表的姓名等字段
    ];

    /**
     * 关联站点
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Woocommerce\Site\SiteModel::class, 'site_id')->select(['id', 'site_name', 'site_url']);
    }

    /**
     * 关联账单地址
     */
    public function billing(): HasOne
    {
        return $this->hasOne(\App\Models\Woocommerce\Customers\CustomerBillingModel::class, ['customer_id', 'site_id'], ['id', 'site_id']);
    }

    /**
     * 关联收货地址
     */
    public function shipping(): HasOne
    {
        return $this->hasOne(\App\Models\Woocommerce\Customers\CustomerShippingModel::class, ['customer_id', 'site_id'], ['id', 'site_id']);
    }


    /**
     * 关联心愿单
     */
    public function wishlist(): HasMany
    {
        return $this->hasMany(\App\Models\Woocommerce\Customers\CustomerWishlistModel::class, ['customer_id', 'site_id'], ['id', 'site_id']);
    }

    /**
     * 关联社交分享
     */
    public function socialShares(): HasMany
    {
        return $this->hasMany(\App\Models\Woocommerce\Customers\CustomerSocialShareModel::class, ['customer_id', 'site_id'], ['id', 'site_id']);
    }

    /**
     * 关联第三方账户
     */
    public function externalAccounts(): HasMany
    {
        return $this->hasMany(\App\Models\Woocommerce\Customers\CustomerExternalAccountModel::class, ['customer_id', 'site_id'], ['id', 'site_id']);
    }

    /**
     * 关联订单
     */
    public function orders(): HasMany
    {
        return $this->hasMany(\App\Models\Woocommerce\Orders\OrderModel::class, ['customer_id', 'site_id'], ['id', 'site_id'])->with(['billing','shipping','products']);
    }
    /**
     * 关联订单
     */
    public function allOrders(): HasMany
    {
        return $this->hasMany(\App\Models\Woocommerce\Orders\OrderModel::class, ['customer_id', 'site_id'], ['id', 'site_id'])
            ->select([
                'id', 
                'customer_id', 
                'site_id',
                'status', 
                'currency', 
                'date_created', 
                'total', 
                'discount_total', 
                'shipping_total', 
                'total_tax',
                'number',
                'payment_method_title'
            ])
            ->with([
                'billing',
                'shipping',
                'products'=>function($query){
                    $query->select('order_id', 'product_id', 'product_name', 'quantity', 'unit_price', 'total', 'sku', 'image_url', 'site_id');
                }
            ]);
    }
    
}
