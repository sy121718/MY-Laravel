<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Dict;

use App\Service\Dict\GetItems;
use App\Service\Dict\Create;
use App\Models\Dict\SysDictModel;
use App\Models\Dict\SysDictItemModel;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * GetItems 字典测试
 */
class GetItemsTest extends TestCase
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
            'dict_name' => '订单状态',
            'dict_code' => 'test_order_status',
            'status' => 1,
        ]);
        $this->testDictId = $result['id'];

        // 创建字典项
        SysDictItemModel::insert([
            [
                'dict_id' => $this->testDictId,
                'item_label' => '待付款',
                'item_value' => 'pending',
                'sort_order' => 10,
                'status' => 1,
                'create_time' => now(),
            ],
            [
                'dict_id' => $this->testDictId,
                'item_label' => '已付款',
                'item_value' => 'paid',
                'sort_order' => 20,
                'status' => 1,
                'create_time' => now(),
            ],
            [
                'dict_id' => $this->testDictId,
                'item_label' => '已发货',
                'item_value' => 'shipped',
                'sort_order' => 30,
                'status' => 1,
                'create_time' => now(),
            ],
            [
                'dict_id' => $this->testDictId,
                'item_label' => '已完成',
                'item_value' => 'completed',
                'sort_order' => 40,
                'status' => 1,
                'create_time' => now(),
            ],
            [
                'dict_id' => $this->testDictId,
                'item_label' => '已取消',
                'item_value' => 'cancelled',
                'sort_order' => 50,
                'status' => 0, // 禁用的字典项
                'create_time' => now(),
            ],
        ]);
    }

    public function test_handle_returns_active_items(): void
    {
        // 准备
        $action = app(GetItems::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $this->assertIsArray($result);
        $this->assertCount(4, $result); // 只返回启用状态的字典项
    }

    public function test_handle_items_sorted_by_sort_order(): void
    {
        // 准备
        $action = app(GetItems::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $this->assertEquals(10, $result[0]['sort_order']);
        $this->assertEquals(20, $result[1]['sort_order']);
        $this->assertEquals(30, $result[2]['sort_order']);
        $this->assertEquals(40, $result[3]['sort_order']);
    }

    public function test_handle_items_structure(): void
    {
        // 准备
        $action = app(GetItems::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $item = $result[0];
        $this->assertArrayHasKey('id', $item);
        $this->assertArrayHasKey('item_label', $item);
        $this->assertArrayHasKey('item_value', $item);
        $this->assertArrayHasKey('sort_order', $item);
    }

    public function test_handle_with_nonexistent_dict_id(): void
    {
        // 准备
        $action = app(GetItems::class);

        // 执行
        $result = $action->handle(999999);

        // 断言
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function test_handle_with_zero_dict_id(): void
    {
        // 准备
        $action = app(GetItems::class);

        // 执行
        $result = $action->handle(0);

        // 断言
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function test_handle_with_dict_without_items(): void
    {
        // 准备
        $createAction = app(Create::class);
        $action = app(GetItems::class);

        $result = $createAction->handle([
            'dict_name' => '空字典',
            'dict_code' => 'test_empty_dict',
        ]);

        // 执行
        $items = $action->handle($result['id']);

        // 断言
        $this->assertIsArray($items);
        $this->assertEmpty($items);
    }

    public function test_handle_excludes_inactive_items(): void
    {
        // 准备
        $action = app(GetItems::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $labels = array_column($result, 'item_label');
        $this->assertNotContains('已取消', $labels); // 禁用的字典项不应该出现
    }

    public function test_handle_items_label_and_value(): void
    {
        // 准备
        $action = app(GetItems::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $itemMap = array_column($result, 'item_label', 'item_value');
        $this->assertEquals('待付款', $itemMap['pending']);
        $this->assertEquals('已付款', $itemMap['paid']);
        $this->assertEquals('已发货', $itemMap['shipped']);
        $this->assertEquals('已完成', $itemMap['completed']);
    }

    public function test_handle_with_same_sort_order(): void
    {
        // 准备
        $createAction = app(Create::class);
        $result = $createAction->handle([
            'dict_name' => '同排序字典',
            'dict_code' => 'test_same_sort_dict',
        ]);

        $dictId = $result['id'];

        // 创建相同排序的字典项
        SysDictItemModel::insert([
            [
                'dict_id' => $dictId,
                'item_label' => '项A',
                'item_value' => 'a',
                'sort_order' => 100,
                'status' => 1,
                'create_time' => now(),
            ],
            [
                'dict_id' => $dictId,
                'item_label' => '项B',
                'item_value' => 'b',
                'sort_order' => 100,
                'status' => 1,
                'create_time' => now(),
            ],
        ]);

        $action = app(GetItems::class);

        // 执行
        $items = $action->handle($dictId);

        // 断言
        $this->assertCount(2, $items);
        // 相同排序时按ID排序
        $this->assertLessThan($items[1]['id'], $items[0]['id']);
    }

    public function test_handle_with_negative_sort_order(): void
    {
        // 准备
        $createAction = app(Create::class);
        $result = $createAction->handle([
            'dict_name' => '负排序字典',
            'dict_code' => 'test_negative_sort_dict',
        ]);

        $dictId = $result['id'];

        SysDictItemModel::insert([
            [
                'dict_id' => $dictId,
                'item_label' => '负数项',
                'item_value' => 'negative',
                'sort_order' => -10,
                'status' => 1,
                'create_time' => now(),
            ],
            [
                'dict_id' => $dictId,
                'item_label' => '正数项',
                'item_value' => 'positive',
                'sort_order' => 10,
                'status' => 1,
                'create_time' => now(),
            ],
        ]);

        $action = app(GetItems::class);

        // 执行
        $items = $action->handle($dictId);

        // 断言
        $this->assertCount(2, $items);
        $this->assertEquals(-10, $items[0]['sort_order']);
        $this->assertEquals(10, $items[1]['sort_order']);
    }

    public function test_handle_with_zero_sort_order(): void
    {
        // 准备
        $createAction = app(Create::class);
        $result = $createAction->handle([
            'dict_name' => '零排序字典',
            'dict_code' => 'test_zero_sort_dict',
        ]);

        $dictId = $result['id'];

        SysDictItemModel::insert([
            [
                'dict_id' => $dictId,
                'item_label' => '零排序项',
                'item_value' => 'zero',
                'sort_order' => 0,
                'status' => 1,
                'create_time' => now(),
            ],
        ]);

        $action = app(GetItems::class);

        // 执行
        $items = $action->handle($dictId);

        // 断言
        $this->assertCount(1, $items);
        $this->assertEquals(0, $items[0]['sort_order']);
    }

    public function test_handle_with_unicode_in_item_label(): void
    {
        // 准备
        $createAction = app(Create::class);
        $result = $createAction->handle([
            'dict_name' => 'Unicode字典',
            'dict_code' => 'test_unicode_items_dict',
        ]);

        $dictId = $result['id'];

        SysDictItemModel::insert([
            [
                'dict_id' => $dictId,
                'item_label' => '状态 🎯',
                'item_value' => 'status_emoji',
                'sort_order' => 1,
                'status' => 1,
                'create_time' => now(),
            ],
        ]);

        $action = app(GetItems::class);

        // 执行
        $items = $action->handle($dictId);

        // 断言
        $this->assertEquals('状态 🎯', $items[0]['item_label']);
    }

    public function test_handle_with_special_characters_in_item_value(): void
    {
        // 准备
        $createAction = app(Create::class);
        $result = $createAction->handle([
            'dict_name' => '特殊字符字典',
            'dict_code' => 'test_special_char_dict',
        ]);

        $dictId = $result['id'];

        SysDictItemModel::insert([
            [
                'dict_id' => $dictId,
                'item_label' => 'URL',
                'item_value' => 'https://example.com?param=value&other=123',
                'sort_order' => 1,
                'status' => 1,
                'create_time' => now(),
            ],
        ]);

        $action = app(GetItems::class);

        // 执行
        $items = $action->handle($dictId);

        // 断言
        $this->assertEquals('https://example.com?param=value&other=123', $items[0]['item_value']);
    }

    public function test_handle_idempotent(): void
    {
        // 准备
        $action = app(GetItems::class);

        // 执行
        $result1 = $action->handle($this->testDictId);
        $result2 = $action->handle($this->testDictId);

        // 断言
        $this->assertEquals($result1, $result2);
    }

    public function test_handle_returns_correct_dict_items(): void
    {
        // 准备
        $createAction = app(Create::class);
        $action = app(GetItems::class);

        // 创建多个字典
        $result1 = $createAction->handle([
            'dict_name' => '第一个字典',
            'dict_code' => 'test_first_items_dict',
        ]);

        $result2 = $createAction->handle([
            'dict_name' => '第二个字典',
            'dict_code' => 'test_second_items_dict',
        ]);

        // 为第一个字典添加字典项
        SysDictItemModel::insert([
            [
                'dict_id' => $result1['id'],
                'item_label' => '项1',
                'item_value' => '1',
                'sort_order' => 1,
                'status' => 1,
                'create_time' => now(),
            ],
        ]);

        // 为第二个字典添加字典项
        SysDictItemModel::insert([
            [
                'dict_id' => $result2['id'],
                'item_label' => '项2',
                'item_value' => '2',
                'sort_order' => 1,
                'status' => 1,
                'create_time' => now(),
            ],
        ]);

        // 执行
        $items1 = $action->handle($result1['id']);
        $items2 = $action->handle($result2['id']);

        // 断言
        $this->assertCount(1, $items1);
        $this->assertCount(1, $items2);
        $this->assertEquals('项1', $items1[0]['item_label']);
        $this->assertEquals('项2', $items2[0]['item_label']);
    }
}
