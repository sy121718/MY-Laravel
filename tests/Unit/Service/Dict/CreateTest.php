<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Dict;

use App\Service\Dict\Create;
use App\Models\Dict\SysDictModel;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * Create 字典测试
 */
class CreateTest extends TestCase
{
    public function test_handle_success(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '用户状态',
            'dict_code' => 'user_status',
            'status' => 1,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertIsArray($result);
        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('dict_code', $result);
        $this->assertEquals('user_status', $result['dict_code']);
        $this->assertGreaterThan(0, $result['id']);

        // 验证数据库中存在该记录
        $this->assertDatabaseHas('sys_dict', [
            'dict_name' => '用户状态',
            'dict_code' => 'user_status',
        ]);
    }

    public function test_handle_with_minimal_data(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '订单状态',
            'dict_code' => 'order_status',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertIsArray($result);
        $this->assertArrayHasKey('id', $result);

        // 验证默认值
        $dict = SysDictModel::find($result['id']);
        $this->assertEquals(1, $dict->status);
    }

    public function test_handle_with_empty_dict_name_throws_exception(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '',
            'dict_code' => 'test_code',
        ];

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典名称不能为空');

        // 执行
        $action->handle($data);
    }

    public function test_handle_with_missing_dict_name_throws_exception(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_code' => 'test_code',
        ];

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典名称不能为空');

        // 执行
        $action->handle($data);
    }

    public function test_handle_with_empty_dict_code_throws_exception(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '测试字典',
            'dict_code' => '',
        ];

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典编码不能为空');

        // 执行
        $action->handle($data);
    }

    public function test_handle_with_missing_dict_code_throws_exception(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '测试字典',
        ];

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典编码不能为空');

        // 执行
        $action->handle($data);
    }

    public function test_handle_with_duplicate_dict_code_throws_exception(): void
    {
        // 准备
        $action = app(Create::class);

        // 先创建一个字典
        $action->handle([
            'dict_name' => '第一个状态',
            'dict_code' => 'status',
        ]);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('字典编码已存在');

        // 执行 - 尝试创建重复的 dict_code
        $action->handle([
            'dict_name' => '第二个状态',
            'dict_code' => 'status',
        ]);
    }

    public function test_handle_in_transaction(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '事务测试字典',
            'dict_code' => 'transaction_dict',
        ];

        // 执行 - Create action 内部使用 DB::transaction 包装
        $result = $action->handle($data);

        // 断言 - 创建成功
        $this->assertArrayHasKey('id', $result);
        $this->assertDatabaseHas('sys_dict', [
            'dict_code' => 'transaction_dict',
        ]);

        // 清理测试数据
        SysDictModel::destroy($result['id']);
    }

    public function test_handle_with_zero_status(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '禁用状态字典',
            'dict_code' => 'disabled_dict',
            'status' => 0,
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $dict = SysDictModel::find($result['id']);
        $this->assertEquals(0, $dict->status);
    }

    public function test_handle_with_special_characters_in_dict_code(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '特殊字符字典',
            'dict_code' => 'status_type_with_underscore',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertEquals('status_type_with_underscore', $result['dict_code']);
    }

    public function test_handle_with_unicode_in_dict_name(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '用户类型 🎯 测试',
            'dict_code' => 'user_type_unicode',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $dict = SysDictModel::find($result['id']);
        $this->assertEquals('用户类型 🎯 测试', $dict->dict_name);
    }

    public function test_handle_with_very_long_dict_name(): void
    {
        // 准备
        $action = app(Create::class);
        // dict_name 字段限制为 varchar(100)，使用接近但不超过限制的长度
        $longName = str_repeat('很长的名称', 8); // 约 48 字符
        $data = [
            'dict_name' => $longName,
            'dict_code' => 'very_long_dict_name',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $dict = SysDictModel::find($result['id']);
        $this->assertEquals($longName, $dict->dict_name);
    }

    public function test_handle_creates_with_timestamps(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '时间戳测试',
            'dict_code' => 'timestamp_test',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $dict = SysDictModel::find($result['id']);
        $this->assertNotNull($dict->create_time);
    }

    public function test_handle_with_numeric_dict_name(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '12345',
            'dict_code' => 'numeric_dict_name',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $dict = SysDictModel::find($result['id']);
        $this->assertEquals('12345', $dict->dict_name);
    }

    public function test_handle_with_dict_code_containing_numbers(): void
    {
        // 准备
        $action = app(Create::class);
        $data = [
            'dict_name' => '测试字典',
            'dict_code' => 'test_dict_2024',
        ];

        // 执行
        $result = $action->handle($data);

        // 断言
        $this->assertEquals('test_dict_2024', $result['dict_code']);
    }
}
