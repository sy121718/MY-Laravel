<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Menu;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Menu\Create;
use App\Service\Menu\Dto\CreateMenuDto;
use App\Models\Menu\SysMenusModel;
use App\Models\Permission\SysPermissionDictModel;
use Illuminate\Support\Facades\DB;

/**
 * Menu/Create 测试
 */
class CreateTest extends TestCase
{

    /**
     * 测试创建菜单成功
     */
    public function test_create_menu_success(): void
    {
        $action = app(Create::class);
        $dto = new CreateMenuDto(
            menuCode: 'MENU_TEST',
            menuName: '测试菜单',
            parentId: 0,
            type: 1,
            title: '测试标题',
            path: '/test',
            component: 'Test/index',
            icon: 'icon-test',
            sortOrder: 10,
            status: 1,
            isHidden: 0,
            isPublic: 0,
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertEquals('MENU_TEST', $result['menu_code']);
        $this->assertEquals('测试菜单', $result['menu_name']);
        $this->assertEquals(0, $result['parent_id']);
        $this->assertDatabaseHas('sys_menus', [
            'menu_code' => 'MENU_TEST',
            'menu_name' => '测试菜单',
        ]);
    }

    /**
     * 测试创建菜单 - 带权限关联
     */
    public function test_create_menu_with_permissions_success(): void
    {
        $permission1 = SysPermissionDictModel::factory()->create();
        $permission2 = SysPermissionDictModel::factory()->create();

        $action = app(Create::class);
        $dto = new CreateMenuDto(
            menuCode: 'MENU_WITH_PERM',
            menuName: '带权限菜单',
            permissionIds: [$permission1->id, $permission2->id],
            status: 1,
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('permission_ids', $result);
        $this->assertCount(2, $result['permission_ids']);

        // 验证中间表数据
        $this->assertDatabaseHas('sys_menu_permission', [
            'menu_id' => $result['id'],
            'permission_id' => $permission1->id,
        ]);
        $this->assertDatabaseHas('sys_menu_permission', [
            'menu_id' => $result['id'],
            'permission_id' => $permission2->id,
        ]);
    }

    /**
     * 测试创建菜单 - 使用 permission_id 参数
     */
    public function test_create_menu_with_single_permission_id(): void
    {
        $permission = SysPermissionDictModel::factory()->create();

        $action = app(Create::class);
        $dto = new CreateMenuDto(
            menuCode: 'MENU_SINGLE_PERM',
            menuName: '单权限菜单',
            permissionIds: [$permission->id],
            status: 1,
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('permission_ids', $result);
        $this->assertCount(1, $result['permission_ids']);
    }

    /**
     * 测试创建菜单 - 重复菜单编码
     */
    public function test_create_menu_duplicate_code_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('菜单标识码 MENU_DUP 已存在');

        SysMenusModel::factory()->create([
            'menu_code' => 'MENU_DUP',
        ]);

        $action = app(Create::class);
        $dto = new CreateMenuDto(
            menuCode: 'MENU_DUP',
            menuName: '重复编码菜单',
            status: 1,
        );
        $action->handle($dto);
    }

    /**
     * 测试创建菜单 - 父菜单不存在
     */
    public function test_create_menu_parent_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('父级菜单ID 99999 不存在');

        $action = app(Create::class);
        $dto = new CreateMenuDto(
            menuCode: 'MENU_CHILD',
            menuName: '子菜单',
            parentId: 99999,
            status: 1,
        );
        $action->handle($dto);
    }

    /**
     * 测试创建菜单 - 空权限数组
     */
    public function test_create_menu_with_empty_permissions(): void
    {
        $action = app(Create::class);
        $dto = new CreateMenuDto(
            menuCode: 'MENU_NO_PERM',
            menuName: '无权限菜单',
            permissionIds: [],
            status: 1,
        );

        $result = $action->handle($dto);

        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('permission_ids', $result);
        $this->assertEmpty($result['permission_ids']);
    }

    /**
     * 测试创建菜单 - 去重权限ID
     */
    public function test_create_menu_deduplicate_permission_ids(): void
    {
        $permission = SysPermissionDictModel::factory()->create();

        $action = app(Create::class);
        $dto = new CreateMenuDto(
            menuCode: 'MENU_DEDUP',
            menuName: '去重菜单',
            permissionIds: [$permission->id, $permission->id],
            status: 1,
        );

        $result = $action->handle($dto);

        // 即使传入重复ID，也应该只关联一次
        $this->assertCount(1, $result['permission_ids']);
    }

    /**
     * 测试创建菜单 - 事务回滚
     */
    public function test_create_menu_in_transaction(): void
    {
        $action = app(Create::class);

        // Create action 内部使用 DB::transaction 包装
        $dto = new CreateMenuDto(
            menuCode: 'MENU_TRANSACTION',
            menuName: '事务菜单',
            status: 1,
        );
        $result = $action->handle($dto);

        // 断言 - 创建成功
        $this->assertArrayHasKey('id', $result);
        $this->assertDatabaseHas('sys_menus', [
            'menu_code' => 'MENU_TRANSACTION',
        ]);

        // 清理测试数据
        SysMenusModel::destroy($result['id']);
    }
}
