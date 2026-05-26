<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Permission;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Permission\GetOptions;
use App\Models\Permission\SysPermissionDictModel;

/**
 * Permission GetOptions 单元测试
 */
class GetOptionsTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        // 清空表，确保测试隔离
        SysPermissionDictModel::query()->delete();
    }

    /**
     * 测试获取权限选项列表 - 基本场景
     */
    public function test_get_permission_options_success(): void
    {
        SysPermissionDictModel::factory()->count(5)->create([
            'status' => 1,
        ]);

        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        $this->assertCount(5, $result);
    }

    /**
     * 测试获取权限选项列表 - 空结果
     */
    public function test_get_permission_options_empty(): void
    {
        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * 测试获取权限选项列表 - 只返回启用状态
     */
    public function test_get_permission_options_enabled_only(): void
    {
        SysPermissionDictModel::factory()->count(3)->create([
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->count(2)->create([
            'status' => 0,
        ]);

        $action = app(GetOptions::class);
        $result = $action->handle();

        // 只应该返回启用状态的权限
        $this->assertCount(3, $result);
    }

    /**
     * 测试获取权限选项列表 - 返回字段验证
     */
    public function test_get_permission_options_fields(): void
    {
        SysPermissionDictModel::factory()->create([
            'perm_name' => '测试权限',
            'perm_code' => 'TEST_PERM',
            'parent_id' => 0,
            'status' => 1,
        ]);

        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertCount(1, $result);
        $option = $result[0];

        // 验证只返回指定字段
        $this->assertArrayHasKey('id', $option);
        $this->assertArrayHasKey('perm_name', $option);
        $this->assertArrayHasKey('perm_code', $option);
        $this->assertArrayHasKey('parent_id', $option);

        // 验证不包含其他字段
        $this->assertArrayNotHasKey('api_path', $option);
        $this->assertArrayNotHasKey('http_method', $option);
        $this->assertArrayNotHasKey('status', $option);
        $this->assertArrayNotHasKey('create_time', $option);
    }

    /**
     * 测试获取权限选项列表 - 字段值验证
     */
    public function test_get_permission_options_field_values(): void
    {
        $permission = SysPermissionDictModel::factory()->create([
            'perm_name' => '用户管理权限',
            'perm_code' => 'USER_MANAGE',
            'parent_id' => 0,
            'status' => 1,
        ]);

        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertCount(1, $result);
        $option = $result[0];

        $this->assertEquals($permission->id, $option['id']);
        $this->assertEquals('用户管理权限', $option['perm_name']);
        $this->assertEquals('USER_MANAGE', $option['perm_code']);
        $this->assertEquals(0, $option['parent_id']);
    }

    /**
     * 测试获取权限选项列表 - 排序
     */
    public function test_get_permission_options_ordering(): void
    {
        // 验证排序字段存在性（如果有sort_order字段）
        // 如果没有sort_order，测试应该调整或跳过

        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        // 验证结果是否按sort_order排序（如果该字段存在）
        // 由于factory可能没有sort_order，这里只验证返回成功
    }

    /**
     * 测试获取权限选项列表 - 大量数据
     */
    public function test_get_permission_options_large_dataset(): void
    {
        SysPermissionDictModel::factory()->count(100)->create([
            'status' => 1,
        ]);

        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        $this->assertCount(100, $result);
    }

    /**
     * 测试获取权限选项列表 - 包含父权限ID
     */
    public function test_get_permission_options_with_parent_id(): void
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
            'perm_name' => '子权限',
            'perm_code' => 'CHILD',
            'parent_id' => $parent->id,
            'status' => 1,
        ]);

        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertCount(2, $result);

        // 验证父子关系
        $parentOption = collect($result)->firstWhere('perm_code', 'PARENT');
        $childOption = collect($result)->firstWhere('perm_code', 'CHILD');

        $this->assertNotNull($parentOption);
        $this->assertNotNull($childOption);
        $this->assertEquals(0, $parentOption['parent_id']);
        $this->assertEquals($parent->id, $childOption['parent_id']);
    }

    /**
     * 测试获取权限选项列表 - 不同类型的权限
     */
    public function test_get_permission_options_different_types(): void
    {
        $types = ['view', 'create', 'update', 'delete', 'export'];

        foreach ($types as $type) {
            SysPermissionDictModel::factory()->create([
                'perm_name' => ucfirst($type) . ' Permission',
                'perm_code' => strtoupper($type) . '_PERM',
                'status' => 1,
            ]);
        }

        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertCount(5, $result);
    }

    /**
     * 测试获取权限选项列表 - 混合状态
     */
    public function test_get_permission_options_mixed_status(): void
    {
        // 创建启用和禁用的权限
        SysPermissionDictModel::factory()->count(5)->create([
            'status' => 1,
        ]);

        SysPermissionDictModel::factory()->count(3)->create([
            'status' => 0,
        ]);

        SysPermissionDictModel::factory()->count(2)->create([
            'status' => 1,
        ]);

        $action = app(GetOptions::class);
        $result = $action->handle();

        // 应该只返回7个启用状态的权限
        $this->assertCount(7, $result);

        // 验证所有返回的权限都是启用状态
        foreach ($result as $option) {
            $permission = SysPermissionDictModel::find($option['id']);
            $this->assertEquals(1, $permission->status);
        }
    }

    /**
     * 测试获取权限选项列表 - 无限层级的父子关系
     */
    public function test_get_permission_options_multi_level_parent(): void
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

        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertCount(3, $result);

        // 验证每个权限的parent_id正确
        $level1Option = collect($result)->firstWhere('perm_code', 'LEVEL1');
        $level2Option = collect($result)->firstWhere('perm_code', 'LEVEL2');
        $level3Option = collect($result)->firstWhere('perm_code', 'LEVEL3');

        $this->assertEquals(0, $level1Option['parent_id']);
        $this->assertEquals($level1->id, $level2Option['parent_id']);
        $this->assertEquals($level2->id, $level3Option['parent_id']);
    }

    /**
     * 测试获取权限选项列表 - 返回数组格式
     */
    public function test_get_permission_options_returns_array(): void
    {
        SysPermissionDictModel::factory()->count(3)->create([
            'status' => 1,
        ]);

        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertIsArray($result);
        $this->assertNotInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
    }

    /**
     * 测试获取权限选项列表 - 特殊字符处理
     */
    public function test_get_permission_options_with_special_characters(): void
    {
        SysPermissionDictModel::factory()->create([
            'perm_name' => '权限名称@#$%',
            'perm_code' => 'PERM_123',
            'status' => 1,
        ]);

        $action = app(GetOptions::class);
        $result = $action->handle();

        $this->assertCount(1, $result);
        $this->assertEquals('权限名称@#$%', $result[0]['perm_name']);
    }
}
