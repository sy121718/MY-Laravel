<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Permission;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Permission\GetTreeList;
use App\Models\Permission\SysPermissionDictModel;

/**
 * Permission GetTreeList 单元测试
 */
class GetTreeListTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        // 清空表，确保测试隔离
        SysPermissionDictModel::query()->delete();
    }

    /**
     * 测试获取权限树形列表 - 基本场景
     */
    public function test_get_permission_tree_list_success(): void
    {
        SysPermissionDictModel::factory()->count(10)->create([
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        $this->assertGreaterThanOrEqual(10, count($result));
    }

    /**
     * 测试获取权限树形列表 - 空结果
     */
    public function test_get_permission_tree_list_empty(): void
    {
        $action = app(GetTreeList::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * 测试获取权限树形列表 - 按名称搜索
     */
    public function test_get_permission_tree_list_with_name_search(): void
    {
        SysPermissionDictModel::factory()->create([
            'perm_name' => '用户管理权限',
            'perm_code' => 'USER_MANAGE',
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '角色管理权限',
            'perm_code' => 'ROLE_MANAGE',
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle(['perm_name' => '用户']);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertEquals('用户管理权限', $result[0]['perm_name']);
    }

    /**
     * 测试获取权限树形列表 - 按编码搜索
     */
    public function test_get_permission_tree_list_with_code_search(): void
    {
        SysPermissionDictModel::factory()->create([
            'perm_name' => '用户管理',
            'perm_code' => 'USER_VIEW',
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '用户添加',
            'perm_code' => 'USER_CREATE',
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle(['perm_code' => 'VIEW']);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertEquals('USER_VIEW', $result[0]['perm_code']);
    }

    /**
     * 测试获取权限树形列表 - 按状态筛选
     */
    public function test_get_permission_tree_list_with_status_filter(): void
    {
        SysPermissionDictModel::factory()->count(5)->create([
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->count(3)->create([
            'status' => 0,
        ]);

        $action = app(GetTreeList::class);

        // 启用状态
        $enabledResult = $action->handle(['status' => 1]);
        $this->assertCount(5, $enabledResult);

        // 禁用状态
        $disabledResult = $action->handle(['status' => 0]);
        $this->assertCount(3, $disabledResult);
    }

    /**
     * 测试获取权限树形列表 - 全文搜索
     */
    public function test_get_permission_tree_list_with_full_search(): void
    {
        SysPermissionDictModel::factory()->create([
            'perm_name' => '用户管理',
            'perm_code' => 'USER_MANAGE',
            'api_path' => '/api/user/manage',
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '角色管理',
            'perm_code' => 'ROLE_MANAGE',
            'api_path' => '/api/role/manage',
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);

        // 搜索名称
        $result1 = $action->handle(['search' => '用户']);
        $this->assertCount(1, $result1);

        // 搜索编码
        $result2 = $action->handle(['search' => 'ROLE']);
        $this->assertCount(1, $result2);

        // 搜索API路径
        $result3 = $action->handle(['search' => '/api/user']);
        $this->assertCount(1, $result3);
    }

    /**
     * 测试获取权限树形列表 - 排序
     */
    public function test_get_permission_tree_list_ordering(): void
    {
        SysPermissionDictModel::factory()->create([
            'perm_name' => '权限A',
            'perm_code' => 'PERM_A',
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '权限B',
            'perm_code' => 'PERM_B',
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '权限C',
            'perm_code' => 'PERM_C',
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);

        // 默认升序
        $ascResult = $action->handle(['sort_field' => 'id', 'sort_direction' => 'asc']);
        $this->assertCount(3, $ascResult);

        // 降序
        $descResult = $action->handle(['sort_field' => 'id', 'sort_direction' => 'desc']);
        $this->assertCount(3, $descResult);
        $this->assertNotEquals($ascResult[0]['id'], $descResult[0]['id']);
    }

    /**
     * 测试获取权限树形列表 - 树形结构
     */
    public function test_get_permission_tree_list_structure(): void
    {
        // 创建父权限
        $parent = SysPermissionDictModel::factory()->create([
            'perm_name' => '父权限',
            'perm_code' => 'PARENT',
            'parent_id' => 0,
            'status' => 1,
        ]);

        // 创建子权限
        SysPermissionDictModel::factory()->create([
            'perm_name' => '子权限1',
            'perm_code' => 'CHILD1',
            'parent_id' => $parent->id,
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '子权限2',
            'perm_code' => 'CHILD2',
            'parent_id' => $parent->id,
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        $this->assertGreaterThanOrEqual(1, count($result));

        // 验证树形结构
        $parentItem = collect($result)->firstWhere('perm_code', 'PARENT');
        $this->assertNotNull($parentItem);
        $this->assertArrayHasKey('children', $parentItem);
        $this->assertCount(2, $parentItem['children']);
    }

    /**
     * 测试获取权限树形列表 - 多级树形结构
     */
    public function test_get_permission_tree_list_multi_level(): void
    {
        // 创建三级权限结构
        $level1 = SysPermissionDictModel::factory()->create([
            'perm_name' => '一级权限',
            'perm_code' => 'LEVEL1',
            'parent_id' => 0,
            'status' => 1,
        ]);

        $level2 = SysPermissionDictModel::factory()->create([
            'perm_name' => '二级权限',
            'perm_code' => 'LEVEL2',
            'parent_id' => $level1->id,
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '三级权限',
            'perm_code' => 'LEVEL3',
            'parent_id' => $level2->id,
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle();

        $this->assertIsArray($result);

        // 验证三级结构
        $level1Item = collect($result)->firstWhere('perm_code', 'LEVEL1');
        $this->assertNotNull($level1Item);
        $this->assertCount(1, $level1Item['children']);

        $level2Item = $level1Item['children'][0];
        $this->assertEquals('LEVEL2', $level2Item['perm_code']);
        $this->assertCount(1, $level2Item['children']);

        $level3Item = $level2Item['children'][0];
        $this->assertEquals('LEVEL3', $level3Item['perm_code']);
    }

    /**
     * 测试获取权限树形列表 - 组合筛选条件
     */
    public function test_get_permission_tree_list_with_multiple_filters(): void
    {
        SysPermissionDictModel::factory()->create([
            'perm_name' => '启用权限X',
            'perm_code' => 'ENABLED_X',
            'api_path' => '/api/x',
            'http_method' => 'GET',
            'controller_method' => 'XController@index',
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '禁用权限Y',
            'perm_code' => 'DISABLED_Y',
            'api_path' => '/api/y',
            'http_method' => 'GET',
            'controller_method' => 'YController@index',
            'status' => 0,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '启用权限Z',
            'perm_code' => 'ENABLED_Z',
            'api_path' => '/api/z',
            'http_method' => 'GET',
            'controller_method' => 'ZController@index',
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle([
            'status' => 1,
            'search' => 'X',
        ]);

        // 只有启用权限X匹配搜索且status=1
        $this->assertCount(1, $result);
        $this->assertEquals('启用权限X', $result[0]['perm_name']);
    }

    /**
     * 测试获取权限树形列表 - 默认排序
     */
    public function test_get_permission_tree_list_default_sorting(): void
    {
        SysPermissionDictModel::factory()->create([
            'perm_name' => '权限C',
            'perm_code' => 'PERM_C',
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '权限A',
            'perm_code' => 'PERM_A',
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '权限B',
            'perm_code' => 'PERM_B',
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);
        $result = $action->handle();

        // 默认按ID升序
        $this->assertCount(3, $result);
        $this->assertIsArray($result);
    }

    /**
     * 测试获取权限树形列表 - 自定义排序字段
     */
    public function test_get_permission_tree_list_custom_sort_field(): void
    {
        SysPermissionDictModel::factory()->create([
            'perm_name' => '权限A',
            'perm_code' => 'PERM_A',
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->create([
            'perm_name' => '权限B',
            'perm_code' => 'PERM_B',
            'status' => 1,
        ]);

        $action = app(GetTreeList::class);

        // 按名称排序
        $result = $action->handle(['sort_field' => 'perm_name', 'sort_direction' => 'asc']);
        $this->assertCount(2, $result);
        $this->assertEquals('权限A', $result[0]['perm_name']);
    }
}
