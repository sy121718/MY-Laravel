<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Dict;

use App\Service\Dict\Update;
use App\Service\Dict\Create;
use App\Models\Dict\SysDictModel;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * Update 字典测试
 */
class UpdateTest extends TestCase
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
            'dict_name' => '原始字典名称',
            'dict_code' => 'test_original_dict',
            'status' => 1,
        ]);
        $this->testDictId = $result['id'];
    }

    public function test_handle_success(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'dict_name' => '更新后的字典名称',
            'dict_code' => 'test_updated_dict',
            'status' => 0,
        ];

        // 执行
        $result = $action->handle($this->testDictId, $data);

        // 断言
        $this->assertIsArray($result);
        $this->assertEquals('更新后的字典名称', $result['dict_name']);
        $this->assertEquals('test_updated_dict', $result['dict_code']);
        $this->assertEquals(0, $result['status']);
    }

    public function test_handle_partial_update(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'dict_name' => '仅更新名称',
        ];

        // 执行
        $result = $action->handle($this->testDictId, $data);

        // 断言
        $this->assertEquals('仅更新名称', $result['dict_name']);
        $this->assertEquals('test_original_dict', $result['dict_code']); // 保持原值
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        // 准备
        $action = app(Update::class);
        $nonexistentId = 999999;

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典不存在');

        // 执行
        $action->handle($nonexistentId, [
            'dict_name' => '测试更新',
        ]);
    }

    public function test_handle_with_zero_id_throws_exception(): void
    {
        // 准备
        $action = app(Update::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典不存在');

        // 执行
        $action->handle(0, ['dict_name' => '测试']);
    }

    public function test_handle_with_duplicate_dict_code_throws_exception(): void
    {
        // 准备
        $action = app(Update::class);
        $createAction = app(Create::class);

        // 创建另一个字典
        $createAction->handle([
            'dict_name' => '已存在的字典',
            'dict_code' => 'existing_dict',
        ]);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典编码已存在');

        // 执行 - 尝试更新为已存在的 dict_code
        $action->handle($this->testDictId, [
            'dict_code' => 'existing_dict',
        ]);
    }

    public function test_handle_can_keep_same_dict_code(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'dict_code' => 'test_original_dict', // 与原值相同
            'dict_name' => '新名称',
        ];

        // 执行
        $result = $action->handle($this->testDictId, $data);

        // 断言
        $this->assertEquals('test_original_dict', $result['dict_code']);
        $this->assertEquals('新名称', $result['dict_name']);
    }

    public function test_handle_with_empty_data_uses_existing_values(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [];

        // 执行
        $result = $action->handle($this->testDictId, $data);

        // 断言
        $this->assertEquals('原始字典名称', $result['dict_name']);
        $this->assertEquals('test_original_dict', $result['dict_code']);
    }

    public function test_handle_in_transaction(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'dict_name' => '事务更新测试',
        ];

        // 执行 - Update action 内部使用 DB::transaction 包装
        $result = $action->handle($this->testDictId, $data);

        // 断言 - 更新成功
        $this->assertEquals('事务更新测试', $result['dict_name']);

        // 验证数据已提交到数据库
        $dict = SysDictModel::find($this->testDictId);
        $this->assertEquals('事务更新测试', $dict->dict_name);

        // 恢复原始值供其他测试使用
        $restoreAction = app(Update::class);
        $restoreAction->handle($this->testDictId, ['dict_name' => '原始字典名称']);
    }

    public function test_handle_update_time_is_set(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'dict_name' => '测试更新时间',
        ];

        // 执行
        sleep(1); // 确保时间差异
        $result = $action->handle($this->testDictId, $data);

        // 断言
        $this->assertArrayHasKey('update_time', $result);
        $this->assertNotNull($result['update_time']);
    }

    public function test_handle_update_status_only(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'status' => 0,
        ];

        // 执行
        $result = $action->handle($this->testDictId, $data);

        // 断言
        $this->assertEquals(0, $result['status']);
        $this->assertEquals('原始字典名称', $result['dict_name']); // 保持原值
    }

    public function test_handle_update_dict_name_only(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'dict_name' => '只更新字典名称',
        ];

        // 执行
        $result = $action->handle($this->testDictId, $data);

        // 断言
        $this->assertEquals('只更新字典名称', $result['dict_name']);
        $this->assertEquals('test_original_dict', $result['dict_code']);
        $this->assertEquals(1, $result['status']);
    }

    public function test_handle_updates_multiple_dicts_independently(): void
    {
        // 准备
        $action = app(Update::class);
        $createAction = app(Create::class);

        // 创建第二个字典
        $result2 = $createAction->handle([
            'dict_name' => '第二个字典',
            'dict_code' => 'test_second_dict',
        ]);
        $secondDictId = $result2['id'];

        // 执行
        $action->handle($this->testDictId, ['dict_name' => '第一个字典已更新']);
        $action->handle($secondDictId, ['dict_name' => '第二个字典已更新']);

        // 断言
        $dict1 = SysDictModel::find($this->testDictId);
        $dict2 = SysDictModel::find($secondDictId);
        $this->assertEquals('第一个字典已更新', $dict1->dict_name);
        $this->assertEquals('第二个字典已更新', $dict2->dict_name);
    }

    public function test_handle_with_unicode_characters(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'dict_name' => '字典名称 🎯 更新',
        ];

        // 执行
        $result = $action->handle($this->testDictId, $data);

        // 断言
        $this->assertEquals('字典名称 🎯 更新', $result['dict_name']);
    }

    public function test_handle_with_special_characters_in_dict_code(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'dict_code' => 'test_new_dict_with_underscore',
        ];

        // 执行
        $result = $action->handle($this->testDictId, $data);

        // 断言
        $this->assertEquals('test_new_dict_with_underscore', $result['dict_code']);
    }

    public function test_handle_with_null_values_filtered(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'dict_name' => null,
            'status' => null,
        ];

        // 执行
        $result = $action->handle($this->testDictId, $data);

        // 断言 - array_filter 会过滤掉 null 值，所以这些字段不会被更新
        $this->assertEquals('原始字典名称', $result['dict_name']);
        $this->assertEquals(1, $result['status']);
    }

    public function test_handle_change_dict_code_with_new_value(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'dict_code' => 'test_new_unique_code',
        ];

        // 执行
        $result = $action->handle($this->testDictId, $data);

        // 断言
        $this->assertEquals('test_new_unique_code', $result['dict_code']);
        $this->assertEquals('原始字典名称', $result['dict_name']);
    }

    public function test_handle_idempotent_when_same_data(): void
    {
        // 准备
        $action = app(Update::class);
        $data = [
            'dict_name' => '原始字典名称',
            'dict_code' => 'test_original_dict',
        ];

        // 执行
        $result1 = $action->handle($this->testDictId, $data);
        $result2 = $action->handle($this->testDictId, $data);

        // 断言
        $this->assertEquals($result1['dict_name'], $result2['dict_name']);
        $this->assertEquals($result1['dict_code'], $result2['dict_code']);
    }
}
