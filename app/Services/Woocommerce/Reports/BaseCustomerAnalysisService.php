<?php

namespace App\Services\Woocommerce\Reports;

// 引入客户模型类
use App\Models\Woocommerce\Customers\CustomerModel;
use App\Models\Woocommerce\Orders\OrderModel;
use App\Services\Woocommerce\Reports\Traits\DatePeriodTrait;
use App\Services\Woocommerce\Reports\Traits\OrderFilterTrait;
use App\Services\Woocommerce\Reports\Traits\RevenueCalculationTrait;
use App\Models\Woocommerce\Products\ProductModel;
use App\Models\Woocommerce\Site\SiteModel;
use App\Services\Woocommerce\Site\SiteService;

// 引入订单模型类
// 引入订单筛选工具类
// 引入日期时间段处理工具类
// 引入收入计算工具类

/**
 * 客户分析服务抽象基类
 *
 * 这是所有客户分析服务的基础类，提供了通用的功能和接口定义：
 * 1. 统一的参数解析和处理
 * 2. 客户数据加载和订单关联
 * 3. 公共工具方法的集成（订单筛选、时间处理、收入计算）
 * 4. 强制子类实现analyze()分析方法
 *

 */
abstract class BaseCustomerAnalysisService
{
    // OrderFilterTrait: 提供订单筛选相关方法
    // DatePeriodTrait: 提供时间段生成相关方法
    // RevenueCalculationTrait: 提供收入计算相关方法
    use OrderFilterTrait, DatePeriodTrait, RevenueCalculationTrait;

    /**
     * 构造函数 - 依赖注入模型（PHP8 构造函数属性提升）
     *
     *
     * @param CustomerModel $customerModel 客户模型实例
     * @param OrderModel $orderModel 订单模型实例
     * @param ProductModel $productModel 商品模型实例
     * @param SiteModel $siteModel 站点模型实例
     */
    public function __construct(
        protected CustomerModel $customerModel,
        protected OrderModel $orderModel,
        protected ProductModel $productModel,
        protected SiteModel $siteModel,
        protected SiteService $siteService,
    ) {}

    /**

     *
     * 参数说明：
     * - site_id: 站点ID，用于多站点数据隔离，null表示不限制站点
     * - end_date: 分析结束日期，默认为今天
     * - start_date: 分析开始日期，默认为一个月前
     * - group_by: 数据分组方式，支持'day'/'week'/'month'，默认按天分组
     *
     * @param array $param 原始参数数组
     * @return array 标准化后的参数数组
     */
    protected function parseCommonParams(array $param): array
    {
        return [
            'site_id' => $param['site_id'] ?? null,                                    // 站点ID（可选）
            'end_date' => $param['end_date'] ?? null,                                  // 结束日期（前端不传则为null，查询全部）
            'start_date' => $param['start_date'] ?? null,                              // 开始日期（前端不传则为null，查询全部）
            'group_by' => $param['group_by'] ?? 'day',                                // 分组方式（默认按天）
        ];
    }

    /**
     * 加载客户数据及其关联的有效订单
     *
     * 这是所有客户分析的核心数据加载方法：
     * 1. 预加载客户的订单数据，避免N+1查询问题
     * 2. 只加载有效订单（已完成、处理中、暂停状态且金额>=1.00）
     * 3. 支持按站点ID筛选客户
     * 4. 支持按时间范围筛选订单
     * 5. 返回包含订单关联数据的客户集合
     *
     *
     * @param int|null $siteId 站点ID，为null时不限制站点
     * @param string|null $startDate 开始日期，为null时不限制开始时间
     * @param string|null $endDate 结束日期，为null时不限制结束时间
     * @return \Illuminate\Database\Eloquent\Collection 客户集合（包含订单关联数据）
     */
    protected function loadCustomersWithOrders(?int $siteId, ?string $startDate = null, ?string $endDate = null): \Illuminate\Database\Eloquent\Collection
    {
        // 获取用户有权限的站点ID列表
        $userSiteIds = $this->siteService->getUserSiteIds();

//        $userSiteIds = [6, 2, 3]; //TODO 测试完了记得删除

        if (empty($userSiteIds)) {
            paramError('用户没有权限访问任何站点', 403);
        }

        // 如传入具体 site_id，先校验是否在权限列表中
        if ($siteId && !in_array($siteId, $userSiteIds)) {
            paramError('无权限访问该站点数据', 403);
        }

        $allowedSiteIds = $siteId ? [$siteId] : $userSiteIds;

        // 构建客户查询，预加载符合条件的订单
        return $this->customerModel
            ->whereIn('site_id', $allowedSiteIds)
            ->whereHas('orders', function ($query) use ($allowedSiteIds, $startDate, $endDate) {
                // 只过滤有效订单的客户
                $query->whereIn('status', ['completed', 'processing', 'on-hold'])
                    ->where('total', '>=', 1.0)
                    // 限制订单必须在同一站点
                    ->whereIn('site_id', $allowedSiteIds)
                    // 确保订单的 site_id 等于客户的 site_id
                    ->whereColumn('wc_orders.site_id', 'wc_customers.site_id');

                // 时间段筛选
                if ($startDate && $endDate) {
                    $query->whereBetween('date_created', [
                        \Carbon\Carbon::parse($startDate)->startOfDay(),
                        \Carbon\Carbon::parse($endDate)->endOfDay()
                    ]);
                }
            })
            ->with(['orders' => function ($query) use ($allowedSiteIds, $startDate, $endDate) {
                // 只加载有效订单
                $query->whereIn('status', ['completed', 'processing', 'on-hold'])
                    ->where('total', '>=', 1.0)
                    // 限制订单必须在同一站点
                    ->whereIn('site_id', $allowedSiteIds)
                    // 确保订单的 site_id 等于客户的 site_id（使用子查询）
                    ->whereRaw('wc_orders.site_id = (SELECT site_id FROM wc_customers WHERE wc_customers.id = wc_orders.customer_id LIMIT 1)');

                // 时间段筛选
                if ($startDate && $endDate) {
                    $query->whereBetween('date_created', [
                        \Carbon\Carbon::parse($startDate)->startOfDay(),
                        \Carbon\Carbon::parse($endDate)->endOfDay()
                    ]);
                }
            }, 'orders.products' => function ($query) {
                // 确保订单商品的 site_id 等于订单的 site_id（使用子查询）
                $query->whereRaw('wc_order_products.site_id = (SELECT site_id FROM wc_orders WHERE wc_orders.id = wc_order_products.order_id LIMIT 1)');
            }, 'orders.products.product' => function ($query) {
                // 确保商品的 site_id 等于订单商品的 site_id（通过 SKU 关联）
                // 注意：商品的关联是通过 SKU，所以需要使用子查询来确保 site_id 相等
                $query->whereRaw('wc_products.site_id = (SELECT site_id FROM wc_order_products WHERE wc_order_products.sku = wc_products.sku LIMIT 1)');
            }])
            ->get();
    }

    /**
     * 加载订单数据及其关联的客户信息（从订单开始查询）
     *
     * 适用于需要按时间筛选订单的分析场景：
     * 1. 预加载订单的客户数据，避免N+1查询问题
     * 2. 只加载有效订单（已完成、处理中、暂停状态且金额>=1.00）
     * 3. 支持按时间范围筛选订单
     * 4. 强制应用站点权限：
     *    - 若传入 site_id，则验证是否在用户有权限的站点列表中，并只查询该站点
     *    - 若未传入 site_id，则只查询用户有权限的所有站点
     * 5. 返回包含客户关联数据的订单集合
     *
     * @param int|null $siteId 站点ID，为null时不限制站点（但仍会受用户站点权限限制）
     * @param string|null $startDate 开始日期，为null时不限制开始时间
     * @param string|null $endDate 结束日期，为null时不限制结束时间
     * @return \Illuminate\Database\Eloquent\Collection 订单集合（包含客户关联数据）
     */
    protected function loadOrdersWithCustomers(?int $siteId, ?string $startDate = null, ?string $endDate = null): \Illuminate\Database\Eloquent\Collection
    {
        // 站点权限校验：获取用户有权限的站点ID列表
        // $userSiteIds = $this->siteService->getUserSiteIds();
        $userSiteIds = [6,2,3];//TODO 测试完了记得删除

        if (empty($userSiteIds)) {
            paramError('用户没有权限访问任何站点', 403);
        }

        // 如传入具体 site_id，先校验是否在权限列表中
        if ($siteId && !in_array($siteId, $userSiteIds)) {
            paramError('无权限访问该站点数据', 403);
        }

        $allowedSiteIds = $siteId ? [$siteId] : $userSiteIds;

        return $this->orderModel
            ->with([
                'customer',                                                      // 预加载客户数据
                'products' => function ($query) use ($allowedSiteIds) {
                    // 限制订单商品中间表必须在同一站点
                    $query->whereIn('site_id', $allowedSiteIds);
                }
            ])
            ->whereIn('status', ['completed', 'processing', 'on-hold'])        // 只查询有效订单状态
            ->where('total', '>=', 1.0)                                        // 订单金额>=1.00
            ->whereIn('site_id', $allowedSiteIds)                              // 限制订单必须在同一站点
            ->when($startDate && $endDate, function($query) use ($startDate, $endDate) {
                // 转换日期为完整时间戳格式，确保日期范围正确
                return $query->whereBetween('date_created', [
                    \Carbon\Carbon::parse($startDate)->startOfDay(),
                    \Carbon\Carbon::parse($endDate)->endOfDay()
                ]);
            })                                                                  // 时间范围筛选（可选）
            ->orderBy('date_created', 'asc')                                   // 按创建时间排序
            ->get();                                                            // 执行查询并返回结果集合
    }

    /**
     * 从订单集合中提取唯一客户
     *
     * 将订单集合转换为客户集合，自动去重：
     * 1. 提取所有订单关联的客户
     * 2. 按客户ID去重
     * 3. 保留客户的订单关联数据
     *
     * @param \Illuminate\Database\Eloquent\Collection $orders 订单集合
     * @return \Illuminate\Database\Eloquent\Collection 去重后的客户集合
     */
    protected function extractUniqueCustomersFromOrders(\Illuminate\Database\Eloquent\Collection $orders): \Illuminate\Database\Eloquent\Collection
    {
        // 按客户ID分组订单
        $customerOrdersMap = $orders->groupBy('customer_id');

        // 提取唯一客户并重新关联其所有订单
        $customers = new \Illuminate\Database\Eloquent\Collection();

        foreach ($customerOrdersMap as $customerId => $customerOrders) {
            $customer = $customerOrders->first()->customer;
            if ($customer) {
                // 将该客户的所有订单重新关联到客户对象上
                $customer->setRelation('orders', $customerOrders);
                $customers->push($customer);
            }
        }

        return $customers;
    }

    /**
     * 通用的时间筛选处理方法
     *
     * @param \Illuminate\Support\Collection $orders 订单集合
     * @param string|null $startDate 开始日期
     * @param string|null $endDate 结束日期
     * @return \Illuminate\Support\Collection 筛选后的订单集合
     */
    protected function applyTimeFilter($orders, ?string $startDate, ?string $endDate)
    {
        // 检查是否需要时间筛选
        $hasTimeFilter = !empty($startDate) && !empty($endDate);

        if ($hasTimeFilter) {
            // 有时间筛选，使用 filterOrdersByPeriod 方法
            return $this->filterOrdersByPeriod($orders, $startDate, $endDate);
        } else {
            // 没有时间筛选，返回全部订单
            return $orders;
        }
    }

    /**
     * 检查是否有时间筛选
     *
     * @param string|null $startDate 开始日期
     * @param string|null $endDate 结束日期
     * @return bool
     */
    protected function hasTimeFilter(?string $startDate, ?string $endDate): bool
    {
        return !empty($startDate) && !empty($endDate);
    }

    /**
     * 抽象分析方法 - 强制子类实现
     *
     * 这是模板方法模式的核心：
     * - 定义了统一的分析接口
     * - 强制所有分析服务实现具体的分析逻辑
     * - 保证了接口的一致性和可预测性
     *

     *
     * @param array $param 分析参数数组
     * @return array 分析结果数组，具体格式由子类定义
     */
    abstract public function analyze(array $param): array;
}
