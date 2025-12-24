<?php
declare(strict_types=1);

namespace App\Services\Woocommerce\Reports;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * 回头客整体概览统计服务
 *
 * 核心指标卡片：
 * - 总下单客户数（区间内至少有 1 笔有效订单的邮箱数）
 * - 总订单数
 * - 总销售额
 * - 平均客户价值（总销售额 ÷ 总下单客户数）
 * - 回头客数量（区间内订单数量 > 2 的邮箱数）
 * - 回头客占比（回头客数量 ÷ 总下单客户数）
 *
 * 明细表格（可选）：
 * - 回头客名单、下单次数、消费总额、平均客单价、账单国家、商品数量
 */
class ReturningCustomersOverallStatsService extends BaseCustomerAnalysisService
{
    public function analyze(array $param): array
    {
        $params = $this->parseCommonParams($param);
        $perPage = max(1, (int)($param['per_page'] ?? 20));
        $page = max(1, (int)($param['page'] ?? 1));

        $siteId = $params['site_id'] ? (int) $params['site_id'] : null;
        $startDate = $param['start_date'] ?? null;
        $endDate = $param['end_date'] ?? null;
        $billingCountry = $param['billing_country'] ?? null;

         $userSiteIds = $this->siteService->getUserSiteIds();
//        $userSiteIds = [6, 2, 3]; //TODO 测试完了记得删除
        if ($siteId && !in_array($siteId, $userSiteIds, true)) {
            paramError('无权限访问该站点数据', 403);
        }

        $allowedSiteIds = $siteId ? [$siteId] : $userSiteIds;
        $query = DB::table('wc_customers as c')
            ->join('wc_orders as o', function($join) use ($allowedSiteIds, $startDate, $endDate) {
                $join->on('c.id', '=', 'o.customer_id')
                    ->on('c.site_id', '=', 'o.site_id')
                    ->whereIn('o.site_id', $allowedSiteIds)
                    ->where('o.status', 'completed')
                    ->where('o.total', '>=', 1.0);

                // 添加时间范围筛选
                if ($startDate && $endDate) {
                    $join->whereBetween('o.date_created', [
                        \Carbon\Carbon::parse($startDate)->startOfDay(),
                        \Carbon\Carbon::parse($endDate)->endOfDay()
                    ]);
                }
            })
            ->leftJoin('wc_order_billing as b', function($join) {
                $join->on('o.id', '=', 'b.order_id')
                     ->on('o.site_id', '=', 'b.site_id');
            })
            ->whereIn('c.site_id', $allowedSiteIds)
            ->select([
                'c.id as customer_id',
                'c.email',
                'o.id as order_id',
                'o.total',
                'o.date_created',
                'b.country as billing_country'
            ])
            ->distinct();

        // 国家筛选
        if ($billingCountry) {
            $countries = is_array($billingCountry) ? $billingCountry : [$billingCountry];
            $query->whereIn('b.country', $countries);
        }

        $orderData = $query->get();

        if ($orderData->isEmpty()) {
            return $this->emptyResult($startDate, $endDate, $perPage);
        }

        // 按客户分组统计
        $customerStats = [];
        $totalRevenue = 0;
        $totalOrders = 0;
        $orderIds = [];

        foreach ($orderData as $row) {
            $email = strtolower(trim($row->email ?? ''));

            // 如果邮箱为空，补充为"未知邮箱_用户id"（用于合并统计和显示）
            if (empty($email)) {
                $email = '未知邮箱_' . $row->customer_id;
                $displayEmail = $email;
            } else {
                $displayEmail = $email;
            }

            // 同一邮箱合并统计（未知邮箱不合并，每个客户单独显示）
            if (isset($customerStats[$email])) {
                $customerStats[$email]['order_count'] += 1;
                $customerStats[$email]['revenue'] += (float)$row->total;
            } else {
                $customerStats[$email] = [
                    'email' => $displayEmail,
                    'order_count' => 1,
                    'revenue' => (float)$row->total,
                    'product_quantity' => 0,
                    'billing_country' => $row->billing_country,
                ];
            }

            $totalOrders += 1;
            $totalRevenue += (float)$row->total;
            $orderIds[] = $row->order_id;
        }

        // 查询订单商品数量
        if (!empty($orderIds)) {
            $productQuantities = DB::table('wc_order_products')
                ->whereIn('order_id', array_unique($orderIds))
                ->whereIn('site_id', $allowedSiteIds)
                ->select('order_id', DB::raw('SUM(quantity) as total_quantity'))
                ->groupBy('order_id')
                ->pluck('total_quantity', 'order_id')
                ->toArray();

            // 重新遍历订单数据，补充商品数量
            foreach ($orderData as $row) {
                $email = strtolower(trim($row->email ?? ''));
                if (empty($email)) {
                    $email = '未知邮箱_' . $row->customer_id;
                }

                $customerStats[$email]['product_quantity'] += $productQuantities[$row->order_id] ?? 0;
            }
        }

        $totalCustomers = count($customerStats);

        // 筛选回头客（订单数 >= 2）
        $returningCustomers = array_filter($customerStats, function ($stat) {
            return $stat['order_count'] >= 2;
        });

        $returningCustomerCount = count($returningCustomers);

        // 按收入排序
        usort($returningCustomers, function ($a, $b) {
            return $b['revenue'] <=> $a['revenue'];
        });

        // 分页
        $items = array_slice($returningCustomers, ($page - 1) * $perPage, $perPage);

        // 格式化数据
        $transformed = array_map(function ($item) {
            return [
                'customer_email' => $item['email'],
                'order_count' => $item['order_count'],
                'revenue' => round($item['revenue'], 2),
                'avg_order_value' => round($item['revenue'] / $item['order_count'], 2, PHP_ROUND_HALF_UP),
                'billing_country' => $item['billing_country'],
                'product_quantity' => $item['product_quantity'],
            ];
        }, $items);

        // 构建汇总统计
        $returningRate = $totalCustomers > 0
            ? round(($returningCustomerCount / $totalCustomers) * 100, 2)
            : 0.0;

        $summary = [
            'total_customers' => $totalCustomers,
            'total_orders' => $totalOrders,
            'total_revenue' => round($totalRevenue, 2),
            'avg_customer_value' => $totalCustomers > 0
                ? round($totalRevenue / $totalCustomers, 2, PHP_ROUND_HALF_UP)
                : 0.0,
            'returning_customers' => $returningCustomerCount,
            'returning_rate' => $returningRate,
            'period_start' => $startDate,
            'period_end' => $endDate,
            'billing_country' => $billingCountry,
        ];

        // 构建分页结果
        $paginator = new LengthAwarePaginator(
            $transformed,
            $returningCustomerCount,
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );

        $pagination = $paginator->toArray();
        $pagination['list'] = $pagination['data'] ?? [];
        unset($pagination['data']);

        return array_merge(['summary' => $summary], $pagination);
    }

    private function emptyResult(?string $startDate, ?string $endDate, int $perPage): array
    {
        $emptyPaginator = new LengthAwarePaginator([], 0, $perPage, 1, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);

        $summary = [
            'total_customers'     => 0,
            'total_orders'        => 0,
            'total_revenue'       => 0.0,
            'avg_customer_value'  => 0.0,
            'returning_customers' => 0,
            'returning_rate'      => 0.0,
            'period_start'        => $startDate,
            'period_end'          => $endDate,
        ];

        $pagination = $emptyPaginator->toArray();
        $pagination['list'] = $pagination['data'] ?? [];
        unset($pagination['data']);

        return array_merge(['summary' => $summary], $pagination);
    }
}


