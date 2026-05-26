<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Dict;

use App\Service\Dict\GetInfo;
use App\Service\Dict\Create;
use App\Models\Dict\SysDictModel;
use App\Models\Dict\SysDictItemModel;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * GetInfo 字典测试
 */
class GetInfoTest extends TestCase
{

    private int $testDictId;

    protected function setUp(): void
    {
        parent::setUp();

        // 清理所有测试数据
        SysDictModel::query()->delete();

        // 创建测试数据
        $createAction = app(Create::class);
        $result = $createAction->handle([
            'dict_name' => '用户状态',
            'dict_code' => 'test_user_status',
            'status' => 1,
        ]);
        $this->testDictId = $result['id'];

        // 创建字典项
        SysDictItemModel::insert([
            [
                'dict_id' => $this->testDictId,
                'item_label' => '启用',
                'item_value' => '1',
                'sort_order' => 1,
                'status' => 1,
                'create_time' => now(),
            ],
            [
                'dict_id' => $this->testDictId,
                'item_label' => '禁用',
                'item_value' => '0',
                'sort_order' => 2,
                'status' => 1,
                'create_time' => now(),
            ],
            [
                'dict_id' => $this->testDictId,
                'item_label' => '待审核',
                'item_value' => '2',
                'sort_order' => 3,
                'status' => 0, // 禁用的字典项
                'create_time' => now(),
            ],
        ]);
    }

    public function test_handle_success(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $this->assertIsArray($result);
        $this->assertEquals($this->testDictId, $result['id']);
        $this->assertEquals('用户状态', $result['dict_name']);
        $this->assertEquals('test_user_status', $result['dict_code']);
        $this->assertEquals(1, $result['status']);
        $this->assertArrayHasKey('items', $result);
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        // 准备
        $action = app(GetInfo::class);
        $nonexistentId = 999999;

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典不存在');

        // 执行
        $action->handle($nonexistentId);
    }

    public function test_handle_with_zero_id_throws_exception(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典不存在');

        // 执行
        $action->handle(0);
    }

    public function test_handle_with_negative_id_throws_exception(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典不存在');

        // 执行
        $action->handle(-1);
    }

    public function test_handle_returns_dict_with_items(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $this->assertArrayHasKey('items', $result);
        $this->assertIsArray($result['items']);
        $this->assertCount(3, $result['items']); // 包括禁用的字典项
    }

    public function test_handle_items_structure(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $item = $result['items'][0];
        $this->assertArrayHasKey('id', $item);
        $this->assertArrayHasKey('item_label', $item);
        $this->assertArrayHasKey('item_value', $item);
        $this->assertArrayHasKey('sort_order', $item);
        $this->assertArrayHasKey('status', $item);
    }

    public function test_handle_returns_create_time_formatted(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $this->assertArrayHasKey('create_time', $result);
        $this->assertIsString($result['create_time']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $result['create_time']);
    }

    public function test_handle_with_dict_without_items(): void
    {
        // 准备
        $createAction = app(Create::class);
        $result = $createAction->handle([
            'dict_name' => '空字典',
            'dict_code' => 'test_empty_dict',
        ]);

        $action = app(GetInfo::class);

        // 执行
        $dictInfo = $action->handle($result['id']);

        // 断言
        $this->assertArrayHasKey('items', $dictInfo);
        $this->assertIsArray($dictInfo['items']);
        $this->assertEmpty($dictInfo['items']);
    }

    public function test_handle_with_inactive_dict(): void
    {
        // 准备
        $createAction = app(Create::class);
        $result = $createAction->handle([
            'dict_name' => '禁用字典',
            'dict_code' => 'test_inactive_dict',
            'status' => 0,
        ]);

        $action = app(GetInfo::class);

        // 执行
        $dictInfo = $action->handle($result['id']);

        // 断言
        $this->assertEquals(0, $dictInfo['status']);
        $this->assertEquals('禁用字典', $dictInfo['dict_name']);
    }

    public function test_handle_items_sorted_by_sort_order(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $items = $result['items'];
        $this->assertEquals(1, $items[0]['sort_order']);
        $this->assertEquals(2, $items[1]['sort_order']);
        $this->assertEquals(3, $items[2]['sort_order']);
    }

    public function test_handle_returns_all_required_fields(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $expectedFields = ['id', 'dict_name', 'dict_code', 'status', 'create_time', 'items'];
        foreach ($expectedFields as $field) {
            $this->assertArrayHasKey($field, $result);
        }
    }

    public function test_handle_with_unicode_in_dict_name(): void
    {
        // 准备
        $createAction = app(Create::class);
        $result = $createAction->handle([
            'dict_name' => 'Unicode 字典 🎯',
            'dict_code' => 'test_unicode_dict',
        ]);

        $action = app(GetInfo::class);

        // 执行
        $dictInfo = $action->handle($result['id']);

        // 断言
        $this->assertEquals('Unicode 字典 🎯', $dictInfo['dict_name']);
    }

    public function test_handle_items_include_inactive(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $this->assertCount(3, $result['items']);
        // 包括禁用的字典项
        $inactiveItem = collect($result['items'])->firstWhere('status', 0);
        $this->assertNotNull($inactiveItem);
        $this->assertEquals('待审核', $inactiveItem['item_label']);
    }

    public function test_handle_item_values_correct(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $itemLabels = collect($result['items'])->pluck('item_label')->toArray();
        $this->assertContains('启用', $itemLabels);
        $this->assertContains('禁用', $itemLabels);
        $this->assertContains('待审核', $itemLabels);

        $itemValues = collect($result['items'])->pluck('item_value')->toArray();
        $this->assertContains('1', $itemValues);
        $this->assertContains('0', $itemValues);
        $this->assertContains('2', $itemValues);
    }

    public function test_handle_idempotent(): void
    {
        // 准备
        $action = app(GetInfo::class);

        // 执行
        $result1 = $action->handle($this->testDictId);
        $result2 = $action->handle($this->testDictId);

        // 断言
        $this->assertEquals($result1, $result2);
    }

    public function test_handle_with_multiple_dicts_independence(): void
    {
        // 准备
        $createAction = app(Create::class);
        $action = app(GetInfo::class);

        $result1 = $createAction->handle([
            'dict_name' => '第一个字典',
            'dict_code' => 'test_first_dict',
        ]);

        $result2 = $createAction->handle([
            'dict_name' => '第二个字典',
            'dict_code' => 'test_second_dict',
        ]);

        // 执行
        $dict1 = $action->handle($result1['id']);
        $dict2 = $action->handle($result2['id']);

        // 断言
        $this->assertEquals('第一个字典', $dict1['dict_name']);
        $this->assertEquals('第二个字典', $dict2['dict_name']);
        $this->assertNotEquals($dict1['id'], $dict2['id']);
    }
}
