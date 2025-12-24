<?php

namespace App\Models\Woocommerce\Orders;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Woocommerce\Products\ProductModel;

/**
 * 订单商品关联模型
 *
 * @property int $id WooCommerce商品项ID
 * @property int $order_id 订单ID
 * @property int $product_id 商品ID
 * @property int $variation_id 变体商品ID
 * @property string $product_name 商品名称（快照）
 * @property string $sku SKU（快照）
 * @property int $quantity 数量
 * @property string $unit_price 单价
 * @property string $subtotal 小计
 * @property string $subtotal_tax 小计税额
 * @property string $total 总计
 * @property string $total_tax 总计税额
 * @property string $tax_class 税收类别
 * @property int $image_id 图片ID
 * @property string $image_url 图片URL（快照）
 * @property array $meta_data 商品元数据（变体属性等）
 * @property string $created_at 创建时间
 */
class OrderProductModel extends BaseModel
{
    protected $table = 'wc_order_products';

    // 使用自增主键 u_id，业务唯一键是 (id, order_id, site_id)
    protected $primaryKey = 'u_id';
    public $incrementing = true;
    protected $keyType = 'int';

    // 禁用Laravel自动时间戳
    public $timestamps = false;

    // 禁用自动填充
    protected $autoFillCreate = false;
    protected $autoFillUpdate = false;
    protected $enableTimestamps = false;

    // 禁用批量赋值保护
    protected $guarded = [];

    // 条件查询白名单字段（支持范围查询：字段名_min/字段名_max）
    protected $whereableFields = [
        'order_id',         // 订单ID
        'product_id',       // 商品ID
        'variation_id',     // 变体商品ID
        'quantity',         // 数量（支持范围查询）
        'unit_price',       // 单价（支持范围查询）
        'subtotal',         // 小计（支持范围查询）
        'subtotal_tax',     // 小计税额（支持范围查询）
        'total',            // 总计（支持范围查询）
        'total_tax',        // 总计税额（支持范围查询）
        'tax_class',        // 税收类别
        'image_id',         // 图片ID
    ];

    // 模糊查询白名单字段
    protected $searchableFields = [
        'product_name',  // 商品名称
        'sku',          // SKU
        'tax_class',    // 税收类别
        'image_url',    // 图片URL
    ];

    // 排序白名单字段（只支持数值和时间字段）
    protected $orderableFields = [
        'id',           // 主键ID
        'quantity',     // 数量
        'unit_price',   // 单价
        'subtotal',     // 小计
        'total',        // 总计
        'subtotal_tax', // 小计税额
        'total_tax',    // 总计税额
    ];

    protected $casts = [
        'id' => 'integer',
        'order_id' => 'integer',
        'product_id' => 'integer',
        'variation_id' => 'integer',
        'quantity' => 'integer',
        'image_id' => 'integer',
        'meta_data' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * 关联订单
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }

    /**
     * 关联商品
     *
     * 订单商品表存的是 SKU 快照，而 wc_products 的唯一标识也是 SKU，
     * 所以通过 SKU 进行关联，避免 product_id / pid 不一致导致无法匹配。
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'sku', 'sku')
        ->select(['id', 'name', 'sku', 'type', 'price', 'regular_price', 'sale_price','daily_views','parent_id','site_id']);
    }

    /**
     * 关联变体商品
     */
    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'variation_id');
    }

    /**
     * 获取格式化单价
     */
    public function getFormattedUnitPriceAttribute(): string
    {
        return number_format((float)$this->unit_price, 2);
    }

    /**
     * 获取格式化小计
     */
    public function getFormattedSubtotalAttribute(): string
    {
        return number_format((float)$this->subtotal, 2);
    }

    /**
     * 获取格式化总计
     */
    public function getFormattedTotalAttribute(): string
    {
        return number_format((float)$this->total, 2);
    }

    /**
     * 获取商品行总价（含税）
     */
    public function getTotalWithTaxAttribute(): string
    {
        $total = (float)$this->total + (float)$this->total_tax;
        return number_format($total, 2);
    }

   /**
 * 获取过滤后的 meta_data（只包含 id, key, value）
 * 功能：JSON解码→去数字键（数组套对象）→提取choice_data仅保留name和quantity（int）
 */
// public function getMetaDataAttribute($value)
// {
//     // 步骤1：处理原始值，确保最终是数组（JSON字符串→解码，其他→空数组）
//     if (empty($value)) {
//         $metaArray = [];
//     } elseif (is_string($value) && json_validate($value)) {
//         $metaArray = json_decode($value, true);
//     } elseif (is_array($value)) {
//         $metaArray = $value;
//     } else {
//         $metaArray = [];
//     }

//     // 步骤2：过滤无效项 + 所有核心处理逻辑（单方法内完成）
//     return array_map(function($item) {
//         if (!is_array($item)) {
//             return ['id' => null, 'key' => null, 'value' => null];
//         }

//         $rawValue = $item['value'] ?? null;
//         $processedValue = $rawValue;

//         // 仅处理数组/对象类型的value
//         if (is_array($rawValue) || is_object($rawValue)) {
//             $valArray = is_object($rawValue) ? (array)$rawValue : $rawValue;
//             $result = [];

//             foreach ($valArray as $key => $subItem) {
//                 $processedSubItem = $subItem;

//                 // 子项是数组/对象时，提取choice_data（仅保留name和quantity）
//                 if (is_array($subItem) || is_object($subItem)) {
//                     $subItemArray = is_object($subItem) ? (array)$subItem : $subItem;

//                     // 提取choice_data中的label并解析
//                     if (isset($subItemArray['choice_data']) && is_array($subItemArray['choice_data']) && !empty($subItemArray['choice_data'])) {
//                         $label = '';
//                         foreach ($subItemArray['choice_data'] as $choice) {
//                             if (isset($choice['label']) && is_string($choice['label'])) {
//                                 $label = $choice['label'];
//                                 break;
//                             }
//                         }

//                         // 放宽正则：支持x/X/×，可选空格，提取末尾数字（强制int）
//                         preg_match('/[xX×]\s*(\d+)$/', $label, $matches);
//                         $quantity = $matches[1] ?? 0;
//                         $quantity = is_numeric($quantity) ? (int)$quantity : 0;
//                         $name = trim(preg_replace('/[xX×]\s*\d+$/', '', $label));

//                         // 核心：仅保留name和quantity两个字段
//                         $processedSubItem = (object)[
//                             'name' => $name,
//                             'quantity' => $quantity
//                         ];
//                     } elseif (is_numeric($key)) {
//                         // 无choice_data的数字键子项→转为对象（保留原结构，仅去数字键）
//                         $processedSubItem = (object)$subItemArray;
//                     }
//                 }

//                 // 数字键→添加到数组（数组套对象），非数字键→保留原键名
//                 if (is_numeric($key)) {
//                     $result[] = is_array($processedSubItem) ? (object)$processedSubItem : $processedSubItem;
//                 } else {
//                     $result[$key] = $processedSubItem;
//                 }
//             }

//             $processedValue = !empty($result) ? $result : $valArray;
//         }

//         // 返回过滤后的字段
//         return [
//             'id' => $item['id'] ?? null,
//             'key' => $item['key'] ?? null,
//             'value' => $processedValue,
//         ];
//     }, array_filter($metaArray, function($item) {
//         return $item !== null && !empty(array_filter($item));
//     }));
// }
}
