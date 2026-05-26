<?php
declare(strict_types=1);

namespace Tests\Unit\Dto\Role;

use App\Service\Role\Dto\CreateRoleDto;
use App\Service\Role\Dto\UpdateRoleDto;
use Tests\TestCase;

/**
 * Role DTO 测试
 */
class RoleDtoTest extends TestCase
{
    public function test_create_role_dto_from_array(): void
    {
        $data = [
            'role_code' => 'TEST_ROLE',
            'role_name' => 'Test Role',
            'role_type' => '1',
            'data_scope' => 1,
            'sort_order' => 100,
            'status' => 1,
            'remark' => 'Test remark',
            'menu_ids' => [1, 2, 3],
        ];

        $dto = CreateRoleDto::fromArray($data);

        $this->assertEquals('TEST_ROLE', $dto->roleCode);
        $this->assertEquals('Test Role', $dto->roleName);
        $this->assertEquals('1', $dto->roleType);
        $this->assertEquals(1, $dto->dataScope);
        $this->assertEquals(100, $dto->sortOrder);
        $this->assertEquals(1, $dto->status);
        $this->assertEquals('Test remark', $dto->remark);
        $this->assertEquals([1, 2, 3], $dto->menuIds);
    }

    public function test_create_role_dto_with_defaults(): void
    {
        $data = [
            'role_code' => 'SIMPLE_ROLE',
            'role_name' => 'Simple Role',
        ];

        $dto = CreateRoleDto::fromArray($data);

        $this->assertEquals('SIMPLE_ROLE', $dto->roleCode);
        $this->assertEquals('Simple Role', $dto->roleName);
        $this->assertEquals('1', $dto->roleType); // 默认值
        $this->assertEquals([], $dto->menuIds); // 默认空数组
        $this->assertEquals(1, $dto->status); // 默认值
    }

    public function test_create_role_dto_empty_menu_ids(): void
    {
        $data = [
            'role_code' => 'EMPTY_MENU_ROLE',
            'role_name' => 'Empty Menu Role',
            'menu_ids' => [],
        ];

        $dto = CreateRoleDto::fromArray($data);

        $this->assertIsArray($dto->menuIds);
        $this->assertEmpty($dto->menuIds);
    }

    public function test_update_role_dto_from_array(): void
    {
        $data = [
            'id' => 1,
            'role_code' => 'UPDATED_ROLE',
            'role_name' => 'Updated Role',
            'status' => 0,
            'menu_ids' => [4, 5, 6],
        ];

        $dto = UpdateRoleDto::fromArray($data);

        $this->assertEquals(1, $dto->id);
        $this->assertEquals('UPDATED_ROLE', $dto->roleCode);
        $this->assertEquals('Updated Role', $dto->roleName);
        $this->assertEquals(0, $dto->status);
        $this->assertEquals([4, 5, 6], $dto->menuIds);
    }

    public function test_update_role_dto_partial_update(): void
    {
        $data = [
            'id' => 1,
            'role_name' => 'Partial Update',
        ];

        $dto = UpdateRoleDto::fromArray($data);

        $this->assertEquals(1, $dto->id);
        $this->assertNull($dto->roleCode);
        $this->assertEquals('Partial Update', $dto->roleName);
        $this->assertEquals([], $dto->menuIds);
    }

    public function test_update_role_dto_to_array(): void
    {
        $dto = new UpdateRoleDto(
            id: 1,
            roleCode: 'ARRAY_TEST',
            roleName: 'Array Test',
            roleType: '2',
            status: 1,
            menuIds: [10, 20]
        );

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals(1, $array['id']);
        $this->assertEquals('ARRAY_TEST', $array['roleCode']);
        $this->assertEquals('Array Test', $array['roleName']);
        $this->assertEquals('2', $array['roleType']);
        $this->assertEquals([10, 20], $array['menuIds']);
    }
}
