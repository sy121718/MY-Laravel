<?php
declare(strict_types=1);

namespace Tests\Benchmark;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;

/**
 * 单条件查询性能测试 - 30次运行统计
 *
 * 比较直接 where 与 filter 作用域在单条件下的性能差异
 */
class SingleConditionPerformanceTest extends TestCase
{
    private int $iterations = 1000;
    private int $runs = 30;

    protected function setUp(): void
    {
        parent::setUp();
        // 确保有测试数据
        if (SysAdminModel::count() < 10) {
            SysAdminModel::factory()->count(10)->create();
        }
    }

    /**
     * 运行30次单条件测试并统计结果
     */
    public function test_single_condition_30_runs(): void
    {
        $iterations = $this->iterations;
        $runs = $this->runs;
        $status = 1;

        $whereTimes = [];
        $filterTimes = [];
        $differences = [];

        echo "\n========================================\n";
        echo "单条件查询性能测试 - {$runs} 次运行\n";
        echo "每次运行 {$iterations} 次迭代\n";
        echo "========================================\n\n";

        for ($run = 1; $run <= $runs; $run++) {
            // 预热
            SysAdminModel::where('status', $status)->first();
            SysAdminModel::filter(['status' => $status])->first();

            // 测试 1: 直接 where
            $startWhere = hrtime(true);
            for ($i = 0; $i < $iterations; $i++) {
                SysAdminModel::where('status', $status)->first();
            }
            $timeWhere = (hrtime(true) - $startWhere) / 1_000_000;

            // 测试 2: filter 作用域
            $startFilter = hrtime(true);
            for ($i = 0; $i < $iterations; $i++) {
                SysAdminModel::filter(['status' => $status])->first();
            }
            $timeFilter = (hrtime(true) - $startFilter) / 1_000_000;

            $diff = $timeFilter - $timeWhere;
            $diffPercent = ($diff / $timeWhere) * 100;

            $whereTimes[] = $timeWhere;
            $filterTimes[] = $timeFilter;
            $differences[] = $diff;

            // 实时输出每次结果
            echo sprintf(
                "运行 %2d: where=%.3fms, filter=%.3fms, diff=%+.3fms (%+.1f%%)\n",
                $run,
                $timeWhere,
                $timeFilter,
                $diff,
                $diffPercent
            );
        }

        // 统计分析
        $avgWhere = array_sum($whereTimes) / count($whereTimes);
        $avgFilter = array_sum($filterTimes) / count($filterTimes);
        $avgDiff = array_sum($differences) / count($differences);
        $avgDiffPercent = ($avgDiff / $avgWhere) * 100;

        $minWhere = min($whereTimes);
        $maxWhere = max($whereTimes);
        $minFilter = min($filterTimes);
        $maxFilter = max($filterTimes);

        // 标准差
        $varianceWhere = array_map(fn($x) => pow($x - $avgWhere, 2), $whereTimes);
        $stdDevWhere = sqrt(array_sum($varianceWhere) / count($varianceWhere));

        $varianceFilter = array_map(fn($x) => pow($x - $avgFilter, 2), $filterTimes);
        $stdDevFilter = sqrt(array_sum($varianceFilter) / count($varianceFilter));

        // filter 更快的次数
        $filterFasterCount = count(array_filter($differences, fn($d) => $d < 0));
        $whereFasterCount = count(array_filter($differences, fn($d) => $d > 0));

        echo "\n========================================\n";
        echo "统计分析结果\n";
        echo "========================================\n\n";

        echo "平均值:\n";
        echo sprintf("  直接 where:    %.3f ms (标准差: %.3f ms)\n", $avgWhere, $stdDevWhere);
        echo sprintf("  filter 作用域: %.3f ms (标准差: %.3f ms)\n", $avgFilter, $stdDevFilter);
        echo sprintf("  差异:          %+.3f ms (%+.1f%%)\n\n", $avgDiff, $avgDiffPercent);

        echo "范围:\n";
        echo sprintf("  where:    %.3f - %.3f ms (波动: %.3f ms)\n", $minWhere, $maxWhere, $maxWhere - $minWhere);
        echo sprintf("  filter:   %.3f - %.3f ms (波动: %.3f ms)\n\n", $minFilter, $maxFilter, $maxFilter - $minFilter);

        echo "胜负统计:\n";
        echo sprintf("  filter 更快: %d 次 (%.1f%%)\n", $filterFasterCount, ($filterFasterCount / $runs) * 100);
        echo sprintf("  where 更快:  %d 次 (%.1f%%)\n", $whereFasterCount, ($whereFasterCount / $runs) * 100);

        echo "\n========================================\n";
        echo "结论\n";
        echo "========================================\n\n";

        if ($avgDiff > 0) {
            $percent = ($avgDiff / $avgWhere) * 100;
            echo sprintf("filter 作用域平均慢 %.2f ms (%.1f%%)\n", $avgDiff, $percent);
            echo sprintf("即 filter 慢 %.2f 倍\n", $avgFilter / $avgWhere);

            if ($percent < 5) {
                echo "\n✅ 差异很小 (<5%)，作用域的便利性值得这个微小开销\n";
            } elseif ($percent < 15) {
                echo "\n⚠️  有一定差异 (5-15%)，根据项目需求选择\n";
            } else {
                echo "\n❌ 差异较大 (>15%)，性能敏感场景建议直接写 where\n";
            }
        } else {
            $percent = abs($avgDiff) / $avgWhere * 100;
            echo sprintf("filter 作用域平均快 %.2f ms (%.1f%%) ⚡\n", abs($avgDiff), $percent);
            echo "\n✅ filter 更快，继续使用作用域！\n";
        }

        echo "\n========================================\n";

        $this->assertGreaterThan(0, $avgWhere);
        $this->assertGreaterThan(0, $avgFilter);
    }
}
