<?php

namespace App\Services\Woocommerce\Product;

use App\Models\Woocommerce\Products\ProductImageModel;
use Illuminate\Support\Facades\Log;

/**
 * 商品图片同步业务逻辑层
 */
class ImageService
{
    /**
     * 批量同步商品图片数据
     * 
     * @param array $allImagesData 所有图片数据
     */
    public function syncImages(array $allImagesData)
    {
        if (empty($allImagesData)) {
            return;
        }
        
        Log::info('开始批量同步图片数据', [
            'images_count' => count($allImagesData)
        ]);
        
        // 批量upsert图片数据
        ProductImageModel::upsert($allImagesData, ['id']);
        
        Log::info('商品图片批量 upsert 完成', [
            'processed_images' => count($allImagesData)
        ]);
    }
}
