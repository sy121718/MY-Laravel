<?php

namespace App\Services\Woocommerce\Reports\Traits;

/**
 * SKU 映射工具
 * 用于处理 SKU 的各种转换和映射规则
 */
trait SkuMappingTrait 
{ 
    /**
     * 改造简单商品 SKU，将其转换为变体 SKU 格式
     * 
     * 流程：
     * 1. 遍历简单商品，将SKU中的 -S-、-S_、-STR- 或 -STR_ 替换为 - 或 _
     * 2. 直接修改简单商品的 SKU 和 type 字段
     * 3. 返回改造后的简单商品数据
     * 
     * @param array $ProductsData 变体商品数据（主体+变体）
     * @param array $SimpleData 简单商品数据
     * @return array 改造后的简单商品数据
     */
    public function getSimple($SimpleData)
    {
        // 如果没有简单商品，直接返回原数据
        if (empty($SimpleData)) {
            return $SimpleData;
        }

        // 改造简单商品 SKU，去掉 -S-、-S_、-STR- 或 -STR_，使其变成变体 SKU 格式
        $transformedSimple = [];
		foreach ($SimpleData as $simple) {
			// 提取变体SKU：去掉 -S-、-S_、-STR- 或 -STR_
			$variationSku = $this->extractVariationSkuFromSimple($simple['sku']);

			// 简单商品在生成时已经应用过乘数（在 simpleProductsWithOrders 中），这里无需再次乘以包数
			$simple['sku'] = $variationSku;  // 转换为变体SKU
			$simple['type'] = 'variation';   // 改为变体类型

			$transformedSimple[] = $simple;
		}

        return $transformedSimple;
    }

    /**
     * 从简单商品SKU提取变体SKU
     * 规则：去掉 -S-、-S_、-STR- 或 -STR_
     * 
     * 示例：
     * - OG-1.5-S-Sticks_6974203040023_10 → OG-1.5-Sticks_6974203040023_10
     * - MB-LK-S_6974310757470_1 → MB-LK_6974310757470_1
     * - OG-1.5-STR-Sticks_6974203040023_10 → OG-1.5-Sticks_6974203040023_10
     * - MB-LK-STR_6974310757470_1 → MB-LK_6974310757470_1
     * 
     * @param string $simpleSku 简单商品SKU
     * @return string 变体SKU
     */
    private function extractVariationSkuFromSimple($simpleSku)
    {
        // 替换 -STR- 为 -（优先处理 STR，避免与 S 冲突）
        $variationSku = str_replace('-STR-', '-', $simpleSku);
        
        // 替换 -STR_ 为 _
        $variationSku = str_replace('-STR_', '_', $variationSku);
        
        // 替换 -S- 为 -
        $variationSku = str_replace('-S-', '-', $variationSku);
        
        // 替换 -S_ 为 _
        $variationSku = str_replace('-S_', '_', $variationSku);

        return $variationSku;
    }

  

    /**
     * 标准化SKU为变体SKU格式
     * 如果SKU是简单商品格式（包含 -S-、-S_、-STR- 或 -STR_），转换为变体SKU
     * 
     * @param string $sku 原始SKU
     * @return string 标准化后的变体SKU
     */
    private function normalizeSkuToVariation(string $sku): string
    {
        // 检查是否是简单商品格式
        if (strpos($sku, '-S-') !== false || strpos($sku, '-S_') !== false 
            || strpos($sku, '-STR-') !== false || strpos($sku, '-STR_') !== false) {
            return $this->extractVariationSkuFromSimple($sku);
        }
        
        return $sku;
    }

    /**
     * 从SKU结尾提取数量乘数
     * 规则：SKU结尾的 _数字 表示乘数
     * 
     * 示例：
     * - OG-1.5-Sticks_6974203040023_10 → 10
     * - MB-LK_6974310757470_1 → 1
     * - TEO-BL_6974203040757_1 → 1
     * 
     * @param string $sku SKU字符串
     * @return int 数量乘数（默认1）
     */
    public function parseSkuMultiplier(string $sku): int
    {
        // 使用正则提取SKU结尾的数字（_数字）
        if (preg_match('/_(\d+)$/', $sku, $matches)) {
            return (int)$matches[1];
        }
        
        return 1; // 默认乘数为1
    }

    /**
     * 规范化SKU末尾数字为1
     * 将SKU末尾的 _数字 替换为 _1
     * 
     * 示例：
     * - OG-1.5-Sticks_6974203040023_10 → OG-1.5-Sticks_6974203040023_1
     * - MB-LK_6974310757470_5 → MB-LK_6974310757470_1
     * - TEO-BL_6974203040757_1 → TEO-BL_6974203040757_1
     * 
     * @param string $sku SKU字符串
     * @return string 规范化后的SKU（末尾为_1）
     */
    public function normalizeSkuQuantity(string $sku): string
    {
        // 使用正则将末尾的 _数字 替换为 _1
        return preg_replace('/_\d+$/', '_1', $sku);
    }

}
