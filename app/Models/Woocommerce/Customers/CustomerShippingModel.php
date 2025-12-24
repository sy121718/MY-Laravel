<?php

namespace App\Models\Woocommerce\Customers;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 客户收货地址模型
 */
class CustomerShippingModel extends BaseModel
{
    protected $table = 'wc_customer_shipping';

    // 禁用Laravel自动时间戳
    public $timestamps = false;

    // 禁用BaseModel的自动填充功能
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;



    protected $casts = [
        'customer_id' => 'integer',
    ];

    /**
     * 条件查询字段
     */
    protected $whereableFields = [
        'customer_id',           // 客户ID
        'country',               // 国家代码（适合精确匹配）
    ];

    /**
     * 模糊搜索字段
     */
    protected $searchableFields = [
        'first_name',            // 名
        'last_name',             // 姓
        'company',               // 公司
        'address_1',             // 地址1
        'address_2',             // 地址2
        'city',                  // 城市
        'state',                 // 州/省
        'postcode',              // 邮编
        'phone',                 // 电话
    ];

    /**
     * 排序字段
     */
    protected $orderableFields = [
        'id',                    // 主键ID
    ];

    /**
     * 关联客户
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(CustomerModel::class, ['customer_id', 'site_id'], ['id', 'site_id']);
    }


}
