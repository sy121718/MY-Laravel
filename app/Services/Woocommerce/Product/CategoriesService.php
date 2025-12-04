<?php

namespace App\Services\Woocommerce\Product;

use App\Models\Woocommerce\Products\CategoryModel;
use App\Models\Woocommerce\Products\ProductCategoryModel;
use Illuminate\Support\Facades\Log;

/**
 * 商品分类同步业务逻辑层
 */
class CategoriesService
{
    /**
     * 批量同步商品分类数据
     * 
     * @param array $categoriesData 所有分类数据
     * @param array $productCategoryRelations 商品分类关联数据
     * @param int $siteId 站点ID
     */
    public function syncCategories(array $categoriesData, array $productCategoryRelations, int $siteId)
    {
        if (empty($categoriesData) && empty($productCategoryRelations)) {
            return;
        }
        
        Log::info('开始批量同步分类数据', [
            'site_id' => $siteId, 
            'categories_count' => count($categoriesData),
            'relations_count' => count($productCategoryRelations)
        ]);
        
        // 1. 批量upsert分类数据
        if (!empty($categoriesData)) {
            CategoryModel::upsert($categoriesData, ['id']);
            Log::info('分类数据批量 upsert 完成', ['count' => count($categoriesData)]);
        }
        
        // 2. 批量处理关联关系 - 先清理所有相关商品的关联
        if (!empty($productCategoryRelations)) {
            $productIds = array_unique(array_column($productCategoryRelations, 'product_id'));
            ProductCategoryModel::whereIn('product_id', $productIds)->delete();
            ProductCategoryModel::insert($productCategoryRelations);
            
            Log::info('商品分类关联关系批量处理完成', [
                'affected_products' => count($productIds),
                'processed_relations' => count($productCategoryRelations)
            ]);
        }
    }



    public function getAll(array $params)
    {
       $categories = CategoryModel::select('id', 'name','parent')->get();
       // 使用实例方法调用 buildTree
       $categoryModel = new CategoryModel();
       return $categoryModel->buildTree($categories->toArray(), null, 'parent');
    }


}
