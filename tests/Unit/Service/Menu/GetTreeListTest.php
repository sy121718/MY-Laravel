<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Menu;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Menu\GetTreeList;
use App\Models\Menu\SysMenusModel;
use App\Models\Permission\SysPermissionDictModel;
use App\Models\Admin\SysAdminModel;

/**
 * Menu/GetTreeList 测试
 */
class GetTreeListTest extends TestCase
{

    /**
     * 测试获取菜单树状列表成功
     */
    public function test_get_menu_tree_list_success(): void
    {
        // 创建父菜单
        $parentMenu = SysMenusModel::factory()->create([
            'parent_id' => 0,
            'sort_order' => 1,
            'status' => 1,
        ]);

        // 创建子菜单
        $childMenu = SysMenusModel::factory()->create([
            'parent_id' => $parentMenu->id,
            'sort_order' => 1,
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        $this->assertGreaterThan(0, count($result));

        // 验证树形结构
        $foundParent = false;
        foreach ($result as $item) {
            if ($item['id'] === $parentMenu->id) {
                $foundParent = true;
                $this->assertArrayHasKey('children', $item);
                $this->assertGreaterThan(0, count($item['children']));
                break;
            }
        }
        $this->assertTrue($foundParent, 'Parent menu not found in tree');
    }

    /**
     * 测试获取菜单树 - 按名称搜索
     */
    public function test_get_menu_tree_list_with_menu_name_filter(): void
    {
        SysMenusModel::factory()->create([
            'menu_name' => '系统管理',
            'status' => 1,
        ]);

        SysMenusModel::factory()->create([
            'menu_name' => '用户管理',
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle(['menu_name' => '系统']);

        $this->assertIsArray($result);
        $this->assertGreaterThan(0, count($result));
    }

    /**
     * 测试获取菜单树 - 按编码搜索
     */
    public function test_get_menu_tree_list_with_menu_code_filter(): void
    {
        SysMenusModel::factory()->create([
            'menu_code' => 'SYSTEM_MENU',
            'status' => 1,
        ]);

        SysMenusModel::factory()->create([
            'menu_code' => 'USER_MENU',
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle(['menu_code' => 'SYSTEM']);

        $this->assertIsArray($result);
        $this->assertGreaterThan(0, count($result));
    }

    /**
     * 测试获取菜单树 - 按状态筛选
     */
    public function test_get_menu_tree_list_with_status_filter(): void
    {
        SysMenusModel::factory()->count(3)->create([
            'status' => 1,
        ]);

        SysMenusModel::factory()->count(2)->create([
            'status' => 0,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle(['status' => 1]);

        $this->assertIsArray($result);
        $this->assertEquals(3, count($result));
    }

    /**
     * 测试获取菜单树 - 按是否隐藏筛选
     */
    public function test_get_menu_tree_list_with_is_show_filter(): void
    {
        SysMenusModel::factory()->count(3)->create([
            'is_hidden' => 0,
        ]);

        SysMenusModel::factory()->count(2)->create([
            'is_hidden' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle(['is_hidden' => 0]); // 筛选不隐藏的菜单

        $this->assertIsArray($result);
        $this->assertEquals(3, count($result));
    }

    /**
     * 测试获取菜单树 - 全局搜索
     */
    public function test_get_menu_tree_list_with_search_filter(): void
    {
        SysMenusModel::factory()->create([
            'menu_name' => '系统设置',
            'menu_code' => 'SYSTEM_CONFIG',
            'status' => 1,
        ]);

        SysMenusModel::factory()->create([
            'menu_name' => '用户列表',
            'menu_code' => 'USER_LIST',
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle(['search' => '系统']);

        $this->assertIsArray($result);
        $this->assertGreaterThan(0, count($result));
    }

    /**
     * 测试获取菜单树 - 自定义排序
     */
    public function test_get_menu_tree_list_with_custom_sort(): void
    {
        SysMenusModel::factory()->create([
            'menu_name' => '菜单A',
            'sort_order' => 10,
            'status' => 1,
        ]);

        SysMenusModel::factory()->create([
            'menu_name' => '菜单B',
            'sort_order' => 5,
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle([
            'sort_field' => 'sort_order',
            'sort_direction' => 'desc',
        ]);

        $this->assertIsArray($result);
        $this->assertEquals(10, $result[0]['sort_order']);
    }

    /**
     * 测试获取菜单树 - 空列表
     */
    public function test_get_menu_tree_list_empty(): void
    {
        $action = app(GetTreeList::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * 测试获取菜单树 - 加载关联数据
     */
    public function test_get_menu_tree_list_with_relations(): void
    {
        $creator = SysAdminModel::factory()->create();
        $permission = SysPermissionDictModel::factory()->create();

        $menu = SysMenusModel::factory()->create([
            'create_by' => $creator->id,
            'status' => 1,
        ]);

        $menu->permissions()->attach($permission->id);

        $action = app(GetTreeList::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        $this->assertGreaterThan(0, count($result));

        // 验证关联数据已加载
        $foundMenu = null;
        foreach ($result as $item) {
            if ($item['id'] === $menu->id) {
                $foundMenu = $item;
                break;
            }
        }

        $this->assertNotNull($foundMenu);
        $this->assertArrayHasKey('creator', $foundMenu);
        $this->assertArrayHasKey('permissions', $foundMenu);
    }

    /**
     * 测试获取菜单树 - 多层级嵌套
     */
    public function test_get_menu_tree_list_with_nested_children(): void
    {
        $rootMenu = SysMenusModel::factory()->create([
            'parent_id' => 0,
            'status' => 1,
        ]);

        $childMenu = SysMenusModel::factory()->create([
            'parent_id' => $rootMenu->id,
            'status' => 1,
        ]);

        $grandchildMenu = SysMenusModel::factory()->create([
            'parent_id' => $childMenu->id,
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle();

        // 验证三级嵌套结构
        $foundRoot = false;
        $foundChild = false;
        $foundGrandchild = false;

        foreach ($result as $root) {
            if ($root['id'] === $rootMenu->id) {
                $foundRoot = true;
                if (isset($root['children']) && count($root['children']) > 0) {
                    foreach ($root['children'] as $child) {
                        if ($child['id'] === $childMenu->id) {
                            $foundChild = true;
                            if (isset($child['children']) && count($child['children']) > 0) {
                                foreach ($child['children'] as $grandchild) {
                                    if ($grandchild['id'] === $grandchildMenu->id) {
                                        $foundGrandchild = true;
                                        break;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        $this->assertTrue($foundRoot, 'Root menu not found');
        $this->assertTrue($foundChild, 'Child menu not found');
        $this->assertTrue($foundGrandchild, 'Grandchild menu not found');
    }
}
