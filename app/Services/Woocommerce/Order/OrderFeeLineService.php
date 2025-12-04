<?php

namespace App\Services\Woocommerce\Order;

use App\Models\Woocommerce\Orders\OrderFeeLineModel;
use Illuminate\Support\Facades\Log;

/**
 * 订单费用行服务类
 */
class OrderFeeLineService
{
    /**
     * 批量同步费用行数据
     * 
     * @param array $allFeeLineData 所有费用行数据
     */
    public function syncFeeLines(array $allFeeLineData)
    {
        if (empty($allFeeLineData)) {
            return;
        }
        
        Log::info('开始批量同步订单费用行数据', [
            'count' => count($allFeeLineData)
        ]);
        
        // 批量upsert数据（使用 order_id + wc_fee_line_id + site_id 作为唯一键）
        OrderFeeLineModel::upsert($allFeeLineData, ['order_id', 'wc_fee_line_id', 'site_id']);
        
        Log::info('订单费用行数据批量 upsert 完成', [
            'processed_count' => count($allFeeLineData)
        ]);
    }
}
