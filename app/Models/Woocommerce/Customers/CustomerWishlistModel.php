<?php

namespace App\Models\Woocommerce\Customers;

use App\Models\BaseModel;
use App\Models\Woocommerce\Customers\CustomerModel;
use App\Models\Woocommerce\Products\ProductModel;
use Illuminate\Database\Eloquent\Model;

class CustomerWishlistModel extends BaseModel
{
    protected $table = 'wc_customer_wishlist';

    // 关闭所有自动填充和时间戳
    public $timestamps = false;
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;


    protected $casts = [
        'customer_id' => 'integer',
        'product_id' => 'integer',
    ];

    /**
     * 条件查询字段
     */
    protected $whereableFields = [
        'customer_id',           // 客户ID
        'product_id',            // 商品ID
    ];

    /**
     * 模糊搜索字段（无）
     */
    protected $searchableFields = [];

    /**
     * 排序字段
     */
    protected $orderableFields = [
        'id',                    // 主键ID
    ];

    /**
     * 关联到客户表
     */
    public function customer()
    {
        return $this->belongsTo(CustomerModel::class, ['customer_id', 'site_id'], ['id', 'site_id']);
    }

    /**
     * 关联到商品表
     */
    public function product()
    {
        return $this->belongsTo(ProductModel::class, ['product_id', 'site_id'], ['id', 'site_id']);
    }
}
