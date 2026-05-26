<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Config;

use App\Service\Config\GetList;
use App\Service\Config\Create;
use App\Service\Config\Dto\CreateConfigDto;
use App\Models\Config\SysConfigModel;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * GetList 配置测试
 */
class GetListTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();

        // 清理所有测试数据
        SysConfigModel::query()->delete();

        // 创建测试数据
        $createAction = app(Create::class);
        $dto1 = new CreateConfigDto(
            groupKey: 'test_sync_config',
            groupName: '同步配置',
            configData: ['enabled' => true],
            remark: '用于同步',
            status: 1,
        );
        $createAction->handle($dto1);

        $dto2 = new CreateConfigDto(
            groupKey: 'test_backup_config',
            groupName: '备份配置',
            configData: ['interval' => 3600],
            remark: '用于备份',
            status: 1,
        );
        $createAction->handle($dto2);

        $dto3 = new CreateConfigDto(
            groupKey: 'test_cleanup_config',
            groupName: '清理配置',
            configData: ['threshold' => 90],
            remark: '用于清理',
            status: 0,
        );
        $createAction->handle($dto3);
    }

    public function test_handle_returns_paginated_result(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertIsObject($result);
        $resultArray = $result->toArray();
        $this->assertArrayHasKey('data', $resultArray);
        $this->assertArrayHasKey('current_page', $resultArray);
        $this->assertArrayHasKey('total', $resultArray);
    }

    public function test_handle_default_pagination(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertEquals(1, $result->currentPage());
        $this->assertEquals(10, $result->perPage());
    }

    public function test_handle_with_custom_pagination(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'page' => 1,
            'limit' => 2,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertEquals(1, $result->currentPage());
        $this->assertEquals(2, $result->perPage());
        $this->assertCount(2, $result->items());
    }

    public function test_handle_search_by_group_key(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => 'sync',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(1, $result->items());
        $this->assertEquals('test_sync_config', $result->items()[0]->group_key);
    }

    public function test_handle_search_by_group_name(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => '备份',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(1, $result->items());
        $this->assertEquals('test_backup_config', $result->items()[0]->group_key);
    }

    public function test_handle_search_by_remark(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => '清理',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(1, $result->items());
        $this->assertEquals('test_cleanup_config', $result->items()[0]->group_key);
    }

    public function test_handle_filter_by_status_active(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'status' => 1,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(2, $result->items());
        foreach ($result->items() as $item) {
            $this->assertEquals(1, $item->status);
        }
    }

    public function test_handle_filter_by_status_inactive(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'status' => 0,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(1, $result->items());
        $this->assertEquals(0, $result->items()[0]->status);
    }

    public function test_handle_default_sort_order(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [];

        // 执行
        $result = $action->handle($data);

        // 断言
        $items = $result->items();
        if (count($items) >= 2) {
            $this->assertGreaterThanOrEqual($items[1]->id, $items[0]->id);
        }
    }

    public function test_handle_custom_sort_field(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'sort_field' => 'group_key',
            'sort_direction' => 'asc',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $items = $result->items();
        if (count($items) >= 2) {
            // 对于 ASC 排序，items[0] 应该 <= items[1]（按字母顺序）
            // assertLessThanOrEqual($expected, $actual) 检查 $actual <= $expected
            // 我们要检查 strcmp <= 0，所以 expected=0, actual=strcmp
            $strcmpResult = strcmp($items[0]->group_key, $items[1]->group_key);
            $this->assertLessThanOrEqual(0, $strcmpResult);
        }
    }

    public function test_handle_with_empty_search(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => '',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertGreaterThanOrEqual(3, $result->total());
    }

    public function test_handle_with_nonexistent_search(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => '不存在的配置xyz123',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(0, $result->items());
    }

    public function test_handle_combined_filters(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'status' => 1,
            'search' => '配置',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertGreaterThanOrEqual(2, $result->total());
        foreach ($result->items() as $item) {
            $this->assertEquals(1, $item->status);
            $this->assertStringContainsString('配置', $item->group_name);
        }
    }

    public function test_handle_returns_correct_total(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertGreaterThanOrEqual(3, $result->total());
    }

    public function test_handle_with_page_beyond_range(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'page' => 999,
            'limit' => 10,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(0, $result->items());
        $this->assertEquals(999, $result->currentPage());
    }

    public function test_handle_with_zero_limit(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'limit' => 0,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(0, $result->items());
    }

    public function test_handle_search_with_wildcards(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => 'test_',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertGreaterThanOrEqual(3, $result->total());
    }

    public function test_handle_includes_config_data(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [
            'search' => 'sync',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertCount(1, $result->items());
        $item = $result->items()[0];
        $this->assertArrayHasKey('config_data', $item->toArray());
        $this->assertIsArray($item->config_data);
    }

    public function test_handle_returns_all_required_fields(): void
    {
        // 准备
        $action = app(GetList::class);
        $data = [];

        // 执行
        $result = $action->handle($data);

        // 断言
        if (count($result->items()) > 0) {
            $item = $result->items()[0]->toArray();
            $expectedFields = ['id', 'group_key', 'group_name', 'config_data', 'status', 'remark', 'create_time', 'update_time'];
            foreach ($expectedFields as $field) {
                $this->assertArrayHasKey($field, $item);
            }
        }
    }
}
