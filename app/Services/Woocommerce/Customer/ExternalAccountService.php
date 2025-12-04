<?php

namespace App\Services\Woocommerce\Customer;

use App\Models\Woocommerce\Customers\CustomerExternalAccountModel;
use Illuminate\Support\Facades\Log;

class ExternalAccountService
{
    /**
     * 批量同步客户第三方账户数据
     *
     * @param array $allExternalAccountData 所有第三方账户数据
     */
    public function syncExternalAccounts(array $allExternalAccountData)
    {
        if (empty($allExternalAccountData)) {
            return;
        }

        Log::info('开始批量同步第三方账户数据', [
            'external_accounts_count' => count($allExternalAccountData)
        ]);

        // 批量upsert第三方账户数据（使用 customer_id + platform + site_id 作为唯一键）
        CustomerExternalAccountModel::upsert($allExternalAccountData, ['customer_id', 'platform', 'site_id']);

        Log::info('第三方账户数据批量 upsert 完成', [
            'processed_count' => count($allExternalAccountData)
        ]);
    }
}
