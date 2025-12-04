<?php

namespace App\Services\Woocommerce\Customer;

use App\Models\Woocommerce\Customers\CustomerSocialShareModel;
use Illuminate\Support\Facades\Log;

class SocialShareService
{
    /**
     * 批量同步客户社交分享数据
     *
     * @param array $allSocialShareData 所有社交分享数据
     */
    public function syncSocialShares(array $allSocialShareData)
    {
        if (empty($allSocialShareData)) {
            return;
        }

        Log::info('开始批量同步社交分享数据', [
            'social_shares_count' => count($allSocialShareData)
        ]);

        // 批量upsert社交分享数据（使用 customer_id + platform + site_id 作为唯一键）
        CustomerSocialShareModel::upsert($allSocialShareData, ['customer_id', 'platform', 'site_id']);

        Log::info('社交分享数据批量 upsert 完成', [
            'processed_count' => count($allSocialShareData)
        ]);
    }
}
