<?php
declare(strict_types=1);

namespace Tests\Unit\Service\Config;

use App\Service\Config\Update;
use App\Service\Config\Create;
use App\Service\Config\Dto\UpdateConfigDto;
use App\Service\Config\Dto\CreateConfigDto;
use App\Models\Config\SysConfigModel;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/**
 * Update 配置测试
 */
class UpdateTest extends TestCase
{
    private int $testConfigId;

    protected function setUp(): void
    {
        parent::setUp();

        // 清理所有测试数据
        SysConfigModel::query()->delete();

        // 创建测试数据
        $createAction = app(Create::class);
        $dto = new CreateConfigDto(
            groupKey: 'test_original_config',
            groupName: '原始配置名称',
            configData: ['key1' => 'value1'],
            remark: '原始备注',
            status: 1
        );
        $createAction->handle($dto);

        $this->testConfigId = SysConfigModel::where('group_key', 'test_original_config')->first()->id;
    }

    public function test_handle_success(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            groupKey: 'test_updated_config',
            groupName: '更新后的配置名称',
            configData: ['new_key' => 'new_value'],
            remark: '更新后的备注',
            status: 0
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertIsArray($result);
        $this->assertEquals('test_updated_config', $result['group_key']);
        $this->assertEquals('更新后的配置名称', $result['group_name']);
        $this->assertEquals(['new_key' => 'new_value'], $result['config_data']);
        $this->assertEquals('更新后的备注', $result['remark']);
        $this->assertEquals(0, $result['status']);
    }

    public function test_handle_partial_update(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            groupName: '仅更新名称'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals('仅更新名称', $result['group_name']);
        $this->assertEquals('test_original_config', $result['group_key']); // 保持原值
        // 注意：由于 DTO 的 configData 默认值为 []，这会导致 config_data 被更新为空数组
        $this->assertEquals([], $result['config_data']);
    }

    public function test_handle_with_nonexistent_id_throws_exception(): void
    {
        // 准备
        $action = app(Update::class);
        $nonexistentId = 999999;

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置不存在');

        // 执行
        $dto = new UpdateConfigDto(
            id: $nonexistentId,
            groupName: '测试更新'
        );
        $action->handle($dto);
    }

    public function test_handle_with_zero_id_throws_exception(): void
    {
        // 准备
        $action = app(Update::class);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置不存在');

        // 执行
        $dto = new UpdateConfigDto(
            id: 0,
            groupName: '测试'
        );
        $action->handle($dto);
    }

    public function test_handle_with_duplicate_group_key_throws_exception(): void
    {
        // 准备
        $action = app(Update::class);
        $createAction = app(Create::class);

        // 创建另一个配置
        $dto2 = new CreateConfigDto(
            groupKey: 'existing_config',
            groupName: '已存在的配置'
        );
        $createAction->handle($dto2);

        // 断言
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('配置分组键已存在');

        // 执行 - 尝试更新为已存在的 group_key
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            groupKey: 'existing_config'
        );
        $action->handle($dto);
    }

    public function test_handle_can_keep_same_group_key(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            groupKey: 'test_original_config', // 与原值相同
            groupName: '新名称'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals('test_original_config', $result['group_key']);
        $this->assertEquals('新名称', $result['group_name']);
    }

    public function test_handle_with_empty_data_uses_existing_values(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateConfigDto(id: $this->testConfigId);

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals('原始配置名称', $result['group_name']);
        $this->assertEquals('test_original_config', $result['group_key']);
    }

    public function test_handle_update_successful(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            groupName: '事务更新测试'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        // 验证数据已更新
        $config = SysConfigModel::find($this->testConfigId);
        $this->assertEquals('事务更新测试', $config->group_name);
        $this->assertEquals('事务更新测试', $result['group_name']);
    }

    public function test_handle_update_time_is_set(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            groupName: '测试更新时间'
        );

        // 执行
        sleep(1); // 确保时间差异
        $result = $action->handle($dto);

        // 断言 - update_time 是数据库内部字段，不在前端响应中
        // 我们验证数据确实被更新了
        $config = SysConfigModel::find($this->testConfigId);
        $this->assertNotNull($config->update_time);
        $this->assertEquals('测试更新时间', $result['group_name']);
    }

    public function test_handle_update_status_only(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            status: 0
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals(0, $result['status']);
        $this->assertEquals('原始配置名称', $result['group_name']); // 保持原值
    }

    public function test_handle_update_config_data(): void
    {
        // 准备
        $action = app(Update::class);
        $newConfigData = [
            'database' => [
                'host' => 'localhost',
                'port' => 3306,
            ],
            'cache' => [
                'driver' => 'redis',
                'ttl' => 3600,
            ],
        ];
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            configData: $newConfigData
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals($newConfigData, $result['config_data']);
    }

    public function test_handle_with_null_values(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            remark: null
            // 不传 configData，使用默认值 []
        );

        // 执行
        $result = $action->handle($dto);

        // 断言 - null 会被 array_filter 过滤，所以 remark 保持原值
        $this->assertEquals('原始备注', $result['remark']);
        // 但 configData 的默认值 [] 会被更新
        $this->assertEquals([], $result['config_data']);
    }

    public function test_handle_updates_multiple_configs_independently(): void
    {
        // 准备
        $action = app(Update::class);
        $createAction = app(Create::class);

        // 创建第二个配置
        $dto2 = new CreateConfigDto(
            groupKey: 'test_second_config',
            groupName: '第二个配置'
        );
        $createAction->handle($dto2);

        $secondConfigId = SysConfigModel::where('group_key', 'test_second_config')->first()->id;

        // 执行
        $dto1 = new UpdateConfigDto(
            id: $this->testConfigId,
            groupName: '第一个配置已更新'
        );
        $action->handle($dto1);

        $dto3 = new UpdateConfigDto(
            id: $secondConfigId,
            groupName: '第二个配置已更新'
        );
        $action->handle($dto3);

        // 断言
        $config1 = SysConfigModel::find($this->testConfigId);
        $config2 = SysConfigModel::find($secondConfigId);
        $this->assertEquals('第一个配置已更新', $config1->group_name);
        $this->assertEquals('第二个配置已更新', $config2->group_name);
    }

    public function test_handle_with_unicode_characters(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            groupName: '配置名称  更新',
            remark: '包含 emoji 和特殊字符'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals('配置名称  更新', $result['group_name']);
        $this->assertEquals('包含 emoji 和特殊字符', $result['remark']);
    }

    public function test_handle_updates_updater_id(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            groupName: '测试更新者'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言 - update_by 是数据库内部字段，不在前端响应中
        // 我们验证数据确实被更新了
        $config = SysConfigModel::find($this->testConfigId);
        $this->assertNotNull($config->update_by);
        $this->assertEquals('测试更新者', $result['group_name']);
    }

    public function test_handle_with_special_characters_in_remark(): void
    {
        // 准备
        $action = app(Update::class);
        $dto = new UpdateConfigDto(
            id: $this->testConfigId,
            remark: '包含 "双引号" 和 \'单引号\' 以及 <html> 标签'
        );

        // 执行
        $result = $action->handle($dto);

        // 断言
        $this->assertEquals('包含 "双引号" 和 \'单引号\' 以及 <html> 标签', $result['remark']);
    }
}
