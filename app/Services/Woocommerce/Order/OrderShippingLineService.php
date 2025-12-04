<?php

namespace App\Services\Woocommerce\Order;

use App\Models\Woocommerce\Orders\OrderShippingLineModel;
use Illuminate\Support\Facades\Log;

/**
 * 订单运费行服务类
 */
class OrderShippingLineService
{
    /**
     * 批量同步运费行数据
     * 
     * @param array $allShippingLineData 所有运费行数据
     */
    public function syncShippingLines(array $allShippingLineData)
    {
        if (empty($allShippingLineData)) {
            return;
        }
        
        Log::info('开始批量同步订单运费行数据', [
            'count' => count($allShippingLineData)
        ]);
        
        // 批量upsert数据（使用 order_id + wc_shipping_line_id + site_id 作为唯一键）
        OrderShippingLineModel::upsert($allShippingLineData, ['order_id', 'wc_shipping_line_id', 'site_id']);
        
        Log::info('订单运费行数据批量 upsert 完成', [
            'processed_count' => count($allShippingLineData)
        ]);
    }
}
