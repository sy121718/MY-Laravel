<?php

namespace App\Models\Woocommerce\Orders;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 订单运费行模型
 *
 * @property int $id 主键ID
 * @property int $order_id 订单ID
 * @property int $wc_shipping_line_id WooCommerce运费行ID
 * @property string $method_title 运费方式标题
 * @property string $method_id 运费方式ID
 * @property string $instance_id 实例ID
 * @property string $total 运费总额
 * @property string $total_tax 运费税额
 * @property array $taxes 税收详情
 * @property string $tax_status 税收状态
 */
class OrderShippingLineModel extends BaseModel
{
    protected $table = 'wc_order_shipping_lines';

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
        'wc_shipping_line_id',   // WooCommerce运费行ID
        'total',                 // 运费总额（支持范围查询）
        'total_tax',             // 运费税额（支持范围查询）
        'tax_status',            // 税收状态（枚举值）
    ];

    // 模糊查询白名单字段
    protected $searchableFields = [
        'method_title',          // 运费方式标题
        'method_id',             // 运费方式ID
        'instance_id',           // 实例ID
    ];

    // 排序白名单字段（只支持数值和时间字段）
    protected $orderableFields = [
        'id',                    // 主键ID
        'total',                 // 运费总额
        'total_tax',             // 运费税额
    ];
    protected $casts = [
        'order_id' => 'integer',
        'wc_shipping_line_id' => 'integer',
        'taxes' => 'array',
    ];

    /**
     * 关联订单
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }

    /**
     * 获取格式化运费总额
     */
    public function getFormattedTotalAttribute(): string
    {
        return number_format((float)$this->total, 2);
    }

    /**
     * 获取格式化运费税额
     */
    public function getFormattedTotalTaxAttribute(): string
    {
        return number_format((float)$this->total_tax, 2);
    }

    /**
     * 获取运费总计（含税）
     */
    public function getTotalWithTaxAttribute(): string
    {
        $total = (float)$this->total + (float)$this->total_tax;
        return number_format($total, 2);
    }
}
