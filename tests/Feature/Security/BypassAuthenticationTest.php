<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;

class BypassAuthenticationTest extends TestCase
{
    /**
     * @test 未认证访问创建管理员接口
     */
    public function unauthenticated_user_can_create_admin()
    {
        $response = $this->postJson('/api/System/manage/create', [
            'username' => 'hacker_admin',
            'password' => 'password123',
            'email' => 'hacker@test.com',
        ]);

        // 预期: 应该返回错误状态码（401/403/400 都表示被拒绝）
        $this->assertContains($response->json('code'), [400, 401, 403], '未认证用户不应该能创建管理员');
        $this->assertEquals(false, $response->json('success'), '请求应该失败');
    }

    /**
     * @test 未认证访问删除管理员接口
     */
    public function unauthenticated_user_can_delete_admin()
    {
        $admin = SysAdminModel::factory()->create();

        $response = $this->postJson('/api/System/manage/delete', ['id' => $admin->id]);

        // 预期: 应该返回错误状态码
        $this->assertContains($response->json('code'), [400, 401, 403], '未认证用户不应该能删除管理员');
        $this->assertEquals(false, $response->json('success'), '请求应该失败');
    }

    /**
     * @test 未认证访问角色分配接口
     */
    public function unauthenticated_user_can_assign_roles()
    {
        $admin = SysAdminModel::factory()->create();

        $response = $this->postJson('/api/System/permission/assignRoles', [
            'admin_id' => $admin->id,
            'role_ids' => [1, 2, 3],
        ]);

        // 预期: 应该返回错误状态码
        $this->assertContains($response->json('code'), [400, 401, 403], '未认证用户不应该能分配角色');
        $this->assertEquals(false, $response->json('success'), '请求应该失败');
    }
}
