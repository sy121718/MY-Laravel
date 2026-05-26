<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Config;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Config\Create;
use App\Service\Config\GetList;
use App\Service\Config\GetInfo;
use App\Service\Config\Update;
use App\Service\Config\Delete;
use App\Models\Config\SysConfigModel;
use App\Service\Config\Dto\CreateConfigDto;
use App\Service\Config\Dto\UpdateConfigDto;
use Illuminate\Support\Facades\DB;

/**
 * 系统配置单元测试
 */
class ConfigTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        // 清理所有测试数据，避免 group_key 冲突
        SysConfigModel::query()->delete();
    }

    /**
     * 测试创建配置
     */
    public function test_create_config_success(): void
    {
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_config',
            groupName: '测试配置',
            configData: ['key1' => 'value1', 'key2' => 'value2'],
            remark: '测试备注',
            status: 1
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('group_key', $result);
        $this->assertEquals('test_config', $result['group_key']);
        $this->assertDatabaseHas('sys_config', [
            'group_key' => 'test_config',
            'group_name' => '测试配置',
        ]);
    }

    /**
     * 测试创建配置 - 重复键名
     */
    public function test_create_config_duplicate_key_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置分组键已存在');

        // 先创建一个配置
        SysConfigModel::factory()->create([
            'group_key' => 'test_config',
            'group_name' => '测试配置',
        ]);

        // 模拟登录用户

        // 尝试创建重复键名
        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_config',
            groupName: '测试配置2',
            status: 1
        );
        $action->handle($dto);
    }

    /**
     * 测试创建配置 - 缺少必填字段
     */
    public function test_create_config_missing_required_field_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置分组键不能为空');

        $action = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: '',
            groupName: '测试配置',
            status: 1
        );
        $action->handle($dto);
    }

    /**
     * 测试获取配置列表
     */
    public function test_get_config_list_success(): void
    {
        // 创建测试数据
        SysConfigModel::factory()->count(3)->create([
            'status' => 1,
        ]);

        $action = app(GetList::class);
        $result = $action->handle(['page' => 1, 'limit' => 10]);

        $this->assertTrue($result->total() >= 3);
        $this->assertEquals(10, $result->perPage());
    }

    /**
     * 测试获取配置列表 - 带搜索
     */
    public function test_get_config_list_with_search(): void
    {
        SysConfigModel::factory()->create([
            'group_key' => 'search_test',
            'group_name' => '搜索测试配置',
            'status' => 1,
        ]);

        SysConfigModel::factory()->create([
            'group_key' => 'other',
            'group_name' => '其他配置',
            'status' => 1,
        ]);

        $action = app(GetList::class);
        $result = $action->handle(['search' => '搜索']);

        $this->assertTrue($result->total() >= 1);
    }

    /**
     * 测试获取配置详情
     */
    public function test_get_config_info_success(): void
    {
        $config = SysConfigModel::factory()->create([
            'group_key' => 'info_test',
            'group_name' => '详情测试',
            'status' => 1,
        ]);

        $action = app(GetInfo::class);
        $result = $action->handle($config->id);

        $this->assertEquals($config->id, $result['id']);
        $this->assertEquals('info_test', $result['group_key']);
    }

    /**
     * 测试获取配置详情 - 不存在
     */
    public function test_get_config_info_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置不存在');

        $action = app(GetInfo::class);
        $action->handle(99999);
    }

    /**
     * 测试更新配置
     */
    public function test_update_config_success(): void
    {
        $config = SysConfigModel::factory()->create([
            'group_key' => 'update_test',
            'group_name' => '更新前',
            'status' => 1,
        ]);


        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $config->id,
            groupName: '更新后',
            status: 0
        );
        $result = $action->handle($dto);

        $this->assertEquals('更新后', $result['group_name']);
        $this->assertDatabaseHas('sys_config', [
            'id' => $config->id,
            'group_name' => '更新后',
            'status' => 0,
        ]);
    }

    /**
     * 测试更新配置 - 重复键名
     */
    public function test_update_config_duplicate_key_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置分组键已存在');

        $config1 = SysConfigModel::factory()->create([
            'group_key' => 'config1',
            'group_name' => '配置1',
        ]);

        $config2 = SysConfigModel::factory()->create([
            'group_key' => 'config2',
            'group_name' => '配置2',
        ]);


        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $config2->id,
            groupKey: 'config1'
        );
        $action->handle($dto);
    }

    /**
     * 测试删除配置
     */
    public function test_delete_config_success(): void
    {
        $config = SysConfigModel::factory()->create([
            'group_key' => 'delete_test',
            'group_name' => '删除测试',
        ]);

        $action = app(Delete::class);
        $result = $action->handle($config->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('sys_config', [
            'id' => $config->id,
        ]);
    }

    /**
     * 测试删除配置 - 不存在
     */
    public function test_delete_config_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置不存在');

        $action = app(Delete::class);
        $action->handle(99999);
    }
}
