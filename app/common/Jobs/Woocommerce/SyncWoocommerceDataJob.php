<?php

namespace App\common\Jobs\Woocommerce;

use App\Models\Woocommerce\Site\SiteModel;
use App\Models\Woocommerce\Site\SyncLogModel;
use App\Services\Woocommerce\Customer\CustomerService;
use App\Services\Woocommerce\Order\OrderService;
use App\Services\Woocommerce\Product\ProductService;
use Carbon\Carbon;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * WooCommerce 数据自动同步任务
 *
 * 同步顺序：商品 -> 客户 -> 订单
 * 每个类型同步完成后等待3分钟再执行下一个
 *
 * 使用方式：
 * - 手动触发：SyncWoocommerceDataJob::dispatch();
 * - 定时任务：在 routes/console.php 中配置
 */
class SyncWoocommerceDataJob // 移除 implements ShouldQueue，任务将同步执行
{
    use Dispatchable, SerializesModels;

    /**
     * 往前推的时间（天数）
     */
    protected const  LOOKBACK_DAYS = 15;

    /**
     * 任务超时时间（秒）
     */
    public $timeout = 14400; // 4小时

    /**
     * 任务最大尝试次数
     */
    public $tries = 1;

    /**
     * 是否强制全量同步
     */
    protected bool $force;

    /**
     * 创建任务实例
     *
     * @param bool $force 是否强制全量同步
     */
    public function __construct(bool $force = false)
    {
        $this->force = $force;
    }

    /**
     * 输出日志到单独的日志文件和命令行
     */
    protected function log(string $message, string $level = 'info')
    {
        // 输出到单独的同步日志文件：storage/logs/woocommerce-sync.log
        Log::channel('woocommerce_sync')->{$level}($message);

        // 同时输出到命令行(使用STDERR避免影响HTTP headers)
        if (php_sapi_name() === 'cli') {
            fwrite(STDERR, "[" . now()->format('Y-m-d H:i:s') . "] {$message}\n");
        }
    }

    /**
     * 执行任务
     */
    public function handle(
        ProductService $productService,
        CustomerService $customerService,
        OrderService $orderService,
        SyncLogModel $syncLogModel,
        SiteModel $siteModel
    ) {
        $this->log('=== WooCommerce 数据同步开始 ===');
        $startTime = now();

        try {
            // 自动获取所有启用的站点
            $sites = $siteModel->where('status', 1)->get();

            if ($sites->isEmpty()) {
                $this->log('没有找到需要同步的站点', 'warning');
                return;
            }

            $this->log("找到 {$sites->count()} 个站点需要同步");

            // 同步类型顺序：商品 -> 客户 -> 订单
            $syncTypes = ['product', 'customer', 'order'];

            // 遍历每个站点
            foreach ($sites as $index => $site) {
                $siteStartTime = now();
                $this->log("========================================");
                $this->log("开始同步站点 [{$site->id}]: {$site->site_name}");
                $this->log("========================================");

                // 同步三个类型：商品、客户、订单
                foreach ($syncTypes as $typeIndex => $type) {
                    $this->syncDataType(
                        $site->id,
                        $type,
                        $productService,
                        $customerService,
                        $orderService,
                        $syncLogModel
                    );

                    // 每个类型完成后暂停5分钟（最后一个类型除外）
                    if ($typeIndex < count($syncTypes) - 1) {
                        $this->log("  {$type} 同步完成，等待 5 分钟后继续下一个类型...");
                        sleep(300); // 5分钟 = 300秒
                    }
                }

                $siteDuration = now()->diffInSeconds($siteStartTime);
                $this->log("站点 [{$site->id}] 同步完成，耗时: {$siteDuration} 秒");

                // 每个站点完成后暂停10分钟（最后一个站点除外）
                if ($index < $sites->count() - 1) {
                    $this->log("  等待 10 分钟后同步下一个站点...");
                    sleep(600); // 10分钟 = 600秒
                }
            }

            $duration = now()->diffInSeconds($startTime);
            $this->log("========================================");
            $this->log("=== 所有站点同步完成，总耗时: {$duration} 秒 ===");
            $this->log("========================================");

        } catch (\Exception $e) {
            Log::error('WooCommerce自动同步失败', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }


    /**
     * 同步指定类型的数据
     */
    protected function syncDataType(
        int $siteId,
        string $type,
        ProductService $productService,
        CustomerService $customerService,
        OrderService $orderService,
        SyncLogModel $syncLogModel
    ) {
        $this->log("开始同步: {$type}");
        $startTime = now();

        try {
            // 商品始终全量同步,不设置时间参数
            if ($type === 'product') {
                $this->log("商品全量同步");
                $params = [];
            } else {
                // 客户和订单使用增量同步
                $lastSyncTime = $this->getLastSyncTime($siteId, $type, $syncLogModel);

                if ($lastSyncTime && !$this->force) {
                    $actualSyncTime = Carbon::parse($lastSyncTime)->subSecond()->toDateTimeString();
                    $this->log("增量同步起点时间: {$actualSyncTime}（从最后同步时间之后开始）");
                    $params = $this->buildSyncParams($lastSyncTime, $type);
                } else {
                    $this->log($this->force ? "强制全量同步" : "首次同步（往前推 " . self::LOOKBACK_DAYS . " 天）");
                    $params = [];
                }
            }

            // 执行同步
            $result = match($type) {
                'product' => $productService->Products($siteId, $params),
                'customer' => $customerService->Customers($siteId, $params),
                'order' => $orderService->Orders($siteId, $params),
                default => throw new \Exception("未知的同步类型: {$type}")
            };

            $count = $result['count'] ?? 0;
            $duration = now()->diffInSeconds($startTime);

            $this->log(" {$type} 同步完成: {$count} 条记录，耗时 {$duration} 秒");

        } catch (\Exception $e) {
            $this->log(" {$type} 同步失败: {$e->getMessage()}", 'error');

            // 记录失败日志
            $syncLogModel->insert([
                'site_id' => $siteId,
                'sync_type' => $type,
                'sync_action' => 'sync',
                'wc_resource_id' => 0,
                'local_resource_id' => 0,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'sync_data' => json_encode([
                    'error' => $e->getMessage(),
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            throw $e;
        }
    }

    /**
     * 获取最后同步时间
     *
     * @param int $siteId 站点ID
     * @param string $type 同步类型
     * @param SyncLogModel $syncLogModel
     * @return string|null 最后同步时间
     */
    protected function getLastSyncTime(int $siteId, string $type, SyncLogModel $syncLogModel): ?string
    {
        $lastSync = $syncLogModel
            ->where('site_id', $siteId)
            ->where('sync_type', $type)
            ->where('status', 'success')
            ->orderBy('created_at', 'desc')
            ->first();

        if ($lastSync) {
            // 返回最后同步时间，用于获取此时间之后的数据
            return $lastSync->created_at;
        }

        // 如果没有同步记录，往前推指定天数
        return now()->subDays(self::LOOKBACK_DAYS)->toDateTimeString();
    }

    /**
     * 构建同步参数（只获取最后同步时间之后的数据）
     *
     * @param string $lastSyncTime 最后同步时间
     * @param string $type 同步类型（customer/order）
     * @return array 同步参数
     */
    protected function buildSyncParams(string $lastSyncTime, string $type): array
    {
        // 减去1秒避免漏掉边界数据，并转换为UTC时间
        $afterDate = Carbon::parse($lastSyncTime)
            ->subSecond()  // 减1秒，确保不漏数据
            ->setTimezone('UTC')  // WooCommerce API 使用 UTC 时间
            ->toIso8601String();

        $params = [
            'after' => $afterDate,  // 只获取此时间之后的数据
            'per_page' => 100,      // 每页数量
        ];

        // 只有订单支持 orderby 和 order 参数
        // customers 和 products 端点不支持这些参数
        if ($type === 'order') {
            $params['orderby'] = 'date';
            $params['order'] = 'asc';
        }

        return $params;
    }

    /**
     * 任务失败处理
     */
    public function failed(\Throwable $exception)
    {
        Log::error('WooCommerce同步任务失败', [
            'force' => $this->force,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);
    }
}
