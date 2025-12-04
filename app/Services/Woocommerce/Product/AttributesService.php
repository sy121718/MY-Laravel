<?php

namespace App\Services\Woocommerce\Product;

use App\Models\Woocommerce\Products\ProductAttributeModel;
use Illuminate\Support\Facades\Log;

/**
 * 商品属性同步业务逻辑层
 */
class AttributesService
{
    /**
     * 批量同步商品属性数据
     * 
     * @param array $allAttributesData 所有属性数据
     * @param int $siteId 站点ID
     */
    public function syncAttributes(array $allAttributesData, int $siteId)
    {
        if (empty($allAttributesData)) {
            return;
        }
        
        Log::info('开始批量同步属性数据', [
            'site_id' => $siteId,
            'attributes_count' => count($allAttributesData)
        ]);
        
        // 获取所有涉及的商品ID，先清理这些商品的现有属性
        $productIds = array_unique(array_column($allAttributesData, 'product_id'));
        ProductAttributeModel::whereIn('product_id', $productIds)->delete();
        
        // 批量插入新的属性数据
        if (!empty($allAttributesData)) {
            ProductAttributeModel::insert($allAttributesData);
        }
        
        Log::info('商品属性批量处理完成', [
            'affected_products' => count($productIds),
            'processed_attributes' => count($allAttributesData)
        ]);
    }
}
