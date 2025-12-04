<?php

namespace App\Services\Woocommerce\Reports\Traits;
use Illuminate\Support\Facades\Log;

/**
 * 捆绑包元数据提取工具
 * 用于从订单商品的 meta_data 中提取捆绑包信息
 */
trait budle
{
    /**
     * 缓存的站点配置（避免重复查询数据库）
     * @var array|null
     */
    protected $cachedSiteConfigs = null;

/**
 * 处理捆绑包数据，解析子商品并映射到完整商品信息
 *
 * 流程：
 * 1. 验证捆绑包数据有效性（检查 meta_data 和 _wpo_options）
 * 2. 加载站点配置
 * 3. 从 meta_data 提取子商品列表（label、name、quantity）
 * 4. 从站点配置查找子商品对应的 barcode
 * 5. 用 barcode 去商品数据中匹配 SKU（只匹配 variation 类型商品，即子体）
 * 6. 返回完整的捆绑包数据，包含所有子商品信息
 *
 *
 * @param array $bundleData 捆绑包数据（包含 orders_by_sku、meta_data、site_id、sku 等）
 * @param array $ProductData 所有 variation 类型商品数据（用于匹配 SKU，捆绑包只匹配子体）
 * @return array 处理后的捆绑包数据，包含 bundle_components 字段
 */
public function getBundle($bundleData, $ProductData)
{
    // 记录开始处理捆绑包
    $bundleId = $bundleData['id'] ?? 'unknown';
    $bundleSku = $bundleData['sku'] ?? 'unknown';
    $siteId = $bundleData['site_id'] ?? null;

    // Log::info('getBundle: 开始处理捆绑包', [
    //     'bundle_id' => $bundleId,
    //     'bundle_sku' => $bundleSku,
    //     'site_id' => $siteId,
    //     'orders_by_sku_count' => count($bundleData['orders_by_sku'] ?? []),
    // ]);

    // 验证捆绑包数据有效性（主体和变体都通过 SKU 匹配，所以使用 orders_by_sku）
    $ordersBySku = $bundleData['orders_by_sku'] ?? [];
    if (empty($ordersBySku)) {
        Log::warning('getBundle: orders_by_sku 为空', [
            'bundle_id' => $bundleId,
            'bundle_sku' => $bundleSku,
        ]);
        $bundleData['bundle_components'] = [];
        return $bundleData;
    }

    // Log::info('getBundle: 订单数据验证通过', [
    //     'bundle_id' => $bundleId,
    //     'bundle_sku' => $bundleSku,
    //     'orders_count' => count($ordersBySku),
    // ]);

    // 加载站点配置
    // Log::info('getBundle: 开始加载站点配置', [
    //     'bundle_id' => $bundleId,
    //     'bundle_sku' => $bundleSku,
    // ]);

    $siteConfigs = $this->loadSiteConfigs();

    // Log::info('getBundle: 站点配置加载完成', [
    //     'bundle_id' => $bundleId,
    //     'bundle_sku' => $bundleSku,
    //     'site_configs_count' => count($siteConfigs),
    //     'available_site_ids' => array_keys($siteConfigs),
    // ]);

    // 遍历所有订单，累加组件数量
    // 使用SKU作为 key，累加数量，避免多语言组件名称重复计算
    $componentQuantities = []; // [sku => total_quantity]
    $componentBarcodes = []; // [sku => barcode]
    $componentProducts = []; // [sku => product]
    $componentLabels = []; // [sku => original label]
    $componentNames = []; // [sku => component_name] 用于记录组件名称

    $orderIndex = 0;
    foreach ($ordersBySku as $order) {
        $orderIndex++;
        $metaData = $order['meta_data'] ?? [];
        $orderQuantity = (int)($order['quantity'] ?? 1);

        // Log::info('getBundle: 开始处理订单', [
        //     'bundle_id' => $bundleId,
        //     'bundle_sku' => $bundleSku,
        //     'order_index' => $orderIndex,
        //     'order_id' => $order['order_id'] ?? null,
        //     'order_product_id' => $order['id'] ?? null,
        //     'order_quantity' => $orderQuantity,
        //     'meta_data_count' => count($metaData),
        // ]);

        if (empty($metaData)) {
            Log::warning('getBundle: 当前订单缺少 meta_data，无法拆解', [
                'bundle_id' => $bundleId,
                'bundle_sku' => $bundleSku,
                'order_index' => $orderIndex,
                'order_id' => $order['order_id'] ?? null,
                'order_product_id' => $order['id'] ?? null,
                'site_id' => $order['site_id'] ?? null,
            ]);
            continue;
        }

        // 验证是否为有效的捆绑包（只需要验证一次，因为所有订单应该都是同一个捆绑包）
        if (empty($componentQuantities)) {
            // Log::info('getBundle: 验证是否为捆绑包', [
            //     'bundle_id' => $bundleId,
            //     'bundle_sku' => $bundleSku,
            //     'meta_data_sample' => array_slice($metaData, 0, 3), // 只记录前3条meta_data避免日志过长
            // ]);

            if (!$this->isBundleProduct($metaData)) {
                Log::warning('getBundle: 不是有效的捆绑包', [
                    'bundle_id' => $bundleId,
                    'bundle_sku' => $bundleSku,
                    'meta_data_count' => count($metaData),
                ]);
                $bundleData['bundle_components'] = [];
                return $bundleData;
            }

            // Log::info('getBundle: 确认为有效捆绑包', [
            //     'bundle_id' => $bundleId,
            //     'bundle_sku' => $bundleSku,
            // ]);
        }

        // 从当前订单的 meta_data 提取组件
        // Log::info('getBundle: 开始从 meta_data 提取组件', [
        //     'bundle_id' => $bundleId,
        //     'bundle_sku' => $bundleSku,
        //     'order_index' => $orderIndex,
        // ]);

        $components = $this->extractBundleComponents($metaData, $orderQuantity);

        if (empty($components)) {
            Log::warning('getBundle: 当前订单未解析到任何组件', [
                'bundle_id' => $bundleId,
                'bundle_sku' => $bundleSku,
                'order_index' => $orderIndex,
                'order_id' => $order['order_id'] ?? null,
                'order_product_id' => $order['id'] ?? null,
                'bundle_quantity' => $orderQuantity,
            ]);
            continue;
        }

        Log::info('getBundle: 成功提取组件', [
            'bundle_id' => $bundleId,
            'bundle_sku' => $bundleSku,
            'order_index' => $orderIndex,
            'components_count' => count($components),
            'components' => array_map(function($comp) {
                return [
                    'name' => $comp['name'] ?? 'unknown',
                    'label' => $comp['label'] ?? 'unknown',
                    'quantity' => $comp['quantity'] ?? 0,
                ];
            }, $components),
        ]);

        // 累加组件数量
        foreach ($components as $component) {
            $componentName = $component['name'] ?? $component['normalized_name'] ?? '';
            $componentQuantity = $component['quantity'] ?? 1;
            $componentLabel = $component['label'] ?? $componentName;

            if (empty($componentName)) {
                Log::warning('getBundle: 组件名称为空，跳过', [
                    'bundle_id' => $bundleId,
                    'bundle_sku' => $bundleSku,
                    'order_index' => $orderIndex,
                    'component' => $component,
                ]);
                continue;
            }

            // Log::info('getBundle: 开始处理组件', [
            //     'bundle_id' => $bundleId,
            //     'bundle_sku' => $bundleSku,
            //     'order_index' => $orderIndex,
            //     'component_name' => $componentName,
            //     'component_quantity' => $componentQuantity,
            //     'component_label' => $componentLabel,
            // ]);

            // 先获取barcode和SKU，然后按SKU累加避免多语言重复
            $barcode = $this->resolveBundleComponentBarcode(
                $siteConfigs,
                $siteId,
                $bundleSku,
                $componentName,
                $componentQuantity,
                $componentLabel
            );

            if (!$barcode) {
                Log::warning('getBundle: 未找到组件对应的条形码', [
                    'bundle_id' => $bundleId,
                    'bundle_sku' => $bundleSku,
                    'order_index' => $orderIndex,
                    'component_name' => $componentName,
                    'component_label' => $componentLabel,
                ]);
                continue; // 没有找到对应的条形码，跳过
            }

            // Log::info('getBundle: 找到组件条形码', [
            //     'bundle_id' => $bundleId,
            //     'bundle_sku' => $bundleSku,
            //     'order_index' => $orderIndex,
            //     'component_name' => $componentName,
            //     'barcode' => $barcode,
            // ]);

            // 用 barcode 去商品数据中匹配 SKU
            $matchedProduct = $this->fuzzyMatchProductByBarcode($barcode, $ProductData, $siteId);

            if (!$matchedProduct) {
                Log::warning('getBundle: 未找到条形码对应的商品', [
                    'bundle_id' => $bundleId,
                    'bundle_sku' => $bundleSku,
                    'order_index' => $orderIndex,
                    'component_name' => $componentName,
                    'barcode' => $barcode,
                ]);
                continue; // 没有找到对应的商品，跳过
            }

            $sku = $matchedProduct['sku'] ?? '';
            if (empty($sku)) {
                Log::warning('getBundle: 商品SKU为空', [
                    'bundle_id' => $bundleId,
                    'bundle_sku' => $bundleSku,
                    'order_index' => $orderIndex,
                    'component_name' => $componentName,
                    'barcode' => $barcode,
                ]);
                continue;
            }

            // Log::info('getBundle: 成功匹配商品', [
            //     'bundle_id' => $bundleId,
            //     'bundle_sku' => $bundleSku,
            //     'order_index' => $orderIndex,
            //     'component_name' => $componentName,
            //     'barcode' => $barcode,
            //     'matched_sku' => $sku,
            //     'matched_product_name' => $matchedProduct['name'] ?? 'unknown',
            //     'matched_site_id' => $matchedProduct['site_id'] ?? 'unknown',
            // ]);

            // 使用SKU作为key进行累加，避免多语言组件名称重复计算
            if (!isset($componentQuantities[$sku])) {
                $componentQuantities[$sku] = 0;
                $componentBarcodes[$sku] = $barcode;
                $componentProducts[$sku] = $matchedProduct;
                $componentLabels[$sku] = $componentLabel;
                $componentNames[$sku] = $componentName;

                // Log::info('getBundle: 新组件初始化', [
                //     'bundle_id' => $bundleId,
                //     'bundle_sku' => $bundleSku,
                //     'sku' => $sku,
                //     'component_name' => $componentName,
                //     'barcode' => $barcode,
                // ]);
            }
            $componentQuantities[$sku] += $componentQuantity;

            // Log::info('getBundle: 组件数量累加完成', [
            //     'bundle_id' => $bundleId,
            //     'bundle_sku' => $bundleSku,
            //     'sku' => $sku,
            //     'component_name' => $componentName,
            //     'added_quantity' => $componentQuantity,
            //     'total_quantity' => $componentQuantities[$sku],
            // ]);

            // barcode和product已经在上面的SKU累加逻辑中获取了
        }
    }

    Log::info('getBundle: 所有订单处理完成，开始构建最终结果', [
        'bundle_id' => $bundleId,
        'bundle_sku' => $bundleSku,
        'total_unique_skus' => count($componentQuantities),
        'component_quantities' => $componentQuantities,
    ]);

    // 第四步：构建最终的 bundle_components 数组（只包含找到 barcode 和 product 的组件）
    $bundleComponents = [];
    foreach ($componentQuantities as $sku => $totalQuantity) {
        // 只添加成功匹配到 barcode 和 product 的组件
        if (isset($componentBarcodes[$sku]) &&
            $componentBarcodes[$sku] !== null &&
            isset($componentProducts[$sku]) &&
            $componentProducts[$sku] !== null) {
            $bundleComponents[] = [
                'component_name' => $componentNames[$sku] ?? $sku,
                'barcode' => $componentBarcodes[$sku],
                'quantity' => $totalQuantity, //  按SKU累加后的总数量，避免多语言重复
                'component_label' => $componentLabels[$sku] ?? ($componentNames[$sku] ?? $sku),
                'product' => $componentProducts[$sku]
            ];

            Log::info('getBundle: 添加组件到最终结果', [
                'bundle_id' => $bundleId,
                'bundle_sku' => $bundleSku,
                'sku' => $sku,
                'component_name' => $componentNames[$sku] ?? $sku,
                'barcode' => $componentBarcodes[$sku],
                'final_quantity' => $totalQuantity,
            ]);
        } else {
            Log::warning('getBundle: 组件缺少必要信息，跳过', [
                'bundle_id' => $bundleId,
                'bundle_sku' => $bundleSku,
                'sku' => $sku,
                'has_barcode' => isset($componentBarcodes[$sku]) && $componentBarcodes[$sku] !== null,
                'has_product' => isset($componentProducts[$sku]) && $componentProducts[$sku] !== null,
            ]);
        }
    }

    // 第五步：将处理结果添加到捆绑包数据中
    $bundleData['bundle_components'] = $bundleComponents;

    Log::info('getBundle: 捆绑包处理完成', [
        'bundle_id' => $bundleId,
        'bundle_sku' => $bundleSku,
        'final_components_count' => count($bundleComponents),
        'final_components_summary' => array_map(function($comp) {
            return [
                'component_name' => $comp['component_name'],
                'barcode' => $comp['barcode'],
                'quantity' => $comp['quantity'],
                'sku' => $comp['product']['sku'] ?? 'unknown',
            ];
        }, $bundleComponents),
    ]);

    // 第六步：从最终结果中移除 meta_data 字段
    $this->removeMetaDataFromBundle($bundleData);

    Log::info('getBundle: meta_data 已从最终结果中移除', [
        'bundle_id' => $bundleId,
        'bundle_sku' => $bundleSku,
        'orders_by_sku_count' => count($bundleData['orders_by_sku'] ?? []),
        'has_meta_data' => $this->hasMetaDataInBundle($bundleData),
    ]);

    // 第七步：重组数据结构 - 用拆解的组件替换原始捆绑包数据
    $bundleItems = $this->restructureBundleData($bundleData, $bundleComponents);

    Log::info('getBundle: 数据结构重组完成', [
        'bundle_id' => $bundleId,
        'bundle_sku' => $bundleSku,
        'final_items_count' => count($bundleItems),
        'original_bundle_replaced' => true,
    ]);

    // 将重组后的结构保留在 bundle_items 方便后续业务使用，同时继续返回完整的 bundle 数据
    $bundleData['bundle_items'] = $bundleItems;

    return $bundleData;
}

/**
 * 用 barcode 去商品数据中模糊匹配 SKU
 *
 * 匹配规则：
 * - 从 SKU 中提取条形码部分（通常是中间的数字）
 * - 例如：TEO-BL_6974203040757_1 → 6974203040757
 * - 如果 barcode 匹配，返回该商品
 *
 * @param string $barcode 条形码
 * @param array $ProductData 所有商品数据
 * @param int|null $siteId 站点ID（优先匹配同站点的商品）
 * @return array|null 匹配到的商品数据，未匹配返回 null
 */
private function fuzzyMatchProductByBarcode(string $barcode, array $ProductData, ?int $siteId): ?array
{
    if (empty($barcode)) {
        return null;
    }

    // 移除详细日志，只记录失败情况

    // 优先在同站点内查找
    if ($siteId) {
        foreach ($ProductData as $product) {
            if (($product['site_id'] ?? null) === $siteId) {
                $matchedProduct = $this->matchProductByBarcode($product, $barcode);
                if ($matchedProduct) {
                    return $matchedProduct;
                }
            }
        }
    }

    // 如果同站点未找到，在所有商品中查找
    foreach ($ProductData as $product) {
        $matchedProduct = $this->matchProductByBarcode($product, $barcode);
        if ($matchedProduct) {
            return $matchedProduct;
        }
    }

    Log::warning('fuzzyMatchProductByBarcode: 未找到匹配的商品', [
        'target_barcode' => $barcode,
        'site_id' => $siteId,
        'available_products_count' => count($ProductData),
    ]);

    return null;
}

/**
 * 在单个商品中查找是否包含指定的 barcode
 *
 * 注意：捆绑包匹配时只使用 variation 类型商品（子体），它们本身没有 variations 字段
 *
 * @param array $product 商品数据（variation 类型，本身就是子体）
 * @param string $barcode 条形码
 * @return array|null 匹配到的商品数据，未匹配返回 null
 */
private function matchProductByBarcode(array $product, string $barcode): ?array
{
    $productSku = $product['sku'] ?? '';
    $extractedBarcode = $this->extractBarcodeFromSku($productSku);
    if ($extractedBarcode === $barcode) {
        // 匹配成功，不记录日志
        return $product;
    }

    // 未匹配到，不记录日志（这是正常匹配过程）
    return null;
}

/**
 * 从 SKU 中提取 barcode（条形码）
 *
 * 规则：从 SKU 中提取中间的数字部分
 * 例如：TEO-BL_6974203040757_1 → 6974203040757
 *
 * @param string $sku SKU 字符串
 * @return string|null 提取到的 barcode，未找到返回 null
 */
private function extractBarcodeFromSku(string $sku): ?string
{

    // ：查找任何 8-13 位的数字序列（EAN/UPC 条形码长度）
    if (preg_match('/(\d{6,13})/', $sku, $matches)) {
        return $matches[1];
    }

    return null;
}


    /**

     *
     * 直接加载所有站点配置，业务层负责匹配所需的站点
     *
     * @return array 站点配置数组 [site_id => config]
     */
    public function loadSiteConfigs(): array
    {
        // 如果已经缓存过，直接返回缓存（避免重复查询数据库）
        if ($this->cachedSiteConfigs !== null) {
            return $this->cachedSiteConfigs;
        }

        // 直接加载所有站点配置，不限制网站ID
        $this->cachedSiteConfigs = $this->siteModel
            ->select('id', 'sku_config')
            ->pluck('sku_config', 'id')
            ->map(function ($config) {
                return is_string($config) ? json_decode($config, true) : $config;
            })
            ->toArray();

        return $this->cachedSiteConfigs;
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
        // Log::info('extractBundleComponents: 开始提取捆绑包组件', [
        //     'bundle_quantity' => $bundleQuantity,
        //     'meta_data_count' => count($metaData),
        // ]);

        $components = [];

        // 尝试标准格式：_wpo_options
        $wpoOptions = collect($metaData)
            ->first(function($meta) {
                $isWpoOptions = ($meta['display_key'] ?? '') === '_wpo_options' || ($meta['key'] ?? '') === '_wpo_options';
                return $isWpoOptions && is_array($meta['value'] ?? null);
            });

        if ($wpoOptions) {
            // Log::info('extractBundleComponents: 使用 _wpo_options 格式', [
            //     'wpo_options_value_count' => count($wpoOptions['value'] ?? []),
            //     'bundle_quantity' => $bundleQuantity,
            // ]);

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

            Log::info('extractBundleComponents: _wpo_options 格式解析完成', [
                'extracted_components_count' => count($components),
                'components' => array_map(function($comp) {
                    return [
                        'name' => $comp['name'] ?? 'unknown',
                        'label' => $comp['label'] ?? 'unknown',
                        'quantity' => $comp['quantity'] ?? 0,
                    ];
                }, $components),
            ]);
        } else {
            Log::info('extractBundleComponents: 未找到 _wpo_options，尝试旧格式', [
                'bundle_quantity' => $bundleQuantity,
                'meta_data_keys' => array_map(function($meta) {
                    return $meta['key'] ?? $meta['display_key'] ?? 'unknown';
                }, $metaData),
            ]);

            // 尝试旧格式：包含 "x 数量" 的键
            $bundleKeys = collect($metaData)
                ->filter(function($meta) {
                    $key = $meta['key'] ?? $meta['display_key'] ?? '';
                    return strpos($key, 'x ') !== false;
                });

            Log::info('extractBundleComponents: 找到旧格式组件键', [
                'bundle_keys_count' => $bundleKeys->count(),
                'bundle_keys' => $bundleKeys->map(function($meta) {
                    return $meta['key'] ?? $meta['display_key'] ?? 'unknown';
                })->toArray(),
            ]);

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

                    Log::info('extractBundleComponents: 旧格式组件解析成功', [
                        'original_label' => $label,
                        'extracted_name' => $productName,
                        'base_quantity' => (int)$matches[2],
                        'total_quantity' => (int)$matches[2] * $bundleQuantity,
                    ]);
                } else {
                    Log::warning('extractBundleComponents: 旧格式组件解析失败', [
                        'label' => $label,
                        'preg_match_result' => $matches ?? [],
                    ]);
                }
            }

            Log::info('extractBundleComponents: 旧格式解析完成', [
                'extracted_components_count' => count($components),
                'components' => array_map(function($comp) {
                    return [
                        'name' => $comp['name'] ?? 'unknown',
                        'label' => $comp['label'] ?? 'unknown',
                        'quantity' => $comp['quantity'] ?? 0,
                    ];
                }, $components),
            ]);
        }

        // Log::info('extractBundleComponents: 组件提取完成', [
        //     'total_components_count' => count($components),
        //     'bundle_quantity' => $bundleQuantity,
        // ]);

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
     * 从站点配置中解析捆绑包组件对应的 barcode
     *
     * @param array $siteConfigs 站点配置
     * @param int|null $siteId 站点ID
     * @param string $bundleSku 捆绑包SKU
     * @param string $componentName 组件名称
     * @return string|null 对应的条形码，未找到返回 null
     */
    public function resolveBundleComponentBarcode(
        array $siteConfigs,
        ?int $siteId,
        string $bundleSku,
        string $componentName,
        ?int $componentQuantity = null,
        ?string $componentLabel = null
    ): ?string
    {
        // Log::info('resolveBundleComponentBarcode: 开始解析组件条形码', [
        //     'site_id' => $siteId,
        //     'bundle_sku' => $bundleSku,
        //     'component_name' => $componentName,
        //     'component_label' => $componentLabel,
        //     'component_quantity' => $componentQuantity,
        // ]);

        if (!$siteId || empty($componentName)) {
            Log::warning('resolveBundleComponentBarcode: 参数无效', [
                'site_id' => $siteId,
                'component_name' => $componentName,
            ]);
            return null;
        }

        $searchOrder = [$siteId];
        // 添加其他站点作为回退（按常见顺序：2, 3, 6）
        $SiteIds = $this->siteService->getUserSiteIds();
        foreach (  $SiteIds as $fallbackSiteId) {
            if ($fallbackSiteId != $siteId && !in_array($fallbackSiteId, $searchOrder)) {
                $searchOrder[] = $fallbackSiteId;
            }
        }

        // Log::info('resolveBundleComponentBarcode: 站点搜索顺序', [
        //     'search_order' => $searchOrder,
        //     'available_site_configs' => array_keys($siteConfigs),
        // ]);

        // 遍历所有站点配置，查找捆绑包配置
        foreach ($searchOrder as $currentSiteId) {
            $siteConfig = $siteConfigs[$currentSiteId] ?? [];
            if (empty($siteConfig)) {
                Log::info('resolveBundleComponentBarcode: 站点配置为空', [
                    'site_id' => $currentSiteId,
                ]);
                continue;
            }

            // Log::info('resolveBundleComponentBarcode: 检查站点配置', [
            //     'current_site_id' => $currentSiteId,
            //     'bundle_sku' => $bundleSku,
            //     'has_bundle_config' => isset($siteConfig[$bundleSku]),
            // ]);

            // 获取该捆绑包对应的配置
            $bundleConfig = $siteConfig[$bundleSku] ?? [];
            if (empty($bundleConfig) || !is_array($bundleConfig)) {
                Log::info('resolveBundleComponentBarcode: 当前站点没有该捆绑包配置', [
                    'site_id' => $currentSiteId,
                    'bundle_sku' => $bundleSku,
                    'bundle_config_type' => gettype($bundleConfig),
                ]);
                continue; // 当前站点没有该捆绑包配置，继续查找下一个站点
            }

            // Log::info('resolveBundleComponentBarcode: 找到捆绑包配置', [
            //     'site_id' => $currentSiteId,
            //     'bundle_sku' => $bundleSku,
            //     'available_components' => array_keys($bundleConfig),
            //     'target_component_name' => $componentName,
            // ]);

            // 精确匹配
            if (isset($bundleConfig[$componentName])) {
//                Log::info('resolveBundleComponentBarcode: 精确匹配成功', [
//                    'site_id' => $currentSiteId,
//                    'bundle_sku' => $bundleSku,
//                    'component_name' => $componentName,
//                    'barcode' => $bundleConfig[$componentName],
//                    'match_type' => 'exact',
//                ]);
                return $bundleConfig[$componentName];
            }

            Log::info('resolveBundleComponentBarcode: 精确匹配失败，尝试不区分大小写匹配', [
                'site_id' => $currentSiteId,
                'bundle_sku' => $bundleSku,
                'component_name' => $componentName,
            ]);

            // 不区分大小写匹配
            foreach ($bundleConfig as $key => $barcode) {
                if (strcasecmp($key, $componentName) === 0) {
//                    Log::info('resolveBundleComponentBarcode: 不区分大小写匹配成功', [
//                        'site_id' => $currentSiteId,
//                        'bundle_sku' => $bundleSku,
//                        'target_component_name' => $componentName,
//                        'matched_key' => $key,
//                        'barcode' => $barcode,
//                        'match_type' => 'case_insensitive',
//                    ]);
                    return $barcode;
                }
            }

            Log::info('resolveBundleComponentBarcode: 不区分大小写匹配失败，尝试模糊匹配', [
                'site_id' => $currentSiteId,
                'bundle_sku' => $bundleSku,
                'component_name' => $componentName,
            ]);

            // 模糊匹配（包含关键词）
            $componentLower = strtolower($componentName);
            foreach ($bundleConfig as $key => $barcode) {
                $keyLower = strtolower($key);
                if (strpos($keyLower, $componentLower) !== false ||
                    strpos($componentLower, $keyLower) !== false) {
//                    Log::info('resolveBundleComponentBarcode: 模糊匹配成功', [
//                        'site_id' => $currentSiteId,
//                        'bundle_sku' => $bundleSku,
//                        'target_component_name' => $componentName,
//                        'matched_key' => $key,
//                        'barcode' => $barcode,
//                        'match_type' => 'fuzzy',
//                        'contains_relationship' => strpos($keyLower, $componentLower) !== false ? 'key_contains_target' : 'target_contains_key',
//                    ]);
                    return $barcode;
                }
            }

            Log::warning('resolveBundleComponentBarcode: 所有匹配方式都失败', [
                'site_id' => $currentSiteId,
                'bundle_sku' => $bundleSku,
                'component_name' => $componentName,
                'available_keys' => array_keys($bundleConfig),
            ]);
        }

        Log::warning('resolveBundleComponentBarcode: 所有站点都没有找到匹配的条形码', [
            'site_id' => $siteId,
            'bundle_sku' => $bundleSku,
            'component_name' => $componentName,
            'component_label' => $componentLabel,
            'search_order' => $searchOrder,
        ]);

        return null;
    }

    /**
     * 从捆绑包数据中移除 meta_data 字段
     *
     * @param array &$bundleData 捆绑包数据（引用传递）
     * @return void
     */
    private function removeMetaDataFromBundle(array &$bundleData): void
    {
//        Log::info('removeMetaDataFromBundle: 开始移除 meta_data', [
//            'bundle_id' => $bundleData['id'] ?? 'unknown',
//            'bundle_sku' => $bundleData['sku'] ?? 'unknown',
//        ]);

        // 移除 orders_by_sku 中每个订单的 meta_data
        if (isset($bundleData['orders_by_sku']) && is_array($bundleData['orders_by_sku'])) {
            foreach ($bundleData['orders_by_sku'] as &$order) {
                if (isset($order['meta_data'])) {
                    unset($order['meta_data']);
                }
            }
        }
        Log::info('removeMetaDataFromBundle: meta_data 移除完成', [
            'bundle_id' => $bundleData['id'] ?? 'unknown',
            'bundle_sku' => $bundleData['sku'] ?? 'unknown',
        ]);
    }

    /**
     * 检查捆绑包数据中是否还包含 meta_data
     *
     * @param array $bundleData 捆绑包数据
     * @return bool 是否包含 meta_data
     */
    private function hasMetaDataInBundle(array $bundleData): bool
    {
        if (isset($bundleData['orders_by_sku']) && is_array($bundleData['orders_by_sku'])) {
            foreach ($bundleData['orders_by_sku'] as $order) {
                if (isset($order['meta_data'])) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * 重组数据结构 - 用拆解的组件替换原始捆绑包数据
     *
     * @param array $bundleData 原始捆绑包数据
     * @param array $bundleComponents 拆解出的组件
     * @return array 重组后的数据数组
     */
    private function restructureBundleData(array $bundleData, array $bundleComponents): array
    {
        $bundleId = $bundleData['id'] ?? 'unknown';
        $bundleSku = $bundleData['sku'] ?? 'unknown';
        $siteId = $bundleData['site_id'] ?? null;

        Log::info('restructureBundleData: 开始重组数据结构', [
            'bundle_id' => $bundleId,
            'bundle_sku' => $bundleSku,
            'site_id' => $siteId,
            'components_count' => count($bundleComponents),
        ]);

        $finalResult = [];

        // 为每个组件创建独立的商品记录
        foreach ($bundleComponents as $component) {
            $product = $component['product'] ?? [];

            // 创建商品记录，结合组件信息和产品信息
            $itemRecord = [
                'id' => $product['id'] ?? null,                    // 使用组件产品的真实ID
                'order_id' => $bundleData['id'],                    // 原始捆绑包的ID
                'site_id' => $product['site_id'] ?? $siteId,        // 组件产品的站点ID
                'sku' => $product['sku'] ?? '',                     // 组件产品的SKU
                'quantity' => $component['quantity'],              // 累加后的数量
                'bundle_info' => [                                  // 捆绑包信息
                    'bundle_id' => $bundleId,
                    'bundle_sku' => $bundleSku,
                    'component_name' => $component['component_name'],
                    'component_label' => $component['component_label'],
                    'barcode' => $component['barcode'],
                ]
            ];

            $finalResult[] = $itemRecord;

            Log::info('restructureBundleData: 创建组件商品记录', [
                'bundle_id' => $bundleId,
                'bundle_sku' => $bundleSku,
                'component_sku' => $product['sku'] ?? 'unknown',
                'component_name' => $component['component_name'],
                'quantity' => $component['quantity'],
                'product_id' => $product['id'] ?? null,
                'product_site_id' => $product['site_id'] ?? null,
            ]);
        }

        Log::info('restructureBundleData: 数据结构重组完成', [
            'bundle_id' => $bundleId,
            'bundle_sku' => $bundleSku,
            'final_items_count' => count($finalResult),
            'total_quantity_sum' => array_sum(array_column($finalResult, 'quantity')),
        ]);

        return $finalResult;
    }


}
