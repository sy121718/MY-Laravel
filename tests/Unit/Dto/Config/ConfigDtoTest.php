<?php
declare(strict_types=1);

namespace Tests\Unit\Dto\Config;

use App\Service\Config\Dto\CreateConfigDto;
use App\Service\Config\Dto\UpdateConfigDto;
use Tests\TestCase;

/**
 * Config DTO 测试
 */
class ConfigDtoTest extends TestCase
{
    public function test_create_config_dto_from_array(): void
    {
        $data = [
            'group_key' => 'test_group',
            'group_name' => 'Test Group',
            'config_data' => ['key' => 'value'],
            'remark' => 'Test remark',
            'status' => 1,
        ];

        $dto = CreateConfigDto::fromArray($data);

        $this->assertEquals('test_group', $dto->groupKey);
        $this->assertEquals('Test Group', $dto->groupName);
        $this->assertEquals(['key' => 'value'], $dto->configData);
        $this->assertEquals('Test remark', $dto->remark);
        $this->assertEquals(1, $dto->status);
    }

    public function test_create_config_dto_with_defaults(): void
    {
        $data = [
            'group_key' => 'simple_group',
            'group_name' => 'Simple Group',
        ];

        $dto = CreateConfigDto::fromArray($data);

        $this->assertEquals('simple_group', $dto->groupKey);
        $this->assertEquals('Simple Group', $dto->groupName);
        $this->assertEquals([], $dto->configData);
        $this->assertEquals(1, $dto->status);
        $this->assertNull($dto->remark);
    }

    public function test_create_config_dto_empty_config_data(): void
    {
        $data = [
            'group_key' => 'empty_group',
            'group_name' => 'Empty Group',
            'config_data' => [],
        ];

        $dto = CreateConfigDto::fromArray($data);

        $this->assertIsArray($dto->configData);
        $this->assertEmpty($dto->configData);
    }

    public function test_update_config_dto_from_array(): void
    {
        $data = [
            'id' => 1,
            'group_key' => 'updated_group',
            'group_name' => 'Updated Group',
            'status' => 0,
        ];

        $dto = UpdateConfigDto::fromArray($data);

        $this->assertEquals(1, $dto->id);
        $this->assertEquals('updated_group', $dto->groupKey);
        $this->assertEquals('Updated Group', $dto->groupName);
        $this->assertEquals(0, $dto->status);
    }

    public function test_update_config_dto_partial_update(): void
    {
        $data = [
            'id' => 1,
            'config_data' => ['new_key' => 'new_value'],
        ];

        $dto = UpdateConfigDto::fromArray($data);

        $this->assertEquals(1, $dto->id);
        $this->assertNull($dto->groupKey);
        $this->assertNull($dto->groupName);
        $this->assertEquals(['new_key' => 'new_value'], $dto->configData);
    }

    public function test_update_config_dto_to_array(): void
    {
        $dto = new UpdateConfigDto(
            id: 1,
            groupKey: 'array_test',
            groupName: 'Array Test',
            configData: ['test' => 'data'],
            status: 1
        );

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals(1, $array['id']);
        $this->assertEquals('array_test', $array['groupKey']);
        $this->assertEquals('Array Test', $array['groupName']);
        $this->assertEquals(['test' => 'data'], $array['configData']);
    }
}
