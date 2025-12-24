<?php

namespace App\Services\Woocommerce\Customer;

use App\Models\Woocommerce\Customers\CustomerModel;
use App\Models\Woocommerce\Site\SyncLogModel;
use App\Services\Woocommerce\Reports\Traits\DatePeriodTrait;
use App\Services\Woocommerce\Reports\Traits\OrderFilterTrait;
use App\Services\Woocommerce\Reports\Traits\RevenueCalculationTrait;
use App\Services\Woocommerce\Site\SiteService;
use App\Services\Woocommerce\WooApiService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * WooCommerce客户服务类
 * 基于最佳实践文档的标准化实现
 */
class CustomerService
{
    use DatePeriodTrait, RevenueCalculationTrait, OrderFilterTrait;


    public function __construct(
        protected BillingService $billingService,
        protected ShippingService $shippingService,
        protected SocialShareService $socialShareService,
        protected WishlistService $wishlistService,
        protected ExternalAccountService $externalAccountService,
        protected SiteService $siteService,
        protected WooApiService $wooApiService,
        protected CustomerModel $customerModel,
        protected SyncLogModel $syncLogModel,
    ) {}

    public function Customers(int $siteId, array $params = [])
    {
        // 取消脚本执行时间限制（防止大量数据同步超时）
        set_time_limit(0);
        
        try {
            $currentPage = $params['page'] ?? 1;
            $totalCount = $params['_total_count'] ?? 0; // 累计计数器

            //  确保字段筛选参数（外部传入的params可能不含_fields，补充默认值）
            $params['_fields'] = self::getFields();

            // 调用API获取当前页数据
            $customerData = $this->wooApiService->get('customers', $siteId, $params);

            $dataCount = count($customerData);

            // 若当前页有数据，先存储；否则终止循环
            if ($dataCount > 0) {
                $this->buildCustomerData($customerData, $siteId); // 存储当前页数据
                $totalCount += $dataCount; // 累加计数

                // 准备下一页参数，递归调用自身（继续同步下一页）
                $nextPageParams = $params;
                $nextPageParams['page'] = $currentPage + 1; // 页码+1
                $nextPageParams['_total_count'] = $totalCount; // 传递累计数量
                return $this->Customers($siteId, $nextPageParams); // 递归触发下一页
            } else {
                // 无数据时，说明所有页同步完成，插入访客客户记录
                $this->insertGuestCustomer($siteId);

                // 记录同步日志（整个同步任务完成后只记录一条）
                $this->syncLogModel->insert([
                    'site_id' => $siteId,
                    'sync_type' => 'customer',
                    'sync_action' => 'sync',
                    'wc_resource_id' => 0,
                    'local_resource_id' => 0,
                    'status' => 'success',
                    'sync_data' => json_encode([
                        'total_count' => $totalCount,
                        'total_pages' => $currentPage - 1,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return ['count' => $totalCount];
            }

        } catch (\Exception $e) {
            Log::error('客户分页同步失败', [
                'site_id' => $siteId,
                'current_page' => $params['page'] ?? 1,
                'error' => $e->getMessage()
            ]);
            throw $e; // 抛出异常，由外部处理（如重试）
        }
    }

    /**
     * 批量同步客户数据和关联数据
     *
     * @param array $customerData 客户数据
     * @param int $siteId 站点ID
     */
    protected function buildCustomerData(array $customerData, int $siteId): void
    {
        $startTime = microtime(true);

        if(empty($customerData)){
            return;
        }

        // 批量数据收集数组
        $allCustomerMainData = [];
        $allBillingData = [];
        $allShippingData = [];
        $allSocialShareData = [];
        $allWishlistData = [];
        $allExternalAccountData = [];

        // 遍历客户数据，收集批量处理数组
        foreach ($customerData as $customer) {
            $customerId = $customer['id'];

            // 1. 处理客户主体数据
            $customerMainData = $customer;
            $customerMainData['site_id'] = $siteId;

            // 处理元数据到新字段的映射（一次遍历处理所有元数据）
            $this->processAllMetaData(
                $customerMainData,
                $allSocialShareData,
                $allWishlistData,
                $allExternalAccountData,
                $customerId,
                $customer['meta_data'] ?? []
            );

            // 2. 提取并处理账单地址数据
            $billingData = $customer['billing'] ?? [];
            if (!empty($billingData)) {
                $allBillingData[] = [
                    'customer_id' => $customerId,
                    'site_id' => $siteId, // 添加 site_id 字段
                    'first_name' => $billingData['first_name'] ?? '',
                    'last_name' => $billingData['last_name'] ?? '',
                    'company' => $billingData['company'] ?? '',
                    'address_1' => $billingData['address_1'] ?? '',
                    'address_2' => $billingData['address_2'] ?? '',
                    'city' => $billingData['city'] ?? '',
                    'postcode' => $billingData['postcode'] ?? '',
                    'country' => $billingData['country'] ?? '',
                    'state' => $billingData['state'] ?? '',
                    'email' => $billingData['email'] ?? '',
                    'phone' => $billingData['phone'] ?? ''
                ];
            }

            // 3. 提取并处理收货地址数据
            $shippingData = $customer['shipping'] ?? [];
            if (!empty($shippingData)) {
                $allShippingData[] = [
                    'customer_id' => $customerId,
                    'site_id' => $siteId, // 添加 site_id 字段
                    'first_name' => $shippingData['first_name'] ?? '',
                    'last_name' => $shippingData['last_name'] ?? '',
                    'company' => $shippingData['company'] ?? '',
                    'address_1' => $shippingData['address_1'] ?? '',
                    'address_2' => $shippingData['address_2'] ?? '',
                    'city' => $shippingData['city'] ?? '',
                    'postcode' => $shippingData['postcode'] ?? '',
                    'country' => $shippingData['country'] ?? '',
                    'state' => $shippingData['state'] ?? '',
                    'phone' => $shippingData['phone'] ?? ''
                ];
            }

            // 4. 删除不属于客户主表的字段
            unset($customerMainData['billing'], $customerMainData['shipping'], $customerMainData['meta_data']);

            // 6. 收集到批量数组中
            $allCustomerMainData[] = $customerMainData;
        }


        // 批量执行数据库操作（分批处理避免死锁）
        $chunkSize = 100; // 每批处理100条

        // 1. 先按 id 排序，避免死锁
        usort($allCustomerMainData, function($a, $b) {
            return $a['id'] <=> $b['id'];
        });

        // 2. 分批插入客户主体数据（带死锁重试）
        if (!empty($allCustomerMainData)) {
            $chunks = array_chunk($allCustomerMainData, $chunkSize);
            foreach ($chunks as $index => $chunk) {
                $retries = 3;
                $attempt = 0;

                while ($attempt < $retries) {
                    try {
                        DB::transaction(function () use ($chunk, $index) {
                            CustomerModel::upsert($chunk, ['id', 'site_id']);
                              });
                        break; // 成功则跳出重试循环

                    } catch (\Illuminate\Database\QueryException $e) {
                        $attempt++;
                        // 检查是否是死锁错误（错误码 1213）
                        if ($e->getCode() == 40001 || strpos($e->getMessage(), '1213') !== false) {
                            if ($attempt < $retries) {
                                Log::warning("死锁检测到，重试 {$attempt}/{$retries}，批次 " . ($index + 1));
                                usleep(rand(50000, 200000)); // 随机延迟 50-200ms
                            } else {
                                Log::error("死锁重试失败，批次 " . ($index + 1), ['error' => $e->getMessage()]);
                                throw $e;
                            }
                        } else {
                            throw $e; // 其他错误直接抛出
                        }
                    }
                }

                // 每批之间稍微延迟，减少锁竞争
                if ($index < count($chunks) - 1) {
                    usleep(10000); // 10ms
                }
            }
        }

        // 3. 处理关联数据（独立事务）
        DB::transaction(function () use (
            $allBillingData, $allShippingData,
            $allSocialShareData, $allWishlistData, $allExternalAccountData, $siteId
        ) {

            // . 批量插入账单地址数据
            if (!empty($allBillingData)) {
                $this->billingService->syncBilling($allBillingData);
            }

            // . 批量插入收货地址数据
            if (!empty($allShippingData)) {
                $this->shippingService->syncShipping($allShippingData);
            }

            // . 批量插入社交分享数据
            if (!empty($allSocialShareData)) {
                $this->socialShareService->syncSocialShares($allSocialShareData);
            }

            // . 批量插入心愿单数据
            if (!empty($allWishlistData)) {
                $this->wishlistService->syncWishlists($allWishlistData);
            }

            // . 批量插入第三方账户数据
            if (!empty($allExternalAccountData)) {
                $this->externalAccountService->syncExternalAccounts($allExternalAccountData);
            }
        });

        }





         /**
     * 订单列表（
     * @param array $data ['page', 'limit', 'username', 'status', 'email']
     * @return mixed
     */
    public function getList(array $data)
    {
        $page = $data['page'] ?? 1;
        $limit = $data['limit'] ?? 10;
        $whereBuilder = $this->customerModel->parseWhere($data, true);
        $orderBuilder = $this->customerModel->parseOrder($data, true);
        $searchKeyword = $data['search'] ?? false;
        
        // 获取用户有权限的站点ID列表
        $userSiteIds = $this->siteService->getUserSiteIds();
       
        // 构建查询
        $query = $this->customerModel
            ->with(['site','billing','shipping','wishlist','orders'])
            ->withCount(['orders as order_count'])
            ->withSum(['orders as total_spent'], 'total')
            ->whereIn('site_id', $userSiteIds) // 限制查询用户有权限的站点
            ->when($searchKeyword, fn($q) => $q->whereMultiLike($searchKeyword))
            ->tap($whereBuilder ?: fn() => null)
            ->tap($orderBuilder);



        // 执行查询
        $result = $query->paginate($limit, ['*'], 'page', $page);
        return $result;
    }


    /**
     * 根据数据库字段获取需要的API字段
     *
     * @return array
     */
    private static function getFields(): array
    {
        return [
            'id',
            'date_created',
            'date_created_gmt',
            'date_modified',
            'date_modified_gmt',
            'email',
            'first_name',
            'last_name',
            'role',
            'username',
            'billing',
            'shipping',
            'is_paying_customer',
            'avatar_url',
            'meta_data'
        ];
    }

    /**
     *
     * @param array &$customerMainData 客户主数据（引用传递）
     * @param array &$allSocialShareData 社交分享数据数组（引用传递）
     * @param array &$allWishlistData 心愿单数据数组（引用传递）
     * @param array &$allExternalAccountData 第三方账户数据数组（引用传递）
     * @param int $customerId 客户ID
     * @param array $metaData 元数据数组
     */
    protected function processAllMetaData(
        array &$customerMainData,
        array &$allSocialShareData,
        array &$allWishlistData,
        array &$allExternalAccountData,
        int $customerId,
        array $metaData
    ): void
    {
        // 只为数据库中实际存在的字段设置默认值，没有提取到就为空
        $customerMainData['source_type'] = 'unknown';
        $customerMainData['referrer_id'] = null;
        $customerMainData['referral_code'] = null;
        $customerMainData['referral_origin'] = null;
        $customerMainData['register_ip'] = null;
        $customerMainData['last_active_time'] = null;
        $customerMainData['points_balance'] = 0;
        $customerMainData['account_level'] = '';
        $customerMainData['is_guest'] = 0;
        $customerMainData['preferred_shipping_method'] = '';

        $socialPlatforms = ['facebook', 'twitter', 'pinterest', 'linkedin', 'whatsapp', 'mewe'];
        // 一次遍历处理所有元数据
        foreach ($metaData as $meta) {
            $key = $meta['key'] ?? '';
            $value = $meta['value'] ?? '';

            // 1. 处理客户主表字段
            switch ($key) {
                case 'guest':
                    $customerMainData['is_guest'] = ($value === 'yes') ? 1 : 0;
                    if ($value === 'yes') {
                        $customerMainData['source_type'] = 'guest_checkout';
                    }
                    break;

                case 'default_password_nag':
                    if ($value === '1') {
                        $customerMainData['source_type'] = 'admin_created';
                    }
                    break;
                case 'pys_complete_registration':
                    if ($value === '1') {
                        $customerMainData['source_type'] = 'self_registration';
                    }
                    break;

                case 'lws_woorewards_sponsored_by':
                    $customerMainData['referrer_id'] = (int)$value;
                    $customerMainData['source_type'] = 'referral';
                    break;

                case 'lws_referralcode_code':
                    $customerMainData['referral_code'] = $value;
                    break;

                case 'lws_woorewards_sponsored_origin':
                    $customerMainData['referral_origin'] = $value;
                    break;

                case 'wc_last_active':
                    $customerMainData['last_active_time'] = (int)$value;
                    break;

                // case 'wc_order_count_wp':
                //     $customerMainData['order_count'] = (int)$value;
                //     break;

                case 'lws_wre_points_points':
                    $customerMainData['points_balance'] = (int)$value;
                    break;

                case 'lws_wre_points_account_level':
                    $customerMainData['account_level'] = $value;
                    break;


                case 'shipping_method':
                    if (is_array($value)) {
                        $customerMainData['preferred_shipping_method'] = implode(',', $value);
                    } else {
                        $customerMainData['preferred_shipping_method'] = $value;
                    }
                    break;
            }

            // 2. 处理社交分享数据
            foreach ($socialPlatforms as $platform) {
                if (strpos($key, "lws_woorewards_social_share_token_{$platform}") !== false) {
                    $allSocialShareData[] = [
                        'customer_id' => $customerId,
                        'site_id' => $customerMainData['site_id'], // 添加 site_id 字段
                        'platform' => $platform,
                        'share_token' => $value,
                        'share_count' => 0,
                        'last_share_date' => null,
                    ];
                }
            }

            // 3. 处理心愿单数据
            if ($key === 'nm_wishlist_ids' && is_array($value)) {
                    foreach ($value as $productId) {
                        $allWishlistData[] = [
                            'customer_id' => $customerId,
                            'site_id' => $customerMainData['site_id'], // 添加 site_id 字段
                            'product_id' => (int)$productId,
                        ];
                    }
            }

            // 4. 处理第三方账户数据
            if ($key === 'mwb_salesforce_Account_id') {
                $allExternalAccountData[] = [
                    'customer_id' => $customerId,
                    'site_id' => $customerMainData['site_id'], // 添加 site_id 字段
                    'platform' => 'salesforce',
                    'external_id' => $value,
                    'account_data' => null,
                    'sync_status' => 1,
                    'last_sync_time' => now(),
                ];
            }

            if ($key === 'omnisend_cartID') {
                $allExternalAccountData[] = [
                    'customer_id' => $customerId,
                    'site_id' => $customerMainData['site_id'], // 添加 site_id 字段
                    'platform' => 'omnisend',
                    'external_id' => $value,
                    'account_data' => null,
                    'sync_status' => 1,
                    'last_sync_time' => now(),
                ];
            }

            if (strpos($key, 'airwallex_customer_id_') === 0) {
                $allExternalAccountData[] = [
                    'customer_id' => $customerId,
                    'site_id' => $customerMainData['site_id'], // 添加 site_id 字段
                    'platform' => 'airwallex',
                    'external_id' => $value,
                    'account_data' => json_encode(['key' => $key]),
                    'sync_status' => 1,
                    'last_sync_time' => now(),
                ];
            }
        }
    }


    public function CustomerInfo(int $customerId, array $data = []): array
    {
        // 获取用户有权限的站点ID列表（如果没有权限会自动抛出403错误）
        $userSiteIds = $this->siteService->getUserSiteIds();
        // 解析参数
        $startDate = $data['start_date'] ?? null;
        $endDate = $data['end_date'] ?? null;
        $groupBy = $data['group_by'] ?? 'day'; // day, week, month, year
        $hasDateRange = !empty($startDate) && !empty($endDate);
        // 验证 group_by 参数
        $allowedGroupBy = ['day', 'week', 'month', 'year'];
        if (!in_array($groupBy, $allowedGroupBy)) {
            $groupBy = 'day'; // 默认值
        }

        // 1. 查询客户及所有订单（不过滤状态）
        $customer = $this->customerModel
            ->with([

                'allOrders' => function ($query) use ($startDate, $endDate, $hasDateRange) {
                if ($hasDateRange) {
                    $start = Carbon::parse($startDate)->startOfDay();
                    $end = Carbon::parse($endDate)->endOfDay();
                    $query->whereBetween('date_created', [$start, $end]);
                }
            },'site','billing','shipping','wishlist','socialShares','externalAccounts'

            ])
            ->whereIn('site_id', $userSiteIds) // 限制查询用户有权限的站点
            ->findOrFail($customerId);

        // 提取订单集合
        $orders = Collection::make($customer->allOrders);

        // 2. 订单状态占比统计
        $statusStats = $orders->groupBy('status')
            ->map(function ($statusOrders, $status) use ($orders) {
                $count = $statusOrders->count();
                $revenue = $this->calculateOrdersRevenue($statusOrders);
                return [
                    'status' => $status,
                    'count' => $count,
                    'revenue' => round($revenue, 2,1),
                    'percentage' => round(($count / $orders->count()) * 100, 1,1),
                ];
            })
            ->values()
            ->all();

        // 3. 商品统计（饼图数据）
        $productStats = $orders->flatMap->products
            ->groupBy('product_name')
            ->map(fn($products) => [
                'count' => $products->count(),
                'quantity' => $products->sum('quantity'),
                'revenue' => $products->sum('total'),
            ])
            ->all();

        // 商品收入占比饼图
        $pieChartData = array_map(
            fn($name, $stats) => ['name' => $name, 'value' => $stats['revenue']],
            array_keys($productStats),
            $productStats
        );

        // 商品销量占比饼图
        $productQuantityPie = array_map(
            fn($name, $stats) => ['name' => $name, 'value' => $stats['quantity']],
            array_keys($productStats),
            $productStats
        );

        // 4. 趋势图数据（生成完整时间序列，无数据的时间点设为0）
        $trendData = [];
        if ($hasDateRange) {
            // 先按实际订单数据分组
            $groupedOrders = $orders->groupBy(function ($order) use ($groupBy) {
                $orderDate = Carbon::parse($order->date_created);

                switch ($groupBy) {
                    case 'year':
                        return $orderDate->format('Y');
                    case 'month':
                        return $orderDate->format('Y-m');
                    case 'week':
                        return $orderDate->startOfWeek()->format('Y-m-d');
                    case 'day':
                    default:
                        return $orderDate->format('Y-m-d');
                }
            });

            // 生成完整的时间序列
            $periods = $this->generatePeriods($startDate, $endDate, $groupBy);

            $trendData = $periods->map(function ($period) use ($groupedOrders, $groupBy) {
                $periodKey = $this->getPeriodKey($period, $groupBy);
                $periodOrders = $groupedOrders->get($periodKey, collect());

                return [
                    'date' => $periodKey,
                    'revenue' => $periodOrders->isNotEmpty() ? $this->calculateOrdersRevenue($periodOrders) : 0,
                    'quantity' => $periodOrders->isNotEmpty() ? $periodOrders->flatMap->products->sum('quantity') : 0,
                    'order_count' => $periodOrders->count(),
                    'status_breakdown' => $periodOrders->isNotEmpty() ?
                        $periodOrders->groupBy('status')->map(fn($statusOrders) => $statusOrders->count())->all() :
                        [],
                ];
            })->all();
        } else {
            // 没有时间范围，根据 group_by 参数统计所有历史数据（只返回实际数据）
            $groupedOrders = $orders->groupBy(function ($order) use ($groupBy) {
                $orderDate = Carbon::parse($order->date_created);

                switch ($groupBy) {
                    case 'year':
                        return $orderDate->format('Y');
                    case 'month':
                        return $orderDate->format('Y-m');
                    case 'week':
                        return $orderDate->startOfWeek()->format('Y-m-d');
                    case 'day':
                    default:
                        return $orderDate->format('Y-m-d');
                }
            });

            $trendData = $groupedOrders->map(function ($periodOrders, $periodKey) {
                return [
                    'date' => (string) $periodKey,
                    'revenue' => round($this->calculateOrdersRevenue($periodOrders), 2,1),
                    'quantity' => $periodOrders->flatMap->products->sum('quantity'),
                    'order_count' => $periodOrders->count(),
                    'status_breakdown' => $periodOrders->groupBy('status')
                        ->map(fn($statusOrders) => $statusOrders->count())
                        ->all(),
                ];
            })->sortKeys()->values()->all();
        }

        // 5. 汇总统计
        $products = $orders->flatMap->products;
        $summary = [
            'total_orders' => $orders->count(),
            'total_revenue' => round($this->calculateOrdersRevenue($orders), 2,1),
            'total_quantity' => $products->sum('quantity'),
            'product_count' => count($productStats),
            'avg_order_value' => $orders->count() > 0 ? round($this->calculateOrdersRevenue($orders) / $orders->count(), 2,1) : 0,
        ];


        // 整合返回
        return array_merge($customer->toArray(), [
            // 饼状图数据
            'product_revenue_pie' => $pieChartData,        // 商品收入占比饼图
            'product_quantity_pie' => $productQuantityPie, // 商品销量占比饼图
            'status_pie' => $statusStats,                  // 订单状态占比饼图

            // 堆叠折线图数据
            'trend_chart' => $trendData,                   // 时间趋势堆叠图

            // 汇总数据
            'summary' => $summary,
            'period_info' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'group_by' => $groupBy,
                'has_date_range' => $hasDateRange,
            ],
        ]);
    }

    /**
     * 根据时间段和分组方式生成期间键
     *
     * @param array $period 时间段信息
     * @param string $groupBy 分组方式
     * @return string
     */
    private function getPeriodKey(array $period, string $groupBy): string
    {
        $startDate = Carbon::parse($period['start']);

        switch ($groupBy) {
            case 'year':
                return $startDate->format('Y');
            case 'month':
                return $startDate->format('Y-m');
            case 'week':
                return $startDate->startOfWeek()->format('Y-m-d');
            case 'day':
            default:
                return $startDate->format('Y-m-d');
        }
    }

    /**
     * 插入访客客户记录
     *
     * @param int $siteId 站点ID
     * @return void
     */
    protected function insertGuestCustomer(int $siteId): void
    {
        try {
            // 先检查是否已存在访客记录
            $existingGuest = CustomerModel::where('id', 0)
                ->where('site_id', $siteId)
                ->first();

            if ($existingGuest) {
                Log::info('访客客户记录已存在，跳过插入', [
                    'site_id' => $siteId,
                    'customer_id' => 0
                ]);
                return;
            }

            // 创建访客客户数据
            $guestCustomer = [
                'id' => 0, // 固定ID为0
                'site_id' => $siteId,
                'email' => "guest_{$siteId}@example.com", // 每个网站不同的邮箱
                'first_name' => '访客',
                'last_name' => '客户',
                'username' => "guest_user_{$siteId}",
                'role' => 'customer',
                'is_paying_customer' => 0,
                'avatar_url' => '',
                'source_type' => 'guest_checkout',
                'referrer_id' => null,
                'referral_code' => null,
                'referral_origin' => null,
                'register_ip' => null,
                'last_active_time' => null,
                'points_balance' => 0,
                'account_level' => '',
                'is_guest' => 1,
                'preferred_shipping_method' => '',
                'date_created' => now()->toDateTimeString(),
                'date_created_gmt' => now()->toDateTimeString(),
                'date_modified' => now()->toDateTimeString(),
                'date_modified_gmt' => now()->toDateTimeString(),
            ];

            // 使用insert直接插入
            $result = DB::table('wc_customers')->insert($guestCustomer);

            Log::info('访客客户记录插入结果', [
                'site_id' => $siteId,
                'customer_id' => 0,
                'email' => $guestCustomer['email'],
                'result' => $result
            ]);

        } catch (\Exception $e) {
            Log::error('处理访客客户记录失败', [
                'site_id' => $siteId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            // 不抛出异常，避免影响主要同步流程
        }
    }

}
