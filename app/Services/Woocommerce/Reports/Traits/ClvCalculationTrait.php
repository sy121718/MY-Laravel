<?php

namespace App\Services\Woocommerce\Reports\Traits;

/**
 * CLV (Customer Lifetime Value) 计算相关工具类
 * 提供客户生命周期价值分析中需要的辅助计算方法
 */
trait ClvCalculationTrait
{
    /**
     * 根据客户购买行为判断其活跃度等级
     *
     * 活跃度等级分类标准：
     * - active（活跃）：最近30天内有购买 OR 购买频率 >= 2次/月
     * - at_risk（有流失风险）：最近31-90天内有购买 AND 购买频率 >= 0.5次/月
     * - inactive（不活跃）：超过90天未购买 OR 购买频率 < 0.5次/月
     *
     * @param int $daysSinceLastOrder 距离最后一次购买的天数
     * @param float $purchaseFrequency 购买频率（次/月）
     * @return string 活跃度等级：'active', 'at_risk', 'inactive'
     */
    protected function getCustomerActivityLevel(int $daysSinceLastOrder, float $purchaseFrequency): string
    {
        // 判断是否为活跃客户：最近30天内购买过 或者 购买频率很高（>=2次/月）
        if ($daysSinceLastOrder <= 30 || $purchaseFrequency >= 2) {
            return 'active';  // 活跃客户
        }

        // 判断是否为有流失风险的客户：31-90天内购买过 且 购买频率适中（>=0.5次/月）
        if ($daysSinceLastOrder <= 90 && $purchaseFrequency >= 0.5) {
            return 'at_risk';  // 有流失风险的客户
        }

        // 其他情况归类为不活跃客户：超过90天未购买 或 购买频率很低
        return 'inactive';  // 不活跃客户
    }
}
