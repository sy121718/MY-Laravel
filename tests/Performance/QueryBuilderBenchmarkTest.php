<?php

declare(strict_types=1);

namespace Tests\Performance;

use App\Models\Role\SysRoleModel;
use Illuminate\Foundation\Testing\TestCase;
use Tests\TestCase as BaseTestCase;

/**
 * 查询构建器性能基准测试
 *
 * 对比原生 where() 和新的 filter/search/sort 的性能差异
 */
class QueryBuilderBenchmarkTest extends BaseTestCase
{
    private array $testData = [
        'status' => 1,
        'role_type' => 2,
        'search' => 'admin',
        'sort' => [
            'field' => 'create_time',
            'direction' => 'desc',
        ],
    ];

    /**
     * 基准测试：原生 when() 方式
     */
    public function testNativeWhenApproach(): void
    {
        $iterations = 100;
        $times = [];

        for ($i = 0; $i < $iterations; $i++) {
            $start = microtime(true);

            SysRoleModel::query()
                ->when($this->testData['status'] ?? null, fn($q, $v) => $q->where('status', $v))
                ->when($this->testData['role_type'] ?? null, fn($q, $v) => $q->where('role_type', $v))
                ->when($this->testData['search'] ?? null, fn($q, $v) =>
                    $q->whereAny(['role_name', 'role_code', 'remark'], 'like', "%{$v}%")
                )
                ->orderBy($this->testData['sort_field'] ?? 'sort_order', $this->testData['sort_direction'] ?? 'asc')
                ->limit(10)
                ->get();

            $times[] = (microtime(true) - $start) * 1000; // 毫秒
        }

        $avg = array_sum($times) / count($times);
        echo "\n原生 when() 方式 - 平均: {$avg}ms\n";
    }

    /**
     * 基准测试：新工具方式
     */
    public function testNewToolsApproach(): void
    {
        $iterations = 100;
        $times = [];

        for ($i = 0; $i < $iterations; $i++) {
            $start = microtime(true);

            SysRoleModel::query()
                ->filter($this->testData)
                ->search($this->testData['search'] ?? null)
                ->sort($this->testData)
                ->limit(10)
                ->get();

            $times[] = (microtime(true) - $start) * 1000; // 毫秒
        }

        $avg = array_sum($times) / count($times);
        echo "\n新工具方式 - 平均: {$avg}ms\n";
    }

    /**
     * 对比测试：只测试 where 条件解析
     */
    public function testWhereParsingOverhead(): void
    {
        $iterations = 10000;
        $fields = [
            'role_name', 'role_code', 'role_type', 'data_scope',
            'status', 'create_time', 'update_time'
        ];

        // 测试条件解析开销
        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            \App\common\Utils\Model\QueryBuilder\WhereConditionParser::parse(
                $this->testData,
                $fields
            );
        }
        $parseTime = (microtime(true) - $start) * 1000;

        echo "\n条件解析 {$iterations} 次 - 耗时: {$parseTime}ms (平均: " . ($parseTime / $iterations) . "ms)\n";
        $this->assertTrue(true);
    }

    /**
     * 对比测试：只测试排序条件解析
     */
    public function testSortParsingOverhead(): void
    {
        $iterations = 10000;
        $fields = [
            'id', 'role_name', 'role_type', 'sort_order',
            'status', 'create_time', 'update_time'
        ];

        $start = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            \App\common\Utils\Model\QueryBuilder\OrderConditionParser::parse(
                $this->testData,
                $fields
            );
        }
        $parseTime = (microtime(true) - $start) * 1000;

        echo "\n排序解析 {$iterations} 次 - 耗时: {$parseTime}ms (平均: " . ($parseTime / $iterations) . "ms)\n";
        $this->assertTrue(true);
    }
}
