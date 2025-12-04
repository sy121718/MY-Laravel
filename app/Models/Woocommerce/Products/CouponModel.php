<?php

namespace App\Models\Woocommerce\Products;

use App\Models\BaseModel;
use App\Models\Woocommerce\Site\SiteModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * WooCommerce优惠券模型
 * 对应表：wc_coupons
 */
class CouponModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'wc_coupons';
    protected $primaryKey = 'id';

    public $timestamps = false;           // ✅ Laravel标准禁用时间戳
    protected $enableTimestamps = false;  // ✅ BaseModel自定义禁用
    
    // 禁用自动填充创建人和更新人
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

    // 主要使用insert操作，不需要批量赋值白名单

    // 查询筛选白名单
    protected $whereableFields = [
        'id', 'site_id', 'code', 'discount_type', 'amount', 'usage_count', 'individual_use',
        'free_shipping', 'exclude_sale_items', 'date_expires'
    ];

    // 排序白名单
    protected $orderableFields = [
        'id', 'code', 'amount', 'usage_count', 'date_expires', 'created_at', 'updated_at'
    ];

    // 模糊搜索字段
    public $searchableFields = [
        'code', 'description'
    ];

    // 自定义时间戳字段
    protected $timestampFields = [
        'date_created', 'date_modified'
    ];

    // 字段类型转换
    protected $casts = [
        'usage_count' => 'integer',
        'individual_use' => 'boolean',
        'usage_limit' => 'integer',
        'usage_limit_per_user' => 'integer',
        'limit_usage_to_x_items' => 'integer',
        'free_shipping' => 'boolean',
        'exclude_sale_items' => 'boolean',
        'email_restrictions' => 'array',
        'product_ids' => 'array',
        'excluded_product_ids' => 'array',
        'product_categories' => 'array',
        'excluded_product_categories' => 'array'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 优惠券所属站点
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(SiteModel::class, 'site_id', 'id')
            ->select(['id', 'site_name', 'site_url']);
    }

    // ==================== 虚拟属性 ====================

    /**
     * 是否已过期
     */
    public function getIsExpiredAttribute(): bool
    {
        if (!$this->date_expires) {
            return false;
        }

        return strtotime($this->date_expires) < time();
    }

    /**
     * 是否达到使用限制
     */
    public function getIsUsageLimitReachedAttribute(): bool
    {
        if (!$this->usage_limit) {
            return false;
        }

        return $this->usage_count >= $this->usage_limit;
    }

    /**
     * 优惠券状态
     */
    public function getStatusAttribute(): string
    {
        if ($this->is_expired) {
            return 'expired';
        }

        if ($this->is_usage_limit_reached) {
            return 'used_up';
        }

        return 'active';
    }
}
