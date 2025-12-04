<?php

namespace App\Services\Woocommerce\Reports\Traits;

/**
 * 日期时间段处理相关工具类
 * 提供客户分析中常用的时间段生成和处理方法
 */
trait DatePeriodTrait
{
    /**
     * 根据指定的分组方式生成时间区间序列
     *
     * 支持按天、周、月、年四种方式分组，生成连续的时间段用于趋势分析
     * 每个时间段包含开始日期、结束日期和显示标签
     *
     * @param string $startDate 开始日期（Y-m-d格式）
     * @param string $endDate 结束日期（Y-m-d格式）
     * @param string $groupBy 分组方式：'day'（按天）、'week'（按周）、'month'（按月）、'year'（按年）
     * @return \Illuminate\Support\Collection 时间区间集合，每个元素包含start、end、label字段
     */
    protected function generatePeriods(string $startDate, string $endDate, string $groupBy): \Illuminate\Support\Collection
    {
        // 将开始日期和结束日期转换为Carbon对象
        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);
        // 初始化时间区间集合
        $periods = collect();

        // 循环生成时间区间，直到超过结束日期
        while ($start->lte($end)) {
            // 根据分组方式处理不同的时间区间
            switch ($groupBy) {
                case 'year':  // 按年分组
                    // 获取当前日期所在年的第一天
                    $pStart = $start->copy()->startOfYear();
                    // 获取当前日期所在年的最后一天
                    $pEnd = $start->copy()->endOfYear();
                    // 如果年开始时间早于指定开始日期，则使用指定开始日期
                    if ($pStart->lt(\Carbon\Carbon::parse($startDate))) {
                        $pStart = \Carbon\Carbon::parse($startDate);
                    }
                    // 如果年结束时间晚于指定结束日期，则使用指定结束日期
                    if ($pEnd->gt($end)) $pEnd = $end;
                    // 生成年期标签：年格式
                    $label = $pStart->format('Y');
                    // 移动到下一年
                    $start->addYear();
                    break;
                case 'week':  // 按周分组
                    // 获取当前日期所在周的开始时间（周一）
                    $pStart = $start->copy()->startOfWeek();
                    // 获取当前日期所在周的结束时间（周日）
                    $pEnd = $start->copy()->endOfWeek();
                    // 如果周开始时间早于指定开始日期，则使用指定开始日期
                    if ($pStart->lt(\Carbon\Carbon::parse($startDate))) {
                        $pStart = \Carbon\Carbon::parse($startDate);
                    }
                    // 如果周结束时间晚于指定结束日期，则使用指定结束日期
                    if ($pEnd->gt($end)) $pEnd = $end;
                    // 生成周期标签：开始日期 ~ 结束日期
                    $label = $pStart->format('Y-m-d') . ' ~ ' . $pEnd->format('m-d');
                    // 移动到下一周
                    $start->addWeek();
                    break;
                case 'month':  // 按月分组
                    // 获取当前日期所在月的第一天
                    $pStart = $start->copy()->startOfMonth();
                    // 获取当前日期所在月的最后一天
                    $pEnd = $start->copy()->endOfMonth();
                    // 如果月开始时间早于指定开始日期，则使用指定开始日期
                    if ($pStart->lt(\Carbon\Carbon::parse($startDate))) {
                        $pStart = \Carbon\Carbon::parse($startDate);
                    }
                    // 如果月结束时间晚于指定结束日期，则使用指定结束日期
                    if ($pEnd->gt($end)) $pEnd = $end;
                    // 生成月期标签：年-月格式
                    $label = $pStart->format('Y-m');
                    // 移动到下一月
                    $start->addMonth();
                    break;
                default: // 按天分组（默认）
                    // 当天的开始和结束时间都是同一天
                    $pStart = $start->copy();
                    $pEnd = $start->copy();
                    // 生成日期标签：年-月-日格式
                    $label = $start->format('Y-m-d');
                    // 移动到下一天
                    $start->addDay();
            }

            // 将当前时间区间添加到集合中
            $periods->push([
                'start' => $pStart->format('Y-m-d'),  // 区间开始日期
                'end' => $pEnd->format('Y-m-d'),      // 区间结束日期
                'label' => $label,                     // 区间显示标签
            ]);
        }

        // 返回生成的时间区间集合
        return $periods;
    }

    /**
     * 处理时间范围快捷选择
     * 
     * 支持常用的时间范围快捷选项：
     * - today: 今天
     * - yesterday: 昨天
     * - week: 这个周（周一至今天）
     * - month: 这个月（1号至今天）
     * - year: 今年（1月1号至今天）
     * 
     * @param array $param 参数数组，需包含 'zoom' 键
     * @return array|null 时间范围数组 ['start_date' => 'Y-m-d', 'end_date' => 'Y-m-d']，无效时返回null
     */
    protected function processZoomFilter(array $param): ?array
    {
        if (!isset($param['zoom'])) {
            return null;
        }

        $now = \Carbon\Carbon::now();
        $startDate = match($param['zoom']) {
            'today' => $now->copy()->startOfDay(),
            'yesterday' => $now->copy()->subDay()->startOfDay(),
            'week' => $now->copy()->startOfWeek(),
            'month' => $now->copy()->startOfMonth(),
            'year' => $now->copy()->startOfYear(),
            default => null
        };

        return $startDate ? [
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $now->format('Y-m-d')
        ] : null;
    }

    /**
     * 根据 group_by 参数格式化日期
     * 
     * @param \Carbon\Carbon $date 要格式化的日期
     * @param string $groupBy 分组方式：day/week/month/year
     * @return string 格式化后的日期字符串
     */
    protected function formatByGroupBy(\Carbon\Carbon $date, string $groupBy): string
    {
        return match($groupBy) {
            'day' => $date->format('Y-m-d'),
            'week' => $date->format('Y-\WW'), // ISO 8601 周格式
            'month' => $date->format('Y-m'),
            'year' => $date->format('Y'),
            default => $date->format('Y-m-d')
        };
    }

    /**
     * 根据 group_by 解析节点字符串为 Carbon 对象
     * 
     * @param string $node 节点字符串（如 "2025-10"、"2025-W44"、"2025-10-30"）
     * @param string $groupBy 分组方式：day/week/month/year
     * @return \Carbon\Carbon Carbon 对象
     */
    protected function parseNodeByGroupBy(string $node, string $groupBy): \Carbon\Carbon
    {
        switch ($groupBy) {
            case 'day':
                return \Carbon\Carbon::parse($node)->startOfDay();
            case 'week':
                // 节点格式：Y-W## (如 2025-W01)
                if (preg_match('/(\d{4})-W(\d{2})/', $node, $matches)) {
                    return \Carbon\Carbon::now()->setISODate((int)$matches[1], (int)$matches[2])->startOfWeek();
                }
                return \Carbon\Carbon::parse($node)->startOfWeek();
            case 'month':
                return \Carbon\Carbon::parse($node . '-01')->startOfMonth();
            case 'year':
                return \Carbon\Carbon::parse($node . '-01-01')->startOfYear();
            default:
                return \Carbon\Carbon::parse($node);
        }
    }

    /**
     * 根据 group_by 解析日期字符串为 Carbon 对象
     * 
     * @param string $date 日期字符串
     * @param string $groupBy 分组方式：day/week/month/year
     * @return \Carbon\Carbon Carbon 对象（已调整到周期开始）
     */
    protected function parseDateByGroupBy(string $date, string $groupBy): \Carbon\Carbon
    {
        $carbon = \Carbon\Carbon::parse($date);
        return match($groupBy) {
            'day' => $carbon->startOfDay(),
            'week' => $carbon->startOfWeek(),
            'month' => $carbon->startOfMonth(),
            'year' => $carbon->startOfYear(),
            default => $carbon->startOfDay()
        };
    }

    /**
     * 获取下一个周期的开始时间
     * 
     * @param \Carbon\Carbon $date 当前日期
     * @param string $groupBy 分组方式：day/week/month/year
     * @return \Carbon\Carbon 下一个周期的开始时间
     */
    protected function getNextPeriodStart(\Carbon\Carbon $date, string $groupBy): \Carbon\Carbon
    {
        return match($groupBy) {
            'day' => $date->copy()->addDay()->startOfDay(),
            'week' => $date->copy()->addWeek()->startOfWeek(),
            'month' => $date->copy()->addMonth()->startOfMonth(),
            'year' => $date->copy()->addYear()->startOfYear(),
            default => $date->copy()->addDay()->startOfDay()
        };
    }

    /**
     * 生成节点数组
     * 
     * 从开始日期到结束日期，按指定的分组方式生成节点数组
     * 
     * @param \Carbon\Carbon $start 开始日期
     * @param \Carbon\Carbon $end 结束日期
     * @param \Carbon\Carbon $current 当前日期（节点不会超过此日期）
     * @param string $groupBy 分组方式：day/week/month/year
     * @return array 节点数组
     */
    protected function generateNodeArray(\Carbon\Carbon $start, \Carbon\Carbon $end, \Carbon\Carbon $current, string $groupBy): array
    {
        $nodes = [];
        $node = $start->copy();

        while ($node->lte(min($end, $current))) {
            $nodes[] = $this->formatByGroupBy($node, $groupBy);
            
            // 根据 group_by 增加周期
            match($groupBy) {
                'day' => $node->addDay(),
                'week' => $node->addWeek(),
                'month' => $node->addMonth(),
                'year' => $node->addYear(),
                default => $node->addDay()
            };
        }

        return $nodes;
    }
}
