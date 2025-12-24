<?php

namespace App\Services\Woocommerce\Order;

use App\Models\Woocommerce\Orders\OrderProductModel;
use Illuminate\Support\Facades\Log;

/**
 * 订单商品服务类
 */
class OrderProductService
{
    /**
     * 批量同步订单商品数据
     * 
     * @param array $allProductData 所有订单商品数据
     */
    public function syncProducts(array $allProductData)
    {
        if (empty($allProductData)) {
            return;
        }
        
        Log::info('开始批量同步订单商品数据', [
            'count' => count($allProductData)
        ]);
        
        // 处理商品数据，提取必要字段
        $processedData = [];
        foreach ($allProductData as $item) {
            $productData = [
                'id' => $item['id'],
                'order_id' => $item['order_id'],
                'site_id' => $item['site_id'] ?? null, // 添加 site_id 字段
                'product_id' => $item['product_id'] ?? 0,
                'variation_id' => $item['variation_id'] ?? null,
                'product_name' => $item['name'] ?? '',
                'sku' => $item['sku'] ?? '',
                'quantity' => $item['quantity'] ?? 1,
                'unit_price' => $item['price'] ?? '0.00',
                'subtotal' => $item['subtotal'] ?? '0.00',
                'subtotal_tax' => $item['subtotal_tax'] ?? '0.00',
                'total' => $item['total'] ?? '0.00',
                'total_tax' => $item['total_tax'] ?? '0.00',
                'tax_class' => $item['tax_class'] ?? '',
                'image_id' => $item['image']['id'] ?? 0,
                'image_url' => $item['image']['src'] ?? '',
                'meta_data' => json_encode($item['meta_data'] ?? []),
            ];
            
            $processedData[] = $productData;
        }
        
        // 批量upsert数据（使用 id + order_id + site_id 作为唯一键，防止不同网站相同订单ID的商品数据覆盖）
        // 注意：主键是 u_id（自增），唯一索引是 (id, order_id, site_id)
        OrderProductModel::upsert($processedData, ['id', 'order_id', 'site_id']);
        Log::info('订单商品数据批量 upsert 完成', [
            'processed_count' => count($processedData)
        ]);
    }
}
