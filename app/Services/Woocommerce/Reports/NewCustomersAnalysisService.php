<?php
declare(strict_types=1);
namespace App\Services\Woocommerce\Reports;

/**
 * 新用户分析服务--废弃了，别管他，直接跳过
 *
 * 新用户定义：
 * 以客户的第一个订单时间为准，如果第一个订单时间落在分析时间段内，则认定为该时间段的新用户。
 *
 * 核心逻辑：
 * - 判断依据：客户历史第一个订单的创建时间（date_created）
 * - 时间范围：分析时间段的开始到结束
 * - 统计原则：只统计有订单记录的客户，无订单客户不计入分析
 * - 归属规则：同一客户只会在包含其第一个订单时间的时间段中被认定为新用户
 *
 * 业务场景示例：
 * - 用户A：7月注册，7月下单 → 7月新用户
 * - 用户B：7月注册，8月下单 → 8月新用户 （不算7月新用户）
 * - 用户C：6月注册，7月下单 → 7月新用户
 * - 用户D：7月注册，从未下单 → 不计入任何时间段的新用户统计
 *
 * 设计理念：
 * 关注首次购买行为而非注册行为，更准确反映用户的实际价值贡献时间点
 */
class NewCustomersAnalysisService extends BaseCustomerAnalysisService
{
    /**
     * 构造函数 - 依赖注入模型（PHP8 构造函数属性提升）
     */
    public function __construct(
        protected \App\Models\Woocommerce\Customers\CustomerModel $customerModel,
        protected \App\Models\Woocommerce\Orders\OrderModel $orderModel,
    ) {}
    /**
     * 执行新用户分析
     *
     * @param array $param 分析参数数组
     * @return array 新用户分析结果
     */
    public function analyze(array $param): array
    {
        // 解析通用参数（站点ID、开始时间、结束时间、分组方式等）
        $params = $this->parseCommonParams($param);

        // 新用户分析需要有明确的时间范围，如果没有提供则使用默认值
        if (empty($params['start_date']) || empty($params['end_date'])) {
            // 默认分析最近30天的新用户
            $params['start_date'] = now()->subDays(30)->format('Y-m-d');
            $params['end_date'] = now()->format('Y-m-d');
        }

        // 从订单开始查询，预加载客户数据
        $dataStartDate = null; // 不限制开始时间，获取所有历史订单
        $dataEndDate = $params['end_date']; // 限制到分析结束时间

        $orders = $this->loadOrdersWithCustomers($params['site_id'], $dataStartDate, $dataEndDate);
        $customers = $this->extractUniqueCustomersFromOrders($orders);
        // 根据分析时间段和分组方式生成时间周期列表（如按天、周、月分组）
        $periods = $this->generatePeriods($params['start_date'], $params['end_date'], $params['group_by']);
        // 初始化汇总统计数据结构
        $summary = [
            'total_new_customers' => 0,              // 新用户总数
            'total_orders' => 0,                     // 新用户订单总数
            'total_revenue' => 0,                    // 新用户收入总额
            'avg_order_value' => 0,                  // 新用户平均订单价值
            'period_start' => $params['start_date'], // 分析开始日期
            'period_end' => $params['end_date'],     // 分析结束日期
            'group_by' => $params['group_by'],       // 数据分组方式
        ];

        // 初始化趋势数据数组，用于存储各时间段的统计结果
        $trendData = [];

        // 遍历每个时间周期，分别统计该周期内的新用户数据
        foreach ($periods as $period) {
            // 初始化当前时间段的统计数据结构
            $stats = [
                'period' => $period['label'],        // 时间段标签（如"2024-07"）
                'new_customers' => 0,                // 当前时间段新用户数
                'orders' => 0,                       // 当前时间段新用户订单数
                'revenue' => 0,                      // 当前时间段新用户收入
                'avg_order_value' => 0,              // 当前时间段新用户平均订单价值
            ];

            // 遍历所有客户，判断是否为当前时间段的新用户
            foreach ($customers as $customer) {
                // 获取当前客户的所有订单
                $orders = $customer->orders;

                // 如果客户没有订单，跳过该客户
                if ($orders->isEmpty()) continue;

                // 获取客户的第一个订单日期（判断新用户的关键依据）
                $firstDate = $orders->min('date_created');

                // 将第一个订单日期转换为Carbon对象
                $firstDateTime = \Carbon\Carbon::parse($firstDate);

                // 获取当前时间段的开始时间（设置为当天开始时刻00:00:00）
                $periodStart = \Carbon\Carbon::parse($period['start'])->startOfDay();

                // 获取当前时间段的结束时间（设置为当天结束时刻23:59:59）
                $periodEnd = \Carbon\Carbon::parse($period['end'])->endOfDay();

                // 判断客户的第一个订单是否在当前时间段内
                if ($firstDateTime->between($periodStart, $periodEnd)) {
                    // 确认为新用户，增加新用户计数
                    $stats['new_customers']++;
                    $summary['total_new_customers']++;

                    // 筛选出该新用户在当前时间段内的所有订单
                    $periodOrders = $this->filterOrdersByPeriod($orders, $period['start'], $period['end']);

                    // 统计该新用户在当前时间段的订单数量
                    $orderCount = $periodOrders->count();

                    // 计算该新用户在当前时间段的收入总额
                    $revenue = $this->calculateOrdersRevenue($periodOrders);

                    // 累加到当前时间段的统计数据中
                    $stats['orders'] += $orderCount;
                    $stats['revenue'] += $revenue;

                    // 累加到总体汇总数据中
                    $summary['total_orders'] += $orderCount;
                    $summary['total_revenue'] += $revenue;
                }
            }

            // 计算当前时间段新用户的平均订单价值
            $stats['avg_order_value'] = $stats['orders'] > 0
                ? round($stats['revenue'] / $stats['orders'], 2, PHP_ROUND_HALF_UP) : 0;

            // 将当前时间段的统计结果添加到趋势数据数组中
            $trendData[] = $stats;
        }

        // 计算所有新用户的总体平均订单价值
        $summary['avg_order_value'] = $summary['total_orders'] > 0
            ? round($summary['total_revenue'] / $summary['total_orders'], 2, PHP_ROUND_HALF_UP) : 0;

        // 返回完整的新用户分析结果
        return [
            'summary' => $summary,        // 汇总统计数据
            'trend_data' => $trendData,   // 按时间段分组的趋势数据
        ];
    }
}
