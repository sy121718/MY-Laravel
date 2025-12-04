<?php

namespace App\Services\Woocommerce\Customer;

use App\Models\Woocommerce\Customers\CustomerBillingModel;
use Illuminate\Support\Facades\Log;

/**
 * 客户账单地址服务类
 */
class BillingService
{
    /**
     * 批量同步客户账单地址数据
     * 
     * @param array $allBillingData 所有账单地址数据
     */
    public function syncBilling(array $allBillingData)
    {
        if (empty($allBillingData)) {
            return;
        }
        
        Log::info('开始批量同步账单地址', [
            'billing_count' => count($allBillingData)
        ]);
        
        // 批量upsert账单地址数据（使用 customer_id + site_id 作为唯一键）
        CustomerBillingModel::upsert($allBillingData, ['customer_id', 'site_id']);
        
        Log::info('账单地址批量 upsert 完成', [
            'processed_count' => count($allBillingData)
        ]);
    }
}
