<?php

namespace App\Models\Woocommerce\Customers;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 客户账单地址模型
 */
class CustomerBillingModel extends BaseModel
{
    protected $table = 'wc_customer_billing';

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
        'email',                 // 邮箱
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

    /**
     * 获取完整地址
     */
    public function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address_1,
            $this->address_2,
            $this->city,
            $this->state,
            $this->postcode,
            $this->country
        ]);

        return implode(', ', $parts);
    }

    /**
     * 获取全名
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }
}
