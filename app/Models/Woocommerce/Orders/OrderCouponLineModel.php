<?php

namespace App\Models\Woocommerce\Orders;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 订单优惠券行模型
 *
 * @property int $id 主键ID
 * @property int $order_id 订单ID
 * @property int $wc_coupon_line_id WooCommerce优惠券行ID
 * @property string $code 优惠券代码
 * @property string $discount 折扣金额
 * @property string $discount_tax 折扣税额
 */
class OrderCouponLineModel extends BaseModel
{
    protected $table = 'wc_order_coupon_lines';

    // 禁用自动时间戳和自动填充
    public $timestamps = false;
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;

    // 禁用批量赋值保护
    protected $guarded = [];

    // 条件查询白名单字段（支持范围查询：字段名_min/字段名_max）
    protected $whereableFields = [
        'order_id',           // 订单ID
        'wc_coupon_line_id',  // WooCommerce优惠券行ID
        'discount',           // 折扣金额（支持范围查询）
        'discount_tax',       // 折扣税额（支持范围查询）
    ];

    // 模糊查询白名单字段
    protected $searchableFields = [
        'code',              // 优惠券代码
    ];

    // 排序白名单字段（只支持数值和时间字段）
    protected $orderableFields = [
        'id',                // 主键ID
        'discount',          // 折扣金额
        'discount_tax',      // 折扣税额
    ];

    protected $casts = [
        'order_id' => 'integer',
        'wc_coupon_line_id' => 'integer',
    ];

    /**
     * 关联订单
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }

    /**
     * 获取格式化折扣金额
     */
    public function getFormattedDiscountAttribute(): string
    {
        return number_format((float)$this->discount, 2);
    }

    /**
     * 获取格式化折扣税额
     */
    public function getFormattedDiscountTaxAttribute(): string
    {
        return number_format((float)$this->discount_tax, 2);
    }

    /**
     * 获取折扣总计（含税）
     */
    public function getTotalDiscountAttribute(): string
    {
        $total = (float)$this->discount + (float)$this->discount_tax;
        return number_format($total, 2);
    }
}
