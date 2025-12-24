<?php

namespace App\Models\Woocommerce\Products;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * WooCommerce商品属性模型
 * 对应表：wc_product_attributes
 */
class ProductAttributeModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'wc_product_attributes';
    protected $primaryKey = 'id';

    public $timestamps = false;           //  Laravel标准禁用时间戳
    protected $enableTimestamps = false;  //  BaseModel自定义禁用
    
    // 禁用自动填充创建人和更新人
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

    // 主要使用insert操作，不需要批量赋值白名单

    // 条件查询白名单（用于等值/范围过滤）
    protected $whereableFields = [
        'id',               // 属性ID
        'product_id',       // 商品ID
        'attribute_id',     // WooCommerce属性ID
        'position',         // 位置（支持范围查询）
        'visible',          // 是否可见
        'variation',        // 是否用于变体
    ];

    // 排序白名单字段（用于 ORDER BY）
    protected $orderableFields = [
        'id',               // 属性ID
        'position',         // 位置
        'attribute_id',     // WooCommerce属性ID
    ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected $searchableFields = [
        'name',             // 属性名称
    ];

    // 字段类型转换
    protected $casts = [
        'attribute_id' => 'integer',
        'position' => 'integer',
        'visible' => 'boolean',
        'variation' => 'boolean',
        'options' => 'array'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 属性所属商品
     * 注：属性表没有site_id，只能通过product_id关联
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id', 'id')
            ->select(['id', 'site_id', 'name', 'sku', 'type']);
    }

    // ==================== 虚拟属性 ====================

    /**
     * 获取属性选项字符串
     */
    public function getOptionsStringAttribute(): string
    {
        if (is_array($this->options)) {
            return implode(', ', $this->options);
        }

        return (string)$this->options;
    }

    /**
     * 是否用于变体
     */
    public function getIsVariationAttribute(): bool
    {
        return (bool)$this->variation;
    }
}
