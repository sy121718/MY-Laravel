<?php

declare(strict_types=1);

namespace Tests\Unit\Service\Role;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Service\Role\AllRoles;
use App\Models\Role\SysRoleModel;

/**
 * Role/AllRoles 测试
 */
class AllRolesTest extends TestCase
{

    /**
     * 测试获取全部角色列表成功
     */
    public function test_get_all_roles_success(): void
    {
        // 创建测试数据
        SysRoleModel::factory()->count(5)->create([
            'status' => 1,
        ]);

        // 创建禁用角色
        SysRoleModel::factory()->create([
            'status' => 0,
        ]);

        $action = app(AllRoles::class);
        $result = $action->handle([]);

        $this->assertIsArray($result);
        $this->assertCount(5, $result);
        $this->assertArrayHasKey('id', $result[0]);
        $this->assertArrayHasKey('role_name', $result[0]);
        $this->assertArrayHasKey('role_code', $result[0]);
        $this->assertArrayHasKey('remark', $result[0]);
        $this->assertArrayHasKey('status', $result[0]);
    }

    /**
     * 测试获取全部角色 - 只返回启用状态
     */
    public function test_get_all_roles_only_active(): void
    {
        // 创建启用角色
        SysRoleModel::factory()->count(3)->create([
            'status' => 1,
        ]);

        // 创建禁用角色
        SysRoleModel::factory()->count(2)->create([
            'status' => 0,
        ]);

        $action = app(AllRoles::class);
        $result = $action->handle([]);

        // 应该只返回启用状态的角色
        $this->assertCount(3, $result);
        foreach ($result as $role) {
            $this->assertEquals(1, $role['status']);
        }
    }

    /**
     * 测试获取全部角色 - 空列表
     */
    public function test_get_all_roles_empty(): void
    {
        $action = app(AllRoles::class);
        $result = $action->handle([]);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * 测试获取全部角色 - 验证字段选择
     */
    public function test_get_all_roles_field_selection(): void
    {
        SysRoleModel::factory()->create([
            'role_name' => '测试角色',
            'role_code' => 'TEST_ROLE',
            'remark' => '这是备注',
            'status' => 1,
        ]);

        $action = app(AllRoles::class);
        $result = $action->handle([]);

        $this->assertArrayHasKey('id', $result[0]);
        $this->assertArrayHasKey('role_name', $result[0]);
        $this->assertArrayHasKey('role_code', $result[0]);
        $this->assertArrayHasKey('remark', $result[0]);
        $this->assertArrayHasKey('status', $result[0]);

        // 确保不包含敏感字段
        $this->assertArrayNotHasKey('create_by', $result[0]);
        $this->assertArrayNotHasKey('update_by', $result[0]);
    }

    /**
     * 测试获取全部角色 - 参数不影响结果
     */
    public function test_get_all_roles_ignores_parameters(): void
    {
        SysRoleModel::factory()->count(3)->create([
            'status' => 1,
        ]);

        $action = app(AllRoles::class);

        // 传入任意参数应该不影响结果
        $result1 = $action->handle(['search' => 'test']);
        $result2 = $action->handle(['status' => 0]);

        $this->assertCount(3, $result1);
        $this->assertCount(3, $result2);
    }
}
