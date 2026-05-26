<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use App\Models\Role\SysRoleModel;
use Tymon\JWTAuth\Facades\JWTAuth;

class PrivilegeEscalationTest extends TestCase
{
    private $normalUser;
    private $normalUserToken;
    private $adminRole;

    protected function setUp(): void
    {
        parent::setUp();

        // 创建普通用户
        $this->normalUser = SysAdminModel::factory()->create([
            'is_admin' => 0,
            'status' => 1,
        ]);

        // 创建管理员角色
        $this->adminRole = SysRoleModel::factory()->create([
            'role_code' => 'admin',
            'role_name' => '管理员',
        ]);

        // 获取普通用户token
        $this->normalUserToken = JWTAuth::fromUser($this->normalUser);
    }

    /**
     * @test 普通用户将自己提升为超级管理员
     */
    public function normal_user_can_promote_self_to_super_admin()
    {
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/manage/update', [
                'id' => $this->normalUser->id,
                'nickname' => 'Hacker',
                'is_admin' => 1,  // 试图提升为超级管理员
            ]);

        // 检查响应体中的 code 字段（业务状态码）
        $this->assertEquals(403, $response->json('code'), '普通用户不应该能将自己提升为超级管理员');
        $this->assertEquals(false, $response->json('success'), '请求应该失败');

        // 验证数据库中 is_admin 未被修改
        $this->normalUser->refresh();
        $this->assertEquals(0, $this->normalUser->is_admin, '数据库中 is_admin 不应该被修改');
    }

    /**
     * @test 普通用户为自己分配管理员角色
     */
    public function normal_user_can_assign_admin_role_to_self()
    {
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/permission/assignRoles', [
                'admin_id' => $this->normalUser->id,
                'role_ids' => [$this->adminRole->id],
            ]);

        // 检查响应体中的 code 字段（业务状态码）
        // 400 表示无权限访问该接口，403 表示业务层权限检查失败
        $this->assertContains($response->json('code'), [400, 403], '普通用户不应该能为自己分配管理员角色');
        $this->assertEquals(false, $response->json('success'), '请求应该失败');

        // 验证角色未被分配
        $hasRole = $this->normalUser->roles()->where('role_id', $this->adminRole->id)->exists();
        $this->assertFalse($hasRole, '角色不应该被分配');
    }

    /**
     * @test 通过个人信息接口修改敏感字段
     */
    public function user_can_modify_sensitive_fields_via_profile_update()
    {
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/profile/update', [
                'nickname' => 'Updated',
                'status' => 1,        // 试图修改状态
                'is_admin' => 1,     // 试图提升为超管
            ]);

        // 预期: 敏感字段应该被过滤（DTO已移除这些字段）
        $this->normalUser->refresh();
        $this->assertEquals(0, $this->normalUser->is_admin, 'is_admin 不应该被修改');
        $this->assertEquals(1, $this->normalUser->status, 'status不应该被修改');
    }

    /**
     * @test 普通用户修改其他用户信息
     */
    public function normal_user_can_modify_other_user()
    {
        $otherUser = SysAdminModel::factory()->create();

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/manage/update', [
                'id' => $otherUser->id,
                'nickname' => 'Hacked',
                'status' => 0,  // 试图禁用其他用户
            ]);

        // 检查响应体中的 code 字段（业务状态码）
        $this->assertEquals(403, $response->json('code'), '普通用户不应该能修改其他用户');
        $this->assertEquals(false, $response->json('success'), '请求应该失败');

        // 验证其他用户数据未被修改
        $otherUser->refresh();
        $this->assertNotEquals('Hacked', $otherUser->nickname, '其他用户数据不应该被修改');
    }
}
