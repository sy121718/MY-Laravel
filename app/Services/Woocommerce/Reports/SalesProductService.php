<?php

namespace App\Services\Woocommerce\Reports;

use App\Services\Woocommerce\Reports\Traits\DailyViewsTrait;
use App\Services\Woocommerce\Reports\Traits\budle;

/**
 * 商品销售分析服务
 *
 * 功能：
 * - 显示所有商品（variable、simple、bundle），每个商品单独显示
 * - 不需要 SKU 合并
 * - 不需要捆绑包和简单商品合并这俩就是单独的品，只把捆绑包做映射回填
 * - 唯一需要处理的是捆绑包的数据回填（使用 getBundle 方法）
 * - 订单数、销量、浏览量等都用存储的字段，不需要单独计算
 */
class SalesProductService extends BaseCustomerAnalysisService
{
    use DailyViewsTrait;
    use budle;

    /**
     * 分析商品销售数据
     *
     * @param array $param 分析参数
     * - site_id: 站点ID（可选）
     * - start_date: 开始日期（可选）
     * - end_date: 结束日期（可选）
     * - zoom: 时间范围快捷选择 today/yesterday/week/month/year（可选）
     * - page: 页码（可选，默认1）
     * - limit: 每页条数（可选，默认20）
     * - order_status: 订单状态筛选（可选）
     * - billing_country: 账单国家筛选（可选）
     * - created_via: 创建方式筛选（可选）
     * - source_type: 来源类型筛选（可选）
     * - utm_source: UTM来源筛选（可选）
     *
     * @return array 分析结果
     */
    public function analyze(array $param): array
    {
        // 解析参数
        $limit = $param['limit'] ?? 20;
        $page = $param['page'] ?? 1;
        $siteId = $param['site_id'] ?? null;
        // 站点权限校验：获取用户有权限的站点ID列表
         $userSiteIds = $this->siteService->getUserSiteIds();
//        $userSiteIds =[6,2,3];//TODO 测试完了记得删除

        if ($siteId && !in_array($siteId, $userSiteIds)) {
            paramError('无权限访问该站点数据', 403);
        }
        // 如果指定了站点，只在该站点内统计
        if ($siteId) {
            $userSiteIds = [(int)$siteId];
        }
        // 时间范围（支持 zoom）
        $zoomRange = $this->processZoomFilter($param);
        // 如果 zoom 参数存在且有效，优先使用 zoom 的时间范围；否则使用手动指定的时间范围
        $startDate = $zoomRange ? ($zoomRange['start_date'] ?? null) : ($param['start_date'] ?? null);
        $endDate = $zoomRange ? ($zoomRange['end_date'] ?? null) : ($param['end_date'] ?? null);

        // 订单筛选参数
        $orderStatus = $param['order_status'] ?? null;
        $billingCountry = $param['billing_country'] ?? null;
        $createdVia = $param['created_via'] ?? null;
        $sourceType = $param['source_type'] ?? null;
        $utmSource = $param['utm_source'] ?? null;

        // 第一步：加载所有商品 + 订单数据（使用原生 JOIN 确保 site_id 隔离）
        $allProductsWithOrders = $this->loadProductsWithOrders(
            $userSiteIds,
            $startDate,
            $endDate,
            $orderStatus,
            $billingCountry,
            $createdVia,
            $sourceType,
            $utmSource
        );

        // 第二步：在内存中按商品分组统计
        $productStats = $this->aggregateProductStats($allProductsWithOrders);

        // 第三步：获取所有变体商品（用于捆绑包映射）
        $allVariationProducts = \Illuminate\Support\Facades\DB::table('wc_products')
            ->select('id', 'site_id', 'name', 'sku', 'type', 'parent_id', 'daily_views')
            ->whereIn('site_id', $userSiteIds)
            ->where('type', 'variation')
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'site_id' => $product->site_id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'type' => $product->type,
                    'parent_id' => $product->parent_id,
                    'daily_views' => $this->calculateTotalViews($product->daily_views ?? null) ?: 0,
                ];
            })
            ->toArray();

        // 第四步：获取所有主体商品（parent_id=0），即使没有销售也显示
        $allParentProducts = \Illuminate\Support\Facades\DB::table('wc_products')
            ->select('id', 'site_id', 'name', 'sku', 'type', 'parent_id', 'daily_views')
            ->whereIn('site_id', $userSiteIds)
            ->where('parent_id', 0)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'site_id' => $product->site_id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'type' => $product->type,
                    'parent_id' => $product->parent_id,
                    'daily_views' => $this->calculateTotalViews($product->daily_views ?? null) ?: 0,
                    'order_count' => 0,
                    'product_total' => 0.0,
                    'product_quantity' => 0,
                    'variations' => [],
                ];
            })
            ->toArray();

        // 第五步：填充统计数据到商品
        $products = $this->fillProductStats($allParentProducts, $productStats, $allVariationProducts);

        // 第六步：处理捆绑包映射回填
        $products = $this->processBundleProducts($products, $allVariationProducts);

        // 第七步：分页处理
        $total = count($products);
        $offset = ($page - 1) * $limit;
        $paginatedProducts = array_slice($products, $offset, $limit);

        $result = [
            'current_page' => $page,
            'from' => $offset + 1,
            'to' => min($offset + $limit, $total),
            'total' => $total,
            'per_page' => $limit,
            'last_page' => ceil($total / $limit),
            'has_more_pages' => $page < ceil($total / $limit),
            'list' => $paginatedProducts,
        ];

        return $result;
    }

    /**
     * 加载所有商品及其订单数据（使用原生 JOIN 确保 site_id 隔离）
     *
     * @param array $userSiteIds 允许的站点ID列表
     * @param string|null $startDate 开始日期
     * @param string|null $endDate 结束日期
     * @param array|string|null $orderStatus 订单状态筛选
     * @param array|string|null $billingCountry 账单国家筛选
     * @param array|string|null $createdVia 创建方式筛选
     * @param array|string|null $sourceType 来源类型筛选
     * @param array|string|null $utmSource UTM来源筛选
     * @return array 商品与订单的原始数据
     */
    private function loadProductsWithOrders(
        array $userSiteIds,
        ?string $startDate,
        ?string $endDate,
        $orderStatus = null,
        $billingCountry = null,
        $createdVia = null,
        $sourceType = null,
        $utmSource = null
    ): array {
        $baseQuery = \Illuminate\Support\Facades\DB::table('wc_products as p')
            ->select([
                'p.id',
                'p.site_id',
                'p.name',
                'p.sku',
                'p.type',
                'p.parent_id',
                'p.daily_views',
                'op.id as order_product_id',
                'op.order_id',
                'op.quantity',
                'op.total as order_product_total',
                'op.meta_data',
                'o.id as order_id_check',
                'o.status',
                'o.total as order_total',
                'o.date_created',
            ])
            ->leftJoin('wc_order_products as op', function($join) use ($userSiteIds) {
                $join->on('op.sku', '=', 'p.sku')
                     ->whereIn('op.site_id', $userSiteIds)
                     // 确保订单商品的 site_id = 商品的 site_id
                     ->whereColumn('op.site_id', 'p.site_id');
            })
            ->leftJoin('wc_orders as o', function($join) use ($userSiteIds) {
                $join->on('o.id', '=', 'op.order_id')
                     ->whereIn('o.site_id', $userSiteIds)
                     // 确保订单的 site_id = 订单商品的 site_id
                     ->whereColumn('o.site_id', 'op.site_id');
            })
            ->whereIn('p.site_id', $userSiteIds)
            ->when($startDate && $endDate, function($query) use ($startDate, $endDate) {
                return $query->whereBetween('o.date_created', [
                    \Carbon\Carbon::parse($startDate)->startOfDay(),
                    \Carbon\Carbon::parse($endDate)->endOfDay()
                ]);
            })
            ->when($orderStatus, function($query) use ($orderStatus) {
                $statuses = is_array($orderStatus) ? $orderStatus : [$orderStatus];
                return $query->whereIn('o.status', $statuses);
            })
            ->when($createdVia, function($query) use ($createdVia) {
                $via = is_array($createdVia) ? $createdVia : [$createdVia];
                return $query->whereIn('o.created_via', $via);
            })
            ->when($sourceType, function($query) use ($sourceType) {
                $types = is_array($sourceType) ? $sourceType : [$sourceType];
                return $query->whereIn('o.source_type', $types);
            })
            ->when($utmSource, function($query) use ($utmSource) {
                $sources = is_array($utmSource) ? $utmSource : [$utmSource];
                return $query->whereIn('o.utm_source', $sources);
            })
            ->when($billingCountry, function($query) use ($billingCountry) {
                $countries = is_array($billingCountry) ? $billingCountry : [$billingCountry];
                return $query->join('wc_order_billing as ob', 'o.id', '=', 'ob.order_id')
                            ->whereIn('ob.country', $countries);
            })
            ->orderBy('p.id', 'asc')
            ->orderBy('op.id', 'asc');

        return $baseQuery->get()->toArray();
    }

    /**
     * 在内存中按商品分组统计销售数据
     *
     * @param array $rawData 原始商品与订单数据
     * @return array 按商品分组的统计数据
     */
    private function aggregateProductStats(array $rawData): array
    {
        $stats = [];

        foreach ($rawData as $row) {
            $productId = $row->id;
            $productSku = $row->sku;

            // 初始化商品统计
            if (!isset($stats[$productId])) {
                $stats[$productId] = [
                    'id' => $productId,
                    'sku' => $productSku,
                    'order_count' => 0,
                    'product_total' => 0.0,
                    'product_quantity' => 0,
                ];
            }

            // 如果有订单数据，累加统计
            if (!empty($row->order_product_id)) {
                $stats[$productId]['order_count']++;
                $stats[$productId]['product_quantity'] += (int)$row->quantity;
                $stats[$productId]['product_total'] += (float)$row->order_product_total;
            }
        }

        return $stats;
    }

    /**
     * 填充统计数据到商品
     *
     * @param array $allParentProducts 所有主体商品
     * @param array $productStats 统计数据
     * @param array $allVariationProducts 所有变体商品
     * @return array 填充后的商品数据
     */
    private function fillProductStats(array $allParentProducts, array $productStats, array $allVariationProducts): array
    {
        // 构建变体商品的快速查找表
        $variationMap = [];
        foreach ($allVariationProducts as $variation) {
            $variationMap[$variation['id']] = $variation;
        }

        foreach ($allParentProducts as &$product) {
            $productId = $product['id'];

            // 填充该商品的统计数据
            if (isset($productStats[$productId])) {
                $product['order_count'] = $productStats[$productId]['order_count'];
                $product['product_total'] = round($productStats[$productId]['product_total'], 2);
                $product['product_quantity'] = $productStats[$productId]['product_quantity'];
            }

            // 如果是 variable 类型，加载其变体
            if ($product['type'] === 'variable') {
                $variations = [];
                foreach ($allVariationProducts as $variation) {
                    if ($variation['parent_id'] === $productId) {
                        $variationId = $variation['id'];
                        $variation['order_count'] = $productStats[$variationId]['order_count'] ?? 0;
                        $variation['product_total'] = isset($productStats[$variationId])
                            ? round($productStats[$variationId]['product_total'], 2)
                            : 0.0;
                        $variation['product_quantity'] = $productStats[$variationId]['product_quantity'] ?? 0;
                        $variations[] = $variation;
                    }
                }
                $product['variations'] = $variations;

                // 主体商品的统计 = 所有变体汇总
                $product['order_count'] = array_sum(array_column($variations, 'order_count'));
                $product['product_total'] = round(array_sum(array_column($variations, 'product_total')), 2);
                $product['product_quantity'] = array_sum(array_column($variations, 'product_quantity'));
            }
        }

        return $allParentProducts;
    }

    /**
     * 单独处理捆绑包数据回填
     *
     * 注意：捆绑包的销量只计入捆绑包本身，不计入主体或变体的累计
     *
     * @param array $products 商品数据数组
     * @param array $allVariationProducts 所有 variation 类型商品数据（用于匹配，捆绑包只匹配子体）
     * @return array 处理后的商品数据数组
     */
    private function processBundleProducts(array $products, array $allVariationProducts): array
    {
        return array_map(function ($product) use ($allVariationProducts) {
            // 如果是 bundle 类型，处理捆绑包数据回填
            if ($product['type'] === 'simple' &&
                !empty($product['sku']) &&
                stripos($product['sku'], 'Bundle') !== false) {

                $ordersBySku = $product['orders_by_sku'] ?? [];
                if (empty($ordersBySku)) {
                    // 如果没有订单数据，记录日志并返回原数据
                    \Log::warning('SalesProductService: 捆绑包没有订单数据', [
                        'bundle_id' => $product['id'] ?? 'unknown',
                        'bundle_sku' => $product['sku'] ?? 'unknown',
                        'bundle_name' => $product['name'] ?? 'unknown',
                        'site_id' => $product['site_id'] ?? 'unknown',
                    ]);
                    $product['bundle_components'] = []; // 确保有空的 bundle_components
                    // 删除 orders_by_sku 字段（不需要返回）
                    unset($product['orders_by_sku']);
                    return $product;
                }

                // 捆绑包只匹配 variation 类型商品（子体），不需要匹配主体
                $bundleSiteId = $product['site_id'] ?? null;
                $sameSiteVariationProducts = array_filter($allVariationProducts, function ($variationProduct) use ($bundleSiteId) {
                    return ($variationProduct['site_id'] ?? null) === $bundleSiteId;
                });

                \Log::info('SalesProductService: 处理捆绑包', [
                    'bundle_id' => $product['id'] ?? 'unknown',
                    'bundle_sku' => $product['sku'] ?? 'unknown',
                    'bundle_name' => $product['name'] ?? 'unknown',
                    'site_id' => $bundleSiteId,
                    'orders_by_sku_count' => count($ordersBySku),
                    'first_order_has_meta_data' => !empty($ordersBySku[0]['meta_data'] ?? []),
                    'same_site_variation_products_count' => count($sameSiteVariationProducts),
                ]);

                // 使用 getBundle 方法处理捆绑包数据回填（只传递同站点的 variation 商品）
                $product = $this->getBundle($product, array_values($sameSiteVariationProducts));

                \Log::info('SalesProductService: 捆绑包处理完成', [
                    'bundle_id' => $product['id'] ?? 'unknown',
                    'bundle_sku' => $product['sku'] ?? 'unknown',
                    'bundle_components_count' => count($product['bundle_components'] ?? []),
                    'bundle_components' => $product['bundle_components'] ?? [],
                ]);
            }

            // 删除 orders_by_sku 字段（不需要返回）
            unset($product['orders_by_sku']);

            return $product;
        }, $products);
    }
}
