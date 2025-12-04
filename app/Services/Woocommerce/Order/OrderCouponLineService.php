<?php

namespace App\Services\Woocommerce\Order;

use App\Models\Woocommerce\Orders\OrderCouponLineModel;
use Illuminate\Support\Facades\Log;

/**
 * 订单优惠券行服务类
 */
class OrderCouponLineService
{
    /**
     * 批量同步优惠券行数据
     * 
     * @param array $allCouponLineData 所有优惠券行数据
     */
    public function syncCouponLines(array $allCouponLineData)
    {
        if (empty($allCouponLineData)) {
            return;
        }
        
        Log::info('开始批量同步订单优惠券行数据', [
            'count' => count($allCouponLineData)
        ]);
        
        // 批量upsert数据（使用 order_id + wc_coupon_line_id + site_id 作为唯一键）
        OrderCouponLineModel::upsert($allCouponLineData, ['order_id', 'wc_coupon_line_id', 'site_id']);
        
        Log::info('订单优惠券行数据批量 upsert 完成', [
            'processed_count' => count($allCouponLineData)
        ]);
    }
}
