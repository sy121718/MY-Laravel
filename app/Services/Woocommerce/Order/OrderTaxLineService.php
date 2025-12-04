<?php

namespace App\Services\Woocommerce\Order;

use App\Models\Woocommerce\Orders\OrderTaxLineModel;
use Illuminate\Support\Facades\Log;

/**
 * 订单税收行服务类
 */
class OrderTaxLineService
{
    /**
     * 批量同步税收行数据
     * 
     * @param array $allTaxLineData 所有税收行数据
     */
    public function syncTaxLines(array $allTaxLineData)
    {
        if (empty($allTaxLineData)) {
            return;
        }
        
        Log::info('开始批量同步订单税收行数据', [
            'count' => count($allTaxLineData)
        ]);
        
        // 批量upsert数据（使用 order_id + wc_tax_line_id + site_id 作为唯一键）
        OrderTaxLineModel::upsert($allTaxLineData, ['order_id', 'wc_tax_line_id', 'site_id']);
        
        Log::info('订单税收行数据批量 upsert 完成', [
            'processed_count' => count($allTaxLineData)
        ]);
    }
}
