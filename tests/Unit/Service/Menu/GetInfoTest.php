<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Menu;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Menu\GetInfo;
use App\Models\Menu\SysMenusModel;
use App\Models\Permission\SysPermissionDictModel;
use App\Models\Admin\SysAdminModel;

/**
 * Menu/GetInfo 测试
 */
class GetInfoTest extends TestCase
{

    /**
     * 测试获取菜单详情成功
     */
    public function test_get_menu_info_success(): void
    {
        $menu = SysMenusModel::factory()->create([
            'menu_code' => 'MENU_INFO',
            'menu_name' => '详情菜单',
            'status' => 1,
        ]);

        $action = app(GetInfo::class);
        $result = $action->handle($menu->id);

        $this->assertEquals($menu->id, $result['id']);
        $this->assertEquals('MENU_INFO', $result['menu_code']);
        $this->assertEquals('详情菜单', $result['menu_name']);
        $this->assertArrayHasKey('status', $result);
    }

    /**
     * 测试获取菜单详情 - 带创建者信息
     */
    public function test_get_menu_info_with_creator(): void
    {
        $creator = SysAdminModel::factory()->create([
            'username' => 'test_creator',
        ]);

        $menu = SysMenusModel::factory()->create([
            'menu_code' => 'MENU_CREATOR',
            'create_by' => $creator->id,
            'status' => 1,
        ]);

        $action = app(GetInfo::class);
        $result = $action->handle($menu->id);

        $this->assertArrayHasKey('creator', $result);
        $this->assertNotNull($result['creator']);
        $this->assertEquals($creator->id, $result['creator']['id']);
        $this->assertEquals('test_creator', $result['creator']['username']);
    }

    /**
     * 测试获取菜单详情 - 带更新者信息
     */
    public function test_get_menu_info_with_updater(): void
    {
        $updater = SysAdminModel::factory()->create([
            'username' => 'test_updater',
        ]);

        $menu = SysMenusModel::factory()->create([
            'menu_code' => 'MENU_UPDATER',
            'update_by' => $updater->id,
            'status' => 1,
        ]);

        $action = app(GetInfo::class);
        $result = $action->handle($menu->id);

        $this->assertArrayHasKey('updater', $result);
        $this->assertNotNull($result['updater']);
        $this->assertEquals($updater->id, $result['updater']['id']);
        $this->assertEquals('test_updater', $result['updater']['username']);
    }

    /**
     * 测试获取菜单详情 - 带权限信息
     */
    public function test_get_menu_info_with_permissions(): void
    {
        $menu = SysMenusModel::factory()->create([
            'menu_code' => 'MENU_PERMS',
            'status' => 1,
        ]);

        $permission1 = SysPermissionDictModel::factory()->create([
            'perm_name' => '查看权限',
        ]);

        $permission2 = SysPermissionDictModel::factory()->create([
            'perm_name' => '编辑权限',
        ]);

        $menu->permissions()->attach([$permission1->id, $permission2->id]);

        $action = app(GetInfo::class);
        $result = $action->handle($menu->id);

        $this->assertArrayHasKey('permissions', $result);
        $this->assertCount(2, $result['permissions']);

        // 验证权限字段
        $this->assertArrayHasKey('id', $result['permissions'][0]);
        $this->assertArrayHasKey('perm_name', $result['permissions'][0]);
    }

    /**
     * 测试获取菜单详情 - 菜单不存在
     */
    public function test_get_menu_info_not_exists_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('菜单不存在');

        $action = app(GetInfo::class);
        $action->handle(99999);
    }

    /**
     * 测试获取菜单详情 - 带所有关联信息
     */
    public function test_get_menu_info_with_all_relations(): void
    {
        $creator = SysAdminModel::factory()->create([
            'username' => 'creator_user',
        ]);

        $updater = SysAdminModel::factory()->create([
            'username' => 'updater_user',
        ]);

        $menu = SysMenusModel::factory()->create([
            'menu_code' => 'MENU_ALL',
            'create_by' => $creator->id,
            'update_by' => $updater->id,
            'status' => 1,
        ]);

        $permission = SysPermissionDictModel::factory()->create([
            'perm_name' => '测试权限',
        ]);

        $menu->permissions()->attach($permission->id);

        $action = app(GetInfo::class);
        $result = $action->handle($menu->id);

        // 验证所有关联都已加载
        $this->assertArrayHasKey('creator', $result);
        $this->assertArrayHasKey('updater', $result);
        $this->assertArrayHasKey('permissions', $result);

        $this->assertEquals('creator_user', $result['creator']['username']);
        $this->assertEquals('updater_user', $result['updater']['username']);
        $this->assertCount(1, $result['permissions']);
    }

    /**
     * 测试获取菜单详情 - 无创建者和更新者
     */
    public function test_get_menu_info_without_creator_and_updater(): void
    {
        $menu = SysMenusModel::factory()->create([
            'menu_code' => 'MENU_NO_USER',
            'create_by' => null,
            'update_by' => null,
            'status' => 1,
        ]);

        $action = app(GetInfo::class);
        $result = $action->handle($menu->id);

        $this->assertArrayHasKey('creator', $result);
        $this->assertArrayHasKey('updater', $result);
        $this->assertNull($result['creator']);
        $this->assertNull($result['updater']);
    }

    /**
     * 测试获取菜单详情 - 无权限关联
     */
    public function test_get_menu_info_without_permissions(): void
    {
        $menu = SysMenusModel::factory()->create([
            'menu_code' => 'MENU_NO_PERM',
            'status' => 1,
        ]);

        $action = app(GetInfo::class);
        $result = $action->handle($menu->id);

        $this->assertArrayHasKey('permissions', $result);
        $this->assertIsArray($result['permissions']);
        $this->assertEmpty($result['permissions']);
    }

    /**
     * 测试获取菜单详情 - 字段完整性
     */
    public function test_get_menu_info_field_completeness(): void
    {
        $menu = SysMenusModel::factory()->create([
            'menu_code' => 'MENU_FIELDS',
            'menu_name' => '字段测试',
            'parent_id' => 0,
            'type' => 1, // 菜单类型：1=菜单
            'title' => '测试标题',
            'path' => '/test',
            'component' => 'Test/index',
            'icon' => 'icon-test',
            'sort_order' => 10,
            'status' => 1,
            'is_hidden' => 0,
            'is_public' => 0,
        ]);

        $action = app(GetInfo::class);
        $result = $action->handle($menu->id);

        // 验证所有主要字段都存在
        $expectedFields = [
            'id', 'menu_code', 'menu_name', 'parent_id', 'type',
            'title', 'path', 'component', 'icon', 'sort_order',
            'status', 'is_hidden', 'is_public'
        ];

        foreach ($expectedFields as $field) {
            $this->assertArrayHasKey($field, $result, "Field {$field} is missing");
        }
    }
}
