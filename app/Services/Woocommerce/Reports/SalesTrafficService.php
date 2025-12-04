<?php

declare(strict_types=1);
namespace App\Services\Woocommerce\Reports;
use App\Models\Woocommerce\Orders\OrderModel;
use App\Models\Woocommerce\Orders\OrderProductModel;
use App\Models\Woocommerce\Products\ProductModel;
use App\Services\Woocommerce\Site\SiteService;
use Illuminate\Support\Facades\DB;
/**
 * 销售和流量分析服务
 * 
 * 实现Amazon风格的销售报表功能：
 * 1. 支持按日/周/月/年分组统计
 * 2. 提供完整的销售指标计算
 * 3. 支持时间范围筛选
 * 4. 会话数据暂时留空，等待第三方插件集成
 * 5. 通过订单模型的关联关系预加载商品数据
 */
class SalesTrafficService extends BaseCustomerAnalysisService
{
    /**
     * 销售和流量分析主方法
     * 
     * @param array $param 分析参数
     * - site_id: 站点ID（可选）
     * - start_date: 开始日期（可选）
     * - end_date: 结束日期（可选）
     * - group_by: 分组方式 day/week/month/year（默认day）
     * - zoom: 快捷时间范围选择（可选）
     * - page: 页码（可选，默认1）
     * - limit: 每页条数（可选，默认50）
     * 
     * @return array 分析结果
     */
    public function analyze(array $param): array
    {
        // 解析通用参数
        $params = $this->parseCommonParams($param);
        
        // 解析分页参数（强制转换为整数）
        $page = max(1, (int)($param['page'] ?? 1));
        $limit = max(1, min(200, (int)($param['limit'] ?? 10)));
        
        // 转换 site_id 为整数（如果存在）
        $siteId = isset($params['site_id']) && $params['site_id'] !== null 
            ? (int)$params['site_id'] 
            : null;
            
        // 获取用户有权限的站点ID列表
        $userSiteIds = $this->siteService->getUserSiteIds();
        // 如果指定了站点ID，检查权限
        if ($siteId && !in_array($siteId, $userSiteIds)) {
            paramError('无权限访问该站点数据', 403);
        }
        
        $dateRange = $this->processZoomFilter($param);
        if ($dateRange) {
            $params['start_date'] = $dateRange['start_date'];
            $params['end_date'] = $dateRange['end_date'];
        }

        // 订单筛选参数（与 SalesProductSummary 保持一致）
        $orderStatus = $param['order_status'] ?? null;
        $billingCountry = $param['billing_country'] ?? null;
        $createdVia = $param['created_via'] ?? null;
        $sourceType = $param['source_type'] ?? null;
        $utmSource = $param['utm_source'] ?? null;

        // 加载订单数据
        $orders = $this->loadOrdersWithProducts(
            $siteId, 
            $params['start_date'], 
            $params['end_date'],
            $orderStatus,
            $billingCountry,
            $createdVia,
            $sourceType,
            $utmSource
        );

        // 如果没有指定时间范围，使用订单数据的时间范围
        if (!$params['start_date'] || !$params['end_date']) {
            $dateRange = $this->getOrderDateRange($orders);
            $params['start_date'] = $dateRange['start_date'];
            $params['end_date'] = $dateRange['end_date'];
        }

        // 生成时间区间
        $periods = $this->generatePeriods(
            $params['start_date'], 
            $params['end_date'], 
            $params['group_by']
        );

        // 按时间区间分组统计
        $results = $periods->map(function ($period) use ($orders) {
            return $this->calculatePeriodMetrics($period, $orders);
        });

        // 按日期倒序排列（最新的排前面）
        $results = $results->sortByDesc('date')->values();

        // 分页处理
        $total = $results->count();
        $lastPage = (int) ceil($total / $limit);
        
        // 验证页码范围，超出范围则重置为最后一页
        if ($page > $lastPage && $lastPage > 0) {
            $page = $lastPage;
        }
        
        $paginatedResults = $results->slice(($page - 1) * $limit, $limit)->values();
        
        // 计算正确的 from 和 to
        $from = $total > 0 ? (($page - 1) * $limit) + 1 : null;
        $to = $total > 0 ? min($page * $limit, $total) : null;
        
        return [
            'data' => $paginatedResults->toArray(),
            'pagination' => [
                'total' => $total,
                'per_page' => $limit,
                'current_page' => $page,
                'last_page' => $lastPage,
                'from' => $from,
                'to' => $to,
            ]
        ];
    }

    /**
     * 加载订单及其商品数据
     * 
     * 直接查询订单、订单商品和商品表，组装为OrderModel结构：
     * - products(): 关联订单商品 (OrderProductModel)
     * - products.product(): 关联商品详情 (ProductModel)，包含 daily_views
     * 
     * 支持筛选条件（与 SalesProductSummary 保持一致）：
     * - 订单状态、账单国家、创建方式、来源类型、UTM来源
     */
    private function loadOrdersWithProducts(
        ?int $siteId, 
        ?string $startDate, 
        ?string $endDate,
        $orderStatus = null,
        $billingCountry = null,
        $createdVia = null,
        $sourceType = null,
        $utmSource = null
    ) {
        // 获取用户有权限的站点ID列表
        $userSiteIds = $this->siteService->getUserSiteIds();
        // 如果用户没有任何站点权限，抛出错误
        if (empty($userSiteIds)) {
            paramError('用户没有权限访问任何站点', 403);
        }
        
        $allowedSiteIds = $siteId ? [$siteId] : $userSiteIds;
        
        // 使用 JOIN 查询，一次性获取订单和商品数据
        $baseQuery = DB::table('wc_orders')
            ->select([
                'wc_orders.*',
                'wc_order_products.id as order_product_id',
                'wc_order_products.product_id',
                'wc_order_products.variation_id',
                'wc_order_products.product_name as order_product_name',
                'wc_order_products.sku as order_product_sku',
                'wc_order_products.quantity',
                'wc_order_products.total as order_product_total',
                'wc_order_products.site_id as order_product_site_id',
                'wc_products.id as product_table_id',
                'wc_products.name as product_name',
                'wc_products.sku as product_sku',
                'wc_products.type as product_type',
                'wc_products.price',
                'wc_products.regular_price',
                'wc_products.sale_price',
                'wc_products.daily_views',
                'wc_products.parent_id',
                'wc_products.site_id as product_site_id',
            ])
            ->leftJoin('wc_order_products', function($join) {
                $join->on('wc_order_products.order_id', '=', 'wc_orders.id')
                     // 确保订单商品的 site_id = 订单的 site_id
                     ->whereColumn('wc_order_products.site_id', 'wc_orders.site_id');
            })
            ->leftJoin('wc_products', function($join) {
                $join->on('wc_products.sku', '=', 'wc_order_products.sku')
                     // 确保商品的 site_id = 订单商品的 site_id
                     ->whereColumn('wc_products.site_id', 'wc_order_products.site_id');
            })
            ->whereIn('wc_orders.status', ['completed', 'processing', 'on-hold'])
            ->where('wc_orders.total', '>=', 1.0)
            ->whereIn('wc_orders.site_id', $allowedSiteIds)
            ->when($startDate && $endDate, function($query) use ($startDate, $endDate) {
                return $query->whereBetween('wc_orders.date_created', [
                    \Carbon\Carbon::parse($startDate)->startOfDay(),
                    \Carbon\Carbon::parse($endDate)->endOfDay()
                ]);
            })
            ->when($orderStatus, function($query) use ($orderStatus) {
                $statuses = is_array($orderStatus) ? $orderStatus : [$orderStatus];
                return $query->whereIn('wc_orders.status', $statuses);
            })
            ->when($createdVia, function($query) use ($createdVia) {
                $via = is_array($createdVia) ? $createdVia : [$createdVia];
                return $query->whereIn('wc_orders.created_via', $via);
            })
            ->when($sourceType, function($query) use ($sourceType) {
                $types = is_array($sourceType) ? $sourceType : [$sourceType];
                return $query->whereIn('wc_orders.source_type', $types);
            })
            ->when($utmSource, function($query) use ($utmSource) {
                $sources = is_array($utmSource) ? $utmSource : [$utmSource];
                return $query->whereIn('wc_orders.utm_source', $sources);
            })
            ->when($billingCountry, function($query) use ($billingCountry) {
                $countries = is_array($billingCountry) ? $billingCountry : [$billingCountry];
                return $query->join('wc_order_billing', 'wc_orders.id', '=', 'wc_order_billing.order_id')
                            ->whereIn('wc_order_billing.country', $countries);
            })
            ->orderBy('wc_orders.date_created', 'asc')
            ->orderBy('wc_orders.id', 'asc')
            ->orderBy('wc_order_products.id', 'asc');

        $results = $baseQuery->get();

        // 组装数据为订单模型结构
        $ordersMap = [];
        $orderProductsMap = [];

        foreach ($results as $row) {
            $orderId = $row->id;
            
            // 组装订单
            if (!isset($ordersMap[$orderId])) {
                // 提取订单字段（排除其他表的字段）
                $excludeFields = ['order_product_id', 'product_id', 'variation_id', 'order_product_name', 'order_product_sku', 
                                 'quantity', 'order_product_total', 'order_product_site_id',
                                 'product_table_id', 'product_name', 'product_sku', 'product_type', 
                                 'price', 'regular_price', 'sale_price', 'daily_views', 'parent_id', 'product_site_id'];
                $order = new OrderModel();
                foreach ($row as $key => $value) {
                    if (!in_array($key, $excludeFields)) {
                        $order->setAttribute($key, $value);
                    }
                }
                $order->id = $orderId;
                
                $ordersMap[$orderId] = $order;
                $orderProductsMap[$orderId] = [];
            }
            
            // 组装订单商品
            if ($row->order_product_id) {
                $orderProduct = new OrderProductModel();
                $orderProduct->id = $row->order_product_id;
                $orderProduct->order_id = $orderId;
                $orderProduct->product_id = $row->product_id;
                $orderProduct->variation_id = $row->variation_id;
                $orderProduct->product_name = $row->order_product_name ?? null;
                $orderProduct->sku = $row->order_product_sku;
                $orderProduct->quantity = $row->quantity;
                $orderProduct->total = $row->order_product_total;
                $orderProduct->site_id = $row->order_product_site_id;
                
                // 组装商品
                if ($row->product_table_id) {
                    $product = new ProductModel();
                    $product->id = $row->product_table_id;
                    $product->name = $row->product_name;
                    $product->sku = $row->product_sku;
                    $product->type = $row->product_type;
                    $product->price = $row->price;
                    $product->regular_price = $row->regular_price;
                    $product->sale_price = $row->sale_price;
                    $product->daily_views = $row->daily_views;
                    $product->parent_id = $row->parent_id;
                    $product->site_id = $row->product_site_id;
                    $orderProduct->setRelation('product', $product);
                } else {
                    $orderProduct->setRelation('product', null);
                }
                
                $orderProductsMap[$orderId][] = $orderProduct;
            }
        }

        // 将订单商品关联到订单
        foreach ($ordersMap as $orderId => $order) {
            $order->setRelation('products', collect($orderProductsMap[$orderId] ?? []));
        }

        return collect(array_values($ordersMap));
    }

    /**
     * 获取订单数据的时间范围
     */
    private function getOrderDateRange($orders): array
    {
        if ($orders->isEmpty()) {
            $today = now()->format('Y-m-d');
            return ['start_date' => $today, 'end_date' => $today];
        }

        // 使用 Carbon 解析日期，确保时区一致
        $minDate = $orders->min('date_created');
        $maxDate = $orders->max('date_created');
        
        return [
            'start_date' => \Carbon\Carbon::parse($minDate)->format('Y-m-d'),
            'end_date' => \Carbon\Carbon::parse($maxDate)->format('Y-m-d')
        ];
    }

    /**
     * 计算单个时间区间的指标
     */
    private function calculatePeriodMetrics(array $period, $orders): array
    {
        // 筛选该时间区间的订单
        $periodOrders = $orders->filter(function ($order) use ($period) {
            $orderDate = \Carbon\Carbon::parse($order->date_created);
            $periodStart = \Carbon\Carbon::parse($period['start'])->startOfDay();
            $periodEnd = \Carbon\Carbon::parse($period['end'])->endOfDay();
            return $orderDate->between($periodStart, $periodEnd);
        });

        // 过滤订单商品，确保 site_id 一致，并统计商品浏览量
        $filteredOrderProducts = collect();
        $sessionsTotal = 0;

        $periodOrders->each(function ($order) use (&$filteredOrderProducts, &$sessionsTotal, $period) {
            $orderSiteId = $order->site_id;

            $products = collect($order->products ?? collect())->filter(function ($orderProduct) use ($orderSiteId) {
                if ($orderSiteId === null) {
                    return true;
                }
                $productSiteId = $orderProduct->site_id ?? null;
                return $productSiteId !== null && (int)$productSiteId === (int)$orderSiteId;
            });
            $filteredOrderProducts = $filteredOrderProducts->merge($products);
            $orderSessions = $products->sum(function ($orderProduct) use ($period, $order) {
                $views = $this->calculateProductViewsInPeriod($orderProduct->product ?? null, $period);

                \Log::info('SalesTrafficService: 订单商品浏览量统计', [
                    'order_id' => $order->id ?? 'unknown',
                    'order_site_id' => $order->site_id ?? 'unknown',
                    'product_id' => $orderProduct->product_id ?? 'unknown',
                    'sku' => $orderProduct->sku ?? 'unknown',
                    'calculated_views' => $views,
                    'has_product_relation' => $orderProduct->relationLoaded('product') ? 'yes' : 'no',
                    'daily_views_raw' => optional($orderProduct->product)->daily_views ?? null,
                    'period_start' => $period['start'],
                    'period_end' => $period['end'],
                ]);

                return $views;
            });

            $sessionsTotal += $orderSessions;
        });

        $orderProducts = $filteredOrderProducts->values();

        // 计算各项指标
        $orderedProductSales = $periodOrders->sum(function ($order) {
            return (float) $order->total;
        });

        $unitsOrdered = $orderProducts->sum('quantity');
        $totalOrderItems = $orderProducts->count();
        $totalOrders = $periodOrders->count();
        $avgSalesPerOrderItem = $totalOrders > 0 ? $orderedProductSales / $totalOrders : 0;

        $orderItemSessionPercentage = $sessionsTotal > 0
            ? round(($totalOrderItems / $sessionsTotal) * 100, 2)
            : null;

        return [
            'date' => $period['label'],//日期标签
            'ordered_product_sales' => round($orderedProductSales, 2),//订单商品销售额
            'units_ordered' => $unitsOrdered,//商品销售数量
            'total_orders' => $totalOrders,//总订单数
            'total_order_items' => $totalOrderItems,//总订单项数
            'average_sales_per_order_item' => round($avgSalesPerOrderItem, 2),//平均每单销售额
            'sessions_total' => $sessionsTotal,//总浏览量
            'order_item_session_percentage' => $orderItemSessionPercentage,//订单项会话转化率
        ];
    }

    /**
     * 计算某个商品在指定时间区间内的浏览量
     */
    private function calculateProductViewsInPeriod($product, array $period): int
    {
        if (!$product || empty($product->daily_views)) {
            return 0;
        }

        $dailyViews = $product->daily_views;
        if (is_string($dailyViews)) {
            $decoded = json_decode($dailyViews, true);
            $dailyViews = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
        }

        if (!is_array($dailyViews)) {
            return 0;
        }

        $total = 0;
        foreach ($dailyViews as $date => $count) {
            if ($date >= $period['start'] && $date <= $period['end']) {
                $total += (int)$count;
            }
        }

        return $total;
    }
}