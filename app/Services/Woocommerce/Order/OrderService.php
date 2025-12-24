<?php

declare(strict_types=1);

namespace App\Services\Woocommerce\Order;

use App\Models\Woocommerce\Orders\OrderModel;
use App\Models\Woocommerce\Site\SyncLogModel;
use App\Services\Woocommerce\Site\SiteService;
use App\Services\Woocommerce\WooApiService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Collection;

/**
 * WooCommerce订单服务类
 * 基于最佳实践文档的标准化实现
 */
class OrderService
{
    public function __construct(
        protected OrderBillingService $billingService,
        protected OrderShippingService $shippingService,
        protected OrderProductService $productService,
        protected OrderTaxLineService $taxLineService,
        protected OrderShippingLineService $shippingLineService,
        protected OrderFeeLineService $feeLineService,
        protected OrderCouponLineService $couponLineService,
        protected OrderRefundService $refundService,
        protected SiteService $siteService,
        protected WooApiService $wooApiService,
        protected OrderModel $orderModel,
        protected SyncLogModel $syncLogModel,
    ) {}

/**
 * 获取订单数据并同步（支持外部传入分页参数，自动触发下一页循环）
 *
 * @param int $siteId 站点ID
 * @param array $params 查询参数（支持传入page、per_page等分页参数）
 * @return array 返回同步的订单数量，格式：['count' => 订单数量]
 */
public function Orders(int $siteId, array $params = [])
{

    set_time_limit(0);

    try {
        $currentPage = $params['page'] ?? 1;
        $totalCount = $params['_total_count'] ?? 0; // 累计计数器

        //  确保字段筛选参数（外部传入的params可能不含_fields，补充默认值）
        $params['_fields'] = self::getFields();

        // 调用API获取当前页数据
        $orderData = $this->wooApiService->get('orders', $siteId, $params);
// return $orderData;
        $dataCount = count($orderData);

        // 若当前页有数据，先存储；否则终止循环
        if ($dataCount > 0) {
            $this->buildOrderData($orderData, $siteId); // 存储当前页数据
            $totalCount += $dataCount; // 累加计数
            // 准备下一页参数，递归调用自身（继续同步下一页）
            $nextPageParams = $params;
            $nextPageParams['page'] = $currentPage + 1; // 页码+1
            $nextPageParams['_total_count'] = $totalCount; // 传递累计数量
            return $this->Orders($siteId, $nextPageParams); // 递归触发下一页
        } else {
            // 无数据时，说明所有页同步完成，返回总数量

            // 记录同步日志（整个同步任务完成后只记录一条）
            $this->syncLogModel->insert([
                'site_id' => $siteId,
                'sync_type' => 'order',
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
        Log::error('订单分页同步失败', [
            'site_id' => $siteId,
            'current_page' => $params['page'] ?? 1,
            'error' => $e->getMessage()
        ]);
        throw $e; // 抛出异常，由外部处理（如重试）
    }
}


    /**
     * 构建并批量处理订单数据
     *
     * @param array $orderData API返回的数据
     * @param int $siteId 站点ID
     */
    protected function buildOrderData(array $orderData, int $siteId): void
    {
        if (empty($orderData)) {
            return;
        }

        $startTime = microtime(true);

        // 批量数据收集数组
        $allOrderMainData = [];
        $allBillingData = [];
        $allShippingData = [];
        $allProductData = [];
        $allTaxLineData = [];
        $allShippingLineData = [];
        $allFeeLineData = [];
        $allCouponLineData = [];
        $allRefundData = [];

        // 遍历数据，收集批量处理数组
        foreach ($orderData as $order) {
            $orderId = $order['id'];

            //  处理主体数据
            $orderMainData = $order;
            $orderMainData['site_id'] = $siteId;

            //  处理元数据映射
            $this->processAllMetaData(
                $orderMainData,
                $orderId,
                $order['meta_data'] ?? []
            );

            // 如果 customer_id 为 0，尝试通过账单信息匹配客户ID
            // 如果匹配不到，会自动创建新客户
            if (($orderMainData['customer_id'] ?? 0) == 0 && !empty($order['billing']['email'])) {
                $customerId = $this->matchCustomerByBillingData($order['billing'], $siteId);
                $orderMainData['customer_id'] = $customerId;
            }

            //  处理地址数据
            $this->processBillingData($order, $allBillingData, $orderId, $siteId);
            $this->processShippingData($order, $allShippingData, $orderId, $siteId);
            //  处理商品数据
            $this->processProductData($order, $allProductData, $orderId, $siteId);
            //  处理税收、运费、费用、优惠券数据
            $this->processTaxLineData($order, $allTaxLineData, $orderId, $siteId);
            $this->processShippingLineData($order, $allShippingLineData, $orderId, $siteId);
            $this->processFeeLineData($order, $allFeeLineData, $orderId, $siteId);
            $this->processCouponLineData($order, $allCouponLineData, $orderId, $siteId);

            //  处理退款数据
            $this->processRefundData($order, $allRefundData, $orderId, $siteId);

            //  清理不属于主表的字段
            unset(
                $orderMainData['billing'],
                $orderMainData['shipping'],
                $orderMainData['line_items'],
                $orderMainData['tax_lines'],
                $orderMainData['shipping_lines'],
                $orderMainData['fee_lines'],
                $orderMainData['coupon_lines'],
                $orderMainData['refunds'],
                $orderMainData['meta_data']
            );

            //  收集到批量数组
            $allOrderMainData[] = $orderMainData;
        }

        // 批量数据库操作（事务保护）
        DB::transaction(function () use (
            $allOrderMainData,
            $allBillingData,
            $allShippingData,
            $allProductData,
            $allTaxLineData,
            $allShippingLineData,
            $allFeeLineData,
            $allCouponLineData,
            $allRefundData,
            $siteId
        ) {
            // 主表数据批量upsert（使用 id + site_id 作为唯一键，带死锁重试）
            if (!empty($allOrderMainData)) {
                // 按 id 排序避免死锁
                usort($allOrderMainData, function($a, $b) {
                    return $a['id'] <=> $b['id'];
                });
                // 分批处理
                $chunks = array_chunk($allOrderMainData, 100);
                foreach ($chunks as $index => $chunk) {
                    $retries = 3;
                    $attempt = 0;

                    while ($attempt < $retries) {
                        try {
                            $this->orderModel->upsert($chunk, ['id', 'site_id']);
                                break;
                        } catch (\Illuminate\Database\QueryException $e) {
                            $attempt++;
                            if ($e->getCode() == 40001 || strpos($e->getMessage(), '1213') !== false) {
                                if ($attempt < $retries) {
                                    Log::warning("订单死锁检测，重试 {$attempt}/{$retries}");
                                    usleep(rand(50000, 200000));
                                } else {
                                    Log::error("订单死锁重试失败", ['error' => $e->getMessage()]);
                                    throw $e;
                                }
                            } else {
                                throw $e;
                            }
                        }
                    }

                    if ($index < count($chunks) - 1) {
                        usleep(10000);
                    }
                }
            }
            // 子服务批量处理
            $this->billingService->syncBilling($allBillingData);
            $this->shippingService->syncShipping($allShippingData);
            $this->productService->syncProducts($allProductData);
            $this->taxLineService->syncTaxLines($allTaxLineData);
            $this->shippingLineService->syncShippingLines($allShippingLineData);
            $this->feeLineService->syncFeeLines($allFeeLineData);
            $this->couponLineService->syncCouponLines($allCouponLineData);
            $this->refundService->syncRefunds($allRefundData);
        });

      }

    /**
     * 统一处理所有元数据到各个数据数组
     *
     * @param array &$orderMainData 主数据引用
     * @param int $orderId 主数据ID
     * @param array $metaData 元数据数组
     */
    protected function processAllMetaData(
        array &$orderMainData,
        int $orderId,
        array $metaData
    ): void {
        // 设置默认值
        $orderMainData['currency_symbol'] = '';
        $orderMainData['source_type'] = '';
        $orderMainData['utm_source'] = '';
        $orderMainData['utm_medium'] = '';
        $orderMainData['utm_campaign'] = '';
        $orderMainData['utm_content'] = '';
        $orderMainData['utm_term'] = '';
        $orderMainData['device_type'] = '';
        $orderMainData['referrer_url'] = '';
        $orderMainData['session_entry'] = '';
        $orderMainData['session_pages'] = 0;

        // 一次遍历处理所有元数据
        foreach ($metaData as $meta) {
            $key = $meta['key'] ?? '';
            $value = $meta['value'] ?? '';

            // 处理主表字段
            switch ($key) {
                case '_order_currency_symbol':
                    $orderMainData['currency_symbol'] = $value;
                    break;
                // === 订单来源字段 ===
                case '_wc_order_attribution_source_type':
                    $orderMainData['source_type'] = $value;
                    break;

                case '_wc_order_attribution_utm_source':
                    $orderMainData['utm_source'] = $value;
                    break;

                case '_wc_order_attribution_utm_medium':
                    $orderMainData['utm_medium'] = $value;
                    break;

                case '_wc_order_attribution_utm_campaign':
                    $orderMainData['utm_campaign'] = $value;
                    break;

                case '_wc_order_attribution_utm_content':
                    $orderMainData['utm_content'] = $value;
                    break;

                case '_wc_order_attribution_utm_term':
                    $orderMainData['utm_term'] = $value;
                    break;

                case '_wc_order_attribution_device_type':
                    $orderMainData['device_type'] = $value;
                    break;

                case '_wc_order_attribution_referrer':
                    $orderMainData['referrer_url'] = $value;
                    break;

                case '_wc_order_attribution_session_entry':
                    $orderMainData['session_entry'] = $value;
                    break;

                case '_wc_order_attribution_session_pages':
                    $orderMainData['session_pages'] = (int)$value;
                    break;
            }
        }
    }

    /**
     * 处理账单地址数据
     */
    protected function processBillingData(array $order, array &$allBillingData, int $orderId, int $siteId): void
    {
        if (!empty($order['billing'])) {
            $billingData = $order['billing'];
            $billingData['order_id'] = $orderId;
            $billingData['site_id'] = $siteId; // 添加 site_id 字段
            $allBillingData[] = $billingData;
        }
    }

    /**
     * 处理收货地址数据
     */
    protected function processShippingData(array $order, array &$allShippingData, int $orderId, int $siteId): void
    {
        if (!empty($order['shipping'])) {
            $shippingData = $order['shipping'];
            $shippingData['order_id'] = $orderId;
            $shippingData['site_id'] = $siteId; // 添加 site_id 字段
            $allShippingData[] = $shippingData;
        }
    }

    /**
     * 处理商品数据
     */
    protected function processProductData(array $order, array &$allProductData, int $orderId, int $siteId): void
    {
        if (!empty($order['line_items'])) {
            foreach ($order['line_items'] as $item) {
                $productData = $item;
                $productData['order_id'] = $orderId;
                $productData['site_id'] = $siteId; // 添加 site_id 字段
                $allProductData[] = $productData;
            }
        }
    }

    /**
     * 处理税收行数据
     */
    protected function processTaxLineData(array $order, array &$allTaxLineData, int $orderId, int $siteId): void
    {
        if (!empty($order['tax_lines'])) {
            foreach ($order['tax_lines'] as $taxLine) {
                $taxData = [
                    'order_id' => $orderId,
                    'site_id' => $siteId, // 添加 site_id 字段
                    'wc_tax_line_id' => $taxLine['id'],
                    'rate_code' => $taxLine['rate_code'] ?? '',
                    'rate_id' => $taxLine['rate_id'] ?? 0,
                    'label' => $taxLine['label'] ?? '',
                    'compound' => $taxLine['compound'] ?? false,
                    'tax_total' => $taxLine['tax_total'] ?? '0.00',
                    'shipping_tax_total' => $taxLine['shipping_tax_total'] ?? '0.00',
                ];
                $allTaxLineData[] = $taxData;
            }
        }
    }

    /**
     * 处理运费行数据
     */
    protected function processShippingLineData(array $order, array &$allShippingLineData, int $orderId, int $siteId): void
    {
        if (!empty($order['shipping_lines'])) {
            foreach ($order['shipping_lines'] as $shippingLine) {
                $shippingData = [
                    'order_id' => $orderId,
                    'site_id' => $siteId, // 添加 site_id 字段
                    'wc_shipping_line_id' => $shippingLine['id'],
                    'method_title' => $shippingLine['method_title'] ?? '',
                    'method_id' => $shippingLine['method_id'] ?? '',
                    'instance_id' => $shippingLine['instance_id'] ?? '',
                    'total' => $shippingLine['total'] ?? '0.00',
                    'total_tax' => $shippingLine['total_tax'] ?? '0.00',
                    'taxes' => json_encode($shippingLine['taxes'] ?? []),
                    'tax_status' => $shippingLine['tax_status'] ?? 'taxable',
                ];
                $allShippingLineData[] = $shippingData;
            }
        }
    }

    /**
     * 处理费用行数据
     */
    protected function processFeeLineData(array $order, array &$allFeeLineData, int $orderId, int $siteId): void
    {
        if (!empty($order['fee_lines'])) {
            foreach ($order['fee_lines'] as $feeLine) {
                $feeData = [
                    'order_id' => $orderId,
                    'site_id' => $siteId, // 添加 site_id 字段
                    'wc_fee_line_id' => $feeLine['id'],
                    'name' => $feeLine['name'] ?? '',
                    'tax_class' => $feeLine['tax_class'] ?? '',
                    'tax_status' => $feeLine['tax_status'] ?? 'taxable',
                    'total' => $feeLine['total'] ?? '0.00',
                    'total_tax' => $feeLine['total_tax'] ?? '0.00',
                    'taxes' => json_encode($feeLine['taxes'] ?? []),
                ];
                $allFeeLineData[] = $feeData;
            }
        }
    }

    /**
     * 处理优惠券行数据
     */
    protected function processCouponLineData(array $order, array &$allCouponLineData, int $orderId, int $siteId): void
    {
        if (!empty($order['coupon_lines'])) {
            foreach ($order['coupon_lines'] as $couponLine) {
                $couponData = [
                    'order_id' => $orderId,
                    'site_id' => $siteId, // 添加 site_id 字段
                    'wc_coupon_line_id' => $couponLine['id'],
                    'code' => $couponLine['code'] ?? '',
                    'discount' => $couponLine['discount'] ?? '0.00',
                    'discount_tax' => $couponLine['discount_tax'] ?? '0.00',
                ];
                $allCouponLineData[] = $couponData;
            }
        }
    }

    /**
     * 处理退款数据
     */
    protected function processRefundData(array $order, array &$allRefundData, int $orderId, int $siteId): void
    {
        if (!empty($order['refunds'])) {
            foreach ($order['refunds'] as $refund) {
                $refundData = [
                    'order_id' => $orderId,
                    'site_id' => $siteId, // 添加 site_id 字段
                    'wc_refund_id' => $refund['id'],
                    'date_created' => $refund['date_created'] ?? null,
                    'date_created_gmt' => $refund['date_created_gmt'] ?? null,
                    'amount' => $refund['amount'] ?? '0.00',
                    'reason' => $refund['reason'] ?? '',
                    'refunded_by' => $refund['refunded_by'] ?? 0,
                ];
                $allRefundData[] = $refundData;
            }
        }
    }








  /**
     * 获取需要从API获取的字段列表
     *
     * @return string|string[]
     */
    private static function getFields()
    {
        return  [
            // 核心必需字段
            'id', 'parent_id', 'status', 'currency', 'version',
            'date_created', 'date_modified', 'date_completed', 'date_paid',
            'date_created_gmt', 'date_modified_gmt', 'date_completed_gmt', 'date_paid_gmt',

            // 价格相关字段
            'prices_include_tax', 'discount_total', 'discount_tax',
            'shipping_total', 'shipping_tax', 'cart_tax', 'total', 'total_tax',

            // 客户相关字段
            'customer_id', 'customer_ip_address', 'customer_user_agent', 'customer_note',

            // 订单相关字段
            'order_key', 'payment_method', 'payment_method_title', 'transaction_id',
            'created_via', 'cart_hash', 'number', 'payment_url',
            'is_editable', 'needs_payment', 'needs_processing',
            'currency_symbol',

            // 地址信息
            'billing', 'shipping',

            // 商品行项目
            'line_items',

            // 税收、运费、费用、优惠券
            'tax_lines', 'shipping_lines', 'fee_lines', 'coupon_lines',

            // 退款信息
            'refunds',

             // 元数据
             'meta_data',
         ];
    }

    /**
     * 订单列表（
     * @param array $data ['page', 'limit', 'username', 'status', 'email']
     * @return mixed
     */
    public function getList( array $data)
    {
        $page = $data['page'] ?? 1;
        $limit = $data['limit'] ?? 10;
        $userSiteIds = $this->siteService->getUserSiteIds();
        $whereBuilder = $this->orderModel->parseWhere($data, true);
        $orderBuilder = $this->orderModel->parseOrder($data, true);
        $searchKeyword = $data['search'] ?? false;

        $query = $this->orderModel
            ->with(['site', 'billing', 'products', 'couponLines'])
            ->where(function($query) use ($userSiteIds) {
                // 通过客户关联限制站点权限
                $query->whereHas('customer', function($q) use ($userSiteIds) {
                    $q->whereIn('site_id', $userSiteIds);
                });
            })
            ->when($searchKeyword, fn($q) => $q->whereMultiLike($searchKeyword))
            ->tap( $whereBuilder?:fn() => null)
            ->tap($orderBuilder);
        $result = $query->paginate($limit, ['*'], 'page', $page);

        return $result;
    }
    /**
     * 获取订单统计选项（用于前端下拉框）
     * @return array
     */
    public function statOptionsCountry()
    {
       // 直接查询订单账单表，获取去重的国家列表
       return \App\Models\Woocommerce\Orders\OrderBillingModel::distinct()
           ->whereNotNull('country')
           ->where('country', '!=', '')
           ->pluck('country')
           ->values()
           ->toArray();
    }

    // /**
    //  * 获取订单货币选项（用于前端下拉框）
    //  * @return array
    //  */
    // public function statOptionsCurrency()
    // {
    //     // 直接查询订单表，获取去重的货币列表
    //     return $this->orderModel->distinct()
    //         ->whereNotNull('currency')
    //         ->where('currency', '!=', '')
    //         ->pluck('currency')
    //         ->values()
    //         ->toArray();
    // }


    /**
     * 获取所有统计选项（带缓存）
     * @return array
     */
    public function statOptionsAll()
    {
        // 使用缓存，1小时过期
        // return Cache::remember('woocommerce_stat_options_all', 3600, function () {
            $orderModel = $this->orderModel->leftJoin('wc_order_billing', 'wc_orders.id', '=', 'wc_order_billing.order_id');
            $utmSource = $orderModel->distinct()->pluck('wc_orders.utm_source')->filter()->values()->toArray();
            return [
                'currency' => $orderModel->distinct()->pluck('wc_orders.currency')->filter()->values()->toArray(),
                'payment_method' => $orderModel->distinct()->pluck('wc_orders.payment_method')->filter()->values()->toArray(),
                'payment_method_title' => $orderModel->distinct()->pluck('wc_orders.payment_method_title')->filter()->values()->toArray(),
                'created_via' => $orderModel->distinct()->pluck('wc_orders.created_via')->filter()->values()->toArray(),
                'source_type' => $orderModel->distinct()->pluck('wc_orders.source_type')->filter()->values()->toArray(),
                'utm_source' => $orderModel->distinct()->pluck('wc_orders.utm_source')->filter()->values()->toArray(),
                'device_type' => $orderModel->distinct()->pluck('wc_orders.device_type')->filter()->values()->toArray(),
                'country' => $orderModel->distinct()->pluck('wc_order_billing.country')->filter()->values()->toArray(),
            ];
        // });
    }

    /**
     * 清除统计选项缓存
     * @return bool
     */
    public function clearStatOptionsCache()
    {
        return Cache::forget('woocommerce_stat_options_all');
    }

    /**
     * 订单详情
     * @param array $data ['id']
     * @return mixed
     */
    public function OrderFind(array $data)
    {
        try {
            $orderId = $data['id'] ??paramError('订单ID不能为空,请检查传入值');

            // 获取用户有权限的站点ID列表
            $userSiteIds = $this->siteService->getUserSiteIds();
            // 如果用户没有任何站点权限，抛出错误
            if (empty($userSiteIds)) {
                paramError('用户没有权限访问任何站点', 403);
            }

            // 查询订单详情，包含所有关联数据
            $result = $this->orderModel
                ->with([
                    'site',
                    'customer',
                    'billing',
                    'shipping',
                    'products',
                    'taxLines',
                    'shippingLines',
                    'feeLines',
                    'couponLines',
                    'refunds',
                    'parentOrder',
                    'childOrders'
                ])
                ->whereHas('customer', function($q) use ($userSiteIds) {
                    $q->whereIn('site_id', $userSiteIds);
                })
                ->find($orderId);

            if (!$result) {
                paramError('订单不存在或无权限访问');
            }

            return $result;

        } catch (\Exception $e) {
            Log::error('OrderService::OrderFind 异常', [
                'error' => $e->getMessage(),
                'input_data' => $data,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * 通过账单原始数据匹配或创建客户
     * 匹配逻辑：
     * 1. 优先使用邮箱匹配，如果有多个匹配结果，取 ID 最大的
     * 2. 如果邮箱未匹配到，尝试通过姓名匹配
     * 3. 如果仍未匹配到，使用账单数据创建新客户
     *
     * @param array $billingData 账单原始数据
     * @param int $siteId 站点ID
     * @return int 客户ID（匹配到的或新创建的）
     */
    protected function matchCustomerByBillingData(array $billingData, int $siteId): int
    {
        $email = $billingData['email'] ?? '';
        $firstName = $billingData['first_name'] ?? '';
        $lastName = $billingData['last_name'] ?? '';

        // 优先通过邮箱精确匹配
        if (!empty($email)) {
            $customerId = DB::table('wc_customers')
                ->where('site_id', $siteId)
                ->where('email', $email)
                ->orderBy('id', 'desc')
                ->value('id');

            if ($customerId) {
                return $customerId;
            }
        }

        // 如果邮箱未匹配到，尝试通过姓名匹配（备用逻辑）
        if (!empty($firstName) && !empty($lastName)) {
            $customerId = DB::table('wc_customers')
                ->where('site_id', $siteId)
                ->where('first_name', $firstName)
                ->where('last_name', $lastName)
                ->orderBy('id', 'desc')
                ->value('id');

            if ($customerId) {
                return $customerId;
            }
        }

        // 如果都未匹配到，创建新客户
        return $this->createCustomerFromBilling($billingData, $siteId);
    }

    /**
     * 从账单数据创建新客户
     *
     * @param array $billingData 账单原始数据
     * @param int $siteId 站点ID
     * @return int 新创建的客户ID
     */
    protected function createCustomerFromBilling(array $billingData, int $siteId): int
    {
        // 获取同一站点下最大的客户ID，+1 作为新客户ID
        $maxCustomerId = DB::table('wc_customers')
            ->where('site_id', $siteId)
            ->max('id') ?? 0;
        $newCustomerId = $maxCustomerId + 1;
        $customerData = [
            'id' => $newCustomerId,
            'site_id' => $siteId,
            'email' => $billingData['email'] ?? '',
            'first_name' => $billingData['first_name'] ?? '',
            'last_name' => $billingData['last_name'] ?? '',
            'username' => $billingData['email'] ?? '',
            'role' => 'customer',
            'is_paying_customer' => 0,
            'is_guest' => 1,
            'source_type' => 'order_auto_created',
            'date_created' => now()->toDateTimeString(),
            'date_modified' => now()->toDateTimeString(),
        ];

        DB::table('wc_customers')->insert($customerData);
        Log::info('从订单账单自动创建客户', [
            'site_id' => $siteId,
            'customer_id' => $newCustomerId,
            'email' => $customerData['email'],
            'name' => trim($customerData['first_name'] . ' ' . $customerData['last_name'])
        ]);

        return $newCustomerId;
    }

}
