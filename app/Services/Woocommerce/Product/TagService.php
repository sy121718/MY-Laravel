<?php

namespace App\Services\Woocommerce\Product;

use App\Models\Woocommerce\Products\TagModel;
use App\Models\Woocommerce\Products\ProductTagModel;
use Illuminate\Support\Facades\Log;

/**
 * 商品标签同步业务逻辑层
 */
class TagService
{
    /**
     * 批量同步商品标签数据
     * 
     * @param array $allTagsData 所有标签数据
     * @param array $productTagRelations 商品标签关联数据
     * @param int $siteId 站点ID
     */
    public function syncTags(array $allTagsData, array $productTagRelations, int $siteId)
    {
        if (empty($allTagsData) && empty($productTagRelations)) {
            return;
        }
        
        Log::info('开始批量同步标签数据', [
            'site_id' => $siteId,
            'tags_count' => count($allTagsData),
            'relations_count' => count($productTagRelations)
        ]);
        
        // 1. 批量upsert标签数据
        if (!empty($allTagsData)) {
            TagModel::upsert($allTagsData, ['id']);
            Log::info('标签数据批量 upsert 完成', ['count' => count($allTagsData)]);
        }
        
        // 2. 批量处理商品标签关联关系
        if (!empty($productTagRelations)) {
            // 直接upsert，以product_id和tag_id为唯一键
            ProductTagModel::upsert(
                $productTagRelations,
                ['product_id', 'tag_id']
            );
            
            Log::info('商品标签关联关系批量处理完成', [
                'processed_relations' => count($productTagRelations)
            ]);
        }
    }
}
