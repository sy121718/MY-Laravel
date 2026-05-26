<?php
declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Attachment\SysAttachmentModel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 附件表性能测试命令
 *
 * 用法: php artisan test:attachment-performance
 */
class TestAttachmentPerformance extends Command
{
    protected $signature = 'test:attachment-performance';
    protected $description = '测试附件表的查询性能（加载全部、条件查询、搜索、排序）';

    public function handle(): int
    {
        $total = SysAttachmentModel::count();
        $this->info("附件表总记录数: {$total}");
        $this->newLine();

        // 测试1：加载所有数据（分页）
        $this->testLoadAll($total);

        // 测试2：条件查询
        $this->testFilter();

        // 测试3：模糊搜索
        $this->testSearch();

        // 测试4：排序
        $this->testSort();

        // 测试5：组合查询
        $this->testCombinedQuery();

        $this->newLine();
        $this->info('✅ 性能测试完成！');

        return Command::SUCCESS;
    }

    /**
     * 测试1：加载所有数据（分页方式，限制前10000条）
     */
    private function testLoadAll(int $total): void
    {
        $this->warn('【测试1】加载所有数据（分页 50/页，限制前10000条）');
        $startTime = microtime(true);

        $page = 1;
        $perPage = 50;
        $allData = [];
        $count = 0;
        $maxRecords = min(10000, $total);  // 限制最多加载10000条

        $bar = $this->output->createProgressBar((int) ceil($maxRecords / $perPage));
        $bar->start();

        while ($count < $maxRecords) {
            $result = SysAttachmentModel::with(['category', 'creator', 'updater'])
                ->orderBy('id')
                ->paginate($perPage, ['*'], 'page', $page);

            $allData = array_merge($allData, $result->items());
            $count += count($result->items());

            $bar->advance();

            if (count($result->items()) < $perPage || $count >= $maxRecords) {
                break;
            }

            $page++;
        }

        $bar->finish();
        $this->newLine();

        $duration = round(microtime(true) - $startTime, 2);
        $this->info("✓ 加载 {$count} 条记录，耗时: {$duration} 秒");
        $this->info("  平均每页: " . round($duration / $page, 3) . " 秒");
        $this->info("  预估加载全部 {$total} 条需要: " . round(($duration / $count) * $total, 2) . " 秒");
        $this->newLine();
    }

    /**
     * 测试2：条件查询
     */
    private function testFilter(): void
    {
        $this->warn('【测试2】条件查询');

        $tests = [
            '按文件类型筛选 (image)' => ['file_type' => 'image'],
            '按存储类型筛选 (local)' => ['storage_type' => 'local'],
            '按状态筛选 (status=1)' => ['status' => 1],
            '按分类筛选 (category_id > 0)' => function ($q) {
                return $q->whereNotNull('category_id');
            },
            '按文件大小范围 (1MB-10MB)' => function ($q) {
                return $q->whereBetween('file_size', [1048576, 10485760]);
            },
        ];

        foreach ($tests as $name => $condition) {
            $startTime = microtime(true);

            if ($condition instanceof \Closure) {
                $query = SysAttachmentModel::where($condition);
            } else {
                $query = SysAttachmentModel::where($condition);
            }

            $count = $query->count();
            $duration = round(microtime(true) - $startTime, 4);

            $this->info("✓ {$name}");
            $this->info("  结果: {$count} 条，耗时: {$duration} 秒");
        }

        $this->newLine();
    }

    /**
     * 测试3：模糊搜索
     */
    private function testSearch(): void
    {
        $this->warn('【测试3】模糊搜索');

        $tests = [
            '单字段搜索 - file_name LIKE %test%' => function ($q) {
                return $q->where('file_name', 'like', '%test%');
            },
            '单字段搜索 - file_path LIKE %2026%' => function ($q) {
                return $q->where('file_path', 'like', '%2026%');
            },
            '多字段 OR 搜索 (whereAny)' => function ($q) {
                return $q->whereAny(['file_name', 'file_path', 'url'], 'like', '%file%');
            },
        ];

        foreach ($tests as $name => $condition) {
            $startTime = microtime(true);

            $query = SysAttachmentModel::where($condition);
            $count = $query->count();
            $duration = round(microtime(true) - $startTime, 4);

            $this->info("✓ {$name}");
            $this->info("  结果: {$count} 条，耗时: {$duration} 秒");
        }

        $this->newLine();
    }

    /**
     * 测试4：排序
     */
    private function testSort(): void
    {
        $this->warn('【测试4】排序查询');

        $tests = [
            '按 ID 正序' => ['id' => 'asc'],
            '按 ID 倒序' => ['id' => 'desc'],
            '按文件大小倒序' => ['file_size' => 'desc'],
            '按创建时间倒序' => ['create_time' => 'desc'],
            '按更新时间倒序' => ['update_time' => 'desc'],
        ];

        foreach ($tests as $name => $order) {
            $startTime = microtime(true);

            $results = SysAttachmentModel::orderBy(key($order), current($order))
                ->limit(100)
                ->get();

            $duration = round(microtime(true) - $startTime, 4);

            $this->info("✓ {$name}");
            $this->info("  获取 {$results->count()} 条，耗时: {$duration} 秒");
        }

        $this->newLine();
    }

    /**
     * 测试5：组合查询（模拟实际使用场景）
     */
    private function testCombinedQuery(): void
    {
        $this->warn('【测试5】组合查询（实际场景）');

        $tests = [
            '场景1：分页 + 筛选 + 排序' => function () {
                return SysAttachmentModel::where('file_type', 'image')
                    ->where('status', 1)
                    ->orderBy('id', 'desc')
                    ->paginate(50);
            },
            '场景2：分页 + 搜索 + 排序' => function () {
                return SysAttachmentModel::where('file_name', 'like', '%file%')
                    ->orderBy('create_time', 'desc')
                    ->paginate(50);
            },
            '场景3：分页 + 多条件 + 排序 + 关联' => function () {
                return SysAttachmentModel::with(['category'])
                    ->where('status', 1)
                    ->whereBetween('file_size', [1024, 10485760])
                    ->orderBy('id', 'desc')
                    ->paginate(50);
            },
            '场景4：复杂查询 - 多字段搜索 + 筛选 + 排序' => function () {
                return SysAttachmentModel::whereAny(['file_name', 'file_path'], 'like', '%test%')
                    ->where('storage_type', 'local')
                    ->where('status', 1)
                    ->orderBy('create_time', 'desc')
                    ->paginate(50);
            },
        ];

        foreach ($tests as $name => $queryCallback) {
            $startTime = microtime(true);

            $result = $queryCallback();
            $duration = round(microtime(true) - $startTime, 4);

            $this->info("✓ {$name}");
            $this->info("  当前页: {$result->currentPage()} / 总数: {$result->total()} / 每页: {$result->perPage()}");
            $this->info("  耗时: {$duration} 秒");
        }

        $this->newLine();
    }
}
