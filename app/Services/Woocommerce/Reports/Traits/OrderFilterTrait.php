<?php

namespace App\Services\Woocommerce\Reports\Traits;

use Closure;
use Illuminate\Support\Collection;

/**
 * 订单筛选相关工具类
 * 提供客户分析中常用的订单筛选和过滤方法
 */
trait OrderFilterTrait
{
    /**
     * 获取有效订单的筛选条件
     *
     * 筛选规则：
     * 1. 订单状态必须为：completed（已完成）、processing（处理中）、on-hold（暂停）
     * 2. 订单金额必须 >= 1.00（排除无效或测试订单）
     * 3. 如果指定了站点ID，则只筛选该站点的订单
     *
     * @param int|null $siteId 站点ID，为null时不限制站点
     * @return Closure 返回用于Eloquent查询的闭包函数
     */
    protected function getOrderFilter(?int $siteId): Closure
    {
        return fn($q) => $q->whereIn('status', ['completed', 'processing', 'on-hold'])  // 筛选有效状态的订单
                           ->where('total', '>=', 1.00)                                  // 筛选金额>=1.00的订单
                           ->when($siteId, fn($q) => $q->where('site_id', $siteId));     // 如果指定站点ID则筛选该站点
    }

    /**
     * 根据时间段筛选订单集合
     *
     * 从给定的订单集合中筛选出指定时间段内创建的订单
     *
     * @param Collection $orders 订单集合
     * @param string $startDate 开始日期（Y-m-d格式）
     * @param string $endDate 结束日期（Y-m-d格式）
     * @return Collection 筛选后的订单集合
     */
    protected function filterOrdersByPeriod($orders, string $startDate, string $endDate)
    {
        // 将开始日期转换为Carbon对象，并设置为当天的开始时间（00:00:00）
        $periodStart = \Carbon\Carbon::parse($startDate)->startOfDay();
        // 将结束日期转换为Carbon对象，并设置为当天的结束时间（23:59:59）
        $periodEnd = \Carbon\Carbon::parse($endDate)->endOfDay();

        // 使用filter方法筛选订单集合
        return $orders->filter(function($order) use ($periodStart, $periodEnd) {
            // 将订单创建时间转换为Carbon对象
            $orderDateTime = \Carbon\Carbon::parse($order->date_created);
            // 判断订单创建时间是否在指定时间段内（包含边界）
            return $orderDateTime->between($periodStart, $periodEnd);
        });
    }
}
