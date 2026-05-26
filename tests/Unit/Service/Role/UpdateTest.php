<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Role;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Role\Update;
use App\Service\Role\Dto\UpdateRoleDto;
use App\Models\Role\SysRoleModel;
use App\Models\Menu\SysMenusModel;

/**
 * Role/Update 测试
 */
class UpdateTest extends TestCase
{

    /**
     * 测试更新角色成功
     */
    public function test_update_role_success(): void
    {
        $role = SysRoleModel::factory()->create([
            'role_name' => '原角色名',
            'role_code' => 'ORIGINAL_ROLE',
            'status' => 1,
        ]);

        $action = app(Update::class);
        $dto = new UpdateRoleDto(
            id: $role->id,
            roleName: '新角色名',
            status: 0
        );

        $result = $action->handle($dto);

        $this->assertEquals('新角色名', $result['role_name']);
        $this->assertEquals('ORIGINAL_ROLE', $result['role_code']);
        $this->assertEquals(0, $result['status']);
        $this->assertDatabaseHas('sys_role', [
            'id' => $role->id,
            'role_name' => '新角色名',
            'status' => 0,
        ]);
    }

    /**
     * 测试更新角色 - 更新菜单关联
     */
    public function test_update_role_with_menus_success(): void
    {
        $role = SysRoleModel::factory()->create();
        $menu1 = SysMenusModel::factory()->create();
        $menu2 = SysMenusModel::factory()->create();

        $action = app(Update::class);
        $dto = new UpdateRoleDto(
            id: $role->id,
            roleName: '更新菜单角色',
            menuIds: [$menu1->id, $menu2->id]
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('menu_ids', $result);
        $this->assertCount(2, $result['menu_ids']);
        $this->assertContains($menu1->id, $result['menu_ids']);
        $this->assertContains($menu2->id, $result['menu_ids']);

        // 验证中间表数据
        $this->assertDatabaseHas('sys_role_menu', [
            'role_id' => $role->id,
            'menu_id' => $menu1->id,
        ]);
    }

    /**
     * 测试更新角色 - 通过 data 参数更新菜单
     */
    public function test_update_role_with_menu_ids_in_data(): void
    {
        $role = SysRoleModel::factory()->create();
        $menu1 = SysMenusModel::factory()->create();

        $action = app(Update::class);
        $dto = new UpdateRoleDto(
            id: $role->id,
            menuIds: [$menu1->id]
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('menu_ids', $result);
        $this->assertCount(1, $result['menu_ids']);
        $this->assertContains($menu1->id, $result['menu_ids']);
    }

    /**
     * 测试更新角色 - 角色不存在
     */
    public function test_update_role_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('角色不存在');

        $action = app(Update::class);
        $dto = new UpdateRoleDto(
            id: 99999,
            roleName: '不存在的角色'
        );
        $action->handle($dto);
    }

    /**
     * 测试更新角色 - 重复角色编码
     */
    public function test_update_role_duplicate_code_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('角色标识 ROLE_B 已存在');

        $roleA = SysRoleModel::factory()->create([
            'role_code' => 'ROLE_A',
        ]);

        $roleB = SysRoleModel::factory()->create([
            'role_code' => 'ROLE_B',
        ]);

        $action = app(Update::class);
        $dto = new UpdateRoleDto(
            id: $roleA->id,
            roleCode: 'ROLE_B'
        );
        $action->handle($dto);
    }

    /**
     * 测试更新角色 - 相同角色编码不报错
     */
    public function test_update_role_with_same_code_success(): void
    {
        $role = SysRoleModel::factory()->create([
            'role_code' => 'ROLE_SAME',
        ]);

        $action = app(Update::class);
        $dto = new UpdateRoleDto(
            id: $role->id,
            roleCode: 'ROLE_SAME',
            roleName: '更新名称'
        );

        $result = $action->handle($dto);

        $this->assertEquals('ROLE_SAME', $result['role_code']);
        $this->assertEquals('更新名称', $result['role_name']);
    }

    /**
     * 测试更新角色 - 清空菜单关联
     */
    public function test_update_role_clear_menus_success(): void
    {
        $role = SysRoleModel::factory()->create();
        $menu1 = SysMenusModel::factory()->create();
        $menu2 = SysMenusModel::factory()->create();

        // 先关联菜单
        $role->menus()->sync([$menu1->id, $menu2->id]);

        $action = app(Update::class);
        $dto = new UpdateRoleDto(
            id: $role->id,
            menuIds: []
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('menu_ids', $result);
        $this->assertEmpty($result['menu_ids']);

        // 验证中间表数据已删除
        $this->assertDatabaseMissing('sys_role_menu', [
            'role_id' => $role->id,
        ]);
    }
}
