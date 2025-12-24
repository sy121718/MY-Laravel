<?php

namespace App\Models\Woocommerce\Products;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * WooCommerce商品评论模型
 * 对应表：wc_product_reviews
 */
class ProductReviewModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'wc_product_reviews';
    protected $primaryKey = 'id';

    public $timestamps = false;           //  Laravel标准禁用时间戳
    protected $enableTimestamps = false;  //  BaseModel自定义禁用
    
    // 禁用自动填充创建人和更新人
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

    // 主要使用insert操作，不需要批量赋值白名单

    // 查询筛选白名单
    protected $whereableFields = [
        'id', 'product_id', 'reviewer', 'reviewer_email', 'rating', 'status', 'verified', 'date_created'
    ];

    // 排序白名单
    protected $orderableFields = [
        'id', 'product_id', 'rating', 'date_created', 'date_created_gmt', 'created_at', 'updated_at'
    ];

    // 模糊搜索字段
    public $searchableFields = [
        'reviewer', 'reviewer_email', 'review'
    ];

    // 自定义时间戳字段
    protected $timestampFields = [
        'date_created', 'date_created_gmt'
    ];

    // 字段类型转换
    protected $casts = [
        'rating' => 'integer',
        'verified' => 'boolean'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 评论所属商品
     * 注：评论表没有site_id，只能通过product_id关联
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id', 'id')
            ->select(['id', 'site_id', 'name', 'sku', 'average_rating', 'rating_count']);
    }

    // ==================== 虚拟属性 ====================

    /**
     * 是否已审核通过
     */
    public function getIsApprovedAttribute(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * 评分星级显示
     */
    public function getRatingStarsAttribute(): string
    {
        return str_repeat('★', $this->rating) . str_repeat('☆', 5 - $this->rating);
    }
}
