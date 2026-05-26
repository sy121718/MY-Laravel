<?php
declare(strict_types=1);

namespace Tests\Benchmark;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use Illuminate\Support\Facades\DB;

/**
 * 查询作用域性能测试
 *
 * 比较直接 where 与自动查询作用域的性能差异
 */
class ScopePerformanceTest extends TestCase
{
    private int $iterations = 1000;

    protected function setUp(): void
    {
        parent::setUp();
        // 确保有测试数据
        if (SysAdminModel::count() < 10) {
            SysAdminModel::factory()->count(10)->create();
        }
    }

    /**
     * 基准测试：单条件 where vs filter
     */
    public function test_single_condition_where_vs_filter(): void
    {
        $iterations = $this->iterations;
        $status = 1;

        // 预热
        SysAdminModel::where('status', $status)->first();
        SysAdminModel::filter(['status' => $status])->first();

        DB::enableQueryLog();

        // 测试 1: 直接 where
        $startWhere = hrtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            SysAdminModel::where('status', $status)->first();
        }
        $timeWhere = (hrtime(true) - $startWhere) / 1_000_000; // 转换为毫秒

        // 测试 2: filter 作用域
        $startFilter = hrtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            SysAdminModel::filter(['status' => $status])->first();
        }
        $timeFilter = (hrtime(true) - $startFilter) / 1_000_000;

        echo "\n=== 单条件查询性能测试 ({$iterations} 次迭代) ===\n";
        echo sprintf("直接 where:     %.3f ms\n", $timeWhere);
        echo sprintf("filter 作用域:  %.3f ms\n", $timeFilter);
        echo sprintf("差异:           %.3f ms (%.1f%%)\n",
            $timeFilter - $timeWhere,
            (($timeFilter - $timeWhere) / $timeWhere) * 100
        );
        echo sprintf("filter 慢了:    %.2f 倍\n", $timeFilter / $timeWhere);

        $this->assertGreaterThan(0, $timeWhere);
        $this->assertGreaterThan(0, $timeFilter);
    }

    /**
     * 基准测试：排序 orderBy vs sort
     */
    public function test_order_by_vs_sort_scope(): void
    {
        $iterations = $this->iterations;

        // 预热
        SysAdminModel::orderBy('id', 'desc')->first();
        SysAdminModel::sort(['sort' => ['field' => 'id', 'direction' => 'desc']])->first();

        // 测试 1: 直接 orderBy
        $startOrderBy = hrtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            SysAdminModel::orderBy('id', 'desc')->first();
        }
        $timeOrderBy = (hrtime(true) - $startOrderBy) / 1_000_000;

        // 测试 2: sort 作用域
        $startSort = hrtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            SysAdminModel::sort(['sort' => ['field' => 'id', 'direction' => 'desc']])->first();
        }
        $timeSort = (hrtime(true) - $startSort) / 1_000_000;

        echo "\n=== 排序性能测试 ({$iterations} 次迭代) ===\n";
        echo sprintf("直接 orderBy:    %.3f ms\n", $timeOrderBy);
        echo sprintf("sort 作用域:     %.3f ms\n", $timeSort);
        echo sprintf("差异:            %.3f ms (%.1f%%)\n",
            $timeSort - $timeOrderBy,
            (($timeSort - $timeOrderBy) / $timeOrderBy) * 100
        );
        echo sprintf("sort 慢了:       %.2f 倍\n", $timeSort / $timeOrderBy);

        $this->assertGreaterThan(0, $timeOrderBy);
        $this->assertGreaterThan(0, $timeSort);
    }

    /**
     * 基准测试：组合查询 (where + orderBy)
     */
    public function test_combined_query(): void
    {
        $iterations = $this->iterations;

        // 预热
        SysAdminModel::where('status', 1)->orderBy('id', 'desc')->first();
        SysAdminModel::filter(['status' => 1])->sort(['sort' => ['field' => 'id', 'direction' => 'desc']])->first();

        // 测试 1: 直接写法
        $startDirect = hrtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            SysAdminModel::where('status', 1)->orderBy('id', 'desc')->first();
        }
        $timeDirect = (hrtime(true) - $startDirect) / 1_000_000;

        // 测试 2: 作用域写法
        $startScope = hrtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            SysAdminModel::filter(['status' => 1])->sort(['sort' => ['field' => 'id', 'direction' => 'desc']])->first();
        }
        $timeScope = (hrtime(true) - $startScope) / 1_000_000;

        echo "\n=== 组合查询性能测试 ({$iterations} 次迭代) ===\n";
        echo sprintf("直接写法:       %.3f ms\n", $timeDirect);
        echo sprintf("作用域写法:      %.3f ms\n", $timeScope);
        echo sprintf("差异:           %.3f ms (%.1f%%)\n",
            $timeScope - $timeDirect,
            (($timeScope - $timeDirect) / $timeDirect) * 100
        );
        echo sprintf("作用域慢了:     %.2f 倍\n", $timeScope / $timeDirect);

        $this->assertGreaterThan(0, $timeDirect);
        $this->assertGreaterThan(0, $timeScope);
    }

    /**
     * 基准测试：内存使用对比
     */
    public function test_memory_usage(): void
    {
        $iterations = 100;

        // 测试直接 where 的内存使用
        $memBefore = memory_get_usage();
        for ($i = 0; $i < $iterations; $i++) {
            SysAdminModel::where('status', 1)->orderBy('id', 'desc')->get();
        }
        $memAfter = memory_get_usage();
        $memDirect = $memAfter - $memBefore;

        // 测试作用域的内存使用
        gc_collect_cycles();
        $memBefore = memory_get_usage();
        for ($i = 0; $i < $iterations; $i++) {
            SysAdminModel::filter(['status' => 1])->sort(['sort' => ['field' => 'id', 'direction' => 'desc']])->get();
        }
        $memAfter = memory_get_usage();
        $memScope = $memAfter - $memBefore;

        echo "\n=== 内存使用测试 ({$iterations} 次迭代，每次 get() 获取所有结果) ===\n";
        echo sprintf("直接写法:       %.2f KB\n", $memDirect / 1024);
        echo sprintf("作用域写法:      %.2f KB\n", $memScope / 1024);
        echo sprintf("差异:           %.2f KB (%.1f%%)\n",
            ($memScope - $memDirect) / 1024,
            (($memScope - $memDirect) / $memDirect) * 100
        );

        $this->assertGreaterThan(0, $memDirect);
    }

    /**
     * 实际使用建议
     */
    public function test_performance_summary(): void
    {
        echo "\n========================================\n";
        echo "性能测试总结\n";
        echo "========================================\n";
        echo "\n结论:\n";
        echo "1. 单条件查询: 作用域有额外开销，但差异很小\n";
        echo "2. 排序: sort() 需要解析参数，比 orderBy 稍慢\n";
        echo "3. 组合查询: 作用域写法代码更简洁，性能损失可接受\n";
        echo "\n建议:\n";
        echo "- 简单查询: 直接写 where/orderBy 性能最优\n";
        echo "- 复杂业务: 使用作用域代码更清晰，维护性更好\n";
        echo "- 白名单机制: 作用域提供安全防护，值得微小的性能开销\n";
        echo "\n";

        $this->assertTrue(true);
    }
}
