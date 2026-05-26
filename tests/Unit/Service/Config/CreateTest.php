<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Config;

use App\Service\Config\Create;
use App\Service\Config\Dto\CreateConfigDto;
use App\Models\Config\SysConfigModel;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * Create 配置测试
 */
class CreateTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        // 清理所有测试数据，避免 group_key 冲突
        SysConfigModel::query()->delete();
    }

    public function test_handle_success(): void
    {
        // 准备
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_config',
            groupName: '测试配置',
            configData: [
                'key1' => 'value1',
                'key2' => 'value2',
            ],
            remark: '这是一个测试配置',
            status: 1
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertIsArray($result);
        $this->assertArrayHasKey('group_key', $result);
        $this->assertEquals('test_config', $result['group_key']);

        // 验证数据库中存在该记录
        $this->assertDatabaseHas('sys_config', [
            'group_key' => 'test_config',
            'group_name' => '测试配置',
        ]);
    }

    public function test_handle_with_minimal_data(): void
    {
        // 准备
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'minimal_config',
            groupName: '最小配置'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertIsArray($result);
        $this->assertEquals('minimal_config', $result['group_key']);

        // 验证默认值
        $config = SysConfigModel::where('group_key', 'minimal_config')->first();
        $this->assertEquals(1, $config->status);
        $this->assertIsArray($config->config_data);
        $this->assertEmpty($config->config_data);
    }

    public function test_handle_with_empty_group_key_throws_exception(): void
    {
        // 准备
        $action = app(Create::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置分组键不能为空');

        // 执行
        $dto = new CreateConfigDto(
            groupKey: '',
            groupName: '测试配置'
        );
        $action->handle($dto);
    }

    public function test_handle_with_missing_group_key_throws_exception(): void
    {
        // 准备
        $action = app(Create::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置分组键不能为空');

        // 执行
        $dto = new CreateConfigDto(
            groupKey: '',
            groupName: '测试配置'
        );
        $action->handle($dto);
    }

    public function test_handle_with_empty_group_name_throws_exception(): void
    {
        // 准备
        $action = app(Create::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置分组名称不能为空');

        // 执行
        $dto = new CreateConfigDto(
            groupKey: 'test_config',
            groupName: ''
        );
        $action->handle($dto);
    }

    public function test_handle_with_duplicate_group_key_throws_exception(): void
    {
        // 准备
        $action = app(Create::class);

        // 先创建一个配置
        $dto1 = new CreateConfigDto(
            groupKey: 'duplicate_key',
            groupName: '第一个配置'
        );
        $action->handle($dto1);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置分组键已存在');

        // 执行 - 尝试创建重复的 group_key
        $dto2 = new CreateConfigDto(
            groupKey: 'duplicate_key',
            groupName: '第二个配置'
        );
        $action->handle($dto2);
    }

    public function test_handle_with_nested_config_data(): void
    {
        // 准备
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'nested_config',
            groupName: '嵌套配置',
            configData: [
                'level1' => [
                    'level2' => [
                        'level3' => 'deep_value',
                    ],
                ],
                'array_data' => [1, 2, 3],
            ]
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals('nested_config', $result['group_key']);
        $config = SysConfigModel::where('group_key', 'nested_config')->first();
        $this->assertEquals(['level1' => ['level2' => ['level3' => 'deep_value']], 'array_data' => [1, 2, 3]], $config->config_data);
    }

    public function test_handle_creates_record_in_database(): void
    {
        // 准备
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'database_persist_config',
            groupName: '数据库持久化配置'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertArrayHasKey('group_key', $result);
        // 验证数据已创建到数据库
        $this->assertDatabaseHas('sys_config', [
            'group_key' => 'database_persist_config',
            'group_name' => '数据库持久化配置',
        ]);
    }

    public function test_handle_with_zero_status(): void
    {
        // 准备
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'disabled_config',
            groupName: '禁用配置',
            status: 0
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $config = SysConfigModel::where('group_key', 'disabled_config')->first();
        $this->assertEquals(0, $config->status);
    }

    public function test_handle_with_special_characters_in_group_key(): void
    {
        // 准备
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test.config_with-dots_and_underscores',
            groupName: '特殊字符配置键'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals('test.config_with-dots_and_underscores', $result['group_key']);
    }

    public function test_handle_with_unicode_in_group_name(): void
    {
        // 准备
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'unicode_config',
            groupName: '配置名称 测试 ',
            remark: '包含 emoji 和特殊字符'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $config = SysConfigModel::where('group_key', 'unicode_config')->first();
        $this->assertEquals('配置名称 测试 ', $config->group_name);
        $this->assertEquals('包含 emoji 和特殊字符', $config->remark);
    }

    public function test_handle_creates_with_creator_id(): void
    {
        // 准备
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'creator_test',
            groupName: '创建者测试'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $config = SysConfigModel::where('group_key', 'creator_test')->first();
        $this->assertNotNull($config->create_by);
        $this->assertIsInt($config->create_by);
    }

    public function test_handle_with_empty_config_data(): void
    {
        // 准备
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'empty_data_config',
            groupName: '空数据配置',
            configData: []
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $config = SysConfigModel::where('group_key', 'empty_data_config')->first();
        $this->assertIsArray($config->config_data);
        $this->assertEmpty($config->config_data);
    }

    public function test_handle_with_null_remark(): void
    {
        // 准备
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'null_remark_config',
            groupName: '无备注配置',
            remark: null
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $config = SysConfigModel::where('group_key', 'null_remark_config')->first();
        $this->assertNull($config->remark);
    }
}
