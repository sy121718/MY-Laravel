<?php

namespace App\Services\Woocommerce\Reports\Traits;

/**
 * 捆绑包元数据提取工具
 * 用于从订单商品的 meta_data 中提取捆绑包信息
 */
trait BundleMetaDataTrait
{
    /**
     * 缓存的站点配置（sku_config）
     * 格式：[site_id => [bundleSku => [componentName => barcode]]]
     */
    private ?array $cachedSiteConfigs = null;

    /**

     * 
     * 直接加载所有站点配置，业务层负责匹配所需的站点
     * 
     * @return array 站点配置数组 [site_id => config]
     */
    public function loadSiteConfigs(): array
    {
        if ($this->cachedSiteConfigs !== null) {
            return $this->cachedSiteConfigs;
        }

        // 直接加载所有站点配置，不限制网站ID
        $this->cachedSiteConfigs = $this->siteModel
            ->pluck('sku_config', 'id')
            ->map(function ($config) {
                return is_string($config) ? json_decode($config, true) : $config;
            })
            ->toArray();

        return $this->cachedSiteConfigs;
    }

    /**
     * 获取已缓存的站点配置
     * 如果未加载则返回空数组
     * 
     * @return array
     */
    public function getCachedSiteConfigs(): array
    {
        return $this->cachedSiteConfigs ?? [];
    }

    /**
     * 清除缓存的站点配置
     */
    public function clearSiteConfigsCache(): void
    {
        $this->cachedSiteConfigs = null;
    }

    /**
     * 判断是否为捆绑商品
     * 
     * @param array $metaData 订单商品的 meta_data
     * @return bool
     */
    public function isBundleProduct(array $metaData): bool
    {
        // 检查是否有 WooCommerce Product Options 配置 (通过 display_key 或 key 判断)
        $hasWpoOptions = array_filter(
            $metaData,
            function($meta) { 
                return ($meta['display_key'] ?? '') === '_wpo_options' || ($meta['key'] ?? '') === '_wpo_options'; 
            }
        );

        if (!empty($hasWpoOptions)) {
            return true;
        }

        // 检查是否有其他格式的捆绑包配置（如 "*TEO auswählen" 等）
        $hasBundleKeys = array_filter(
            $metaData,
            function($meta) {
                $key = $meta['key'] ?? $meta['display_key'] ?? '';
                return strpos($key, '*TEO auswählen') !== false ||
                       strpos($key, '*Geschmack') !== false ||
                       strpos($key, 'x ') !== false; // 包含 "x 数量" 格式
            }
        );

        return !empty($hasBundleKeys);
    }

    /**
     * 从 meta_data 中提取捆绑包的所有子商品
     * 
     * @param array $metaData 订单商品的 meta_data
     * @param int $bundleQuantity 捆绑包购买数量
     * @return array 子商品列表，每个包含 [label, quantity]
     */
    public function extractBundleComponents(array $metaData, int $bundleQuantity = 1): array
    {
        $components = [];

        // 尝试标准格式：_wpo_options
        $wpoOptions = collect($metaData)
            ->first(function($meta) {
                $isWpoOptions = ($meta['display_key'] ?? '') === '_wpo_options' || ($meta['key'] ?? '') === '_wpo_options';
                return $isWpoOptions && is_array($meta['value'] ?? null);
            });

        if ($wpoOptions) {
            // 标准 _wpo_options 格式
            $wpoOptions = $wpoOptions['value'] ?? [];

            // 提取所有子商品配置
            $components = collect($wpoOptions)
                ->filter(function($option) {
                    return !empty($option['choice_data'][0]['label'] ?? null);
                })
                ->map(function($option) use ($bundleQuantity) {
                    return $this->parseWpoOption($option, $bundleQuantity);
                })
                ->filter()  // 移除空值
                ->values()
                ->all();
        } else {
            // 尝试旧格式：包含 "x 数量" 的键
            $bundleKeys = collect($metaData)
                ->filter(function($meta) {
                    $key = $meta['key'] ?? $meta['display_key'] ?? '';
                    return strpos($key, 'x ') !== false;
                });

            foreach ($bundleKeys as $meta) {
                $label = $meta['key'] ?? $meta['display_key'] ?? '';
                if (preg_match('/(.+?)\s*x\s*(\d+)/i', $label, $matches)) {
                    $productName = $this->normalizeBundleComponentName($matches[1]);
                    $components[] = [
                        'label' => $label,
                        'name' => $productName,
                        'normalized_name' => $productName,
                        'quantity' => (int)$matches[2] * $bundleQuantity
                    ];
                }
            }
        }

        return $components;
    }

    /**
     * 解析单个 WPO 选项为子商品信息
     * 
     * @param array $option WPO 选项
     * @param int $bundleQuantity 捆绑包购买数量
     * @return array|null [label, quantity] 或 null
     */
    private function parseWpoOption(array $option, int $bundleQuantity): ?array
    {
        $label = $option['choice_data'][0]['label'] ?? '';
        
        if (empty($label)) {
            return null;
        }

        // 从 label 中提取数量
        // 例如: "NEAFS Menthol 1.5% Nicotine x 3" -> 数量为 3
        if (preg_match('/\s*x\s*(\d+)/i', $label, $matches)) {
            $quantity = (int)$matches[1] * $bundleQuantity;
        } else {
            $quantity = $bundleQuantity;
        }

        $productName = $this->normalizeBundleComponentName(
            $this->extractProductNameFromLabel($label)
        );

        return [
            'label' => $label,
            'name' => $productName,
            'normalized_name' => $productName,
            'quantity' => $quantity
        ];
    }

    /**
     * 从 label 中提取商品名称（去掉 "x 数量" 部分）
     * 
     * @param string $label 完整的标签，例如 "NEAFS Menthol 1.5% Nicotine x 3"
     * @return string 商品名称，例如 "NEAFS Menthol 1.5% Nicotine"
     */
    public function extractProductNameFromLabel(string $label): string
    {
		$normalizedLabel = str_replace("\u{00A0}", ' ', $label);
		$cleaned = preg_replace('/\s*x\s*\d+(?:\s*[^\d]*)?$/u', '', $normalizedLabel);

		return trim($cleaned ?? $normalizedLabel);
    }

    /**
     * 规范化捆绑组件名称（去除多余空白）
     *
     * @param string $name
     * @return string
     */
    public function normalizeBundleComponentName(string $name): string
    {
		$normalized = str_replace("\u{00A0}", ' ', $name);
		return trim(preg_replace('/\s+/u', ' ', $normalized) ?? $normalized);
    }

    /**
     * 基于站点配置解析捆绑组件对应的SKU
     *
     * @param array $siteConfig 当前站点完整配置
     * @param string $bundleSku 捆绑包SKU
     * @param array $component   组件信息（需包含 label/name/normalized_name）
     * @return string|null 映射到的SKU（可能是条形码或完整SKU），未匹配返回null
     */
    public function resolveBundleComponentSku(array $siteConfig, string $bundleSku, array $component): ?string
    {
        $primaryConfig = $siteConfig[$bundleSku] ?? [];
        $fallbackConfigs = [];

        foreach (['bundle_i_name_map_sku', 'bundle_vape_name_map_sku', 'bundle_name_map_sku'] as $fallbackKey) {
            if (!empty($siteConfig[$fallbackKey]) && is_array($siteConfig[$fallbackKey])) {
                $fallbackConfigs[] = $siteConfig[$fallbackKey];
            }
        }

        $searchConfigs = array_merge([$primaryConfig], $fallbackConfigs);
        $candidates = $this->buildBundleComponentCandidateKeys($component);

        foreach ($searchConfigs as $config) {
            if (empty($config) || !is_array($config)) {
                continue;
            }

            // 先进行精确匹配
            foreach ($candidates as $candidate) {
                if ($candidate === null) {
                    continue;
                }
                if (array_key_exists($candidate, $config)) {
                    return $config[$candidate];
                }
            }

            // 再进行不区分大小写的匹配
            foreach ($config as $key => $value) {
                foreach ($candidates as $candidate) {
                    if ($candidate === null) {
                        continue;
                    }
                    if (strcasecmp($key, $candidate) === 0) {
                        return $value;
                    }
                }
            }
        }

        return null;
    }

    /**
     * 构造用于匹配站点配置的候选键
     *
     * @param array $component
     * @return array
     */
    private function buildBundleComponentCandidateKeys(array $component): array
    {
        $label = $component['label'] ?? null;
        $name = $component['name'] ?? null;
        $normalized = $component['normalized_name'] ?? null;

        $candidates = array_filter([
            $label,
            $this->extractProductNameFromLabel($label ?? ''),
            $name,
            $normalized,
            $this->normalizeBundleComponentName($name ?? ''),
        ]);

        return array_values(array_unique($candidates));
    }

    /**
     * 从 label 中提取数量
     * 
     * @param string $label 完整的标签，例如 "NEAFS Menthol 1.5% Nicotine x 3"
     * @return int 数量，例如 3；如果没有找到则返回 1
     */
    public function extractQuantityFromLabel(string $label): int
    {
		$normalizedLabel = str_replace("\u{00A0}", ' ', $label);

		if (preg_match('/\s*x\s*(\d+)\b/iu', $normalizedLabel, $matches)) {
            return (int)$matches[1];
        }
        return 1;
    }

    /**
     * 根据站点配置与商品列表构建条形码到变体 SKU 的映射
     *
     * @param iterable $allProducts 已加载的商品集合（需包含 type/sku/site_id）
     * @param array $siteConfigs    站点 sku_config 配置
     * @return array [site_id => [barcode => variationSku]]
     */
    public function buildSiteBarcodeSkuMap(iterable $allProducts, array $siteConfigs): array
    {
        $siteBarcodes = [];

        foreach ($siteConfigs as $siteId => $config) {
            if (!is_array($config) || empty($config)) {
                continue;
            }

            foreach ($config as $bundleConfig) {
                if (!is_array($bundleConfig) || empty($bundleConfig)) {
                    continue;
                }

                foreach ($bundleConfig as $barcode) {
                    if ($barcode === null) {
                        continue;
                    }
                    $barcode = (string) $barcode;
                    if ($barcode === '') {
                        continue;
                    }

                    $siteBarcodes[$siteId][$barcode] = true;
                }
            }
        }

        if (empty($siteBarcodes)) {
            return [];
        }

        $barcodeSkuMap = [];

        foreach ($allProducts as $product) {
            if (!isset($product->type) || $product->type !== 'variation') {
                continue;
            }

            $siteId = $product->site_id ?? null;
            if ($siteId === null || empty($siteBarcodes[$siteId])) {
                continue;
            }

            $skuString = (string) ($product->sku ?? '');

            foreach ($siteBarcodes[$siteId] as $barcode => $_) {
                if ($barcode !== '' && strpos($skuString, $barcode) !== false) {
                    $barcodeSkuMap[$siteId][$barcode] = $skuString;
                }
            }
        }

        return $barcodeSkuMap;
    }

    /**
     * 根据条形码解析目标变体 SKU
     *
     * @param string|null $barcode
     * @param array $barcodeSkuMap [site_id => [barcode => sku]]
     * @param int|null $siteId
     * @return string|null
     */
    public function resolveSkuFromBarcode(?string $barcode, array $barcodeSkuMap, ?int $siteId): ?string
    {
        if (empty($barcode)) {
            return null;
        }

        $barcode = (string) $barcode;

        if ($siteId !== null && isset($barcodeSkuMap[$siteId][$barcode])) {
            return $barcodeSkuMap[$siteId][$barcode];
        }

        foreach ($barcodeSkuMap as $siteMap) {
            if (isset($siteMap[$barcode])) {
                return $siteMap[$barcode];
            }
        }

        return null;
    }

    /**
     * 构建 barcode → variation SKU 映射
     * 从主体商品的变体中提取所有条形码，建立条形码到变体SKU的映射
     * 
     * @param array $variableProducts 主体商品数组（包含 variations）
     * @param array $siteConfigs 站点配置
     * @return array [site_id => [barcode => variation_sku]]
     */
    public function buildBarcodeToVariationSkuMap(array $variableProducts, array $siteConfigs): array
    {
        $barcodeMap = [];

        foreach ($variableProducts as $product) {
            $siteId = $product['site_id'] ?? null;
            if (!$siteId) {
                continue;
            }

            foreach ($product['variations'] ?? [] as $variation) {
                $sku = $variation['sku'] ?? '';
                if (empty($sku)) {
                    continue;
                }

                // 从 SKU 中提取条形码（通常在最后一个下划线之前）
                // 例如: TEO-BL_6974203040757_1 → 6974203040757
                if (preg_match('/_(\d+)_\d+$/', $sku, $matches)) {
                    $barcode = $matches[1];
                    if (!isset($barcodeMap[$siteId])) {
                        $barcodeMap[$siteId] = [];
                    }
                    $barcodeMap[$siteId][$barcode] = $sku;
                }
            }
        }

        return $barcodeMap;
    }

    /**
     * 从站点配置中解析捆绑包组件对应的 barcode
     * 
     * @param array $siteConfigs 站点配置
     * @param int|null $siteId 站点ID
     * @param string $bundleSku 捆绑包SKU
     * @param string $componentName 组件名称
     * @return string|null 对应的条形码，未找到返回 null
     */
    public function resolveBundleComponentBarcode(array $siteConfigs, ?int $siteId, string $bundleSku, string $componentName): ?string
    {
        if (!$siteId || empty($componentName)) {
            return null;
        }

        $siteConfig = $siteConfigs[$siteId] ?? [];
        if (empty($siteConfig)) {
            return null;
        }

        // 获取该捆绑包对应的配置
        $bundleConfig = $siteConfig[$bundleSku] ?? [];
        if (empty($bundleConfig) || !is_array($bundleConfig)) {
            return null;
        }

        // 精确匹配
        if (isset($bundleConfig[$componentName])) {
            return $bundleConfig[$componentName];
        }

        // 不区分大小写匹配
        foreach ($bundleConfig as $key => $barcode) {
            if (strcasecmp($key, $componentName) === 0) {
                return $barcode;
            }
        }

        // 模糊匹配（包含关键词）
        $componentLower = strtolower($componentName);
        foreach ($bundleConfig as $key => $barcode) {
            if (strpos(strtolower($key), $componentLower) !== false || 
                strpos($componentLower, strtolower($key)) !== false) {
                return $barcode;
            }
        }

        return null;
    }

    /**
     * 解析捆绑包组件对应的变体 SKU
     * 一步到位：组件名称 → barcode → variation SKU
     * 
     * @param array $siteConfigs 站点配置
     * @param array $barcodeToSkuMap barcode → variation SKU 映射表
     * @param int|null $siteId 站点ID
     * @param string $bundleSku 捆绑包SKU
     * @param string $componentName 组件名称
     * @return string|null 对应的变体SKU，未找到返回 null
     */
    public function resolveBundleComponentVariationSku(
        array $siteConfigs,
        array $barcodeToSkuMap,
        ?int $siteId,
        string $bundleSku,
        string $componentName
    ): ?string
    {
        // 第一步：从组件名称解析 barcode
        $barcode = $this->resolveBundleComponentBarcode($siteConfigs, $siteId, $bundleSku, $componentName);
        
        if (!$barcode) {
            return null;
        }

        // 第二步：从 barcode 映射到变体 SKU
        return $barcodeToSkuMap[$siteId][$barcode] ?? null;
    }

    /**
     * 处理单个捆绑包订单 - 统一入口
     * 内部自动完成：拆解子商品 → 映射到变体SKU → 获取完整商品数据
     * 
     * @param array $order 订单数据（包含 meta_data, quantity, site_id）
     * @param string $bundleSku 捆绑包SKU
     * @param array $variableProducts 所有变体商品数据（用于生成条形码映射和获取商品信息）
     * @return array 处理后的订单数据，包含 bundle_components 字段（每个包含完整商品数据）
     */
    public function processBundleOrder(
        array $order,
        string $bundleSku,
        array $variableProducts
    ): array
    {
        $metaData = $order['meta_data'] ?? [];
        $siteId = $order['site_id'] ?? null;
        $quantity = (int)($order['quantity'] ?? 1);

        // 自动加载并缓存站点配置（第一次调用时加载，后续使用缓存）
        $siteConfigs = $this->getCachedSiteConfigs();
        if (empty($siteConfigs)) {
            $this->loadSiteConfigs();
            $siteConfigs = $this->getCachedSiteConfigs();
        }

        // 第一步：从变体商品内部生成条形码映射表
        $barcodeToSkuMap = $this->buildBarcodeToVariationSkuMap($variableProducts, $siteConfigs);
        // 第二步：构建 SKU → 商品数据映射（用于快速查找）
        $skuToProductMap = $this->buildSkuToProductMap($variableProducts);
        // 第三步：提取捆绑包的子商品列表
        $components = $this->extractBundleComponents($metaData, $quantity);
        // 第四步：处理每个子商品，映射到变体SKU并获取完整商品数据
        $order['bundle_components'] = collect($components)
            ->map(function ($component) use ($siteConfigs, $barcodeToSkuMap, $siteId, $bundleSku, $skuToProductMap, $variableProducts) {
                $componentName = $component['name'] ?? $component['normalized_name'] ?? '';
                // 第一步：从站点配置中获取条形码
                $barcode = $this->resolveBundleComponentBarcode($siteConfigs, $siteId, $bundleSku, $componentName);
                // 第二步：用条形码去所有变体数据中做三段式模糊匹配
                $variationSku = null;
                if ($barcode) {
                    $variationSku = $this->fuzzyMatchVariationSkuByBarcode($barcode, $variableProducts, $siteId);
                }

                // 获取对应的商品数据
                $productData = $variationSku ? ($skuToProductMap[$variationSku] ?? null) : null;

                return [
                    'quantity' => $component['quantity'],
                    'variation_sku' => $variationSku,
                    'product' => $productData,
                    'barcode' => $barcode,
                    'component_name' => $componentName,
                ];
            })
            ->toArray();

        return $order;
    }

    /**
     * 构建 SKU → 商品数据映射表
     * 用于快速查找商品信息
     * 
     * @param array $variableProducts 所有变体商品数据
     * @return array [sku => product_data]
     */
    private function buildSkuToProductMap(array $variableProducts): array
    {
        $skuMap = [];

        foreach ($variableProducts as $product) {
            foreach ($product['variations'] ?? [] as $variation) {
                $sku = $variation['sku'] ?? '';
                if (!empty($sku)) {
                    $skuMap[$sku] = $variation;
                }
            }
        }

        return $skuMap;
    }
}
