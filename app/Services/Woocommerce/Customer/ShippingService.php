<?php

namespace App\Services\Woocommerce\Customer;

use App\Models\Woocommerce\Customers\CustomerShippingModel;
use Illuminate\Support\Facades\Log;

/**
 * 客户收货地址服务类
 */
class ShippingService
{
    /**
     * 批量同步客户收货地址数据
     * 
     * @param array $allShippingData 所有收货地址数据
     */
    public function syncShipping(array $allShippingData)
    {
        if (empty($allShippingData)) {
            return;
        }
        
        Log::info('开始批量同步收货地址', [
            'shipping_count' => count($allShippingData)
        ]);
        
        // 批量upsert收货地址数据（使用 customer_id + site_id 作为唯一键）
        CustomerShippingModel::upsert($allShippingData, ['customer_id', 'site_id']);
        
        Log::info('收货地址批量 upsert 完成', [
            'processed_count' => count($allShippingData)
        ]);
    }
}
