<?php

namespace App\Models\Woocommerce\Products;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * WooCommerce商品分类关联模型
 * 对应表：wc_product_categories
 */
class ProductCategoryModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'wc_product_categories';
    protected $primaryKey = 'id';

    public $timestamps = false;           //  Laravel标准禁用时间戳
    protected $enableTimestamps = false;  //  BaseModel自定义禁用
    
    // 禁用自动填充创建人和更新人
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

    // 只有创建时间，没有更新时间
    const UPDATED_AT = null;

    // 主要使用insert操作，不需要批量赋值白名单

    // 查询筛选白名单
    protected $whereableFields = [
        'id', 'product_id', 'category_id', 'created_at'
    ];

    // 排序白名单
    protected $orderableFields = [
        'id', 'product_id', 'category_id', 'created_at'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 关联到商品
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id', 'id')
            ->select(['id', 'name', 'sku', 'type']);
    }

    /**
     * 关联到分类
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoryModel::class, 'category_id', 'id')
            ->select(['id', 'name', 'slug']);
    }

    // ==================== 查询作用域 ====================

    /**
     * 按商品筛选
     */
    public function scopeByProduct($query, int $productId)
    {
        return $query->where('product_id', $productId);
    }

    /**
     * 按分类筛选
     */
    public function scopeByCategory($query, int $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }
}
