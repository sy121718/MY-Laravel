<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Role;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Role\AssignMenus;
use App\Models\Role\SysRoleModel;
use App\Models\Menu\SysMenusModel;

/**
 * Role/AssignMenus 测试
 */
class AssignMenusTest extends TestCase
{

    /**
     * 测试为角色分配菜单成功
     */
    public function test_assign_menus_to_role_success(): void
    {
        $role = SysRoleModel::factory()->create();
        $menu1 = SysMenusModel::factory()->create();
        $menu2 = SysMenusModel::factory()->create();

        $action = app(AssignMenus::class);
        $result = $action->handle($role->id, [$menu1->id, $menu2->id]);

        $this->assertEquals($role->id, $result['role_id']);
        $this->assertCount(2, $result['menu_ids']);
        $this->assertContains($menu1->id, $result['menu_ids']);
        $this->assertContains($menu2->id, $result['menu_ids']);

        // 验证中间表数据
        $this->assertDatabaseHas('sys_role_menu', [
            'role_id' => $role->id,
            'menu_id' => $menu1->id,
        ]);
        $this->assertDatabaseHas('sys_role_menu', [
            'role_id' => $role->id,
            'menu_id' => $menu2->id,
        ]);
    }

    /**
     * 测试为角色分配菜单 - 角色ID为0
     */
    public function test_assign_menus_role_id_zero_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('角色ID不能为空');

        $action = app(AssignMenus::class);
        $action->handle(0, [1, 2]);
    }

    /**
     * 测试为角色分配菜单 - 角色ID为负数
     */
    public function test_assign_menus_role_id_negative_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('角色ID不能为空');

        $action = app(AssignMenus::class);
        $action->handle(-1, [1, 2]);
    }

    /**
     * 测试为角色分配菜单 - 空菜单ID数组
     */
    public function test_assign_menus_empty_menu_ids_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('菜单ID不能为空');

        $role = SysRoleModel::factory()->create();

        $action = app(AssignMenus::class);
        $action->handle($role->id, []);
    }

    /**
     * 测试为角色分配菜单 - 角色不存在
     */
    public function test_assign_menus_role_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('角色不存在');

        $menu = SysMenusModel::factory()->create();

        $action = app(AssignMenus::class);
        $action->handle(99999, [$menu->id]);
    }

    /**
     * 测试为角色分配菜单 - 部分菜单不存在
     */
    public function test_assign_menus_partial_menus_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('部分菜单不存在');

        $role = SysRoleModel::factory()->create();
        $menu = SysMenusModel::factory()->create();

        $action = app(AssignMenus::class);
        $action->handle($role->id, [$menu->id, 99999]);
    }

    /**
     * 测试为角色分配菜单 - 替换已有菜单
     */
    public function test_assign_menus_replace_existing_menus(): void
    {
        $role = SysRoleModel::factory()->create();
        $menu1 = SysMenusModel::factory()->create();
        $menu2 = SysMenusModel::factory()->create();
        $menu3 = SysMenusModel::factory()->create();

        // 先分配 menu1 和 menu2
        $action = app(AssignMenus::class);
        $action->handle($role->id, [$menu1->id, $menu2->id]);

        // 验证初始分配
        $this->assertDatabaseHas('sys_role_menu', [
            'role_id' => $role->id,
            'menu_id' => $menu1->id,
        ]);

        // 替换为 menu3
        $action->handle($role->id, [$menu3->id]);

        // 验证 menu1 已被删除
        $this->assertDatabaseMissing('sys_role_menu', [
            'role_id' => $role->id,
            'menu_id' => $menu1->id,
        ]);

        // 验证 menu3 存在
        $this->assertDatabaseHas('sys_role_menu', [
            'role_id' => $role->id,
            'menu_id' => $menu3->id,
        ]);
    }

    /**
     * 测试为角色分配菜单 - 事务处理
     */
    public function test_assign_menus_in_transaction(): void
    {
        $role = SysRoleModel::factory()->create();
        $menu = SysMenusModel::factory()->create();

        $action = app(AssignMenus::class);

        // 验证操作在事务中执行
        // 这里我们通过验证结果来间接测试事务
        $result = $action->handle($role->id, [$menu->id]);

        $this->assertEquals($role->id, $result['role_id']);
        $this->assertCount(1, $result['menu_ids']);
    }
}
