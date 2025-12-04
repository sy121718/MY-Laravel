<?php

namespace App\Models\Woocommerce\Products;

use App\Models\BaseModel;
use App\Models\Woocommerce\Site\SiteModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * WooCommerce分类模型
 * 对应表：wc_categories
 */
class CategoryModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'wc_categories';
    protected $primaryKey = 'id';

    public $timestamps = false;           // ✅ Laravel标准禁用时间戳
    protected $enableTimestamps = false;  // ✅ BaseModel自定义禁用
    
    // 禁用自动填充创建人和更新人
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

    // 主要使用insert操作，不需要批量赋值白名单

    // 条件查询白名单（用于等值/范围过滤）
    protected $whereableFields = [
        'id',               // 分类ID
        'site_id',          // 站点ID
        'parent',           // 父分类ID
        'display',          // 显示类型
        'image_id',         // 分类图片ID
        'menu_order',       // 菜单排序（支持范围查询）
        'count',            // 商品数量（支持范围查询）
    ];

    // 排序白名单字段（用于 ORDER BY）
    protected $orderableFields = [
        'id',               // 分类ID
        'menu_order',       // 菜单排序
        'count',            // 商品数量
        'parent',           // 父分类ID
    ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected $searchableFields = [
        'name',             // 分类名称
        'slug',             // 分类别名
        'description',      // 分类描述
        'image_url',        // 分类图片URL
    ];

    // 字段类型转换
    protected $casts = [
        'parent' => 'integer',
        'image_id' => 'integer',
        'menu_order' => 'integer',
        'count' => 'integer'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 分类所属站点
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(SiteModel::class, 'site_id', 'id')
            ->select(['id', 'site_name', 'site_url']);
    }

    /**
     * 父分类
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(CategoryModel::class, 'parent', 'id')
            ->select(['id', 'name', 'slug']);
    }

    /**
     * 子分类
     */
    public function children(): HasMany
    {
        return $this->hasMany(CategoryModel::class, 'parent', 'id')
            ->select(['id', 'parent', 'name', 'slug', 'count'])
            ->orderBy('menu_order');
    }

    /**
     * 分类下的商品（多对多）
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(ProductModel::class, 'wc_product_categories', 'category_id', 'product_id')
            ->select(['wc_products.id', 'wc_products.name', 'wc_products.sku', 'wc_products.price', 'wc_products.status']);
    }

    // ==================== 虚拟属性 ====================

    /**
     * 是否为顶级分类
     */
    public function getIsTopLevelAttribute(): bool
    {
        return $this->parent == 0;
    }

    /**
     * 获取分类层级路径
     */
    public function getCategoryPathAttribute(): string
    {
        $path = [$this->name];
        $current = $this;

        while ($current->parent > 0 && $current->parent()->exists()) {
            $current = $current->parent;
            array_unshift($path, $current->name);
        }

        return implode(' > ', $path);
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
     * 顶级分类
     */
    public function scopeTopLevel($query)
    {
        return $query->where('parent', 0);
    }

    /**
     * 子分类
     */
    public function scopeChildren($query, int $parentId)
    {
        return $query->where('parent', $parentId);
    }

    /**
     * 有商品的分类
     */
    public function scopeWithProducts($query)
    {
        return $query->where('count', '>', 0);
    }
}
