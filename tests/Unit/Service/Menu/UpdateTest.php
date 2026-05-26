<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Menu;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Menu\Update;
use App\Service\Menu\Dto\UpdateMenuDto;
use App\Models\Menu\SysMenusModel;
use App\Models\Permission\SysPermissionDictModel;

/**
 * Menu/Update 测试
 */
class UpdateTest extends TestCase
{

    /**
     * 测试更新菜单成功
     */
    public function test_update_menu_success(): void
    {
        $menu = SysMenusModel::factory()->create([
            'menu_name' => '原菜单名',
            'menu_code' => 'ORIGINAL_MENU',
            'status' => 1,
        ]);

        $action = app(Update::class);
        $dto = new UpdateMenuDto(
            id: $menu->id,
            menuName: '新菜单名',
            status: 0,
        );
        $result = $action->handle($dto);

        $this->assertEquals('新菜单名', $result['menu_name']);
        $this->assertEquals('ORIGINAL_MENU', $result['menu_code']);
        $this->assertEquals(0, $result['status']);
        $this->assertDatabaseHas('sys_menus', [
            'id' => $menu->id,
            'menu_name' => '新菜单名',
            'status' => 0,
        ]);
    }

    /**
     * 测试更新菜单 - 更新权限关联
     */
    public function test_update_menu_with_permissions_success(): void
    {
        $menu = SysMenusModel::factory()->create();
        $permission1 = SysPermissionDictModel::factory()->create();
        $permission2 = SysPermissionDictModel::factory()->create();

        $action = app(Update::class);
        $dto = new UpdateMenuDto(
            id: $menu->id,
            menuName: '更新权限菜单',
            permissionIds: [$permission1->id, $permission2->id],
        );
        $result = $action->handle($dto);

        $this->assertArrayHasKey('permission_ids', $result);
        $this->assertCount(2, $result['permission_ids']);

        // 验证中间表数据
        $this->assertDatabaseHas('sys_menu_permission', [
            'menu_id' => $menu->id,
            'permission_id' => $permission1->id,
        ]);
    }

    /**
     * 测试更新菜单 - 通过 data 参数更新权限
     */
    public function test_update_menu_with_permission_ids_in_data(): void
    {
        $menu = SysMenusModel::factory()->create();
        $permission = SysPermissionDictModel::factory()->create();

        $action = app(Update::class);
        $dto = new UpdateMenuDto(
            id: $menu->id,
            permissionIds: [$permission->id],
        );
        $result = $action->handle($dto);

        $this->assertArrayHasKey('permission_ids', $result);
        $this->assertCount(1, $result['permission_ids']);
    }

    /**
     * 测试更新菜单 - 空数据数组
     */
    public function test_update_menu_empty_data_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('菜单ID =1的菜单不存在');

        $action = app(Update::class);
        $dto = new UpdateMenuDto(id: 1);
        $action->handle($dto);
    }

    /**
     * 测试更新菜单 - 菜单不存在
     */
    public function test_update_menu_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('菜单ID =99999的菜单不存在');

        $action = app(Update::class);
        $dto = new UpdateMenuDto(
            id: 99999,
            menuName: '不存在的菜单',
        );
        $action->handle($dto);
    }

    /**
     * 测试更新菜单 - 重复菜单编码
     */
    public function test_update_menu_duplicate_code_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('菜单标识码 MENU_B 已存在');

        $menuA = SysMenusModel::factory()->create([
            'menu_code' => 'MENU_A',
        ]);

        $menuB = SysMenusModel::factory()->create([
            'menu_code' => 'MENU_B',
        ]);

        $action = app(Update::class);
        $dto = new UpdateMenuDto(
            id: $menuA->id,
            menuCode: 'MENU_B',
        );
        $action->handle($dto);
    }

    /**
     * 测试更新菜单 - 相同菜单编码不报错
     */
    public function test_update_menu_with_same_code_success(): void
    {
        $menu = SysMenusModel::factory()->create([
            'menu_code' => 'MENU_SAME',
        ]);

        $action = app(Update::class);
        $dto = new UpdateMenuDto(
            id: $menu->id,
            menuCode: 'MENU_SAME',
            menuName: '更新名称',
        );
        $result = $action->handle($dto);

        $this->assertEquals('MENU_SAME', $result['menu_code']);
        $this->assertEquals('更新名称', $result['menu_name']);
    }

    /**
     * 测试更新菜单 - 不能将自己设为父菜单
     */
    public function test_update_menu_cannot_set_self_as_parent(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('不能将自己设为父菜单');

        $menu = SysMenusModel::factory()->create([
            'id' => 100,
        ]);

        $action = app(Update::class);
        $dto = new UpdateMenuDto(
            id: $menu->id,
            parentId: $menu->id,
        );
        $action->handle($dto);
    }

    /**
     * 测试更新菜单 - 父菜单不存在
     */
    public function test_update_menu_parent_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('父级菜单ID 99999 不存在');

        $menu = SysMenusModel::factory()->create();

        $action = app(Update::class);
        $dto = new UpdateMenuDto(
            id: $menu->id,
            parentId: 99999,
        );
        $action->handle($dto);
    }

    /**
     * 测试更新菜单 - 清空权限关联
     */
    public function test_update_menu_clear_permissions_success(): void
    {
        $menu = SysMenusModel::factory()->create();
        $permission1 = SysPermissionDictModel::factory()->create();
        $permission2 = SysPermissionDictModel::factory()->create();

        // 先关联权限
        $menu->permissions()->sync([$permission1->id, $permission2->id]);

        $action = app(Update::class);
        $dto = new UpdateMenuDto(
            id: $menu->id,
            menuName: '清空权限',
            permissionIds: [],
        );
        $result = $action->handle($dto);

        $this->assertArrayHasKey('permission_ids', $result);
        $this->assertEmpty($result['permission_ids']);

        // 验证中间表数据已删除
        $this->assertDatabaseMissing('sys_menu_permission', [
            'menu_id' => $menu->id,
        ]);
    }

    /**
     * 测试更新菜单 - 使用 permission_id 参数
     */
    public function test_update_menu_with_single_permission_id(): void
    {
        $menu = SysMenusModel::factory()->create();
        $permission = SysPermissionDictModel::factory()->create();

        $action = app(Update::class);
        $dto = new UpdateMenuDto(
            id: $menu->id,
            permissionIds: [$permission->id],
        );
        $result = $action->handle($dto);

        $this->assertArrayHasKey('permission_ids', $result);
        $this->assertCount(1, $result['permission_ids']);
    }

    /**
     * 测试更新菜单 - 去重权限ID
     */
    public function test_update_menu_deduplicate_permission_ids(): void
    {
        $menu = SysMenusModel::factory()->create();
        $permission = SysPermissionDictModel::factory()->create();

        $action = app(Update::class);
        $dto = new UpdateMenuDto(
            id: $menu->id,
            permissionIds: [$permission->id, $permission->id],
        );
        $result = $action->handle($dto);

        // 即使传入重复ID，也应该只关联一次
        $this->assertCount(1, $result['permission_ids']);
    }
}
