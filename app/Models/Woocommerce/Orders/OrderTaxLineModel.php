<?php

namespace App\Models\Woocommerce\Orders;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 订单税收行模型
 *
 * @property int $id 主键ID
 * @property int $order_id 订单ID
 * @property int $wc_tax_line_id WooCommerce税收行ID
 * @property string $rate_code 税率代码
 * @property int $rate_id 税率ID
 * @property string $label 标签
 * @property int $compound 是否复合税
 * @property string $tax_total 税额总计
 * @property string $shipping_tax_total 运费税额
 */
class OrderTaxLineModel extends BaseModel
{
    protected $table = 'wc_order_tax_lines';

    // 禁用自动时间戳和自动填充
    public $timestamps = false;
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;

    // 禁用批量赋值保护
    protected $guarded = [];

    // 条件查询白名单字段（支持范围查询：字段名_min/字段名_max）
    protected $whereableFields = [
        'order_id',              // 订单ID
        'wc_tax_line_id',        // WooCommerce税收行ID
        'rate_id',               // 税率ID
        'compound',              // 是否复合税
        'tax_total',             // 税额总计（支持范围查询）
        'shipping_tax_total',    // 运费税额（支持范围查询）
    ];

    // 模糊查询白名单字段
    protected $searchableFields = [
        'rate_code',            // 税率代码
        'label',                // 标签
    ];

    // 排序白名单字段（只支持数值和时间字段）
    protected $orderableFields = [
        'id',                   // 主键ID
        'tax_total',            // 税额总计
        'shipping_tax_total',   // 运费税额
    ];

    protected $casts = [
        'order_id' => 'integer',
        'wc_tax_line_id' => 'integer',
        'rate_id' => 'integer',
        'compound' => 'boolean',
    ];

    /**
     * 关联订单
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }

    /**
     * 获取格式化税额总计
     */
    public function getFormattedTaxTotalAttribute(): string
    {
        return number_format((float)$this->tax_total, 2);
    }

    /**
     * 获取格式化运费税额
     */
    public function getFormattedShippingTaxTotalAttribute(): string
    {
        return number_format((float)$this->shipping_tax_total, 2);
    }
}
