<?php

namespace App\Models\Woocommerce\Orders;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 订单账单地址模型
 *
 * @property int $id 主键ID
 * @property int $order_id 订单ID
 * @property string $first_name 名
 * @property string $last_name 姓
 * @property string $company 公司
 * @property string $address_1 地址1
 * @property string $address_2 地址2
 * @property string $city 城市
 * @property string $state 州/省
 * @property string $postcode 邮编
 * @property string $country 国家代码
 * @property string $email 邮箱
 * @property string $phone 电话
 */
class OrderBillingModel extends BaseModel
{
    protected $table = 'wc_order_billing';

    // 禁用自动时间戳和自动填充
    public $timestamps = false;
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;

    // 禁用批量赋值保护
    protected $guarded = [];

    // 条件查询白名单字段（用于精确匹配和范围查询）
    protected $whereableFields = [
        'order_id',      // 订单ID
        'country',       // 国家代码（适合精确匹配）
    ];

    // 模糊查询白名单字段
    protected $searchableFields = [
        'first_name',    // 名
        'last_name',     // 姓
        'company',       // 公司
        'address_1',     // 地址1
        'address_2',     // 地址2
        'city',          // 城市
        'state',         // 州/省
        'postcode',      // 邮编
        'email',         // 邮箱
        'phone',         // 电话
    ];

    // 排序白名单字段（数值和时间字段）
    protected $orderableFields = [
        'id',            // 主键ID
    ];

    protected $casts = [
        'order_id' => 'integer',
    ];

    /**
     * 关联订单
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }

    /**
     * 获取完整姓名
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /**
     * 获取完整地址
     */
    public function getFullAddressAttribute(): string
    {
        $address = [];

        if (!empty($this->address_1)) {
            $address[] = $this->address_1;
        }

        if (!empty($this->address_2)) {
            $address[] = $this->address_2;
        }

        if (!empty($this->city)) {
            $address[] = $this->city;
        }

        if (!empty($this->state)) {
            $address[] = $this->state;
        }

        if (!empty($this->postcode)) {
            $address[] = $this->postcode;
        }

        if (!empty($this->country)) {
            $address[] = $this->country;
        }

        return implode(', ', $address);
    }
}
