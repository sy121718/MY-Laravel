<?php

namespace App\Services\Woocommerce\Reports;

use App\Services\Woocommerce\Site\SiteService;

/**
 * 商品销售额分析服务
 *
 * 提供商品销售额分析功能：
 * 1. 图表数据：按时间段（小时/天/周/月）展示销售额趋势
 * 2. 表格数据：详细的时间段销售额统计数据
 */
class OrderedProductSales extends BaseCustomerAnalysisService
{
    /**
     * 分析商品销售额
     *
     * @param array $param 分析参数
     * - site_id: 站点ID（可选）
     * - start_date: 开始日期（可选）
     * - end_date: 结束日期（可选）
     * - group_by: 分组方式 day/week/month（默认day）
     * - zoom: 时间范围快捷选择 7D/1M/3M/6M/1Y/2Y（可选）
     * - order_status: 订单状态筛选，如：['completed', 'processing']（可选，默认：['completed', 'processing', 'on-hold']）
     * - billing_country: 账单国家筛选，如：'US' 或 ['US', 'GB']（可选）
     * - created_via: 创建方式筛选，如：'checkout' 或 ['checkout', 'admin']（可选）
     * - source_type: 来源类型筛选，如：'utm' 或 ['utm', 'typein', 'referral']（可选）
     * - utm_source: UTM来源筛选，如：'ig' 或 ['ig', 'fb', 'google']（可选）
     *
     * 支持筛选：国家、网站、快捷时间、自定义时间区间、订单状态
     *
     * @return array 分析结果
     */
    public function analyze(array $param): array
    {
        // 解析通用参数
        $params = $this->parseCommonParams($param);

        // 转换 site_id 为整数（如果存在）
        $siteId = isset($params['site_id']) && $params['site_id'] !== null
            ? (int)$params['site_id']
            : null;

        // 获取用户有权限的站点ID列表
         $userSiteIds = $this->siteService->getUserSiteIds();
//        $userSiteIds =[6,2,3];//TODO 测试完了记得删除


        // 时间范围（支持 zoom）
        $zoomRange = $this->processZoomFilter($param);
        // 如果 zoom 参数存在且有效，优先使用 zoom 的时间范围；否则使用手动指定的时间范围
        $startDate = $zoomRange ? ($zoomRange['start_date'] ?? null) : ($param['start_date'] ?? null);
        $endDate = $zoomRange ? ($zoomRange['end_date'] ?? null) : ($param['end_date'] ?? null);

        // 订单筛选参数（这些字段都在订单表，直接访问）
        $orderStatus = $param['order_status'] ?? null; // 订单状态筛选，如：['completed', 'processing']
        $billingCountry = $param['billing_country'] ?? null; // 账单国家筛选
        $createdVia = $param['created_via'] ?? null; // 创建方式筛选，如：'checkout', 'admin'
        $sourceType = $param['source_type'] ?? null; // 来源类型筛选，如：'utm', 'typein', 'referral'
        $utmSource = $param['utm_source'] ?? null; // UTM来源筛选，如：'ig', 'fb', 'google'

        // 加载订单及其商品数据
        $orders = $this->loadOrdersWithProducts(
            $siteId,
            $startDate,
            $endDate,
            $userSiteIds,
            $orderStatus,
            $billingCountry,
            $createdVia,
            $sourceType,
            $utmSource
        );

        // 如果没有指定时间范围，使用订单数据的时间范围
        if (!$startDate || !$endDate) {
            $dateRange = $this->getOrderDateRange($orders);
            $startDate = $dateRange['start_date'];
            $endDate = $dateRange['end_date'];
        }

        // 判断是否需要按小时分组（当 group_by 为 day 且时间范围为一天时）
        $shouldGroupByHour = $this->shouldGroupByHour($startDate, $endDate, $params['group_by']);

        // 生成时间段数据
        if ($shouldGroupByHour) {
            $periods = $this->generateHourlyPeriods($startDate, $endDate);
        } else {
            $periods = $this->generatePeriods(
                $startDate,
                $endDate,
                $params['group_by']
            );
        }

        // 计算每个时间段的指标
        $trendData = $periods->map(function ($period) use ($orders, $shouldGroupByHour) {
            return $this->calculatePeriodMetrics($period, $orders, $shouldGroupByHour);
        });

        // 计算所有订单和商品的总体汇总
        $summary = $this->calculateTotalSummary($orders);

        return [
            'trend_data' => $trendData->toArray(),
            'summary' => $summary,
        ];
    }

    /**
     * 加载订单及其商品数据
     *
     * 使用原生 JOIN 确保所有表的 site_id 完全隔离：
     * - wc_orders.site_id = wc_customers.site_id
     * - wc_order_products.site_id = wc_orders.site_id
     *
     * @param int|null $siteId 站点ID
     * @param string|null $startDate 开始日期
     * @param string|null $endDate 结束日期
     * @param array $userSiteIds 用户有权限的站点ID列表
     * @param array|string|null $orderStatus 订单状态筛选
     * @param string|array|null $billingCountry 账单国家筛选
     * @param string|array|null $createdVia 创建方式筛选
     * @param string|array|null $sourceType 来源类型筛选
     * @param string|array|null $utmSource UTM来源筛选
     * @return \Illuminate\Database\Eloquent\Collection 订单集合
     */
    private function loadOrdersWithProducts(
        ?int $siteId,
        ?string $startDate,
        ?string $endDate,
        array $userSiteIds,
        $orderStatus = null,
        $billingCountry = null,
        $createdVia = null,
        $sourceType = null,
        $utmSource = null
    ) {
        // 如果指定了站点，只在该站点内统计
        $allowedSiteIds = $siteId ? [(int)$siteId] : $userSiteIds;

        // 使用原生 JOIN 查询，一次性获取所有数据，确保 site_id 必须相等
        $baseQuery = \Illuminate\Support\Facades\DB::table('wc_orders as o')
            ->select([
                'o.*',
                'c.id as customer_table_id',
                'c.first_name',
                'c.last_name',
                'c.email',
                'c.site_id as customer_site_id',
                'op.id as order_product_id',
                'op.product_id',
                'op.variation_id',
                'op.product_name as order_product_name',
                'op.sku as order_product_sku',
                'op.quantity',
                'op.total as order_product_total',
                'op.site_id as order_product_site_id',
            ])
            ->join('wc_customers as c', function($join) use ($allowedSiteIds) {
                $join->on('o.customer_id', '=', 'c.id')
                     ->whereIn('c.site_id', $allowedSiteIds)
                     // 确保订单的 site_id = 客户的 site_id
                     ->whereColumn('o.site_id', 'c.site_id');
            })
            ->leftJoin('wc_order_products as op', function($join) {
                $join->on('op.order_id', '=', 'o.id')
                     // 确保订单商品的 site_id = 订单的 site_id
                     ->whereColumn('op.site_id', 'o.site_id');
            })
            ->whereIn('o.status', ['completed', 'processing', 'on-hold'])
            ->where('o.total', '>=', 1.0)
            ->whereIn('o.site_id', $allowedSiteIds)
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
            ->orderBy('o.date_created', 'asc')
            ->orderBy('o.id', 'asc')
            ->orderBy('op.id', 'asc');

        $results = $baseQuery->get();

        // 组装数据为订单模型结构
        $ordersMap = [];
        $orderProductsMap = [];

        foreach ($results as $row) {
            $orderId = $row->id;

            // 组装订单
            if (!isset($ordersMap[$orderId])) {
                $order = new \App\Models\Woocommerce\Orders\OrderModel();
                $order->id = $orderId;
                $order->customer_id = $row->customer_id;
                $order->status = $row->status;
                $order->total = $row->total;
                $order->date_created = $row->date_created;
                $order->site_id = $row->site_id;
                $order->currency = $row->currency ?? null;
                $order->payment_method = $row->payment_method ?? null;
                $order->payment_method_title = $row->payment_method_title ?? null;
                $order->created_via = $row->created_via ?? null;
                $order->source_type = $row->source_type ?? null;
                $order->utm_source = $row->utm_source ?? null;
                $order->device_type = $row->device_type ?? null;
                $order->order_status = $row->order_status ?? null;

                // 组装客户
                if ($row->customer_table_id) {
                    $customer = new \App\Models\Woocommerce\Customers\CustomerModel();
                    $customer->id = $row->customer_table_id;
                    $customer->first_name = $row->first_name;
                    $customer->last_name = $row->last_name;
                    $customer->email = $row->email;
                    $customer->site_id = $row->customer_site_id;
                    $order->setRelation('customer', $customer);
                }

                $ordersMap[$orderId] = $order;
                $orderProductsMap[$orderId] = [];
            }

            // 组装订单商品
            if ($row->order_product_id) {
                $orderProduct = new \App\Models\Woocommerce\Orders\OrderProductModel();
                $orderProduct->id = $row->order_product_id;
                $orderProduct->order_id = $orderId;
                $orderProduct->product_id = $row->product_id;
                $orderProduct->variation_id = $row->variation_id;
                $orderProduct->product_name = $row->order_product_name ?? null;
                $orderProduct->sku = $row->order_product_sku;
                $orderProduct->quantity = $row->quantity;
                $orderProduct->total = $row->order_product_total;
                $orderProduct->site_id = $row->order_product_site_id;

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
     *
     * @param \Illuminate\Database\Eloquent\Collection $orders 订单集合
     * @return array ['start_date' => string, 'end_date' => string]
     */
    private function getOrderDateRange($orders): array
    {
        if ($orders->isEmpty()) {
            $today = now()->format('Y-m-d');
            return ['start_date' => $today, 'end_date' => $today];
        }

        return [
            'start_date' => \Carbon\Carbon::parse($orders->min('date_created'))->format('Y-m-d'),
            'end_date' => \Carbon\Carbon::parse($orders->max('date_created'))->format('Y-m-d')
        ];
    }

    /**
     * 判断是否需要按小时分组
     *
     * @param string $startDate 开始日期
     * @param string $endDate 结束日期
     * @param string $groupBy 分组方式
     * @return bool
     */
    private function shouldGroupByHour(string $startDate, string $endDate, string $groupBy): bool
    {
        if ($groupBy !== 'day') {
            return false;
        }

        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        // 只有开始结束日期在同一天时才按小时分组
        return $start->isSameDay($end);
    }

    /**
     * 生成小时级时间段
     *
     * @param string $startDate 开始日期
     * @param string $endDate 结束日期
     * @return \Illuminate\Support\Collection 时间段集合
     */
    private function generateHourlyPeriods(string $startDate, string $endDate): \Illuminate\Support\Collection
    {
        $start = \Carbon\Carbon::parse($startDate)->startOfDay();
        $end = \Carbon\Carbon::parse($endDate)->endOfDay();
        $periods = collect();

        $current = $start->copy();
        while ($current->lte($end)) {
            $periodStart = $current->copy();
            $periodEnd = $current->copy()->endOfHour();

            // 如果结束时间超过指定结束日期，则使用指定结束日期
            if ($periodEnd->gt($end)) {
                $periodEnd = $end->copy();
            }

            $periods->push([
                'start' => $periodStart->format('Y-m-d H:i:s'),
                'end' => $periodEnd->format('Y-m-d H:i:s'),
                'label' => $periodStart->format('g A'),  // 12小时制，如 "12 AM", "2 PM"
            ]);

            $current->addHour();
        }

        return $periods;
    }

    /**
     * 计算单个时间区间的销售额指标
     *
     * @param array $period 时间段 ['start' => string, 'end' => string, 'label' => string]
     * @param \Illuminate\Database\Eloquent\Collection $orders 订单集合
     * @param bool $isHourly 是否为小时级数据
     * @return array 时间段指标
     */
    private function calculatePeriodMetrics(array $period, $orders, bool $isHourly = false): array
    {
        // 筛选该时间区间的订单
        $periodOrders = $orders->filter(function ($order) use ($period, $isHourly) {
            $orderDateTime = \Carbon\Carbon::parse($order->date_created);

            if ($isHourly) {
                $periodStart = \Carbon\Carbon::parse($period['start']);
                $periodEnd = \Carbon\Carbon::parse($period['end']);
            } else {
                $periodStart = \Carbon\Carbon::parse($period['start'])->startOfDay();
                $periodEnd = \Carbon\Carbon::parse($period['end'])->endOfDay();
            }

            return $orderDateTime->between($periodStart, $periodEnd);
        });

        // 计算销售额相关指标
        $orderedProductSales = $periodOrders->sum(function ($order) {
            return (float) $order->total;
        });

        $orderCount = $periodOrders->count();
        $avgOrderValue = $orderCount > 0
            ? round($orderedProductSales / $orderCount, 2)
            : 0;

        // 获取所有订单商品，计算商品相关指标
        $orderProducts = $periodOrders->flatMap(function ($order) {
            return $order->products ?? collect();
        });

        $totalOrderItems = $orderProducts->sum(function ($product) {
            // WooCommerce 订单-商品记录上 quantity 位于模型本身或 pivot 字段
            if (isset($product->quantity)) {
                return (int) $product->quantity;
            }
            if (isset($product->pivot) && isset($product->pivot->quantity)) {
                return (int) $product->pivot->quantity;
            }
            return 0;
        });
        $avgSalesPerOrderItem = $orderCount > 0
            ? round($orderedProductSales / $orderCount, 2)
            : 0;

        return [
            'period' => $period['label'],
            'ordered_product_sales' => round($orderedProductSales, 2),//该时间段的商品总销售额
            'order_count' => $orderCount,//订单数量
            'avg_order_value' => $avgOrderValue,//平均订单价值
            'total_order_items' => $totalOrderItems,//订单内的商品汇总总数
            'avg_sales_per_order_item' => $avgSalesPerOrderItem,//平均每个订单多少钱-客单价
        ];
    }

    /**
     * 计算所有订单和商品的总体汇总
     *
     * @param \Illuminate\Database\Eloquent\Collection $orders 订单集合
     * @return array 总体汇总指标
     */
    private function calculateTotalSummary($orders): array
    {
        // 计算销售额相关指标
        $orderedProductSales = $orders->sum(function ($order) {
            return (float) $order->total;
        });

        $orderCount = $orders->count();
        $avgOrderValue = $orderCount > 0
            ? round($orderedProductSales / $orderCount, 2)
            : 0;

        // 获取所有订单商品，计算商品相关指标
        $orderProducts = $orders->flatMap(function ($order) {
            return $order->products ?? collect();
        });

        $totalOrderItems = $orderProducts->sum(function ($product) {
            if (isset($product->quantity)) {
                return (int) $product->quantity;
            }
            if (isset($product->pivot) && isset($product->pivot->quantity)) {
                return (int) $product->pivot->quantity;
            }
            return 0;
        });
        $avgSalesPerOrderItem = $orderCount > 0
            ? round($orderedProductSales / $orderCount, 2)
            : 0;

        return [
            'ordered_product_sales' => round($orderedProductSales, 2),
            'order_count' => $orderCount,
            'avg_order_value' => $avgOrderValue,
            'total_order_items' => $totalOrderItems,//订单内的商品汇总
            'avg_sales_per_order_item' => $avgSalesPerOrderItem,//平均每个订单多少钱
        ];
    }
}
