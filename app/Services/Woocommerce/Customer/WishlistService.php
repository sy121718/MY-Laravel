<?php

namespace App\Services\Woocommerce\Customer;

use App\Models\Woocommerce\Customers\CustomerWishlistModel;
use Illuminate\Support\Facades\Log;

class WishlistService
{
    /**
     * 批量同步客户心愿单数据
     *
     * @param array $allWishlistData 所有心愿单数据
     */
    public function syncWishlists(array $allWishlistData)
    {
        if (empty($allWishlistData)) {
            return;
        }

        Log::info('开始批量同步心愿单数据', [
            'wishlist_count' => count($allWishlistData)
        ]);

        // 批量upsert心愿单数据（使用 customer_id + product_id + site_id 作为唯一键）
        CustomerWishlistModel::upsert($allWishlistData, ['customer_id', 'product_id', 'site_id']);

        Log::info('心愿单数据批量 upsert 完成', [
            'processed_count' => count($allWishlistData)
        ]);
    }
}
