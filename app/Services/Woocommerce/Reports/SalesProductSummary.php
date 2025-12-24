<?php

declare(strict_types=1);

namespace App\Services\Woocommerce\Reports;

use App\Services\Woocommerce\Reports\Traits\PaginationTrait;
use App\Services\Woocommerce\Reports\Traits\SkuMappingTrait;
use App\Services\Woocommerce\Reports\Traits\DailyViewsTrait;
use App\Services\Woocommerce\Reports\Traits\DatePeriodTrait;
use App\Services\Woocommerce\Reports\Traits\BundleTraits;
use App\Models\Woocommerce\Products\ProductModel;
use App\Models\Woocommerce\Site\SiteModel;
use App\Services\Woocommerce\Site\SiteService;
use Illuminate\Support\Facades\Log;


/**
 * 商品销售汇总统计服务（按品类分类）
 *
 * 按照六个主要商品品类进行汇总统计：
 * 1. TEO系列 - sku包含 '%TEO%'
 * 2. NEAFS 1.5% Nicotine - sku包含 '%-1.5-%'
 * 3. NEAFS Zero Nicotine - sku包含 '%-0-%'
 * 4. MagicBar NEMO 30000 Disposable - sku包含 '%MB%'
 * 5. NEAFS Nicotine Pouches - sku包含 '%Pouch%'
 * 6. NEAFS UNO Crystal Bar 700 - sku包含 '%UNO%'
 *
 * 数据来源：
 * - 直接查询 type='variation' 的商品（六个主要品类）
 * - 简单商品销售（type='simple' 且 sku 包含 -S- 或 -STR-）
 * - 捆绑包销售（type='simple' 且 sku 包含 'BUNDLE'）
 *
 * 支持筛选：国家、网站、快捷时间、自定义时间区间、订单状态
 */
class SalesProductSummary
{
	use PaginationTrait;
	use SkuMappingTrait;
	use DailyViewsTrait;
	use DatePeriodTrait;
	use BundleTraits;

	/**
	 * 六个主要商品品类定义
	 */
	private const CATEGORIES = [
		'teo' => [
			'name' => 'TEO系列',
			'pattern' => 'TEO',
		],
		'neafs_1_5' => [
			'name' => 'NEAFS 1.5% Nicotine',
			'pattern' => '-1.5-',
		],
		'neafs_zero' => [
			'name' => 'NEAFS Zero Nicotine',
			'pattern' => '-0-',
		],
		'magicbar' => [
			'name' => 'MagicBar NEMO 30000 Disposable',
			'pattern' => 'MB',
		],
		'pouches' => [
			'name' => 'NEAFS Nicotine Pouches',
			'pattern' => 'Pouch',
		],
		'uno' => [
			'name' => 'NEAFS UNO Crystal Bar 700',
			'pattern' => 'UNO',
		],
	];

	/**
	 * 构造函数 - 依赖注入模型
	 */
	public function __construct(
		protected ProductModel $productModel,
		protected SiteModel $siteModel,
		protected SiteService $siteService,
	) {}

	/**
	 * 计算商品销售汇总（按品类分类）
	 *
	 * @param array $param 参数数组
	 * @return array 包含汇总数据和品类分组结构
	 */
	public function analyze(array $param): array
	{
		// 解析参数
		$siteId = $param['site_id'] ?? null;

        // 站点权限校验：获取用户有权限的站点ID列表
        //  $userSiteIds = $this->siteService->getUserSiteIds();
		$userSiteIds = [6, 2, 3, 7]; // TODO 测试@完了记得删除
        if (empty($userSiteIds)) {
            paramError('用户没有权限访问任何站点', 403);
        }
        if ($siteId && !in_array($siteId, $userSiteIds)) {
            paramError('无权限访问该站点数据', 403);
        }
        // 如果指定了站点，只在该站点内统计
        if ($siteId) {
            $userSiteIds = [(int)$siteId];
        }

		// 时间范围（支持 zoom）
		$zoomRange = $this->processZoomFilter($param);
		// 如果 zoom 参数存在且有效，优先使用 zoom 的时间范围；否则使用手动指定的时间范围
		$startDate = $zoomRange ? ($zoomRange['start_date'] ?? null) : ($param['start_date'] ?? null);
		$endDate = $zoomRange ? ($zoomRange['end_date'] ?? null) : ($param['end_date'] ?? null);
		// 订单筛选参数（这些字段都在订单表，需要通过 whereHas('order') 访问）
		$orderStatus = $param['order_status'] ?? null; // 订单状态筛选，如：['completed', 'processing']
		$billingCountry = $param['billing_country'] ?? null; // 账单国家筛选
		$createdVia = $param['created_via'] ?? null; // 创建方式筛选，如：'checkout', 'admin'
		$sourceType = $param['source_type'] ?? null; // 来源类型筛选，如：'utm', 'typein', 'referral'
		$utmSource = $param['utm_source'] ?? null; // UTM来源筛选，如：'ig', 'fb', 'google'
		// 如果没有指定订单状态，则不进行状态筛选（统计所有状态）
		$orderFilter = function($query) use ($startDate, $endDate, $orderStatus, $billingCountry, $createdVia, $sourceType, $utmSource, $userSiteIds) {
			// 所有筛选都通过 whereHas('order') 访问订单表的字段
			// OrderProductModel 有 order() 关系，所以可以用 whereHas('order')
			// 首先确保订单商品的 site_id 在允许的站点列表中
			$query->whereIn('site_id', $userSiteIds);
			$query->whereHas('order', function($q) use ($startDate, $endDate, $orderStatus, $billingCountry, $createdVia, $sourceType, $utmSource, $userSiteIds) {
				// $q 是 OrderModel 的查询构建器
				// 关键修复: 必须同时匹配 order_id 和 site_id,避免跨站点的订单ID重复导致数据错误
				$q->whereColumn('wc_orders.id', 'wc_order_products.order_id')
				  ->whereColumn('wc_orders.site_id', 'wc_order_products.site_id');
				$q->whereIn('site_id', $userSiteIds);

				// 订单状态筛选：默认只查询 completed 和 processing 状态
				if ($orderStatus !== null) {
					$statuses = is_array($orderStatus) ? $orderStatus : [$orderStatus];
					$q->whereIn('status', $statuses);
				} else {
					// 默认只查询已完成和处理中的订单
					$q->whereIn('status', ['completed', 'processing']);
				}

				// 订单金额筛选（>= 1.00，排除无效或测试订单）
				$q->where('total', '>=', 1.00);

				// 订单日期区间筛选
				if ($startDate && $endDate) {
					$q->whereBetween('date_created', [
						\Carbon\Carbon::parse($startDate)->startOfDay(),
						\Carbon\Carbon::parse($endDate)->endOfDay()
					]);
				}

				// 创建方式筛选（created_via）
				if ($createdVia) {
					$via = is_array($createdVia) ? $createdVia : [$createdVia];
					$q->whereIn('created_via', $via);
				}

				// 来源类型筛选（source_type）
				if ($sourceType) {
					$types = is_array($sourceType) ? $sourceType : [$sourceType];
					$q->whereIn('source_type', $types);
				}

				// UTM来源筛选（utm_source）
				if ($utmSource) {
					$sources = is_array($utmSource) ? $utmSource : [$utmSource];
					$q->whereIn('utm_source', $sources);
				}

				// 账单国家筛选（OrderModel 有 billing() 可以在 order 闭包内使用 whereHas('billing')）
				if ($billingCountry) {
					$countries = is_array($billingCountry) ? $billingCountry : [$billingCountry];
					$q->whereHas('billing', function($billingQuery) use ($countries) {
						$billingQuery->whereIn('country', $countries);
					});
				}
			});
		};

		// 查询所有 type='variation' 的商品（六个主要品类）
		$allVariationProducts = $this->productModel
			->select('id', 'site_id', 'name', 'sku', 'type', 'parent_id', 'daily_views')
			->whereIn('site_id', $userSiteIds)
			->where('type', 'variation')
			->get()
			->toArray();

		// 按SKU分组，每个SKU只保留一个代表商品（取第一个）
		$uniqueSkuProducts = collect($allVariationProducts)->groupBy('sku')->map(function($products) {
			// 取第一个商品作为代表，但汇总所有站点的daily_views
			$representative = $products->first();
			// 调试：检查数据类型
			if (!is_array($representative)) {
				return null;
			}
			// 使用 DailyViewsTrait 的方法汇总 daily_views
			$representative['daily_views'] = $products->sum(function($product) {
				return $this->calculateTotalViews($product['daily_views'] ?? null);
			});
			return $representative;
		})->filter()->values()->toArray();

		// 批量查询所有 SKU 的订单数据
		$allSkus = collect($uniqueSkuProducts)->pluck('sku')->filter()->unique()->toArray();
		$allOrdersQuery = \App\Models\Woocommerce\Orders\OrderProductModel::query()
			->whereIn('sku', $allSkus)
			->whereIn('site_id', $userSiteIds);

		// 应用订单筛选条件
		$orderFilter($allOrdersQuery);
		$allOrdersBySku = $allOrdersQuery->get()->groupBy('sku');

		$variationProductsRaw = collect($uniqueSkuProducts)->map(function ($product) use ($allOrdersBySku) {
			$productData = $product;
			$productSku = $productData['sku'] ?? '';

			// 从批量查询结果中获取该 SKU 的订单数据
			$orders = $allOrdersBySku->get($productSku, collect());

			// 获取SKU乘数并应用到销量
			$skuMultiplier = $this->parseSkuMultiplier($productSku);
			$originalQuantity = $orders->sum('quantity');
			$multipliedQuantity = $originalQuantity * $skuMultiplier;

			// 计算该SKU的汇总数据
			$stats = [
				'order_count' => $orders->count(),
				'product_quantity' => $multipliedQuantity,  // 应用乘数后的销量
				'product_total' => round($orders->sum('total'), 2)
			];

			// 记录变体商品跨站聚合数据
			$siteBreakdown = $orders->groupBy('site_id')->map(function($siteOrders, $siteId) use ($skuMultiplier) {
				return [
					'site_id' => $siteId,
					'order_count' => $siteOrders->count(),
					'product_quantity' => $siteOrders->sum('quantity') * $skuMultiplier,  // 应用乘数
					'product_total' => round($siteOrders->sum('total'), 2),
				];
			})->values()->toArray();

			// 使用 DailyViewsTrait 的方法处理 daily_views
			$productData['daily_views'] = $this->calculateTotalViews($productData['daily_views'] ?? null);
			$productData = array_merge($productData, $stats);

			return $productData;
		})->toArray();

		$variationProducts = $variationProductsRaw;

		// 查询捆绑包商品（用于累加到品类）
		// 修复方案：先获取所有捆绑包，然后按SKU聚合订单数据
		$allBundleProducts = $this->productModel
			->select('id', 'site_id', 'name', 'sku', 'type', 'parent_id', 'daily_views')
			->whereIn('site_id', $userSiteIds)
			->where('type', 'simple')
			->whereRaw('LOWER(sku) LIKE LOWER(?)', ['%Bundle%'])
			->get()
			->toArray();

		// 按SKU分组，每个SKU只保留一个代表商品
		$uniqueSkuBundles = collect($allBundleProducts)->groupBy('sku')->map(function($products) {
			$representative = $products->first();

			// 调试：检查数据类型
			if (!is_array($representative)) {
				return null;
			}

			// 使用 DailyViewsTrait 的方法汇总 daily_views
			$representative['daily_views'] = $products->sum(function($product) {
				return $this->calculateTotalViews($product['daily_views'] ?? null);
			});
			return $representative;
		})->filter()->values()->toArray();

		// 批量查询所有捆绑包 SKU 的订单数据，
		$allBundleSkus = collect($uniqueSkuBundles)->pluck('sku')->filter()->unique()->toArray();
		$allBundleOrdersQuery = \App\Models\Woocommerce\Orders\OrderProductModel::query()
			->whereIn('sku', $allBundleSkus)
			->whereIn('site_id', $userSiteIds);

		// 应用订单筛选条件
		$orderFilter($allBundleOrdersQuery);
		$allBundleOrdersBySku = $allBundleOrdersQuery->get()->groupBy('sku');
		
		// 日志: 记录Bundle订单查询结果
		Log::info('SalesProductSummary Bundle订单查询结果', [
			'查询的Bundle SKU' => $allBundleSkus,
			'查询到的订单总数' => $allBundleOrdersBySku->sum(fn($orders) => $orders->count()),
			'每个Bundle的订单数' => $allBundleOrdersBySku->map(fn($orders) => $orders->count())->toArray(),
			'每个Bundle的详细订单' => $allBundleOrdersBySku->map(fn($orders) => [
				'订单数' => $orders->count(),
				'订单ID和SKU' => $orders->map(fn($o) => ['id' => $o->id, 'order_id' => $o->order_id, 'sku' => $o->sku])->toArray()
			])->toArray(),
		]);

		$bundleProductsRaw = collect($uniqueSkuBundles)->map(function ($bundle) use ($allBundleOrdersBySku, $variationProducts) {
			$bundleData = $bundle;
			$bundleSku = $bundleData['sku'] ?? '';

			// 从批量查询结果中获取该 SKU 的订单数据
			$orders = $allBundleOrdersBySku->get($bundleSku, collect());

			// 计算该SKU的汇总数据
			$stats = [
				'order_count' => $orders->count(),
				'product_quantity' => $orders->sum('quantity'),
				'product_total' => round($orders->sum('total'), 2)
			];

			// 记录捆绑包跨站聚合数据
			$siteBreakdown = $orders->groupBy('site_id')->map(function($siteOrders, $siteId) {
				return [
					'site_id' => $siteId,
					'order_count' => $siteOrders->count(),
					'product_quantity' => $siteOrders->sum('quantity'),
					'product_total' => round($siteOrders->sum('total'), 2),
				];
			})->values()->toArray();


			// 使用 DailyViewsTrait 的方法处理 daily_views
			$bundleData['daily_views'] = $this->calculateTotalViews($bundleData['daily_views'] ?? null);
			$bundleData = array_merge($bundleData, $stats);

			// 为 getBundle 提供订单明细（保持 orders_by_sku 结构）
			$bundleData['orders_by_sku'] = $orders->map(function ($order) {
				$orderArray = $order->toArray();

				// meta_data 是 JSON 字符串时需要解码成数组
				if (isset($orderArray['meta_data']) && is_string($orderArray['meta_data'])) {
					$decoded = json_decode($orderArray['meta_data'], true);
					if (json_last_error() === JSON_ERROR_NONE) {
						$orderArray['meta_data'] = $decoded;
					}
				}

				return $orderArray;
			})->toArray();

			// 调用 getBundle 方法拆解捆绑包
			$bundleData = $this->getBundle($bundleData, $variationProducts);

			$bundleComponents = $bundleData['bundle_components'] ?? [];



			// 记录捆绑包拆解结果
			Log::info('SalesProductSummary 捆绑包拆解结果', [
				'bundle_sku' => $bundleSku,
				'bundle_name' => $bundleData['name'] ?? '',
				'实际订单数量' => $orders->count(),
				'bundle_order_count字段' => $bundleData['order_count'] ?? 0,
				'订单ID列表' => $orders->pluck('order_id')->toArray(),
				'拆解组件数量' => count($bundleComponents),
				'拆解详情' => collect($bundleComponents)->map(function($component) {
					$product = $component['product'] ?? [];
					return [
						'原始组件名称' => $component['component_name'] ?? '',
						'组件标签' => $component['component_label'] ?? '',
						'提取的商品SKU' => $product['sku'] ?? '',
						'提取的数量' => $component['quantity'] ?? 0,
						'商品名称' => $product['name'] ?? '',
						'匹配状态' => !empty($product['sku']) ? '成功' : '失败',
						'条形码匹配' => !empty($product['sku']) ? '条形码匹配成功' : '条形码匹配失败',
					];
				})->toArray(),
			]);

			$teoComponents = collect($bundleComponents)->filter(function ($component) {
				$productSku = $component['product']['sku'] ?? '';
				return stripos($productSku, 'TEO') !== false;
			});
			$teoQuantity = $teoComponents->sum('quantity');
			$expectedTeoQuantity = (int)($bundleData['order_count'] ?? 0);


			return $bundleData;
		})->toArray();

		// 捆绑包商品原始数据（暂不汇总）
		$bundleProducts = $bundleProductsRaw;

		// 提取捆绑包组件为独立商品数据（修复TEO销量未累计问题）
		$bundleComponentsData = [];
		foreach ($bundleProducts as $bundle) {
			$bundleComponents = $bundle['bundle_components'] ?? [];
			foreach ($bundleComponents as $component) {
				$product = $component['product'] ?? [];
				if (!empty($product['sku'])) {
					$bundleComponentsData[] = [
						'sku' => $product['sku'],
						'name' => $product['name'] ?? '',
						'product_quantity' => 0, // 组件的direct销量为0
						'bundle_quantity' => $component['quantity'] ?? 0, // 捆绑包销量
						'product_total' => 0, // 捆绑包组件通常不单独计算金额
						'order_count' => 1, // 每个组件算作一个订单记录
						'bundle_source' => $bundle['sku'] ?? '',
						'id' => $product['id'] ?? null,
						'site_id' => $product['site_id'] ?? null,
						'type' => 'variation', // 组件按变体商品处理
					];
				}
			}
		}

		// 将组件数据合并到捆绑包产品中
		if (!empty($bundleComponentsData)) {
			$bundleProducts = array_merge($bundleProducts, $bundleComponentsData);

			Log::info('SalesProductSummary 捆绑包组件提取完成', [
				'原始捆绑包数量' => count($bundleProductsRaw),
				'提取的组件数量' => count($bundleComponentsData),
				'合并后总数量' => count($bundleProducts),
				'组件详情' => collect($bundleComponentsData)->map(function($component) {
					return [
						'SKU' => $component['sku'] ?? '',
						'名称' => $component['name'] ?? '',
						'捆绑包销量' => $component['bundle_quantity'] ?? 0,
						'来源捆绑包' => $component['bundle_source'] ?? '',
					];
				})->toArray(),
			]);
		}

		// 记录捆绑包拆解数据
		$bundleDecomposedStats = [];
		foreach ($bundleProducts as $bundle) {
			$bundleComponents = $bundle['bundle_components'] ?? [];
			if (empty($bundleComponents)) continue;

//			Log::info('SalesProductSummary 捆绑包详细信息', [
//				'bundle_id' => $bundle['id'] ?? 'unknown',
//				'bundle_sku' => $bundle['sku'] ?? 'unknown',
//				'bundle_name' => $bundle['name'] ?? 'unknown',
//				'bundle_order_count' => $bundle['order_count'] ?? 0,
//				'组件数量' => count($bundleComponents),
//				'组件详情' => collect($bundleComponents)->map(function($component) {
//					return [
//						'原始组件名称' => $component['component_name'] ?? '',
//						'组件标签' => $component['component_label'] ?? '',
//						'提取的商品SKU' => $component['product']['sku'] ?? '',
//						'提取的数量' => $component['quantity'] ?? 0,
//						'商品名称' => $component['product']['name'] ?? '',
//						'是否匹配成功' => !empty($component['product']['sku']) ? '是' : '否',
//					];
//				})->toArray(),
//			]);

			$bundleDecomposed = [
				'bundle_id' => $bundle['id'] ?? 'unknown',
				'bundle_sku' => $bundle['sku'] ?? 'unknown',
				'bundle_name' => $bundle['name'] ?? 'unknown',
				'bundle_order_count' => $bundle['order_count'] ?? 0,
				'components' => [],
			];

			foreach ($bundleComponents as $component) {
				$product = $component['product'] ?? [];
				$componentSku = $product['sku'] ?? '';
				$componentQuantity = $component['quantity'] ?? 0;

				if (empty($componentSku) || $componentQuantity <= 0) continue;

				$bundleDecomposed['components'][] = [
					'component_name' => $component['component_name'] ?? '',
					'component_sku' => $componentSku,
					'component_quantity' => $componentQuantity,
				];
			}

			if (!empty($bundleDecomposed['components'])) {
				$bundleDecomposed['total_decomposed_quantity'] = collect($bundleDecomposed['components'])->sum('component_quantity');
				$bundleDecomposedStats[] = $bundleDecomposed;
			}
		}


		// 查询简单商品（用于累加到品类）
		$allSimpleProducts = $this->productModel
			->select('id', 'site_id', 'name', 'sku', 'type', 'parent_id', 'daily_views')
			->whereIn('site_id', $userSiteIds)
			->where('type', 'simple')
			->whereRaw("sku REGEXP '^[^-]*-[^-]*-(S|STR)[-_]'")
			->get()
			->toArray();

		// 按SKU分组，每个SKU只保留一个代表商品
		$uniqueSkuSimples = collect($allSimpleProducts)->groupBy('sku')->map(function($products) {
			$representative = $products->first();

			// 调试：检查数据类型
			if (!is_array($representative)) {
				return null;
			}

			// 使用 DailyViewsTrait 的方法汇总 daily_views
			$representative['daily_views'] = $products->sum(function($product) {
				return $this->calculateTotalViews($product['daily_views'] ?? null);
			});
			return $representative;
		})->filter()->values()->toArray();

		// 优化：批量查询所有简单商品 SKU 的订单数据，避免 N+1 查询
		$allSimpleSkus = collect($uniqueSkuSimples)->pluck('sku')->filter()->unique()->toArray();

		$allSimpleOrdersQuery = \App\Models\Woocommerce\Orders\OrderProductModel::query()
			->whereIn('sku', $allSimpleSkus)
			->whereIn('site_id', $userSiteIds);

		// 应用订单筛选条件
		$orderFilter($allSimpleOrdersQuery);
		$allSimpleOrdersBySku = $allSimpleOrdersQuery->get()->groupBy('sku');

		// 处理简单商品跨站聚合
		$simpleProductsWithOrders = collect($uniqueSkuSimples)->map(function ($simple) use ($allSimpleOrdersBySku) {
			$simpleData = $simple;
			$simpleSku = $simpleData['sku'] ?? '';

			// 从批量查询结果中获取该 SKU 的订单数据
			$orders = $allSimpleOrdersBySku->get($simpleSku, collect());

			// 获取SKU乘数（注意：这里还是原始简单商品SKU，需要先转换）
			$variationSku = $this->extractVariationSkuFromSimple($simpleSku);
			$skuMultiplier = $this->parseSkuMultiplier($variationSku);
			$originalQuantity = $orders->sum('quantity');
			$multipliedQuantity = $originalQuantity * $skuMultiplier;

			// 计算该SKU的汇总数据
			$stats = [
				'order_count' => $orders->count(),
				'product_quantity' => $multipliedQuantity,  // 应用乘数后的销量
				'product_total' => round($orders->sum('total'), 2)
			];

			// 记录简单商品跨站聚合数据
			$siteBreakdown = $orders->groupBy('site_id')->map(function($siteOrders, $siteId) use ($skuMultiplier) {
				return [
					'site_id' => $siteId,
					'order_count' => $siteOrders->count(),
					'product_quantity' => $siteOrders->sum('quantity') * $skuMultiplier,  // 应用乘数
					'product_total' => round($siteOrders->sum('total'), 2),
				];
			})->values()->toArray();

			// 使用 DailyViewsTrait 的方法处理 daily_views
			$simpleData['daily_views'] = $this->calculateTotalViews($simpleData['daily_views'] ?? null);
			$simpleData = array_merge($simpleData, $stats);

			return $simpleData;
		})->toArray();

		// 记录简单商品转换前的数据
		// Log::info('SalesProductSummary 简单商品转换前', [
		// 	'商品数量' => count($simpleProductsWithOrders),
		// 	'详情' => collect($simpleProductsWithOrders)->map(function($simple) {
		// 		return [
		// 			'原始SKU' => $simple['sku'] ?? '',
		// 			'商品名称' => $simple['name'] ?? '',
		// 			'销量' => $simple['product_quantity'] ?? 0,
		// 			'金额' => $simple['product_total'] ?? 0,
		// 		];
		// 	})->toArray(),
		// ]);

		// 调用 getSimple 方法转换SKU格式
		$simpleProductsRaw = $this->getSimple($simpleProductsWithOrders);

		// 记录简单商品转换结果
//		Log::info('SalesProductSummary 简单商品转换后', [
//			'商品数量' => count($simpleProductsRaw),
//			'详情' => collect($simpleProductsRaw)->map(function($simple) {
//				return [
//					'转换后SKU' => $simple['sku'] ?? '',
//					'原始SKU' => $simple['original_sku'] ?? '',
//					'商品名称' => $simple['name'] ?? '',
//					'销量' => $simple['product_quantity'] ?? 0,
//					'金额' => $simple['product_total'] ?? 0,
//					'转换状态' => !empty($simple['sku']) ? '成功' : '失败',
//				];
//			})->toArray(),
//		]);

		// 简单商品原始数据（暂不汇总）
		$simpleProducts = $simpleProductsRaw;


		// 按六个品类分类 variation 商品
		$categorizedProducts = $this->categorizeProducts($variationProducts);

		// 记录合并前的数据统计
//		Log::info('SalesProductSummary 合并前数据统计', [
//			'变体商品统计' => [
//				'商品数量' => count($variationProducts),
//				'总订单数' => collect($variationProducts)->sum('order_count'),
//				'总销量' => collect($variationProducts)->sum('product_quantity'),
//				'总金额' => round(collect($variationProducts)->sum('product_total'), 2),
//			],
//			'简单商品统计' => [
//				'商品数量' => count($simpleProducts),
//				'总订单数' => collect($simpleProducts)->sum('order_count'),
//				'总销量' => collect($simpleProducts)->sum('product_quantity'),
//				'总金额' => round(collect($simpleProducts)->sum('product_total'), 2),
//			],
//			'捆绑包统计' => [
//				'商品数量' => count($bundleProducts),
//				'总订单数' => collect($bundleProducts)->sum('order_count'),
//				'总销量' => collect($bundleProducts)->sum('product_quantity'),
//				'总金额' => round(collect($bundleProducts)->sum('product_total'), 2),
//			],
//		]);

		// 合并简单商品和捆绑包数据，但按SKU去重避免重复计算
		$categorizedProducts = $this->mergeSimpleAndBundleWithDeduplication($categorizedProducts, $simpleProducts, $bundleProducts);

		// SKU乘数已经在各个数据源获取时应用，这里只需要规范化SKU格式
		// 注意：bundle_quantity已经在mergeSimpleAndBundleWithDeduplication中被合并到product_quantity了
		$categorizedProducts = $this->normalizeSkuFormats($categorizedProducts);

		// 记录合并后、应用乘数前的数据统计
		$mergedStats = [];
		foreach ($categorizedProducts as $categoryKey => $categoryData) {
			$products = $categoryData['products'] ?? [];
			$mergedStats[$categoryKey] = [
				'品类名称' => $categoryData['category_name'],
				'商品数量' => count($products),
				'直接销量' => collect($products)->sum('product_quantity'),
				'捆绑包销量' => collect($products)->sum('bundle_quantity'),
				'总销量' => collect($products)->sum(function($product) {
					$direct = (int)($product['product_quantity'] ?? 0);
					$bundle = (int)($product['bundle_quantity'] ?? 0);
					return $direct + $bundle;
				}),
				'总金额' => round(collect($products)->sum('product_total'), 2),
			];
		}
//		Log::info('SalesProductSummary 合并后数据统计（应用乘数前）', $mergedStats);

		//按品类汇总统计（只有六个品类，不需要分页）
		$categorySummary = $this->summarizeByCategory($categorizedProducts);

		// 记录最终按品类汇总的数据
		$finalCategoryStats = [];
		foreach ($categorySummary as $category) {
			$finalCategoryStats[] = [
				'category_key' => $category['category_key'] ?? '',
				'category_name' => $category['category_name'] ?? '',
				'product_count' => $category['product_count'] ?? 0,
				'order_count' => $category['order_count'] ?? 0,
				'product_quantity' => $category['product_quantity'] ?? 0,
				'product_total' => $category['product_total'] ?? 0,
			];
		}

		// 记录最终汇总统计
		$totalStats = [
			'total_order_count' => collect($finalCategoryStats)->sum('order_count'),
			'total_product_quantity' => collect($finalCategoryStats)->sum('product_quantity'),
			'total_product_total' => round(collect($finalCategoryStats)->sum('product_total'), 2),
		];

		// 详细最终统计
		$finalDetailedStats = [];
		foreach ($finalCategoryStats as $stat) {
			$finalDetailedStats[] = [
				'品类' => $stat['category_name'],
				'商品数量' => $stat['product_count'],
				'订单数量' => $stat['order_count'],
				'销量' => $stat['product_quantity'],
				'金额' => $stat['product_total'],
			];
		}

//		Log::info('SalesProductSummary 最终汇总统计', [
//			'各品类详情' => $finalDetailedStats,
//			'总计' => [
//				'总订单数' => $totalStats['total_order_count'],
//				'总销量' => $totalStats['total_product_quantity'],
//				'总金额' => $totalStats['total_product_total'],
//			],
//		]);

		// 专门验证TEO相关数据
		$teoVariationProducts = collect($variationProducts)->filter(function($product) {
			return stripos($product['sku'] ?? '', 'TEO') !== false;
		});

		$teoVariationCount = $teoVariationProducts->count();
		$teoVariationQuantity = $teoVariationProducts->sum('product_quantity');

		// 详细记录每个TEO商品的数据
		$teoDetails = $teoVariationProducts->map(function($product) {
			return [
				'sku' => $product['sku'] ?? '',
				'name' => $product['name'] ?? '',
				'product_id' => $product['id'] ?? '',
				'site_id' => $product['site_id'] ?? '',
				'order_count' => $product['order_count'] ?? 0,
				'product_quantity' => $product['product_quantity'] ?? 0,
				'product_total' => $product['product_total'] ?? 0,
			];
		})->toArray();




		return [
			'list' => $categorySummary,
			'total' => count($categorySummary),
		];
	}

	/**
	 * 按品类分类商品
	 *
	 * @param array $products variation 商品数组
	 * @return array 按品类分组的商品数组
	 */
	private function categorizeProducts(array $products): array
	{
		$categorized = [];
		foreach (self::CATEGORIES as $categoryKey => $categoryInfo) {
			$categorized[$categoryKey] = [
				'category_name' => $categoryInfo['name'],
				'category_key' => $categoryKey,
				'products' => [],
			];
		}

		foreach ($products as $product) {
			$sku = strtoupper($product['sku'] ?? '');
			$categoryKey = $this->matchCategory($sku);

			if ($categoryKey) {
				$categorized[$categoryKey]['products'][] = $product;
			}
		}

		return $categorized;
	}

	/**
	 * 匹配商品所属品类
	 *
	 * @param string $sku 商品SKU（已转为大写）
	 * @return string|null 品类键，未匹配返回 null
	 */
	private function matchCategory(string $sku): ?string
	{
		foreach (self::CATEGORIES as $categoryKey => $categoryInfo) {
			$pattern = strtoupper($categoryInfo['pattern']);
			if (strpos($sku, $pattern) !== false) {
				return $categoryKey;
			}
		}
		return null;
	}

	/**
	 * 合并简单商品和捆绑包到对应品类
	 *
	 * @param array $categorizedProducts 已分类的商品
	 * @param array $simpleProducts 简单商品数组
	 * @param array $bundleProducts 捆绑包数组
	 * @return array 合并后的分类商品
	 */
	private function mergeSimpleAndBundle(array $categorizedProducts, array $simpleProducts, array $bundleProducts): array
	{
		// 构建 SKU 到品类的映射表（用于快速查找）
		$skuToCategory = [];
		foreach ($categorizedProducts as $categoryKey => $categoryData) {
			foreach ($categoryData['products'] as $product) {
				$sku = $product['sku'] ?? '';
				if (!empty($sku)) {
					$skuToCategory[$sku] = $categoryKey;
				}
			}
		}

		// 累加简单商品销量和金额（不累加订单数）
		foreach ($simpleProducts as $simple) {
			$simpleSku = $simple['sku'] ?? '';
			if (empty($simpleSku)) continue;
			// 简单商品 SKU 已经通过 getSimple 转换为变体 SKU 格式
			if (isset($skuToCategory[$simpleSku])) {
				$categoryKey = $skuToCategory[$simpleSku];
				// 在品类中查找对应的商品并累加销量和金额
				foreach ($categorizedProducts[$categoryKey]['products'] as &$product) {
					if (($product['sku'] ?? '') === $simpleSku) {
						$originalQuantity = $product['product_quantity'] ?? 0;
						$originalTotal = $product['product_total'] ?? 0;
						$simpleQuantity = $simple['product_quantity'] ?? 0;
						$simpleTotal = $simple['product_total'] ?? 0;

						// 累加销量和金额，不累加订单数
						$product['product_quantity'] = $originalQuantity + $simpleQuantity;
						$product['product_total'] = round($originalTotal + $simpleTotal, 2);

//						Log::info('SalesProductSummary 简单商品累加详情', [
//							'品类' => $categoryKey,
//							'变体商品SKU' => $product['sku'] ?? '',
//							'变体商品名称' => $product['name'] ?? '',
//							'简单商品SKU' => $simpleSku,
//							'简单商品名称' => $simple['name'] ?? '',
//							'累加前销量' => $originalQuantity,
//							'简单商品销量' => $simpleQuantity,
//							'累加后销量' => $product['product_quantity'],
//							'累加前金额' => $originalTotal,
//							'简单商品金额' => $simpleTotal,
//							'累加后金额' => $product['product_total'],
//						]);

						break;
					}
				}
				unset($product);
			} else {
				Log::warning('简单商品未找到对应变体商品', [
					'simple_sku' => $simpleSku,
					'simple_name' => $simple['name'] ?? '',
					'simple_quantity' => $simple['product_quantity'] ?? 0,
					'simple_total' => $simple['product_total'] ?? 0,
				]);
			}
		}

		// 累加捆绑包销量（只累加销量，不累加金额和订单数）


		foreach ($bundleProducts as $bundle) {
			$bundleComponents = $bundle['bundle_components'] ?? [];
			if (empty($bundleComponents)) continue;

			foreach ($bundleComponents as $component) {
				$product = $component['product'] ?? [];
				$componentSku = $product['sku'] ?? '';
				$componentQuantity = $component['quantity'] ?? 0;
				$componentName = $component['component_name'] ?? '';

				if (empty($componentSku) || $componentQuantity <= 0) continue;

				if (isset($skuToCategory[$componentSku])) {
					$categoryKey = $skuToCategory[$componentSku];
					// 在品类中查找对应的商品并累加销量
					foreach ($categorizedProducts[$categoryKey]['products'] as &$targetProduct) {
						if (($targetProduct['sku'] ?? '') === $componentSku) {
							// 分别记录直接销量和捆绑包销量
							if (!isset($targetProduct['bundle_quantity'])) {
								$targetProduct['bundle_quantity'] = 0;
							}
							$originalBundleQuantity = $targetProduct['bundle_quantity'];
							$targetProduct['bundle_quantity'] += $componentQuantity;
//
//							Log::info('SalesProductSummary 捆绑包组件累加详情', [
//								'品类' => $categoryKey,
//								'捆绑包SKU' => $bundle['sku'] ?? '',
//								'捆绑包名称' => $bundle['name'] ?? '',
//								'目标商品SKU' => $targetProduct['sku'] ?? '',
//								'目标商品名称' => $targetProduct['name'] ?? '',
//								'原始组件名称' => $componentName,
//								'组件标签' => $component['component_label'] ?? '',
//								'提取的组件SKU' => $componentSku,
//								'累加前捆绑包销量' => $originalBundleQuantity,
//								'本次捆绑包销量' => $componentQuantity,
//								'累加后捆绑包销量' => $targetProduct['bundle_quantity'],
//							]);

							break;
						}
					}
					unset($targetProduct);
				} else {
					Log::warning('捆绑包组件未找到对应变体商品', [
						'bundle_sku' => $bundle['sku'] ?? '',
						'bundle_name' => $bundle['name'] ?? '',
						'component_sku' => $componentSku,
						'component_name' => $componentName,
						'component_quantity' => $componentQuantity,
					]);
				}
			}
		}

		return $categorizedProducts;
	}

	/**
	 * 合并简单商品和捆绑包到对应品类（带SKU去重避免重复计算）
	 *
	 * 解决同一个SKU被重复计算的问题：
	 * - 简单商品销售 + 捆绑包拆解 = 同一个SKU被计算两次
	 * - 不同语言的组件名称指向同一个SKU
	 * - 多个捆绑包包含相同组件导致重复累加
	 *
	 * @param array $categorizedProducts 已分类的商品
	 * @param array $simpleProducts 简单商品数组
	 * @param array $bundleProducts 捆绑包数组
	 * @return array 合并后的分类商品
	 */
	private function mergeSimpleAndBundleWithDeduplication(array $categorizedProducts, array $simpleProducts, array $bundleProducts): array
	{
		// 构建 SKU 到品类的映射表（用于快速查找）
		$skuToCategory = [];
		foreach ($categorizedProducts as $categoryKey => $categoryData) {
			foreach ($categoryData['products'] as $product) {
				$sku = $product['sku'] ?? '';
				if (!empty($sku)) {
					$skuToCategory[$sku] = $categoryKey;
				}
			}
		}

		$categoryBaseQuantity = [];
		foreach ($categorizedProducts as $categoryKey => $categoryData) {
			$categoryBaseQuantity[$categoryKey] = collect($categoryData['products'] ?? [])->sum(function($product) {
				return (int)($product['product_quantity'] ?? 0);
			});
		}
		$categorySimpleTotals = [];
		$categoryBundleTotals = [];

		// 统计每个SKU的简单商品数据（用于去重）
		$skuSimpleStats = [];
		foreach ($simpleProducts as $simple) {
			$simpleSku = $simple['sku'] ?? '';
			if (empty($simpleSku)) continue;

			if (!isset($skuSimpleStats[$simpleSku])) {
				$skuSimpleStats[$simpleSku] = [
					'total_quantity' => 0,
					'total_total' => 0,
					'count' => 0,
					'details' => [],
				];
			}

			$quantity = (int)($simple['product_quantity'] ?? 0);
			$total = (float)($simple['product_total'] ?? 0);

			$skuSimpleStats[$simpleSku]['total_quantity'] += $quantity;
			$skuSimpleStats[$simpleSku]['total_total'] += $total;
			$skuSimpleStats[$simpleSku]['count']++;

			$skuSimpleStats[$simpleSku]['details'][] = [
				'original_sku' => $simple['original_sku'] ?? '',
				'name' => $simple['name'] ?? '',
				'quantity' => $quantity,
				'total' => $total,
			];
		}

		// 记录简单商品去重统计
		$duplicateSimpleSkus = array_filter($skuSimpleStats, function($stats) {
			return $stats['count'] > 1;
		});




		$skuBundleStats = [];
		foreach ($bundleProducts as $bundle) {
			$bundleComponents = $bundle['bundle_components'] ?? [];
			if (empty($bundleComponents)) continue;

			foreach ($bundleComponents as $component) {
				$product = $component['product'] ?? [];
				$componentSku = $product['sku'] ?? '';
				$componentQuantity = $component['quantity'] ?? 0;
				$componentName = $component['component_name'] ?? '';

				if (empty($componentSku) || $componentQuantity <= 0) continue;

				if (!isset($skuBundleStats[$componentSku])) {
					$skuBundleStats[$componentSku] = [
						'total_quantity' => 0,
						'count' => 0,
						'component_names' => [],
						'sources' => [],
					];
				}

				$skuBundleStats[$componentSku]['total_quantity'] += $componentQuantity;
				$skuBundleStats[$componentSku]['count']++;
				$skuBundleStats[$componentSku]['component_names'][] = $componentName;
				$skuBundleStats[$componentSku]['sources'][] = $bundle['sku'] ?? '';
			}
		}

		// 记录捆绑包组件去重统计
		$duplicateBundleSkus = array_filter($skuBundleStats, function($stats) {
			return $stats['count'] > 1;
		});

		if (!empty($duplicateBundleSkus)) {
//			Log::info('SalesProductSummary 多捆绑包包含相同组件', [
//				'共享组件SKU数量' => count($duplicateBundleSkus),
//				'共享详情' => collect($duplicateBundleSkus)->map(function($stats, $sku) {
//					return [
//						'SKU' => $sku,
//						'出现次数' => $stats['count'],
//						'汇总销量' => $stats['total_quantity'],
//						'组件名称' => array_unique($stats['component_names']),
//						'来源捆绑包' => array_unique($stats['sources']),
//					];
//				})->toArray(),
//			]);
		}

		// 统计简单商品和捆绑包组件的SKU重叠情况（正常的汇总业务）
		$overlapSkus = array_intersect_key($skuSimpleStats, $skuBundleStats);
//		if (!empty($overlapSkus)) {
//			Log::info('SalesProductSummary 汇总多渠道销量', [
//				'多渠道SKU数量' => count($overlapSkus),
//				'汇总详情' => collect($overlapSkus)->map(function($simpleStats, $sku) use ($skuBundleStats) {
//					$bundleStats = $skuBundleStats[$sku];
//					return [
//						'SKU' => $sku,
//						'直接销售渠道销量' => $simpleStats['total_quantity'],
//						'捆绑包销售渠道销量' => $bundleStats['total_quantity'],
//						'汇总销量' => $simpleStats['total_quantity'] + $bundleStats['total_quantity'],
//					];
//				})->toArray(),
//			]);
//		}

		// 合并去重后的简单商品数据
		foreach ($skuSimpleStats as $sku => $stats) {
			if (isset($skuToCategory[$sku])) {
				$categoryKey = $skuToCategory[$sku];
				// 在品类中查找对应的商品并累加销量和金额
				foreach ($categorizedProducts[$categoryKey]['products'] as &$product) {
					if (($product['sku'] ?? '') === $sku) {
						$originalQuantity = $product['product_quantity'] ?? 0;
						$originalTotal = $product['product_total'] ?? 0;

						// 使用去重后的汇总数据
						$product['product_quantity'] = $originalQuantity + $stats['total_quantity'];
						$product['product_total'] = round($originalTotal + $stats['total_total'], 2);

						$categorySimpleTotals[$categoryKey] = ($categorySimpleTotals[$categoryKey] ?? 0) + $stats['total_quantity'];

						break;
					}
				}
				unset($product);
			} else {
				Log::warning('简单商品SKU未找到对应变体商品（去重后）', [
					'sku' => $sku,
					'去重后总销量' => $stats['total_quantity'],
					'去重后总金额' => round($stats['total_total'], 2),
					'重复次数' => $stats['count'],
				]);
			}
		}

		// 添加调试日志：记录Bundle组件统计和SKU映射情况
		Log::info('SalesProductSummary Bundle组件汇总调试', [
			'bundle_components_count' => count($skuBundleStats),
			'sku_to_category_mapping_count' => count($skuToCategory),
			'bundle_components' => collect($skuBundleStats)->map(function($stats, $sku) {
				return [
					'sku' => $sku,
					'total_quantity' => $stats['total_quantity'],
					'sources' => array_unique($stats['sources']),
				];
			})->toArray(),
			'available_variation_skus' => array_keys($skuToCategory),
		]);

		// 合并去重后的捆绑包组件数据
		foreach ($skuBundleStats as $sku => $stats) {
			if (isset($skuToCategory[$sku])) {
				$categoryKey = $skuToCategory[$sku];
				// 在品类中查找对应的商品并累加捆绑包销量
				foreach ($categorizedProducts[$categoryKey]['products'] as &$targetProduct) {
					if (($targetProduct['sku'] ?? '') === $sku) {
						// 记录原始销量
						$originalProductQuantity = (int)($targetProduct['product_quantity'] ?? 0);
						$originalBundleQuantity = (int)($targetProduct['bundle_quantity'] ?? 0);
						
						// 累加Bundle销量到product_quantity
						$targetProduct['product_quantity'] = $originalProductQuantity + $stats['total_quantity'];
						
						// 同时记录bundle_quantity用于统计
						$targetProduct['bundle_quantity'] = $originalBundleQuantity + $stats['total_quantity'];

						$categoryBundleTotals[$categoryKey] = ($categoryBundleTotals[$categoryKey] ?? 0) + $stats['total_quantity'];

						Log::info('SalesProductSummary Bundle组件成功合并到SKU', [
							'sku' => $sku,
							'category' => $categoryKey,
							'original_product_quantity' => $originalProductQuantity,
							'added_bundle_quantity' => $stats['total_quantity'],
							'new_product_quantity' => $targetProduct['product_quantity'],
							'new_bundle_quantity' => $targetProduct['bundle_quantity'],
						]);

						break;
					}
				}
				unset($targetProduct);
			} else {
				Log::warning('捆绑包组件SKU未找到对应变体商品（去重后）', [
					'sku' => $sku,
					'去重后总销量' => $stats['total_quantity'],
					'重复次数' => $stats['count'],
					'不同组件名称' => array_unique($stats['component_names']),
					'available_variation_skus_sample' => array_slice(array_keys($skuToCategory), 0, 10),
				]);
			}
		}

		$categoryBreakdownLog = [];
		foreach ($categorizedProducts as $categoryKey => $categoryData) {
			$products = $categoryData['products'] ?? [];
			$directAfterMerge = collect($products)->sum(function($product) {
				return (int)($product['product_quantity'] ?? 0);
			});
			$bundleAfterMerge = collect($products)->sum(function($product) {
				return (int)($product['bundle_quantity'] ?? 0);
			});

			$categoryBreakdownLog[$categoryKey] = [
				'category_name' => $categoryData['category_name'] ?? $categoryKey,
				'variation_base_quantity' => $categoryBaseQuantity[$categoryKey] ?? 0,
				'simple_quantity_added' => $categorySimpleTotals[$categoryKey] ?? 0,
				'bundle_quantity_added' => $categoryBundleTotals[$categoryKey] ?? 0,
				'direct_after_merge' => $directAfterMerge,
				'bundle_after_merge' => $bundleAfterMerge,
				'total_visible_quantity' => $directAfterMerge + $bundleAfterMerge,
			];
		}
		Log::info('SalesProductSummary 品类销量拆分', $categoryBreakdownLog);

		return $categorizedProducts;
	}

	/**
	 * 按品类汇总统计
	 *
	 * @param array $categorizedProducts 已分类的商品
	 * @return array 汇总后的品类数据
	 */
	private function summarizeByCategory(array $categorizedProducts): array
	{
		$summary = [];

		foreach ($categorizedProducts as $categoryKey => $categoryData) {
			$products = $categoryData['products'] ?? [];

			// 统计品类汇总数据 - product_quantity已经包含了所有销量（直接+简单+Bundle）
			$categorySummary = [
				'category_key' => $categoryKey,
				'category_name' => $categoryData['category_name'],
				'product_count' => count($products),
				'order_count' => collect($products)->sum('order_count'),
				'product_quantity' => collect($products)->sum('product_quantity'),  // 直接汇总product_quantity即可
				'product_total' => round(collect($products)->sum('product_total'), 2),
				'daily_views' => collect($products)->sum('daily_views'),
				'products' => $products,
			];

			$summary[] = $categorySummary;
		}

		return $summary;
	}

	/**
	 * 规范化所有商品的SKU格式为_1
	 *
	 * SKU乘数已经在数据获取时应用，这里只是统一格式化SKU
	 *
	 * @param array $categorizedProducts 已分类的商品数据
	 * @return array 规范化SKU后的分类商品数据
	 */
	private function normalizeSkuFormats(array $categorizedProducts): array
	{
		foreach ($categorizedProducts as $categoryKey => &$categoryData) {
			$products = $categoryData['products'] ?? [];
			if (empty($products)) {
				continue;
			}

			// 规范化每个商品的SKU格式
			foreach ($products as &$product) {
				$sku = $product['sku'] ?? '';
				if (!empty($sku)) {
					$product['sku'] = $this->normalizeSkuQuantity($sku);
				}
			}
			unset($product);

			$categoryData['products'] = $products;
		}
		unset($categoryData);

		return $categorizedProducts;
	}

	/**
	 * 在汇总后的商品数据上应用SKU乘数并立即规范化SKU
	 *
	 * 分别处理直接销量和捆绑包销量：
	 * - 直接销量：应用SKU末尾的乘数
	 * - 捆绑包销量：已经是正确的实际数量，不应用乘数
	 * - 最终合并两部分销量，并规范化SKU为基础单元格式
	 *
	 * @param array $products 汇总后的商品数据
	 * @return array 应用乘数并规范化SKU后的商品数据
	 */
	private function applySkuMultiplierToProducts(array $products): array
	{
		$skuMultiplierLog = [];

		foreach ($products as &$product) {
			$sku = $product['sku'] ?? '';
			if (empty($sku)) {
				continue;
			}

			// 获取SKU乘数
			$skuMultiplier = $this->parseSkuMultiplier($sku);

			// 分别处理直接销量和捆绑包销量
			$directQuantity = (int)($product['product_quantity'] ?? 0);
			$bundleQuantity = (int)($product['bundle_quantity'] ?? 0);

			// 直接销量应用乘数，捆绑包销量不应用乘数（捆绑包是零售，不受SKU末尾乘数影响）
			$finalDirectQuantity = $directQuantity * $skuMultiplier;
			$finalBundleQuantity = $bundleQuantity; // 捆绑包数量已经是从组件标签(x3,x4)和订单quantity计算出的正确零售数量

			// 合并最终销量
			$originalTotalQuantity = $directQuantity + $bundleQuantity;
			$finalTotalQuantity = $finalDirectQuantity + $finalBundleQuantity;
			$product['product_quantity'] = $finalTotalQuantity;

			// 记录SKU乘数应用情况
			if ($bundleQuantity > 0 || $skuMultiplier > 1) {
				$skuMultiplierLog[] = [
					'original_sku' => $sku,
					'sku_multiplier' => $skuMultiplier,
					'direct_quantity' => $directQuantity,
					'bundle_quantity' => $bundleQuantity,
					'original_total' => $originalTotalQuantity,
					'final_direct' => $finalDirectQuantity,
					'final_bundle' => $finalBundleQuantity,
					'final_total' => $finalTotalQuantity,
				];
			}

			// 立即规范化SKU为基础单元格式（末尾_1）
			$product['sku'] = $this->normalizeSkuQuantity($sku);

			// 清理临时字段
			unset($product['bundle_quantity']);
		}
		unset($product);

		// 记录SKU乘数应用日志
		if (!empty($skuMultiplierLog)) {
//			Log::info('SalesProductSummary SKU乘数应用详情', [
//				'处理商品数量' => count($skuMultiplierLog),
//				'详情' => $skuMultiplierLog,
//			]);

			// 特别关注NEAFS商品的乘数应用
			$neafsLog = array_filter($skuMultiplierLog, function($item) {
				return strpos($item['original_sku'], 'NEAFS') !== false ||
				       strpos($item['original_sku'], 'OG-') !== false ||
				       strpos($item['original_sku'], 'MT-') !== false ||
				       strpos($item['original_sku'], 'ST-') !== false ||
				       strpos($item['original_sku'], 'CF-') !== false ||
				       strpos($item['original_sku'], 'BL-') !== false ||
				       strpos($item['original_sku'], 'IO-') !== false;
			});

			if (!empty($neafsLog)) {
				$totalOriginal = array_sum(array_column($neafsLog, 'original_total'));
				$totalFinal = array_sum(array_column($neafsLog, 'final_total'));
				$difference = $totalFinal - $totalOriginal;

				Log::info('SalesProductSummary NEAFS商品乘数应用分析', [
					'NEAFS商品数量' => count($neafsLog),
					'应用乘数前总量' => $totalOriginal,
					'应用乘数后总量' => $totalFinal,
					'乘数增加的数量' => $difference,
					'详细分析' => $neafsLog,
				]);
			}
		}

		return $products;
	}

	/**
	 * 按SKU汇总跨站点的重复商品数据
	 *
	 * 解决跨站点SKU重复问题：
	 * - 相同SKU在不同site_id下的商品数据进行汇总
	 * - 使用第一条记录的name作为汇总后的商品名称
	 * - 汇总所有站点的销售数据（订单数、销量、金额、浏览量等）
	 *
	 * @param array $products 原始商品数据数组
	 * @return array 按SKU汇总后的商品数据
	 */
	private function aggregateProductsBySku(array $products): array
	{
		$aggregatedProducts = [];
		$skuGroups = [];

		// 按SKU分组
		foreach ($products as $product) {
			$sku = $product['sku'] ?? '';
			if (empty($sku)) {
				continue;
			}

			if (!isset($skuGroups[$sku])) {
				$skuGroups[$sku] = [];
			}
			$skuGroups[$sku][] = $product;
		}

		// 对每个SKU组进行汇总
		foreach ($skuGroups as $sku => $skuProducts) {
			if (empty($skuProducts)) {
				continue;
			}

			// 使用第一条记录作为基础数据（包括name）
			$aggregatedProduct = $skuProducts[0];

			// 收集所有站点ID（用于记录数据来源）
			$siteIds = array_unique(array_column($skuProducts, 'site_id'));

			// 汇总数值数据
			$totalOrderCount = 0;
			$totalProductQuantity = 0;
			$totalProductTotal = 0.0;
			$totalDailyViews = 0;

			foreach ($skuProducts as $product) {
				$totalOrderCount += (int)($product['order_count'] ?? 0);
				$totalProductQuantity += (int)($product['product_quantity'] ?? 0);
				$totalProductTotal += (float)($product['product_total'] ?? 0);
				$totalDailyViews += (int)($product['daily_views'] ?? 0);
			}

			// 更新汇总后的数据
			$aggregatedProduct['order_count'] = $totalOrderCount;
			$aggregatedProduct['product_quantity'] = $totalProductQuantity;
			$aggregatedProduct['product_total'] = round($totalProductTotal, 2);
			$aggregatedProduct['daily_views'] = $totalDailyViews;
			$aggregatedProducts[] = $aggregatedProduct;
		}

		// 记录汇总统计信息
		$originalCount = count($products);
		$aggregatedCount = count($aggregatedProducts);
		$duplicateCount = $originalCount - $aggregatedCount;

		// 详细记录目标SKU的汇总过程
		$targetSku = 'TEO-BL_6974203040757_1';
		if (isset($skuGroups[$targetSku])) {
			$targetProducts = $skuGroups[$targetSku];
		}

		return $aggregatedProducts;
	}

	/**
	 * 将最终结果中的所有商品 SKU 规范化为基础单元 SKU（末尾数量统一为 _1）
	 *
	 *
	 * - OG-1.5-Sticks_6974203040023_10 → OG-1.5-Sticks_6974203040023_1
	 * - MB-LK_6974310757470_5 → MB-LK_6974310757470_1
	 *
	 * @param array $categorySummary 按品类汇总后的数据
	 * @return array 已规范化 SKU 的汇总数据
	 */
	private function normalizeCategorySummarySku(array $categorySummary): array
	{
		foreach ($categorySummary as &$category) {
			if (empty($category['products']) || !is_array($category['products'])) {
				continue;
			}

			foreach ($category['products'] as &$product) {
				$sku = $product['sku'] ?? null;
				if (!$sku || !is_string($sku)) {
					continue;
				}

				// 使用 SkuMappingTrait 提供的方法，将末尾数量规范为 _1
				$product['sku'] = $this->normalizeSkuQuantity($sku);
			}
			unset($product);
		}
		unset($category);

		return $categorySummary;
	}
}
