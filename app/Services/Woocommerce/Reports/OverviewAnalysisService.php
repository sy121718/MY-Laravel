<?php

namespace App\Services\Woocommerce\Reports;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
// ReturningCustomersAnalysisService
/**
 * 客户概览分析服务
 *
 * - 客户总数：所有客户的数量统计
 * - 付费客户：有过购买行为的客户数量
 * - 新用户：第一个订单在分析时间段内的客户
 * - 回头客：第一个订单在分析时间段之前，但在分析时间段内有购买的客户
 * - 订单统计：分析时间段内的订单总数和收入总额
 * - 价值指标：平均订单价值(AOV)和平均客户价值(ACV)
 *
 */
class OverviewAnalysisService extends BaseCustomerAnalysisService
{
    /**
     * 构造函数 - 依赖注入模型（PHP8 构造函数属性提升）
     */
    public function __construct(
        protected \App\Models\Woocommerce\Customers\CustomerModel $customerModel,
        protected \App\Models\Woocommerce\Orders\OrderModel $orderModel,
        protected \App\Services\Woocommerce\Site\SiteService $siteService,
    ) {}
    /**
     * 执行客户概览分析
     *
     * @param array $data 分析参数数组
     * @return array 客户概览分析结果
     */
    public function analyze(array $data): array
    {
        // 解析通用参数（站点ID、开始时间、结束时间、分组方式等）
        $params = $this->parseCommonParams($data);

        // 处理快捷时间范围（zoom 参数优先级高于 start_date/end_date）
        $dateRange = $this->processZoomFilter($data);
        if ($dateRange) {
            $params['start_date'] = $dateRange['start_date'];
            $params['end_date'] = $dateRange['end_date'];
        }

        // 记录分析开始日志
        Log::info('OverviewAnalysisService 开始分析', [
            'params' => $params,
            'input_data' => $data
        ]);

        // 获取用户有权限的站点ID列表
        $userSiteIds = $this->siteService->getUserSiteIds();
     
        // 启用SQL查询日志
        DB::enableQueryLog();

        // 加载指定站点的客户数据，包含其关联的订单信息
        // 如果没有指定站点，loadCustomersWithOrders 会加载所有客户，但我们需要限制为用户有权限的站点
        $customers = $this->loadCustomersWithOrders($params['site_id']);
        
        // 如果没有指定站点，需要过滤掉用户没有权限的站点的客户
        if (!$params['site_id']) {
            $customers = $customers->filter(function($customer) use ($userSiteIds) {
                return in_array($customer->site_id, $userSiteIds);
            });
        }
        // 记录SQL查询日志
        $queries = DB::getQueryLog();
        Log::info('OverviewAnalysisService SQL查询记录', [
            'query_count' => count($queries),
            'queries' => $queries
        ]);

        // 初始化统计变量（这些数值会根据时间范围动态计算）
        $activeCustomers = 0;     // 在指定时间段内有订单活动的客户数
        $payingCustomers = 0;     // 在指定时间段内有订单活动的付费客户数
        $noOrderCustomers = 0;    // 没有订单的客户数量

        // 初始化新用户和回头客计数器
        $newCustomers = $returningCustomers = 0;

        // 检查是否需要时间筛选
        $hasTimeFilter = $this->hasTimeFilter($params['start_date'], $params['end_date']);
        // 获取分析时间段的开始和结束时间（如果有时间筛选的话）
        $periodStart = $hasTimeFilter ? \Carbon\Carbon::parse($params['start_date'])->startOfDay() : null;
        $periodEnd = $hasTimeFilter ? \Carbon\Carbon::parse($params['end_date'])->endOfDay() : null;

        // 直接从订单表查询订单总数和总收入（更高效、准确）
        $orderQuery = $this->orderModel
            ->whereIn('status', ['completed', 'processing', 'on-hold'])
            ->where('total', '>=', 1.0);
        // 应用站点筛选
        if ($params['site_id']) {
            // 验证用户是否有权限访问该站点
            if (!in_array($params['site_id'], $userSiteIds)) {
                paramError('用户没有权限访问该站点', 403);
            }
            $orderQuery->where('site_id', $params['site_id']);
        } else {
            // 如果没有指定站点，限制为用户有权限的站点
            $orderQuery->whereIn('site_id', $userSiteIds);
        }
        // 应用时间筛选
        if ($hasTimeFilter) {
            $orderQuery->whereBetween('date_created', [$periodStart, $periodEnd]);
        }
        // 统计订单总数和总收入
        $totalOrders = $orderQuery->count();
        $totalRevenue = $orderQuery->sum('total');

        // 记录客户数据加载结果
        Log::info(' 客户数据加载完成', [
            'total_customers_loaded' => $customers->count(),
            'site_id' => $params['site_id'],
            'has_time_filter' => $hasTimeFilter,
            'period' => $hasTimeFilter ? ($params['start_date'] . ' 到 ' . $params['end_date']) : '全部时间'
        ]);

        // 遍历所有客户，分析其在指定时间段内的行为
        foreach ($customers as $customer) {
            // 获取当前客户的所有订单
            $orders = $customer->orders;

            // 如果客户没有订单，记录并跳过
            if ($orders->isEmpty()) {
                $noOrderCustomers++;
                continue;
            }
            // 应用时间筛选
            $periodOrders = $this->applyTimeFilter($orders, $params['start_date'], $params['end_date']);
            
            // 如果客户在分析时间段内没有订单，跳过（不统计为活跃客户）
            if ($periodOrders->isEmpty()) {
                continue;
            }
            
            // 该客户在分析时间段内有订单活动，计入活跃客户数
            $activeCustomers++;

            // 如果该客户是付费客户，计入付费客户数
            if ($customer->is_paying_customer) {
                $payingCustomers++;
            }

            // 判断客户类型：新用户 vs 回头客（只在有时间筛选时进行）
            if ($hasTimeFilter) {
                // 获取客户的第一个订单日期（从所有历史订单中获取）
                $firstOrder = $orders->min('date_created');
                $firstOrderDateTime = \Carbon\Carbon::parse($firstOrder);
                
                // 获取客户的总订单数（所有历史订单）
                $totalOrderCount = $orders->count();
                
                // 判断客户类型：新用户 || 回头客
                // 新用户定义：第一个订单在时间段内（可以多次购买）
                // 回头客定义：第一个订单不在时间段内（在时间段之前），但在时间段内有订单，且总订单数 >= 2
                if ($firstOrderDateTime->between($periodStart, $periodEnd)) {
                    // 第一个订单在时间段内 → 新用户（不管时间段内购买多少次）
                    $newCustomers++;
                } elseif ($totalOrderCount >= 2) {
                    // 第一个订单在时间段之前，但总订单数 >= 2，且在时间段内有订单 → 回头客
                    $returningCustomers++;
                }
                // 注意：如果第一个订单在时间段之前，但总订单数只有1个（且这个订单在时间段内）
                // 这种情况理论上不应该出现，因为第一个订单应该在时间段之前
                // 但为了逻辑完整性，这种情况不统计为新用户也不统计为回头客
            } else {
                // 没有时间筛选时，所有客户都算作活跃客户，不区分新用户和回头客
                // 或者可以根据业务需求设定其他逻辑
            }
            
        }

        // 计算客户总数
        $totalCustomers = $activeCustomers + $noOrderCustomers;

        // 记录分析结果
        $result = [
            'total_customers' => $totalCustomers,                                                                      // 客户总数（活跃客户 + 无订单客户）
            'active_customers' => $activeCustomers,                                                                    // 活跃客户数（有时间筛选时为时间段内活跃客户，无时间筛选时为全部有订单客户）
            'paying_customers' => $payingCustomers,                                                                    // 付费客户数（有时间筛选时为时间段内活跃付费客户，无时间筛选时为全部付费客户）
            'no_order_customers' => $noOrderCustomers,                                                                 // 没有订单的客户数量
            'new_customers' => $newCustomers,                                                                          // 新用户数（只在有时间筛选时统计）
            'returning_customers' => $returningCustomers,                                                              // 回头客数（只在有时间筛选时统计）
            'total_orders' => $totalOrders,                                                                              // 订单总数（有时间筛选时为时间段内订单，无时间筛选时为全部订单）
            'total_revenue' => round($totalRevenue, 2, PHP_ROUND_HALF_UP),                                            // 收入总额（有时间筛选时为时间段内收入，无时间筛选时为全部收入）
            'avg_order_value' => round($totalOrders ? $totalRevenue / $totalOrders : 0, 2, PHP_ROUND_HALF_UP),       // 平均订单价值(AOV)
            'avg_customer_value' => round($activeCustomers ? $totalRevenue / $activeCustomers : 0, 2, PHP_ROUND_HALF_UP), // 平均客户价值(ACV)，基于活跃客户计算
        ];



        // 返回客户概览分析结果
        return $result;
    }
}

