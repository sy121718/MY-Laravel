<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use App\Models\Role\SysRoleModel;
use Tymon\JWTAuth\Facades\JWTAuth;

class BatchOperationAttackTest extends TestCase
{
    private $normalUser;
    private $normalUserToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->normalUser = SysAdminModel::factory()->create(['is_admin' => 0]);
        $this->normalUserToken = JWTAuth::fromUser($this->normalUser);
    }

    /**
     * @test 批量删除所有角色
     */
    public function normal_user_can_batch_delete_all_roles()
    {
        // 创建多个角色
        $roleIds = SysRoleModel::factory()->count(5)->create()->pluck('id')->toArray();

        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/role/batchDelete', [
                'ids' => $roleIds,
            ]);

        // 检查响应体中的 code 字段（业务状态码）
        $this->assertEquals(403, $response->json('code'), '普通用户不应该能批量删除角色');
        $this->assertEquals(false, $response->json('success'), '请求应该失败');

        // 验证角色未被删除
        $this->assertEquals(5, SysRoleModel::whereIn('id', $roleIds)->count(), '角色不应该被删除');
    }

    /**
     * @test 批量删除所有权限
     */
    public function normal_user_can_batch_delete_all_permissions()
    {
        $response = $this->withToken($this->normalUserToken)
            ->postJson('/api/System/permission/batchDelete', [
                'ids' => [1, 2, 3, 4, 5],  // 假设这些是权限ID
            ]);

        // 检查响应体中的 code 字段（业务状态码）
        $this->assertEquals(403, $response->json('code'), '普通用户不应该能批量删除权限');
        $this->assertEquals(false, $response->json('success'), '请求应该失败');
    }
}
