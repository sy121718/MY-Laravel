<?php

namespace App\Services\Woocommerce\Reports;
use App\Services\Woocommerce\Site\SiteService;
class CohortAnalysisService extends BaseCustomerAnalysisService
{
    // 构造函数统一由 BaseCustomerAnalysisService 处理（包含 SiteService 注入）
    public function analyze(array $param): array
    {
        $params = $this->parseCommonParams($param);
        //  确定 Cohort 选人区间（支持任意日期区间，默认上个月整月）
        $siteId = $params['site_id'];
        $cohortStart = $params['start_date'];
        $cohortEnd = $params['end_date'];

        if (!$cohortStart || !$cohortEnd) {
            $lastMonth = \Carbon\Carbon::now()->subMonthNoOverflow();
            $cohortStart = $cohortStart ?? $lastMonth->copy()->startOfMonth()->format('Y-m-d');
            $cohortEnd = $cohortEnd ?? $lastMonth->copy()->endOfMonth()->format('Y-m-d');
        }

        // 时间窗口只用于"确定 Cohort 人群"，留存统计会基于这些客户的所有订单
        $orders = $this->loadOrdersWithCustomersJoin($siteId ? (int)$siteId : null, null, null);
        $customers = $this->extractUniqueCustomersFromOrders($orders);
        $totalCustomers = $customers->count();
        $periodStart = \Carbon\Carbon::parse($cohortStart)->startOfDay();
        $periodEnd = \Carbon\Carbon::parse($cohortEnd)->endOfDay();
        // 简化的Cohort分析 - 基本实现
        $cohortData = [];
        $customerCohorts = [];
        foreach ($customers as $customer) {
            $customerOrders = $customer->orders;
            if ($customerOrders->isEmpty()) {
                continue;
            }

            // 仅使用 Cohort 选人区间内的订单来确定该客户是否属于 Cohort
            $periodOrders = $this->filterOrdersByPeriod($customerOrders, $cohortStart, $cohortEnd);
            if ($periodOrders->isEmpty()) {
                // 在 Cohort 时间窗口内没有订单，不属于本次 Cohort 分析人群
                continue;
            }

            // 获取首次购买时间（在 Cohort 时间窗口内的首单），按自然月分 Cohort
            $firstOrderDate = \Carbon\Carbon::parse($periodOrders->min('date_created'));
            $cohortPeriod = $firstOrderDate->startOfMonth()->format('Y-m-d');
            $cohortLabel = $firstOrderDate->format('Y年m月');
            $customerCohorts[$customer->id] = [
                'customer_id' => $customer->id,
                'email' => $customer->email,
                'cohort_period' => $cohortPeriod,
                'cohort_label' => $cohortLabel,
                'first_order_date' => $firstOrderDate->format('Y-m-d'),
                // 为留存统计保留该客户的所有订单（不再按 Cohort 时间窗口截断）
                'orders' => $customerOrders->map(function($order) {
                    return [
                        'date_created' => $order->date_created,
                        'total' => (float) $order->total
                    ];
                })->toArray()
            ];

            // 初始化cohort数据结构
            if (!isset($cohortData[$cohortPeriod])) {
                $cohortData[$cohortPeriod] = [
                    'cohort_period' => $cohortPeriod,
                    'cohort_label' => $cohortLabel,
                    'total_customers' => 0,
                    'periods' => []
                ];
            }

            $cohortData[$cohortPeriod]['total_customers']++;
        }

        if (empty($cohortData)) {
            return [
                'summary' => [
                    'total_customers' => $totalCustomers,
                    'analyzed_customers' => 0,
                    'period_start' => $cohortStart,
                    'period_end' => $cohortEnd,
                    'total_cohorts' => 0,
                ],
                'cohort_table' => [],
                'retention_rates' => [],
                'cohort_summary' => []
            ];
        }

        // ---- 生成留存展示的时间周期列表（按月） ----
        $periods = [];
        // 展示区间：可以单独传 display_start_date / display_end_date，否则：从 cohortEnd 的下个月到当前月
        $displayStartDate = $param['display_start_date'] ?? null;
        $displayEndDate = $param['display_end_date'] ?? null;

        $cohortEndCarbon = \Carbon\Carbon::parse($cohortEnd);
        $defaultDisplayStart = $cohortEndCarbon->copy()->addMonthNoOverflow()->startOfMonth();
        $defaultDisplayEnd = \Carbon\Carbon::parse($displayEndDate ?? now())->endOfMonth();

        $currentPeriod = $displayStartDate
            ? \Carbon\Carbon::parse($displayStartDate)->startOfMonth()
            : $defaultDisplayStart;
        $endPeriod = $defaultDisplayEnd;

        while ($currentPeriod->lte($endPeriod)) {
            $periodKey = $currentPeriod->startOfMonth()->format('Y-m-d');
            $periodLabel = $currentPeriod->format('Y年m月');
            $periods[] = [
                'period_key' => $periodKey,
                'period_label' => $periodLabel
            ];
            $currentPeriod->addMonthNoOverflow();
        }

        // 链式递推逻辑
        foreach ($cohortData as $cohortPeriod => &$cohort) {
            $cohortStartDate = \Carbon\Carbon::parse($cohortPeriod);

            // 初始化：所有属于该cohort的客户都在活跃队列中
            $activeCustomerIds = [];
            foreach ($customerCohorts as $customerId => $customerData) {
                if ($customerData['cohort_period'] === $cohortPeriod) {
                    $activeCustomerIds[$customerId] = true;
                }
            }

            // 处理每个period（按月递推）
            foreach ($periods as $periodIndex => $period) {
                $periodDate = \Carbon\Carbon::parse($period['period_key']);

                // 计算相对周期数（从 Cohort 月开始算起）
                $relativePeriod = $cohortStartDate->diffInMonths($periodDate);

                // 只计算cohort开始之后的周期
                if ($relativePeriod < 0) continue;

                // 统计在此时间段有购买行为的客户数（只检查活跃队列中的客户）
                $activeCustomers = 0;
                $totalRevenue = 0;
                $totalOrders = 0;
                $nextPeriodActiveIds = []; // 下一周期的活跃客户ID（只有本月有订单的才进入下一周期）

                foreach ($activeCustomerIds as $customerId => $isActive) {
                    if (!$isActive) continue;

                    $customerData = $customerCohorts[$customerId];
                    if ($customerData['cohort_period'] !== $cohortPeriod) continue;

                    // 检查该客户在此时间段是否有订单
                    $hasOrderInPeriod = false;
                    $customerRevenue = 0;
                    $customerOrders = 0;

                    foreach ($customerData['orders'] as $order) {
                        $orderDate = \Carbon\Carbon::parse($order['date_created']);
                        $orderPeriod = $orderDate->startOfMonth()->format('Y-m-d');

                        if ($orderPeriod === $period['period_key']) {
                            $hasOrderInPeriod = true;
                            $customerRevenue += $order['total'];
                            $customerOrders++;
                        }
                    }

                    if ($hasOrderInPeriod) {
                        $activeCustomers++;
                        $totalRevenue += $customerRevenue;
                        $totalOrders += $customerOrders;
                        // 只有本月有订单的客户才能进入下一周期
                        $nextPeriodActiveIds[$customerId] = true;
                    }
                }

                // 更新活跃队列：只保留本月有订单的客户，没有订单的从队列中剔除
                $activeCustomerIds = $nextPeriodActiveIds;

                // 计算留存率（基于cohort初始总客户数）
                $retentionRate = $cohort['total_customers'] > 0
                    ? round(($activeCustomers / $cohort['total_customers']) * 100, 1)
                    : 0;

                $cohort['periods'][$relativePeriod] = [
                    'period_index' => $relativePeriod,
                    'period_key' => $period['period_key'],
                    'period_label' => $period['period_label'],
                    'active_customers' => $activeCustomers,
                    'retention_rate' => $retentionRate,
                    'total_revenue' => round($totalRevenue, 2, PHP_ROUND_HALF_UP),
                    'total_orders' => $totalOrders,
                    'avg_revenue_per_customer' => $activeCustomers > 0 ? round($totalRevenue / $activeCustomers, 2, PHP_ROUND_HALF_UP) : 0
                ];

                // 如果已经没有活跃客户了，后续周期都应该是0，可以提前退出
                if (empty($activeCustomerIds)) {
                    // 后续周期都设置为0（如果还有的话）
                    $remainingPeriods = array_slice($periods, $periodIndex + 1);
                    foreach ($remainingPeriods as $remainingPeriod) {
                        $remainingPeriodDate = \Carbon\Carbon::parse($remainingPeriod['period_key']);
                        $remainingRelativePeriod = $cohortStartDate->diffInMonths($remainingPeriodDate);
                        if ($remainingRelativePeriod >= 0) {
                            $cohort['periods'][$remainingRelativePeriod] = [
                                'period_index' => $remainingRelativePeriod,
                                'period_key' => $remainingPeriod['period_key'],
                                'period_label' => $remainingPeriod['period_label'],
                                'active_customers' => 0,
                                'retention_rate' => 0,
                                'total_revenue' => 0,
                                'total_orders' => 0,
                                'avg_revenue_per_customer' => 0
                            ];
                        }
                    }
                    break; // 提前退出循环
                }
            }

            // 按周期索引排序
            ksort($cohort['periods']);
        }

        // ---- 构建留存率表格数据 ----
        $cohortTable = [];
        $maxPeriods = 0;

        // 按cohort时间排序
        ksort($cohortData);

        unset($cohort);
        foreach ($cohortData as $cohort) {
            $row = [
                'cohort_period' => $cohort['cohort_period'],
                'cohort_label' => $cohort['cohort_label'],
                'total_customers' => $cohort['total_customers'],
                'retention_rates' => []
            ];

            $periodCount = count($cohort['periods']);
            $maxPeriods = max($maxPeriods, $periodCount);

            foreach ($cohort['periods'] as $period) {
                $row['retention_rates'][] = [
                    'period_key'        => $period['period_key'],
                    'retention_rate'    => $period['retention_rate'], // 留存率（百分比）
                    'active_customers'  => $period['active_customers'], // 实际人数
                ];
            }

            $cohortTable[] = $row;
        }

        // ---- 计算平均留存率 ----
        $avgRetentionRates = [];
        for ($i = 0; $i < $maxPeriods; $i++) {
            $rates = [];
            $activeCounts = [];
            foreach ($cohortTable as $row) {
                if (isset($row['retention_rates'][$i])) {
                    $rates[] = $row['retention_rates'][$i]['retention_rate'];
                    $activeCounts[] = $row['retention_rates'][$i]['active_customers'];
                }
            }

            $avgRetentionRates[] = [
                'period_key'         => $periods[$i]['period_key'] ?? null,
                'avg_retention_rate' => count($rates) > 0 ? round(array_sum($rates) / count($rates), 1, PHP_ROUND_HALF_UP) : 0,
                'cohort_count'       => count($rates),
                'active_customers'   => array_sum($activeCounts),
            ];
        }

        // ---- Cohort汇总统计 ----
        $cohortSummary = [];
        foreach ($cohortData as $cohort) {
            $totalRevenue = 0;
            $totalOrders = 0;

            foreach ($cohort['periods'] as $period) {
                $totalRevenue += $period['total_revenue'];
                $totalOrders += $period['total_orders'];
            }

            $cohortSummary[] = [
                'cohort_period' => $cohort['cohort_period'],
                'cohort_label' => $cohort['cohort_label'],
                'total_customers' => $cohort['total_customers'],
                'total_revenue' => round($totalRevenue, 2, PHP_ROUND_HALF_UP),
                'total_orders' => $totalOrders,
                'avg_revenue_per_customer' => $cohort['total_customers'] > 0
                    ? round($totalRevenue / $cohort['total_customers'], 2, PHP_ROUND_HALF_UP) : 0,
                'avg_orders_per_customer' => $cohort['total_customers'] > 0
                    ? round($totalOrders / $cohort['total_customers'], 1, PHP_ROUND_HALF_UP) : 0
            ];
        }

        return [
            'summary' => [
                'total_customers' => $totalCustomers,
                'analyzed_customers' => count($customerCohorts),
                'period_start' => $cohortStart,
                'period_end' => $cohortEnd,
                'total_cohorts' => count($cohortData),
                'max_periods' => $maxPeriods,
            ],
            'cohort_table' => $cohortTable,
            'retention_rates' => $avgRetentionRates,
            'cohort_summary' => $cohortSummary
        ];
    }

    /**
     * 加载订单及其关联的客户信息
     *
     *
     * - wc_orders.site_id = wc_customers.site_id
     *
     * @param int|null $siteId 站点ID
     * @param string|null $startDate 开始日期
     * @param string|null $endDate 结束日期
     * @return \Illuminate\Database\Eloquent\Collection 订单集合
     */
    private function loadOrdersWithCustomersJoin(?int $siteId, ?string $startDate = null, ?string $endDate = null): \Illuminate\Database\Eloquent\Collection
    {
        // 获取用户有权限的站点ID列表
        $userSiteIds = $this->siteService->getUserSiteIds();
//        $userSiteIds = [6, 2, 3]; //TODO 测试完了记得删除

        if (empty($userSiteIds)) {
            paramError('用户没有权限访问任何站点', 403);
        }

        // 如传入具体 site_id，先校验是否在权限列表中
        if ($siteId && !in_array($siteId, $userSiteIds)) {
            paramError('无权限访问该站点数据', 403);
        }

        $allowedSiteIds = $siteId ? [$siteId] : $userSiteIds;

        // 确保 site_id 必须相等
        $baseQuery = \Illuminate\Support\Facades\DB::table('wc_orders as o')
            ->select([
                'o.*',
                'c.id as customer_table_id',
                'c.first_name',
                'c.last_name',
                'c.email',
                'c.site_id as customer_site_id',
            ])
            ->join('wc_customers as c', function($join) use ($allowedSiteIds) {
                $join->on('o.customer_id', '=', 'c.id')
                     ->whereIn('c.site_id', $allowedSiteIds)
                     // 确保订单的 site_id = 客户的 site_id
                     ->whereColumn('o.site_id', 'c.site_id');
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
            ->orderBy('o.date_created', 'asc')
            ->orderBy('o.id', 'asc');

        $results = $baseQuery->get();

        // 组装数据为订单模型结构
        $ordersMap = [];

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
            }
        }

        return new \Illuminate\Database\Eloquent\Collection(array_values($ordersMap));
    }
}
