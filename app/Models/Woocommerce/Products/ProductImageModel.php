<?php

namespace App\Models\Woocommerce\Products;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * WooCommerce商品图片模型
 * 对应表：wc_product_images
 */
class ProductImageModel extends BaseModel
{
    // Laravel 基本配置
    protected $table = 'wc_product_images';
    protected $primaryKey = 'id';

    public $timestamps = false;           //  Laravel标准禁用时间戳
    protected $enableTimestamps = false;  //  BaseModel自定义禁用
    
    // 禁用自动填充创建人和更新人
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;

    // 主要使用insert操作，不需要批量赋值白名单

    // 条件查询白名单（用于等值/范围过滤）
    protected $whereableFields = [
        'id',               // 图片ID
        'product_id',       // 商品ID
        'width',            // 图片宽度（支持范围查询）
        'height',           // 图片高度（支持范围查询）
        'is_main',          // 是否主图
        'sort_order',       // 排序序号（支持范围查询）
        'date_created',     // 创建时间（支持范围查询）
        'date_modified',    // 修改时间（支持范围查询）
    ];

    // 排序白名单字段（用于 ORDER BY）
    protected $orderableFields = [
        'id',               // 图片ID
        'sort_order',       // 排序序号
        'width',            // 图片宽度
        'height',           // 图片高度
        'created_at',       // 创建时间
        'updated_at',       // 更新时间
        'date_created',     // WooCommerce创建时间
        'date_modified',    // WooCommerce修改时间
    ];

    // 模糊查询白名单字段（用于 LIKE 搜索）
    protected $searchableFields = [
        'name',             // 图片名称
        'alt',              // 图片Alt文本
        'src',              // 图片URL地址
    ];

    // 自定义时间戳字段（WooCommerce格式）
    protected $timestampFields = [
        'date_created', 'date_modified'
    ];

    // 字段类型转换
    protected $casts = [
        'width' => 'integer',
        'height' => 'integer',
        'is_main' => 'boolean',
        'sort_order' => 'integer'
    ];

    // ==================== 关联关系定义 ====================

    /**
     * 图片所属商品
     * 注：图片表没有site_id，只能通过product_id关联
     * 由于wc_products表有unique_product_site(id, site_id)索引
     * 同一个product_id在不同网站是不同的商品，但图片表无法区分
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id', 'id')
            ->select(['id', 'site_id', 'name', 'sku', 'type']);
    }

    // ==================== 虚拟属性 ====================

    /**
     * 获取图片尺寸信息
     */
    public function getDimensionsAttribute(): string
    {
        if ($this->width && $this->height) {
            return $this->width . 'x' . $this->height;
        }
        return '';
    }


}
