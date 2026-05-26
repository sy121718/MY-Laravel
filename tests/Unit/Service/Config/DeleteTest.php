<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Config;

use App\Service\Config\Delete;
use App\Service\Config\Create;
use App\Service\Config\Dto\CreateConfigDto;
use App\Models\Config\SysConfigModel;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * Delete 配置测试
 */
class DeleteTest extends TestCase
{
    private int $testConfigId;

    protected function setUp(): void
    {
        parent::setUp();

        // 清理测试数据
        SysConfigModel::where('group_key', 'like', 'test_%')->delete();

        // 创建测试数据
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_delete_config',
            groupName: '待删除配置',
            configData: ['key' => 'value'],
            remark: '用于删除测试',
            status: 1,
        );
        $createAction->handle($dto);

        $this->testConfigId = SysConfigModel::where('group_key', 'test_delete_config')->first()->id;
    }

    public function test_handle_success(): void
    {
        // 准备
        $action = app(Delete::class);

        // 断言 - 验证配置存在
        $this->assertDatabaseHas('sys_config', [
            'id' => $this->testConfigId,
        ]);

        // 执行
        $result = $action->handle($this->testConfigId);

        // 断言
        $this->assertTrue($result);
        $this->assertDatabaseMissing('sys_config', [
            'id' => $this->testConfigId,
        ]);
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        // 准备
        $action = app(Delete::class);
        $nonexistentId = 999999;

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置不存在');

        // 执行
        $action->handle($nonexistentId);
    }

    public function test_handle_with_zero_id_throws_exception(): void
    {
        // 准备
        $action = app(Delete::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置不存在');

        // 执行
        $action->handle(0);
    }

    public function test_handle_with_negative_id_throws_exception(): void
    {
        // 准备
        $action = app(Delete::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置不存在');

        // 执行
        $action->handle(-1);
    }

    public function test_handle_deletion_successful(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_deletion_config',
            groupName: '待删除配置',
            configData: ['key' => 'value'],
            remark: '用于删除测试',
            status: 1,
        );
        $createAction->handle($dto);
        $configId = SysConfigModel::where('group_key', 'test_deletion_config')->first()->id;

        $action = app(Delete::class);

        // 执行
        $result = $action->handle($configId);

        // 断言 - 验证删除成功
        $this->assertTrue($result);
        $this->assertDatabaseMissing('sys_config', [
            'id' => $configId,
        ]);
    }

    public function test_handle_can_delete_multiple_configs(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        // 创建多个配置
        $dto1 = new CreateConfigDto(
            groupKey: 'test_config_1',
            groupName: '配置1',
        );
        $result1 = $createAction->handle($dto1);

        $dto2 = new CreateConfigDto(
            groupKey: 'test_config_2',
            groupName: '配置2',
        );
        $result2 = $createAction->handle($dto2);

        $dto3 = new CreateConfigDto(
            groupKey: 'test_config_3',
            groupName: '配置3',
        );
        $result3 = $createAction->handle($dto3);

        $configId1 = SysConfigModel::where('group_key', 'test_config_1')->first()->id;
        $configId2 = SysConfigModel::where('group_key', 'test_config_2')->first()->id;
        $configId3 = SysConfigModel::where('group_key', 'test_config_3')->first()->id;

        // 执行
        $action->handle($configId1);
        $action->handle($configId2);
        $action->handle($configId3);

        // 断言
        $this->assertDatabaseMissing('sys_config', ['id' => $configId1]);
        $this->assertDatabaseMissing('sys_config', ['id' => $configId2]);
        $this->assertDatabaseMissing('sys_config', ['id' => $configId3]);
    }

    public function test_handle_deleting_inactive_config(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        $dto = new CreateConfigDto(
            groupKey: 'test_disabled_config',
            groupName: '禁用的配置',
            status: 0,
        );
        $createAction->handle($dto);

        $configId = SysConfigModel::where('group_key', 'test_disabled_config')->first()->id;

        // 执行
        $deleteResult = $action->handle($configId);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_config', [
            'id' => $configId,
            'group_key' => 'test_disabled_config',
        ]);
    }

    public function test_handle_deleting_config_with_complex_data(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        $complexData = [
            'level1' => [
                'level2' => [
                    'level3' => 'deep_value',
                ],
            ],
            'array' => [1, 2, 3],
            'boolean' => true,
            'null' => null,
        ];

        $dto = new CreateConfigDto(
            groupKey: 'test_complex_config',
            groupName: '复杂配置',
            configData: $complexData,
        );
        $createAction->handle($dto);

        $configId = SysConfigModel::where('group_key', 'test_complex_config')->first()->id;

        // 执行
        $deleteResult = $action->handle($configId);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_config', [
            'id' => $configId,
        ]);
    }

    public function test_handle_idempotent(): void
    {
        // 准备
        $action = app(Delete::class);

        // 执行 - 第一次删除
        $action->handle($this->testConfigId);

        // 断言 - 验证已删除
        $this->assertDatabaseMissing('sys_config', [
            'id' => $this->testConfigId,
        ]);

        // 尝试再次删除应该抛出异常
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置不存在');
        $action->handle($this->testConfigId);
    }

    public function test_handle_returns_bool(): void
    {
        // 准备
        $action = app(Delete::class);

        // 执行
        $result = $action->handle($this->testConfigId);

        // 断言
        $this->assertIsBool($result);
        $this->assertTrue($result);
    }

    public function test_handle_deleting_config_with_unicode(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        $dto = new CreateConfigDto(
            groupKey: 'test_unicode_config',
            groupName: 'Unicode 配置 ',
            remark: '包含特殊字符',
        );
        $createAction->handle($dto);

        $configId = SysConfigModel::where('group_key', 'test_unicode_config')->first()->id;

        // 执行
        $deleteResult = $action->handle($configId);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_config', [
            'id' => $configId,
        ]);
    }

    public function test_handle_deleting_config_with_empty_data(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        $dto = new CreateConfigDto(
            groupKey: 'test_empty_config',
            groupName: '空数据配置',
            configData: [],
        );
        $createAction->handle($dto);

        $configId = SysConfigModel::where('group_key', 'test_empty_config')->first()->id;

        // 执行
        $deleteResult = $action->handle($configId);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_config', [
            'id' => $configId,
        ]);
    }

    public function test_handle_deleting_config_with_long_remark(): void
    {
        // 准备
        $action = app(Delete::class);
        $createAction = app(Create::class);

        // remark 字段限制为 varchar(500)，创建接近但不超过限制的备注
        $longRemark = str_repeat('这是一个很长的备注内容。', 30); // 约 300 字符

        $dto = new CreateConfigDto(
            groupKey: 'test_long_remark_config',
            groupName: '长备注配置',
            remark: $longRemark,
        );
        $createAction->handle($dto);

        $configId = SysConfigModel::where('group_key', 'test_long_remark_config')->first()->id;

        // 执行
        $deleteResult = $action->handle($configId);

        // 断言
        $this->assertTrue($deleteResult);
        $this->assertDatabaseMissing('sys_config', [
            'id' => $configId,
        ]);
    }
}
