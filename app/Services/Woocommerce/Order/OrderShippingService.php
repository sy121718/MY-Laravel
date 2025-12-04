<?php

namespace App\Services\Woocommerce\Order;

use App\Models\Woocommerce\Orders\OrderShippingModel;
use Illuminate\Support\Facades\Log;

/**
 * 订单收货地址服务类
 */
class OrderShippingService
{
    /**
     * 批量同步收货地址数据
     * 
     * @param array $allShippingData 所有收货地址数据
     */
    public function syncShipping(array $allShippingData)
    {
        if (empty($allShippingData)) {
            return;
        }
        
        Log::info('开始批量同步订单收货地址数据', [
            'count' => count($allShippingData)
        ]);
        
        // 批量upsert数据（使用 order_id + site_id 作为唯一键）
        OrderShippingModel::upsert($allShippingData, ['order_id', 'site_id']);
        
        Log::info('订单收货地址数据批量 upsert 完成', [
            'processed_count' => count($allShippingData)
        ]);
    }
}
