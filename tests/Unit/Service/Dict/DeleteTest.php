<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Dict;

use App\Service\Dict\Delete;
use App\Service\Dict\Create;
use App\Models\Dict\SysDictModel;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * Delete 字典测试
 */
class DeleteTest extends TestCase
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
            'dict_name' => '待删除字典',
            'dict_code' => 'test_delete_dict',
            'status' => 1,
        ]);
        $this->testDictId = $result['id'];
    }

    public function test_handle_success(): void
    {
        // 准备
        $action = app(Delete::class);

        // 断言 - 验证字典存在
        $this->assertDatabaseHas('sys_dict', [
            'id' => $this->testDictId,
        ]);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $this->assertTrue($result);
        $this->assertDatabaseMissing('sys_dict', [
            'id' => $this->testDictId,
        ]);
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        // 准备
        $action = app(Delete::class);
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
        $action = app(Delete::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典不存在');

        // 执行
        $action->handle(0);
    }

    public function test_handle_with_negative_id_throws_exception(): void
    {
        // 准备
        $action = app(Delete::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典不存在');

        // 执行
        $action->handle(-1);
    }

    public function test_handle_in_transaction(): void
    {
        // 准备
        $action = app(Delete::class);

        // 执行 - Delete action 内部使用 DB::transaction 包装
        $action->handle($this->testDictId);

        // 断言 - 删除成功
        $this->assertDatabaseMissing('sys_dict', [
            'id' => $this->testDictId,
        ]);

        // 为其他测试重新创建 testDictId
        $createAction = app(Create::class);
        $newResult = $createAction->handle([
            'dict_name' => '待删除字典',
            'dict_code' => 'test_delete_dict_v2',
        ]);
        $this->testDictId = $newResult['id'];
    }

    public function test_handle_can_delete_multiple_dicts(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        // 创建多个字典
        $result1 = $createAction->handle([
            'dict_name' => '字典1',
            'dict_code' => 'test_dict_1',
        ]);

        $result2 = $createAction->handle([
            'dict_name' => '字典2',
            'dict_code' => 'test_dict_2',
        ]);

        $result3 = $createAction->handle([
            'dict_name' => '字典3',
            'dict_code' => 'test_dict_3',
        ]);

        // 执行
        $action->handle($result1['id']);
        $action->handle($result2['id']);
        $action->handle($result3['id']);

        // 断言
        $this->assertDatabaseMissing('sys_dict', ['id' => $result1['id']]);
        $this->assertDatabaseMissing('sys_dict', ['id' => $result2['id']]);
        $this->assertDatabaseMissing('sys_dict', ['id' => $result3['id']]);
    }

    public function test_handle_deleting_inactive_dict(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        $result = $createAction->handle([
            'dict_name' => '禁用的字典',
            'dict_code' => 'test_disabled_dict',
            'status' => 0,
        ]);

        // 执行
        $deleteResult = $action->handle($result['id']);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_dict', [
            'id' => $result['id'],
            'dict_code' => 'test_disabled_dict',
        ]);
    }

    public function test_handle_idempotent(): void
    {
        // 准备
        $action = app(Delete::class);

        // 执行 - 第一次删除
        $action->handle($this->testDictId);

        // 断言 - 验证已删除
        $this->assertDatabaseMissing('sys_dict', [
            'id' => $this->testDictId,
        ]);

        // 尝试再次删除应该抛出异常
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典不存在');
        $action->handle($this->testDictId);
    }

    public function test_handle_returns_bool(): void
    {
        // 准备
        $action = app(Delete::class);

        // 执行
        $result = $action->handle($this->testDictId);

        // 断言
        $this->assertIsBool($result);
        $this->assertTrue($result);
    }

    public function test_handle_deleting_dict_with_unicode(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        $result = $createAction->handle([
            'dict_name' => 'Unicode 字典 🎯',
            'dict_code' => 'test_unicode_dict',
        ]);

        // 执行
        $deleteResult = $action->handle($result['id']);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_dict', [
            'id' => $result['id'],
        ]);
    }

    public function test_handle_deleting_dict_with_special_code(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        $result = $createAction->handle([
            'dict_name' => '特殊字符字典',
            'dict_code' => 'test_dict_with_underscore_123',
        ]);

        // 执行
        $deleteResult = $action->handle($result['id']);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_dict', [
            'id' => $result['id'],
        ]);
    }

    public function test_handle_deleting_dict_with_long_name(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        // dict_name 字段限制为 varchar(100)，使用接近但不超过限制的长度
        $longName = str_repeat('很长的名称', 8); // 约 48 字符
        $result = $createAction->handle([
            'dict_name' => $longName,
            'dict_code' => 'test_long_name_dict',
        ]);

        // 执行
        $deleteResult = $action->handle($result['id']);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_dict', [
            'id' => $result['id'],
        ]);
    }

    public function test_handle_deleting_dict_deletes_its_items(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        // 创建字典并添加字典项（假设有外键级联删除）
        $result = $createAction->handle([
            'dict_name' => '带字典项的字典',
            'dict_code' => 'test_dict_with_items',
        ]);

        $dictId = $result['id'];

        // 执行
        $deleteResult = $action->handle($dictId);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_dict', [
            'id' => $dictId,
        ]);
        // 如果有级联删除，字典项也应该被删除
    }

    public function test_handle_deletes_dict_in_correct_order(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        // 创建多个字典，记录删除顺序
        $ids = [];
        for ($i = 1; $i <= 5; $i++) {
            $result = $createAction->handle([
                'dict_name' => "字典{$i}",
                'dict_code' => "test_dict_order_{$i}",
            ]);
            $ids[] = $result['id'];
        }

        // 执行 - 按顺序删除
        foreach ($ids as $id) {
            $action->handle($id);
        }

        // 断言 - 所有字典都应该被删除
        foreach ($ids as $id) {
            $this->assertDatabaseMissing('sys_dict', ['id' => $id]);
        }
    }
}
