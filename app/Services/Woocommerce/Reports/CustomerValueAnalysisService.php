<?php
declare(strict_types=1);
namespace App\Services\Woocommerce\Reports;

class CustomerValueAnalysisService extends BaseCustomerAnalysisService
{
    /**
     */
    public function __construct(
        protected \App\Models\Woocommerce\Customers\CustomerModel $customerModel,
        protected \App\Models\Woocommerce\Orders\OrderModel $orderModel,
    ) {}
    public function analyze(array $param): array
    {
        $params = $this->parseCommonParams($param);
        
        // 处理快捷时间范围（zoom 参数优先级高于 start_date/end_date）
        $dateRange = $this->processZoomFilter($param);
        if ($dateRange) {
            $params['start_date'] = $dateRange['start_date'];
            $params['end_date'] = $dateRange['end_date'];
        }
        
        // 加载客户数据
        $customers = $this->loadCustomersWithOrders($params['site_id']);
        
        // 如果没有指定时间范围，使用订单数据的时间范围
        if (!$params['start_date'] || !$params['end_date']) {
            $orders = $customers->flatMap(function($customer) {
                return $customer->orders ?? collect();
            });
            
            if ($orders->isNotEmpty()) {
                $params['start_date'] = \Carbon\Carbon::parse($orders->min('date_created'))->format('Y-m-d');
                $params['end_date'] = \Carbon\Carbon::parse($orders->max('date_created'))->format('Y-m-d');
            } else {
                // 如果没有订单，使用默认时间范围（最近一个月）
                $params['end_date'] = now()->format('Y-m-d');
                $params['start_date'] = now()->subMonth()->format('Y-m-d');
            }
        }
        $periods = $this->generatePeriods($params['start_date'], $params['end_date'], $params['group_by']);

        $summary = [
            'total_customers' => 0,
            'active_customers' => 0,
            'total_orders' => 0,
            'total_revenue' => 0,
            'avg_order_value' => 0,
            'avg_customer_value' => 0,
            'avg_customer_lifetime_value' => 0,
            'avg_orders_per_customer' => 0,
            'period_start' => $params['start_date'],
            'period_end' => $params['end_date'],
            'group_by' => $params['group_by'],
        ];

        $trendData = [];
        $customerLifetimeValues = [];

        foreach ($periods as $period) {
            $stats = [
                'period' => $period['label'],
                'active_customers' => 0,
                'orders' => 0,
                'revenue' => 0,
                'avg_order_value' => 0,
                'avg_customer_value' => 0,
            ];

            foreach ($customers as $customer) {
                $orders = $customer->orders;
                if ($orders->isEmpty()) continue;

                $periodOrders = $this->filterOrdersByPeriod($orders, $period['start'], $period['end']);

                if ($periodOrders->isNotEmpty()) {
                    $stats['active_customers']++;
                    $summary['active_customers']++;

                    $orderCount = $periodOrders->count();
                    $revenue = $this->calculateOrdersRevenue($periodOrders);

                    $stats['orders'] += $orderCount;
                    $stats['revenue'] += $revenue;
                    $summary['total_orders'] += $orderCount;
                    $summary['total_revenue'] += $revenue;

                    // 计算客户生命周期价值 (CLV)
                    $allOrders = $customer->orders;
                    $customerTotalRevenue = $this->calculateOrdersRevenue($allOrders);
                    $firstOrderDate = $allOrders->min('date_created');
                    $lastOrderDate = $allOrders->max('date_created');

                    $lifespanDays = \Carbon\Carbon::parse($firstOrderDate)
                        ->diffInDays(\Carbon\Carbon::parse($lastOrderDate)) + 1;

                    $clv = $customerTotalRevenue * ($lifespanDays / 365) * 1.2;
                    $customerLifetimeValues[] = $clv;
                }
            }

            $stats['avg_order_value'] = $stats['orders'] > 0
                ? round($stats['revenue'] / $stats['orders'], 2, PHP_ROUND_HALF_UP) : 0;
            $stats['avg_customer_value'] = $stats['active_customers'] > 0
                ? round($stats['revenue'] / $stats['active_customers'], 2, PHP_ROUND_HALF_UP) : 0;
            $stats['revenue'] = round($stats['revenue'], 2, PHP_ROUND_HALF_UP);

            $trendData[] = $stats;
        }

        $summary['total_customers'] = $customers->count();
        $summary['total_revenue'] = round($summary['total_revenue'], 2, PHP_ROUND_HALF_UP);
        $summary['avg_order_value'] = $summary['total_orders'] > 0
            ? round($summary['total_revenue'] / $summary['total_orders'], 2, PHP_ROUND_HALF_UP) : 0;
        $summary['avg_customer_value'] = $summary['active_customers'] > 0
            ? round($summary['total_revenue'] / $summary['active_customers'], 2, PHP_ROUND_HALF_UP) : 0;
        $summary['avg_orders_per_customer'] = $summary['active_customers'] > 0
            ? round($summary['total_orders'] / $summary['active_customers'], 2, PHP_ROUND_HALF_UP) : 0;
        $summary['avg_customer_lifetime_value'] = count($customerLifetimeValues) > 0
            ? round(array_sum($customerLifetimeValues) / count($customerLifetimeValues), 2, PHP_ROUND_HALF_UP) : 0;

        // 客户价值分段统计
        $valueSegments = [
            'high_value' => 0,
            'medium_value' => 0,
            'low_value' => 0,
        ];

        if (count($customerLifetimeValues) > 0) {
            $avgCLV = $summary['avg_customer_lifetime_value'];
            $highThreshold = $avgCLV * 1.5;
            $lowThreshold = $avgCLV * 0.5;

            foreach ($customerLifetimeValues as $clv) {
                if ($clv > $highThreshold) {
                    $valueSegments['high_value']++;
                } elseif ($clv > $lowThreshold) {
                    $valueSegments['medium_value']++;
                } else {
                    $valueSegments['low_value']++;
                }
            }
        }

        return [
            'summary' => $summary,
            'trend_data' => $trendData,
            'value_segments' => $valueSegments,
        ];
    }
}
