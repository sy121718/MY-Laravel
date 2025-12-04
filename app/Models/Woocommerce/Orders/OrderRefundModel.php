<?php

namespace App\Models\Woocommerce\Orders;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 订单退款模型
 *
 * @property int $id 主键ID
 * @property int $order_id 订单ID
 * @property int $wc_refund_id WooCommerce退款ID
 * @property string $date_created 创建时间
 * @property string $date_created_gmt 创建时间(GMT)
 * @property string $amount 退款金额
 * @property string $reason 退款原因
 * @property int $refunded_by 退款操作人
 */
class OrderRefundModel extends BaseModel
{
    protected $table = 'wc_order_refunds';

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
        'wc_refund_id',          // WooCommerce退款ID
        'amount',                // 退款金额（支持范围查询）
        'refunded_by',           // 退款操作人
        'date_created',          // 创建时间（支持范围查询）
        'date_created_gmt',      // 创建时间GMT（支持范围查询）
    ];

    // 模糊查询白名单字段
    protected $searchableFields = [
        'reason',                // 退款原因
    ];

    // 排序白名单字段（数值和时间字段）
    protected $orderableFields = [
        'id',                    // 主键ID
        'amount',                // 退款金额
        'date_created',          // 创建时间
        'date_created_gmt',      // 创建时间GMT
    ];

    protected $casts = [
        'order_id' => 'integer',
        'wc_refund_id' => 'integer',
        'refunded_by' => 'integer',
        'date_created' => 'datetime',
        'date_created_gmt' => 'datetime',
    ];

    /**
     * 关联订单
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }

    /**
     * 获取格式化退款金额
     */
    public function getFormattedAmountAttribute(): string
    {
        return number_format((float)$this->amount, 2);
    }

    /**
     * 获取退款原因（如果为空则返回默认值）
     */
    public function getReasonTextAttribute(): string
    {
        return !empty($this->reason) ? $this->reason : '无退款原因';
    }
}
