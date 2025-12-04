<?php

namespace App\Services\Woocommerce\Reports\Traits;

use Illuminate\Support\Collection;

/**
 * 收入计算相关工具类
 * 提供客户分析中常用的收入和金额计算方法
 */
trait RevenueCalculationTrait
{
    /**
     * 计算订单集合的总收入金额
     *
     * 遍历订单集合，将每个订单的total字段累加求和
     * 自动处理数据类型转换，确保返回浮点数类型的结果
     *
     * @param Collection $orders 订单集合
     * @return float 订单总金额（浮点数，保证数值精度）
     */
    protected function calculateOrdersRevenue($orders): float
    {
        // 使用sum方法对订单集合进行求和计算
        return $orders->sum(function($order) {
            // 将每个订单的total字段转换为浮点数并返回
            // 这样可以确保即使数据库中存储的是字符串类型，也能正确进行数值计算
            return (float) $order->total;
        });
    }
}
