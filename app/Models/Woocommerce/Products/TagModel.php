<?php

namespace App\Models\Woocommerce\Products;

use App\Models\BaseModel;
use App\Models\Woocommerce\Site\SiteModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * WooCommerce标签模型
 * 对应表：wc_tags
 */
class TagModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'wc_tags';
    protected $primaryKey = 'id';

    public $timestamps = false;           //  Laravel标准禁用时间戳
    protected $enableTimestamps = false;  //  BaseModel自定义禁用
    
    // 禁用自动填充创建人和更新人
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

    // 主要使用insert操作，不需要批量赋值白名单

    // 条件查询白名单（用于等值/范围过滤）
    protected $whereableFields = [
        'id',               // 标签ID
        'site_id',          // 站点ID
        'count',            // 使用该标签的商品数量（支持范围查询）
    ];

    // 排序白名单字段（用于 ORDER BY）
    protected $orderableFields = [
        'id',               // 标签ID
        'count',            // 商品数量
        'created_at',       // 创建时间
        'updated_at',       // 更新时间
    ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected $searchableFields = [
        'name',             // 标签名称
        'slug',             // 标签别名
        'description',      // 标签描述
    ];

    // 字段类型转换
    protected $casts = [
        'count' => 'integer'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 标签所属站点
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(SiteModel::class, 'site_id', 'id')
            ->select(['id', 'site_name', 'site_url']);
    }

    /**
     * 标签下的商品（多对多）
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(ProductModel::class, 'wc_product_tags', 'tag_id', 'product_id')
            ->select(['wc_products.id', 'wc_products.name', 'wc_products.sku', 'wc_products.price', 'wc_products.status']);
    }

    // ==================== 查询作用域 ====================

    /**
     * 按站点筛选
     */
    public function scopeBySite($query, int $siteId)
    {
        return $query->where('site_id', $siteId);
    }

    /**
     * 有商品的标签
     */
    public function scopeWithProducts($query)
    {
        return $query->where('count', '>', 0);
    }

    /**
     * 热门标签（按商品数量排序）
     */
    public function scopePopular($query, int $limit = 10)
    {
        return $query->orderBy('count', 'desc')->limit($limit);
    }
}
