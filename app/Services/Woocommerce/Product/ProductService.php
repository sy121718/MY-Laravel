<?php

namespace App\Services\Woocommerce\Product;

use App\Services\Woocommerce\WooApiService;
use App\Services\Woocommerce\Product\CategoriesService;
use App\Services\Woocommerce\Product\TagService;
use App\Services\Woocommerce\Product\ImageService;
use App\Services\Woocommerce\Product\AttributesService;
use App\Models\Woocommerce\Products\ProductModel;
use App\Models\Woocommerce\Site\SyncLogModel;
use App\Services\Woocommerce\Site\SiteService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 商品数据同步业务逻辑层
 *
 * 职责：
 * - 处理商品数据的业务逻辑
 * - 调用基础API服务获取数据
 * - 数据转换和验证
 */
class ProductService
{
    public function __construct(
        protected WooApiService $wooApiService,
        protected CategoriesService $categoriesService,
        protected TagService $tagService,
        protected ImageService $imageService,
        protected AttributesService $attributesService,
        protected ProductModel $productModel,
        protected SiteService $siteService,
        protected SyncLogModel $syncLogModel,
    ) {}

    public function Products(int $siteId, array $params = [])
    {
        // 取消脚本执行时间限制（防止大量数据同步超时）
        set_time_limit(0);
        
        try {
            $currentPage = $params['page'] ?? 1;
            $totalCount = $params['_total_count'] ?? 0; // 累计计数器
            
            //  确保字段筛选参数（外部传入的params可能不含_fields，补充默认值）
            $params['_fields'] = self::getFields();
            
            // 调用API获取当前页数据
            $productData = $this->wooApiService->get('products', $siteId, $params);
            // 获取变体商品数据并合并
            $allProductData = $this->fetchVariationsForProducts($productData, $siteId);
    
            $dataCount = count($allProductData);
            
            // 若当前页有数据，先存储；否则终止循环
            if ($dataCount > 0) {
                $this->buildProductData($allProductData, $siteId); // 存储当前页数据（包含变体）
                $totalCount += $dataCount; // 累加计数
                $nextPageParams = $params;
                $nextPageParams['page'] = $currentPage + 1; // +1
                $nextPageParams['_total_count'] = $totalCount; // 传递累计数量
                return $this->Products($siteId, $nextPageParams); // 递归触发下一页
            } else {
                // 无数据时，说明所有页同步完成，返回总数量
                
                // 记录同步日志（整个同步任务完成后只记录一条）
                $this->syncLogModel->insert([
                    'site_id' => $siteId,
                    'sync_type' => 'product',
                    'sync_action' => 'sync',
                    'wc_resource_id' => 0,
                    'local_resource_id' => 0,
                    'status' => 'success',
                    'sync_data' => json_encode([
                        'total_count' => $totalCount,
                        'total_pages' => $currentPage - 1,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                return ['count' => $totalCount];
            }
        } catch (\Exception $e) {
            throw $e; // 抛出异常，由外部处理（如重试）
        }
    }






    public function buildProductData(array $productData, int $siteId)
    {
        if (empty($productData)) {
            return;
        }

        // 批量数据收集数组
        $allProductMainData = [];
        $allCategoriesData = [];
        $allImagesData = [];
        $allAttributesData = [];
        $allTagsData = [];
        $productCategoryRelations = [];
        $productTagRelations = [];
        $productAttributeRelations = [];

        foreach ($productData as $product) {
            
            // 1. 存储非数组的商品主体数据
            $productMainData = [];
            // 2. 存储需要单独处理的数组类型字段
            $categoriesArr = [];
            $tagsArr = [];
            $imagesArr = [];
            $attributesArr = [];
            $metaDataArr = [];

            // 遍历商品数据的每个字段，区分需要单独处理的数组和直接存储的字段
            foreach ($product as $key => $value) {
                if (is_array($value)) {
                    // 根据字段名，区分需要单独处理的数组字段和直接存储的JSON字段
                    switch ($key) {
                        case 'categories':
                            $categoriesArr = $value;
                            break;
                        case 'tags':
                            $tagsArr = $value;
                            break;
                        case 'images':
                            $imagesArr = $value;
                            break;
                        case 'attributes':
                            $attributesArr = $value;
                            break;
                        case 'meta_data':
                            $metaDataArr = $value;
                            $this->extractMetaFields($value, $productMainData);
                            break;
                        case 'variations':
                        case 'related_ids':
                        case 'grouped_products':
                        case 'default_attributes':
                        case 'upsell_ids':
                        case 'cross_sell_ids':
                            // 这些数组字段直接作为JSON存储到商品主体数据中
                            $productMainData[$key] = json_encode($value);
                            break;
                        default:
                            // 其他数组字段也直接存入商品主体数据
                            $productMainData[$key] = json_encode($value);
                            break;
                    }
                } else {
                    // 非数组字段，存入商品主体数据
                    $productMainData[$key] = $value;
                }
            }

            // 添加 site_id 到商品主体数据
            $productMainData['site_id'] = $siteId;
            $productId = $productMainData['id'] ?? '';
            
            // 获取fillable白名单字段
            $fillableFields = $this->productModel->getFillable();
            
            // 只保留白名单中的字段
            $filteredData = array_intersect_key($productMainData, array_flip($fillableFields));
            // 确保所有fillable字段都存在，缺失的设置为null
            $normalizedProductData = [];
            foreach ($fillableFields as $field) {
                $normalizedProductData[$field] = $filteredData[$field] ?? null;
            }
            
            
            // 使用标准化后的数据
            $productMainData = $normalizedProductData;

            // 只汇总SKU字段不为空且长度>=4的商品，空字符串和长度<4的都不录入数据库
            $sku = trim($productMainData['sku'] ?? '');
            if (empty($sku) || strlen($sku) < 4) {
                // 跳过此商品，不添加到数据库
                continue;
            }

            // 收集到批量数组中
            $allProductMainData[] = $productMainData;



            // 收集分类数据和关联关系
            foreach ($categoriesArr as $category) {
                $allCategoriesData[$category['id']] = [
                    'id' => $category['id'],
                    'name' => $category['name'] ?? '',
                    'slug' => $category['slug'] ?? '',
                    'site_id' => $siteId
                ];
                $productCategoryRelations[] = [
                    'product_id' => $productId,
                    'category_id' => $category['id'],
                    'created_at' => now()
                ];
            }

            // 收集图片数据
            foreach ($imagesArr as $index => $image) {
                $allImagesData[] = [
                    'id' => $image['id'],
                    'product_id' => $productId,
                    'name' => $image['name'] ?? '',
                    'alt' => $image['alt'] ?? '',
                    'src' => $image['src'],
                    'width' => 0,
                    'height' => 0,
                    'is_main' => $index === 0 ? 1 : 0,
                    'sort_order' => $index,
                    'date_created' => $image['date_created'] ?? null,
                    'date_modified' => $image['date_modified'] ?? null
                ];
            }

            // 收集属性数据
            foreach ($attributesArr as $attribute) {
                $allAttributesData[] = [
                    'product_id' => $productId,
                    'attribute_id' => $attribute['id'],
                    'name' => $attribute['name'],
                    'position' => $attribute['position'] ?? 0,
                    'visible' => $attribute['visible'] ?? true,
                    'variation' => $attribute['variation'] ?? false,
                    'options' => json_encode($attribute['options'] ?? [])
                ];
            }

            // 收集标签数据和关联关系
            foreach ($tagsArr as $tag) {
                $allTagsData[$tag['id']] = [
                    'id' => $tag['id'],
                    'name' => $tag['name'] ?? '',
                    'slug' => $tag['slug'] ?? '',
                    'site_id' => $siteId
                ];
                $productTagRelations[] = [
                    'product_id' => $productId,
                    'tag_id' => $tag['id'],
                    'created_at' => now()
                ];
            }
        }

     
                // 批量执行数据库操作
                DB::transaction(function () use (
                    $allProductMainData, $allCategoriesData, $allImagesData,
                    $allAttributesData, $allTagsData, $productCategoryRelations,
                    $productTagRelations, $siteId
                ) {
                    // 1. 批量插入商品主体数据（带死锁重试）
                    if (!empty($allProductMainData)) {
                        // 按 id 排序避免死锁
                        usort($allProductMainData, function($a, $b) {
                            return $a['id'] <=> $b['id'];
                        });
                        
                        // 分批处理
                        $chunks = array_chunk($allProductMainData, 100);
                        foreach ($chunks as $index => $chunk) {
                            $retries = 3;
                            $attempt = 0;
                            
                            while ($attempt < $retries) {
                                try {
                                    ProductModel::upsert($chunk, ['id', 'site_id']);
                                        break;
                                } catch (\Illuminate\Database\QueryException $e) {
                                    $attempt++;
                                    if ($e->getCode() == 40001 || strpos($e->getMessage(), '1213') !== false) {
                                        if ($attempt < $retries) {
                                            Log::warning("商品死锁检测，重试 {$attempt}/{$retries}");
                                            usleep(rand(50000, 200000));
                                        } else {
                                            Log::error("商品死锁重试失败", ['error' => $e->getMessage()]);
                                            throw $e;
                                        }
                                    } else {
                                        throw $e;
                                    }
                                }
                            }
                            
                            if ($index < count($chunks) - 1) {
                                usleep(10000);
                            }
                        }
                    }

            // 2. 批量插入分类数据
            if (!empty($allCategoriesData)) {
                $this->categoriesService->syncCategories(array_values($allCategoriesData), $productCategoryRelations, $siteId);
            }

            // 3. 批量插入图片数据
            if (!empty($allImagesData)) {
                $this->imageService->syncImages($allImagesData);
            }

            // 4. 批量插入属性数据
            if (!empty($allAttributesData)) {
                $this->attributesService->syncAttributes($allAttributesData, $siteId);
            }

            // 5. 批量插入标签数据
            if (!empty($allTagsData)) {
                $this->tagService->syncTags(array_values($allTagsData), $productTagRelations, $siteId);
            }
        });

        $product = ProductModel::where('site_id', $siteId)->get();

        return $product;
    }

    private static function getFields()
    {
       return [
        // === 基础信息字段 ===
        'id',
        'name',
        'slug',
        'permalink',
        'date_created',
        'date_created_gmt',
        'date_modified',
        'date_modified_gmt',
        'type',
        'status',
        'featured',
        'description',
        'short_description',
        'sku',

        // === 价格相关字段 ===
        'price',
        'regular_price',
        'sale_price',
        'date_on_sale_from',
        'date_on_sale_from_gmt',
        'date_on_sale_to',
        'date_on_sale_to_gmt',
        'on_sale',
        'purchasable',
        'total_sales',

        // === 商品属性字段 ===
        'virtual',
        'downloadable',
        'download_limit',
        'download_expiry',
        'external_url',
        'button_text',

        // === 税收字段 ===
        'tax_status',
        'tax_class',

        // === 库存管理字段 ===
        'manage_stock',
        'stock_quantity',
        'backorders',
        'backorders_allowed',
        'backordered',
        'low_stock_amount',
        'sold_individually',

        // === 物理属性字段 ===
        'weight',
        'length',
        'width',
        'height',

        // === 物流字段 ===
        'shipping_required',
        'shipping_taxable',
        'shipping_class',
        'shipping_class_id',

        // === 评价字段 ===
        'reviews_allowed',
        'average_rating',
        'rating_count',

        // === 关联商品字段 ===
        'upsell_ids',
        'cross_sell_ids',
        'parent_id',
        'related_ids',
        'grouped_products',

        // === 其他字段 ===
        'purchase_note',
        'menu_order',
        'default_attributes',
        'has_options',
         'meta_data',

        // === 关联数据字段 ===
        'categories',
        'tags',
        'images',
        'attributes',
        'variations',

        ];

    }




    /**
     * 获取变体商品数据并合并到主商品数据中
     * 
     * @param array $productData 主商品数据
     * @param int $siteId 站点ID
     * @return array 合并后的商品数据（包含变体）
     */
    private function fetchVariationsForProducts(array $productData, int $siteId): array
    {
        $allProductData = $productData; // 先包含所有主商品
        $variationCount = 0;

        foreach ($productData as $product) {
            // 检查是否为可变商品且有变体
            if ($this->isVariableProductWithVariations($product)) {
                $productId = $product['id'];
                $variationIds = $product['variations'] ?? [];
                
                // 获取该商品的所有变体
                $variations = $this->fetchProductVariations($productId, $siteId);
                
                if (!empty($variations)) {
                    // 确保变体商品包含所有必需字段
                    $fillableFields = $this->productModel->getFillable();
                    $parentName = $product['name'] ?? ''; // 获取父商品名字
                    
                    foreach ($variations as $variation) {
                        $normalizedVariation = [];
                        
                        // 遍历所有fillable字段，确保每个字段都存在
                        foreach ($fillableFields as $field) {
                            $normalizedVariation[$field] = $variation[$field] ?? null;
                        }
                        
                        // 确保变体类型正确
                        $normalizedVariation['type'] = 'variation';
                        
                        // 如果变体的 parent_id 等于父商品的 id，将父商品名字拼接到变体名字上
                        $variationParentId = $normalizedVariation['parent_id'] ?? null;
                        if ($variationParentId == $productId && !empty($parentName)) {
                            $variationName = $normalizedVariation['name'] ?? '';
                            // 如果变体名字不包含父商品名字，则拼接
                            if (!empty($variationName) && strpos($variationName, $parentName) === false) {
                                $normalizedVariation['name'] = $parentName . ' - ' . $variationName;
                            }
                            // 如果变体名字为空，直接使用父商品名字
                            elseif (empty($variationName)) {
                                $normalizedVariation['name'] = $parentName;
                            }
                        }
                        
                        $allProductData[] = $normalizedVariation;
                        $variationCount++;
                    }
                }
            }
        }

        return $allProductData;
    }

    /**
     * 检查是否为有变体的可变商品
     * 
     * @param array $product 商品数据
     * @return bool
     */
    private function isVariableProductWithVariations(array $product): bool
    {
        return ($product['type'] ?? '') === 'variable' 
            && !empty($product['variations']) 
            && is_array($product['variations']);
    }

    /**
     * 获取指定商品的所有变体
     * 
     * @param int $productId 商品ID
     * @param int $siteId 站点ID
     * @return array 变体商品数据
     */
    private function fetchProductVariations(int $productId, int $siteId): array
    {
        try {
            // 调用WooCommerce API获取变体
            $endpoint = "products/{$productId}/variations";
            $params = [
                'per_page' => 100, // 一次获取最多100个变体
                '_fields' => self::getFields() // 使用相同的字段列表
            ];

            $variations = $this->wooApiService->get($endpoint, $siteId, $params);
            
            return is_array($variations) ? $variations : [];
            
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * 订单列表（
     * @param array $data ['page', 'limit', 'username', 'status', 'email']
     * @return mixed
     */
    public function getList(array $data)
    {
        $page = $data['page'] ?? 1;
        $limit = $data['limit'] ?? 10;
        $whereBuilder = $this->productModel->parseWhere($data, true);
        $orderBuilder = $this->productModel->parseOrder($data, true);
        $searchKeyword = $data['search'] ?? false;
        // 获取用户有权限的站点ID列表（如果没有权限会自动抛出403错误）
        $userSiteIds = $this->siteService->getUserSiteIds();
        // 构建查询
        $query = $this->productModel
            ->with(['site','categories','tags','attributes','images'])
            ->whereIn('site_id', $userSiteIds) // 只查询用户有权限的站点商品
            ->when($searchKeyword, fn($q) => $q->whereMultiLike($searchKeyword))
            ->tap($whereBuilder ?: fn() => null)
            ->tap($orderBuilder);
        
        // 执行查询
        $result = $query->paginate($limit, ['*'], 'page', $page);
        
        return $result;
    }

    /**
     * 批量提取meta字段到产品主数据中
     * 
     * @param array $metaData meta_data数组
     * @param array &$productMainData 产品主数据数组（引用传递）
     * @return void
     */
    private function extractMetaFields(array $metaData, array &$productMainData): void
    {
        // 定义需要提取的meta字段映射
        // 格式：'meta_key' => '自己的数据库字段'
        $metaFieldsMap = [
            '_daily_views' => 'daily_views',

        ];
        // 将meta_data转换为以key为索引的数组，提高查找效率
        $metaByKey = array_column($metaData, 'value', 'key');
        foreach ($metaFieldsMap as $metaKey => $fieldName) {
            $value = $metaByKey[$metaKey] ?? null;
            
            $productMainData[$fieldName] = match(true) {
                $value === null => null,
                is_string($value) && json_validate($value) => $value, // 保持JSON字符串格式
                is_array($value) => json_encode($value), // 数组转JSON字符串
                default => $value
            };
        }
    }

}
