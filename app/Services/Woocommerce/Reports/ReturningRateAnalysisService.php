<?php
declare(strict_types=1);

namespace App\Services\Woocommerce\Reports;

/**
 * 区间回头客占比分析服务
 *
 * 核心指标卡片：
 * - 区间内客户数（至少有 1 笔有效订单）
 * - 区间内订单 ≥ 2 的客户数
 * - 区间内回头客占比（订单 ≥ 2 的客户数 ÷ 区间内客户数）
 * - 明细表：区间内重复购买客户名单、购买次数、消费总额、账单国家、商品数量
 */
class ReturningRateAnalysisService extends BaseCustomerAnalysisService
{
    /**
     * 区间回头客占比分析
     *
     * @param array $param
     * @return array
     */
    public function analyze(array $param): array
    {
        $params = $this->parseCommonParams($param);

        // 必须有明确的时间区间
        if (empty($params['start_date']) || empty($params['end_date'])) {
            // 默认最近30天
            $params['start_date'] = now()->subDays(30)->format('Y-m-d');
            $params['end_date'] = now()->format('Y-m-d');
        }

        $siteId = $params['site_id'] ? (int) $params['site_id'] : null;

        // 只加载区间内的有效订单（状态 / 金额 已在 loadOrdersWithCustomers 中处理）
        $orders = $this->loadOrdersWithCustomers(
            $siteId,
            $params['start_date'],
            $params['end_date']
        );

        if ($orders->isEmpty()) {
            return $this->emptyResult($params['start_date'], $params['end_date']);
        }

        // 按邮箱分组订单（区间内）
        $ordersByEmail = $orders
            ->filter(function ($order) {
                return $order->customer && !empty($order->customer->email);
            })
            ->groupBy(function ($order) {
                // 以邮箱为标准，忽略大小写和前后空格
                return strtolower(trim($order->customer->email));
            });

        // 区间内至少有 1 单的“邮箱”数量
        $periodCustomerCount = $ordersByEmail->count();

        $repeatCustomerCount = 0;
        $repeatCustomerList = [];

        // 以邮箱为维度遍历客户
        foreach ($ordersByEmail as $emailKey => $customerOrders) {
            $orderCount = $customerOrders->count();
            $firstOrder = $customerOrders->first();
            $customer = $firstOrder->customer;

            // 账单国家：从订单的 billing 信息中取（若有），否则占位符
            $billingCountry = $firstOrder->billing->country ?? null;

            // 商品数量：统计该客户在区间内所有订单的商品总数（如有 items 关联）
            $productQuantity = 0;
            foreach ($customerOrders as $order) {
                if (isset($order->items)) {
                    foreach ($order->items as $item) {
                        $productQuantity += (int) ($item->quantity ?? 0);
                    }
                }
            }

            // 统计区间内订单≥2的客户数量（回头客定义：区间内同一邮箱订单出现≥2次）
            if ($orderCount >= 2) {
                $repeatCustomerCount++;
            }

            // 明细列表：包含区间内所有有订单的邮箱，由前端自行筛选“回头客”
            // 如同一邮箱对应多个 customer_id，这里取首个 ID
            $customerIds = $customerOrders->pluck('customer_id')->unique()->values()->toArray();
            $primaryCustomerId = count($customerIds) > 0 ? (int) $customerIds[0] : null;

            $repeatCustomerList[] = [
                'customer_id'      => $primaryCustomerId,
                'customer_email'   => $customer->email ?? $emailKey,
                'order_count'      => $orderCount,
                'revenue'          => round($this->calculateOrdersRevenue($customerOrders), 2),
                'billing_country'  => $billingCountry,
                'product_quantity' => $productQuantity,
            ];
        }

        // 区间内回头客占比
        $periodReturningRate = $periodCustomerCount > 0
            ? round(($repeatCustomerCount / $periodCustomerCount) * 100, 2)
            : 0.0;

        // 排序明细：按消费总额从高到低
        usort($repeatCustomerList, fn($a, $b) => $b['revenue'] <=> $a['revenue']);

        return [
            'period' => [
                'start_date' => $params['start_date'],
                'end_date' => $params['end_date'],
            ],
            'core_metrics' => [
                'period_customer_count'   => $periodCustomerCount,
                'period_repeat_customers' => $repeatCustomerCount,
                'period_returning_rate'   => $periodReturningRate,
            ],
            'list' => $repeatCustomerList,
        ];
    }

    /**
     * 区间无数据时的空结果
     */
    private function emptyResult(string $startDate, string $endDate): array
    {
        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'core_metrics' => [
                'period_customer_count'   => 0,
                'period_repeat_customers' => 0,
                'period_returning_rate'   => 0.0,
            ],
            'list' => [],
        ];
    }
}


