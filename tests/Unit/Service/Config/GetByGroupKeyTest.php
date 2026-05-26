<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Config;

use App\Service\Config\GetByGroupKey;
use App\Service\Config\Create;
use App\Service\Config\Dto\CreateConfigDto;
use App\Models\Config\SysConfigModel;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * GetByGroupKey 配置测试
 */
class GetByGroupKeyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // 清理所有测试数据
        SysConfigModel::query()->delete();
    }

    public function test_handle_returns_config_by_group_key(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_api_config',
            groupName: 'API配置',
            configData: [
                'api_key' => 'secret_key_123',
                'api_secret' => 'secret_value_456',
                'endpoint' => 'https://api.example.com',
            ],
            remark: 'API接口配置',
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(GetByGroupKey::class);

        // 执行
        $result = $action->handle('test_api_config');

        // 断言
        $this->assertIsArray($result);
        $this->assertEquals('test_api_config', $result['group_key']);
        $this->assertEquals('API配置', $result['group_name']);
        $this->assertEquals('API接口配置', $result['remark']);
        $this->assertEquals(1, $result['status']);
    }

    public function test_handle_with_nonexistent_group_key_returns_null(): void
    {
        // 准备
        $action = app(GetByGroupKey::class);

        // 执行
        $result = $action->handle('nonexistent_config');

        // 断言
        $this->assertNull($result);
    }

    public function test_handle_with_inactive_status_returns_null(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_inactive_config',
            groupName: '禁用配置',
            configData: ['key' => 'value'],
            status: 0,
        );
        $createAction->handle($dto);

        $action = app(GetByGroupKey::class);

        // 执行
        $result = $action->handle('test_inactive_config');

        // 断言
        $this->assertNull($result);
    }

    public function test_handle_returns_all_fields(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_full_fields_config',
            groupName: '完整字段配置',
            configData: ['test' => 'data'],
            remark: '测试备注',
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(GetByGroupKey::class);

        // 执行
        $result = $action->handle('test_full_fields_config');

        // 断言
        $expectedFields = [
            'id', 'group_key', 'group_name', 'config_data',
            'status', 'remark', 'create_time', 'update_time',
            'create_by', 'update_by'
        ];

        foreach ($expectedFields as $field) {
            $this->assertArrayHasKey($field, $result);
        }
    }

    public function test_handle_with_empty_config_data(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_empty_config',
            groupName: '空数据配置',
            configData: [],
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(GetByGroupKey::class);

        // 执行
        $result = $action->handle('test_empty_config');

        // 断言
        $this->assertIsArray($result);
        $this->assertArrayHasKey('config_data', $result);
        $this->assertIsArray($result['config_data']);
        $this->assertEmpty($result['config_data']);
    }

    public function test_handle_with_nested_config_data(): void
    {
        // 准备
        $createAction = app(Create::class);
        $nestedData = [
            'level1' => [
                'level2' => [
                    'level3' => 'deep_value',
                ],
                'array' => [1, 2, 3],
            ],
        ];

        $dto = new CreateConfigDto(
            groupKey: 'test_nested_config',
            groupName: '嵌套配置',
            configData: $nestedData,
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(GetByGroupKey::class);

        // 执行
        $result = $action->handle('test_nested_config');

        // 断言
        $this->assertEquals($nestedData, $result['config_data']);
    }

    public function test_handle_with_special_characters_in_group_key(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test.config-with.dots_and_underscores',
            groupName: '特殊字符配置键',
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(GetByGroupKey::class);

        // 执行
        $result = $action->handle('test.config-with.dots_and_underscores');

        // 断言
        $this->assertNotNull($result);
        $this->assertEquals('特殊字符配置键', $result['group_name']);
    }

    public function test_handle_with_unicode_in_group_name(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_unicode_config',
            groupName: '配置名称 测试 ',
            remark: '包含 emoji 和特殊字符',
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(GetByGroupKey::class);

        // 执行
        $result = $action->handle('test_unicode_config');

        // 断言
        $this->assertEquals('配置名称 测试 ', $result['group_name']);
        $this->assertEquals('包含 emoji 和特殊字符', $result['remark']);
    }

    public function test_handle_with_null_remark(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_no_remark_config',
            groupName: '无备注配置',
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(GetByGroupKey::class);

        // 执行
        $result = $action->handle('test_no_remark_config');

        // 断言
        $this->assertArrayHasKey('remark', $result);
        $this->assertNull($result['remark']);
    }

    public function test_handle_returns_timestamps(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_timestamp_config',
            groupName: '时间戳配置',
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(GetByGroupKey::class);

        // 执行
        $result = $action->handle('test_timestamp_config');

        // 断言
        $this->assertArrayHasKey('create_time', $result);
        $this->assertArrayHasKey('update_time', $result);
        $this->assertNotNull($result['create_time']);
    }

    public function test_handle_with_empty_string_group_key(): void
    {
        // 准备
        $action = app(GetByGroupKey::class);

        // 执行
        $result = $action->handle('');

        // 断言
        $this->assertNull($result);
    }

    public function test_handle_case_sensitive(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_CaseSensitive_config',
            groupName: '大小写敏感配置',
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(GetByGroupKey::class);

        // 执行
        $result1 = $action->handle('test_CaseSensitive_config');
        $result2 = $action->handle('test_casesensitive_config');

        // 断言
        // MySQL 默认不区分大小写，所以两个查询应该返回相同结果
        $this->assertNotNull($result1);
        $this->assertNotNull($result2);
        $this->assertEquals($result1['group_key'], $result2['group_key']);
    }

    public function test_handle_idempotent(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_idempotent_config',
            groupName: '幂等测试',
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(GetByGroupKey::class);

        // 执行
        $result1 = $action->handle('test_idempotent_config');
        $result2 = $action->handle('test_idempotent_config');

        // 断言
        $this->assertEquals($result1, $result2);
    }

    public function test_handle_with_active_status_only(): void
    {
        // 准备
        $createAction = app(Create::class);

        // 创建两个配置，一个启用一个禁用
        $dto1 = new CreateConfigDto(
            groupKey: 'test_active_config',
            groupName: '启用配置',
            status: 1,
        );
        $createAction->handle($dto1);

        $dto2 = new CreateConfigDto(
            groupKey: 'test_disabled_config',
            groupName: '禁用配置',
            status: 0,
        );
        $createAction->handle($dto2);

        $action = app(GetByGroupKey::class);

        // 执行
        $result1 = $action->handle('test_active_config');
        $result2 = $action->handle('test_disabled_config');

        // 断言
        $this->assertNotNull($result1);
        $this->assertNull($result2);
    }
}
