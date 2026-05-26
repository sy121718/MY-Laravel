<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Config;

use App\Service\Config\Get;
use App\Service\Config\Create;
use App\Service\Config\Dto\CreateConfigDto;
use App\Models\Config\SysConfigModel;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * Get 配置测试
 */
class GetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // 清理测试数据
        SysConfigModel::where('group_key', 'like', 'test_%')->delete();
    }

    public function test_handle_returns_config_data_by_group_key(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_site_config',
            groupName: '站点配置',
            configData: [
                'site_name' => '测试站点',
                'site_url' => 'https://example.com',
                'timezone' => 'Asia/Shanghai',
            ],
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(Get::class);

        // 执行
        $result = $action->handle('test_site_config');

        // 断言
        $this->assertIsArray($result);
        $this->assertEquals('测试站点', $result['site_name']);
        $this->assertEquals('https://example.com', $result['site_url']);
        $this->assertEquals('Asia/Shanghai', $result['timezone']);
    }

    public function test_handle_returns_specific_config_key(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_database_config',
            groupName: '数据库配置',
            configData: [
                'host' => 'localhost',
                'port' => 3306,
                'database' => 'test_db',
            ],
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(Get::class);

        // 执行
        $result = $action->handle('test_database_config', 'host');

        // 断言
        $this->assertEquals('localhost', $result);
    }

    public function test_handle_with_nonexistent_group_key_returns_default(): void
    {
        // 准备
        $action = app(Get::class);
        $default = 'default_value';

        // 执行
        $result = $action->handle('nonexistent_config', null, $default);

        // 断言
        $this->assertEquals($default, $result);
    }

    public function test_handle_with_nonexistent_config_key_returns_default(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_partial_config',
            groupName: '部分配置',
            configData: [
                'existing_key' => 'value',
            ],
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(Get::class);
        $default = 'default_value';

        // 执行
        $result = $action->handle('test_partial_config', 'nonexistent_key', $default);

        // 断言
        $this->assertEquals($default, $result);
    }

    public function test_handle_with_inactive_status_returns_default(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_inactive_config',
            groupName: '禁用配置',
            configData: [
                'key' => 'value',
            ],
            status: 0,
        );
        $createAction->handle($dto);

        $action = app(Get::class);

        // 执行
        $result = $action->handle('test_inactive_config', null, 'default');

        // 断言
        $this->assertEquals('default', $result);
    }

    public function test_handle_with_nested_config_data(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_nested_config',
            groupName: '嵌套配置',
            configData: [
                'database' => [
                    'mysql' => [
                        'host' => 'localhost',
                        'port' => 3306,
                    ],
                    'redis' => [
                        'host' => '127.0.0.1',
                        'port' => 6379,
                    ],
                ],
            ],
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(Get::class);

        // 执行
        $result = $action->handle('test_nested_config');

        // 断言
        $this->assertIsArray($result);
        $this->assertArrayHasKey('database', $result);
        $this->assertIsArray($result['database']['mysql']);
        $this->assertEquals('localhost', $result['database']['mysql']['host']);
    }

    public function test_handle_with_empty_config_data(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_empty_config',
            groupName: '空配置',
            configData: [],
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(Get::class);

        // 执行
        $result = $action->handle('test_empty_config');

        // 断言
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function test_handle_with_array_value_in_config(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_array_config',
            groupName: '数组配置',
            configData: [
                'allowed_ips' => ['127.0.0.1', '192.168.1.1'],
                'permissions' => ['read', 'write', 'delete'],
            ],
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(Get::class);

        // 执行
        $result = $action->handle('test_array_config', 'allowed_ips');

        // 断言
        $this->assertIsArray($result);
        $this->assertEquals(['127.0.0.1', '192.168.1.1'], $result);
    }

    public function test_handle_with_boolean_value(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_boolean_config',
            groupName: '布尔配置',
            configData: [
                'enabled' => true,
                'debug_mode' => false,
            ],
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(Get::class);

        // 执行
        $result1 = $action->handle('test_boolean_config', 'enabled');
        $result2 = $action->handle('test_boolean_config', 'debug_mode');

        // 断言
        $this->assertTrue($result1);
        $this->assertFalse($result2);
    }

    public function test_handle_with_null_default_value(): void
    {
        // 准备
        $action = app(Get::class);

        // 执行
        $result = $action->handle('nonexistent_config', null, null);

        // 断言
        $this->assertNull($result);
    }

    public function test_handle_with_numeric_values(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_numeric_config',
            groupName: '数字配置',
            configData: [
                'timeout' => 30,
                'max_connections' => 100,
                'retry_count' => 3,
            ],
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(Get::class);

        // 执行
        $result = $action->handle('test_numeric_config', 'timeout');

        // 断言
        $this->assertEquals(30, $result);
        $this->assertIsInt($result);
    }

    public function test_handle_with_special_characters_in_values(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_special_chars_config',
            groupName: '特殊字符配置',
            configData: [
                'email' => 'test@example.com',
                'url' => 'https://example.com?param=value&other=123',
                'json_string' => '{"key": "value"}',
            ],
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(Get::class);

        // 执行
        $result = $action->handle('test_special_chars_config');

        // 断言
        $this->assertEquals('test@example.com', $result['email']);
        $this->assertEquals('https://example.com?param=value&other=123', $result['url']);
        $this->assertEquals('{"key": "value"}', $result['json_string']);
    }

    public function test_handle_idempotent(): void
    {
        // 准备
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_idempotent_config',
            groupName: '幂等测试',
            configData: ['key' => 'value'],
            status: 1,
        );
        $createAction->handle($dto);

        $action = app(Get::class);

        // 执行
        $result1 = $action->handle('test_idempotent_config');
        $result2 = $action->handle('test_idempotent_config');

        // 断言
        $this->assertEquals($result1, $result2);
    }
}
