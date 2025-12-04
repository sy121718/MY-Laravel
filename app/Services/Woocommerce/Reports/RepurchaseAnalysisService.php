<?php
declare(strict_types=1);

namespace App\Services\Woocommerce\Reports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * 复购分析服务
 *
 * 分析逻辑：
 *  自定义时间区间用于判断用户的首购时间，划分新/老用户
 *    - 新用户：首购时间在分析区间内的用户
 *    - 老用户：首购时间在分析区间外的用户
 *  统计这些用户在分析区间内的订单和复购情况
 *    - 只统计在区间内有订单的用户
 *    - 复购：用户在区间内订单数≥2
 *
 *
 * - 输出顶部五个核心指标 + 新/老用户的复购拆解
 */
class RepurchaseAnalysisService extends BaseCustomerAnalysisService
{
    public function analyze(array $param): array
    {
        $params = $this->normalizeParams($param);
        [$periodStart, $periodEnd] = $this->resolvePeriod($params['start_date'], $params['end_date']);

        Log::info('RepurchaseAnalysisService 开始分析', [
            'site_id' => $params['site_id'],
            'start_date' => $periodStart->toDateString(),
            'end_date' => $periodEnd->toDateString(),
        ]);

        // 获取用户有权限的站点ID列表
        $userSiteIds = $this->siteService->getUserSiteIds();

//        $userSiteIds = [6, 2, 3]; //TODO 测试完了记得删除
        $siteId = $params['site_id'] ? (int) $params['site_id'] : null;

        if ($siteId && !in_array($siteId, $userSiteIds, true)) {
            paramError('无权限访问该站点数据', 403);
        }

        $allowedSiteIds = $siteId ? [$siteId] : $userSiteIds;
        $allOrders = DB::table('wc_customers as c')
            ->join('wc_orders as o', function($join) use ($allowedSiteIds) {
                $join->on('c.id', '=', 'o.customer_id')
                    ->on('c.site_id', '=', 'o.site_id')
                    ->whereIn('o.site_id', $allowedSiteIds)
                    ->whereIn('o.status', ['completed', 'processing', 'on-hold'])
                    ->where('o.total', '>=', 1.0);
            })
            ->whereIn('c.site_id', $allowedSiteIds)
            ->select([
                'c.id as customer_id',
                'c.email',
                'o.id as order_id',
                'o.total',
                'o.date_created'
            ])
            ->orderBy('o.date_created', 'asc')
            ->get();

        if ($allOrders->isEmpty()) {
            return $this->emptyResult($periodStart, $periodEnd);
        }

        // 按邮箱分组所有订单（用于判断首购时间）
        $ordersByEmail = $this->groupOrdersByEmailFromRaw($allOrders);

        // 筛选分析区间内的订单（用于统计区间内的订单和复购情况）
        $periodOrders = $allOrders->filter(function($order) use ($periodStart, $periodEnd) {
            $orderDateTime = Carbon::parse($order->date_created);
            return $orderDateTime->between($periodStart, $periodEnd);
        });

        if ($periodOrders->isEmpty()) {
            return $this->emptyResult($periodStart, $periodEnd);
        }

        $ordersInPeriodByEmail = $this->groupOrdersByEmailFromRaw($periodOrders);

        // 计算新用户统计
        $newStats = $this->calculateNewCustomerStatsFromRaw(
            $ordersInPeriodByEmail,
            $ordersByEmail,
            $periodStart,
            $periodEnd
        );

        // 计算老用户统计
        $oldStats = $this->calculateOldCustomerStatsFromRaw(
            $ordersInPeriodByEmail,
            $ordersByEmail,
            $periodStart
        );

        $summary = $this->buildSummaryCardsFromRaw($periodOrders, $ordersInPeriodByEmail, $newStats, $oldStats);

        // 构建客户列表数据（用于表格展示）
        [$newUserList, $oldUserList] = $this->buildCustomerListFromRaw(
            $ordersInPeriodByEmail,
            $ordersByEmail,
            $periodStart,
            $periodEnd
        );

        $result = [
            'period' => [
                'start_date' => $periodStart->toDateString(),
                'end_date' => $periodEnd->toDateString(),
            ],
            'summary' => $summary,
            'new_user' => array_merge($newStats, ['list' => $newUserList]),
            'old_user' => array_merge($oldStats, ['list' => $oldUserList]),
        ];

        Log::info('RepurchaseAnalysisService 分析完成', ['result_preview' => $result['summary']]);

        return $result;
    }

    private function normalizeParams(array $param): array
    {
        $siteId = $param['site_id'] ?? null;
        // 将 site_id 转换为整数类型（如果存在）
        if ($siteId !== null) {
            $siteId = (int) $siteId;
        }

        return [
            'site_id' => $siteId,
            'start_date' => $param['start_date'] ?? null,
            'end_date' => $param['end_date'] ?? null,
        ];
    }

    /**
     * 确定分析区间，默认取上一个自然月
     *
     * 自定义时间区间的作用：
     * 1. 用于判断用户的首购时间，划分新/老用户
     *    - 首购时间在区间内 → 新用户
     *    - 首购时间在区间外 → 老用户
     * 2. 用于筛选订单，统计用户在区间内的订单和复购情况
     */
    private function resolvePeriod(?string $startDate, ?string $endDate): array
    {
        if (empty($startDate) || empty($endDate)) {
            $lastMonth = Carbon::now()->subMonth();
            $periodStart = $lastMonth->copy()->startOfMonth();
            $periodEnd = $lastMonth->copy()->endOfMonth();
        } else {
            $periodStart = Carbon::parse($startDate)->startOfDay();
            $periodEnd = Carbon::parse($endDate)->endOfDay();
        }

        if ($periodStart->gt($periodEnd)) {
            [$periodStart, $periodEnd] = [$periodEnd->copy()->startOfDay(), $periodStart->copy()->endOfDay()];
        }

        return [$periodStart, $periodEnd];
    }

    /**
     * 将原生 SQL 查询结果按客户邮箱分组并按时间排序
     * 用于处理 DB::table 查询的结果
     */
    private function groupOrdersByEmailFromRaw(Collection $orders): Collection
    {
        return $orders
            ->map(function($order) {
                // 如果邮箱为空，使用 "未知邮箱_客户id" 作为标识
                if (empty($order->email)) {
                    $order->email = '未知邮箱_' . $order->customer_id;
                }
                return $order;
            })
            ->groupBy(function($order) {
                // 按邮箱地址分组（转小写，去除空格）
                return strtolower(trim($order->email));
            })
            ->map(fn(Collection $emailOrders) => $emailOrders->sortBy('date_created')->values());
    }


    /**
     * 从原生 SQL 查询结果计算新用户统计
     */
    private function calculateNewCustomerStatsFromRaw(
        Collection $periodOrdersByEmail,
        Collection $allOrdersByEmail,
        Carbon $periodStart,
        Carbon $periodEnd
    ): array {
        $customerCount = 0;
        $ordersCount = 0;
        $revenue = 0.0;
        $multiOrderCustomers = 0;

        foreach ($periodOrdersByEmail as $email => $orders) {
            // 从全部订单中获取首购时间（用于判断是否为新用户）
            $firstOrderDate = $this->getFirstOrderDateByEmailFromRaw($allOrdersByEmail, $email);
            if (!$firstOrderDate) {
                continue;
            }

            // 判断是否为新用户：首购时间在分析区间内
            $isNew = $firstOrderDate->between($periodStart, $periodEnd);
            if (!$isNew) {
                continue;
            }

            // 统计新用户在区间内的订单情况
            $customerCount++;
            $ordersCount += $orders->count();
            $revenue += $this->calculateOrdersRevenueFromRaw($orders);

            // 复购：在区间内订单数≥2
            if ($orders->count() > 1) {
                $multiOrderCustomers++;
            }
        }

        $repurchaseRate = $customerCount > 0
            ? round(($multiOrderCustomers / $customerCount) * 100, 2)
            : 0.0;

        return [
            'customer_count' => $customerCount,
            'order_count' => $ordersCount,
            'revenue' => round($revenue, 2),
            'multi_order_customers' => $multiOrderCustomers,
            'repurchase_rate' => $repurchaseRate,
        ];
    }


    /**
     * 从原生 SQL 查询结果计算老用户统计
     */
    private function calculateOldCustomerStatsFromRaw(
        Collection $periodOrdersByEmail,
        Collection $allOrdersByEmail,
        Carbon $periodStart
    ): array {
        $customerCount = 0;
        $ordersCount = 0;
        $revenue = 0.0;
        $multiOrderCustomers = 0;

        foreach ($periodOrdersByEmail as $email => $orders) {
            $firstOrderDate = $this->getFirstOrderDateByEmailFromRaw($allOrdersByEmail, $email);
            // 老用户：首购时间早于区间开始时间（区间之前有订单）
            if (!$firstOrderDate || $firstOrderDate->gte($periodStart)) {
                continue;
            }

            // 统计老用户在区间内的订单情况
            $orderCount = $orders->count();
            $customerCount++;
            $ordersCount += $orderCount;
            $revenue += $this->calculateOrdersRevenueFromRaw($orders);

            // 复购：在区间内订单数≥2
            if ($orderCount > 1) {
                $multiOrderCustomers++;
            }
        }

        return [
            'customer_count' => $customerCount,
            'order_count' => $ordersCount,
            'revenue' => round($revenue, 2),
            'multi_order_customers' => $multiOrderCustomers,
        ];
    }


    /**
     * 从原生 SQL 查询结果构建汇总统计卡片
     */
    private function buildSummaryCardsFromRaw(
        Collection $periodOrders,
        Collection $periodOrdersByEmail,
        array $newStats,
        array $oldStats
    ): array {
        $totalCustomers = $periodOrdersByEmail->count();
        $totalOrders = $periodOrders->count();
        $totalRevenue = round($this->calculateOrdersRevenueFromRaw($periodOrders), 2);
        $avgCustomerValue = $totalCustomers > 0
            ? round($totalRevenue / $totalCustomers, 2)
            : 0.0;

        // 总复购率 = (新复购用户数 + 老复购用户数) / 总下单客户数
        $repurchaseBase = $totalCustomers;
        $repurchaseCustomers = $newStats['multi_order_customers'] + $oldStats['multi_order_customers'];
        $overallRepurchaseRate = $repurchaseBase > 0
            ? round(($repurchaseCustomers / $repurchaseBase) * 100, 2)
            : 0.0;

        return [
            'total_order_customers' => $totalCustomers,
            'total_orders' => $totalOrders,
            'sales_amount' => $totalRevenue,
            'avg_customer_value' => $avgCustomerValue,
            'overall_repurchase_rate' => $overallRepurchaseRate,
        ];
    }


    /**
     * 从原生 SQL 查询结果获取客户的首购时间
     */
    private function getFirstOrderDateByEmailFromRaw(Collection $ordersByEmail, string $email): ?Carbon
    {
        $emailKey = strtolower(trim($email));
        $orders = $ordersByEmail->get($emailKey);
        if (!$orders || $orders->isEmpty()) {
            return null;
        }

        // 由于订单已经按时间排序，first() 就是最早的订单
        return Carbon::parse($orders->first()->date_created);
    }

    /**
     * 从原生 SQL 查询结果计算订单总收入
     */
    private function calculateOrdersRevenueFromRaw(Collection $orders): float
    {
        return $orders->sum('total');
    }

    /**
     * 获取客户的首购时间（按邮箱地址）
     *
     * 从客户的所有订单中获取最早的订单时间（首购时间）
     *
     * - 判断首购时间需要所有历史订单（不限制时间范围），这样才能准确判断新老用户
     * - 但统计复购时，只统计区间内的订单（限制时间范围）
     *
     * @param Collection $ordersByEmail 所有订单按邮箱分组的集合（包含所有历史订单，用于判断首购时间）
     * @param string $email 邮箱地址
     * @return Carbon|null 首购时间，如果客户没有订单则返回null
     */
    private function getFirstOrderDateByEmail(Collection $ordersByEmail, string $email): ?Carbon
    {
        // 邮箱统一转小写并去除空格
        $emailKey = strtolower(trim($email));
        /** @var Collection|null $orders */
        $orders = $ordersByEmail->get($emailKey);
        if (!$orders || $orders->isEmpty()) {
            return null;
        }

        // 由于订单已经按时间排序（groupOrdersByEmail 中已排序），first() 就是最早的订单
        return Carbon::parse($orders->first()->date_created);
    }

    /**
     * 从原生 SQL 查询结果构建客户列表数据
     */
    private function buildCustomerListFromRaw(
        Collection $periodOrdersByEmail,
        Collection $allOrdersByEmail,
        Carbon $periodStart,
        Carbon $periodEnd
    ): array {
        $newUserList = [];
        $oldUserList = [];

        foreach ($periodOrdersByEmail as $email => $orders) {
            $firstOrder = $orders->first();
            if (!$firstOrder) {
                continue;
            }
            $firstOrderDate = $this->getFirstOrderDateByEmailFromRaw($allOrdersByEmail, $email);
            if (!$firstOrderDate) {
                continue;
            }
            $orderCount = $orders->count();
            $revenue = $this->calculateOrdersRevenueFromRaw($orders);
            $isNew = $firstOrderDate->between($periodStart, $periodEnd);
            $isRepurchase = $orderCount >= 2;

            $customerData = [
                'customer_id' => $firstOrder->customer_id,
                'customer_name' => '-',
                'customer_email' => $email,
                'first_order_date' => $firstOrderDate->toDateString(),
                'order_count' => $orderCount,
                'revenue' => round($revenue, 2),
                'is_repurchase' => $isRepurchase,
            ];

            if ($isNew) {
                $newUserList[] = $customerData;
            } else {
                $oldUserList[] = $customerData;
            }
        }

        // 按销售额降序排序
        usort($newUserList, fn($a, $b) => $b['revenue'] <=> $a['revenue']);
        usort($oldUserList, fn($a, $b) => $b['revenue'] <=> $a['revenue']);

        return [$newUserList, $oldUserList];
    }

    /**
     * 构建客户列表数据（用于表格展示）
     * 返回新用户列表和老用户列表（按邮箱地址为标准）
     */
    private function buildCustomerList(
        Collection $periodOrdersByEmail,
        Collection $allOrdersByEmail,
        Carbon $periodStart,
        Carbon $periodEnd
    ): array {
        $newUserList = [];
        $oldUserList = [];

        foreach ($periodOrdersByEmail as $email => $orders) {
            $customer = $orders->first()->customer ?? null;
            if (!$customer) {
                continue;
            }

            $firstOrderDate = $this->getFirstOrderDateByEmail($allOrdersByEmail, $email);
            if (!$firstOrderDate) {
                continue;
            }

            $orderCount = $orders->count();
            $revenue = $this->calculateOrdersRevenue($orders);
            $isNew = $firstOrderDate->between($periodStart, $periodEnd);
            $isRepurchase = $orderCount >= 2;

            // 获取该邮箱对应的所有 customer_id（可能有多个）
            $customerIds = $orders->pluck('customer_id')->unique()->values()->toArray();

            $customerData = [
                'customer_id' => count($customerIds) === 1 ? $customerIds[0] : $customerIds,
                'customer_name' => trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? '')) ?: ($customer->first_name ?? '') ?: '-',
                'customer_email' => $email,
                'first_order_date' => $firstOrderDate->toDateString(),
                'order_count' => $orderCount,
                'revenue' => round($revenue, 2),
                'is_repurchase' => $isRepurchase,
            ];

            if ($isNew) {
                $newUserList[] = $customerData;
            } else {
                $oldUserList[] = $customerData;
            }
        }

        // 按销售额降序排序
        usort($newUserList, fn($a, $b) => $b['revenue'] <=> $a['revenue']);
        usort($oldUserList, fn($a, $b) => $b['revenue'] <=> $a['revenue']);

        return [$newUserList, $oldUserList];
    }

    private function emptyResult(Carbon $start, Carbon $end): array
    {
        return [
            'period' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'summary' => [
                'total_order_customers' => 0,
                'total_orders' => 0,
                'sales_amount' => 0.0,
                'avg_customer_value' => 0.0,
                'overall_repurchase_rate' => 0.0,
            ],
            'new_user' => [
                'customer_count' => 0,
                'order_count' => 0,
                'revenue' => 0.0,
                'multi_order_customers' => 0,
                'repurchase_rate' => 0.0,
                'list' => [],
            ],
            'old_user' => [
                'customer_count' => 0,
                'order_count' => 0,
                'revenue' => 0.0,
                'multi_order_customers' => 0,
                'list' => [],
            ],
        ];
    }
}
