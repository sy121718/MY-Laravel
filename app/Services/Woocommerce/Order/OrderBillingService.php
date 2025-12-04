<?php

namespace App\Services\Woocommerce\Order;

use App\Models\Woocommerce\Orders\OrderBillingModel;
use Illuminate\Support\Facades\Log;

/**
 * 订单账单地址服务类
 */
class OrderBillingService
{
    /**
     * 批量同步账单地址数据
     * 
     * @param array $allBillingData 所有账单地址数据
     */
    public function syncBilling(array $allBillingData)
    {
        if (empty($allBillingData)) {
            return;
        }
        
        Log::info('开始批量同步订单账单地址数据', [
            'count' => count($allBillingData)
        ]);
        
        // 批量upsert数据（使用 order_id + site_id 作为唯一键）
        OrderBillingModel::upsert($allBillingData, ['order_id', 'site_id']);
        
        Log::info('订单账单地址数据批量 upsert 完成', [
            'processed_count' => count($allBillingData)
        ]);
    }
}
