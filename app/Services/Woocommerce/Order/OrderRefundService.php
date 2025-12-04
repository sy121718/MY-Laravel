<?php

namespace App\Services\Woocommerce\Order;

use App\Models\Woocommerce\Orders\OrderRefundModel;
use Illuminate\Support\Facades\Log;

/**
 * 订单退款服务类
 */
class OrderRefundService
{
    /**
     * 批量同步退款数据
     * 
     * @param array $allRefundData 所有退款数据
     */
    public function syncRefunds(array $allRefundData)
    {
        if (empty($allRefundData)) {
            return;
        }
        
        Log::info('开始批量同步订单退款数据', [
            'count' => count($allRefundData)
        ]);
        
        // 批量upsert数据（使用 order_id + wc_refund_id + site_id 作为唯一键）
        OrderRefundModel::upsert($allRefundData, ['order_id', 'wc_refund_id', 'site_id']);
        
        Log::info('订单退款数据批量 upsert 完成', [
            'processed_count' => count($allRefundData)
        ]);
    }
}
