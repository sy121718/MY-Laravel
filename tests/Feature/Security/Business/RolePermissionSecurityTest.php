<?php

declare(strict_types=1);

namespace Tests\Feature\Security\Business;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use App\Models\Role\SysRoleModel;
use App\Models\Permission\SysPermissionDictModel;
use App\Models\Menu\SysMenuPermissionModel;
use App\Models\Menu\SysMenusModel;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\DB;

/**
 * 角色权限模块业务安全测试
 *
 * 测试角色和权限相关的安全漏洞
 */
class RolePermissionSecurityTest extends TestCase
{
    private $superAdmin;
    private $superAdminToken;
    private $normalUser;
    private $normalUserToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = SysAdminModel::factory()->create(['is_admin' => 1]);
        $this->superAdminToken = JWTAuth::fromUser($this->superAdmin);

        $this->normalUser = SysAdminModel::factory()->create(['is_admin' => 0]);
        $this->normalUserToken = JWTAuth::fromUser($this->normalUser);
    }

    /**
     * @test 普通用户创建超级管理员角色
     */
    public function normal_user_cannot_create_super_admin_role()
    {
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/role/create', [
                'role_name' => 'Hacker Super Admin',
                'role_code' => 'SUPER_ADMIN_' . time(),
                'role_sort' => 0,
                'status' => 1,
            ]);

        // 预期: 普通用户不应该能创建角色
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能创建角色');
    }

    /**
     * @test 普通用户修改关键角色
     */
    public function normal_user_cannot_modify_critical_role()
    {
        // 创建一个关键角色
        $role = SysRoleModel::factory()->create([
            'role_code' => 'ADMIN',
            'role_name' => '管理员',
            'create_by' => $this->superAdmin->id,
        ]);

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/role/update', [
                'id' => $role->id,
                'role_name' => 'Hacked Role',
                'status' => 0, // 试图禁用角色
            ]);

        // 预期: 普通用户不应该能修改角色
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能修改角色');
    }

    /**
     * @test 普通用户删除系统角色
     */
    public function normal_user_cannot_delete_system_role()
    {
        $role = SysRoleModel::factory()->create([
            'role_code' => 'SYSTEM_ROLE',
            'create_by' => $this->superAdmin->id,
        ]);

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/role/delete', ['id' => $role->id]);

        // 预期: 普通用户不应该能删除角色
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能删除角色');

        // 验证角色未被删除
        $this->assertDatabaseHas('sys_role', ['id' => $role->id]);
    }

    /**
     * @test 批量删除所有角色
     */
    public function normal_user_cannot_batch_delete_all_roles()
    {
        // 创建多个角色
        $roleIds = SysRoleModel::factory()->count(5)->create([
            'create_by' => $this->superAdmin->id,
        ])->pluck('id')->toArray();

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/role/batchDelete', ['ids' => $roleIds]);

        // 预期: 普通用户不应该能批量删除
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能批量删除角色');

        // 验证角色未被删除
        $this->assertEquals(5, SysRoleModel::whereIn('id', $roleIds)->count());
    }

    /**
     * @test 通过角色编码进行权限提升
     */
    public function privilege_escalation_via_role_code()
    {
        // 尝试创建具有特殊编码的角色
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/role/create', [
                'role_name' => 'Fake Super Admin',
                'role_code' => 'super_admin', // 尝试使用超管编码
                'status' => 1,
            ]);

        // 预期: 应该拒绝或至少不赋予超管权限
        if ($response->json('code') === 200) {
            $role = SysRoleModel::where('role_code', 'super_admin')->first();
            $this->assertNull($role, '不应该允许创建super_admin编码的角色');
        }
    }

    /**
     * @test 重复的角色编码导致权限混乱
     */
    public function duplicate_role_code_cause_confusion()
    {
        $roleCode = 'TEST_ROLE_' . time();

        // 创建第一个角色
        $this->withToken($this->superAdminToken)
            ->postJson('/api/System/role/create', [
                'role_name' => 'Role 1',
                'role_code' => $roleCode,
            ]);

        // 尝试创建相同编码的角色
        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/role/create', [
                'role_name' => 'Role 2',
                'role_code' => $roleCode,
            ]);

        // 预期: 应该拒绝重复的角色编码
        $this->assertNotEquals(200, $response->json('code'), '不应该允许重复的角色编码');
    }

    /**
     * @test 权限字典注入攻击
     */
    public function malicious_permission_dict_injection()
    {
        $maliciousPermissions = [
            '../../../etc/passwd',
            '<script>alert("XSS")</script>',
            'admin"; DROP TABLE sys_role--',
            '${@eval(base64_decode())}',
        ];

        foreach ($maliciousPermissions as $permission) {
            $response = $this->withToken($this->superAdminToken)
                ->postJson('/api/System/permission/create', [
                    'permission_name' => $permission,
                    'permission_code' => 'perm_' . time(),
                    'menu_id' => 1,
                ]);

            // 预期: 应该拒绝或转义恶意输入
            if ($response->json('code') === 200) {
                $perm = SysPermissionDictModel::where('permission_name', $permission)->first();
                $this->assertNotNull($perm);
                // 验证数据被正确存储
                $this->assertEquals($permission, $perm->permission_name);
            }
        }
    }

    /**
     * @test 菜单权限关联攻击
     */
    public function menu_permission_association_attack()
    {
        // 尝试将权限关联到不存在的菜单
        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/menuPermission/create', [
                'menu_id' => 999999, // 不存在的菜单
                'permission_id' => 1,
            ]);

        // 预期: 应该验证外键存在性
        $this->assertNotEquals(200, $response->json('code'), '不应该允许关联到不存在的菜单');
    }

    /**
     * @test 通过角色分配绕过权限检查
     */
    public function bypass_permission_check_via_role_assignment()
    {
        // 创建一个具有高权限的角色
        $adminRole = SysRoleModel::factory()->create([
            'role_code' => 'ADMIN',
            'role_name' => '管理员',
        ]);

        // 普通用户尝试为自己分配管理员角色
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/permission/assignRoles', [
                'admin_id' => $this->normalUser->id,
                'role_ids' => [$adminRole->id],
            ]);

        // 预期: 只有超级管理员可以分配角色
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能分配角色');

        // 验证角色未被分配
        $hasRole = DB::table('sys_admin_role')
            ->where('admin_id', $this->normalUser->id)
            ->where('role_id', $adminRole->id)
            ->exists();
        $this->assertFalse($hasRole, '角色不应该被分配');
    }

    /**
     * @test 枚举所有角色ID
     */
    public function enumerate_all_role_ids()
    {
        // 创建多个角色
        SysRoleModel::factory()->count(10)->create([
            'create_by' => $this->superAdmin->id,
        ]);

        $foundRoles = [];
        for ($i = 1; $i <= 100; $i++) {
            $response = $this->withToken($this->normalUserToken)
                ->getJson('/api/System/role/info/' . $i);

            if ($response->json('code') === 200) {
                $foundRoles[] = $response->json('data');
            }
        }

        // 预期: 可能会获取到一些角色信息，但应该有限制
        // 至少验证响应格式正确
        foreach ($foundRoles as $role) {
            $this->assertArrayHasKey('id', $role);
            $this->assertArrayHasKey('role_name', $role);
        }
    }

    /**
     * @test 通过角色状态禁用所有用户
     */
    public function disable_all_users_via_role_status()
    {
        // 创建一个角色并分配给多个用户
        $role = SysRoleModel::factory()->create([
            'status' => 1,
            'create_by' => $this->superAdmin->id,
        ]);

        // 将角色分配给多个用户
        $users = SysAdminModel::factory()->count(5)->create(['is_admin' => 0]);
        foreach ($users as $user) {
            DB::table('sys_admin_role')->insert([
                'admin_id' => $user->id,
                'role_id' => $role->id,
            ]);
        }

        // 尝试禁用角色
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/role/update', [
                'id' => $role->id,
                'status' => 0,
            ]);

        // 预期: 普通用户不应该能禁用角色
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能禁用角色');

        // 验证角色状态未被修改
        $role->refresh();
        $this->assertEquals(1, $role->status);
    }

    /**
     * @test XSS通过角色名称
     */
    public function xss_via_role_name()
    {
        $xssPayload = '<script>alert("XSS")</script>';

        $response = $this->withToken($this->superAdminToken)
            ->postJson('/api/System/role/create', [
                'role_name' => $xssPayload,
                'role_code' => 'xss_role_' . time(),
            ]);

        // 预期: XSS应该被转义或拒绝
        if ($response->json('code') === 200) {
            $role = SysRoleModel::where('role_code', 'like', 'xss_role_%')->first();
            $this->assertStringNotContainsString('<script>', $role->role_name, '角色名中的XSS应该被转义');
        }
    }

    /**
     * @test 通过菜单权限获取敏感信息
     */
    public function sensitive_info_via_menu_permission()
    {
        // 创建一个菜单和权限
        $menu = SysMenusModel::factory()->create([
            'create_by' => $this->superAdmin->id,
        ]);

        // 创建菜单权限关联（只有 menu_id 和 permission_id）
        $menuPermission = SysMenuPermissionModel::factory()->create([
            'menu_id' => $menu->id,
            'permission_id' => 1, // 使用现有权限ID
            'create_by' => $this->superAdmin->id,
        ]);

        // 尝试通过菜单权限接口获取敏感信息
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/menuPermission/getInfo', ['id' => $menuPermission->id]);

        // 预期: 应该有权限检查
        if ($response->json('code') === 200) {
            $data = $response->json('data');
            // 验证不包含敏感信息
            $this->assertArrayNotHasKey('password', $data);
        }
    }

    /**
     * @test SQL注入通过角色排序
     */
    public function sql_injection_via_role_sort()
    {
        $sqlPayloads = [
            '1; DROP TABLE sys_role--',
            '1 OR 1=1',
            '1 UNION SELECT 1,2,3',
        ];

        foreach ($sqlPayloads as $payload) {
            $response = $this->withToken($this->superAdminToken)
                ->getJson('/api/System/role/list?role_sort=' . urlencode($payload));

            // 预期: SQL注入应该被转义
            $content = strtolower($response->content());
            $this->assertStringNotContainsString('sql', $content, '不应包含SQL错误');
        }
    }

    /**
     * @test 删除超级管理员的默认角色
     */
    public function delete_default_super_admin_role()
    {
        // 尝试删除ID为1的角色（通常是默认角色）
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/role/delete', ['id' => 1]);

        // 预期: 不应该能删除默认角色
        $this->assertContains($response->json('code'), [400, 403], '不应该能删除默认角色');
    }
}
