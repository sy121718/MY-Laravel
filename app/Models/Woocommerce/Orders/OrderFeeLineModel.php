<?php

namespace App\Models\Woocommerce\Orders;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 订单费用行模型
 *
 * @property int $id 主键ID
 * @property int $order_id 订单ID
 * @property int $wc_fee_line_id WooCommerce费用行ID
 * @property string $name 费用名称
 * @property string $tax_class 税收类别
 * @property string $tax_status 税收状态
 * @property string $total 费用总额
 * @property string $total_tax 费用税额
 * @property array $taxes 税收详情
 */
class OrderFeeLineModel extends BaseModel
{
    protected $table = 'wc_order_fee_lines';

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
        'wc_fee_line_id',        // WooCommerce费用行ID
        'tax_class',             // 税收类别
        'tax_status',            // 税收状态
        'total',                 // 费用总额（支持范围查询）
        'total_tax',             // 费用税额（支持范围查询）
    ];

    // 模糊查询白名单字段
    protected $searchableFields = [
        'name',                  // 费用名称
    ];

    // 排序白名单字段（只支持数值和时间字段）
    protected $orderableFields = [
        'id',                    // 主键ID
        'total',                 // 费用总额
        'total_tax',             // 费用税额
    ];

    protected $casts = [
        'order_id' => 'integer',
        'wc_fee_line_id' => 'integer',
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
     * 获取格式化费用总额
     */
    public function getFormattedTotalAttribute(): string
    {
        return number_format((float)$this->total, 2);
    }

    /**
     * 获取格式化费用税额
     */
    public function getFormattedTotalTaxAttribute(): string
    {
        return number_format((float)$this->total_tax, 2);
    }

    /**
     * 获取费用总计（含税）
     */
    public function getTotalWithTaxAttribute(): string
    {
        $total = (float)$this->total + (float)$this->total_tax;
        return number_format($total, 2);
    }
}
