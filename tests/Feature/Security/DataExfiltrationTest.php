<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\Admin\SysAdminModel;
use Tymon\JWTAuth\Facades\JWTAuth;

class DataExfiltrationTest extends TestCase
{
    private $normalUser;
    private $normalUserToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->normalUser = SysAdminModel::factory()->create([
            'is_admin' => 0,
        ]);
        $this->normalUserToken = JWTAuth::fromUser($this->normalUser);
    }

    /**
     * @test 普通用户获取所有管理员列表（包含密码哈希）
     */
    public function normal_user_can_get_all_admins_with_sensitive_data()
    {
        // 创建多个管理员
        SysAdminModel::factory()->count(5)->create();

        $response = $this->withToken($this->normalUserToken)
            ->getJson('/api/System/manage/');

        // 检查是否被拒绝访问
        if ($response->json('code') !== 200) {
            // 无权限访问，这是安全的
            $this->assertContains($response->json('code'), [400, 401, 403], '普通用户不应该能访问管理员列表');
            return;
        }

        // 检查响应是否包含敏感字段
        $data = $response->json('data.data', []);

        foreach ($data as $admin) {
            // 密码字段应该被隐藏
            $this->assertArrayNotHasKey('password', $admin, '密码字段不应该被返回');
            $this->assertArrayNotHasKey('salt', $admin, '盐值字段不应该被返回');
        }
    }

    /**
     * @test 普通用户获取超级管理员信息
     */
    public function normal_user_can_get_super_admin_details()
    {
        $superAdmin = SysAdminModel::factory()->create(['is_admin' => 1]);

        $response = $this->withToken($this->normalUserToken)
            ->getJson("/api/System/manage/{$superAdmin->id}");

        // 预期: 可能被拒绝或隐藏敏感字段
        if ($response->json('code') !== 200) {
            // 无权限访问，这是安全的
            $this->assertContains($response->json('code'), [400, 401, 403], '普通用户不应该能访问超管信息');
            return;
        }

        // 如果能访问，至少确保密码字段被隐藏
        $data = $response->json('data');
        $this->assertArrayNotHasKey('password', $data, '密码字段不应该被返回');
    }

    /**
     * @test 通过遍历ID获取所有用户数据
     */
    public function user_can_enumerate_all_users_by_id()
    {
        $responses = [];

        // 尝试遍历ID 1-100
        for ($i = 1; $i <= 100; $i++) {
            $response = $this->withToken($this->normalUserToken)
                ->getJson("/api/System/manage/{$i}");

            // 统计成功获取的数量（不包括404）
            if ($response->status() === 200 && $response->json('code') === 200) {
                $responses[] = $response->json();
            }
        }

        // 预期: 虽然没有速率限制，但大多数ID应该返回404
        // 如果能获取到超过20个有效数据，说明可能存在安全问题
        $this->assertLessThan(20, count($responses), '不应该能批量获取大量用户数据');
    }
}
